<?php
if (!defined('ABSPATH')) {
    exit;
}

class LD_Admin_Menu {
    public function __construct() {
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_scripts'));
    }
    
    public function add_admin_menu() {
        add_menu_page(
            __('LearnDash Extender', 'learndash-interactive-training'),
            __('LearnDash Extender', 'learndash-interactive-training'),
            'manage_options',
            'learndash-extender',
            array($this, 'render_statistics_page'),
            'dashicons-welcome-learn-more',
            30
        );
        
        add_submenu_page(
            'learndash-extender',
            __('Statistics', 'learndash-interactive-training'),
            __('Statistics', 'learndash-interactive-training'),
            'manage_options',
            'learndash-extender',
            array($this, 'render_statistics_page')
        );
        
        add_submenu_page(
            'learndash-extender',
            __('User Management', 'learndash-interactive-training'),
            __('User Management', 'learndash-interactive-training'),
            'manage_options',
            'learndash-extender-user-management',
            array($this, 'render_user_management_page')
        );
        
        add_submenu_page(
            'learndash-extender',
            __('CSV Import', 'learndash-interactive-training'),
            __('CSV Import', 'learndash-interactive-training'),
            'manage_options',
            'learndash-extender-csv-import',
            array($this, 'render_csv_import_page')
        );
        
        add_submenu_page(
            'learndash-extender',
            __('Questions Export', 'learndash-interactive-training'),
            __('Questions Export', 'learndash-interactive-training'),
            'manage_options',
            'learndash-extender-questions-export',
            array($this, 'render_questions_export_page')
        );
        
        add_submenu_page(
            'learndash-extender',
            __('Assignments', 'learndash-interactive-training'),
            __('Assignments', 'learndash-interactive-training'),
            'manage_options',
            'learndash-extender-assignments',
            array($this, 'render_assignments_page')
        );
        
        add_submenu_page(
            'learndash-extender',
            __('Courses & Quizzes', 'learndash-interactive-training'),
            __('Courses & Quizzes', 'learndash-interactive-training'),
            'manage_options',
            'learndash-extender-courses-quizzes',
            array($this, 'render_courses_quizzes_page')
        );
    }
    
    public function render_user_management_page() {
        require_once plugin_dir_path(__FILE__) . 'user-management-page.php';
    }
    
    public function render_csv_import_page() {
        require_once plugin_dir_path(dirname(__FILE__)) . 'templates/admin/csv-import.php';
    }
    
    public function render_questions_export_page() {
        require_once plugin_dir_path(dirname(__FILE__)) . 'templates/admin/questions-export.php';
    }
    
    public function render_statistics_page() {
        require_once plugin_dir_path(dirname(__FILE__)) . 'templates/admin/statistics.php';
    }
    
    public function render_assignments_page() {
        require_once plugin_dir_path(dirname(__FILE__)) . 'templates/admin/assignments.php';
    }
    
    public function render_courses_quizzes_page() {
        require_once plugin_dir_path(dirname(__FILE__)) . 'templates/admin/courses-quizzes.php';
    }
    
    public function enqueue_admin_scripts($hook) {
        if (strpos($hook, 'learndash-extender') === false) {
            return;
        }
        
        $plugin_url = plugin_dir_url(dirname(__FILE__));
        
        wp_enqueue_style('learndash-extender-admin-style', $plugin_url . 'assets/css/admin-style.css', array(), '1.2.9');
        
        switch ($hook) {
            case 'learndash-extender_page_learndash-extender-user-management':
                wp_enqueue_script('learndash-extender-user-management', $plugin_url . 'assets/js/user-management.js', array('jquery'), '1.2.9', true);
                wp_localize_script('learndash-extender-user-management', 'ldUserManagement', array(
                    'root' => esc_url_raw(rest_url()),
                    'nonce' => wp_create_nonce('wp_rest')
                ));
                break;
                
            case 'learndash-extender_page_learndash-extender-csv-import':
                wp_enqueue_media();
                wp_enqueue_script('learndash-extender-csv-import', $plugin_url . 'assets/js/admin-script.js', array('jquery', 'media-upload', 'media-views'), time(), true);
                wp_localize_script('learndash-extender-csv-import', 'ldInteractiveAdmin', array(
                    'ajaxUrl' => admin_url('admin-ajax.php'),
                    'nonce' => wp_create_nonce('ld-interactive-admin-nonce'),
                    'strings' => array(
                        'importStarted' => __('Import started...', 'learndash-interactive-training'),
                        'importComplete' => __('Import completed successfully!', 'learndash-interactive-training'),
                        'importError' => __('Error during import. Please check the log.', 'learndash-interactive-training'),
                        'confirmReplace' => __('This will replace all existing questions in the selected quiz (or quizzes identified in the file). Continue?', 'learndash-interactive-training')
                    )
                ));
                break;
                
            case 'learndash-extender_page_learndash-extender-assignments':
                wp_enqueue_media();
                wp_enqueue_style('select2', 'https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css', array(), '4.1.0');
                wp_enqueue_script('select2', 'https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js', array('jquery'), '4.1.0', true);
                wp_enqueue_script('learndash-extender-assignments', $plugin_url . 'assets/js/admin-assignments.js', array('jquery', 'select2'), time(), true);
                wp_localize_script('learndash-extender-assignments', 'ldAssignments', array(
                    'restUrl' => esc_url_raw(rest_url('ld-assignment/v1/')),
                    'nonce' => wp_create_nonce('wp_rest'),
                    'strings' => array(
                        'selectFile' => __('בחר קובץ', 'learndash-interactive-training'),
                        'removeFile' => __('הסר', 'learndash-interactive-training'),
                        'confirmDelete' => __('האם אתה בטוח שברצונך למחוק את המטלה?', 'learndash-interactive-training'),
                        'saving' => __('שומר...', 'learndash-interactive-training'),
                        'saved' => __('המטלה נשמרה בהצלחה!', 'learndash-interactive-training'),
                        'error' => __('אירעה שגיאה. נסה שוב.', 'learndash-interactive-training'),
                        'createTitle' => __('יצירת מטלה חדשה', 'learndash-interactive-training'),
                        'editTitle' => __('עריכת מטלה', 'learndash-interactive-training')
                    )
                ));
                break;
                
            case 'toplevel_page_learndash-extender':
                wp_enqueue_style('learndash-extender-statistics-style', $plugin_url . 'assets/css/admin-statistic.css', array(), '1.2.9');
                wp_enqueue_script('learndash-extender-statistics', $plugin_url . 'assets/js/statistics.js', array('jquery', 'chart-js'), '1.2.9', true);
                wp_localize_script('learndash-extender-statistics', 'ldStatistics', array(
                    'root' => esc_url_raw(rest_url()),
                    'nonce' => wp_create_nonce('wp_rest'),
                    'strings' => array(
                        'loading' => __('Loading...', 'learndash-interactive-training'),
                        'error' => __('Error loading data', 'learndash-interactive-training'),
                        'noData' => __('No data available', 'learndash-interactive-training')
                    )
                ));
                break;
                
            case 'learndash-extender_page_learndash-extender-courses-quizzes':
                wp_enqueue_script('learndash-extender-courses-quizzes', $plugin_url . 'assets/js/courses-quizzes.js', array('jquery'), time(), true);
                wp_localize_script('learndash-extender-courses-quizzes', 'ldCoursesQuizzes', array(
                    'ajaxUrl' => admin_url('admin-ajax.php'),
                    'nonce' => wp_create_nonce('ld-courses-quizzes-nonce'),
                    'strings' => array(
                        'loading' => __('Loading...', 'learndash-interactive-training'),
                        'error' => __('Error loading data', 'learndash-interactive-training'),
                        'noQuizzes' => __('No quizzes found', 'learndash-interactive-training')
                    )
                ));
                break;
        }
    }
}