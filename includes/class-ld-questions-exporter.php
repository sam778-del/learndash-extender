<?php

class LD_Questions_Exporter {
    
    private $quiz_types = array(
        'summary' => array(
            'label' => 'אימון מסכם',
            'meta_value' => '',
            'exclude' => array('true_false', 'exam')
        ),
        'true_false' => array(
            'label' => 'נכון / לא נכון',
            'meta_value' => 'true_false',
            'exclude' => array()
        ),
        'exam' => array(
            'label' => 'בחינות',
            'meta_value' => 'exam',
            'exclude' => array()
        )
    );
    
    public function __construct() {
        add_action('admin_init', array($this, 'handle_export_request'));
    }
    
    public function get_quiz_types() {
        return $this->quiz_types;
    }
    
    public function get_quizzes_by_type($type_key, $course_id = 0) {
        global $wpdb;
        
        if (!isset($this->quiz_types[$type_key])) {
            return array();
        }
        
        $type_config = $this->quiz_types[$type_key];
        $quizzes = array();
        
        $query = "SELECT p.ID, p.post_title 
                  FROM {$wpdb->posts} p
                  WHERE p.post_type = 'sfwd-quiz' 
                  AND p.post_status = 'publish'";
        
        if ($course_id > 0) {
            $query .= $wpdb->prepare(
                " AND p.ID IN (
                    SELECT post_id FROM {$wpdb->postmeta} 
                    WHERE meta_key = 'course_id' 
                    AND meta_value = %d
                )",
                $course_id
            );
        }
        
        $query .= " ORDER BY p.post_title ASC";
        
        $all_quizzes = $wpdb->get_results($query);
        
        foreach ($all_quizzes as $quiz) {
            if (stripos($quiz->post_title, 'quiz_name') !== false) {
                continue;
            }
            
            $quiz_type = get_post_meta($quiz->ID, 'quiz_type', true);
            
            $include = false;
            
            if (!empty($type_config['meta_value'])) {
                $include = ($quiz_type === $type_config['meta_value']);
            } elseif (!empty($type_config['exclude'])) {
                $include = !in_array($quiz_type, $type_config['exclude']);
            }
            
            if ($include) {
                $pro_quiz_id = get_post_meta($quiz->ID, 'quiz_pro_id', true);
                $question_count = 0;
                
                if ($pro_quiz_id && class_exists('WpProQuiz_Model_QuestionMapper')) {
                    $question_mapper = new WpProQuiz_Model_QuestionMapper();
                    $question_count = $question_mapper->count($pro_quiz_id);
                }
                
                $course_id_meta = get_post_meta($quiz->ID, 'course_id', true);
                $course_title = $course_id_meta ? get_the_title($course_id_meta) : '-';
                
                $quizzes[] = array(
                    'id' => $quiz->ID,
                    'title' => $quiz->post_title,
                    'pro_quiz_id' => $pro_quiz_id,
                    'question_count' => $question_count,
                    'course_id' => $course_id_meta,
                    'course_title' => $course_title
                );
            }
        }
        
        return $quizzes;
    }
    
    public function handle_export_request() {
        if (!isset($_POST['action']) || $_POST['action'] !== 'export_questions') {
            return;
        }
        
        if (!isset($_POST['export_nonce']) || !wp_verify_nonce($_POST['export_nonce'], 'ld_export_questions')) {
            wp_die(__('Security check failed', 'learndash-interactive-training'));
        }
        
        if (!current_user_can('manage_options')) {
            wp_die(__('You do not have sufficient permissions', 'learndash-interactive-training'));
        }
        
        $quiz_type = isset($_POST['quiz_type']) ? sanitize_text_field($_POST['quiz_type']) : 'summary';
        $quiz_ids = array();
        
        if (isset($_POST['export_single']) && !empty($_POST['export_single'])) {
            $quiz_ids = array(intval($_POST['export_single']));
        } elseif (isset($_POST['export_selected']) && isset($_POST['quiz_ids']) && is_array($_POST['quiz_ids'])) {
            $quiz_ids = array_map('intval', $_POST['quiz_ids']);
        }
        
        if (empty($quiz_ids)) {
            wp_redirect(add_query_arg('error', 'no_selection', wp_get_referer()));
            exit;
        }
        
        $this->export_to_xlsx($quiz_ids, $quiz_type);
    }
    
    private function get_headers_for_type($quiz_type) {
        if ($quiz_type === 'true_false') {
            return array(
                'מס״ד',
                'גוף השאלה',
                'נכון / לא נכון',
                'הסוגיה',
                'פתרון מורחב',
                'מקבץ',
                'תשובה נכונה באות',
                'מספר הקורס',
                'רמת קושי',
                'תאריך תיקוף',
                'סוג הנושא'
            );
        } elseif ($quiz_type === 'exam') {
            return array(
                'מס״ד',
                'גוף השאלה',
                'single',
                'תשובה נכונה במספר',
                'חלופה א',
                'חלופה ב',
                'חלופה ג',
                'חלופה ד',
                'תשובה נכונה באות',
                'הסוגיה',
                'פתרון מורחב',
                'מקבץ',
                'מספר הקורס',
                'רמת קושי',
                'תאריך תיקוף',
                'סוג הנושא'
            );
        }
        
        return array(
            'מס״ד',
            'גוף השאלה',
            'single',
            'תשובה נכונה במספר',
            'חלופה א',
            'חלופה ב',
            'חלופה ג',
            'חלופה ד',
            'תשובה נכונה באות',
            'הסוגיה',
            'פתרון מורחב',
            'מקבץ',
            'מספר הקורס',
            'רמת קושי',
            'זמן פר שאלה',
            'תאריך תיקוף',
            'סוג הנושא'
        );
    }
    
    private function get_questions_for_quiz($quiz_post_id) {
        if (!function_exists('learndash_get_quiz_questions') || !class_exists('WpProQuiz_Model_QuestionMapper')) {
            return array();
        }
        
        $wp_quiz_questions_map = learndash_get_quiz_questions($quiz_post_id);
        
        if (empty($wp_quiz_questions_map)) {
            return array();
        }
        
        $wp_question_post_ids = array_keys($wp_quiz_questions_map);
        $pro_question_ids = array();
        $wp_to_pro_id_map = array();
        
        foreach ($wp_question_post_ids as $wp_q_id) {
            $pro_id = get_post_meta($wp_q_id, 'question_pro_id', true);
            if (!empty($pro_id)) {
                $pro_question_ids[] = intval($pro_id);
                $wp_to_pro_id_map[$wp_q_id] = intval($pro_id);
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
        
        $questions = array();
        
        foreach ($wp_quiz_questions_map as $wp_question_id => $position) {
            $question_post = get_post($wp_question_id);
            if (!$question_post) {
                continue;
            }
            
            $pro_question_id = isset($wp_to_pro_id_map[$wp_question_id]) ? $wp_to_pro_id_map[$wp_question_id] : null;
            $question_pro = ($pro_question_id && isset($pro_models_map[$pro_question_id])) ? $pro_models_map[$pro_question_id] : null;
            
            $questions[] = array(
                'wp_id' => $wp_question_id,
                'pro_id' => $pro_question_id,
                'post' => $question_post,
                'pro_model' => $question_pro,
                'position' => $position
            );
        }
        
        return $questions;
    }
    
    private function export_to_xlsx($quiz_ids, $quiz_type) {
        if (!class_exists('PhpOffice\\PhpSpreadsheet\\Spreadsheet')) {
            wp_die(__('PhpSpreadsheet library is required for XLSX export', 'learndash-interactive-training'));
        }
        
        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setRightToLeft(true);
        
        $headers = $this->get_headers_for_type($quiz_type);
        
        $col = 'A';
        foreach ($headers as $header) {
            $sheet->setCellValue($col . '1', $header);
            $sheet->getStyle($col . '1')->getFont()->setBold(true);
            $sheet->getStyle($col . '1')->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID);
            $sheet->getStyle($col . '1')->getFill()->getStartColor()->setRGB('4472C4');
            $sheet->getStyle($col . '1')->getFont()->getColor()->setRGB('FFFFFF');
            $col++;
        }
        
        $row = 2;
        $hebrew_letters = array('א', 'ב', 'ג', 'ד');
        
        foreach ($quiz_ids as $quiz_post_id) {
            $quiz_title = html_entity_decode(get_the_title($quiz_post_id), ENT_QUOTES, 'UTF-8');
            $course_id_meta = get_post_meta($quiz_post_id, 'course_id', true);
            
            $questions = $this->get_questions_for_quiz($quiz_post_id);
            
            foreach ($questions as $question_data) {
                $wp_question_id = $question_data['wp_id'];
                $question_pro = $question_data['pro_model'];
                
                $csv_id = get_post_meta($wp_question_id, '_csv_question_id', true);
                $difficulty_level = get_post_meta($wp_question_id, '_question_difficulty_level', true);
                $time_per_question = get_post_meta($wp_question_id, '_time_per_question_seconds', true);
                $hebrew_correct_alt = get_post_meta($wp_question_id, '_hebrew_correct_alternative', true);
                $explanation = get_post_meta($wp_question_id, '_explanation', true);
                $the_issue = get_post_meta($wp_question_id, '_the_issue', true);
                
                $subject_type = '';
                $tags = wp_get_post_tags($quiz_post_id, array('fields' => 'names'));
                $subject_type = !empty($tags) ? implode(', ', $tags) : '';
                
                $question_text = '';
                $answers = array('', '', '', '');
                $correct_answer = '';
                $correct_answer_text = '';
                $answer_type = 'single';
                
                if ($question_pro instanceof WpProQuiz_Model_Question) {
                    $question_text = $question_pro->getQuestion();
                    $answer_type = $question_pro->getAnswerType();
                    $answer_data = $question_pro->getAnswerData();
                    
                    if (!empty($answer_data) && is_array($answer_data)) {
                        foreach ($answer_data as $index => $answer_obj) {
                            if ($index < 4) {
                                $answers[$index] = strip_tags($answer_obj->getAnswer());
                                if ($answer_obj->isCorrect()) {
                                    $correct_answer = ($index + 1);
                                    $correct_answer_text = strip_tags($answer_obj->getAnswer());
                                    if (empty($hebrew_correct_alt) && isset($hebrew_letters[$index])) {
                                        $hebrew_correct_alt = $hebrew_letters[$index];
                                    }
                                }
                            }
                        }
                    }
                } else {
                    $question_text = $question_data['post']->post_content;
                }
                
                if ($quiz_type === 'true_false') {
                    $validation_date = date('j.n.y');
                    
                    $row_data = array(
                        $csv_id ?: $wp_question_id,
                        strip_tags($question_text),
                        $correct_answer_text,
                        $the_issue,
                        $explanation,
                        $quiz_title,
                        $hebrew_correct_alt,
                        $course_id_meta,
                        $difficulty_level,
                        $validation_date,
                        $subject_type
                    );
                } elseif ($quiz_type === 'exam') {
                    $type_single = ($answer_type === 'single') ? 'single' : 'multiple';
                    $validation_date = date('j.n.y');
                    
                    $row_data = array(
                        $csv_id ?: $wp_question_id,
                        strip_tags($question_text),
                        $type_single,
                        $correct_answer,
                        $answers[0],
                        $answers[1],
                        $answers[2],
                        $answers[3],
                        $hebrew_correct_alt,
                        $the_issue,
                        $explanation,
                        $quiz_title,
                        $course_id_meta,
                        $difficulty_level,
                        $validation_date,
                        $subject_type
                    );
                } else {
                    $type_single = ($answer_type === 'single') ? 'single' : 'multiple';
                    $validation_date = date('j.n.y');
                    
                    $row_data = array(
                        $csv_id ?: $wp_question_id,
                        strip_tags($question_text),
                        $type_single,
                        $correct_answer,
                        $answers[0],
                        $answers[1],
                        $answers[2],
                        $answers[3],
                        $hebrew_correct_alt,
                        $the_issue,
                        $explanation,
                        $quiz_title,
                        $course_id_meta,
                        $difficulty_level,
                        $time_per_question,
                        $validation_date,
                        $subject_type
                    );
                }
                
                $col = 'A';
                foreach ($row_data as $value) {
                    $sheet->setCellValue($col . $row, $value);
                    $col++;
                }
                
                $row++;
            }
        }
        
        $last_col = chr(ord('A') + count($headers) - 1);
        
        if ($quiz_type === 'true_false') {
            $column_widths = array(
                'A' => 8,
                'B' => 50,
                'C' => 12,
                'D' => 25,
                'E' => 50,
                'F' => 20,
                'G' => 10,
                'H' => 12,
                'I' => 10,
                'J' => 12,
                'K' => 15
            );
        } elseif ($quiz_type === 'exam') {
            $column_widths = array(
                'A' => 8,
                'B' => 50,
                'C' => 10,
                'D' => 8,
                'E' => 20,
                'F' => 20,
                'G' => 20,
                'H' => 20,
                'I' => 10,
                'J' => 25,
                'K' => 50,
                'L' => 20,
                'M' => 12,
                'N' => 10,
                'O' => 12,
                'P' => 15
            );
        } else {
            $column_widths = array(
                'A' => 8,
                'B' => 50,
                'C' => 10,
                'D' => 8,
                'E' => 20,
                'F' => 20,
                'G' => 20,
                'H' => 20,
                'I' => 10,
                'J' => 25,
                'K' => 50,
                'L' => 20,
                'M' => 12,
                'N' => 10,
                'O' => 12,
                'P' => 12,
                'Q' => 15
            );
        }
        
        foreach (range('A', $last_col) as $col) {
            $width = isset($column_widths[$col]) ? $column_widths[$col] : 15;
            $sheet->getColumnDimension($col)->setWidth($width);
            if ($width >= 25) {
                $sheet->getStyle($col)->getAlignment()->setWrapText(true);
            }
        }
        
        if (count($quiz_ids) === 1) {
            $quiz_title = get_the_title($quiz_ids[0]);
            $filename = sanitize_file_name($quiz_title) . '-' . date('Y-m-d') . '.xlsx';
        } else {
            $type_label = isset($this->quiz_types[$quiz_type]) ? $this->quiz_types[$quiz_type]['label'] : 'export';
            $filename = sanitize_file_name($type_label) . '-' . date('Y-m-d-His') . '.xlsx';
        }
        
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="' . $filename . '"');
        header('Cache-Control: max-age=0');
        
        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        $writer->save('php://output');
        exit;
    }
}
