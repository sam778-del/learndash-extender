<?php
if (!defined('ABSPATH')) {
    exit;
}

class LD_User_Management {
    private $items_per_page = 20;
    
    public function __construct() {
        add_action('wp_ajax_ld_search_users', array($this, 'ajax_search_users'));
        add_action('wp_ajax_nopriv_ld_search_users', array($this, 'ajax_search_users'));
        add_action('wp_ajax_ld_get_user_quizzes', array($this, 'ajax_get_user_quizzes'));
        add_action('wp_ajax_nopriv_ld_get_user_quizzes', array($this, 'ajax_get_user_quizzes'));
        add_action('wp_ajax_ld_reset_user_quiz', array($this, 'ajax_reset_user_quiz'));
        add_action('wp_ajax_nopriv_ld_reset_user_quiz', array($this, 'ajax_reset_user_quiz'));
        add_action('wp_ajax_ld_reset_all_user_quizzes', array($this, 'ajax_reset_all_user_quizzes'));
        add_action('wp_ajax_nopriv_ld_reset_all_user_quizzes', array($this, 'ajax_reset_all_user_quizzes'));
    }
    
    public function get_users($search = '', $page = 1) {
        global $wpdb;
        
        $offset = ($page - 1) * $this->items_per_page;
        
        $where_clause = '';
        $params = array();
        
        if (!empty($search)) {
            $where_clause = "WHERE (user_login LIKE %s OR user_email LIKE %s OR display_name LIKE %s OR ID LIKE %s)";
            $search_param = '%' . $wpdb->esc_like($search) . '%';
            $params = array($search_param, $search_param, $search_param, $search_param);
        }
        
        $count_query = "SELECT COUNT(*) FROM {$wpdb->users} $where_clause";
        $total_users = $wpdb->get_var($wpdb->prepare($count_query, $params));
        
        $query = "SELECT ID, user_login, user_email, display_name FROM {$wpdb->users} $where_clause ORDER BY display_name ASC LIMIT %d OFFSET %d";
        $params[] = $this->items_per_page;
        $params[] = $offset;
        
        $users = $wpdb->get_results($wpdb->prepare($query, $params));
        
        $result = array(
            'users' => $users,
            'total' => $total_users,
            'pages' => ceil($total_users / $this->items_per_page),
            'current_page' => $page
        );
        
        return $result;
    }
    
    public function get_user_quiz_progress($user_id) {
        require_once LD_INTERACTIVE_TRAINING_PLUGIN_DIR . 'includes/class-ld-extender-data.php';
        $quiz_data = array();
        
        $user_courses = LD_Extender_Data::get_user_courses();
        
        $all_quizzes = array();
        foreach ($user_courses as $course) {
            if (isset($course['quizzes']) && is_array($course['quizzes'])) {
                $all_quizzes = array_merge($all_quizzes, $course['quizzes']);
            }
        }
        
        $quiz_ids = array();
        foreach ($all_quizzes as $quiz) {
            if (isset($quiz['id'])) {
                $quiz_ids[] = $quiz['id'];
            }
        }
        
        $all_quizzes_posts = get_posts(array(
            'post_type' => 'sfwd-quiz',
            'post_status' => 'publish',
            'numberposts' => -1,
            'orderby' => 'title',
            'order' => 'ASC',
            'include' => $quiz_ids
        ));
        
        foreach ($all_quizzes_posts as $quiz) {
            $quiz_id = $quiz->ID;
            $progress = LD_Extender_Data::get_quiz_progress_status($quiz_id, $user_id);
            $completed = LD_Extender_Data::get_quiz_completed_questions($quiz_id, $user_id);
            $total = LD_Extender_Data::get_quiz_total_questions($quiz_id);
            $percentage = LD_Extender_Data::get_quiz_percentage($quiz_id, $user_id);
            
            $status_text = 'Not Attempted';
            $status_class = 'quiz-progress-not-attempted';
            
            if (isset($progress['status'])) {
                switch ($progress['status']) {
                    case 'completed':
                        $status_text = 'Completed';
                        $status_class = 'quiz-progress-completed';
                        break;
                    case 'started':
                    case 'resumed':
                        $status_text = 'In Progress';
                        $status_class = 'quiz-progress-in-progress';
                        break;
                }
            }
            
            $quiz_data[] = array(
                'quiz_id' => $quiz_id,
                'user_id' => $user_id,
                'quiz_title' => $quiz->post_title,
                'current_question' => $completed,
                'total_questions' => $total,
                'score' => isset($progress['score']) ? $progress['score'] : 0,
                'total_points' => isset($progress['total_points']) ? $progress['total_points'] : 0,
                'percentage' => $percentage,
                'completed' => $progress['status'] === 'completed',
                'status' => $progress['status'],
                'status_text' => $status_text,
                'status_class' => $status_class,
                'last_updated' => null,
                'actions' => $this->get_quiz_actions($user_id, $quiz_id)
            );
        }
        
        usort($quiz_data, function($a, $b) {
            return strcmp($a['quiz_title'], $b['quiz_title']);
        });
        
        return $quiz_data;
    }
    
    private function get_quiz_actions($user_id, $quiz_id) {
        global $wpdb;
        
        $quiz_actions_table = $wpdb->prefix . 'ld_quiz_actions';
        
        $actions = $wpdb->get_results($wpdb->prepare(
            "SELECT action_type, COUNT(*) as count
             FROM $quiz_actions_table
             WHERE user_id = %d AND quiz_id = %d
             GROUP BY action_type",
            $user_id, $quiz_id
        ));
        
        $action_counts = array();
        foreach ($actions as $action) {
            $action_counts[$action->action_type] = $action->count;
        }
        
        return $action_counts;
    }
    
    public function reset_user_quiz_progress($user_id, $quiz_id) {
        global $wpdb;
        
        $user_id = intval($user_id);
        $quiz_id = intval($quiz_id);
        
        $quiz_progress_table = $wpdb->prefix . 'ld_quiz_progress';
        $quiz_actions_table = $wpdb->prefix . 'ld_quiz_actions';
        
        $wpdb->delete(
            $quiz_progress_table,
            array('user_id' => $user_id, 'quiz_id' => $quiz_id),
            array('%d', '%d')
        );
        
        $wpdb->delete(
            $quiz_actions_table,
            array('user_id' => $user_id, 'quiz_id' => $quiz_id),
            array('%d', '%d')
        );
        
        $statistic_ref_table = $wpdb->prefix . 'learndash_pro_quiz_statistic_ref';
        $statistic_table = $wpdb->prefix . 'learndash_pro_quiz_statistic';
        
        $quiz_pro_id = learndash_get_setting($quiz_id, 'quiz_pro');
        
        if ($quiz_pro_id) {
            $statistic_refs = $wpdb->get_results($wpdb->prepare(
                "SELECT statistic_ref_id FROM $statistic_ref_table
                 WHERE quiz_post_id = %d AND user_id = %d",
                $quiz_id, $user_id
            ));
            
            foreach ($statistic_refs as $ref) {
                $wpdb->delete(
                    $statistic_table,
                    array('statistic_ref_id' => $ref->statistic_ref_id),
                    array('%d')
                );
                
                $wpdb->delete(
                    $statistic_ref_table,
                    array('statistic_ref_id' => $ref->statistic_ref_id),
                    array('%d')
                );
            }
        }
        
        $activity_table = $wpdb->prefix . 'learndash_user_activity';
        $activity_meta_table = $wpdb->prefix . 'learndash_user_activity_meta';
        
        $activities = $wpdb->get_results($wpdb->prepare(
            "SELECT activity_id FROM $activity_table
             WHERE user_id = %d AND post_id = %d AND activity_type = 'quiz'",
            $user_id, $quiz_id
        ));
        
        foreach ($activities as $activity) {
            $wpdb->delete(
                $activity_meta_table,
                array('activity_id' => $activity->activity_id),
                array('%d')
            );
            
            $wpdb->delete(
                $activity_table,
                array('activity_id' => $activity->activity_id),
                array('%d')
            );
        }
        
        $user_meta_keys = array(
            'quiz_progress_' . $quiz_id,
            'quiz_completed_' . $quiz_id,
            'quiz_score_' . $quiz_id,
            'quiz_attempts_' . $quiz_id
        );
        
        foreach ($user_meta_keys as $meta_key) {
            delete_user_meta($user_id, $meta_key);
        }
        
        return true;
    }
    
    public function reset_all_user_quiz_progress($user_id) {
        global $wpdb;
        
        $user_id = intval($user_id);
        
        $quiz_progress_table = $wpdb->prefix . 'ld_quiz_progress';
        $quiz_actions_table = $wpdb->prefix . 'ld_quiz_actions';
        
        $wpdb->delete(
            $quiz_progress_table,
            array('user_id' => $user_id),
            array('%d')
        );
        
        $wpdb->delete(
            $quiz_actions_table,
            array('user_id' => $user_id),
            array('%d')
        );
        
        $statistic_ref_table = $wpdb->prefix . 'learndash_pro_quiz_statistic_ref';
        $statistic_table = $wpdb->prefix . 'learndash_pro_quiz_statistic';
        
        $statistic_refs = $wpdb->get_results($wpdb->prepare(
            "SELECT statistic_ref_id FROM $statistic_ref_table WHERE user_id = %d",
            $user_id
        ));
        
        foreach ($statistic_refs as $ref) {
            $wpdb->delete(
                $statistic_table,
                array('statistic_ref_id' => $ref->statistic_ref_id),
                array('%d')
            );
            
            $wpdb->delete(
                $statistic_ref_table,
                array('statistic_ref_id' => $ref->statistic_ref_id),
                array('%d')
            );
        }
        
        $activity_table = $wpdb->prefix . 'learndash_user_activity';
        $activity_meta_table = $wpdb->prefix . 'learndash_user_activity_meta';
        
        $activities = $wpdb->get_results($wpdb->prepare(
            "SELECT activity_id FROM $activity_table
             WHERE user_id = %d AND activity_type = 'quiz'",
            $user_id
        ));
        
        foreach ($activities as $activity) {
            $wpdb->delete(
                $activity_meta_table,
                array('activity_id' => $activity->activity_id),
                array('%d')
            );
            
            $wpdb->delete(
                $activity_table,
                array('activity_id' => $activity->activity_id),
                array('%d')
            );
        }
        
        $all_user_meta = $wpdb->get_results($wpdb->prepare(
            "SELECT meta_key FROM {$wpdb->usermeta}
             WHERE user_id = %d AND (meta_key LIKE %s OR meta_key LIKE %s)",
            $user_id, 'quiz_%', 'learndash_%'
        ));
        
        foreach ($all_user_meta as $meta) {
            if (strpos($meta->meta_key, 'quiz_') === 0 || strpos($meta->meta_key, 'learndash_') === 0) {
                delete_user_meta($user_id, $meta->meta_key);
            }
        }
        
        return true;
    }
    
    public function ajax_search_users() {
        $search = isset($_POST['search']) ? sanitize_text_field($_POST['search']) : '';
        $page = isset($_POST['page']) ? intval($_POST['page']) : 1;
        
        $result = $this->get_users($search, $page);
        
        ob_start();
        $this->render_user_list($result['users']);
        $html = ob_get_clean();
        
        wp_send_json_success(array(
            'html' => $html,
            'pagination' => $this->render_pagination($result['current_page'], $result['pages'], $result['total'])
        ));
    }
    
    public function ajax_get_user_quizzes() {
        $user_id = isset($_POST['user_id']) ? intval($_POST['user_id']) : 0;
        
        if (empty($user_id)) {
            wp_send_json_error('Invalid user ID');
        }
        
        $user = get_userdata($user_id);
        if (!$user) {
            wp_send_json_error('User not found');
        }
        
        $quiz_data = $this->get_user_quiz_progress($user_id);
        
        ob_start();
        $this->render_quiz_list($quiz_data, $user_id);
        $html = ob_get_clean();
        
        wp_send_json_success(array(
            'user_name' => $user->display_name,
            'user_email' => $user->user_email,
            'html' => $html
        ));
    }
    
    public function ajax_reset_user_quiz() {
        $user_id = isset($_POST['user_id']) ? intval($_POST['user_id']) : 0;
        $quiz_id = isset($_POST['quiz_id']) ? intval($_POST['quiz_id']) : 0;
        
        if (empty($user_id) || empty($quiz_id)) {
            wp_send_json_error('Invalid parameters');
        }
        
        $result = $this->reset_user_quiz_progress($user_id, $quiz_id);
        
        if ($result) {
            wp_send_json_success('Quiz progress reset successfully');
        } else {
            wp_send_json_error('Failed to reset quiz progress');
        }
    }
    
    public function ajax_reset_all_user_quizzes() {
        $user_id = isset($_POST['user_id']) ? intval($_POST['user_id']) : 0;
        
        if (empty($user_id)) {
            wp_send_json_error('Invalid user ID');
        }
        
        $result = $this->reset_all_user_quiz_progress($user_id);
        
        if ($result) {
            wp_send_json_success('All quiz progress reset successfully');
        } else {
            wp_send_json_error('Failed to reset quiz progress');
        }
    }
    
    public function render_user_list($users) {
        if (empty($users)) {
            echo '<tr><td colspan="4" class="no-users-message">' . __('No users found.', 'learndash-interactive-training') . '</td></tr>';
            return;
        }
        
        foreach ($users as $user) {
            $display_name = $user->display_name;
            $avatar_initial = mb_strtoupper(mb_substr($display_name, 0, 1, 'UTF-8'), 'UTF-8');
            $quiz_count = $this->get_user_quiz_count($user->ID);
            
            echo '<tr>';
            echo '<td class="user-info-cell">';
            echo '<div class="user-avatar">' . esc_html($avatar_initial) . '</div>';
            echo '<div>';
            echo '<strong>' . esc_html($display_name) . '</strong><br>';
            echo '<span class="user-id">ID: ' . esc_html($user->ID) . '</span>';
            echo '</div>';
            echo '</td>';
            echo '<td>' . esc_html($user->user_email) . '</td>';
            echo '<td>';
            if ($quiz_count['total'] > 0) {
                echo '<span class="quiz-progress-badge quiz-progress-completed">' . sprintf(__('%d Completed', 'learndash-interactive-training'), $quiz_count['completed']) . '</span> ';
                echo '<span class="quiz-progress-badge quiz-progress-in-progress">' . sprintf(__('%d In Progress', 'learndash-interactive-training'), $quiz_count['in_progress']) . '</span>';
            } else {
                echo '<span class="quiz-progress-badge quiz-progress-not-attempted">' . __('No Attempts', 'learndash-interactive-training') . '</span>';
            }
            echo '</td>';
            echo '<td class="action-buttons">';
            echo '<button type="button" class="button manage-user-btn" data-user-id="' . esc_attr($user->ID) . '">' . __('Manage', 'learndash-interactive-training') . '</button>';
            echo '</td>';
            echo '</tr>';
        }
    }
    
    public function render_quiz_list($quiz_data) {
        if (empty($quiz_data)) {
            echo '<p>' . __('No quizzes found.', 'learndash-interactive-training') . '</p>';
            return;
        }
        
        foreach ($quiz_data as $quiz) {
            echo '<div class="quiz-item">';
            echo '<div class="quiz-item-header">';
            echo '<h5 class="quiz-title">' . esc_html($quiz['quiz_title']) . '</h5>';
            echo '<span class="quiz-status ' . esc_attr($quiz['status_class']) . '">' . esc_html($quiz['status_text']) . '</span>';
            echo '</div>';
            
            echo '<div class="quiz-details">';
            echo '<div class="quiz-detail"><strong>' . __('Score:', 'learndash-interactive-training') . '</strong> ' . esc_html($quiz['score']) . '/' . esc_html($quiz['total_points']) . '</div>';
            $score_percentage = $quiz['total_points'] > 0 ? round(($quiz['score'] / $quiz['total_points']) * 100) : 0;
            echo '<div class="quiz-progress-bar-container">';
            echo '<div class="quiz-progress-bar" style="width: ' . esc_attr($score_percentage) . '%"></div>';
            echo '<span class="quiz-progress-percentage">' . esc_html($score_percentage) . '%</span>';
            echo '</div>';
            echo '</div>';
            
            if (!empty($quiz['actions'])) {
                echo '<div class="quiz-actions">';
                echo '<strong>' . __('Actions:', 'learndash-interactive-training') . '</strong> ';
                $action_labels = array(
                    'stamp' => __('Stamp', 'learndash-interactive-training'),
                    'dice' => __('Dice', 'learndash-interactive-training'),
                    'paper' => __('Paper', 'learndash-interactive-training')
                );
                
                $action_parts = array();
                foreach ($quiz['actions'] as $action_type => $count) {
                    $label = isset($action_labels[$action_type]) ? $action_labels[$action_type] : $action_type;
                    $action_parts[] = esc_html($label) . ': ' . esc_html($count);
                }
                echo implode(', ', $action_parts);
                echo '</div>';
            }
            
            echo '<div class="quiz-actions-buttons" style="margin-top: 10px;">';
            echo '<button type="button" class="button button-small reset-quiz-btn" data-user-id="' . esc_attr($quiz['user_id']) . '" data-quiz-id="' . esc_attr($quiz['quiz_id']) . '">' . __('Reset This Quiz', 'learndash-interactive-training') . '</button>';
            echo '</div>';
            
            echo '</div>';
        }
    }
    
    public function render_pagination($current_page, $total_pages, $total_items) {
        if ($total_pages <= 1) {
            return '';
        }
        
        $html = '<div class="tablenav-pages">';
        $html .= '<span class="displaying-num">' . sprintf(_n('%d item', '%d items', $total_items), $total_items) . '</span>';
        
        $html .= '<span class="pagination-links">';
        
        if ($current_page > 1) {
            $html .= '<a class="prev-page button" href="#" data-page="' . ($current_page - 1) . '">&lsaquo;</a>';
        } else {
            $html .= '<span class="tablenav-pages-navspan button disabled">&lsaquo;</span>';
        }
        
        $start_page = max(1, $current_page - 2);
        $end_page = min($total_pages, $current_page + 2);
        
        if ($start_page > 1) {
            $html .= '<a class="page-numbers button" href="#" data-page="1">1</a>';
            if ($start_page > 2) {
                $html .= '<span class="tablenav-pages-navspan">...</span>';
            }
        }
        
        for ($i = $start_page; $i <= $end_page; $i++) {
            $class = $i == $current_page ? 'current' : '';
            $html .= '<a class="page-numbers button ' . $class . '" href="#" data-page="' . $i . '">' . $i . '</a>';
        }
        
        if ($end_page < $total_pages) {
            if ($end_page < $total_pages - 1) {
                $html .= '<span class="tablenav-pages-navspan">...</span>';
            }
            $html .= '<a class="page-numbers button" href="#" data-page="' . $total_pages . '">' . $total_pages . '</a>';
        }
        
        if ($current_page < $total_pages) {
            $html .= '<a class="next-page button" href="#" data-page="' . ($current_page + 1) . '">&rsaquo;</a>';
        } else {
            $html .= '<span class="tablenav-pages-navspan button disabled">&rsaquo;</span>';
        }
        
        $html .= '</span>';
        $html .= '</div>';
        
        return $html;
    }
    
    private function get_user_quiz_count($user_id) {
        require_once LD_INTERACTIVE_TRAINING_PLUGIN_DIR . 'includes/class-ld-extender-data.php';
        
        $user_courses = LD_Extender_Data::get_user_courses([], '', '', $user_id);
        
        $all_quizzes = array();
        foreach ($user_courses as $course) {
            if (isset($course['quizzes']) && is_array($course['quizzes'])) {
                $all_quizzes = array_merge($all_quizzes, $course['quizzes']);
            }
        }
        
        $counts = array(
            'completed' => 0,
            'in_progress' => 0,
            'total' => 0
        );
        
        foreach ($all_quizzes as $quiz) {
            if (isset($quiz['status'])) {
                $status = $quiz['status'];
                if (is_array($status) && isset($status['status'])) {
                    $status = $status['status'];
                }
                
                if ($status === 'completed') {
                    $counts['completed']++;
                } elseif (in_array($status, array('started', 'resumed'))) {
                    $counts['in_progress']++;
                }
                $counts['total']++;
            }
        }
        
        return $counts;
    }
}