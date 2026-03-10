<?php

class LD_Page_Handler {
    private $page_id;
    private $quiz_templates = array(
        'yes_no'         => 'yes-or-no-quiz.php',
        'single_page'    => 'all-questions-quiz.php',
        'paginated'      => 'paginated-quiz.php',
        'result'         => 'quiz-result.php',
        'review_mistakes' => 'review-mistakes.php',
        'quiz_print'     => 'quiz-print.php'
    );

    private $exam_templates = array(
        'steps-exam'     => 'steps-exam.php',
        'result'         => 'result.php'
    );

    private const PAGE_SLUG = 'learndash-extender';
    private const STUDY_LEGISLATION_SLUG = 'study-legislation';
    private const USER_STATISTIC_SLUG = 'user-statistic';
    private const TRUE_EXAM_SLUG = 'true-exam';
    private const QUIZ_PRINT_SLUG = 'quiz-print';
    private const EXAM_PRINT_SLUG = 'exam-print';
    private const ASSIGNMENTS_SLUG = 'assignments';
    private const PAGE_ID_OPTION = 'ld_extender_page_id';
    private const STUDY_PAGE_ID_OPTION = 'ld_study_legislation_page_id';
    private const USER_STATISTIC_PAGE_ID_OPTION = 'ld_user_statistic_page_id';
    private const TRUE_EXAM_PAGE_ID_OPTION = 'ld_true_exam_page_id';
    private const QUIZ_PRINT_PAGE_ID_OPTION = 'ld_quiz_print_page_id';
    private const ASSIGNMENTS_PAGE_ID_OPTION = 'ld_assignments_page_id';

    public function __construct() {
        $this->register_hooks();
    }

    private function register_hooks() {
        add_action('init', array($this, 'register_page'));
        add_action('init', array($this, 'add_rewrite_rules'));
        add_filter('template_include', array($this, 'template_include'));
        add_filter('query_vars', array($this, 'add_query_vars'));
        register_activation_hook(LD_INTERACTIVE_TRAINING_PLUGIN_FILE, array($this, 'create_page'));
    }

    public function register_page() {
        $this->page_id = $this->get_page_id();
    }

    public function add_rewrite_rules() {
        $rules = array(
            self::PAGE_SLUG . '/?$' => 'index.php?pagename=' . self::PAGE_SLUG,
            self::PAGE_SLUG . '/' . self::STUDY_LEGISLATION_SLUG . '/?$' => 
                'index.php?pagename=' . self::PAGE_SLUG . '&study_legislation=' . self::STUDY_LEGISLATION_SLUG,
            self::PAGE_SLUG . '/' . self::USER_STATISTIC_SLUG . '/?$' => 
                'index.php?pagename=' . self::PAGE_SLUG . '&user_statistic=' . self::USER_STATISTIC_SLUG,
            self::PAGE_SLUG . '/' . self::TRUE_EXAM_SLUG . '/?$' => 
                'index.php?pagename=' . self::PAGE_SLUG . '&true_exam=' . self::TRUE_EXAM_SLUG,
            self::ASSIGNMENTS_SLUG . '/?$' => 
                'index.php?pagename=' . self::ASSIGNMENTS_SLUG . '&assignments=' . self::ASSIGNMENTS_SLUG,
            self::QUIZ_PRINT_SLUG . '/([0-9]+)/?$' => 
                'index.php?pagename=' . self::QUIZ_PRINT_SLUG . '&quiz_id=$matches[1]'
        );

        foreach ($rules as $regex => $redirect) {
            add_rewrite_rule($regex, $redirect, 'top');
        }
    }

    public function add_query_vars($vars) {
        return array_merge($vars, array('quiz_id', 'quiz_action', 'study_legislation', 'user_statistic', 'review_mistakes', 'quiz_print', 'course_id', 'exam_action', 'assignments'));
    }

    public function create_page() {
        $this->create_single_page(self::PAGE_SLUG, 'LearnDash Extender', self::PAGE_ID_OPTION);
        $this->create_single_page(self::STUDY_LEGISLATION_SLUG, 'Study Legislation', self::STUDY_PAGE_ID_OPTION);
        $this->create_single_page(self::USER_STATISTIC_SLUG, 'User Statistic', self::USER_STATISTIC_PAGE_ID_OPTION);
        $this->create_single_page(self::TRUE_EXAM_SLUG, 'True Exam', self::TRUE_EXAM_PAGE_ID_OPTION);
        $this->create_single_page(self::QUIZ_PRINT_SLUG, 'Quiz Print', self::QUIZ_PRINT_PAGE_ID_OPTION);
        $this->create_single_page(self::ASSIGNMENTS_SLUG, 'Assignments', self::ASSIGNMENTS_PAGE_ID_OPTION);
        flush_rewrite_rules();
    }

    private function create_single_page($slug, $title, $option_key) {
        if (get_page_by_path($slug)) {
            return;
        }

        $page_id = wp_insert_post(array(
            'post_title'     => $title,
            'post_name'      => $slug,
            'post_status'    => 'publish',
            'post_type'      => 'page',
            'comment_status' => 'closed',
            'ping_status'    => 'closed',
            'post_content'   => '',
        ));

        if ($page_id && !is_wp_error($page_id)) {
            update_option($option_key, $page_id);
        }
    }

    public function get_page_id() {
        return $this->get_or_set_page_id(self::PAGE_SLUG, self::PAGE_ID_OPTION);
    }

    public function get_study_legislation_page_id() {
        return $this->get_or_set_page_id(self::STUDY_LEGISLATION_SLUG, self::STUDY_PAGE_ID_OPTION);
    }

    public function get_user_statistic_page_id() {
        return $this->get_or_set_page_id(self::USER_STATISTIC_SLUG, self::USER_STATISTIC_PAGE_ID_OPTION);
    }

    public function get_true_exam_page_id() {
        return $this->get_or_set_page_id(self::TRUE_EXAM_SLUG, self::TRUE_EXAM_PAGE_ID_OPTION);
    }

    public function get_quiz_print_page_id() {
        return $this->get_or_set_page_id(self::QUIZ_PRINT_SLUG, self::QUIZ_PRINT_PAGE_ID_OPTION);
    }

    public function get_assignments_page_id() {
        return $this->get_or_set_page_id(self::ASSIGNMENTS_SLUG, self::ASSIGNMENTS_PAGE_ID_OPTION);
    }

    private function get_or_set_page_id($slug, $option_key) {
        $page_id = get_option($option_key);
        
        if (!$page_id) {
            $page = get_page_by_path($slug);
            if ($page) {
                $page_id = $page->ID;
                update_option($option_key, $page_id);
            }
        }
        
        return $page_id;
    }

    public function template_include($template) {
        if (!$this->should_handle_template()) {
            return $template;
        }

        $this->enforce_authentication();

        $custom_template = $this->get_custom_template();
        return $custom_template ? $custom_template : $template;
    }

    private function should_handle_template() {
        if (is_admin()) {
            return false;
        }
        
        return is_page(self::PAGE_SLUG) 
            || is_page(self::STUDY_LEGISLATION_SLUG) 
            || is_page(self::USER_STATISTIC_SLUG)
            || is_page(self::TRUE_EXAM_SLUG)
            || is_page(self::QUIZ_PRINT_SLUG)
            || is_page(self::ASSIGNMENTS_SLUG);
    }

    private function enforce_authentication() {
        if (!is_user_logged_in()) {
            auth_redirect();
            exit;
        }
    }

    private function get_custom_template() {
        if (get_query_var('user_statistic') === self::USER_STATISTIC_SLUG) {
            return $this->load_template('user-statistic.php');
        }

        if (get_query_var('study_legislation') === self::STUDY_LEGISLATION_SLUG) {
            return $this->load_template('study-legislation.php');
        }

        if (is_page(self::ASSIGNMENTS_SLUG) || get_query_var('assignments') === self::ASSIGNMENTS_SLUG) {
            if (!LD_WooCommerce_Integration::can_access_assignments()) {
                LD_WooCommerce_Integration::render_access_denied_page(home_url('/learndash-extender/'));
            }
            return $this->load_template('assignments.php');
        }

        if (is_page(self::QUIZ_PRINT_SLUG)) {
            return $this->load_quiz_template('quiz_print');
        }

        $quiz_id = $this->get_sanitized_quiz_id();
        $quiz_action = $this->get_sanitized_quiz_action();

        if ($this->should_show_review_mistakes()) {
            return $this->load_quiz_template('review_mistakes');
        }

        if ($this->should_show_quiz_print()) {
            return $this->load_quiz_template('quiz_print');
        }

        if ($quiz_id) {
            $this->handle_quiz_redirect($quiz_id, $quiz_action);

            if ($quiz_action === 'result') {
                return $this->load_quiz_template('result');
            }

            $quiz_type = $this->get_quiz_type($quiz_id);
            return $this->load_quiz_template($quiz_type);
        }

        $course_id = $this->get_sanitized_exam_id();
        $course_action = $this->get_sanitized_exam_action();

        if ($course_id && is_page(self::TRUE_EXAM_SLUG)) {
            $this->handle_exam_redirect($course_id, $course_action);

            if ($course_action === 'result') {
                return $this->load_exam_template('result');
            }

            return $this->load_exam_template('steps-exam');
        }

        if (is_page(self::TRUE_EXAM_SLUG)) {
            return $this->load_template('true-exam.php');
        }

        return $this->get_default_template();
    }

    private function get_sanitized_quiz_id() {
        return isset($_GET['quiz_id']) ? intval($_GET['quiz_id']) : 0;
    }

    private function get_sanitized_quiz_action() {
        return isset($_GET['quiz_action']) ? sanitize_text_field($_GET['quiz_action']) : '';
    }

    private function get_sanitized_exam_id() {
        return isset($_GET['course_id']) ? intval($_GET['course_id']) : 0;
    }

    private function get_sanitized_exam_action() {
        return isset($_GET['exam_action']) ? sanitize_text_field($_GET['exam_action']) : '';
    }

    private function should_show_review_mistakes() {
        return !empty($_GET['review_mistakes']) && isset($this->quiz_templates['review_mistakes']);
    }

    private function should_show_quiz_print() {
        return (get_query_var('quiz_print') == '1' || !empty($_GET['quiz_print'])) && $this->get_sanitized_quiz_id() && isset($this->quiz_templates['quiz_print']);
    }

    private function handle_quiz_redirect($quiz_id, $quiz_action) {
        if (
            $quiz_action === 'result' ||
            get_query_var('quiz_print') == '1' ||
            !empty($_GET['quiz_print']) ||
            is_page(self::QUIZ_PRINT_SLUG) ||
            (isset($_GET['type']) && $_GET['type'] === 'yes_no')
        ) {
            return;
        }

        $user_id = get_current_user_id();
        $status = LD_Extender_Data::get_quiz_progress_status($quiz_id, $user_id);

        if (in_array($status['status'], array('completed'))) {
            $result_url = add_query_arg(
                array('quiz_id' => $quiz_id, 'quiz_action' => 'result'),
                get_permalink($this->get_appropriate_page_id())
            );
            wp_redirect($result_url);
            exit;
        }
    }

    private function handle_exam_redirect($course_id, $course_action) {
        if ($course_action === 'result' || get_query_var('exam_print') == '1' || !empty($_GET['exam_print']) || is_page(self::EXAM_PRINT_SLUG)) {
            return;
        }

        $status = LD_Exam::is_course_exams_completed($course_id);

        if ($status) {
            $result_url = add_query_arg(
                array('course_id' => $course_id, 'exam_action' => 'result'),
                get_permalink($this->get_appropriate_page_id())
            );
            wp_redirect($result_url);
            exit;
        }
    }

    private function get_appropriate_page_id() {
        if (is_page(self::USER_STATISTIC_SLUG)) {
            return $this->get_user_statistic_page_id();
        }

        if (is_page(self::TRUE_EXAM_SLUG)) {
            return $this->get_true_exam_page_id();
        }

        if (is_page(self::QUIZ_PRINT_SLUG)) {
            return $this->get_quiz_print_page_id();
        }

        if (is_page(self::ASSIGNMENTS_SLUG)) {
            return $this->get_assignments_page_id();
        }
        
        return is_page(self::STUDY_LEGISLATION_SLUG) 
            ? $this->get_study_legislation_page_id() 
            : $this->get_page_id();
    }

    private function load_template($template_name) {
        $path = LD_INTERACTIVE_TRAINING_PLUGIN_DIR . 'templates/' . $template_name;
        return $this->validate_and_return_template($path);
    }

    private function load_quiz_template($template_key) {
        if (!isset($this->quiz_templates[$template_key])) {
            return null;
        }

        $path = LD_INTERACTIVE_TRAINING_PLUGIN_DIR . 'templates/quizzes/' . $this->quiz_templates[$template_key];
        return $this->validate_and_return_template($path);
    }

    private function load_exam_template($template_key) {
        if (!isset($this->exam_templates[$template_key])) {
            return null;
        }

        $path = LD_INTERACTIVE_TRAINING_PLUGIN_DIR . 'templates/exam/' . $this->exam_templates[$template_key];
        return $this->validate_and_return_template($path);
    }

    private function validate_and_return_template($path) {
        if (file_exists($path)) {
            return $path;
        }
        
        error_log('Missing template: ' . $path);
        return null;
    }

    private function get_default_template() {
        if (is_page(self::USER_STATISTIC_SLUG)) {
            return $this->load_template('user-statistic.php');
        }

        if (is_page(self::QUIZ_PRINT_SLUG)) {
            return $this->load_quiz_template('quiz_print');
        }

        if (is_page(self::ASSIGNMENTS_SLUG)) {
            return $this->load_template('assignments.php');
        }
        
        return is_page(self::STUDY_LEGISLATION_SLUG)
            ? $this->load_template('study-legislation.php')
            : $this->load_template('learndash-extender.php');
    }

    public function get_quiz_type($quiz_id) {
        $type_sources = array(
            get_query_var('quiz_type'),
            isset($_GET['type']) ? $_GET['type'] : null,
            get_post_meta($quiz_id, '_ld_quiz_type', true)
        );

        foreach ($type_sources as $type) {
            if (!empty($type) && array_key_exists($type, $this->quiz_templates)) {
                return $type;
            }
        }

        if ($this->is_single_page_display($quiz_id)) {
            return 'single_page';
        }

        return $this->is_yes_no_quiz($quiz_id) ? 'yes_no' : 'yes_no';
    }

    private function is_single_page_display($quiz_id) {
        return get_post_meta($quiz_id, 'question_display', true) === 'single';
    }

    private function is_yes_no_quiz($quiz_id) {
        if (!function_exists('learndash_get_quiz_questions')) {
            return false;
        }

        $quiz_questions = learndash_get_quiz_questions($quiz_id);
        if (empty($quiz_questions)) {
            return false;
        }

        foreach ($quiz_questions as $question) {
            if (!$this->is_valid_yes_no_question($question)) {
                return false;
            }
        }

        return true;
    }

    private function is_valid_yes_no_question($question) {
        $question_type = get_post_meta($question, 'question_type', true);
        if ($question_type !== 'single') {
            return false;
        }

        $options = get_post_meta($question, 'question_options', true);
        if (empty($options) || count($options) !== 2) {
            return false;
        }

        return $this->has_yes_no_options($options);
    }

    private function has_yes_no_options($options) {
        $yes_options = array('yes', 'כן', 'true', 'נכון');
        $no_options = array('no', 'לא', 'false', 'לא נכון');

        foreach ($options as $option) {
            $text = strtolower(trim($option));
            if (!in_array($text, array_merge($yes_options, $no_options))) {
                return false;
            }
        }

        return true;
    }
}