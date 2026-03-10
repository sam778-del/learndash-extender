<?php
class LD_Interactive_REST_API {
    public function __construct() {
        add_action('rest_api_init', array($this, 'register_rest_routes'));
    }
    
    public function register_rest_routes() {
        register_rest_route('ld-interactive/v1', '/quiz-questions/(?P<id>\d+)', array(
            'methods' => 'GET',
            'callback' => array($this, 'get_quiz_questions'),
            'permission_callback' => function() {
                return is_user_logged_in();
            },
            'args' => array(
                'id' => array(
                    'validate_callback' => function($param) {
                        return is_numeric($param);
                    },
                    'required' => true
                ),
                'type' => array(
                    'validate_callback' => function($param) {
                        return in_array($param, array('yes_no', 'paginated', 'single_page', ''));
                    },
                    'required' => false
                )
            )
        ));
        
        register_rest_route('ld-interactive/v1', '/quiz-progress/(?P<quiz_id>\d+)', array(
            'methods' => 'GET',
            'callback' => array($this, 'get_quiz_progress'),
            'permission_callback' => function() {
                return is_user_logged_in();
            }
        ));
        
        register_rest_route('ld-interactive/v1', '/quiz-progress/update', array(
            'methods' => 'POST',
            'callback' => array($this, 'update_quiz_progress'),
            'permission_callback' => function() {
                return is_user_logged_in();
            }
        ));
        
        register_rest_route('ld-interactive/v1', '/quiz-action', array(
            'methods' => 'POST',
            'callback' => array($this, 'record_quiz_action'),
            'permission_callback' => function() {
                return is_user_logged_in();
            }
        ));
        
        register_rest_route('ld-interactive/v1', '/save-quiz-results', array(
            'methods' => 'POST',
            'callback' => array($this, 'save_quiz_results'),
            'permission_callback' => function() {
                return is_user_logged_in();
            }
        ));

        register_rest_route('ld-interactive/v1', '/ld-ajax-quiz-submit', array(
            'methods' => 'POST',
            'callback' => array($this, 'ld_ajax_quiz_submit'),
            'permission_callback' => function() {
                return is_user_logged_in();
            }
        ));

        register_rest_route('ld-interactive/v1', '/ld-get-result', array(
            'methods' => 'POST',
            'callback' => array($this, 'get_result'),
            'permission_callback' => function() {
                return is_user_logged_in();
            }
        ));

        register_rest_route('ld-interactive/v1', '/quiz-completed', array(
            'methods' => 'POST',
            'callback' => array($this, 'handle_quiz_completed'),
            'permission_callback' => function() {
                return is_user_logged_in();
            }
        ));

        register_rest_route('ld-interactive/v1', '/quiz-popup-shown/(?P<quiz_id>\\d+)', array(
            'methods' => array('GET', 'POST'),
            'callback' => array($this, 'quiz_popup_shown'),
            'permission_callback' => function() {
                return is_user_logged_in();
            },
            'args' => array(
                'quiz_id' => array(
                    'validate_callback' => function($param) {
                        return is_numeric($param);
                    },
                    'required' => true
                )
            )
        ));

        register_rest_route('ld-interactive/v1', '/quiz-lock/(?P<quiz_id>\d+)', array(
            'methods' => array('POST', 'DELETE', 'GET'),
            'callback' => array($this, 'quiz_lock_handler'),
            'permission_callback' => function() { return is_user_logged_in(); },
            'args' => array(
                'quiz_id' => array(
                    'validate_callback' => function($param) { return is_numeric($param); },
                    'required' => true
                )
            )
        ));

        register_rest_route('ld-interactive/v1', '/quiz-is-submitted/(?P<quiz_id>\d+)', array(
            'methods' => array('POST', 'DELETE', 'GET'),
            'callback' => array($this, 'quiz_is_submitted'),
            'permission_callback' => function() { return is_user_logged_in(); },
            'args' => array(
                'quiz_id' => array(
                    'validate_callback' => function($param) { return is_numeric($param); },
                    'required' => true
                )
            )
        ));

        register_rest_route('ld-interactive/v1', '/quiz-lock/clear-all', array(
            'methods' => 'GET',
            'callback' => array($this, 'clear_all_quiz_locks')
        ));

        register_rest_route('ld-interactive/v1', '/quiz-activity/delete/(?P<quiz_id>\d+)', array(
            'methods' => 'DELETE',
            'callback' => array($this, 'delete_quiz_activity'),
            'permission_callback' => function() { return is_user_logged_in(); },
            'args' => array(
                'quiz_id' => array(
                    'validate_callback' => function($param) { return is_numeric($param); },
                    'required' => true
                )
            )
        ));
        
        register_rest_route('ld-interactive/v1', '/next-quiz/(?P<course_id>\d+)', array(
            'methods' => 'GET',
            'callback' => array($this, 'get_next_quiz_url'),
            'permission_callback' => function() { return is_user_logged_in(); },
            'args' => array(
                'course_id' => array(
                    'validate_callback' => function($param) { return is_numeric($param); },
                    'required' => true
                ),
                'exclude_quiz_id' => array(
                    'validate_callback' => function($param) { return is_numeric($param); },
                    'required' => false
                )
            )
        ));

        register_rest_route('ld-interactive/v1', '/review-questions/(?P<id>\d+)', array(
            'methods' => 'GET',
            'callback' => array($this, 'get_review_questions'),
            'permission_callback' => function() {
                return is_user_logged_in();
            },
            'args' => array(
                'id' => array(
                    'validate_callback' => function($param) {
                        return is_numeric($param);
                    },
                    'required' => true
                )
            )
        ));
    }
    
    public function get_quiz_questions($request) {
        $quiz_id = intval($request['id']);
        $quiz_type = isset($request['type']) ? sanitize_text_field($request['type']) : '';

        $quiz_post = get_post($quiz_id);
        if (empty($quiz_post) || $quiz_post->post_type !== 'sfwd-quiz') {
            return new WP_REST_Response(array(
                'success' => false,
                'message' => 'Invalid quiz ID'
            ), 404);
        }

        $quiz_settings = learndash_get_setting($quiz_id);
        $quiz_pro_id = learndash_get_setting($quiz_id, 'quiz_pro');

        $wp_quiz_questions_map = learndash_get_quiz_questions($quiz_id);

        if (empty($wp_quiz_questions_map)) {
            return new WP_REST_Response(array(
                'success' => false,
                'message' => 'No questions found for this quiz'
            ), 404);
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
        
        switch ($quiz_type) {
            case 'yes_no':
                $result = $this->get_standard_questions($wp_quiz_questions_map, $wp_question_posts, $wp_to_pro_id_map, $pro_models_map, $quiz_settings);
                return $result;
            case 'paginated':
                $result = $this->get_paginated_questions($wp_quiz_questions_map, $wp_question_posts, $wp_to_pro_id_map, $pro_models_map, $request, $quiz_settings);
                return $result;
            default:
                $result = $this->get_standard_questions($wp_quiz_questions_map, $wp_question_posts, $wp_to_pro_id_map, $pro_models_map, $quiz_settings);
                return $result;
        }
    }

    private function get_yes_no_questions($wp_quiz_questions_map, $wp_question_posts, $wp_to_pro_id_map, $pro_models_map, $quiz_settings) {
        $formatted_questions = array();

        foreach ($wp_quiz_questions_map as $wp_question_id => $position) {
            $question_post = isset($wp_question_posts[$wp_question_id]) ? $wp_question_posts[$wp_question_id] : null;
            if (!$question_post) {
                continue;
            }

            $is_reversed = get_post_meta($wp_question_id, 'reversed_answer', true);

            $question_options = array(
                array('text' => 'נכון', 'correct' => !$is_reversed),
                array('text' => 'לא נכון', 'correct' => $is_reversed)
            );

            $pro_question_id = isset($wp_to_pro_id_map[$wp_question_id]) ? $wp_to_pro_id_map[$wp_question_id] : null;
            $question_pro = ($pro_question_id && isset($pro_models_map[$pro_question_id])) ? $pro_models_map[$pro_question_id] : null;

            $points = 1;
            if ($question_pro instanceof WpProQuiz_Model_Question) {
                $points = $question_pro->getPoints();
            }

            $formatted_questions[] = array(
                'id' => $wp_question_id,
                'position' => $position,
                'title' => $question_post->post_title,
                'content' => $question_post->post_content,
                'options' => $question_options,
                'points' => $points
            );
        }

        return new WP_REST_Response(array(
            'success' => true,
            'questions' => $formatted_questions
        ), 200);
    }

    private function get_paginated_questions($wp_quiz_questions_map, $wp_question_posts, $wp_to_pro_id_map, $pro_models_map, $request, $quiz_settings) {
        $page = isset($request['page']) ? intval($request['page']) : 1;
        $per_page = isset($request['per_page']) ? intval($request['per_page']) : 10;

        $formatted_questions = $this->format_question_data($wp_quiz_questions_map, $wp_question_posts, $wp_to_pro_id_map, $pro_models_map, $quiz_settings);

        $total_questions = count($formatted_questions);
        $total_pages = ceil($total_questions / $per_page);

        $offset = ($page - 1) * $per_page;
        $paginated_questions = array_slice($formatted_questions, $offset, $per_page);

        return new WP_REST_Response(array(
            'success' => true,
            'questions' => $paginated_questions,
            'pagination' => array(
                'total_questions' => $total_questions,
                'total_pages' => $total_pages,
                'current_page' => $page,
                'per_page' => $per_page
            )
        ), 200);
    }

    private function get_standard_questions($wp_quiz_questions_map, $wp_question_posts, $wp_to_pro_id_map, $pro_models_map, $quiz_settings) {
        $formatted_questions = $this->format_question_data($wp_quiz_questions_map, $wp_question_posts, $wp_to_pro_id_map, $pro_models_map, $quiz_settings);
        
        return new WP_REST_Response(array(
            'success' => true,
            'questions' => $formatted_questions
        ), 200);
    }

    private function format_question_data($wp_quiz_questions_map, $wp_question_posts, $wp_to_pro_id_map, $pro_models_map, $quiz_settings) {
        $formatted_questions = array();

        foreach ($wp_quiz_questions_map as $wp_question_id => $position) {
            $question_post = isset($wp_question_posts[$wp_question_id]) ? $wp_question_posts[$wp_question_id] : null;

            if (!$question_post) {
                error_log("LearnDash Quiz API: WordPress Question Post ID {$wp_question_id} not found for quiz.");
                continue;
            }

            $pro_question_id = isset($wp_to_pro_id_map[$wp_question_id]) ? $wp_to_pro_id_map[$wp_question_id] : null;
            $question_pro = ($pro_question_id && isset($pro_models_map[$pro_question_id])) ? $pro_models_map[$pro_question_id] : null;

            $question_data = array(
                'id' => $wp_question_id,
                'question_pro_id' => $pro_question_id ? (int)$pro_question_id : null,
                'position' => $position,
                'title' => $question_post->post_title,
                'content' => $question_post->post_content,
                // Add per-question recommended time (in seconds)
                'recommended_time' => (int) get_post_meta($wp_question_id, '_time_per_question_seconds', true),
            );

            if ($question_pro instanceof WpProQuiz_Model_Question) {
                $question_data['type'] = $this->get_question_type_slug($question_pro->getAnswerType());
                $question_data['points'] = $question_pro->getPoints();

                if (!empty($question_pro->getCorrectMsg())) {
                    $question_data['correct_message'] = $question_pro->getCorrectMsg();
                }
                if (!empty($question_pro->getIncorrectMsg())) {
                    $question_data['incorrect_message'] = $question_pro->getIncorrectMsg();
                }
                $question_data['options'] = $this->get_answer_data($question_pro);
            } else {
                $question_pro_fields = learndash_get_question_pro_fields($wp_question_id);

                $question_data['type'] = isset($question_pro_fields['question_type']) ? $question_pro_fields['question_type'] : 'single';
                $question_data['points'] = isset($question_pro_fields['points']) ? intval($question_pro_fields['points']) : 1;

                if (isset($question_pro_fields['correct_msg']) && !empty($question_pro_fields['correct_msg'])) {
                    $question_data['correct_message'] = $question_pro_fields['correct_msg'];
                }
                if (isset($question_pro_fields['incorrect_msg']) && !empty($question_pro_fields['incorrect_msg'])) {
                    $question_data['incorrect_message'] = $question_pro_fields['incorrect_msg'];
                }
                $question_data['options'] = $this->get_answer_options_from_fields($question_pro_fields, $wp_question_id);
            }

            $quiz_id = get_post_meta($wp_question_id, 'quiz_id', true);
            if ($quiz_id) {
                $quiz_type = get_post_meta($quiz_id, 'quiz_type', true);
                if ($quiz_type === 'true_false') {
                    $explanation = get_post_meta($wp_question_id, '_explanation', true);
                    if (!empty($explanation)) {
                        $question_data['explanation'] = $explanation;
                    }
                }
            }

            $formatted_questions[] = $question_data;
        }
        return $formatted_questions;
    }

    private function get_question_type_slug($answer_type) {
        switch ($answer_type) {
            case 'single': return 'single';
            case 'multiple': return 'multiple';
            case 'free_answer': return 'free_answer';
            case 'sort_answer': return 'sort_answer';
            case 'matrix_sort_answer': return 'matrix_sort_answer';
            case 'cloze_answer': return 'cloze_answer';
            case 'assessment_answer': return 'assessment_answer';
            case 'essay': return 'essay';
            default: return 'single';
        }
    }
    
    private function get_answer_data($question_pro) {
        $answer_data = array();
        
        if (!$question_pro) {
            return $answer_data;
        }
        
        $answer_type = $question_pro->getAnswerType();
        $answer_data_objects = $question_pro->getAnswerData();
        
        if (empty($answer_data_objects)) {
            return $answer_data;
        }
        
        foreach ($answer_data_objects as $answer) {
            switch ($answer_type) {
                case 'single':
                case 'multiple':
                    $answer_data[] = array(
                        'text' => $answer->getAnswer(),
                        'correct' => $answer->isCorrect(),
                        'html' => $answer->isHtml()
                    );
                    break;
                    
                case 'sort_answer':
                    $answer_data[] = array(
                        'text' => $answer->getAnswer(),
                        'sort_order' => $answer->getSort(),
                        'html' => $answer->isHtml()
                    );
                    break;
                    
                case 'matrix_sort_answer':
                    $answer_data[] = array(
                        'text' => $answer->getAnswer(),
                        'sort_string' => $answer->getSortString(),
                        'sort_order' => $answer->getSort(),
                        'html' => $answer->isHtml()
                    );
                    break;
                    
                case 'free_answer':
                    $answer_data[] = array(
                        'text' => $answer->getAnswer(),
                        'html' => $answer->isHtml()
                    );
                    break;
                    
                case 'cloze_answer':
                    return array(
                        'text' => $question_pro->getQuestion()
                    );
                    
                case 'assessment_answer':
                    return array(
                        'text' => $question_pro->getQuestion()
                    );
                    
                case 'essay':
                    return array(
                        'format' => $question_pro->getEssayFormat(),
                        'limit' => array(
                            'enabled' => $question_pro->isGraded(),
                            'type' => $question_pro->getGradingProgression(),
                            'max' => $question_pro->getPoints()
                        )
                    );
            }
        }
        
        return $answer_data;
    }
    
    private function get_answer_options_from_fields($question_pro_fields) {
        $options = array();
        
        if (isset($question_pro_fields['answer_data']) && !empty($question_pro_fields['answer_data'])) {
            foreach ($question_pro_fields['answer_data'] as $answer) {
                $options[] = array(
                    'text' => isset($answer['answer']) ? $answer['answer'] : '',
                    'correct' => isset($answer['correct']) && $answer['correct'] == 1
                );
            }
        } else {
            $question_answer_options = get_post_meta($question_id, 'question_answer_options', true);
            if (is_array($question_answer_options) && !empty($question_answer_options)) {
                foreach ($question_answer_options as $option) {
                    $options[] = array(
                        'text' => isset($option['answer']) ? $option['answer'] : '',
                        'correct' => isset($option['correct']) && $option['correct'] ? true : false
                    );
                }
            }
        }
        
        return $options;
    }
    
    public function get_quiz_progress($request) {
        global $wpdb;
        
        $quiz_id = isset($request['quiz_id']) ? intval($request['quiz_id']) : 0;
        $user_id = get_current_user_id();
        
        if (empty($quiz_id)) {
            return new WP_REST_Response(array(
                'success' => false,
                'message' => 'Missing quiz ID'
            ), 400);
        }
        
        $table_name = $wpdb->prefix . 'ld_quiz_progress';
        $progress = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $table_name WHERE user_id = %d AND quiz_id = %d",
            $user_id, $quiz_id
        ));
        
        $action_table = $wpdb->prefix . 'ld_quiz_actions';
        $actions = $wpdb->get_results($wpdb->prepare(
            "SELECT action_type, question_index FROM $action_table 
             WHERE user_id = %d AND quiz_id = %d",
            $user_id, $quiz_id
        ));
        
        $action_data = array();
        if ($actions) {
            foreach ($actions as $action) {
                if (!isset($action_data[$action->question_index])) {
                    $action_data[$action->question_index] = array();
                }
                $action_data[$action->question_index][] = $action->action_type;
            }
        }
        
        if (!$progress) {
            return new WP_REST_Response(array(
                'success' => true,
                'progress' => array(
                    'quiz_id' => $quiz_id,
                    'user_id' => $user_id,
                    'current_question' => 0,
                    'user_answers' => array(),
                    'score' => 0,
                    'completed' => false,
                    'actions' => $action_data
                )
            ), 200);
        }
        
        $user_answers = json_decode($progress->user_answers, true);
        if (!is_array($user_answers)) {
            $user_answers = array();
        }
        
        return new WP_REST_Response(array(
            'success' => true,
            'progress' => array(
                'quiz_id' => $quiz_id,
                'user_id' => $user_id,
                'current_question' => (int)$progress->current_question,
                'user_answers' => $user_answers,
                'score' => (int)$progress->score,
                'completed' => (bool)$progress->completed,
                'actions' => $action_data
            )
        ), 200);
    }
    
    public function update_quiz_progress($request) {
        global $wpdb;
        
        $quiz_id = isset($request['quiz_id']) ? intval($request['quiz_id']) : 0;
        $current_question = isset($request['current_question']) ? intval($request['current_question']) : 0;
        $user_answers = isset($request['user_answers']) ? $request['user_answers'] : '{}';
        $score = isset($request['score']) ? intval($request['score']) : 0;
        $completed = $request['completed'];
        
        if (empty($quiz_id)) {
            return new WP_REST_Response(array(
                'success' => false,
                'message' => 'Missing quiz ID'
            ), 400);
        }
        
        $user_id = get_current_user_id();
        $table_name = $wpdb->prefix . 'ld_quiz_progress';
        
        if (is_array($user_answers)) {
            $user_answers = json_encode($user_answers);
        } else if (is_string($user_answers) && !$this->isJson($user_answers)) {
            $user_answers = '{}';
        }
        
        $progress = $wpdb->get_row($wpdb->prepare(
            "SELECT id FROM $table_name WHERE user_id = %d AND quiz_id = %d",
            $user_id, $quiz_id
        ));
        
        $data = array(
            'user_id' => $user_id,
            'quiz_id' => $quiz_id,
            'current_question' => $current_question,
            'user_answers' => $user_answers,
            'score' => $score,
            'completed' => $completed,
            'last_updated' => current_time('mysql')
        );
        
        if ($progress) {
            $wpdb->update(
                $table_name,
                $data,
                array('id' => $progress->id)
            );
        } else {
            $wpdb->insert($table_name, $data);
        }
        
        if ($completed && function_exists('learndash_process_mark_complete')) {

            $quiz_questions = learndash_get_quiz_questions($quiz_id);
            $total_questions = count($quiz_questions);
            $percentage = $total_questions > 0 ? round(($score / $total_questions) * 100) : 0;
            
            learndash_process_mark_complete($user_id, $quiz_id, false, $percentage);
        }
        
        return new WP_REST_Response(array(
            'success' => true,
            'message' => 'Quiz progress updated successfully'
        ), 200);
    }
    
    private function isJson($string) {
        json_decode($string);
        return json_last_error() === JSON_ERROR_NONE;
    }
    
    public function record_quiz_action($request) {
        global $wpdb;
    
        $quiz_data = new LD_Extender_Quiz_Data($request['quizId']);
        $statistic_ref_id = $quiz_data->get_statistic_ref_id();
        $user_id = get_current_user_id();
        $table_name = $wpdb->prefix . 'ld_quiz_actions';
    
        foreach ($request['actions'] as $action) {
            $quiz_id = isset($action['quiz_id']) ? intval($action['quiz_id']) : 0;
            $question_index = isset($action['question_index']) ? intval($action['question_index']) : 0;
            $action_type = isset($action['action_type']) ? sanitize_text_field($action['action_type']) : '';

            if (!$quiz_id || !$action_type || !in_array($action_type, ['stamp', 'dice', 'paper'])) {
                $results[] = [
                    'quiz_id' => $quiz_id,
                    'question_index' => $question_index,
                    'refId' => $statistic_ref_id,
                    'status' => 'invalid'
                ];
                continue;
            }

            $wpdb->insert(
                $table_name,
                [
                    'user_id' => $user_id,
                    'quiz_id' => $quiz_id,
                    'statistic_ref_id' => $statistic_ref_id,
                    'question_index' => $question_index,
                    'action_type' => $action_type,
                    'created_at' => current_time('mysql')
                ]
            );

            $results[] = [
                'quiz_id' => $quiz_id,
                'refId' => $statistic_ref_id,
                'question_index' => $question_index,
                'status' => 'saved'
            ];
        }

        return new WP_REST_Response([
            'success' => true,
            'message' => 'Bulk actions processed.',
            'results' => $results
        ], 200);
    }    

    public function handle_quiz_completed(WP_REST_Request $request) {
        global $wpdb;

        try {
            $post_data = $request->get_json_params();
            // ld_log('Handling quiz completion request', $post_data);

            if (empty($post_data['quizId']) || empty($post_data['quiz'])) {
                // ld_log('Quiz completion failed: Missing quiz ID or quiz data', $post_data);
                return new WP_Error('missing_data', 'Quiz ID or Quiz missing.', ['status' => 400]);
            }

            if (empty($post_data['results']) || !is_array($post_data['results'])) {
                // ld_log('Quiz completion failed: Results data missing or invalid format', $post_data);
                return new WP_Error('missing_results', 'Results data missing.', ['status' => 400]);
            }

            $_POST = [
                'action'      => sanitize_text_field($post_data['action']),
                'course_id'   => absint($post_data['course_id']),
                'lesson_id'   => absint($post_data['lesson_id']),
                'topic_id'    => absint($post_data['topic_id']),
                'quiz'        => absint($post_data['quiz']),
                'quizId'      => absint($post_data['quizId']),
                'results'     => $post_data['results'],
                'timespent'   => sanitize_text_field($post_data['timespent']),
                'quiz_nonce'  => sanitize_text_field($post_data['quiz_nonce']),
            ];

            $_COOKIE = $_COOKIE;

            if (class_exists('WpProQuiz_Controller_Quiz')) {
                $controller = new WpProQuiz_Controller_Quiz();
                $controller->completedQuiz();

                // ld_log('Quiz marked as completed successfully', [
                //     'quizId' => $post_data['quizId'],
                //     'course_id' => $post_data['course_id']
                // ]);

                return rest_ensure_response([
                    'success' => true,
                    'message' => 'Quiz marked as completed successfully.'
                ]);
            } else {
                // ld_log('Quiz completion failed: Controller not found', $post_data);
                return new WP_Error('missing_controller', 'Quiz Controller not found.', ['status' => 500]);
            }
        } catch (Exception $e) {
            // ld_log('Error during quiz completion: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
            return new WP_Error('quiz_completion_error', $e->getMessage(), ['status' => 500]);
        }
    }

    public function ld_ajax_quiz_submit(WP_REST_Request $request) {
        try {
            // ld_log('Quiz submission request received', $request->get_params());
            if (!class_exists('LD_QuizPro')) {
                throw new Exception('Class LD_QuizPro does not exist');
            }
    
            $data = $request->get_params();
            $quizPro = new LD_QuizPro();
    
            if (!method_exists($quizPro, 'checkAnswers')) {
                throw new Exception('Method checkAnswers does not exist in LD_QuizPro');
            }
    
            $result = $quizPro->checkAnswers($data);
    
            // ld_log('Quiz submission processed successfully', $result);
            return rest_ensure_response([
                'success' => true,
                'data' => $result
            ]);
        } catch (Exception $e) {
            // ld_log('Quiz submission failed', ['error' => $e->getMessage()]);
            return new WP_Error(
                'quiz_submit_error',
                $e->getMessage(),
                ['status' => 500]
            );
        }
    }   
    
    public function get_result(WP_REST_Request $request) {
        global $wpdb;

        $post_data = $request->get_json_params();

        $quiz_data = new LD_Extender_Quiz_Data($post_data['quizId']);
        $statistic_ref_id = $quiz_data->get_statistic_ref_id();
        if (!$statistic_ref_id) {
            return new WP_REST_Response([
                'html' => '<span>הייתה בעיה עם הנתונים. אנא נסה שוב מאוחר יותר.</span>',
                'score' => 0,
                'total' => 0
            ], 200);
        }

        if ($statistic_ref_id && !empty($post_data['results'])) {
            $statistic_table = $wpdb->prefix . 'learndash_pro_quiz_statistic';
            
            foreach ($post_data['results'] as $question_id => $question_data) {
                if ($question_id !== 'comp') {
                    if (isset($question_data['time']) && is_numeric($question_data['time'])) {
                        $question_time = intval($question_data['time']);
                        
                        $wpdb->update(
                            $statistic_table,
                            ['question_time' => $question_time],
                            [
                                'statistic_ref_id' => $statistic_ref_id,
                                'question_id' => $question_id
                            ],
                            ['%d'],
                            ['%d', '%d']
                        );
                    }
                }
            }
        }

        $table = $wpdb->prefix . 'learndash_pro_quiz_statistic';

        $query = $wpdb->prepare(
            "SELECT correct_count FROM $table WHERE statistic_ref_id = %d",
            $statistic_ref_id
        );
    
        $results = $wpdb->get_col($query);
    
        if (empty($results)) {
            return new WP_REST_Response([
                'html' => '<span>הייתה בעיה עם הנתונים. אנא נסה שוב מאוחר יותר.</span>',
                'score' => 0,
                'total' => 0
            ], 200);
        }
    
        $score = 0;
        $total = 0;
        foreach ($results as $correct) {
            if ((int)$correct > 0) {
                $score++;
            }
            $total++;
        }

        $answered_count = 0;
        if (!empty($post_data['results'])) {
            $answered_count = $this->get_answered_count($post_data['results']);
        }

        $custom_message = sprintf(
            'יש לך %d תשובות נכונות מתוך %d שאלות<br>מה שחשוב באמת הוא לתחקר ולצמוח מהטעויות',
            $score,
            $total
        );

        return new WP_REST_Response([
            'html' => $custom_message,
            'score' => $answered_count,
            'total' => $total,
            'answered_count' => $answered_count,
            'custom_message' => $custom_message
        ], 200);
    }

    public function quiz_popup_shown($request) {
        global $wpdb;
        $quiz_id = intval($request['quiz_id']);
        $user_id = get_current_user_id();
        $meta_key = 'ld_quiz_popup_shown_' . $quiz_id;

        if (function_exists('learndash_get_course_id')) {
            $course_id = learndash_get_course_id($quiz_id);
            
            global $wpdb;
            $activity_table = $wpdb->prefix . 'learndash_user_activity';
            $existing_activity = $wpdb->get_row($wpdb->prepare(
                "SELECT activity_id, activity_started FROM $activity_table 
                 WHERE user_id = %d AND post_id = %d AND activity_type = 'quiz'
                 ORDER BY activity_id DESC LIMIT 1",
                $user_id, $quiz_id
            ));
            
            if ($existing_activity) {
                if (function_exists('learndash_update_user_activity_meta')) {
                    $resume_time = time();
                    learndash_update_user_activity_meta($existing_activity->activity_id, 'quiz_resumed', $resume_time);
                    learndash_update_user_activity_meta($existing_activity->activity_id, 'quiz_status', 'resumed');
                    learndash_update_user_activity_meta($existing_activity->activity_id, 'resume_count', 
                        intval(learndash_get_user_activity_meta($existing_activity->activity_id, 'resume_count', true)) + 1
                    );
                }
            } else {
                if (function_exists('learndash_activity_start_quiz')) {
                    $start_time = time();
                    $activity = learndash_activity_start_quiz($user_id, $course_id, $quiz_id, $start_time);
                    
                    if ($activity) {
                        if (function_exists('learndash_update_user_activity_meta')) {
                            learndash_update_user_activity_meta($activity->activity_id, 'quiz_started', $start_time);
                            learndash_update_user_activity_meta($activity->activity_id, 'quiz_status', 'started');
                        }
                    }
                }
            }
        }

        if ($request->get_method() === 'POST') {
            update_user_meta($user_id, $meta_key, 1);
            return new WP_REST_Response(['shown' => true], 200);
        } else {
            $shown = get_user_meta($user_id, $meta_key, true) ? true : false;
            return new WP_REST_Response(['shown' => $shown], 200);
        }
    }

    public function quiz_is_submitted($request) {
        $quiz_id = intval($request['quiz_id']);
        $user_id = get_current_user_id();

        try {
            $ld_extender_data = new LD_Extender_Data();
            return new WP_REST_RESPONSE([
                "status" => $ld_extender_data->quizIsSubmitted($quiz_id, $user_id),
                "message" => "Submission confirmed"

            ], 200);
        } catch (Exception $e) {
            return new WP_REST_RESPONSE([
                "status" => false,
                "message" => $e->getMessage()
            ], 500);
        }
    }

    public function quiz_lock_handler($request) {
        $quiz_id = intval($request['quiz_id']);
        $user_id = get_current_user_id();
        $meta_key = 'ld_quiz_lock_' . $quiz_id;
        $tab_key = 'ld_quiz_lock_tab_' . $quiz_id;
        $tab_id = $request->get_param('tab_id');
        if (empty($tab_id) && in_array($request->get_method(), ['POST', 'DELETE'])) {
            $body = $request->get_json_params();
            if (isset($body['tab_id'])) $tab_id = $body['tab_id'];
        }
        if ($request->get_method() === 'POST') {
            $existing_lock = get_user_meta($user_id, $meta_key, true);
            $existing_tab_id = get_user_meta($user_id, $tab_key, true);
            if ($existing_lock && $existing_tab_id) {
                return new WP_REST_Response(['locked' => true, 'tab_id' => $existing_tab_id], 200);
            }
            update_user_meta($user_id, $meta_key, time());
            update_user_meta($user_id, $tab_key, $tab_id);
            return new WP_REST_Response(['locked' => true, 'tab_id' => $tab_id], 200);
        } elseif ($request->get_method() === 'DELETE') {
            $stored_tab_id = get_user_meta($user_id, $tab_key, true);
            if ($tab_id && $stored_tab_id && $tab_id === $stored_tab_id) {
                delete_user_meta($user_id, $meta_key);
                delete_user_meta($user_id, $tab_key);
                return new WP_REST_Response(['locked' => false], 200);
            } else {
                return new WP_REST_Response(['locked' => true, 'tab_id' => $stored_tab_id], 200);
            }
        } else { // GET
            $locked = get_user_meta($user_id, $meta_key, true) ? true : false;
            $stored_tab_id = get_user_meta($user_id, $tab_key, true);
            return new WP_REST_Response(['locked' => $locked, 'tab_id' => $stored_tab_id], 200);
        }
    }

    private function get_quiz_lock($quiz_id, $user_id) {
        return get_user_meta($user_id, 'ld_quiz_lock_' . $quiz_id, true);
    }
    private function set_quiz_lock($quiz_id, $user_id) {
        update_user_meta($user_id, 'ld_quiz_lock_' . $quiz_id, time());
    }
    private function clear_quiz_lock($quiz_id, $user_id) {
        delete_user_meta($user_id, 'ld_quiz_lock_' . $quiz_id);
    }

    private function get_answered_count($results) {
        $answered = 0;
        foreach ($results as $key => $value) {
            if ($key === 'comp') continue;
            if (!empty($value) && isset($value['time'])  && $value['time'] != 0) {
                $answered++;
            }
        }
        return $answered;
    }

    public function clear_all_quiz_locks($request) {
        global $wpdb;
        $meta_table = $wpdb->usermeta;
        $meta_key_like = 'ld_quiz_lock_%';
        $deleted = $wpdb->query($wpdb->prepare(
            "DELETE FROM $meta_table WHERE meta_key LIKE %s",
            $meta_key_like
        ));
        return new WP_REST_Response(['success' => true, 'deleted' => $deleted], 200);
    }

    public function delete_quiz_activity($request) {
        global $wpdb;
        
        $quiz_id = intval($request['quiz_id']);
        
        $activity_table = $wpdb->prefix . 'learndash_user_activity';
        $activity_meta_table = $wpdb->prefix . 'learndash_user_activity_meta';
        
        $activity_ids = $wpdb->get_col($wpdb->prepare(
            "SELECT activity_id FROM $activity_table 
             WHERE post_id = %d AND activity_type = 'quiz'",
            $quiz_id
        ));
        
        if (!empty($activity_ids)) {
            $activity_ids_placeholders = implode(',', array_fill(0, count($activity_ids), '%d'));
            
            $wpdb->query($wpdb->prepare(
                "DELETE FROM $activity_meta_table WHERE activity_id IN ($activity_ids_placeholders)",
                $activity_ids
            ));
            
            $wpdb->query($wpdb->prepare(
                "DELETE FROM $activity_table WHERE post_id = %d AND activity_type = 'quiz'",
                $quiz_id
            ));
        }
        
        return new WP_REST_Response(['success' => true, 'deleted' => count($activity_ids)], 200);
    }
    
    public function get_next_quiz_url($request) {
        $course_id = intval($request['course_id']);
        $exclude_quiz_id = isset($request['exclude_quiz_id']) ? intval($request['exclude_quiz_id']) : null;

        $next_quiz_url = LD_Extender_Data::get_next_quiz_url($course_id, $exclude_quiz_id);

        if ($next_quiz_url) {
            return new WP_REST_Response([
                'success' => true,
                'next_quiz_url' => $next_quiz_url
            ], 200);
        } else {
            return new WP_REST_Response([
                'success' => false,
                'message' => 'No next quiz available'
            ], 404);
        }
    }

    public function get_review_questions($request) {
        $quiz_id = intval($request['id']);

        $quiz_post = get_post($quiz_id);
        if (empty($quiz_post) || $quiz_post->post_type !== 'sfwd-quiz') {
            return new WP_REST_Response(array(
                'success' => false,
                'message' => 'Invalid quiz ID'
            ), 404);
        }

        $quiz_data = new LD_Extender_Quiz_Data($quiz_id);
        $review_data = $quiz_data->get_review_data();

        return new WP_REST_Response(array(
            'success' => true,
            'questions' => $review_data['data']
        ), 200);
    }
}