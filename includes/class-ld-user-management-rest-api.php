<?php
if (!defined('ABSPATH')) {
    exit;
}

class LD_User_Management_REST_API {
    public function __construct() {
        add_action('rest_api_init', array($this, 'register_routes'));
    }
    
    public function register_routes() {
        register_rest_route('ld-user-management/v1', '/users', array(
            'methods' => 'GET',
            'callback' => array($this, 'get_users'),
            'permission_callback' => function() {
                return is_user_logged_in();
            },
            'args' => array(
                'search' => array(
                    'type' => 'string',
                    'sanitize_callback' => 'sanitize_text_field',
                ),
                'page' => array(
                    'type' => 'integer',
                    'default' => 1,
                    'sanitize_callback' => 'absint',
                ),
            ),
        ));
        
        register_rest_route('ld-user-management/v1', '/user/(?P<user_id>\d+)/quizzes', array(
            'methods' => 'GET',
            'callback' => array($this, 'get_user_quizzes'),
            'permission_callback' => function() {
                return is_user_logged_in();
            },
            'args' => array(
                'user_id' => array(
                    'type' => 'integer',
                    'required' => true,
                    'sanitize_callback' => 'absint',
                ),
            ),
        ));
        
        register_rest_route('ld-user-management/v1', '/user/(?P<user_id>\d+)/quiz/(?P<quiz_id>\d+)/reset', array(
            'methods' => 'POST',
            'callback' => array($this, 'reset_user_quiz'),
            'permission_callback' => function() {
                return is_user_logged_in();
            },
            'args' => array(
                'user_id' => array(
                    'type' => 'integer',
                    'required' => true,
                    'sanitize_callback' => 'absint',
                ),
                'quiz_id' => array(
                    'type' => 'integer',
                    'required' => true,
                    'sanitize_callback' => 'absint',
                ),
            ),
        ));
        
        register_rest_route('ld-user-management/v1', '/user/(?P<user_id>\d+)/quizzes/reset', array(
            'methods' => 'POST',
            'callback' => array($this, 'reset_all_user_quizzes'),
            'permission_callback' => function() {
                return is_user_logged_in();
            },
            'args' => array(
                'user_id' => array(
                    'type' => 'integer',
                    'required' => true,
                    'sanitize_callback' => 'absint',
                ),
            ),
        ));
    }
    
    public function get_users($request) {
        require_once LD_INTERACTIVE_TRAINING_PLUGIN_DIR . 'admin/class-ld-user-management.php';
        
        $user_management = new LD_User_Management();
        
        $search = $request->get_param('search');
        $page = $request->get_param('page');
        
        $result = $user_management->get_users($search, $page);
        
        ob_start();
        $user_management->render_user_list($result['users']);
        $html = ob_get_clean();
        
        return new WP_REST_Response(array(
            'success' => true,
            'data' => array(
                'html' => $html,
                'pagination' => $user_management->render_pagination($result['current_page'], $result['pages'], $result['total'])
            )
        ), 200);
    }
    
    public function get_user_quizzes($request) {
        require_once LD_INTERACTIVE_TRAINING_PLUGIN_DIR . 'admin/class-ld-user-management.php';
        
        $user_management = new LD_User_Management();
        
        $user_id = $request->get_param('user_id');
        
        $user = get_userdata($user_id);
        if (!$user) {
            return new WP_Error('user_not_found', 'User not found', array('status' => 404));
        }
        
        $quiz_data = $user_management->get_user_quiz_progress($user_id);
        
        ob_start();
        $user_management->render_quiz_list($quiz_data, $user_id);
        $html = ob_get_clean();
        
        return new WP_REST_Response(array(
            'success' => true,
            'data' => array(
                'user_name' => $user->display_name,
                'user_email' => $user->user_email,
                'html' => $html
            )
        ), 200);
    }
    
    public function reset_user_quiz($request) {
        require_once LD_INTERACTIVE_TRAINING_PLUGIN_DIR . 'admin/class-ld-user-management.php';
        
        $user_management = new LD_User_Management();
        
        $user_id = $request->get_param('user_id');
        $quiz_id = $request->get_param('quiz_id');
        
        $result = $user_management->reset_user_quiz_progress($user_id, $quiz_id);
        
        if ($result) {
            return new WP_REST_Response(array(
                'success' => true,
                'data' => 'Quiz progress reset successfully'
            ), 200);
        } else {
            return new WP_Error('reset_failed', 'Failed to reset quiz progress', array('status' => 500));
        }
    }
    
    public function reset_all_user_quizzes($request) {
        require_once LD_INTERACTIVE_TRAINING_PLUGIN_DIR . 'admin/class-ld-user-management.php';
        
        $user_management = new LD_User_Management();
        
        $user_id = $request->get_param('user_id');
        
        $result = $user_management->reset_all_user_quiz_progress($user_id);
        
        if ($result) {
            return new WP_REST_Response(array(
                'success' => true,
                'data' => 'All quiz progress reset successfully'
            ), 200);
        } else {
            return new WP_Error('reset_failed', 'Failed to reset quiz progress', array('status' => 500));
        }
    }
}