<?php

class LD_CSV_Importer {
    private $log = array();
    private $processed_quizzes_data = array(); 
    private $import_session_quiz_cache = array();

    public function __construct() {
        add_action('wp_ajax_ld_process_csv_import', array($this, 'process_csv_import'));
        add_action('wp_ajax_ld_download_sample_csv', array($this, 'download_sample_csv'));
    }

    private function get_question_ids_for_quiz($question_mapper, $pro_quiz_id) {
        $question_ids = array();
        
        if (!$pro_quiz_id || $pro_quiz_id <= 0) {
            return $question_ids;
        }
        
        try {
            $questions = $question_mapper->fetchAll($pro_quiz_id);
            if (!empty($questions) && is_array($questions)) {
                foreach ($questions as $question) {
                    if (method_exists($question, 'getId')) {
                        $question_ids[] = $question->getId();
                    }
                }
            }
        } catch (Exception $e) {
            $this->log[] = sprintf(
                __('Error fetching questions for quiz %d: %s', 'learndash-interactive-training'),
                $pro_quiz_id,
                $e->getMessage()
            );
        }
        
        return $question_ids;
    }

    private function get_available_quizzes() {
        $args = array(
            'post_type' => 'sfwd-quiz',
            'posts_per_page' => -1,
            'orderby' => 'title',
            'order' => 'ASC',
            'post_status' => 'publish'
        );
        
        $quiz_query = new WP_Query($args);
        $quizzes = array();
        
        if ($quiz_query->have_posts()) {
            while ($quiz_query->have_posts()) {
                $quiz_query->the_post();
                $quizzes[get_the_ID()] = get_the_title();
            }
        }
        
        wp_reset_postdata();
        return $quizzes;
    }
    
    private function normalize_csv_header($header_field) {
        $header_field = strtolower(trim($header_field));
        
        $map = array(
            'id' => 'csv_id',
            'זמן פר שאלה' => 'time_per_question_seconds',
            'רמת קושי' => 'difficulty_level',
            'גוף השאלה' => 'question',
            'תשובה נכונה באות' => 'hebrew_correct_alternative',
            'תשובה נכונה במספר' => 'correct_answer',
            'מקבץ' => 'quiz_name',
            'מספר הקורס' => 'csv_course_identifier',
            'חלופה א' => 'answer1',
            'חלופה ב' => 'answer2',
            'חלופה ג' => 'answer3',
            'חלופה ד' => 'answer4',
            'single' => 'single',
            'נכון / לא נכון' => 'true_false',
            'multiple' => 'multiple',
            'פתרון מורחב' => 'explanation',
            'הסוגיה' => 'the_issue',
            'סוג הנושא' => 'subject_type',
        );
        
        return isset($map[$header_field]) ? $map[$header_field] : str_replace(' ', '_', $header_field);
    }

    private function get_existing_course_by_title($course_title) {
        if (empty($course_title)) {
            return 0;
        }

        $existing_course = get_page_by_title($course_title, OBJECT, 'sfwd-courses');
        if ($existing_course) {
            return $existing_course->ID;
        }
        
        $args = array(
            'post_type' => 'sfwd-courses',
            'post_status' => 'publish',
            'posts_per_page' => 1,
            's' => $course_title,
            'exact' => false
        );
        
        $course_query = new WP_Query($args);
        if ($course_query->have_posts()) {
            $course = $course_query->posts[0];
            return $course->ID;
        }
        
        return 0;
    }

    private function save_legislation_file_to_course($course_id, $attachment_id) {
        if (empty($course_id) || empty($attachment_id)) {
            return false;
        }

        if (!function_exists('update_field')) {
            $this->log[] = __('ACF not available. Cannot save legislation file.', 'learndash-interactive-training');
            return false;
        }

        $result = update_field('exam_legislation_file', $attachment_id, $course_id);
        
        if ($result) {
            $this->log[] = sprintf(
                __('Legislation file (ID: %d) attached to course ID %d', 'learndash-interactive-training'),
                $attachment_id,
                $course_id
            );
            return true;
        }

        return false;
    }

    private function assign_quiz_tag($quiz_post_id, $tag_name) {
        if (empty($quiz_post_id) || empty($tag_name)) {
            return false;
        }
        
        $tag_name = trim($tag_name);
        if (empty($tag_name)) {
            return false;
        }
        
        $existing_tags = wp_get_post_tags($quiz_post_id, array('fields' => 'names'));
        if (in_array($tag_name, $existing_tags)) {
            return true;
        }
        
        $result = wp_set_post_tags($quiz_post_id, array($tag_name), true);
        
        return !is_wp_error($result);
    }

    private function find_existing_quizzes($quiz_name, $ld_course_id = 0, $import_type = 'quiz') {
        global $wpdb;
        
        if ($ld_course_id <= 0) {
            return array();
        }

        $parts = preg_split('/[\-–—]+/u', $quiz_name);
        $search_part = trim(end($parts));

        if (empty($search_part)) {
            return array();
        }

        $search_word = '%' . $wpdb->esc_like($search_part) . '%';
        $quiz_ids = $wpdb->get_col($wpdb->prepare(
            "SELECT ID FROM {$wpdb->posts} WHERE post_title LIKE %s AND post_type = 'sfwd-quiz' AND post_status = 'publish'",
            $search_word
        ));

        if (empty($quiz_ids)) {
            return array();
        }

        $matching_quizzes = array();

        foreach ($quiz_ids as $quiz_id) {
            $quiz_id = (int) $quiz_id;
            $quiz_course_id = (int) get_post_meta($quiz_id, 'course_id', true);

            if ($quiz_course_id !== $ld_course_id) {
                continue;
            }

            $quiz_type = get_post_meta($quiz_id, 'quiz_type', true);

            if ($import_type === 'exam' && $quiz_type !== 'exam') {
                continue;
            }
            if ($import_type === 'true_false' && $quiz_type !== 'true_false') {
                continue;
            }
            if ($import_type === 'quiz' && !empty($quiz_type)) {
                continue;
            }

            $pro_quiz_id = (int) get_post_meta($quiz_id, 'quiz_pro_id', true);
            $existing_tags = wp_get_post_tags($quiz_id, array('fields' => 'names'));
            
            $matching_quizzes[] = array(
                'quiz_post_id' => $quiz_id,
                'pro_quiz_id'  => $pro_quiz_id,
                'course_id'    => $quiz_course_id,
                'tags'         => $existing_tags
            );
        }

        return $matching_quizzes;
    }

    private function delete_quiz_completely($quiz_post_id, $pro_quiz_id) {
        try {
            if (!class_exists('WpProQuiz_Model_QuestionMapper') || !class_exists('WpProQuiz_Model_QuizMapper')) {
                wp_delete_post($quiz_post_id, true);
                return;
            }

            $question_mapper = new WpProQuiz_Model_QuestionMapper();
            $quiz_mapper = new WpProQuiz_Model_QuizMapper();

            if ($pro_quiz_id > 0) {
                $question_ids = $this->get_question_ids_for_quiz($question_mapper, $pro_quiz_id);
                if (!empty($question_ids)) {
                    foreach ($question_ids as $question_id) {
                        $question_mapper->delete($question_id);
                        
                        if (function_exists('learndash_get_question_post_by_pro_id')) {
                            $question_post_id = learndash_get_question_post_by_pro_id($question_id);
                            if ($question_post_id) {
                                wp_delete_post($question_post_id, true);
                            }
                        }
                    }
                }
                
                $quiz_mapper->delete($pro_quiz_id);
            }

            wp_delete_post($quiz_post_id, true);
        } catch (Exception $e) {
            $this->log[] = sprintf(
                __('Error deleting quiz (Post ID: %d, Pro ID: %d): %s', 'learndash-interactive-training'),
                $quiz_post_id,
                $pro_quiz_id,
                $e->getMessage()
            );
            error_log('LD CSV Importer - delete_quiz_completely error: ' . $e->getMessage());
        }
    }

    private function create_new_quiz($quiz_name, $ld_course_id, $time_per_question_for_meta, $quiz_type, $import_type) {
        $quiz_args = array(
            'post_title'   => $quiz_name,
            'post_content' => '',
            'post_status'  => 'publish',
            'post_type'    => 'sfwd-quiz',
            'post_author'  => get_current_user_id(),
        );
        
        $quiz_post_id = wp_insert_post($quiz_args);

        if (is_wp_error($quiz_post_id)) {
            return null;
        }

        if ($ld_course_id > 0) {
            update_post_meta($quiz_post_id, 'course_id', $ld_course_id);
            
            if (function_exists('learndash_set_course_steps')) {
                $course_steps = learndash_get_course_steps($ld_course_id);
                if (!is_array($course_steps)) {
                    $course_steps = array();
                }
                if (!isset($course_steps['sfwd-quiz'])) {
                    $course_steps['sfwd-quiz'] = array();
                }
                if (!in_array($quiz_post_id, $course_steps['sfwd-quiz'])) {
                    $course_steps['sfwd-quiz'][] = $quiz_post_id;
                    learndash_set_course_steps($ld_course_id, $course_steps);
                }
            } else {
                add_post_meta($ld_course_id, 'ld_course_steps_arr_sfwd-quiz', $quiz_post_id);
            }
        }

        if (!class_exists('WpProQuiz_Model_QuizMapper') || !class_exists('WpProQuiz_Model_Quiz')) {
            wp_delete_post($quiz_post_id, true);
            return null;
        }

        $quiz_mapper = new WpProQuiz_Model_QuizMapper();
        $pro_quiz = new WpProQuiz_Model_Quiz();

        $pro_quiz->setName(sanitize_text_field($quiz_name));
        $pro_quiz->setText('AAZZAAZZ');
        $pro_quiz->setTitleHidden(false);
        $pro_quiz->setAutostart(false);
        $pro_quiz->setQuizModus(WpProQuiz_Model_Quiz::QUIZ_MODUS_SINGLE);
        $pro_quiz->setQuestionModus(0);
        $pro_quiz->setQuestionsPerPage(0);
        $pro_quiz->setShowAverageResult(true);
        $pro_quiz->setShowCategoryScore(true);
        $pro_quiz->setStatisticsOn(true);
        $pro_quiz->setResultGradeEnabled(true);
        $pro_quiz->setShowPoints(true);
        $pro_quiz->setStartOnlyRegisteredUser(true);
        $pro_quiz->setShowCategory(true);
        $pro_quiz->setShowMaxQuestion(false);
        $pro_quiz->setBtnRestartQuizHidden(false);
        $pro_quiz->setBtnViewQuestionHidden(false);
        $pro_quiz->setShowReviewQuestion(true);
        $pro_quiz->setQuizSummaryHide(false);
        $pro_quiz->setHideResultCorrectQuestion(false);
        $pro_quiz->setHideResultQuizTime(false);
        $pro_quiz->setHideResultPoints(false);
        $pro_quiz->setForcingQuestionSolve(false);
        $pro_quiz->setHideQuestionPositionOverview(false);
        $pro_quiz->setHideQuestionNumbering(false);
        $pro_quiz->setTimeLimit(300);
        $pro_quiz->setTimeLimitEnabled(true);

        update_post_meta($quiz_post_id, '_sfwd-quiz_passingpercentage', 80);

        if ($quiz_type !== 'true_false') {
            if ($time_per_question_for_meta !== null && is_numeric($time_per_question_for_meta)) {
                $time_val = intval($time_per_question_for_meta);
                $time_val = max(5, min(300, $time_val));
                update_post_meta($quiz_post_id, 'time_per_question', $time_val);
            } else {
                $existing_time = get_post_meta($quiz_post_id, 'time_per_question', true);
                if (empty($existing_time)) {
                    update_post_meta($quiz_post_id, 'time_per_question', 15);
                }
            }
        }

        if ($import_type === 'exam') {
            update_post_meta($quiz_post_id, 'quiz_type', 'exam');
        } elseif ($quiz_type === 'true_false') {
            update_post_meta($quiz_post_id, 'quiz_type', 'true_false');
            update_post_meta($quiz_post_id, 'question_display', 'single');
        }

        try {
            $quiz_mapper->save($pro_quiz);
            $pro_quiz_id = $pro_quiz->getId();

            if ($pro_quiz_id <= 0) {
                wp_delete_post($quiz_post_id, true);
                return null;
            }

            update_post_meta($quiz_post_id, 'quiz_pro_id', $pro_quiz_id);

            if (function_exists('learndash_update_quiz_settings')) {
                learndash_update_quiz_settings($quiz_post_id, array(
                    'quiz_pro'          => $pro_quiz_id,
                    'passingpercentage' => 80
                ));
            }

            return array(
                'quiz_post_id' => (int) $quiz_post_id,
                'pro_quiz_id'  => (int) $pro_quiz_id
            );
        } catch (Exception $e) {
            wp_delete_post($quiz_post_id, true);
            return null;
        }
    }

    private function get_existing_quiz_by_name($quiz_name, $ld_course_id = 0, $time_per_question_for_meta = null, $quiz_type = null, $import_type = 'quiz', $uploaded_tag = '') {
        if (empty($quiz_name)) {
            return null;
        }

        $cache_key = strtolower(trim($quiz_name)) . '|' . intval($ld_course_id) . '|' . trim($uploaded_tag);
        
        if (isset($this->import_session_quiz_cache[$cache_key])) {
            return $this->import_session_quiz_cache[$cache_key];
        }

        $existing_quizzes = $this->find_existing_quizzes($quiz_name, $ld_course_id, $import_type);
        $uploaded_tag = trim($uploaded_tag);

        if (!empty($existing_quizzes)) {
            foreach ($existing_quizzes as $existing_quiz) {
                $existing_tags = isset($existing_quiz['tags']) ? $existing_quiz['tags'] : array();
                $quiz_title = get_the_title($existing_quiz['quiz_post_id']);
                
                $can_delete = false;
                
                if (empty($uploaded_tag)) {
                    $can_delete = true;
                } else {
                    if (empty($existing_tags) || in_array($uploaded_tag, $existing_tags)) {
                        $can_delete = true;
                    } else {
                        $this->log[] = sprintf(
                            __('Quiz "%s" (ID: %d) has tag(s) [%s] which do not match uploaded tag "%s". Skipping deletion.', 'learndash-interactive-training'),
                            $quiz_title,
                            $existing_quiz['quiz_post_id'],
                            implode(', ', $existing_tags),
                            $uploaded_tag
                        );
                        $can_delete = false;
                    }
                }
                
                if ($can_delete) {
                    $this->log[] = sprintf(
                        __('Deleting quiz "%s" (ID: %d) with tag "%s" from course ID %d', 'learndash-interactive-training'),
                        $quiz_title,
                        $existing_quiz['quiz_post_id'],
                        $uploaded_tag,
                        $ld_course_id
                    );
                    
                    $this->delete_quiz_completely($existing_quiz['quiz_post_id'], $existing_quiz['pro_quiz_id']);
                }
            }
        }

        $new_quiz = $this->create_new_quiz($quiz_name, $ld_course_id, $time_per_question_for_meta, $quiz_type, $import_type);

        if (!$new_quiz) {
            return null;
        }

        $this->import_session_quiz_cache[$cache_key] = $new_quiz;
        return $new_quiz;
    }

    public function process_csv_import() {
        ini_set('memory_limit', '256M');
        check_ajax_referer('ld-interactive-admin-nonce', 'nonce');
        
        $this->log = array(); 
        $this->processed_quizzes_data = array(); 
        $this->import_session_quiz_cache = array();

        if (!current_user_can('manage_options')) {
            wp_send_json_error(array(
                'message' => __('Permission denied', 'learndash-interactive-training'),
                'log' => $this->log
            ));
            exit;
        }

        $selected_quiz_post_id_from_ui = isset($_POST['quiz_id']) ? intval($_POST['quiz_id']) : 0;
        $import_mode = isset($_POST['import_mode']) ? sanitize_text_field($_POST['import_mode']) : 'append';
        $import_type = isset($_POST['import_type']) ? sanitize_text_field($_POST['import_type']) : 'quiz';

        if (!isset($_FILES['csv_file']) || $_FILES['csv_file']['error'] !== UPLOAD_ERR_OK) {
            wp_send_json_error(array(
                'message' => __('No file uploaded or upload error.', 'learndash-interactive-training'),
                'log' => $this->log
            ));
            exit;
        }

        $file_tmp_name = $_FILES['csv_file']['tmp_name'];
        $file_name = basename($_FILES['csv_file']['name']);
        
        $allowed_file_types = array(
            'csv' => 'text/csv',
            'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
        );
        
        $file_type_check_result = wp_check_filetype($file_name, $allowed_file_types);

        if (empty($file_type_check_result['ext']) || empty($file_type_check_result['type']) ||
            !in_array(strtolower($file_type_check_result['ext']), array_keys($allowed_file_types)) ||
            !in_array(strtolower($file_type_check_result['type']), array_values($allowed_file_types))) {
            wp_send_json_error(array(
                'message' => __('Invalid file type. Please upload a CSV or XLSX file.', 'learndash-interactive-training'),
                'log' => $this->log
            ));
            exit;
        }
        
        $file_extension = strtolower($file_type_check_result['ext']);
        
        try {
            $result = null;
            
            if ($file_extension === 'csv') {
                $result = $this->import_questions_from_csv($file_tmp_name, $selected_quiz_post_id_from_ui, $import_mode, $import_type);
            } elseif ($file_extension === 'xlsx') {
                $result = $this->import_questions_from_xlsx($file_tmp_name, $selected_quiz_post_id_from_ui, $import_mode, $import_type);
            } else {
                wp_send_json_error(array(
                    'message' => __('Unsupported file type processed.', 'learndash-interactive-training'),
                    'log' => $this->log
                ));
                exit;
            }

            if (is_wp_error($result)) {
                wp_send_json_error(array(
                    'message' => $result->get_error_message(),
                    'log' => $this->log
                ));
                exit;
            }
            
            $total_imported_all_quizzes = 0;
            $total_skipped_all_quizzes = 0;
            $total_replaced_all_quizzes = 0;
            $course_ids_processed = array();

            foreach ($this->processed_quizzes_data as $data) {
                if (isset($data['imported_count'])) {
                    $total_imported_all_quizzes += $data['imported_count'];
                }
                if (isset($data['skipped_count'])) {
                    $total_skipped_all_quizzes += $data['skipped_count'];
                }
                if (isset($data['replaced_count'])) {
                    $total_replaced_all_quizzes += $data['replaced_count'];
                }

                if (isset($data['ld_course_id']) && $data['ld_course_id'] > 0) {
                    $course_ids_processed[] = $data['ld_course_id'];
                }
            }

            if ($import_type === 'exam' && !empty($course_ids_processed) && isset($_POST['legislation_file_id'])) {
                $legislation_file_id = intval($_POST['legislation_file_id']);
                if ($legislation_file_id > 0) {
                    $course_ids_processed = array_unique($course_ids_processed);
                    foreach ($course_ids_processed as $course_id) {
                        $this->save_legislation_file_to_course($course_id, $legislation_file_id);
                    }
                }
            }

            $final_message = sprintf(
                __('Import completed. Total Questions Imported: %d, Total Skipped: %d.', 'learndash-interactive-training'),
                $total_imported_all_quizzes,
                $total_skipped_all_quizzes
            );
            
            if ($import_mode === 'replace' && $total_replaced_all_quizzes > 0) {
                $final_message .= sprintf(
                    __(' Total questions replaced: %d.', 'learndash-interactive-training'),
                    $total_replaced_all_quizzes
                );
            }

            wp_send_json_success(array(
                'message' => $final_message,
                'imported' => $total_imported_all_quizzes,
                'skipped' => $total_skipped_all_quizzes,
                'replaced_count' => $total_replaced_all_quizzes,
                'log' => $this->log
            ));

        } catch (Exception $e) {
            $error_message = $e->getMessage();
            $error_file = $e->getFile();
            $error_line = $e->getLine();
            $error_trace = $e->getTraceAsString();
            
            $this->log[] = sprintf(
                __('Exception: %s in %s on line %d', 'learndash-interactive-training'),
                $error_message,
                $error_file,
                $error_line
            );
            
            error_log('LD CSV Importer Error: ' . $error_message);
            error_log('LD CSV Importer Error File: ' . $error_file . ':' . $error_line);
            error_log('LD CSV Importer Error Trace: ' . $error_trace);
            
            wp_send_json_error(array(
                'message' => __('Error during import: ', 'learndash-interactive-training') . $error_message,
                'error_details' => array(
                    'message' => $error_message,
                    'file' => $error_file,
                    'line' => $error_line,
                    'trace' => $error_trace
                ),
                'log' => $this->log
            ));
            exit;
        } catch (Throwable $t) {
            $error_message = $t->getMessage();
            $error_file = $t->getFile();
            $error_line = $t->getLine();
            $error_trace = $t->getTraceAsString();
            
            $this->log[] = sprintf(
                __('Fatal Error: %s in %s on line %d', 'learndash-interactive-training'),
                $error_message,
                $error_file,
                $error_line
            );
            
            error_log('LD CSV Importer Fatal Error: ' . $error_message);
            error_log('LD CSV Importer Fatal Error File: ' . $error_file . ':' . $error_line);
            error_log('LD CSV Importer Fatal Error Trace: ' . $error_trace);
            
            wp_send_json_error(array(
                'message' => __('Fatal error during import: ', 'learndash-interactive-training') . $error_message,
                'error_details' => array(
                    'message' => $error_message,
                    'file' => $error_file,
                    'line' => $error_line,
                    'trace' => $error_trace
                ),
                'log' => $this->log
            ));
            exit;
        }
    }

    private function import_questions_from_xlsx($file_path, $fallback_quiz_post_id_from_ui, $import_mode = 'append', $import_type = 'quiz') {
        if (!class_exists('WpProQuiz_Model_QuestionMapper') || !class_exists('WpProQuiz_Model_Question') || !class_exists('WpProQuiz_Model_AnswerTypes')) {
            return new WP_Error('wp_pro_quiz_missing', __('WpProQuiz core classes are missing. Is LearnDash active and updated?', 'learndash-interactive-training'));
        }

        if (!class_exists('PhpOffice\PhpSpreadsheet\IOFactory')) {
            return new WP_Error('phpspreadsheet_missing', __('The PhpSpreadsheet library is required to import XLSX files but it seems to be missing. Please contact the site administrator.', 'learndash-interactive-training'));
        }

        try {
            $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($file_path);
            $worksheet = $spreadsheet->getActiveSheet();
            $all_rows_raw = $worksheet->toArray(null, true, true, false);

            $file_data_rows = array_filter($all_rows_raw, function ($row) {
                foreach ($row as $cell) {
                    if ($cell !== null && $cell !== '') {
                        return true;
                    }
                }
                return false;
            });

            if (empty($file_data_rows)) {
                return new WP_Error('file_error', __('XLSX file is empty or unreadable after filtering.', 'learndash-interactive-training'));
            }
            
            $raw_headers = array_shift($file_data_rows);
            
            if (empty($raw_headers) || !is_array($raw_headers) || !array_filter($raw_headers)) {
                return new WP_Error('xlsx_error', __('Could not read XLSX headers from the first valid line.', 'learndash-interactive-training'));
            }
        
            $normalized_headers = array();
            foreach ($raw_headers as $h) {
                $normalized_headers[] = $this->normalize_csv_header(is_scalar($h) ? (string)$h : '');
            }

            $required_columns = array('question');
            $type_columns = array('type', 'single', 'multiple', 'true_false');
            
            $has_type_column = count(array_intersect($type_columns, $normalized_headers)) > 0;
            
            $missing_columns = array_diff($required_columns, $normalized_headers);
            
            if (!$has_type_column) {
                $missing_columns[] = 'type/single/multiple/true_false';
            }
            
            if (!empty($missing_columns)) {
                $missing_cols_str = implode(', ', $missing_columns);
                return new WP_Error('missing_columns', sprintf(
                    __('Missing essential columns in XLSX header: %s.', 'learndash-interactive-training'),
                    esc_html($missing_cols_str)
                ));
            }

            $question_mapper = new WpProQuiz_Model_QuestionMapper();
            $quiz_master_mapper = class_exists('WpProQuiz_Model_QuizMapper') ? new WpProQuiz_Model_QuizMapper() : null;
    
            $row_number = 0;
    
            foreach ($file_data_rows as $row_data_raw) {
                $row_number++;
                
                $current_row_data_count = count($row_data_raw);
                $header_count = count($normalized_headers);

                if ($current_row_data_count < $header_count) {
                    $row_data = array_pad($row_data_raw, $header_count, '');
                } elseif ($current_row_data_count > $header_count) {
                    $row_data = array_slice($row_data_raw, 0, $header_count);
                } else {
                    $row_data = $row_data_raw;
                }
                
                $row = array_combine($normalized_headers, $row_data);

                $question_text = isset($row['question']) ? trim((string)$row['question']) : '';
            
                $csv_question_type = isset($row['type']) ? strtolower(trim((string)$row['type'])) : '';
            
                if (empty($csv_question_type) && isset($row['single'])) {
                    $single_value = strtolower(trim((string)$row['single']));
                    if (in_array($single_value, array('true', '1', 'yes', 'y', 'on')) || !empty($single_value)) {
                        $csv_question_type = 'single';
                    }
                }
            
                if (empty($csv_question_type) && isset($row['multiple'])) {
                    $multiple_value = strtolower(trim((string)$row['multiple']));
                    if (in_array($multiple_value, array('true', '1', 'yes', 'y', 'on')) || !empty($multiple_value)) {
                        $csv_question_type = 'multiple';
                    }
                }
            
                if (empty($csv_question_type) && isset($row['true_false'])) {
                    $csv_question_type = 'true_false';
                } elseif (empty($csv_question_type) && 
                    (isset($row['answer1']) || isset($row['answer2']) || isset($row['answer3']) || isset($row['answer4']))) {
                    $csv_question_type = 'single';
                }
    
                if (empty($question_text) || empty($csv_question_type)) {
                    $this->increment_quiz_stat(null, null, 'skipped_count');
                    continue;
                }
    
                $csv_quiz_name = isset($row['quiz_name']) ? trim((string)$row['quiz_name']) : '';
                $csv_course_identifier = isset($row['csv_course_identifier']) ? trim((string)$row['csv_course_identifier']) : '';
                $timer_per_question = isset($row['time_per_question_seconds']) ? trim((string)$row['time_per_question_seconds']) : '';
                $subject_type = isset($row['subject_type']) ? trim((string)$row['subject_type']) : '';
                $current_ld_course_id = 0;
                $current_quiz_details = null;

                if (!empty($csv_course_identifier)) {
                    if (is_numeric($csv_course_identifier)) {
                        $course_post = get_post(intval($csv_course_identifier));
                        if ($course_post && $course_post->post_type === 'sfwd-courses') {
                            $current_ld_course_id = intval($csv_course_identifier);
                        } else {
                            $current_ld_course_id = $this->get_existing_course_by_title($csv_course_identifier);
                        }
                    } else {
                        $current_ld_course_id = $this->get_existing_course_by_title($csv_course_identifier);
                    }
                }
                
                if (!empty($csv_quiz_name)) {
                    $current_quiz_details = $this->get_existing_quiz_by_name(
                        $csv_quiz_name,
                        $current_ld_course_id,
                        $timer_per_question,
                        $csv_question_type,
                        $import_type,
                        $subject_type
                    );
                    
                    if (!$current_quiz_details) {
                        $this->increment_quiz_stat(null, null, 'skipped_count');
                        continue;
                    }
                } elseif ($fallback_quiz_post_id_from_ui > 0) {
                    $fallback_pro_quiz_id = get_post_meta($fallback_quiz_post_id_from_ui, 'quiz_pro_id', true);
                    if ($fallback_pro_quiz_id && is_numeric($fallback_pro_quiz_id) && $fallback_pro_quiz_id > 0) {
                        $current_quiz_details = array(
                            'quiz_post_id' => $fallback_quiz_post_id_from_ui,
                            'pro_quiz_id' => (int)$fallback_pro_quiz_id
                        );
                    } else {
                        $this->increment_quiz_stat(null, null, 'skipped_count');
                        continue;
                    }
                }
    
                if (!$current_quiz_details || empty($current_quiz_details['pro_quiz_id'])) {
                    $this->increment_quiz_stat(null, null, 'skipped_count');
                    continue;
                }
                
                $current_quiz_post_id = $current_quiz_details['quiz_post_id'];
                $current_pro_quiz_id = $current_quiz_details['pro_quiz_id'];
                $quiz_key_for_stats = 'quiz_' . $current_quiz_post_id;

                if (!empty($current_pro_quiz_id) && !empty($current_quiz_post_id)) {
                    learndash_update_setting($current_quiz_post_id, 'quiz_pro', $current_pro_quiz_id);
                }
    
                if (!isset($this->processed_quizzes_data[$quiz_key_for_stats])) {
                    $this->processed_quizzes_data[$quiz_key_for_stats] = array(
                        'quiz_post_id' => $current_quiz_post_id,
                        'pro_quiz_id' => $current_pro_quiz_id,
                        'ld_course_id' => $current_ld_course_id,
                        'imported_count' => 0,
                        'skipped_count' => 0,
                        'replaced_count' => 0,
                        'total_time_seconds' => 0,
                        'replace_action_done' => false,
                    );
                    
                    if (!empty($subject_type)) {
                        $this->assign_quiz_tag($current_quiz_post_id, $subject_type);
                    }
                }
                
                if ($import_mode === 'replace' && !$this->processed_quizzes_data[$quiz_key_for_stats]['replace_action_done']) {
                    $existing_pro_question_ids = $this->get_question_ids_for_quiz($question_mapper, $current_pro_quiz_id);
                    $deleted_for_this_quiz = 0;
                    
                    if (!empty($existing_pro_question_ids)) {
                        foreach ($existing_pro_question_ids as $existing_pro_question_id_to_delete) {
                            $question_mapper->delete($existing_pro_question_id_to_delete);
                            
                            if (function_exists('learndash_get_question_post_by_pro_id')) {
                                $sfwd_question_post_id_to_delete = learndash_get_question_post_by_pro_id($existing_pro_question_id_to_delete);
                                if ($sfwd_question_post_id_to_delete) {
                                    wp_delete_post($sfwd_question_post_id_to_delete, true);
                                }
                            }
                            $deleted_for_this_quiz++;
                        }
                    }
                    
                    $this->processed_quizzes_data[$quiz_key_for_stats]['replaced_count'] = $deleted_for_this_quiz;
                    $this->processed_quizzes_data[$quiz_key_for_stats]['replace_action_done'] = true;
                    
                    if ($deleted_for_this_quiz > 0) {
                        $this->log[] = sprintf(
                            __('Replaced %d existing questions in quiz "%s".', 'learndash-interactive-training'),
                            $deleted_for_this_quiz,
                            get_the_title($current_quiz_post_id)
                        );
                    }
                }
    
                $proquiz_question_type = $this->map_csv_type_to_proquiz_type($csv_question_type);
                if (!$proquiz_question_type) {
                    $this->increment_quiz_stat($current_quiz_post_id, $current_pro_quiz_id, 'skipped_count');
                    continue;
                }
    
                $csv_id = isset($row['csv_id']) ? trim((string)$row['csv_id']) : '';
                $difficulty = isset($row['difficulty']) ? trim((string)$row['difficulty']) : '';
                $difficulty_level = isset($row['difficulty_level']) ? trim((string)$row['difficulty_level']) : '';
                $time_per_question_csv = isset($row['time_per_question_seconds']) ? trim((string)$row['time_per_question_seconds']) : '';
                $hebrew_correct_alt = isset($row['hebrew_correct_alternative']) ? trim((string)$row['hebrew_correct_alternative']) : '';
                $explanation_csv = isset($row['explanation']) ? trim((string)$row['explanation']) : '';
                $the_issue_csv = isset($row['the_issue']) ? trim((string)$row['the_issue']) : '';
    
                $correct_answer_csv = isset($row['correct_answer']) ? trim((string)$row['correct_answer']) : '';
                $points = isset($row['points']) && is_numeric(trim((string)$row['points'])) ? intval(trim((string)$row['points'])) : (defined('LEARNDASH_LMS_DEFAULT_QUESTION_POINTS') ? LEARNDASH_LMS_DEFAULT_QUESTION_POINTS : 1);
                
                if ($points <= 0 && !in_array($proquiz_question_type, array('survey', 'assessment_answer'))) {
                    $points = 1;
                }
                
                $hint_csv = isset($row['hint']) ? trim((string)$row['hint']) : '';
                $correct_msg_csv = isset($row['correct_message']) ? trim((string)$row['correct_message']) : '';
                $incorrect_msg_csv = isset($row['incorrect_message']) ? trim((string)$row['incorrect_message']) : '';
    
                $answer_options_csv = array();
                foreach ($row as $header_key => $value_raw) {
                    $value = trim((string)$value_raw);
                    
                    if (preg_match('/^answer(\d+)$/', $header_key, $matches)) {
                        if ($value !== '') {
                            $answer_options_csv[intval($matches[1])] = $value;
                        }
                    } elseif (in_array($header_key, array('answer1', 'answer2', 'answer3', 'answer4'))) {
                        if ($value !== '') {
                            $index = (int)substr($header_key, 6);
                            $answer_options_csv[$index] = $value;
                        }
                    }
                }
                
                ksort($answer_options_csv);
                $answer_options_csv = array_values($answer_options_csv);
    
                $sfwd_question_post_id = wp_insert_post(array(
                    'post_title'   => wp_strip_all_tags(mb_substr($question_text, 0, 200)),
                    'post_content' => $question_text,
                    'post_status'  => 'publish',
                    'post_type'    => 'sfwd-question',
                    'post_author'  => get_current_user_id(),
                ));
    
                if (is_wp_error($sfwd_question_post_id)) {
                    $this->increment_quiz_stat($current_quiz_post_id, $current_pro_quiz_id, 'skipped_count');
                    continue;
                }
                
                if (!empty($csv_id)) {
                    update_post_meta($sfwd_question_post_id, '_csv_question_id', $csv_id);
                }
                if (!empty($difficulty)) {
                    update_post_meta($sfwd_question_post_id, '_question_difficulty', $difficulty);
                }
                if (!empty($difficulty_level)) {
                    update_post_meta($sfwd_question_post_id, '_question_difficulty_level', $difficulty_level);
                }
                
                $question_time_seconds = is_numeric($time_per_question_csv) ? intval($time_per_question_csv) : 0;
                if ($question_time_seconds > 0) {
                    update_post_meta($sfwd_question_post_id, '_time_per_question_seconds', $question_time_seconds);
                }
                
                if (!empty($hebrew_correct_alt)) {
                    update_post_meta($sfwd_question_post_id, '_hebrew_correct_alternative', $hebrew_correct_alt);
                }
    
                update_post_meta($sfwd_question_post_id, 'question_pro_id', 0);
                update_post_meta($sfwd_question_post_id, 'quiz_id', $current_quiz_post_id);
                update_post_meta($sfwd_question_post_id, 'question_type', $proquiz_question_type);
                update_post_meta($sfwd_question_post_id, '_question_points', $points);
                
                if (!empty($explanation_csv)) {
                    update_post_meta($sfwd_question_post_id, '_explanation', $explanation_csv);
                }

                if (!empty($the_issue_csv)) {
                    update_post_meta($sfwd_question_post_id, '_the_issue', $the_issue_csv);
                }
    
                $question_model = new WpProQuiz_Model_Question();
                $question_model->setQuizId($current_pro_quiz_id);
                $question_model->setTitle(wp_strip_all_tags(mb_substr($question_text, 0, 200)));
                $question_model->setQuestion($question_text);
                $question_model->setPoints($points);
                
                if ($proquiz_question_type === 'true_false') {
                    $question_model->setAnswerType('single');
                } else {
                    $question_model->setAnswerType($proquiz_question_type);
                }
                
                if (method_exists($question_model, 'setQuestionPostId')) {
                    $question_model->setQuestionPostId($sfwd_question_post_id);
                }
    
                if (!empty($hint_csv)) {
                    $question_model->setTipEnabled(true);
                    $question_model->setTipMsg($hint_csv);
                }
                
                if (!empty($correct_msg_csv)) {
                    $question_model->setCorrectMsg($correct_msg_csv);
                }
                
                if (!empty($incorrect_msg_csv)) {
                    $question_model->setIncorrectMsg($incorrect_msg_csv);
                }
                
                if (!empty($explanation_csv) && empty($question_model->getCorrectMsg())) {
                    $question_model->setCorrectMsg($explanation_csv);
                }
    
                $answer_data_for_model = $this->prepare_answer_data_for_proquiz_model(
                    $proquiz_question_type,
                    $answer_options_csv,
                    $correct_answer_csv,
                    $points,
                    $question_text,
                    $row
                );
    
                if (is_wp_error($answer_data_for_model)) {
                    wp_delete_post($sfwd_question_post_id, true);
                    $this->increment_quiz_stat($current_quiz_post_id, $current_pro_quiz_id, 'skipped_count');
                    continue;
                }
                
                $question_model->setAnswerData($answer_data_for_model);
                
                $extended_solution = isset($row['פתרון מורחב']) ? trim((string)$row['פתרון מורחב']) : '';
                if (!empty($extended_solution)) {
                    update_post_meta($sfwd_question_post_id, 'extended_solution', $extended_solution);
                }
                
                if ($proquiz_question_type === 'essay') {
                    update_post_meta($sfwd_question_post_id, '_essay_set_graded', 'on');
                    update_post_meta($sfwd_question_post_id, '_essay_grading_type', 'full');
                    update_post_meta($sfwd_question_post_id, '_essay_grading_progression', $points);
                    update_post_meta($sfwd_question_post_id, '_essay_upload', '0');
                }
                
                if ($proquiz_question_type === 'assessment_answer' && method_exists($question_model, 'setAnswerPointsActivated')) {
                    $question_model->setAnswerPointsActivated(true);
                }
    
                try {
                    $saved_question_model = $question_mapper->save($question_model);
                    
                    if ($saved_question_model && $saved_question_model->getId() > 0) {
                        $newly_created_pro_question_id = $saved_question_model->getId();
                        update_post_meta($sfwd_question_post_id, 'question_pro_id', $newly_created_pro_question_id);
                        
                        $current_quiz_questions_map = get_post_meta($current_quiz_post_id, 'ld_quiz_questions', true);
                        if (!is_array($current_quiz_questions_map)) {
                            $current_quiz_questions_map = array();
                        }
                        
                        $current_quiz_questions_map[$sfwd_question_post_id] = $newly_created_pro_question_id;
                        update_post_meta($current_quiz_post_id, 'ld_quiz_questions', $current_quiz_questions_map);
                        
                        $this->increment_quiz_stat($current_quiz_post_id, $current_pro_quiz_id, 'imported_count');
                        
                        if ($question_time_seconds > 0) {
                            $this->increment_quiz_stat($current_quiz_post_id, $current_pro_quiz_id, 'total_time_seconds', $question_time_seconds);
                        }
    
                        $quiz_stat_key = 'quiz_' . $current_quiz_post_id;
                        if (isset($this->processed_quizzes_data[$quiz_stat_key]) && 
                            $this->processed_quizzes_data[$quiz_stat_key]['imported_count'] === 1 && 
                            $question_time_seconds > 0) {
                            $existing_time_per_q = get_post_meta($current_quiz_post_id, 'time_per_question', true);
                            if (empty($existing_time_per_q)) {
                                update_post_meta($current_quiz_post_id, 'time_per_question', $question_time_seconds);
                            }
                        }
                    } else {
                        throw new Exception("Save method returned invalid model or ID.");
                    }
                } catch (Exception $e) {
                    wp_delete_post($sfwd_question_post_id, true);
                    $this->increment_quiz_stat($current_quiz_post_id, $current_pro_quiz_id, 'skipped_count');
                }
            }
    
            if ($quiz_master_mapper) {
                foreach ($this->processed_quizzes_data as $data) {
                    if (!isset($data['pro_quiz_id']) || !isset($data['quiz_post_id'])) {
                        continue;
                    }
    
                    if ($data['imported_count'] > 0 || ($import_mode === 'replace' && $data['replaced_count'] > 0)) {
                        $pro_quiz_to_update = $quiz_master_mapper->fetch($data['pro_quiz_id']);
                        
                        if ($pro_quiz_to_update && $pro_quiz_to_update->getId() > 0) {
                            if ($data['total_time_seconds'] > 0) {
                                $pro_quiz_to_update->setTimeLimit($data['total_time_seconds']);
                                $pro_quiz_to_update->setTimeLimitCookie(0);
                                
                                if (method_exists($pro_quiz_to_update, 'setTimeLimitEnabled')) {
                                    $pro_quiz_to_update->setTimeLimitEnabled(true);
                                } elseif (property_exists($pro_quiz_to_update, '_timeLimitEnabled')) {
                                    $pro_quiz_to_update->_timeLimitEnabled = true;
                                }
    
                                $quiz_master_mapper->save($pro_quiz_to_update);
                            } else {
                                if (method_exists($pro_quiz_to_update, 'setTimeLimitEnabled')) {
                                    $pro_quiz_to_update->setTimeLimitEnabled(true);
                                    $pro_quiz_to_update->setTimeLimit(0);
                                    $quiz_master_mapper->save($pro_quiz_to_update);
                                }
                            }
                        }
    
                        if (function_exists('learndash_update_quiz_questions_list')) {
                            learndash_update_quiz_questions_list($data['quiz_post_id']);
                        }
                    }
                }
            }
            
            $total_imported = 0;
            $total_skipped = 0;
            
            if (!empty($this->processed_quizzes_data)) {
                $total_imported = array_sum(array_column($this->processed_quizzes_data, 'imported_count'));
                $total_skipped = array_sum(array_column($this->processed_quizzes_data, 'skipped_count'));
            }
    
            return array(
                'imported' => $total_imported,
                'skipped' => $total_skipped,
                'log_details' => $this->log
            );
            
        } catch (\PhpOffice\PhpSpreadsheet\Reader\Exception $e) {
            return new WP_Error('phpspreadsheet_reader_error', __('Error reading XLSX file: ', 'learndash-interactive-training') . $e->getMessage());
        } catch (\Exception $e) {
            return new WP_Error('xlsx_processing_error', __('An unexpected error occurred while processing the XLSX file: ', 'learndash-interactive-training') . $e->getMessage());
        }
    }

    private function import_questions_from_csv($file_path, $fallback_quiz_post_id_from_ui, $import_mode = 'append', $import_type = 'quiz') {
        if (!class_exists('WpProQuiz_Model_QuestionMapper') || !class_exists('WpProQuiz_Model_Question') || !class_exists('WpProQuiz_Model_AnswerTypes')) {
            return new WP_Error('wp_pro_quiz_missing', __('WpProQuiz core classes are missing. Is LearnDash active and updated?', 'learndash-interactive-training'));
        }

        $file_lines = file($file_path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if (empty($file_lines)) {
            return new WP_Error('file_error', __('CSV file is empty or unreadable.', 'learndash-interactive-training'));
        }

        $header_line_str = array_shift($file_lines);
        if (empty($header_line_str)) {
            return new WP_Error('csv_error', __('Could not read CSV headers from the first line.', 'learndash-interactive-training'));
        }
        
        $raw_headers = str_getcsv($header_line_str);
        if (empty($raw_headers)) {
            return new WP_Error('csv_error', __('Parsed CSV headers are empty.', 'learndash-interactive-training'));
        }
        
        $normalized_headers = array();
        foreach ($raw_headers as $h) {
            $normalized_headers[] = $this->normalize_csv_header($h);
        }
        
        $required_columns = array('question');
        $type_columns = array('type', 'single', 'multiple', 'true_false');
        
        $has_type_column = count(array_intersect($type_columns, $normalized_headers)) > 0;
        
        $missing_columns = array_diff($required_columns, $normalized_headers);
        
        if (!$has_type_column) {
            $missing_columns[] = 'type/single/multiple/true_false';
        }
        
        if (!empty($missing_columns)) {
            $missing_cols_str = implode(', ', $missing_columns);
            return new WP_Error('missing_columns', sprintf(
                __('Missing essential columns in CSV header: %s.', 'learndash-interactive-training'),
                esc_html($missing_cols_str)
            ));
        }

        $question_mapper = new WpProQuiz_Model_QuestionMapper();
        $quiz_master_mapper = class_exists('WpProQuiz_Model_QuizMapper') ? new WpProQuiz_Model_QuizMapper() : null;

        $row_number = 0;

        foreach ($file_lines as $data_line_str) {
            $row_number++;
            
            if (empty(trim($data_line_str))) {
                continue;
            }

            $row_data = str_getcsv($data_line_str);

            if (count($row_data) < count($normalized_headers)) {
                $row_data = array_pad($row_data, count($normalized_headers), '');
            } elseif (count($row_data) > count($normalized_headers)) {
                $row_data = array_slice($row_data, 0, count($normalized_headers));
            }
            
            $row = array();
            if (count($normalized_headers) === count($row_data)) {
                $row = array_combine($normalized_headers, $row_data);
            } else {
                $this->increment_quiz_stat(null, null, 'skipped_count');
                continue;
            }

            $question_text = isset($row['question']) ? trim($row['question']) : '';
            
            $csv_question_type = isset($row['type']) ? strtolower(trim($row['type'])) : '';
            
            if (empty($csv_question_type) && isset($row['single'])) {
                $single_value = strtolower(trim($row['single']));
                if (in_array($single_value, array('true', '1', 'yes', 'y', 'on')) || !empty($single_value)) {
                    $csv_question_type = 'single';
                }
            }
            
            if (empty($csv_question_type) && isset($row['multiple'])) {
                $multiple_value = strtolower(trim($row['multiple']));
                if (in_array($multiple_value, array('true', '1', 'yes', 'y', 'on')) || !empty($multiple_value)) {
                    $csv_question_type = 'multiple';
                }
            }
            
            if (empty($csv_question_type) && isset($row['true_false'])) {
                $csv_question_type = 'true_false';
            } elseif (empty($csv_question_type) && 
                (isset($row['answer1']) || isset($row['answer2']) || isset($row['answer3']) || isset($row['answer4']))) {
                $csv_question_type = 'single';
            }

            if (empty($question_text) || empty($csv_question_type)) {
                $this->increment_quiz_stat(null, null, 'skipped_count');
                continue;
            }

            $csv_quiz_name = isset($row['quiz_name']) ? trim($row['quiz_name']) : '';
            $csv_course_identifier = isset($row['csv_course_identifier']) ? trim($row['csv_course_identifier']) : '';
            $timer_per_question = isset($row['time_per_question_seconds']) ? trim((string)$row['time_per_question_seconds']) : '';
            $subject_type = isset($row['subject_type']) ? trim($row['subject_type']) : '';
            $current_ld_course_id = 0;
            $current_quiz_details = null;

            if (!empty($csv_course_identifier)) {
                if (is_numeric($csv_course_identifier)) {
                    $course_post = get_post(intval($csv_course_identifier));
                    if ($course_post && $course_post->post_type === 'sfwd-courses') {
                        $current_ld_course_id = intval($csv_course_identifier);
                    } else {
                        $current_ld_course_id = $this->get_existing_course_by_title($csv_course_identifier);
                    }
                } else {
                    $current_ld_course_id = $this->get_existing_course_by_title($csv_course_identifier);
                }
            }
            
            if (!empty($csv_quiz_name)) {
                $current_quiz_details = $this->get_existing_quiz_by_name(
                    $csv_quiz_name,
                    $current_ld_course_id,
                    $timer_per_question,
                    $csv_question_type,
                    $import_type,
                    $subject_type
                );
                
                if (!$current_quiz_details) {
                    $this->increment_quiz_stat(null, null, 'skipped_count');
                    continue;
                }
            } elseif ($fallback_quiz_post_id_from_ui > 0) {
                $fallback_pro_quiz_id = get_post_meta($fallback_quiz_post_id_from_ui, 'quiz_pro_id', true);
                if ($fallback_pro_quiz_id && is_numeric($fallback_pro_quiz_id) && $fallback_pro_quiz_id > 0) {
                    $current_quiz_details = array(
                        'quiz_post_id' => $fallback_quiz_post_id_from_ui,
                        'pro_quiz_id' => (int)$fallback_pro_quiz_id
                    );
                } else {
                    $this->increment_quiz_stat(null, null, 'skipped_count');
                    continue;
                }
            }

            if (!$current_quiz_details || empty($current_quiz_details['pro_quiz_id'])) {
                $this->increment_quiz_stat(null, null, 'skipped_count');
                continue;
            }
            
            $current_quiz_post_id = $current_quiz_details['quiz_post_id'];
            $current_pro_quiz_id = $current_quiz_details['pro_quiz_id'];
            $quiz_key_for_stats = 'quiz_' . $current_quiz_post_id;

            if (!empty($current_pro_quiz_id) && !empty($current_quiz_post_id)) {
                learndash_update_setting($current_quiz_post_id, 'quiz_pro', $current_pro_quiz_id);
            }

            if (!isset($this->processed_quizzes_data[$quiz_key_for_stats])) {
                $this->processed_quizzes_data[$quiz_key_for_stats] = array(
                    'quiz_post_id' => $current_quiz_post_id,
                    'pro_quiz_id' => $current_pro_quiz_id,
                    'ld_course_id' => $current_ld_course_id,
                    'imported_count' => 0,
                    'skipped_count' => 0,
                    'replaced_count' => 0,
                    'total_time_seconds' => 0,
                    'replace_action_done' => false,
                );
                
                if (!empty($subject_type)) {
                    $this->assign_quiz_tag($current_quiz_post_id, $subject_type);
                }
            }
            
            if ($import_mode === 'replace' && !$this->processed_quizzes_data[$quiz_key_for_stats]['replace_action_done']) {
                $existing_pro_question_ids = $this->get_question_ids_for_quiz($question_mapper, $current_pro_quiz_id);
                $deleted_for_this_quiz = 0;
                
                if (!empty($existing_pro_question_ids)) {
                    foreach ($existing_pro_question_ids as $existing_pro_question_id_to_delete) {
                        $question_mapper->delete($existing_pro_question_id_to_delete);
                        
                        if (function_exists('learndash_get_question_post_by_pro_id')) {
                            $sfwd_question_post_id_to_delete = learndash_get_question_post_by_pro_id($existing_pro_question_id_to_delete);
                            if ($sfwd_question_post_id_to_delete) {
                                wp_delete_post($sfwd_question_post_id_to_delete, true);
                            }
                        }
                        $deleted_for_this_quiz++;
                    }
                }
                
                $this->processed_quizzes_data[$quiz_key_for_stats]['replaced_count'] = $deleted_for_this_quiz;
                $this->processed_quizzes_data[$quiz_key_for_stats]['replace_action_done'] = true;
                
                if ($deleted_for_this_quiz > 0) {
                    $this->log[] = sprintf(
                        __('Replaced %d existing questions in quiz "%s".', 'learndash-interactive-training'),
                        $deleted_for_this_quiz,
                        get_the_title($current_quiz_post_id)
                    );
                }
            }

            $proquiz_question_type = $this->map_csv_type_to_proquiz_type($csv_question_type);
            if (!$proquiz_question_type) {
                $this->increment_quiz_stat($current_quiz_post_id, $current_pro_quiz_id, 'skipped_count');
                continue;
            }

            $csv_id = isset($row['csv_id']) ? trim($row['csv_id']) : '';
            $difficulty = isset($row['difficulty']) ? trim($row['difficulty']) : '';
            $difficulty_level = isset($row['difficulty_level']) ? trim($row['difficulty_level']) : '';
            $time_per_question_csv = isset($row['time_per_question_seconds']) ? trim($row['time_per_question_seconds']) : '';
            $hebrew_correct_alt = isset($row['hebrew_correct_alternative']) ? trim($row['hebrew_correct_alternative']) : '';
            $explanation_csv = isset($row['explanation']) ? trim($row['explanation']) : '';
            $the_issue_csv = isset($row['the_issue']) ? trim($row['the_issue']) : '';

            $correct_answer_csv = isset($row['correct_answer']) ? trim($row['correct_answer']) : '';
            $points = isset($row['points']) && is_numeric(trim($row['points'])) ? intval(trim($row['points'])) : (defined('LEARNDASH_LMS_DEFAULT_QUESTION_POINTS') ? LEARNDASH_LMS_DEFAULT_QUESTION_POINTS : 1);
            
            if ($points <= 0 && !in_array($proquiz_question_type, array('survey', 'assessment_answer'))) {
                $points = 1;
            }
            
            $hint_csv = isset($row['hint']) ? trim($row['hint']) : '';
            $correct_msg_csv = isset($row['correct_message']) ? trim($row['correct_message']) : '';
            $incorrect_msg_csv = isset($row['incorrect_message']) ? trim($row['incorrect_message']) : '';

            $answer_options_csv = array();
            foreach ($row as $header_key => $value) {
                if (preg_match('/^answer(\d+)$/', $header_key, $matches)) {
                    if (trim($value) !== '') {
                        $answer_options_csv[intval($matches[1])] = trim($value);
                    }
                } elseif (in_array($header_key, array('answer1', 'answer2', 'answer3', 'answer4'))) {
                    if (trim($value) !== '') {
                        $index = (int)substr($header_key, 6);
                        $answer_options_csv[$index] = trim($value);
                    }
                }
            }
            
            ksort($answer_options_csv);
            $answer_options_csv = array_values($answer_options_csv);

            $sfwd_question_post_id = wp_insert_post(array(
                'post_title'   => wp_strip_all_tags(mb_substr($question_text, 0, 200)),
                'post_content' => $question_text,
                'post_status'  => 'publish',
                'post_type'    => 'sfwd-question',
                'post_author'  => get_current_user_id(),
            ));

            if (is_wp_error($sfwd_question_post_id)) {
                $this->increment_quiz_stat($current_quiz_post_id, $current_pro_quiz_id, 'skipped_count');
                continue;
            }
            
            if (!empty($csv_id)) {
                update_post_meta($sfwd_question_post_id, '_csv_question_id', $csv_id);
            }
            if (!empty($difficulty)) {
                update_post_meta($sfwd_question_post_id, '_question_difficulty', $difficulty);
            }
            if (!empty($difficulty_level)) {
                update_post_meta($sfwd_question_post_id, '_question_difficulty_level', $difficulty_level);
            }
            
            $question_time_seconds = is_numeric($time_per_question_csv) ? intval($time_per_question_csv) : 0;
            if ($question_time_seconds > 0) {
                update_post_meta($sfwd_question_post_id, '_time_per_question_seconds', $question_time_seconds);
            }
            
            if (!empty($hebrew_correct_alt)) {
                update_post_meta($sfwd_question_post_id, '_hebrew_correct_alternative', $hebrew_correct_alt);
            }

            update_post_meta($sfwd_question_post_id, 'question_pro_id', 0);
            update_post_meta($sfwd_question_post_id, 'quiz_id', $current_quiz_post_id);
            update_post_meta($sfwd_question_post_id, 'question_type', $proquiz_question_type);
            update_post_meta($sfwd_question_post_id, '_question_points', $points);
            
            if (!empty($explanation_csv)) {
                update_post_meta($sfwd_question_post_id, '_explanation', $explanation_csv);
            }

            if (!empty($the_issue_csv)) {
                update_post_meta($sfwd_question_post_id, '_the_issue', $the_issue_csv);
            }

            $question_model = new WpProQuiz_Model_Question();
            $question_model->setQuizId($current_pro_quiz_id);
            $question_model->setTitle(wp_strip_all_tags(mb_substr($question_text, 0, 200)));
            $question_model->setQuestion($question_text);
            $question_model->setPoints($points);
            
            if ($proquiz_question_type === 'true_false') {
                $question_model->setAnswerType('single');
            } else {
                $question_model->setAnswerType($proquiz_question_type);
            }
            
            if (method_exists($question_model, 'setQuestionPostId')) {
                $question_model->setQuestionPostId($sfwd_question_post_id);
            }

            if (!empty($hint_csv)) {
                $question_model->setTipEnabled(true);
                $question_model->setTipMsg($hint_csv);
            }
            
            if (!empty($correct_msg_csv)) {
                $question_model->setCorrectMsg($correct_msg_csv);
            }
            
            if (!empty($incorrect_msg_csv)) {
                $question_model->setIncorrectMsg($incorrect_msg_csv);
            }
            
            if (!empty($explanation_csv) && empty($question_model->getCorrectMsg())) {
                $question_model->setCorrectMsg($explanation_csv);
            }

            $answer_data_for_model = $this->prepare_answer_data_for_proquiz_model(
                $proquiz_question_type,
                $answer_options_csv,
                $correct_answer_csv,
                $points,
                $question_text,
                $row
            );

            if (is_wp_error($answer_data_for_model)) {
                wp_delete_post($sfwd_question_post_id, true);
                $this->increment_quiz_stat($current_quiz_post_id, $current_pro_quiz_id, 'skipped_count');
                continue;
            }
            
            $question_model->setAnswerData($answer_data_for_model);
            
            $extended_solution = isset($row['פתרון מורחב']) ? trim($row['פתרון מורחב']) : '';
            if (!empty($extended_solution)) {
                update_post_meta($sfwd_question_post_id, 'extended_solution', $extended_solution);
            }
            
            if ($proquiz_question_type === 'essay') {
                update_post_meta($sfwd_question_post_id, '_essay_set_graded', 'on');
                update_post_meta($sfwd_question_post_id, '_essay_grading_type', 'full');
                update_post_meta($sfwd_question_post_id, '_essay_grading_progression', $points);
                update_post_meta($sfwd_question_post_id, '_essay_upload', '0');
            }
            
            if ($proquiz_question_type === 'assessment_answer' && method_exists($question_model, 'setAnswerPointsActivated')) {
                $question_model->setAnswerPointsActivated(true);
            }
            
            try {
                $saved_question_model = $question_mapper->save($question_model);
                
                if ($saved_question_model && $saved_question_model->getId() > 0) {
                    $newly_created_pro_question_id = $saved_question_model->getId();
                    update_post_meta($sfwd_question_post_id, 'question_pro_id', $newly_created_pro_question_id);
                    
                    $current_quiz_questions_map = get_post_meta($current_quiz_post_id, 'ld_quiz_questions', true);
                    if (!is_array($current_quiz_questions_map)) {
                        $current_quiz_questions_map = array();
                    }
                    
                    $current_quiz_questions_map[$sfwd_question_post_id] = $newly_created_pro_question_id;
                    update_post_meta($current_quiz_post_id, 'ld_quiz_questions', $current_quiz_questions_map);
                    
                    $this->increment_quiz_stat($current_quiz_post_id, $current_pro_quiz_id, 'imported_count');
                    
                    if ($question_time_seconds > 0) {
                        $this->increment_quiz_stat($current_quiz_post_id, $current_pro_quiz_id, 'total_time_seconds', $question_time_seconds);
                    }

                    $quiz_stat_key = 'quiz_' . $current_quiz_post_id;
                    if (isset($this->processed_quizzes_data[$quiz_stat_key]) && 
                        $this->processed_quizzes_data[$quiz_stat_key]['imported_count'] === 1 && 
                        $question_time_seconds > 0) {
                        $existing_time_per_q = get_post_meta($current_quiz_post_id, 'time_per_question', true);
                        if (empty($existing_time_per_q)) {
                            update_post_meta($current_quiz_post_id, 'time_per_question', $question_time_seconds);
                        }
                    }
                } else {
                    throw new Exception("Save method returned invalid model or ID.");
                }
            } catch (Exception $e) {
                wp_delete_post($sfwd_question_post_id, true);
                $this->increment_quiz_stat($current_quiz_post_id, $current_pro_quiz_id, 'skipped_count');
            }
        }

        if ($quiz_master_mapper) {
            foreach ($this->processed_quizzes_data as $data) {
                if (!isset($data['pro_quiz_id']) || !isset($data['quiz_post_id'])) {
                    continue;
                }

                if ($data['imported_count'] > 0 || ($import_mode === 'replace' && $data['replaced_count'] > 0)) {
                    $pro_quiz_to_update = $quiz_master_mapper->fetch($data['pro_quiz_id']);
                    
                    if ($pro_quiz_to_update && $pro_quiz_to_update->getId() > 0) {
                        if ($data['total_time_seconds'] > 0) {
                            $pro_quiz_to_update->setTimeLimit($data['total_time_seconds']);
                            $pro_quiz_to_update->setTimeLimitCookie(0);
                            
                            if (method_exists($pro_quiz_to_update, 'setTimeLimitEnabled')) {
                                $pro_quiz_to_update->setTimeLimitEnabled(true);
                            } elseif (property_exists($pro_quiz_to_update, '_timeLimitEnabled')) {
                                $pro_quiz_to_update->_timeLimitEnabled = true;
                            }

                            $quiz_master_mapper->save($pro_quiz_to_update);
                        } else {
                            if (method_exists($pro_quiz_to_update, 'setTimeLimitEnabled')) {
                                $pro_quiz_to_update->setTimeLimitEnabled(true);
                                $pro_quiz_to_update->setTimeLimit(0);
                                $quiz_master_mapper->save($pro_quiz_to_update);
                            }
                        }
                    }

                    if (function_exists('learndash_update_quiz_questions_list')) {
                        learndash_update_quiz_questions_list($data['quiz_post_id']);
                    }
                }
            }
        }
        
        $total_imported = 0;
        $total_skipped = 0;
        
        if (!empty($this->processed_quizzes_data)) {
            $total_imported = array_sum(array_column($this->processed_quizzes_data, 'imported_count'));
            $total_skipped = array_sum(array_column($this->processed_quizzes_data, 'skipped_count'));
        }

        return array(
            'imported' => $total_imported,
            'skipped' => $total_skipped,
            'log_details' => $this->log
        );
    }
    
    private function increment_quiz_stat($quiz_post_id, $pro_quiz_id, $stat_key, $value = 1) {
        $key_for_stats = 'quiz_' . ($quiz_post_id ? $quiz_post_id : 'unknown');

        if (!isset($this->processed_quizzes_data[$key_for_stats])) {
            $this->processed_quizzes_data[$key_for_stats] = array(
                'quiz_post_id' => $quiz_post_id,
                'pro_quiz_id' => $pro_quiz_id,
                'ld_course_id' => 0,
                'imported_count' => 0,
                'skipped_count' => 0,
                'replaced_count' => 0,
                'total_time_seconds' => 0,
                'replace_action_done' => false,
            );
        }
        
        if (!isset($this->processed_quizzes_data[$key_for_stats][$stat_key])) {
            $this->processed_quizzes_data[$key_for_stats][$stat_key] = 0;
        }
        
        $this->processed_quizzes_data[$key_for_stats][$stat_key] += $value;
    }

    private function map_csv_type_to_proquiz_type($csv_type) {
        $csv_type = strtolower(trim($csv_type));
        
        if (in_array($csv_type, array('true', '1', 'yes', 'y', 'on', 'single'))) {
            return 'single';
        }
        
        if ($csv_type === 'multiple') {
            return 'multiple';
        }
        
        $type_map = array(
            'single'              => 'single',
            'multiple'            => 'multiple',
            'free_answer'         => 'free_answer',
            'sort_answer'         => 'sort_answer',
            'matrix_sort_answer'  => 'matrix_sort_answer',
            'cloze_answer'        => 'cloze_answer',
            'assessment_answer'   => 'assessment_answer',
            'essay'               => 'essay',
            'true_false'          => 'true_false',
            'fill_in_the_blank'   => 'cloze_answer',
            'matrix'              => 'matrix_sort_answer',
            'sort'                => 'sort_answer',
            'free'                => 'free_answer',
            'open_content'        => 'essay',
            'choice'              => 'single',
            'multichoice'         => 'multiple',
            'multi'               => 'multiple',
            'multi-choice'        => 'multiple',
            'multi_choice'        => 'multiple',
        );
        
        return isset($type_map[$csv_type]) ? $type_map[$csv_type] : false;
    }

    private function prepare_answer_data_for_proquiz_model($proquiz_type, $csv_options, $csv_correct_answer_str, $question_points, $question_text_for_cloze, $csv_row_data) {
        $answer_data_objects = array();
        
        switch ($proquiz_type) {
            case 'single':
            case 'multiple':
                if (empty($csv_options)) {
                    return new WP_Error('answer_error', __('No answer options provided for single/multiple choice.', 'learndash-interactive-training'));
                }

                $hebrew_correct_alt = isset($csv_row_data['hebrew_correct_alternative']) ? trim($csv_row_data['hebrew_correct_alternative']) : '';
                $correct_answer_indices = array();
                $correct_answer_texts_lower = array();

                if (!empty($hebrew_correct_alt)) {
                    $hebrew_to_index = array(
                        'א' => 1, 'ב' => 2, 'ג' => 3, 'ד' => 4,
                        'ה' => 5, 'ו' => 6, 'ז' => 7, 'ח' => 8, 'ט' => 9,
                    );
                    
                    $hebrew_letters = array_map('trim', explode(',', $hebrew_correct_alt));
                    
                    foreach ($hebrew_letters as $letter) {
                        if (isset($hebrew_to_index[$letter])) {
                            $correct_answer_indices[] = $hebrew_to_index[$letter];
                        }
                    }
                } elseif (!empty($csv_correct_answer_str)) {
                    $correct_answer_parts = array_map('trim', explode(',', $csv_correct_answer_str));
                    
                    $all_parts_are_numeric_indices = true;
                    
                    if (empty(array_filter($correct_answer_parts, 'strlen'))) {
                        $all_parts_are_numeric_indices = false;
                    } else {
                        foreach ($correct_answer_parts as $part) {
                            if (!ctype_digit($part) || $part === '') {
                                $all_parts_are_numeric_indices = false;
                                break;
                            }
                        }
                    }
                    
                    if ($all_parts_are_numeric_indices) {
                        foreach ($correct_answer_parts as $part) {
                            $correct_answer_indices[] = intval($part);
                        }
                    } else {
                        foreach ($correct_answer_parts as $part) {
                            if (strlen($part) > 0) {
                                $correct_answer_texts_lower[] = strtolower($part);
                            }
                        }
                    }
                }

                foreach ($csv_options as $index => $option_text) {
                    $answer = new WpProQuiz_Model_AnswerTypes();
                    $trimmed_option_text = trim($option_text);
                    $answer->setAnswer($trimmed_option_text);
                    $answer->setHtml(false);

                    $is_correct = false;
                    
                    if (!empty($correct_answer_indices) && in_array(($index + 1), $correct_answer_indices)) {
                        $is_correct = true;
                    } elseif (empty($correct_answer_indices) && !empty($correct_answer_texts_lower) && 
                             in_array(strtolower($trimmed_option_text), $correct_answer_texts_lower)) {
                        $is_correct = true;
                    }
                    
                    $answer->setCorrect($is_correct);

                    if ($proquiz_type === 'single') {
                        $answer->setPoints($is_correct ? $question_points : 0);
                    } else {
                        $answer->setPoints($is_correct ? 1 : 0);
                    }
                    
                    $answer_data_objects[] = $answer;
                }
                break;

            case 'free_answer':
                if (empty($csv_correct_answer_str)) {
                    return new WP_Error('answer_error', __('No correct answer(s) provided for free choice question.', 'learndash-interactive-training'));
                }
                
                $correct_texts = array_map('trim', explode(',', $csv_correct_answer_str));
                foreach ($correct_texts as $correct_text) {
                    if (empty($correct_text)) {
                        continue;
                    }
                    
                    $answer = new WpProQuiz_Model_AnswerTypes();
                    $answer->setAnswer($correct_text);
                    $answer->setCorrect(true);
                    $answer->setPoints($question_points);
                    $answer_data_objects[] = $answer;
                }
                break;

            case 'sort_answer':
            case 'matrix_sort_answer':
                if (empty($csv_options) || count($csv_options) < 2) {
                    return new WP_Error('answer_error', __('At least two options required for sort/matrix questions.', 'learndash-interactive-training'));
                }
                
                foreach ($csv_options as $option_text) {
                    $answer = new WpProQuiz_Model_AnswerTypes();
                    
                    if ($proquiz_type === 'matrix_sort_answer') {
                        $parts = explode('::', $option_text, 2);
                        if (count($parts) === 2) {
                            $answer->setAnswer(trim($parts[0]));
                            $answer->setSortString(trim($parts[1]));
                        } else {
                            $answer->setAnswer(trim($option_text));
                            $answer->setSortString(trim($option_text));
                        }
                    } else {
                        $answer->setAnswer(trim($option_text));
                    }
                    
                    $answer->setHtml(false);
                    $answer->setSortStringHtml(false);
                    
                    if (method_exists($answer, 'setPoints')) {
                        $answer->setPoints(0);
                    }
                    
                    $answer_data_objects[] = $answer;
                }
                break;

            case 'cloze_answer':
                if (empty($csv_correct_answer_str)) {
                    return new WP_Error('answer_error', __('Correct answers for blanks not provided for cloze question.', 'learndash-interactive-training'));
                }
                
                $cloze_answers_for_blanks = array_map('trim', explode(',', $csv_correct_answer_str));
                $blank_idx = 0;

                $processed_cloze_text = preg_replace_callback('/\[blank\]/i', function($match) use (&$cloze_answers_for_blanks, &$blank_idx) {
                    if (isset($cloze_answers_for_blanks[$blank_idx])) {
                        $replacement_content = str_replace('|', '\|', $cloze_answers_for_blanks[$blank_idx]);
                        $replacement_content = str_replace(array('{', '}'), array('\{', '\}'), $replacement_content);
                        
                        $blank_idx++;
                        return '{' . $cloze_answers_for_blanks[$blank_idx - 1] . '}';
                    }
                    return '{Missing Answer! Placeholder}';
                }, $question_text_for_cloze);

                $answer = new WpProQuiz_Model_AnswerTypes();
                $answer->setAnswer($processed_cloze_text);
                $answer_data_objects[] = $answer;
                break;

            case 'assessment_answer':
                if (empty($csv_options)) {
                    $csv_options = array('1', '2', '3', '4', '5');
                }
                
                foreach ($csv_options as $index => $option_text) {
                    $answer = new WpProQuiz_Model_AnswerTypes();
                    $answer->setAnswer(trim($option_text));
                    $answer->setCorrect(false);

                    $assessment_option_points_key = 'points' . ($index + 1);
                    if (isset($csv_row_data[$assessment_option_points_key]) && is_numeric(trim($csv_row_data[$assessment_option_points_key]))) {
                        $answer->setPoints(intval(trim($csv_row_data[$assessment_option_points_key])));
                    } else {
                        $answer->setPoints($index + 1);
                    }
                    
                    $answer_data_objects[] = $answer;
                }
                break;

            case 'true_false':
                $true_answer = new WpProQuiz_Model_AnswerTypes();
                $true_answer->setAnswer('נכון');
                $true_answer->setHtml(false);
                $true_answer->setCorrect(false);
                $true_answer->setPoints(0);
                $answer_data_objects[] = $true_answer;

                $false_answer = new WpProQuiz_Model_AnswerTypes();
                $false_answer->setAnswer('לא נכון');
                $false_answer->setHtml(false);
                $false_answer->setCorrect(false);
                $false_answer->setPoints(0);
                $answer_data_objects[] = $false_answer;

                $csv_hebrew_correct_alternative = isset($csv_row_data['hebrew_correct_alternative']) ? trim($csv_row_data['hebrew_correct_alternative']) : '';
                if (!empty($csv_hebrew_correct_alternative)) {
                    $correct_answer = trim($csv_hebrew_correct_alternative);
                    if ($correct_answer === 'נכון') {
                        $true_answer->setCorrect(true);
                        $true_answer->setPoints(1);
                    } elseif ($correct_answer === 'לא נכון') {
                        $false_answer->setCorrect(true);
                        $false_answer->setPoints(1);
                    }
                }
                break;
            
            case 'essay':
                break;

            default:
                return new WP_Error('answer_error', sprintf(
                    __('Unsupported ProQuiz question type "%s" for answer processing.', 'learndash-interactive-training'),
                    $proquiz_type
                ));
        }
        
        return $answer_data_objects;
    }

    public function download_sample_csv() {
        check_ajax_referer('ld-interactive-admin-nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_die(__('Permission denied', 'learndash-interactive-training'));
        }

        $filename = 'learndash-questions-sample-extended-' . date('Y-m-d') . '.csv';
        $sample_headers = array(
            'id', 'question', 'type', 'correct_answer', 
            'points', 
            'hint', 'correct_message', 'incorrect_message', 'explanation',
            'חלופה א', 'חלופה ב', 'חלופה ג', 'חלופה ד', 'type', 'single', 'multiple', 'true_false',
            'חלופה נכונה', 
            'quiz_name', 'מספר הקורס', 'סוג הנושא',
            'difficulty', 
            'רמת קושי',
            'זמן פר שאלה',
            'פתרון מורחב',
        );

        $sample_data_rows = array(
            array(
                'csv001', 'What is the capital of France?', 'single', 'Paris',
                '1', 
                'It starts with P.', 'Correct!', 'Incorrect, try again.', 'Paris is the beautiful capital of France.',
                'London', 'Paris', 'Berlin', 'Rome', '', '', 
                'פאריס', 
                'French Basics Quiz', '101', 'שפות',
                'Easy', 'קל', '60',
                'Paris is the capital and most populous city of France.'
            ),
            array(
                'csv002', 'Which of these are primary colors?', 'multiple', 'Red,Blue,Yellow',
                '3', 
                'Think of a rainbow.', 'You got it!', 'Check your color wheel.', 'Red, Yellow, and Blue are primary.',
                'Red', 'Green', 'Blue', 'Orange', 'Yellow', '', 
                '', 
                'Art Theory Quiz', '102', 'אמנות',
                'Medium', 'בינוני', '90',
                'Primary colors are colors that cannot be made by mixing other colors together.'
            ),
            array(
                'csv003', 'What is 2 + 2?', 'free_answer', '4,four',
                '2', 
                'Simple arithmetic.', 'Perfect!', 'Hmm, math is fun!', 'The sum of two and two is four.',
                '', '', '', '', '', '', 
                'ארבע', 
                'Math Quiz 1', '103', 'מתמטיקה',
                'Easy', 'קל', '30',
                '2 + 2 equals 4. This is a basic arithmetic operation.'
            ),
            array(
                'csv004', 'Describe the process of photosynthesis in 50 words.', 'essay', '', 
                '5', 
                'Think about plants and sunlight.', '', '', 'Essays are manually graded. Photosynthesis is how plants make food using sunlight, water, and CO2.',
                '', '', '', '', '', '',
                '',
                'Biology Exam Part 1', '104', 'ביולוגיה',
                'Hard', 'קשה', '300',
                'Photosynthesis is the process by which green plants use sunlight to synthesize foods from carbon dioxide and water.'
            ),
            array(
                'csv005', 'The sun rises in the [blank] and sets in the [blank]. It is a [blank].', 'cloze', 'East,West,Star|Celestial Body', 
                '3', 
                'Cardinal directions & Astronomy.', 'Exactly!', 'Think about sunrise/sunset and what the sun is.', 'The sun appears to rise in the East and set in the West. It is a star (or can be described as a celestial body).',
                '', '', '', '', '', '', 
                '', 
                'Geography Quiz', 'Earth Science', 'גיאוגרפיה',
                'Medium', '120',
                "The sun is a star that rises in the east and sets in the west due to Earth's rotation."
            ),
            array(
                'csv006', 'How satisfied are you with this service? (1=Not, 5=Very)', 'assessment', '', 
                '0', 
                '', '', '', 'Your feedback is valuable.',
                '1 (Not at all Satisfied)', '2 (Slightly Satisfied)', '3 (Moderately Satisfied)', '4 (Very Satisfied)', '5 (Extremely Satisfied)', '', 
                '', 
                'Feedback Survey', 'Service Quality', 'סקרים',
                'Survey', '0',
                'Assessment questions are used to gauge user satisfaction or opinions.'
            ),
            array(
                'csv007', 'The Earth is round.', 'true_false', 'נכון', 
                '1', 
                'Think about the shape of our planet.', 'Correct!', 'Incorrect, the Earth is indeed round.', 'The Earth is approximately spherical in shape.',
                '', '', '', '', '', '', 'true_false',
                '', 
                'Science Quiz', 'Science Basics', 'מדע',
                'Easy', 'קל', '30',
                'The Earth is an oblate spheroid, meaning it is mostly spherical but slightly flattened at the poles.'
            ),
        );

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Pragma: no-cache');
        header('Expires: 0');

        $output = fopen('php://output', 'w');
        fwrite($output, "\xEF\xBB\xBF");

        fputcsv($output, $sample_headers);
        foreach ($sample_data_rows as $row) {
            fputcsv($output, $row);
        }

        fclose($output);
        exit;
    }
}