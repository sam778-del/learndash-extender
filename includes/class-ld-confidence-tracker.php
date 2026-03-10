<?php
class LD_Confidence_Tracker {
    public function __construct() {
        add_action('ld_interactive_training_question_after_choices', array($this, 'add_confidence_buttons'), 10, 2);
        
        add_action('wp_ajax_ld_save_confidence', array($this, 'save_confidence_ajax'));
        add_action('wp_ajax_nopriv_ld_save_confidence', array($this, 'save_confidence_ajax'));
        
        add_action('learndash_quiz_admin_tab_content', array($this, 'add_confidence_report_tab'), 10, 2);
    }
    
    public function add_confidence_buttons($question, $quiz_id) {
        $question_id = isset($question['question_id']) ? $question['question_id'] : 0;
        
        $user_id = get_current_user_id();
        $confidence = self::get_user_confidence($user_id, $quiz_id, $question_id);
        
        include LD_INTERACTIVE_TRAINING_PLUGIN_DIR . 'templates/confidence-buttons.php';
    }
    
    public function save_confidence_ajax() {
        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'ld-interactive-training-nonce')) {
            wp_send_json_error(array('message' => 'Invalid security token'));
            exit;
        }
        
        $user_id = get_current_user_id();
        $quiz_id = isset($_POST['quiz_id']) ? intval($_POST['quiz_id']) : 0;
        $question_id = isset($_POST['question_id']) ? intval($_POST['question_id']) : 0;
        $confidence = isset($_POST['confidence']) ? sanitize_text_field($_POST['confidence']) : '';
        
        $result = self::store_confidence($user_id, $quiz_id, $question_id, $confidence);
        
        wp_send_json_success(array('stored' => $result));
    }
    
    public static function store_confidence($user_id, $quiz_id, $question_id, $confidence) {
        global $wpdb;
        
        if (!$user_id || !$quiz_id || !$question_id || !in_array($confidence, array('sure', 'not_sure'))) {
            return false;
        }
        
        $table_name = $wpdb->prefix . 'ld_confidence_tracking';
        
        $existing = $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM $table_name 
             WHERE user_id = %d AND quiz_id = %d AND question_id = %d",
            $user_id, $quiz_id, $question_id
        ));
        
        if ($existing) {
            $result = $wpdb->update(
                $table_name,
                array('confidence_level' => $confidence),
                array(
                    'user_id' => $user_id,
                    'quiz_id' => $quiz_id,
                    'question_id' => $question_id
                ),
                array('%s'),
                array('%d', '%d', '%d')
            );
        } else {
            $result = $wpdb->insert(
                $table_name,
                array(
                    'user_id' => $user_id,
                    'quiz_id' => $quiz_id,
                    'question_id' => $question_id,
                    'confidence_level' => $confidence,
                    'created_at' => current_time('mysql')
                ),
                array('%d', '%d', '%d', '%s', '%s')
            );
        }
        
        return $result !== false;
    }
    
    public static function get_user_confidence($user_id, $quiz_id, $question_id) {
        global $wpdb;
        
        if (!$user_id || !$quiz_id || !$question_id) {
            return null;
        }
        
        $table_name = $wpdb->prefix . 'ld_confidence_tracking';
        
        $confidence = $wpdb->get_var($wpdb->prepare(
            "SELECT confidence_level FROM $table_name 
             WHERE user_id = %d AND quiz_id = %d AND question_id = %d
             ORDER BY created_at DESC LIMIT 1",
            $user_id, $quiz_id, $question_id
        ));
        
        return $confidence;
    }
    
    public function add_confidence_report_tab($tab_content, $args) {
        if ($args['tab'] != 'confidence_report') {
            return $tab_content;
        }
        
        ob_start();
        include LD_INTERACTIVE_TRAINING_PLUGIN_DIR . 'templates/admin/confidence-report.php';
        $tab_content = ob_get_clean();
        
        return $tab_content;
    }
    
    public static function get_confidence_report($quiz_id) {
        global $wpdb;
        
        if (!$quiz_id) {
            return array();
        }
        
        $table_name = $wpdb->prefix . 'ld_confidence_tracking';
        
        $results = $wpdb->get_results($wpdb->prepare(
            "SELECT question_id, confidence_level, COUNT(*) as count
             FROM $table_name
             WHERE quiz_id = %d
             GROUP BY question_id, confidence_level
             ORDER BY question_id, confidence_level",
            $quiz_id
        ));
        
        $report_data = array();
        
        foreach ($results as $row) {
            if (!isset($report_data[$row->question_id])) {
                $report_data[$row->question_id] = array(
                    'question_id' => $row->question_id,
                    'question_title' => get_the_title($row->question_id),
                    'sure_count' => 0,
                    'not_sure_count' => 0,
                    'total_count' => 0
                );
            }
            
            if ($row->confidence_level == 'sure') {
                $report_data[$row->question_id]['sure_count'] = $row->count;
            } else {
                $report_data[$row->question_id]['not_sure_count'] = $row->count;
            }
            
            $report_data[$row->question_id]['total_count'] += $row->count;
        }
        
        return array_values($report_data);
    }
    
    public static function get_user_quiz_confidence($user_id, $quiz_id) {
        global $wpdb;
        
        if (!$user_id || !$quiz_id) {
            return array();
        }
        
        $table_name = $wpdb->prefix . 'ld_confidence_tracking';
        
        $results = $wpdb->get_results($wpdb->prepare(
            "SELECT question_id, confidence_level, created_at
             FROM $table_name
             WHERE user_id = %d AND quiz_id = %d
             ORDER BY question_id, created_at DESC",
            $user_id, $quiz_id
        ));
        
        $confidence_data = array();
        $seen_questions = array();
        
        foreach ($results as $row) {
            if (!in_array($row->question_id, $seen_questions)) {
                $confidence_data[] = array(
                    'question_id' => $row->question_id,
                    'question_title' => get_the_title($row->question_id),
                    'confidence_level' => $row->confidence_level,
                    'timestamp' => strtotime($row->created_at)
                );
                
                $seen_questions[] = $row->question_id;
            }
        }
        
        return $confidence_data;
    }
}