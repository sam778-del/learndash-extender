<?php
class LD_Activator {
    public static function activate() {
        global $wpdb;
        
        self::create_response_time_table();
        self::create_quiz_progress_table();
        self::create_quiz_actions_table();
        self::create_assignment_table();
        self::create_assignment_answer_table();
        
        update_option('ld_interactive_training_version', LD_INTERACTIVE_TRAINING_VERSION);
    }
    
    private static function create_response_time_table() {
        global $wpdb;
        
        $charset_collate = $wpdb->get_charset_collate();
        $table_name = $wpdb->prefix . 'ld_response_timing';
        
        $sql = "CREATE TABLE $table_name (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            user_id bigint(20) NOT NULL,
            quiz_id bigint(20) NOT NULL,
            statistic_ref_id bigint(20) NOT NULL,
            question_id bigint(20) NOT NULL,
             response_time    VARCHAR(10) NOT NULL DEFAULT '0:00',
            created_at datetime DEFAULT CURRENT_TIMESTAMP NOT NULL,
            PRIMARY KEY  (id),
            KEY user_quiz (user_id, quiz_id),
            KEY question (question_id)
        ) $charset_collate;";
        
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta($sql);
    }
    
    private static function create_quiz_progress_table() {
        global $wpdb;
        
        $charset_collate = $wpdb->get_charset_collate();
        $table_name = $wpdb->prefix . 'ld_quiz_progress';
        
        $sql = "CREATE TABLE $table_name (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            user_id bigint(20) NOT NULL,
            quiz_id bigint(20) NOT NULL,
            statistic_ref_id bigint(20) NOT NULL,
            current_question int(11) NOT NULL DEFAULT 0,
            user_answers longtext,
            score int(11) NOT NULL DEFAULT 0,
            completed tinyint(1) NOT NULL DEFAULT 0,
            time_used varchar(10) NOT NULL DEFAULT '00:00',
            time_remaining varchar(10) NOT NULL DEFAULT '00:00',
            last_updated datetime DEFAULT CURRENT_TIMESTAMP NOT NULL,
            PRIMARY KEY  (id),
            UNIQUE KEY user_quiz (user_id, quiz_id),
            KEY quiz_id (quiz_id)
        ) $charset_collate;";
        
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta($sql);
    }
    
    private static function create_quiz_actions_table() {
        global $wpdb;
        
        $charset_collate = $wpdb->get_charset_collate();
        $table_name = $wpdb->prefix . 'ld_quiz_actions';
        
        $sql = "CREATE TABLE $table_name (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            user_id bigint(20) NOT NULL,
            quiz_id bigint(20) NOT NULL,
            statistic_ref_id bigint(20) NOT NULL,
            question_index int(11) NOT NULL,
            action_type varchar(20) NOT NULL,
            created_at datetime DEFAULT CURRENT_TIMESTAMP NOT NULL,
            PRIMARY KEY  (id),
            KEY user_quiz (user_id, quiz_id),
            KEY question_index (question_index)
        ) $charset_collate;";
        
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta($sql);
    }

    private static function create_assignment_table() {
        global $wpdb;

        $charset_collate = $wpdb->get_charset_collate();
        $table_name = $wpdb->prefix . 'ld_v1_true_exam_assignment';

        $sql = "CREATE TABLE $table_name (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            assignment_name varchar(255) NOT NULL,
            total_question int(11) NOT NULL DEFAULT 20,
            course_id text NULL DEFAULT NULL,
            file_path varchar(500) NULL DEFAULT NULL,
            file_path_solution varchar(500) NULL DEFAULT NULL,
            file_path_grade varchar(500) NULL DEFAULT NULL,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY  (id)
        ) $charset_collate;";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta($sql);

        $existing = $wpdb->get_var("SELECT COUNT(*) FROM $table_name WHERE assignment_name IN ('מטלה 1', 'מטלה 2')");
        
        if ($existing == 0) {
            $wpdb->insert(
                $table_name,
                array(
                    'assignment_name' => 'מטלה 1',
                    'total_question' => 20,
                    'file_path' => NULL
                ),
                array('%s', '%d', '%s')
            );

            $wpdb->insert(
                $table_name,
                array(
                    'assignment_name' => 'מטלה 2',
                    'total_question' => 20,
                    'file_path' => NULL
                ),
                array('%s', '%d', '%s')
            );
        }
    }

    private static function create_assignment_answer_table() {
        global $wpdb;

        $charset_collate = $wpdb->get_charset_collate();
        $table_name = $wpdb->prefix . 'ld_v1_true_exam_assignment_answer';

        $sql = "CREATE TABLE $table_name (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            assignment_id bigint(20) unsigned NOT NULL,
            user_id bigint(20) unsigned NOT NULL,
            course_id bigint(20) unsigned NOT NULL,
            file_path varchar(500) NULL DEFAULT NULL,
            status varchar(50) NOT NULL DEFAULT 'pending',
            feedback_status varchar(50) NOT NULL DEFAULT 'waiting',
            feedback_text text NULL DEFAULT NULL,
            score decimal(5,2) NULL DEFAULT NULL,
            submitted_at datetime NULL DEFAULT NULL,
            feedback_at datetime NULL DEFAULT NULL,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            KEY assignment_id (assignment_id),
            KEY user_id (user_id),
            KEY course_id (course_id),
            KEY status (status)
        ) $charset_collate;";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta($sql);
    }
}