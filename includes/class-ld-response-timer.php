<?php
class LD_Response_Timer {
    public function __construct() {
        add_action('wp_ajax_ld_save_response_time', array($this, 'save_response_time_ajax'));
        add_action('wp_ajax_nopriv_ld_save_response_time', array($this, 'save_response_time_ajax'));
        
        add_action('learndash_quiz_completed', array($this, 'finalize_response_times'), 10, 2);
        
        add_action('wp_footer', array($this, 'add_timer_script'));
        
        add_action('learndash_quiz_admin_tab_content', array($this, 'add_response_time_report_tab'), 10, 2);
    }
    
    public function add_timer_script() {
        if (is_singular('sfwd-quiz') || 
            (function_exists('learndash_is_quiz_page') && learndash_is_quiz_page())) {
            ?>
            <script type="text/javascript">
                var ldResponseTimer = {
                    startTime: 0,
                    questionId: 0,
                    quizId: 0,
                    
                    startTimer: function(questionId, quizId) {
                        this.startTime = new Date().getTime();
                        this.questionId = questionId;
                        this.quizId = quizId;
                    },
                    
                    getElapsedTime: function() {
                        if (this.startTime === 0) {
                            return 0;
                        }
                        
                        return new Date().getTime() - this.startTime;
                    },
                    
                    saveTime: function(callback) {
                        if (this.startTime === 0 || this.questionId === 0 || this.quizId === 0) {
                            if (typeof callback === 'function') {
                                callback(false);
                            }
                            return;
                        }
                        
                        var elapsedTime = this.getElapsedTime();
                        
                        jQuery.ajax({
                            url: ldInteractiveTraining.ajaxUrl,
                            type: 'POST',
                            data: {
                                action: 'ld_save_response_time',
                                question_id: this.questionId,
                                quiz_id: this.quizId,
                                response_time: elapsedTime,
                                nonce: ldInteractiveTraining.nonce
                            },
                            success: function(response) {
                                if (typeof callback === 'function') {
                                    callback(response.success);
                                }
                            }
                        });
                        
                        this.resetTimer();
                    },
                    
                    resetTimer: function() {
                        this.startTime = 0;
                        this.questionId = 0;
                        this.quizId = 0;
                    }
                };
                
                jQuery(document).ready(function($) {
                    // Start timer when page loads or question changes
                    var questionId = $('.learndash-interactive-question').data('question-id');
                    var quizId = $('.learndash-interactive-question').data('quiz-id');
                    
                    if (questionId && quizId) {
                        ldResponseTimer.startTimer(questionId, quizId);
                    }
                    
                    // Save time when navigating to next question
                    $(document).on('click', '.learndash-interactive-next-button', function() {
                        ldResponseTimer.saveTime();
                    });
                    
                    // Save time when submitting quiz
                    $(document).on('submit', '#learndash-quiz-form', function() {
                        ldResponseTimer.saveTime();
                    });
                });
            </script>
            <?php
        }
    }
    
    public function save_response_time_ajax() {
        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'ld-interactive-training-nonce')) {
            wp_send_json_error(array('message' => 'Invalid security token'));
            exit;
        }
        
        $user_id = get_current_user_id();
        $quiz_id = isset($_POST['quiz_id']) ? intval($_POST['quiz_id']) : 0;
        $question_id = isset($_POST['question_id']) ? intval($_POST['question_id']) : 0;
        $response_time = isset($_POST['response_time']) ? intval($_POST['response_time']) : 0;
        
        $result = self::store_response_time($user_id, $quiz_id, $question_id, $response_time);
        
        wp_send_json_success(array('stored' => $result));
    }
    
    public static function store_response_time($user_id, $quiz_id, $question_id, $response_time) {
        global $wpdb;
        
        if (!$user_id || !$quiz_id || !$question_id || $response_time <= 0) {
            return false;
        }
        
        $table_name = $wpdb->prefix . 'ld_response_timing';
        
        $existing = $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM $table_name 
             WHERE user_id = %d AND quiz_id = %d AND question_id = %d
             ORDER BY created_at DESC LIMIT 1",
            $user_id, $quiz_id, $question_id
        ));
        
        if ($existing) {
            $result = $wpdb->update(
                $table_name,
                array('response_time' => $response_time),
                array('id' => $existing),
                array('%d'),
                array('%d')
            );
        } else {
            $result = $wpdb->insert(
                $table_name,
                array(
                    'user_id' => $user_id,
                    'quiz_id' => $quiz_id,
                    'question_id' => $question_id,
                    'response_time' => $response_time,
                    'created_at' => current_time('mysql')
                ),
                array('%d', '%d', '%d', '%d', '%s')
            );
        }
        
        return $result !== false;
    }
    
    public function finalize_response_times($quiz_data, $user) {
        // Any additional processing needed when a quiz is completed
    }
    
    public function add_response_time_report_tab($tab_content, $args) {
        if ($args['tab'] != 'response_time_report') {
            return $tab_content;
        }
        
        ob_start();
        include LD_INTERACTIVE_TRAINING_PLUGIN_DIR . 'templates/admin/response-time-report.php';
        $tab_content = ob_get_clean();
        
        return $tab_content;
    }
    
    public static function get_response_time_report($quiz_id) {
        global $wpdb;
        
        if (!$quiz_id) {
            return array();
        }
        
        $table_name = $wpdb->prefix . 'ld_response_timing';
        
        $results = $wpdb->get_results($wpdb->prepare(
            "SELECT question_id, AVG(response_time) as avg_time, 
                    MIN(response_time) as min_time, 
                    MAX(response_time) as max_time,
                    COUNT(*) as count
             FROM $table_name
             WHERE quiz_id = %d
             GROUP BY question_id
             ORDER BY question_id",
            $quiz_id
        ));
        
        $report_data = array();
        
        foreach ($results as $row) {
            $report_data[] = array(
                'question_id' => $row->question_id,
                'question_title' => get_the_title($row->question_id),
                'avg_time' => round($row->avg_time / 1000, 2), // Convert to seconds
                'min_time' => round($row->min_time / 1000, 2), // Convert to seconds
                'max_time' => round($row->max_time / 1000, 2), // Convert to seconds
                'count' => $row->count
            );
        }
        
        return $report_data;
    }
    
    public static function get_user_quiz_response_times($user_id, $quiz_id) {
        global $wpdb;
        
        if (!$user_id || !$quiz_id) {
            return array();
        }
        
        $table_name = $wpdb->prefix . 'ld_response_timing';
        
        $results = $wpdb->get_results($wpdb->prepare(
            "SELECT question_id, response_time, created_at
             FROM $table_name
             WHERE user_id = %d AND quiz_id = %d
             ORDER BY question_id, created_at DESC",
            $user_id, $quiz_id
        ));
        
        $response_data = array();
        $seen_questions = array();
        
        foreach ($results as $row) {
            if (!in_array($row->question_id, $seen_questions)) {
                $response_data[] = array(
                    'question_id' => $row->question_id,
                    'question_title' => get_the_title($row->question_id),
                    'response_time' => round($row->response_time / 1000, 2), // Convert to seconds
                    'timestamp' => strtotime($row->created_at)
                );
                
                $seen_questions[] = $row->question_id;
            }
        }
        
        return $response_data;
    }
    
    public static function get_combined_response_time_report($quiz_id) {
        global $wpdb;
        
        if (!$quiz_id) {
            return array();
        }
        
        $response_table = $wpdb->prefix . 'ld_response_timing';
        $confidence_table = $wpdb->prefix . 'ld_confidence_tracking';
        
        $results = $wpdb->get_results($wpdb->prepare(
            "SELECT r.question_id, 
                    AVG(r.response_time) as avg_time,
                    COUNT(DISTINCT r.user_id) as user_count,
                    (SELECT COUNT(*) FROM $confidence_table c 
                     WHERE c.quiz_id = r.quiz_id AND c.question_id = r.question_id 
                     AND c.confidence_level = 'sure') as sure_count,
                    (SELECT COUNT(*) FROM $confidence_table c 
                     WHERE c.quiz_id = r.quiz_id AND c.question_id = r.question_id 
                     AND c.confidence_level = 'not_sure') as not_sure_count
             FROM $response_table r
             WHERE r.quiz_id = %d
             GROUP BY r.question_id
             ORDER BY r.question_id",
            $quiz_id
        ));
        
        $report_data = array();
        
        foreach ($results as $row) {
            $total_confidence = $row->sure_count + $row->not_sure_count;
            $sure_percentage = $total_confidence > 0 ? round(($row->sure_count / $total_confidence) * 100, 2) : 0;
            
            $report_data[] = array(
                'question_id' => $row->question_id,
                'question_title' => get_the_title($row->question_id),
                'avg_time' => round($row->avg_time / 1000, 2), // Convert to seconds
                'user_count' => $row->user_count,
                'sure_count' => $row->sure_count,
                'not_sure_count' => $row->not_sure_count,
                'sure_percentage' => $sure_percentage
            );
        }
        
        return $report_data;
    }
}