<?php

class LD_Exam {
    private static $user_id;
    private static $cache = [];

    public function __construct($user_id = null) {
        self::$user_id = $user_id ?: get_current_user_id();
        add_action('rest_api_init', array($this, 'register_routes'));
        add_action('admin_post_update_assignment_score', array($this, 'handle_update_assignment_score'));
    }

    public function register_routes() {
        register_rest_route('ld-exam/v1', '/exams', array(
            'methods' => 'GET',
            'callback' => array($this, 'get_exams'),
            'permission_callback' => array($this, 'check_permission'),
        ));
        
        register_rest_route('ld-interactive/v1', '/exam-progress', array(
            'methods' => 'POST',
            'callback' => array($this, 'save_progress_endpoint'),
            'permission_callback' => function() {
                return is_user_logged_in();
            }
        ));

        register_rest_route('ld-exam/v1', '/section-tab', array(
            'methods' => 'GET',
            'callback' => array($this, 'get_section_tab_content'),
            'permission_callback' => array($this, 'check_permission'),
            'args' => array(
                'course_id' => array(
                    'required' => true,
                    'type' => 'integer',
                    'sanitize_callback' => 'absint',
                ),
                'quiz_id' => array(
                    'required' => true,
                    'type' => 'integer',
                    'sanitize_callback' => 'absint',
                ),
                'tab' => array(
                    'required' => true,
                    'type' => 'string',
                ),
            ),
        ));

        register_rest_route('ld-exam/v1', '/submit-assignment', array(
            'methods' => 'POST',
            'callback' => array($this, 'submit_assignment'),
            'permission_callback' => function() {
                return is_user_logged_in();
            },
            'args' => array(
                'course_id' => array(
                    'required' => true,
                    'type' => 'integer',
                    'sanitize_callback' => 'absint',
                ),
                'assignment_id' => array(
                    'required' => true,
                    'type' => 'integer',
                    'sanitize_callback' => 'absint',
                ),
            ),
        ));
    }

    public function check_permission() {
        return is_user_logged_in();
    }

    private static function get_cached_courses($search) {
        $cache_key = 'exam_courses_' . self::$user_id . '_' . md5($search);
        
        if (isset(self::$cache[$cache_key])) {
            return self::$cache[$cache_key];
        }
        
        $transient_key = 'ld_exam_' . self::$user_id . '_' . md5($search);
        $cached = get_transient($transient_key);
        
        if ($cached !== false) {
            self::$cache[$cache_key] = $cached;
            return $cached;
        }
        
        $courses = LD_Extender_Data::get_user_courses([], $search, 'exam', self::$user_id);
        
        set_transient($transient_key, $courses, 1 * MINUTE_IN_SECONDS);
        self::$cache[$cache_key] = $courses;
        
        return $courses;
    }

    public function save_progress_endpoint($request) {
        $course_id = $request->get_param('course_id');
        $user_id = self::$user_id;
        
        if (!$course_id) {
            return new WP_Error('invalid_params', 'Invalid parameters', array('status' => 400));
        }
        
        $progress = self::save_exam_progress($course_id, $user_id);
        
        return rest_ensure_response(array(
            'success' => true,
            'progress' => $progress
        ));
    }

    public function get_exams($request) {
        $search = $request->get_param('search') ?: '';
        $filter = $request->get_param('filter') ?: 'all';
        
        $courses = self::get_cached_courses($search);
        
        if (empty($courses)) {
            return rest_ensure_response(array(
                'success' => true,
                'html' => '<div class="col-12 text-center mt-4"><p>אין בחינות זמינות</p></div>',
                'count' => 0
            ));
        }
        
        $html_cards = '';
        $count = 0;
        
        foreach ($courses as $course) {
            if (empty($course['quizzes'])) {
                continue;
            }
            
            $course_data = $this->process_course_data($course);
            
            if ($this->should_include_course($course_data, $filter)) {
                $html_cards .= self::render_course_exam_card($course_data);
                $count++;
            }
        }
        
        return rest_ensure_response(array(
            'success' => true,
            'html' => $html_cards ?: '<div class="col-12 text-center mt-4"><p>אין בחינות זמינות</p></div>',
            'count' => $count
        ));
    }

    private function process_course_data($course) {
        $course_data = [
            'course_id' => $course['id'],
            'course_title' => $course['title'],
            'quizzes' => $course['quizzes'],
            'total_quizzes' => count($course['quizzes']),
            'completed_quizzes' => 0,
            'total_questions' => 0,
            'completed_questions' => 0,
            'percentage' => 0,
            'all_completed' => true
        ];
        
        foreach ($course['quizzes'] as $quiz) {
            $course_data['total_questions'] += $quiz['total'];
            $course_data['completed_questions'] += $quiz['completed'];
            
            if ($quiz['status']['status'] === 'completed') {
                $course_data['completed_quizzes']++;
            } else {
                $course_data['all_completed'] = false;
            }
        }
        
        if ($course_data['total_quizzes'] > 0) {
            $course_data['percentage'] = round(($course_data['completed_quizzes'] / $course_data['total_quizzes']) * 100);
        }
        
        return $course_data;
    }

    private function should_include_course($course_data, $filter) {
        if ($filter === 'all') {
            return true;
        }
        
        if ($filter === 'solved') {
            return $course_data['all_completed'];
        }
        
        if ($filter === 'unsolved') {
            return !$course_data['all_completed'];
        }
        
        return false;
    }

    public static function is_course_exams_completed($course_id) {
        $courses = self::get_cached_courses('');
        
        foreach ($courses as $course) {
            if ($course['id'] == $course_id && !empty($course['quizzes'])) {
                foreach ($course['quizzes'] as $quiz) {
                    if ($quiz['status']['status'] !== 'completed') {
                        return false;
                    }
                }
                return true;
            }
        }
        
        return false;
    }

    public static function get_course_quiz_ids($course_id) {
        $courses = self::get_cached_courses('');
        
        foreach ($courses as $course) {
            if ($course['id'] == $course_id && !empty($course['quizzes'])) {
                $quiz_ids = array();
                foreach ($course['quizzes'] as $quiz) {
                    $quiz_ids[] = $quiz['id'];
                }
                return $quiz_ids;
            }
        }
        
        return array();
    }

    public static function get_exam_tag_filter_by_type($type) {
        $filters = array(
            'essential-chapter' => array('מהותי', 'פרק הדין המהותי', 'הכל'),
            'discussion-chapter' => array('דיוני', 'פרק הדין הדיוני', 'הכל'),
            'legal-drafting' => array()
        );
        
        return isset($filters[$type]) ? $filters[$type] : array();
    }

    public static function get_exam_tabs_from_course($course_id) {
        $courses = self::get_cached_courses('');
        $quizzes = array();
        
        foreach ($courses as $course) {
            if ($course['id'] == $course_id && !empty($course['quizzes'])) {
                $quizzes = $course['quizzes'];
                break;
            }
        }

        if (empty($quizzes)) {
            return array();
        }

        $tabs = array();
        
        foreach ($quizzes as $quiz) {
            $tags = isset($quiz['tags']) ? $quiz['tags'] : array();
            $type = self::determine_quiz_type($tags);
            
            $tab_title = '';
            if ($type === 'assignment') {
                $tab_title = 'פרק הניסוח המשפטי';
            } elseif ($type === 'discussion-chapter') {
                $tab_title = 'פרק דין הדיוני';
            } elseif ($type === 'essential-chapter') {
                $tab_title = 'פרק דין המהותי';
            } else {
                $tab_title = $quiz['title'];
            }
            
            $tabs[] = array(
                'type' => $type,
                'quiz_id' => $quiz['id'],
                'title' => $tab_title
            );
        }

        return $tabs;
    }


    public static function get_exam_description_html($course_id) {
        $courses = self::get_cached_courses('');
        $quizzes = array();
        
        foreach ($courses as $course) {
            if ($course['id'] == $course_id && !empty($course['quizzes'])) {
                $quizzes = $course['quizzes'];
                break;
            }
        }

        if (empty($quizzes)) {
            return '';
        }

        $total_sections = count($quizzes);

        ob_start();
        ?>
        <p>
        הבחינה מורכבת מ-<?php echo $total_sections; ?> פרקים:
        <br>
        <?php foreach ($quizzes as $index => $quiz): 
            if (isset($quiz['is_assignment']) && $quiz['is_assignment'] === true) {
                $assignment_title = __('פרק הניסוח המשפטי', 'learndash-extender');
                ?>
                <b><?php echo esc_html($assignment_title); ?></b> - בחירה של מטלת ניסוח אחת מתוך שתיים.
                <br>
                <?php
                continue;
            }
            
            $quiz_tags = isset($quiz['tags']) ? $quiz['tags'] : array();
            $discussion_tags = self::get_exam_tag_filter_by_type('discussion-chapter');
            $is_discussion = false;
            
            foreach ($quiz_tags as $tag) {
                if (in_array($tag, $discussion_tags)) {
                    $is_discussion = true;
                    break;
                }
            }
            
            $legislative_text = $is_discussion ? ' ללא חומר עזר' : ' עם קובץ חקיקה נלווה';
        ?>
        <b><?php echo esc_html($quiz['title']); ?></b> - <?php echo esc_html($quiz['total']); ?> שאלות רב ברירה<?php echo $legislative_text; ?>.
        <br>
        <?php endforeach; ?>
        </p>
        <p class="mt_20">
        שאלון הבחינה מופיע בספר הבחינות. המועמד המאמן הינו לפתח את הבחינה
        <br>
        בתנאי אמת, לרבות שימוש בספר.
        <br>
        בהצלחה!
        </p>
        <?php
        return ob_get_clean();
    }

    public static function get_legislation_file($course_id) {
        if (empty($course_id)) {
            return null;
        }

        if (!function_exists('get_field')) {
            return null;
        }

        $file = get_field('exam_legislation_file', $course_id);

        if (empty($file) || !is_array($file)) {
            return null;
        }

        return array(
            'url' => isset($file['url']) ? $file['url'] : '',
            'filename' => isset($file['filename']) ? $file['filename'] : '',
            'filesize' => isset($file['filesize']) ? $file['filesize'] : 0,
            'title' => isset($file['title']) ? $file['title'] : ''
        );
    }

    public static function get_exam_progress($course_id, $user_id) {
        $meta_key = 'exam_progress_' . $course_id;
        $progress = get_user_meta($user_id, $meta_key, true);
        return $progress === 'started';
    }

    public static function save_exam_progress($course_id, $user_id) {
        $meta_key = 'exam_progress_' . $course_id;
        update_user_meta($user_id, $meta_key, 'started');
        return true;
    }

    public static function check_exam_started($course_id, $user_id) {
        return self::get_exam_progress($course_id, $user_id);
    }

    public static function clear_exam_progress($course_id, $user_id) {
        $meta_key = 'exam_progress_' . $course_id;
        delete_user_meta($user_id, $meta_key);
    }

    public static function get_exam_data($course_id, $user_id = null) {
        if (empty($course_id)) {
            return array('success' => false, 'message' => 'Invalid course ID');
        }

        if ($user_id === null) {
            $user_id = self::$user_id;
        }

        $courses = self::get_cached_courses('');
        $course_quizzes = array();

        foreach ($courses as $course) {
            if ($course['id'] == $course_id && !empty($course['quizzes'])) {
                $course_quizzes = $course['quizzes'];
                break;
            }
        }

        if (empty($course_quizzes)) {
            return array('success' => false, 'message' => 'No quizzes found for this course');
        }

        $ordered_quizzes = self::order_exam_quizzes($course_quizzes);
        
        $exam_steps = array();
        $step_number = 1;

        foreach ($ordered_quizzes as $quiz) {
            $quiz_type = self::determine_quiz_type($quiz['tags']);
            $quiz_pro_id = learndash_get_setting($quiz['id'], 'quiz_pro');
            
            $quiz_nonce = '';
            if (!empty($user_id)) {
                $quiz_nonce = wp_create_nonce('sfwd-quiz-nonce-' . $quiz['id'] . '-' . $quiz_pro_id . '-' . $user_id);
            } else {
                $quiz_nonce = wp_create_nonce('sfwd-quiz-nonce-' . $quiz['id'] . '-' . $quiz_pro_id . '-0');
            }
            
            $step_data = array(
                'step' => $step_number,
                'quiz_id' => $quiz['id'],
                'quiz_pro_id' => $quiz_pro_id,
                'quiz_nonce' => $quiz_nonce,
                'title' => $quiz['title'],
                'type' => $quiz_type,
                'total_questions' => $quiz['total'],
                'completed' => isset($quiz['status']) && $quiz['status'] === 'completed',
            );

            $exam_steps[] = $step_data;
            $step_number++;
        }

        return array(
            'success' => true,
            'course_id' => $course_id,
            'steps' => $exam_steps,
            'total_steps' => count($exam_steps),
        );
    }

    private static function order_exam_quizzes($quizzes) {
        $assignment_quizzes = array();
        $essential_quizzes = array();
        $discussion_quizzes = array();
        $other_quizzes = array();

        foreach ($quizzes as $quiz) {
            $tags = isset($quiz['tags']) ? $quiz['tags'] : array();
            $type = self::determine_quiz_type($tags);

            switch ($type) {
                case 'assignment':
                    $assignment_quizzes[] = $quiz;
                    break;
                case 'essential-chapter':
                    $essential_quizzes[] = $quiz;
                    break;
                case 'discussion-chapter':
                    $discussion_quizzes[] = $quiz;
                    break;
                default:
                    $other_quizzes[] = $quiz;
                    break;
            }
        }

        return array_merge($assignment_quizzes, $essential_quizzes, $discussion_quizzes, $other_quizzes);
    }

    private static function determine_quiz_type($tags) {
        if (empty($tags) || !is_array($tags)) {
            return 'other';
        }

        $essential_filters = self::get_exam_tag_filter_by_type('essential-chapter');
        $discussion_filters = self::get_exam_tag_filter_by_type('discussion-chapter');

        foreach ($tags as $tag) {
            if (in_array($tag, $essential_filters)) {
                return 'essential-chapter';
            }
            
            if (in_array($tag, $discussion_filters)) {
                return 'discussion-chapter';
            }

            if (in_array($tag, array('assignment'))) {
                return 'assignment';
            }
        }

        return 'other';
    }

    public static function render_stepper_header($exam_data, $course_title) {
        if (!isset($exam_data['success']) || !$exam_data['success']) {
            return '';
        }

        $steps = isset($exam_data['steps']) ? $exam_data['steps'] : array();
        if (empty($steps)) {
            return '';
        }

        $step_counter = 1;

        ob_start();
        ?>
        <div class="stepper_header">
            <div class="header_top bg-light-green mb-3">
                <h3 class="font700 text02"><?php echo esc_html($course_title); ?></h3>
            </div>
            <div class="stepper_nav d-flex justify-content-between align-items-center">
            <?php
            $total_steps = count($steps);
            foreach ($steps as $index => $step):
                $is_active = ($index === 0) ? 'active' : '';
                
                if ($step['type'] === 'assignment'):
                    $step_title = __('פרק הניסוח המשפטי', 'learndash-extender');
                    ?>
                    <div class="step_item font500 <?php echo esc_attr($is_active); ?>" data-step="<?php echo esc_attr($step_counter); ?>" data-type="assignment">
                        <div class="step_circle font700 text03"><?php echo esc_html($step_counter); ?></div>
                        <p class="step_text text03 mt_10"><?php echo esc_html($step_title); ?></p>
                    </div>
                    <?php
                else:
                    $step_title = self::get_step_title_by_type($step['type'], $step['title']);
                    ?>
                    <div class="step_item font500 <?php echo esc_attr($is_active); ?>" data-step="<?php echo esc_attr($step_counter); ?>" data-quiz-id="<?php echo esc_attr($step['quiz_id']); ?>" data-type="<?php echo esc_attr($step['type']); ?>">
                        <div class="step_circle font700 text03"><?php echo esc_html($step_counter); ?></div>
                        <p class="step_text text03 mt_10"><?php echo esc_html($step_title); ?></p>
                    </div>
                    <?php
                endif;
                
                if ($index < $total_steps - 1): ?>
                <div class="step_line"></div>
                <?php endif;
                
                $step_counter++;
            endforeach; ?>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }

    public static function render_stepper_body($exam_data) {
        if (!isset($exam_data['success']) || !$exam_data['success']) {
            return '';
        }

        $steps = isset($exam_data['steps']) ? $exam_data['steps'] : array();
        if (empty($steps)) {
            return '';
        }

        $course_id = isset($exam_data['course_id']) ? $exam_data['course_id'] : 0;

        $step_counter = 1;

        ob_start();
        ?>
        <div class="stepper_body mt_10">
            <?php foreach ($steps as $step): 
                if ($step['type'] === 'assignment'):
                    $assignment_handler = new LD_True_Exam_Assignment();
                    $assignments = $assignment_handler->get_assignments();
                    ?>
                    <div class="step_content" id="step_content_<?php echo esc_attr($step_counter); ?>" style="display: none;">
                        <p class="text03 font500 text-center mt_20">יש לסמן את המטלה שבחרת לנסח:</p>
                        <?php if(!empty($assignments)): ?>
                            <div class="task_selection_wrapper mt_20 d-flex flex-wrap justify-content-center mx-auto">
                                <?php foreach ($assignments as $assignment): ?>
                                    <button class="task_btn" data-assignment-id="<?php echo esc_attr($assignment['id']); ?>">
                                        <?php echo esc_html($assignment['assignment_name']); ?>
                                    </button>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                        <div class="text-center mt_40">
                            <button type="button" disabled data-type="assignment" class="next_chapter_btn bg1">לפרק הבא</button>
                        </div>
                    </div>
                    <?php
                    $step_counter++;
                    continue;
                endif;
                
                $questions = self::load_quiz_questions($step['quiz_id']);
                $is_discussion = ($step['type'] === 'discussion-chapter');
                $quiz_id = $step['quiz_id'];
            ?>
            <div class="step_content font500" id="step_content_<?php echo esc_attr($step_counter); ?>" data-quiz-id="<?php echo esc_attr($quiz_id); ?>" style="display: none;">
                <div class="exam_step_2_header text03">
                    <h4><?php echo esc_html($step['title']); ?></h4>
                    <p>פרק זה כולל <?php echo esc_html($step['total_questions']); ?> שאלות רב ברירה<?php echo $step['type'] === 'essential-chapter' ? ' ללא חומר עזר' : ''; ?>.</p>
                </div>
                <div class="exam_table_container">
                    <?php if (!empty($questions)): ?>
                    <table class="exam_table">
                        <?php foreach ($questions as $q_index => $question): 
                            $options_labels = array('א', 'ב', 'ג', 'ד');
                        ?>
                        <tr class="d-flex flex-column" data-question-id="<?php echo esc_attr($question['id']); ?>" data-question-pro-id="<?php echo esc_attr($question['question_pro_id']); ?>">
                            <td class="text-right text03 pb-2 pb-md-0">
                                <?php echo ($q_index + 1); ?>. <?php echo wp_kses_post($question['content']); ?>
                            </td>
                            <td class="d-flex flex-column justify-content-between flex-md-row align-items-center flex-grow-1 w-100">
                                <div class="d-flex justify-content-center justify-content-md-around mb-3 mb-md-0">
                                    <?php if (!empty($question['options'])):
                                        foreach ($question['options'] as $opt_index => $option): 
                                            $option_id = 'q' . $question['id'] . '_' . ($opt_index + 1);
                                    ?>
                                    <input type="radio" name="q<?php echo $question['id']; ?>" id="<?php echo $option_id; ?>" class="exam_option_input">
                                    <label for="<?php echo $option_id; ?>" class="exam_option_label"><?php echo $options_labels[$opt_index]; ?></label>
                                    <?php endforeach; endif; ?>
                                </div>
                                <?php if (!$is_discussion): ?>
                                <div class="vertical_divider d-none d-md-block"></div>
                                <?php endif; ?>
                                <div class="d-flex align-items-center justify-content-center">
                                    <div class="custom_btn_wrap">
                                        <a class="custom_btn custom_btn01" href="#">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="20.429" height="23.342" viewBox="0 0 20.429 23.342">
                                            <g transform="translate(-11.683 -14.866) rotate(30)">
                                                <path d="M284.362,12.2c.225-1.106.572-2.822.574-2.824.656-.77,1.06-3.948,1.06-5.115a3.714,3.714,0,1,0-7.347,0c0,1.167.4,4.346,1.06,5.115l.574,2.824Z" transform="translate(-248.917)" fill="#8dc63f" />
                                                <path d="M71.9,793a.346.346,0,0,1-.048,0v.86A1.136,1.136,0,0,0,72.985,795H87.452a1.136,1.136,0,0,0,1.135-1.135V793l-.048,0Z" transform="translate(-46.812 -774.996)" fill="#8dc63f" />
                                                <path d="M42.12,575.684a1.169,1.169,0,0,0,.345-.2,1.135,1.135,0,0,0,.4-.863v-1.984a1.136,1.136,0,0,0-1.135-1.135H25.085a1.136,1.136,0,0,0-1.135,1.135v1.984a1.135,1.135,0,0,0,.4.863,1.17,1.17,0,0,0,.345.2,1.1,1.1,0,0,0,.345.068l.048,0h16.64a.337.337,0,0,0,.048,0A1.164,1.164,0,0,0,42.12,575.684Z" transform="translate(0 -558.525)" fill="#8dc63f" />
                                            </g>
                                            </svg>
                                            חותמת
                                        </a>
                                    </div>
                                    <div class="custom_btn_wrap">
                                        <a class="custom_btn custom_btn02" href="#">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="16.225" height="17" viewBox="0 0 16.225 17">
                                            <g transform="translate(-0.616)">
                                                <path d="M.616,1.353v14.3A1.351,1.351,0,0,0,1.967,17H15.489a1.352,1.352,0,0,0,1.352-1.352V1.353A1.356,1.356,0,0,0,15.488,0H1.967A1.354,1.354,0,0,0,.616,1.353ZM5.757,13.117a1.749,1.749,0,1,1-1.749-1.75A1.751,1.751,0,0,1,5.757,13.117Zm9.4-9.591A1.75,1.75,0,1,1,13.4,1.777,1.748,1.748,0,0,1,15.153,3.526ZM10.476,8.5A1.749,1.749,0,1,1,8.727,6.752,1.749,1.749,0,0,1,10.476,8.5Z" fill="#e30d0d" />
                                            </g>
                                            </svg>
                                            רולטה
                                        </a>
                                    </div>
                                </div>
                            </td>
                            <?php if ($is_discussion): 
                                $law_help_saved = isset($question_progress['law_help']) ? $question_progress['law_help'] : null;
                            ?>
                            <td class="d-flex flex-column flex-md-row align-items-center bottom_question_answer pb-3 w-100">
                                <div class="bottom_question_inner text-right w-100">
                                    <!-- <div class="d-flex align-items-center justify-content-start radio_row mb-3">
                                        <div class="radio_item ml-4">
                                            <input type="radio" id="law_help_q<?php echo $question['id']; ?>_1" name="law_help_q<?php echo $question['id']; ?>" class="custom_radio_input" <?php echo $law_help_saved == '1' ? 'checked' : ''; ?>>
                                            <label for="law_help_q<?php echo $question['id']; ?>_1" class="custom_radio_label text03">נעזרתי בחוק</label>
                                        </div>
                                        <div class="radio_item ml-4">
                                            <input type="radio" id="law_help_q<?php echo $question['id']; ?>_2" name="law_help_q<?php echo $question['id']; ?>" class="custom_radio_input" <?php echo $law_help_saved == '2' ? 'checked' : ''; ?>>
                                            <label for="law_help_q<?php echo $question['id']; ?>_2" class="custom_radio_label text03">השבתי ללא עזרת החוק</label>
                                        </div>
                                        <div class="radio_item">
                                            <input type="radio" id="law_help_q<?php echo $question['id']; ?>_3" name="law_help_q<?php echo $question['id']; ?>" class="custom_radio_input" <?php echo $law_help_saved == '3' ? 'checked' : ''; ?>>
                                            <label for="law_help_q<?php echo $question['id']; ?>_3" class="custom_radio_label text03">לא מצאתי בחוק</label>
                                        </div>
                                    </div>
                                    <div class="d-flex justify-content-between align-items-center select_row">
                                        <div class="select_item d-flex align-items-center ml-4">
                                            <label class="text03 ml-2 mb-0">באיזה חוק נעזרת?</label>
                                            <button type="button" class="add_law_btn ml-2"><i class="fas fa-plus"></i></button>
                                        </div>
                                        <div class="select_item d-flex align-items-center">
                                            <div class="custom_select_wrapper">
                                                <select class="custom_select text03">
                                                    <option>בחירה מהרשימה</option>
                                                </select>
                                                <i class="fas fa-chevron-down select_arrow"></i>
                                            </div>
                                        </div>
                                        <div class="select_item d-flex align-items-center">
                                            <label class="text03 ml-2 mb-0">באיזה סעיף?</label>
                                            <div class="custom_select_wrapper">
                                                <select class="custom_select text03">
                                                    <option>בחירה מהרשימה</option>
                                                </select>
                                                <i class="fas fa-chevron-down select_arrow"></i>
                                            </div>
                                        </div>
                                    </div> -->
                                </div>
                            </td>
                            <?php endif; ?>
                        </tr>
                        <?php endforeach; ?>
                    </table>
                    <?php endif; ?>
                </div>
                <div class="stepper_footer mt_40">
                    <button type="button" class="prev_chapter_btn bg1">לפרק הקודם</button>
                    <button type="button" class="next_chapter_btn bg1">לפרק הבא</button>
                </div>
            </div>
            <?php 
            $step_counter++;
            endforeach; ?>
        </div>
        <?php
        return ob_get_clean();
    }

    public static function render_sidebar_nav($exam_data) {
        if (!isset($exam_data['steps']) || empty($exam_data['steps'])) {
            return '';
        }

        $steps = $exam_data['steps'];
        $step_counter = 1;

        ob_start();
        ?>
        <div class="sidebar_exam_nav font500 mt_20">
            <?php foreach ($steps as $index => $step): 
                $is_active = ($index === 0) ? 'active' : '';
                
                if ($step['type'] === 'assignment'):
                    $title = __('פרק הניסוח המשפטי', 'learndash-extender');
                ?>
                <button class="sidebar_nav_btn <?php echo esc_attr($is_active); ?>" data-target="<?php echo esc_attr($step_counter); ?>"><?php echo esc_html($title); ?></button>
                <?php 
                else:
                    $title = self::get_sidebar_title_by_type($step['type']);
                ?>
                <button class="sidebar_nav_btn <?php echo esc_attr($is_active); ?>" data-target="<?php echo esc_attr($step_counter); ?>"><?php echo esc_html($title); ?></button>
                <?php 
                endif;
                $step_counter++;
            endforeach; ?>
        </div>
        <?php
        return ob_get_clean();
    }

    private static function get_sidebar_title_by_type($type) {
        $titles = array(
            'essential-chapter' => 'פרק הדין המהותי',
            'discussion-chapter' => 'פרק הדין הדיוני'
        );
        return isset($titles[$type]) ? $titles[$type] : 'פרק';
    }

    public function submit_assignment($request) {
        $course_id = $request->get_param('course_id');
        $assignment_id = $request->get_param('assignment_id');

        $assignment_handler = new LD_True_Exam_Assignment();
        $result = $assignment_handler->submit_assignment($course_id, $assignment_id);

        if (is_wp_error($result)) {
            return $result;
        }

        return new WP_REST_Response(array(
            'success' => true,
            'message' => __('המטלה נשמרה בהצלחה', 'learndash-extender'),
            'data' => $result
        ), 200);
    }

    public function handle_update_assignment_score() {
        if (!isset($_POST['assignment_nonce']) || !isset($_POST['course_id'])) {
            wp_die(__('Invalid request', 'learndash-extender'));
        }

        $course_id = absint($_POST['course_id']);
        
        if (!wp_verify_nonce($_POST['assignment_nonce'], 'update_assignment_score_' . $course_id)) {
            wp_die(__('Security check failed', 'learndash-extender'));
        }

        if (!is_user_logged_in()) {
            wp_redirect(add_query_arg('score_updated', 'error', wp_get_referer()));
            exit;
        }

        $score = isset($_POST['score']) ? floatval($_POST['score']) : null;
        
        if ($score === null || $score < 0 || $score > 20) {
            wp_redirect(add_query_arg('score_updated', 'error', wp_get_referer()));
            exit;
        }

        $user_id = get_current_user_id();
        $assignment_handler = new LD_True_Exam_Assignment();
        
        $assignment_answer = $assignment_handler->get_assignment_answer($course_id, $user_id);
        
        if (!$assignment_answer) {
            wp_redirect(add_query_arg('score_updated', 'error', wp_get_referer()));
            exit;
        }

        $update_result = $assignment_handler->update_assignment_answer($assignment_answer['id'], array(
            'score' => $score,
            'feedback_status' => 'waiting',
            'feedback_at' => current_time('mysql')
        ));

        if ($update_result === false) {
            wp_redirect(add_query_arg('score_updated', 'error', wp_get_referer()));
            exit;
        }

        wp_redirect(add_query_arg('score_updated', 'success', wp_get_referer()));
        exit;
    }

    private static function load_quiz_questions($quiz_id) {
        if (empty($quiz_id)) {
            return array();
        }

        $wp_quiz_questions_map = learndash_get_quiz_questions($quiz_id);
        if (empty($wp_quiz_questions_map)) {
            return array();
        }

        $wp_question_post_ids = array_keys($wp_quiz_questions_map);
        $wp_question_posts_args = array(
            'post_type' => 'sfwd-question',
            'post__in' => $wp_question_post_ids,
            'posts_per_page' => -1,
            'orderby' => 'post__in',
        );
        $wp_question_posts_query = new WP_Query($wp_question_posts_args);
        $wp_question_posts = array();
        if ($wp_question_posts_query->have_posts()) {
            foreach($wp_question_posts_query->get_posts() as $p) {
                $wp_question_posts[$p->ID] = $p;
            }
        }
        wp_reset_postdata();

        $pro_question_ids = array();
        $wp_to_pro_id_map = array();
        foreach ($wp_question_post_ids as $wp_q_id) {
            $pro_id = get_post_meta($wp_q_id, 'question_pro_id', true);
            if (!empty($pro_id)) {
                $pro_question_ids[] = intval($pro_id);
                $wp_to_pro_id_map[$wp_q_id] = intval($pro_id);
            } else {
                $wp_to_pro_id_map[$wp_q_id] = null;
            }
        }
        $pro_question_ids = array_unique(array_filter($pro_question_ids));

        $question_mapper = new WpProQuiz_Model_QuestionMapper();
        $pro_models_map = array();
        if (!empty($pro_question_ids)) {
            $pro_models_array = $question_mapper->fetchById($pro_question_ids);
            if (is_array($pro_models_array)) {
                foreach ($pro_models_array as $model) {
                    if ($model instanceof WpProQuiz_Model_Question) {
                        $pro_models_map[$model->getId()] = $model;
                    }
                }
            } elseif ($pro_models_array instanceof WpProQuiz_Model_Question) {
                $pro_models_map[$pro_models_array->getId()] = $pro_models_array;
            }
        }

        $formatted_questions = array();
        foreach ($wp_quiz_questions_map as $wp_question_id => $position) {
            $question_post = isset($wp_question_posts[$wp_question_id]) ? $wp_question_posts[$wp_question_id] : null;
            if (!$question_post) {
                continue;
            }

            $pro_question_id = isset($wp_to_pro_id_map[$wp_question_id]) ? $wp_to_pro_id_map[$wp_question_id] : null;
            $question_pro = ($pro_question_id && isset($pro_models_map[$pro_question_id])) ? $pro_models_map[$pro_question_id] : null;

            $question_data = array(
                'id' => $wp_question_id,
                'question_pro_id' => $pro_question_id,
                'position' => $position,
                'content' => $question_post->post_content,
                'options' => array()
            );

            if ($question_pro instanceof WpProQuiz_Model_Question) {
                $answer_data_objects = $question_pro->getAnswerData();
                if (!empty($answer_data_objects)) {
                    foreach ($answer_data_objects as $answer) {
                        $question_data['options'][] = array(
                            'text' => $answer->getAnswer(),
                            'correct' => $answer->isCorrect()
                        );
                    }
                }
            }

            $formatted_questions[] = $question_data;
        }

        return $formatted_questions;
    }

    private static function get_step_title_by_type($type, $default_title) {
        $titles = array(
            'assignment' => 'פרק הניסוח המשפטי',
            'essential-chapter' => 'פרק הדין המהותי',
            'discussion-chapter' => 'פרק הדין הדיוני'
        );

        return isset($titles[$type]) ? $titles[$type] : $default_title;
    }

    public static function render_course_exam_card($course_data) {
        static $max_length = 15;
        
        $percentage = $course_data['percentage'];
        $exam_url = add_query_arg(
            array('course_id' => $course_data['course_id'], 'exam_action' => 'start'),
            home_url('true-exam/')
        );
        
        ob_start();
        ?>
        <div class="col-lg-4 col-md-6 col-sm-6 col-10 custom_col mt_26">
            <a href="<?php echo esc_url($exam_url); ?>" class="road_training_item" data-course-id="<?php echo esc_attr($course_data['course_id']); ?>">
                <div class="road_training_content text-center">
                    <h2 class="text05 font600"><?php echo esc_html($course_data['course_title']); ?></h2>
                    <span class="mt_20 font700"><?php echo esc_html($percentage); ?>%</span>
                    <div class="progress">
                        <div class="progress-bar" role="progressbar" style="width: <?php echo esc_attr($percentage); ?>%" aria-valuenow="<?php echo esc_attr($percentage); ?>" aria-valuemin="0" aria-valuemax="100"></div>
                    </div>
                    <?php foreach ($course_data['quizzes'] as $quiz): 
                        $quiz_title = $quiz['title'];
                        if (mb_strlen($quiz_title) > $max_length) {
                            $quiz_title = mb_substr($quiz_title, 0, $max_length) . '...';
                        }
                    ?>
                    <?php if($quiz['status']['status'] === 'completed'): ?>
                        <p class="text01 font500 mt_20">
                            <?php echo esc_html($quiz['status']['score'] . '/' . $quiz['total']); ?> <?php echo esc_html($quiz_title); ?>
                        </p>
                    <?php else: ?>
                        <p class="text01 font500 mt_20">
                            <?php echo esc_html($quiz['completed'] . '/' . $quiz['total']); ?> <?php echo esc_html($quiz_title); ?>
                        </p>
                    <?php endif; ?>
                    <?php endforeach; ?>
                </div>
            </a>
        </div>
        <?php
        return ob_get_clean();
    }

    public static function clear_cache() {        
        global $wpdb;
        $wpdb->query(
            $wpdb->prepare(
                "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s",
                '_transient_ld_exam_' . self::$user_id . '_%'
            )
        );
        
        self::$cache = [];
    }

    public function render_score_summary_box($course_id) {
        $tabs = self::get_exam_tabs_from_course($course_id);
        $section_scores = [];
        $total_earned = 0;
        $total_possible = 0;
        $has_assignment_score = true;

        foreach ($tabs as $tab) {
            if ($tab['type'] === 'assignment') {
                $score_data = $this->process_assignment_score($tab, $course_id);
                $section_scores[] = $score_data['section'];
                
                if ($score_data['section']['score'] === '---') {
                    $has_assignment_score = false;
                }
                
                $total_earned += $score_data['earned'];
                $total_possible += $score_data['possible'];
                continue;
            }

            if ($tab['type'] === 'essential-chapter' || $tab['type'] === 'discussion-chapter') {
                $score_data = $this->process_quiz_score($tab);
                if ($score_data) {
                    $section_scores[] = $score_data['section'];
                    $total_earned += $score_data['earned'];
                    $total_possible += $score_data['possible'];
                }
            }
        }

        if (!$has_assignment_score) {
            $overall_score = 'incomplete';
        } else {
            $overall_score = $total_possible > 0 ? round(($total_earned / $total_possible) * 100) : '--';
        }

        return $this->render_score_box_html($overall_score, $section_scores);
    }

    private function process_assignment_score($tab, $course_id) {
        $assignment_id = $tab['quiz_id'] ?? 0;
        
        if ($assignment_id === 0) {
            return [
                'section' => ['title' => $tab['title'], 'score' => '---'],
                'earned' => 0,
                'possible' => 0
            ];
        }
        
        $assignment_handler = new LD_True_Exam_Assignment();
        $assignment_answer = $assignment_handler->get_assignment_answer($course_id, get_current_user_id());
        
        if (!$assignment_answer || !isset($assignment_answer['score']) || $assignment_answer['score'] === null) {
            return [
                'section' => ['title' => $tab['title'], 'score' => '---'],
                'earned' => 0,
                'possible' => 0
            ];
        }
        
        $assignment = $assignment_handler->get_assignment($assignment_id);
        $total_questions = intval($assignment['total_question'] ?? 20);
        $score = floatval($assignment_answer['score']);
        
        return [
            'section' => [
                'title' => $tab['title'],
                'score' => $score . '/' . $total_questions
            ],
            'earned' => $score,
            'possible' => $total_questions
        ];
    }

    private function process_quiz_score($tab) {
        try {
            $quiz_data = new LD_Extender_Quiz_Data($tab['quiz_id']);
            $stats = $quiz_data->ld_interactive_get_quiz_statistics_display_data();
            
            if (!isset($stats['userScoreFraction']) || $stats['userScoreFraction'] === 'N/A') {
                return null;
            }
            
            $parts = explode('/', $stats['userScoreFraction']);
            
            return [
                'section' => [
                    'title' => $tab['title'],
                    'score' => $stats['userScoreFraction']
                ],
                'earned' => count($parts) === 2 ? intval($parts[0]) : 0,
                'possible' => count($parts) === 2 ? intval($parts[1]) : 0
            ];
        } catch (Exception $e) {
            return null;
        }
    }

    private function render_score_box_html($overall_score, $section_scores) {
        ob_start();
        ?>
        <div class="score_summary_box">
            <div class="score_item total_section">
                <?php if ($overall_score === 'incomplete'): ?>
                    <h3 class="font700">--</h3>
                    <p class="text04">
                        ציון כולל בבחינה
                        <i class="fal fa-info-circle red_color mt_5 ml_5" style="margin-right: 5px;"></i>
                    </p>
                <?php else: ?>
                    <h3 class="font700"><?php echo esc_html($overall_score); ?></h3>
                    <p class="text04 font500">
                        ציון כולל בבחינה
                        <?php if ($overall_score === '--'): ?>
                        <i class="fal fa-info-circle red_color mt_5 ml_5" style="margin-right: 5px;"></i>
                        <?php endif; ?>
                    </p>
                <?php endif; ?>
            </div>
            <?php if (!empty($section_scores)): ?>
                <div class="score_separator"></div>
                <?php foreach ($section_scores as $section): ?>
                    <div class="score_item">
                        <h3 class="font700"><?php echo esc_html($section['score']); ?></h3>
                        <p class="text04 font500"><?php echo esc_html('ציון ב' . $section['title']); ?></p>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
        <?php
        return ob_get_clean();
    }

    public function calculate_quiz_statistic_html($quiz_data, $quiz_id)
    {
        $stats_data = $quiz_data->ld_interactive_get_quiz_statistics_display_data();
        
        $mentalResilienceScore = isset($stats_data['mentalResilienceScore']) ? $stats_data['mentalResilienceScore'] : 'N/A';
        
        ob_start();
        ?>
        <div class="col-xl-3 col-lg-4 col-md-5 col-sm-6 diuni_train_order1 custom_col3 mt_30">
            <div class="diuni_training_item h-100">
                <div class="text-center">
                    <h3 class="text05 font700">ציון</h3>
                </div>
                <nav>
                    <div class="nav" id="ld-interactive-score-nav-tab" role="tablist">
                        <button class="active font700" id="nav-score-numeric-tab-<?php echo esc_attr($quiz_id) ?>" data-toggle="tab" data-target="#nav-score-numeric-<?php echo esc_attr($quiz_id) ?>" type="button" role="tab" aria-controls="nav-score-numeric-<?php echo esc_attr($quiz_id) ?>" aria-selected="true"><span></span>מספרי </button>
                        <button class="font700" id="nav-score-answers-tab-<?php echo esc_attr($quiz_id) ?>" data-toggle="tab" data-target="#nav-score-answers-<?php echo esc_attr($quiz_id) ?>" type="button" role="tab" aria-controls="nav-score-answers-<?php echo esc_attr($quiz_id) ?>" aria-selected="false"><span></span>תשובות  </button>
                    </div>
                </nav>
                <div class="tab-content" id="nav-tabContentScore">
                    <div class="tab-pane fade show active" id="nav-score-numeric-<?php echo esc_attr($quiz_id) ?>" role="tabpanel" aria-labelledby="nav-score-numeric-tab">
                        <table class="w-100">
                            <tbody>
                                <tr><td>הציון שלי</td><td id="userScoreNumeric"><?php echo esc_html( $stats_data['userScoreNumeric'] ); ?></td></tr>
                                <!-- <tr><td>ציון ממוצע</td><td id="averageScoreNumeric"><?php echo esc_html( $stats_data['averageScoreNumeric'] ); ?></td></tr> -->
                                <tr><td>ציון תקין</td><td id="passingScoreNumeric"><?php echo esc_html( $stats_data['passingScoreNumeric'] ); ?></td></tr>
                            </tbody>
                        </table>
                    </div>
                    <div class="tab-pane fade" id="nav-score-answers-<?php echo esc_attr($quiz_id) ?>" role="tabpanel" aria-labelledby="nav-score-answers-tab">
                        <table class="w-100">
                            <tbody>
                                <tr><td>הציון שלי</td><td id="userScoreFraction"><?php echo esc_html( $stats_data['userScoreFraction'] ); ?></td></tr>
                                <!-- <tr><td>ציון ממוצע</td><td id="averageScoreFraction"><?php echo esc_html( $stats_data['averageScoreFraction'] ); ?></td></tr> -->
                                <tr><td>ציון תקין</td><td id="passingScoreFraction"><?php echo esc_html( $stats_data['passingScoreFraction'] ); ?></td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-6 col-lg-8 col-md-7 custom_col3 diuni_train_order2 mt_30">
            <div class="diuni_training_item diuni_training_item02 h-100">
                <div class="text-center">
                    <h3 class="text05 font700">מדד ביטחון</h3>
                </div>
                <table class="w-100 text-center">
                    <thead>
                        <tr>
                            <th><p class="mt_30 font700"><img class="diuni_table_icon" src="<?php echo LD_INTERACTIVE_TRAINING_PLUGIN_URL; ?>assets/img/stamp_icon.svg" alt="stamp_icon">חותמת</p></th>
                            <th><p class="mt_30 font700"><img class="diuni_table_icon" src="<?php echo LD_INTERACTIVE_TRAINING_PLUGIN_URL; ?>assets/img/diceroll_icon.svg" alt="stamp_icon">רולטה</p></th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>
                                <div class="d-flex align-items-center justify-content-center">
                                    <div class="text-center w-100 mt_20">
                                        <div class="d-inline-flex justify-content-center align-items-center"><p>אחוז שאלות</p><div class="tooltip_icon" data-toggle="tooltip" data-placement="top" title="אחוז השאלות שסומנו כשאלות בטוחות "><i class="fal fa-question-circle fa-fw"></i></div></div>
                                        <p class="mt_15" id="stampQuestionsPercent"><?php echo esc_html( $stats_data['stampQuestionsPercent'] ); ?></p>
                                    </div>
                                    <div class="text-center w-100 mt_20">
                                        <div class="d-inline-flex justify-content-center align-items-center"><p>ציון</p><div class="tooltip_icon" data-toggle="tooltip" data-placement="top" title="הציון בשאלות הבטוחות "><i class="fal fa-question-circle fa-fw"></i></div></div>
                                        <p class="mt_15" id="stampQuestionsScore"><?php echo esc_html( $stats_data['stampQuestionsScore'] ); ?></p>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div class="d-flex align-items-center justify-content-center">
                                    <div class="text-center w-100 mt_20">
                                        <div class="d-inline-flex justify-content-center align-items-center"><p>אחוז שאלות</p><div class="tooltip_icon" data-toggle="tooltip" data-placement="top" title="אחוז השאלות שניחשנו בלי להתבסס על שום ידע "><i class="fal fa-question-circle fa-fw"></i></div></div>
                                        <p class="mt_15" id="rouletteQuestionsPercent"><?php echo esc_html( $stats_data['rouletteQuestionsPercent'] ); ?></p>
                                    </div>
                                    <div class="text-center w-100 mt_20">
                                        <div class="d-inline-flex justify-content-center align-items-center"><p>ציון</p><div class="tooltip_icon" data-toggle="tooltip" data-placement="top" title="הציון בשאלות שניחשנו בלי להתבסס על שום ידע "><i class="fal fa-question-circle fa-fw"></i></div></div>
                                        <p class="mt_15" id="rouletteQuestionsScore"><?php echo esc_html( $stats_data['rouletteQuestionsScore'] ); ?></p>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
        <div class="col-xl-3 col-lg-4 col-md-5 col-sm-6 diuni_train_order3 custom_col3 mt_30">
            <div
                class="diuni_training_item d-flex flex-column align-items-center justify-content-center h-100">
                <div class="d-flex align-items-center flex-wrap">
                    <h3 class="text05 font700">מדד חוסן מנטלי</h3>
                    <div class="tooltip_icon" data-toggle="tooltip" data-placement="top"
                        title="רמת התפקוד שלך במצב של חוסר ידע"><i
                            class="fal fa-question-circle fa-fw"></i>
                    </div>
                </div>
                <p class="red_color my-2"><?php echo esc_html($mentalResilienceScore); ?></p>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }

    public function get_section_tab_content($request) {
        try {
            $course_id = $request->get_param('course_id');
            $tab = $request->get_param('tab');
            $quiz_id = $request->get_param('quiz_id');

            $quiz_data = new LD_Extender_Quiz_Data($quiz_id);
            $exam_table = $quiz_data->render_table(true, true);
            $stat_html = $this->calculate_quiz_statistic_html($quiz_data, $quiz_id);

            return rest_ensure_response(array(
                'success' => true,
                'tab' => $tab,
                'exam_table' => $exam_table,
                'stat_html' => $stat_html
            ));
        } catch (Exception $e) {
            return rest_ensure_response(array(
                'success' => false,
                'message' => $e->getMessage(),
                'exam_table' => '<div class="error text-center p-4"><p>שגיאה בטעינת התוכן: ' . esc_html($e->getMessage()) . '</p></div>'
            ));
        }
    }
}