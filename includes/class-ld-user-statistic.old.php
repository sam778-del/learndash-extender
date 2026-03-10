<?php
if (!defined('ABSPATH')) {
    exit;
}

class UserStatistic {
    private $user_id;
    private static $cache = [];
    private static $cache_duration = 300;
    
    public function __construct($user_id = null)
    {
        $this->user_id = $user_id ? $user_id : get_current_user_id();
        add_action('rest_api_init', array($this, 'register_rest_routes'));
    }

    public function register_rest_routes() {
        register_rest_route('ld-interactive/v1', '/road-training', [
            'methods' => 'GET',
            'callback' => [$this, 'get_road_training_data'],
            'permission_callback' => function() {
                return is_user_logged_in();
            }
        ]);

        register_rest_route('ld-interactive/v1', '/study-legislation', [
            'methods' => 'GET',
            'callback' => [$this, 'get_study_legislation_data'],
            'permission_callback' => function() {
                return is_user_logged_in();
            }
        ]);
    }

    public function get_road_training_data(WP_REST_Request $request)
    {
        try {
            $type = sanitize_text_field($request->get_param('type'));
            $cache_key = 'road_training_' . $this->user_id . '_' . $type; 
            $cached = wp_cache_get($cache_key, 'ld_interactive');
            
            if ($cached !== false) {
                return new WP_REST_Response($cached, 200);
            }
            
            $my_overall_average = $this->my_overall_average($type);
            // $all_users_average = $this->get_all_users_average();
            $discussion_chapter_data = $this->discussion_chapter();
            $essential_chapter_data = $this->essential_chapter();
            $exam_data = $this->exam_data($type);
            
            $response_data = [
                'status' => true,
                'my_overall_average' => $my_overall_average,
                // 'all_users_average' => $all_users_average,
                'discussion_chapter_html' => $this->render_all_quiz_statistics($discussion_chapter_data),
                'essential_chapter_html' => $this->render_all_quiz_statistics($essential_chapter_data),
                'exam_html' => $this->render_all_quiz_statistics($exam_data, $type),
            ];
            
            wp_cache_set($cache_key, $response_data, 'ld_interactive', self::$cache_duration);
            
            return new WP_REST_Response($response_data, 200);
        } catch (Exception $e) {
            return new WP_REST_Response([
                'status' => false,
                'message' => 'Failed to retrieve road training data: ' . $e->getMessage()
            ], 500);
        }
    }

    public function get_study_legislation_data()
    {
        try {
            $cache_key = 'study_legislation_' . $this->user_id;
            $cached = wp_cache_get($cache_key, 'ld_interactive');
            
            if ($cached !== false) {
                return new WP_REST_Response($cached, 200);
            }
            
            $true_false_html = $this->render_all_true_false_quiz_statistics();
            
            $response_data = [
                'status' => true,
                'true_false_statistics_html' => $true_false_html
            ];
            
            wp_cache_set($cache_key, $response_data, 'ld_interactive', self::$cache_duration);
            
            return new WP_REST_Response($response_data, 200);
        } catch (Exception $e) {
            return new WP_REST_Response([
                'status' => false,
                'message' => 'Failed to retrieve study legislation data: ' . $e->getMessage()
            ], 500);
        }
    }

    private function process_chapter_data($courses, $type = '')
    {
        $result = [
            'courses' => $courses,
            'quiz_statistics' => [],
            'is_assignment' => false
        ];
        
        foreach ($courses as $course) {
            foreach ($course['quizzes'] as $quiz) {
                $quiz_id = $quiz['id'];
                
                if (isset($quiz['is_assignment']) && isset($quiz['assignment_id']) && $quiz['assignment_id'] !== 0) {
                    $result['is_assignment'] = true;
                    $result['quiz_statistics'][$quiz_id] = $this->process_assignment_quiz($quiz, $course['id']);
                    continue;
                }
                
                $quiz_cache_key = 'quiz_data_' . $quiz_id . '_' . $this->user_id;
                $cached_quiz = wp_cache_get($quiz_cache_key, 'ld_interactive');
                
                if ($cached_quiz !== false) {
                    $result['quiz_statistics'][$quiz_id] = $cached_quiz;
                    continue;
                }
                
                $quiz_result = $this->process_regular_quiz($quiz_id, $quiz['title']);
                
                if ($quiz_result) {
                    $result['quiz_statistics'][$quiz_id] = $quiz_result;
                    wp_cache_set($quiz_cache_key, $quiz_result, 'ld_interactive', self::$cache_duration);
                }
            }
        }
        
        return $result;
    }

    private function process_assignment_quiz($quiz, $course_id)
    {
        $assignment_stats = null;
        
        if (isset($quiz['assignment_id']) && $quiz['assignment_id'] !== 0) {
            if (!empty($quiz['status']['score']) && $quiz['status']['score'] != 0) {
                $assignment_handler = new LD_True_Exam_Assignment();
                $assignment_stats = $assignment_handler->get_assignment_statistics($quiz['assignment_id'], $this->user_id, $course_id);
            }
        }
        
        return $this->build_quiz_result([
            'quiz_title' => $quiz['title'],
            'average_grade' => $assignment_stats['grade'] ?? 0,
            'score' => $assignment_stats['score'] ?? 0,
            'total_possible_score' => $assignment_stats['total_obtainable'] ?? 0,
            'userScoreFraction' => $assignment_stats 
                ? ($assignment_stats['score'] ?? 0) . '/' . ($assignment_stats['total_obtainable'] ?? 0)
                : '0/20',
            'is_assignment' => true,
            'assignment_id' => $quiz['assignment_id'] ?? 0
        ]);
    }

    private function process_regular_quiz($quiz_id, $quiz_title)
    {
        $quiz_data = new LD_Extender_Quiz_Data($quiz_id);
        $statistic_ref_id = $quiz_data->get_statistic_ref_id();
        
        if (!$statistic_ref_id) {
            return null;
        }
        
        $average_time = $quiz_data->averageTimePerQuestion($statistic_ref_id);
        $quiz_stats = $quiz_data->ld_interactive_get_quiz_statistics_display_data();
        $question_data = $quiz_data->get_question_data();
        $mental_resilience = $quiz_data->calculate_mental_resilience_metric();
        
        return $this->build_quiz_result([
            'quiz_title' => $quiz_title,
            'average_time_per_question' => [
                'average_seconds' => $average_time,
                'formatted_time' => $average_time !== null ? sprintf('%02d:%02d', floor($average_time / 60), round($average_time) % 60) : 'N/A'
            ],
            'total_quiz_time' => $quiz_stats['totalQuizTime'] ?? 'N/A',
            'average_grade' => $quiz_stats['userScoreNumeric'] ?? 'N/A',
            'score' => $quiz_stats['status']['score'] ?? 0,
            'total_possible_score' => $quiz_stats['status']['total_points'] ?? 0,
            'userScoreFraction' => $quiz_stats['userScoreFraction'] ?? '',
            'stamp_questions_percent' => $quiz_stats['stampQuestionsPercent'] ?? '0%',
            'stamp_questions_score' => $quiz_stats['stampQuestionsScore'] ?? 'N/A',
            'roulette_questions_percent' => $quiz_stats['rouletteQuestionsPercent'] ?? '0%',
            'roulette_questions_score' => $quiz_stats['rouletteQuestionsScore'] ?? 'N/A',
            'mental_resilience' => [
                'score' => $mental_resilience['normalized_score'] ?? null,
                'classification' => $mental_resilience['classification'] ?? 'N/A',
                'message' => $mental_resilience['message'] ?? ''
            ],
            'action_stats' => $question_data['action_stats'] ?? []
        ]);
    }

    private function build_quiz_result($data)
    {
        return array_merge([
            'quiz_title' => '',
            'average_time_per_question' => [
                'average_seconds' => null,
                'formatted_time' => 'N/A'
            ],
            'total_quiz_time' => 'N/A',
            'average_grade' => 0,
            'score' => 0,
            'total_possible_score' => 0,
            'userScoreFraction' => '0/0',
            'stamp_questions_percent' => '0%',
            'stamp_questions_score' => 'N/A',
            'roulette_questions_percent' => '0%',
            'roulette_questions_score' => 'N/A',
            'mental_resilience' => [
                'score' => null,
                'classification' => 'N/A',
                'message' => ''
            ],
            'action_stats' => []
        ], $data);
    }

    public function get_chapter_data($type = '')
    {
        $cache_key = 'chapter_data_' . $type . '_' . $this->user_id;
        $cached = wp_cache_get($cache_key, 'ld_interactive');
        
        if ($cached !== false) {
            return $cached;
        }
        
        $tag_filter = LD_Admin_Statistics::get_tag_filter_by_type($type);
        $quiz_type = self::get_road_training_type($type);
        
        $courses = LD_Extender_Data::get_user_courses($tag_filter, '', $quiz_type, $this->user_id);
        $result = $this->process_chapter_data($courses, $type);
        
        wp_cache_set($cache_key, $result, 'ld_interactive', self::$cache_duration);
        return $result;
    }

    public function discussion_chapter($type = '')
    {
        return $this->get_chapter_data('discussion-chapter');
    }

    public function essential_chapter($type = '')
    {
        return $this->get_chapter_data('essential-chapter');
    }

    public function exam_data($type = 'exam')
    {
        return $this->get_chapter_data($type);
    }

    public static function get_road_training_type($type = '') {
        switch ($type) {
            case 'true_false':
                return 'true_false';
            case 'exam':
                return 'exam';
            case 'exam-essential-chapter':
                return 'exam';
            case 'exam-discussion-chapter':
                return 'exam';
            case 'legal-drafting':
                return 'exam';
            default:
                return '';
        }
    }

    public function my_overall_average($type = '')
    {
        $cache_key = 'user_avg_' . $this->user_id . '_' . $type;
        
        if (isset(self::$cache[$cache_key])) {
            return self::$cache[$cache_key];
        }
        
        $cached = wp_cache_get($cache_key, 'ld_interactive');
        if ($cached !== false) {
            self::$cache[$cache_key] = $cached;
            return $cached;
        }

        $ldAdminStatistic = LD_Admin_Statistics::get_tag_filter_by_type($type);
        $quiz_type = self::get_road_training_type($type);
        
        $all_courses = LD_Extender_Data::get_user_courses($ldAdminStatistic, '', $quiz_type, $this->user_id);
        
        $total_score = 0;
        $total_possible = 0;
        $total_quizzes = 0;
        $total_grade = 0;
        $standard_grade = 0;
        foreach ($all_courses as $course) {
            if(isset($course['is_course_completed']) && $quiz_type === 'exam' && $course['is_course_completed'] !== true) {
                continue;
            }

            foreach ($course['quizzes'] as $quiz) {
                $quiz_id = $quiz['id'];

                if (isset($quiz['is_assignment']) && isset($quiz['assignment_id']) && $quiz['assignment_id'] !== 0) {
                    if (empty($quiz['status']['score']) || $quiz['status']['score'] == 0) {
                        continue;
                    }
                    $assignment_handler = new LD_True_Exam_Assignment();
                    $assignment_stats = $assignment_handler->get_assignment_statistics($quiz['assignment_id'], $this->user_id, $course['id']);
                    
                    if ($assignment_stats) {
                        $total_score += $assignment_stats['score'];
                        $total_possible += $assignment_stats['total_obtainable'];
                        $total_grade += $assignment_stats['grade'];
                        $standard_grade += $assignment_stats['standard_grade'];
                        $total_quizzes++;
                    }
                    continue;
                }

                if (isset($quiz['status']['score'], $quiz['status']['total_points'])) {
                    $total_score += $quiz['status']['score'];
                    $total_possible += $quiz['status']['total_points'];
                    $total_quizzes++;

                    $quiz_data = new LD_Extender_Quiz_Data($quiz_id);
                    $quiz_stats = $quiz_data->ld_interactive_get_quiz_statistics_display_data();

                    if(isset($quiz_stats['userScoreNumeric']) && is_numeric($quiz_stats['userScoreNumeric'])) {
                        $total_grade += $quiz_stats['userScoreNumeric'];
                    }

                    $standard_grade += get_field('standard_grade', $quiz_id) 
                        ?: get_field('standard_grade') 
                        ?: 0;
                }
            }
        }
        
        $result = [
            // 'average' => $total_possible > 0 ? round($total_grade / $total_quizzes) : 0,
            'average' => $total_possible > 0 ? round(($total_score / $total_possible) * 100) : 0,
            'average_standard_grade' => $standard_grade > 0 ? round($standard_grade / $total_quizzes) : 0,
            'total_score' => $total_score,
            'total_grade' => $total_grade,
            'total_possible' => $total_possible,
            'total_quizzes' => $total_quizzes
        ];
        wp_cache_set($cache_key, $result, 'ld_interactive', self::$cache_duration);
        self::$cache[$cache_key] = $result;
        
        return $result;
    }

    public function get_all_users_average($type = '')
    {
        $cache_key = 'all_users_avg_' . $type;
        
        if (isset(self::$cache[$cache_key])) {
            return self::$cache[$cache_key];
        }
        
        $cached = wp_cache_get($cache_key, 'ld_interactive');
        if ($cached !== false) {
            self::$cache[$cache_key] = $cached;
            return $cached;
        }
        
        global $wpdb;
        
        $users_with_activity = $wpdb->get_col("
            SELECT DISTINCT user_id
            FROM {$wpdb->prefix}learndash_user_activity
            WHERE activity_type = 'quiz'
        ");
        
        if (empty($users_with_activity)) {
            $result = [
                'average' => 0,
                'total_users' => 0,
                'total_quizzes' => 0
            ];
            wp_cache_set($cache_key, $result, 'ld_interactive', 600);
            return $result;
        }
        
        $total_score = 0;
        $total_possible = 0;
        $total_quizzes = 0;
        $total_grade = 0;
        $valid_users = 0;
        
        foreach ($users_with_activity as $user_id) {
            $user_cache_key = 'user_avg_' . $user_id . '_' . $type;
            
            $user_data = wp_cache_get($user_cache_key, 'ld_interactive');
            if ($user_data === false) {
                $user_stat = new UserStatistic($user_id);
                $user_data = $user_stat->my_overall_average($type);
            }
            
            if ($user_data['total_possible'] > 0) {
                $total_score += $user_data['total_score'];
                $total_possible += $user_data['total_possible'];
                $total_quizzes += $user_data['total_quizzes'];
                $total_grade += $user_data['total_grade'];
                $valid_users++;
            }
        }
        
        $result = [
            'average' => $total_possible > 0 ? round($total_grade / $total_quizzes) : 0,
            'total_users' => $valid_users,
            'total_quizzes' => $total_quizzes,
            'total_score' => $total_score,
            'total_possible' => $total_possible
        ];
        
        wp_cache_set($cache_key, $result, 'ld_interactive', 600);
        self::$cache[$cache_key] = $result;
        
        return $result;
    }

    public function render_course_statistics_card($course, $quizzes_completed, $is_assignment = false)
    {
        $total_quizzes = count($quizzes_completed);
        $total_avg_grade = 0;
        $user_score = 0;
        $total_possible_score = 0;
        $total_stamp_percent = 0;
        $total_stamp_score = 0;
        $total_roulette_percent = 0;
        $total_roulette_score = 0;
        $mental_resilience_scores = [];
        
        foreach ($quizzes_completed as $quiz_data) {
            $stats = $quiz_data['stats'];
            
            if (isset($stats['average_grade']) && is_numeric($stats['average_grade'])) {
                $total_avg_grade += $stats['average_grade'];
            }

            if (isset($stats['score']) && is_numeric($stats['score'])) {
                $user_score += $stats['score'];
            }

            if (isset($stats['total_possible_score']) && is_numeric($stats['total_possible_score'])) {
                $total_possible_score += $stats['total_possible_score'];
            }
            
            $stamp_percent = isset($stats['stamp_questions_percent']) ? 
                intval(str_replace('%', '', $stats['stamp_questions_percent'])) : 0;
            $stamp_score = isset($stats['stamp_questions_score']) && 
                is_numeric($stats['stamp_questions_score']) ? 
                $stats['stamp_questions_score'] : 0;
            
            $total_stamp_percent += $stamp_percent;
            $total_stamp_score += $stamp_score;
            
            $roulette_percent = isset($stats['roulette_questions_percent']) ? 
                intval(str_replace('%', '', $stats['roulette_questions_percent'])) : 0;
            $roulette_score = isset($stats['roulette_questions_score']) && 
                is_numeric($stats['roulette_questions_score']) ? 
                $stats['roulette_questions_score'] : 0;
            
            $total_roulette_percent += $roulette_percent;
            $total_roulette_score += $roulette_score;
            
            if (isset($stats['mental_resilience']['score']) && 
                is_numeric($stats['mental_resilience']['score'])) {
                $mental_resilience_scores[] = $stats['mental_resilience']['score'];
            }
        }
        
        // $avg_grade = $total_quizzes > 0 ? round($total_avg_grade / $total_quizzes) : 0;
        $avg_grade = $total_possible_score > 0 ? round(($user_score / $total_possible_score) * 100) : 0;
        $avg_stamp_percent = $total_quizzes > 0 ? round($total_stamp_percent / $total_quizzes) : 0;
        $avg_stamp_score = $total_quizzes > 0 ? round($total_stamp_score / $total_quizzes) : 0;
        $avg_roulette_percent = $total_quizzes > 0 ? round($total_roulette_percent / $total_quizzes) : 0;
        $avg_roulette_score = $total_quizzes > 0 ? round($total_roulette_score / $total_quizzes) : 0;
        
        $avg_mental_resilience = 'N/A';
        $mental_resilience_message = '';
        if (!empty($mental_resilience_scores)) {
            $avg_score = array_sum($mental_resilience_scores) / count($mental_resilience_scores);
            if ($avg_score >= 0.8) {
                $avg_mental_resilience = 'גבוה 🟢';
                $mental_resilience_message = 'הביצועים שלך נשארו יציבים גם לאחר שניחשת שאלות ללא ידע קודם.';
            } elseif ($avg_score >= 0.4) {
                $avg_mental_resilience = 'בינוני 🟡';
                $mental_resilience_message = 'נרשמה ירידה מסוימת בביצועים לאחר שניחשת שאלות ללא ידע קודם.';
            } else {
                $avg_mental_resilience = 'נמוך 🔴';
                $mental_resilience_message = 'נרשמה ירידה משמעותית בביצועים לאחר שניחשת שאלות ללא ידע קודם.';
            }
        }
        
        ob_start();
        ?>
        <div class="col-xl-6 col-lg-6 col-md-6 custom_col3 diuni_train_order2 mt_30">
            <div class="diuni_training_item diuni_training_item02 h-100">

                <div class="statistic_card_header">
                    <div class="text-right">
                        <h3 class="text05 font700"><?php echo esc_html($course['title']); ?></h3>
                    </div>
                    <div class="text-right mt_20">
                        <p class="text01 font700">ציון ממוצע: <?php echo esc_html($avg_grade); ?></p>
                    </div>
                </div>

                <div class="text-right mt_30">
                    <h3 class="text05 font700">מדד ביטחון</h3>
                </div>
                <div class="row custom_row3">
                    <div class="statistic_column_card statistic_column_white">
                        <p class="mt_30 font700 text-center"><img class="diuni_table_icon ml_10" src="<?php echo LD_INTERACTIVE_TRAINING_PLUGIN_URL; ?>assets/img/stamp_icon.svg" alt="stamp_icon">חותמת</p>
                        <div class="d-flex align-items-center justify-content-center">
                            <div class="text-center w-100 mt_20">
                                <div class="d-inline-flex justify-content-center align-items-center">
                                    <p>אחוז שאלות</p>
                                </div>
                                <p class="mt_15"><?php echo esc_html($avg_stamp_percent); ?>%</p>
                            </div>
                            <div class="text-center w-100 mt_20">
                                <div class="d-inline-flex justify-content-center align-items-center">
                                    <p>ציון</p>
                                </div>
                                <p class="mt_15"><?php echo esc_html($avg_stamp_score); ?></p>
                            </div>
                        </div>
                    </div>
                    <div class="statistic_column_card statistic_column_white">
                        <p class="mt_30 font700 text-center"><img class="diuni_table_icon ml_10" src="<?php echo LD_INTERACTIVE_TRAINING_PLUGIN_URL; ?>assets/img/diceroll_icon.svg" alt="stamp_icon">רולטה</p>
                        <div class="d-flex align-items-center justify-content-center">
                            <div class="text-center w-100 mt_20">
                                <div class="d-inline-flex justify-content-center align-items-center">
                                    <p>אחוז שאלות</p>
                                </div>
                                <p class="mt_15"><?php echo esc_html($avg_roulette_percent); ?>%</p>
                            </div>
                            <div class="text-center w-100 mt_20">
                                <div class="d-inline-flex justify-content-center align-items-center">
                                    <p>ציון</p>
                                </div>
                                <p class="mt_15"><?php echo esc_html($avg_roulette_score); ?></p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="statistic_card_footer">
                    <div class="d-flex align-items-center justify-content-between">
                        <div class="d-flex align-items-center">
                            <p class="text01 font700">מדד חוסן מנטלי</p>
                            <div class="tooltip_icon ml_10" data-toggle="tooltip" data-placement="top" title="<?php echo esc_attr($mental_resilience_message); ?>">
                                <i class="fal fa-question-circle fa-fw"></i>
                            </div>
                        </div>
                        <p class="text01"><?php echo esc_html($avg_mental_resilience); ?></p>
                    </div>
                </div>
                <div class="statistic_card_footer mt_15">
                    <div class="text-right">
                        <h3 class="text05 font700">אימונים שהושלמו</h3>
                    </div>
                    <?php foreach ($quizzes_completed as $quiz_data): ?>
                        <div class="d-flex align-items-center justify-content-between mt_10">
                            <div class="quiz-title-preview">
                                <span class="short-title"><?php 
                                    $full_title = $quiz_data['quiz_title'];
                                    $short_title = mb_strlen($full_title) > 30 ? mb_substr($full_title, 0, 30) . '...' : $full_title;
                                    echo esc_html($short_title); 
                                ?></span>
                                <?php if (mb_strlen($full_title) > 30): ?>
                                    <a href="#" class="show-more-link" onclick="event.preventDefault(); var parent = this.closest('.quiz-title-preview'); parent.querySelector('.short-title').style.display = parent.querySelector('.short-title').style.display === 'none' ? 'inline' : 'none'; parent.querySelector('.full-title').style.display = parent.querySelector('.full-title').style.display === 'none' ? 'inline' : 'none'; this.textContent = this.textContent === 'הצג עוד' ? 'הצג פחות' : 'הצג עוד';">הצג עוד</a>
                                    <span class="full-title" style="display:none;"><?php echo esc_html($full_title); ?></span>
                                <?php endif; ?>
                            </div>
                            <div class="d-flex align-items-center">
                                <i class="fas fa-check check-icon ml_10"></i>
                                <p>
                                    <?php 
                                        echo esc_html($quiz_data['stats']['userScoreFraction'] . ' נכונות'); 
                                    ?>
                                </p>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }

    public function render_quiz_statistics_card($quiz_stats, $quiz_title, $course_title)
    {
        ob_start();
        ?>
        <div class="col-xl-6 col-lg-6 col-md-6 custom_col3 diuni_train_order2 mt_30">
            <div class="diuni_training_item diuni_training_item02 h-100">

                <div class="statistic_card_header">
                    <div class="text-right">
                        <h3 class="text05 font700"><?php echo esc_html($course_title); ?></h3>
                    </div>
                    <div class="text-right mt_20">
                        <p class="text01 font700">ציון ממוצע: <?php echo esc_html($quiz_stats['average_grade']); ?></p>
                    </div>
                </div>

                <div class="text-right mt_30">
                    <h3 class="text05 font700">מדד ביטחון</h3>
                </div>
                <div class="row custom_row3">
                    <div class="statistic_column_card statistic_column_white">
                        <p class="mt_30 font700 text-center"><img class="diuni_table_icon ml_10" src="<?php echo LD_INTERACTIVE_TRAINING_PLUGIN_URL; ?>assets/img/stamp_icon.svg" alt="stamp_icon">חותמת</p>
                        <div class="d-flex align-items-center justify-content-center">
                            <div class="text-center w-100 mt_20">
                                <div class="d-inline-flex justify-content-center align-items-center">
                                    <p>אחוז שאלות</p>
                                </div>
                                <p class="mt_15"><?php echo esc_html($quiz_stats['stamp_questions_percent']); ?></p>
                            </div>
                            <div class="text-center w-100 mt_20">
                                <div class="d-inline-flex justify-content-center align-items-center">
                                    <p>ציון</p>
                                </div>
                                <p class="mt_15"><?php echo esc_html($quiz_stats['stamp_questions_score']); ?></p>
                            </div>
                        </div>
                    </div>
                    <div class="statistic_column_card statistic_column_white">
                        <p class="mt_30 font700 text-center"><img class="diuni_table_icon ml_10" src="<?php echo LD_INTERACTIVE_TRAINING_PLUGIN_URL; ?>assets/img/diceroll_icon.svg" alt="stamp_icon">רולטה</p>
                        <div class="d-flex align-items-center justify-content-center">
                            <div class="text-center w-100 mt_20">
                                <div class="d-inline-flex justify-content-center align-items-center">
                                    <p>אחוז שאלות</p>
                                </div>
                                <p class="mt_15"><?php echo esc_html($quiz_stats['roulette_questions_percent']); ?></p>
                            </div>
                            <div class="text-center w-100 mt_20">
                                <div class="d-inline-flex justify-content-center align-items-center">
                                    <p>ציון</p>
                                </div>
                                <p class="mt_15"><?php echo esc_html($quiz_stats['roulette_questions_score']); ?></p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- <div class="statistic_card_analysis mt_30">
                    <div class="text-right">
                        <h3 class="text05 font700">ניתוח התוצאות שלי</h3>
                    </div>
                    <div class="text-right mt_20">
                        <div class="d-flex align-items-center justify-content-start mb-2">
                            <p class="ml_15">23%</p>
                            <p>ליקוי השתמכות על זכרון</p>
                            <div class="tooltip_icon ml_5" data-toggle="tooltip" data-placement="top" title="מידע נוסף">
                                <i class="fal fa-question-circle fa-fw"></i>
                            </div>
                        </div>
                        <div class="d-flex align-items-center justify-content-start mb-2">
                            <p class="ml_15">23%</p>
                            <p>ליקוי התמצאות</p>
                            <div class="tooltip_icon ml_5" data-toggle="tooltip" data-placement="top" title="מידע נוסף">
                                <i class="fal fa-question-circle fa-fw"></i>
                            </div>
                        </div>
                        <div class="d-flex align-items-center justify-content-start mb-2">
                            <p class="ml_15">23%</p>
                            <p>ליקוי ישומוני</p>
                            <div class="tooltip_icon ml_5" data-toggle="tooltip" data-placement="top" title="מידע נוסף">
                                <i class="fal fa-question-circle fa-fw"></i>
                            </div>
                        </div>
                    </div>
                </div> -->

                <div class="statistic_card_footer">
                    <div class="d-flex align-items-center justify-content-between">
                        <div class="d-flex align-items-center">
                            <p class="text01 font700">מדד חוסן מנטלי</p>
                            <div class="tooltip_icon ml_10" data-toggle="tooltip" data-placement="top" title="<?php echo esc_attr($quiz_stats['mental_resilience']['message']); ?>">
                                <i class="fal fa-question-circle fa-fw"></i>
                            </div>
                        </div>
                        <p class="text01"><?php echo esc_html($quiz_stats['mental_resilience']['classification']); ?></p>
                    </div>
                </div>
                <div class="statistic_card_footer mt_15">
                    <div class="text-right">
                        <h3 class="text05 font700">אימון אחרון</h3>
                    </div>
                    <div class="d-flex align-items-center justify-content-between mt_10">
                        <div class="quiz-title-preview">
                            <span class="short-title"><?php 
                                $full_title = $course_title . ', ' . $quiz_title;
                                $short_title = mb_strlen($full_title) > 30 ? mb_substr($full_title, 0, 30) . '...' : $full_title;
                                echo esc_html($short_title); 
                            ?></span>
                            <?php if (mb_strlen($full_title) > 30): ?>
                                <a href="#" class="show-more-link" onclick="event.preventDefault(); var parent = this.closest('.quiz-title-preview'); parent.querySelector('.short-title').style.display = parent.querySelector('.short-title').style.display === 'none' ? 'inline' : 'none'; parent.querySelector('.full-title').style.display = parent.querySelector('.full-title').style.display === 'none' ? 'inline' : 'none'; this.textContent = this.textContent === 'הצג עוד' ? 'הצג פחות' : 'הצג עוד';">הצג עוד</a>
                                <span class="full-title" style="display:none;"><?php echo esc_html($full_title); ?></span>
                            <?php endif; ?>
                        </div>
                        <div class="d-flex align-items-center">
                            <i class="fas fa-check check-icon ml_10"></i>
                            <p>
                                <?php 
                                    echo esc_html($quiz_stats['userScoreFraction'] . ' נכונות'); 
                                ?>
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }

    public function render_statistic_grade_content_box($chapter_data, $is_assignment, $is_exam)
    {
        $total_quizzes = 0;
        $total_score = 0;
        $total_possible = 0;
        $total_time = 0;
        $quiz_count_with_time = 0;
        $assignment_score = 0;
        $assignment_total = 0;

        if (!empty($chapter_data['quiz_statistics'])) {
            foreach ($chapter_data['quiz_statistics'] as $quiz_id => $quiz_stats) {
                $total_quizzes++;
                
                if ($is_assignment && isset($quiz_stats['userScoreFraction'])) {
                    $parts = explode('/', $quiz_stats['userScoreFraction']);
                    if (count($parts) === 2) {
                        $assignment_score += intval($parts[0]);
                        $assignment_total += intval($parts[1]);
                    }
                } elseif (isset($quiz_stats['average_grade']) && is_numeric($quiz_stats['average_grade'])) {
                    $total_score += $quiz_stats['average_grade'];
                }
                
                if (isset($quiz_stats['average_time_per_question']['average_seconds']) && 
                    is_numeric($quiz_stats['average_time_per_question']['average_seconds'])) {
                    $total_time += $quiz_stats['average_time_per_question']['average_seconds'];
                    $quiz_count_with_time++;
                }
            }
        }

        $average_grade = $total_quizzes > 0 ? round($total_score / $total_quizzes) : 0;
        $average_time_seconds = $quiz_count_with_time > 0 ? round($total_time / $quiz_count_with_time) : 0;
        $formatted_time = sprintf('%d:%02d', floor($average_time_seconds / 60), $average_time_seconds % 60);
        
        $grade_display = $is_assignment ? $assignment_score . '/' . $assignment_total : $average_grade;

        ob_start();
        ?>
        <div class="statistic_grade_content_box grey row custom_row3">
            <div class="col-xl-<?php echo $is_exam ? '6' : '4'; ?> col-lg-<?php echo $is_assignment ? '6' : '4'; ?> col-md-<?php echo $is_assignment ? '6' : '4'; ?> col-sm-<?php echo $is_assignment ? '6' : '4'; ?> custom_col3 mt_30">
                <div class="d-flex align-items-center justify-content-center">
                    <img src="<?php echo LD_INTERACTIVE_TRAINING_PLUGIN_URL; ?>assets/img/statistic_graph1.png" class="grade_img" alt="Grade graph icon" />
                    <div class="text-block">
                        <h3 class="text05 font600"><?php echo esc_html($grade_display); ?></h3>
                        <p class="font600">הציון הממוצע שלי</p>
                    </div>
                </div>
            </div>
            <div class="col-xl-<?php echo $is_exam ? '6' : '4'; ?> col-lg-<?php echo $is_assignment ? '6' : '4'; ?> col-md-<?php echo $is_assignment ? '6' : '4'; ?> col-sm-<?php echo $is_assignment ? '6' : '4'; ?> custom_col3 mt_30">
                <div class="d-flex align-items-center justify-content-center">
                    <img src="<?php echo LD_INTERACTIVE_TRAINING_PLUGIN_URL; ?>assets/img/statistic_overview.png" class="grade_img" alt="Total exams icon" />
                    <div class="text-block">
                        <h3 class="text05 font600"><?php echo esc_html($total_quizzes); ?></h3>
                        <p class="font600"><?php echo $is_assignment ? 'סה״כ מטלות' : 'סך אימונים מסכמים'; ?></p>
                    </div>
                </div>
            </div>
            <?php if (!$is_exam): ?>
            <div class="col-xl-4 col-lg-4 col-md-4 col-sm-4 custom_col3 mt_30">
                <div class="d-flex align-items-center justify-content-center">
                    <img src="<?php echo LD_INTERACTIVE_TRAINING_PLUGIN_URL; ?>assets/img/statistic_timer.png" class="grade_img" alt="Grade graph icon" />
                    <div class="text-block">
                        <h3 class="text05 font600"><?php echo esc_html($formatted_time); ?></h3>
                        <p class="font600">זמן ממוצע לשאלה</p>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>
        <?php
        return ob_get_clean();
    }

    public function render_overall_statistics_row($chapter_data)
    {
        $total_stamp_questions = 0;
        $total_stamp_score = 0;
        $total_stamp_count = 0;
        $total_roulette_questions = 0;
        $total_roulette_score = 0;
        $total_roulette_count = 0;
        $mental_resilience_scores = [];

        if (!empty($chapter_data['quiz_statistics'])) {
            foreach ($chapter_data['quiz_statistics'] as $quiz_id => $quiz_stats) {
                $stamp_percent = isset($quiz_stats['stamp_questions_percent']) ? 
                    intval(str_replace('%', '', $quiz_stats['stamp_questions_percent'])) : 0;
                $stamp_score = isset($quiz_stats['stamp_questions_score']) && 
                    is_numeric($quiz_stats['stamp_questions_score']) ? 
                    $quiz_stats['stamp_questions_score'] : 0;

                if ($stamp_percent > 0 || $stamp_score > 0) {
                    $total_stamp_questions += $stamp_percent;
                    $total_stamp_score += $stamp_score;
                    $total_stamp_count++;
                }

                $roulette_percent = isset($quiz_stats['roulette_questions_percent']) ? 
                    intval(str_replace('%', '', $quiz_stats['roulette_questions_percent'])) : 0;
                $roulette_score = isset($quiz_stats['roulette_questions_score']) && 
                    is_numeric($quiz_stats['roulette_questions_score']) ? 
                    $quiz_stats['roulette_questions_score'] : 0;

                if ($roulette_percent > 0 || $roulette_score > 0) {
                    $total_roulette_questions += $roulette_percent;
                    $total_roulette_score += $roulette_score;
                    $total_roulette_count++;
                }

                if (isset($quiz_stats['mental_resilience']['score']) && 
                    is_numeric($quiz_stats['mental_resilience']['score'])) {
                    $mental_resilience_scores[] = $quiz_stats['mental_resilience']['score'];
                }
            }
        }

        $avg_stamp_percent = $total_stamp_count > 0 ? round($total_stamp_questions / $total_stamp_count) : 0;
        $avg_stamp_score = $total_stamp_count > 0 ? round($total_stamp_score / $total_stamp_count) : 0;
        $avg_roulette_percent = $total_roulette_count > 0 ? round($total_roulette_questions / $total_roulette_count) : 0;
        $avg_roulette_score = $total_roulette_count > 0 ? round($total_roulette_score / $total_roulette_count) : 0;
        
        $avg_mental_resilience = 'N/A';
        if (!empty($mental_resilience_scores)) {
            $avg_score = array_sum($mental_resilience_scores) / count($mental_resilience_scores);
            if ($avg_score >= 0.8) {
                $avg_mental_resilience = 'גבוה 🟢';
            } elseif ($avg_score >= 0.4) {
                $avg_mental_resilience = 'בינוני 🟡';
            } else {
                $avg_mental_resilience = 'נמוך 🔴';
            }
        }

        ob_start();
        ?>
        <div class="row custom_row3">
            <div class="col-xl-8 col-lg-8 col-md-7 custom_col3 diuni_train_order2 mt_30">
                <div class="diuni_training_item diuni_training_item02 h-100">
                    <div class="text-center">
                        <h3 class="text05 font700">מדד ביטחון</h3>
                    </div>
                    <table class="w-100 text-center">
                        <thead>
                            <tr>
                                <th>
                                    <p class="mt_30 font700"><img class="diuni_table_icon" src="<?php echo LD_INTERACTIVE_TRAINING_PLUGIN_URL; ?>assets/img/stamp_icon.svg" alt="stamp_icon">חותמת</p>
                                </th>
                                <th>
                                    <p class="mt_30 font700"><img class="diuni_table_icon" src="<?php echo LD_INTERACTIVE_TRAINING_PLUGIN_URL; ?>assets/img/diceroll_icon.svg" alt="stamp_icon">רולטה</p>
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center justify-content-center">
                                        <div class="text-center w-100 mt_20">
                                            <div class="d-inline-flex justify-content-center align-items-center">
                                                <p>אחוז שאלות</p>
                                                <div class="tooltip_icon" data-toggle="tooltip" data-placement="top" title="אחוז השאלות שסימנת  כחותמת מכלל השאלות באימון">
                                                    <i class="fal fa-question-circle fa-fw"></i>
                                                </div>
                                            </div>
                                            <p class="mt_15"><?php echo esc_html($avg_stamp_percent); ?>%</p>
                                        </div>
                                        <div class="text-center w-100 mt_20">
                                            <div class="d-inline-flex justify-content-center align-items-center">
                                                <p>ציון</p>
                                                <div class="tooltip_icon" data-toggle="tooltip" data-placement="top" title="הציון שקיבלת בשאלות שסימנת כשאלת חותמת">
                                                    <i class="fal fa-question-circle fa-fw"></i>
                                                </div>
                                            </div>
                                            <p class="mt_15"><?php echo esc_html($avg_stamp_score); ?></p>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div class="d-flex align-items-center justify-content-center">
                                        <div class="text-center w-100 mt_20">
                                            <div class="d-inline-flex justify-content-center align-items-center">
                                                <p>אחוז שאלות</p>
                                                <div class="tooltip_icon" data-toggle="tooltip" data-placement="top" title="אחוז השאלות שסימנת כרולטה מכלל השאלות באימון">
                                                    <i class="fal fa-question-circle fa-fw"></i>
                                                </div>
                                            </div>
                                            <p class="mt_15"><?php echo esc_html($avg_roulette_percent); ?>%</p>
                                        </div>
                                        <div class="text-center w-100 mt_20">
                                            <div class="d-inline-flex justify-content-center align-items-center">
                                                <p>ציון</p>
                                                <div class="tooltip_icon" data-toggle="tooltip" data-placement="top" title="הציון שקיבלת בשאלות שסימנת כשאלת רולטה">
                                                    <i class="fal fa-question-circle fa-fw"></i>
                                                </div>
                                            </div>
                                            <p class="mt_15"><?php echo esc_html($avg_roulette_score); ?></p>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="col-xl-4 col-lg-4 col-md-5 col-sm-6 diuni_train_order2 custom_col3 mt_30">
                <div class="diuni_training_item d-flex flex-column align-items-center justify-content-center h-100">
                    <div class="d-flex align-items-center flex-wrap">
                        <h3 class="text05 font700">מדד חוסן מנטלי</h3>
                        <div class="tooltip_icon" data-toggle="tooltip" data-placement="top" title="רמת התפקוד שלך במצב של חוסר ידע">
                            <i class="fal fa-question-circle fa-fw"></i>
                        </div>
                    </div>
                    <p class="red_color my-2"><?php echo esc_html($avg_mental_resilience); ?></p>
                </div>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }

    public function render_statistic_grade_progress_content_box($chapter_data)
    {
        ob_start();
        ?>
        <div class="statistic_grade_progress_content_box">
            <div class="grade_title">
                <h3 class="text05 font700">מדד ביטחון</h3>
            </div>
            <div class="row custom_row3">
                <div class="col-xl-4 col-lg-4 col-md-4 col-sm-4 custom_col3 mt_30">
                    <div class="d-flex align-items-center justify-content-center">
                        <div class="grade_circle_progress" data-progress="85">
                            <svg viewBox="0 0 120 120">
                                <circle class="circle-bg" cx="60" cy="60" r="54"></circle>
                                <circle class="circle-progress" cx="60" cy="60" r="54" style="--progress-offset: 50.9;"></circle>
                            </svg>
                            <span class="progress-text">85%</span>
                        </div>
                        <div class="text-block">
                            <p>ליקוי הסתמכות</p>
                            <div class="d-inline-flex justify-content-center align-items-center">
                                <p>על זיכרון</p>
                                <div class="tooltip_icon" data-toggle="tooltip" data-placement="top" title="אחוז השאלות שסימנת כרולטה מכלל השאלות באימון">
                                    <i class="fal fa-question-circle fa-fw"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-xl-4 col-lg-4 col-md-4 col-sm-4 custom_col3 mt_30">
                    <div class="d-flex align-items-center justify-content-center">
                        <div class="grade_circle_progress" data-progress="75">
                            <svg viewBox="0 0 120 120">
                                <circle class="circle-bg" cx="60" cy="60" r="54"></circle>
                                <circle class="circle-progress" cx="60" cy="60" r="54" style="--progress-offset: 84.8;"></circle>
                            </svg>
                            <span class="progress-text">75%</span>
                        </div>
                        <div class="text-block">
                            <div class="d-inline-flex justify-content-center align-items-center">
                                <p>ליקוי התמצאות</p>
                                <div class="tooltip_icon" data-toggle="tooltip" data-placement="top" title="אחוז השאלות שסימנת כרולטה מכלל השאלות באימון">
                                    <i class="fal fa-question-circle fa-fw"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-xl-4 col-lg-4 col-md-4 col-sm-4 custom_col3 mt_30">
                    <div class="d-flex align-items-center justify-content-center">
                        <div class="grade_circle_progress" data-progress="60">
                            <svg viewBox="0 0 120 120">
                                <circle class="circle-bg" cx="60" cy="60" r="54"></circle>
                                <circle class="circle-progress" cx="60" cy="60" r="54" style="--progress-offset: 135.7;"></circle>
                            </svg>
                            <span class="progress-text">60%</span>
                        </div>
                        <div class="text-block">
                            <div class="d-inline-flex justify-content-center align-items-center">
                                <p>ליקוי יישומי</p>
                                <div class="tooltip_icon" data-toggle="tooltip" data-placement="top" title="אחוז השאלות שסימנת כרולטה מכלל השאלות באימון">
                                    <i class="fal fa-question-circle fa-fw"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }

    public function render_all_quiz_statistics($chapter_data, $type = '')
    {
        $quiz_type = self::get_road_training_type($type);
        $is_exam = ($quiz_type === 'exam');
        $is_assignment = isset($chapter_data['is_assignment']) && $chapter_data['is_assignment'] === true;
        ob_start();
        ?>
        <?php echo $this->render_statistic_grade_content_box($chapter_data, $is_assignment, $is_exam); ?>
        <?php if (!$is_assignment): ?>
            <?php echo $this->render_overall_statistics_row($chapter_data, $is_exam); ?>
            <!-- <?php echo $this->render_statistic_grade_progress_content_box($chapter_data); ?> -->
            <div class="row custom_row3 ld-quiz-stats-summary">
                <?php
                    if (!empty($chapter_data['courses'])) {
                        foreach ($chapter_data['courses'] as $course) {
                            if ($is_exam && isset($course['is_course_completed']) && $course['is_course_completed'] !== true) {
                                continue;
                            }
                            
                            $course_quizzes_completed = [];
                            
                            foreach ($course['quizzes'] as $quiz) {
                                $quiz_id = $quiz['id'];
                                if (isset($chapter_data['quiz_statistics'][$quiz_id])) {
                                    $quiz_data = [
                                        'quiz_id' => $quiz_id,
                                        'quiz_title' => $quiz['title'],
                                        'stats' => $chapter_data['quiz_statistics'][$quiz_id]
                                    ];
                                    
                                    $course_quizzes_completed[] = $quiz_data;
                                }
                            }
                            
                            if (!empty($course_quizzes_completed)) {
                                echo $this->render_course_statistics_card($course, $course_quizzes_completed, $is_exam);
                            }
                        }
                    } else {
                        ?>
                            <div class="col-12 text-center mt-4">
                                <p class="text02">אין נתונים סטטיסטיים זמינים</p>
                            </div>
                        <?php
                    }
                ?>
            </div>
        <?php endif; ?>
        <?php
        return ob_get_clean();
    }

    public function render_all_true_false_quiz_statistics() {
        $true_false_courses = LD_Extender_Data::get_user_courses([], '', 'true_false', $this->user_id);

        $total_quizzes = 0;
        $total_score = 0;
        $total_possible = 0;
        $courses_data = [];

        if (!empty($true_false_courses)) {
            foreach ($true_false_courses as $course) {
                $course_total_score = 0;
                $course_total_possible = 0;
                $course_total_quizzes = !empty($course['quizzes']) ? count($course['quizzes']) : 0;
                $completed_quizzes = 0;

                foreach ($course['quizzes'] as $quiz) {
                    if (isset($quiz['status']['score'], $quiz['status']['total_points'])) {
                        $total_quizzes++;
                        $completed_quizzes++;
                        $total_score += $quiz['status']['score'];
                        $total_possible += $quiz['status']['total_points'];
                        $course_total_score += $quiz['status']['score'];
                        $course_total_possible += $quiz['status']['total_points'];
                    }
                }

                if ($course_total_possible > 0) {
                    $courses_data[] = [
                        'course_title' => $course['title'],
                        'percentage' => $course_total_quizzes > 0 ? round(($completed_quizzes / $course_total_quizzes) * 100) : 0,
                        'course_average_grade' => round(($course_total_score / $course_total_possible) * 100)
                    ];
                }
            }
        }

        $average_grade = $total_possible > 0 ? round(($total_score / $total_possible) * 100) : 0;

        ob_start();
        ?>
        <div class="statistic_grade_content_box default row custom_row3">
            <div class="col-xl-6 col-lg-6 col-md-6 col-sm-6 custom_col3 mt_30">
                <div class="d-flex align-items-center justify-content-center">
                    <img src="<?php echo LD_INTERACTIVE_TRAINING_PLUGIN_URL; ?>assets/img/statistic_graph1.png" class="grade_img" alt="Grade graph icon" />
                    <div class="text-block">
                        <h3 class="text05 font600"><?php echo esc_html($average_grade); ?></h3>
                        <p class="font600">הציון הממוצע שלי</p>
                    </div>
                </div>
            </div>
            <div class="col-xl-6 col-lg-6 col-md-6 col-sm-6 custom_col3 mt_30">
                <div class="d-flex align-items-center justify-content-center">
                    <img src="<?php echo LD_INTERACTIVE_TRAINING_PLUGIN_URL; ?>assets/img/statistic_overview.png" class="grade_img" alt="Total exams icon" />
                    <div class="text-block">
                        <h3 class="text05 font600"><?php echo esc_html($total_quizzes); ?></h3>
                        <p class="font600">סך האימונים שבוצעו</p>
                    </div>
                </div>
            </div>
        </div>

        <?php if (!empty($courses_data)): ?>
            <div class="row justify-content-center custom_row2">
                <?php foreach ($courses_data as $course): ?>
                    <div class="col-lg-3 col-md-4 col-sm-6 col-6 custom_col2 mt_20">
                        <div class="study_legislation_archive_item">
                            <div class="study_legislation_top">
                                <h3 class="text04 font700 text-center"><?php echo esc_html($course['course_title']); ?></h3>
                                <p class="text04 font600 mt_10"><span class="ml-3">ציון ממוצע:</span> <?php echo esc_html($course['course_average_grade']); ?></p>
                            </div>
                            <div class="progress mt_10">
                                <span><?php echo esc_html($course['percentage']); ?>%</span>
                                <div class="progress-bar" role="progressbar" style="width: <?php echo esc_html($course['percentage']); ?>%;" aria-valuenow="<?php echo esc_html($course['percentage']); ?>" aria-valuemin="0" aria-valuemax="100"></div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="row custom_row">
                <div class="col-12 text-center mt-4">
                    <p class="text02">אין נתונים זמינים</p>
                </div>
            </div>
        <?php endif; ?>
        <?php
        return ob_get_clean();
    }
}
