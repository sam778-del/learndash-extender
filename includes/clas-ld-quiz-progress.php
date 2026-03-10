<?php
class LD_Quiz_Progress {
    public function __construct() {
        add_action('wp_ajax_ld_save_quiz_progress', array($this, 'ajax_save_quiz_progress'));
        add_action('wp_ajax_ld_save_quiz_action', array($this, 'ajax_save_quiz_action'));
        add_filter('learndash_quiz_completion', array($this, 'track_learndash_quiz_completion'), 10, 2);
    }
    
    public function get_quiz_progress($quiz_id, $user_id = null) {
        global $wpdb;
        
        if ($user_id === null) {
            $user_id = get_current_user_id();
        }
        
        $table_name = $wpdb->prefix . 'ld_quiz_progress';
        $progress = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $table_name WHERE user_id = %d AND quiz_id = %d",
            $user_id, $quiz_id
        ));
        
        if (!$progress) {
            return array(
                'quiz_id' => $quiz_id,
                'user_id' => $user_id,
                'current_question' => 0,
                'user_answers' => array(),
                'score' => 0,
                'completed' => false
            );
        }
        
        return array(
            'quiz_id' => $quiz_id,
            'user_id' => $user_id,
            'current_question' => $progress->current_question,
            'user_answers' => json_decode($progress->user_answers, true) ?: array(),
            'score' => $progress->score,
            'completed' => (bool) $progress->completed
        );
    }
    
    public function update_quiz_progress($quiz_id, $current_question, $user_answers, $score = 0, $completed = false, $user_id = null) {
        global $wpdb;
        
        if ($user_id === null) {
            $user_id = get_current_user_id();
        }
        
        $table_name = $wpdb->prefix . 'ld_quiz_progress';
        
        $progress = $wpdb->get_row($wpdb->prepare(
            "SELECT id FROM $table_name WHERE user_id = %d AND quiz_id = %d",
            $user_id, $quiz_id
        ));
        
        $data = array(
            'user_id' => $user_id,
            'quiz_id' => $quiz_id,
            'current_question' => $current_question,
            'user_answers' => is_array($user_answers) ? json_encode($user_answers) : $user_answers,
            'score' => $score,
            'completed' => $completed ? 1 : 0,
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
        
        return true;
    }
    
    public function get_quiz_actions($quiz_id, $user_id = null) {
        global $wpdb;
        
        if ($user_id === null) {
            $user_id = get_current_user_id();
        }
        
        $table_name = $wpdb->prefix . 'ld_quiz_actions';
        $actions = $wpdb->get_results($wpdb->prepare(
            "SELECT action_type, question_index FROM $table_name 
             WHERE user_id = %d AND quiz_id = %d",
            $user_id, $quiz_id
        ));
        
        $result = array();
        foreach ($actions as $action) {
            if (!isset($result[$action->question_index])) {
                $result[$action->question_index] = array();
            }
            $result[$action->question_index][] = $action->action_type;
        }
        
        return $result;
    }
    
    public function save_quiz_action($quiz_id, $question_index, $action_type, $user_id = null) {
        global $wpdb;
        
        if ($user_id === null) {
            $user_id = get_current_user_id();
        }
        
        if (!in_array($action_type, array('stamp', 'dice', 'paper'))) {
            return false;
        }
        
        $table_name = $wpdb->prefix . 'ld_quiz_actions';
        
        $existing = $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM $table_name 
             WHERE user_id = %d AND quiz_id = %d AND question_index = %d AND action_type = %s",
            $user_id, $quiz_id, $question_index, $action_type
        ));
        
        if (!$existing) {
            $wpdb->insert(
                $table_name,
                array(
                    'user_id' => $user_id,
                    'quiz_id' => $quiz_id,
                    'question_index' => $question_index,
                    'action_type' => $action_type,
                    'created_at' => current_time('mysql')
                )
            );
        }
        
        return true;
    }
    
    public function ajax_save_quiz_progress() {
        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'ld_extender_quiz_nonce')) {
            wp_send_json_error('Invalid nonce');
        }
        
        $quiz_id = isset($_POST['quiz_id']) ? intval($_POST['quiz_id']) : 0;
        $current_question = isset($_POST['current_question']) ? intval($_POST['current_question']) : 0;
        $user_answers = isset($_POST['user_answers']) ? $_POST['user_answers'] : '';
        $score = isset($_POST['score']) ? intval($_POST['score']) : 0;
        $completed = isset($_POST['completed']) ? (bool) $_POST['completed'] : false;
        
        if (empty($quiz_id)) {
            wp_send_json_error('Missing quiz ID');
        }
        
        $this->update_quiz_progress($quiz_id, $current_question, $user_answers, $score, $completed);
        
        wp_send_json_success('Quiz progress saved');
    }
    
    public function ajax_save_quiz_action() {
        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'ld_extender_quiz_nonce')) {
            wp_send_json_error('Invalid nonce');
        }
        
        $quiz_id = isset($_POST['quiz_id']) ? intval($_POST['quiz_id']) : 0;
        $question_index = isset($_POST['question_index']) ? intval($_POST['question_index']) : 0;
        $action_type = isset($_POST['action_type']) ? sanitize_text_field($_POST['action_type']) : '';
        
        if (empty($quiz_id) || empty($action_type)) {
            wp_send_json_error('Missing required parameters');
        }
        
        $this->save_quiz_action($quiz_id, $question_index, $action_type);
        
        wp_send_json_success('Action saved');
    }
    
    public function track_learndash_quiz_completion($quiz_data, $user) {
        if (isset($quiz_data['quiz']) && isset($quiz_data['score']) && isset($quiz_data['count'])) {
            $quiz_id = $quiz_data['quiz']->ID;
            $score = $quiz_data['score'];
            $count = $quiz_data['count'];
            
            $user_id = $user->ID;
            
            $this->update_quiz_progress(
                $quiz_id,
                $count,
                array(),
                $score,
                true,
                $user_id
            );
        }
        
        return $quiz_data;
    }
}