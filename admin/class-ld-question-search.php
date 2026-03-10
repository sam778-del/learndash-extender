<?php
if (!defined('ABSPATH')) {
    exit;
}

class LD_Question_Search {
    
    public function __construct() {
        add_action('admin_init', array($this, 'init'));
    }
    
    public function init() {
        add_action('admin_enqueue_scripts', array($this, 'enqueue_assets'));
        add_action('admin_footer-edit.php', array($this, 'render_search_card'));
        add_action('wp_ajax_ld_search_questions', array($this, 'ajax_search_questions'));
    }
    
    public function enqueue_assets($hook) {
        global $typenow;
        
        if ('edit.php' !== $hook || 'sfwd-question' !== $typenow) {
            return;
        }
        
        $plugin_url = plugin_dir_url(dirname(__FILE__));
        
        wp_enqueue_style(
            'ld-question-search-style',
            $plugin_url . 'assets/css/question-search.css',
            array(),
            time()
        );
        
        wp_enqueue_script(
            'ld-question-search-script',
            $plugin_url . 'assets/js/question-search.js',
            array('jquery'),
            time(),
            true
        );
        
        wp_localize_script('ld-question-search-script', 'ldQuestionSearch', array(
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('ld_question_search_nonce'),
            'strings' => array(
                'searching' => __('מחפש...', 'learndash-interactive-training'),
                'noResults' => __('לא נמצאו תוצאות בעמוד זה', 'learndash-interactive-training'),
                'error' => __('אירעה שגיאה בחיפוש', 'learndash-interactive-training'),
                'typeToSearch' => __('הקלד לפחות 2 תווים לחיפוש', 'learndash-interactive-training'),
                'resultsFound' => __('נמצאו %d תוצאות בעמוד זה', 'learndash-interactive-training'),
                'resultFound' => __('נמצאה תוצאה אחת בעמוד זה', 'learndash-interactive-training'),
                'searchMatches' => __('התאמות', 'learndash-interactive-training'),
                'inQuestion' => __('שאלה', 'learndash-interactive-training'),
                'inAnswers' => __('תשובות', 'learndash-interactive-training'),
                'inQuiz' => __('מקבץ', 'learndash-interactive-training'),
            )
        ));
    }
    
    public function render_search_card() {
        global $typenow;
        
        if ('sfwd-question' !== $typenow) {
            return;
        }
        ?>
        <script type="text/javascript">
        jQuery(document).ready(function($) {
            var $tablenav = $('.tablenav.top');
            if ($tablenav.length) {
                $('<button type="button" id="ld-advanced-search-btn" class="button ld-advanced-search-btn"><?php echo esc_js(__('חיפוש מתקדם', 'learndash-interactive-training')); ?></button>').insertAfter($tablenav.find('.tablenav-pages'));
            }
        });
        </script>
        
        <div id="ld-question-search-card" class="ld-question-search-card" style="display: none;">
            <div class="ld-search-card-header">
                <h3><?php _e('חיפוש מתקדם בשאלות, תשובות ומקבצים', 'learndash-interactive-training'); ?></h3>
                <button type="button" id="ld-search-close-btn" class="ld-search-close-btn">&times;</button>
            </div>
            
            <div class="ld-search-card-body">
                <div class="ld-search-container">
                    <input 
                        type="text" 
                        id="ld-question-search-input" 
                        class="ld-search-input" 
                        placeholder="<?php esc_attr_e('הקלד טקסט לחיפוש...', 'learndash-interactive-training'); ?>"
                        autocomplete="off"
                    >
                    <button type="button" id="ld-search-submit-btn" class="button button-primary button-hero">
                        <?php _e('חפש', 'learndash-interactive-training'); ?>
                    </button>
                    <button type="button" id="ld-search-clear-btn" class="button button-large" style="display: none;">
                        <?php _e('נקה', 'learndash-interactive-training'); ?>
                    </button>
                </div>
                
                <div id="ld-search-status" class="ld-search-status" style="display: none;">
                    <span id="ld-search-loader" class="spinner"></span>
                    <span id="ld-search-results-info"></span>
                </div>
            </div>
        </div>
        <?php
    }
    
    public function ajax_search_questions() {
        check_ajax_referer('ld_question_search_nonce', 'nonce');
        
        if (!current_user_can('edit_posts')) {
            wp_send_json_error(array('message' => __('אין לך הרשאה', 'learndash-interactive-training')));
        }
        
        $search_term = isset($_POST['search']) ? wp_unslash($_POST['search']) : '';
        $search_term = sanitize_text_field($search_term);
        
        $question_ids = isset($_POST['question_ids']) ? $_POST['question_ids'] : array();
        if (!is_array($question_ids)) {
            $question_ids = array();
        }
        $question_ids = array_map('intval', $question_ids);
        $question_ids = array_filter($question_ids);
        
        if (mb_strlen($search_term) < 2) {
            wp_send_json_error(array('message' => __('יש להקליד לפחות 2 תווים', 'learndash-interactive-training')));
        }
        
        if (empty($question_ids)) {
            wp_send_json_error(array('message' => __('לא נמצאו שאלות בעמוד', 'learndash-interactive-training')));
        }
        
        $results = $this->search_in_questions($search_term, $question_ids);
        
        wp_send_json_success(array(
            'results' => $results,
            'count' => count($results),
            'search_term' => $search_term
        ));
    }
    
    private function search_in_questions($search_term, $question_ids) {
        $results = array();
        
        $has_pro_quiz = class_exists('WpProQuiz_Model_QuestionMapper');
        $question_mapper = $has_pro_quiz ? new WpProQuiz_Model_QuestionMapper() : null;
        
        foreach ($question_ids as $question_id) {
            $question_post = get_post($question_id);
            if (!$question_post) {
                continue;
            }
            
            $pro_question_id = get_post_meta($question_id, 'question_pro_id', true);
            $quiz_id = get_post_meta($question_id, 'quiz_id', true);
            $quiz_title = $quiz_id ? get_the_title($quiz_id) : '';
            
            $match_in_question = false;
            $match_in_answers = false;
            $match_in_quiz = false;
            $matched_answers = array();
            $highlighted_title = '';
            
            $question_text = $question_post->post_content;
            $title_text = $question_post->post_title;
            
            if ($quiz_title && $this->text_contains($quiz_title, $search_term)) {
                $match_in_quiz = true;
            }
            
            if ($has_pro_quiz && $pro_question_id && $question_mapper) {
                try {
                    $pro_models = $question_mapper->fetchById(array(intval($pro_question_id)));
                    
                    if (!empty($pro_models)) {
                        $pro_model = is_array($pro_models) ? reset($pro_models) : $pro_models;
                        
                        if ($pro_model instanceof WpProQuiz_Model_Question) {
                            $question_text = $pro_model->getQuestion();
                            $answer_data = $pro_model->getAnswerData();
                            
                            if (!empty($answer_data) && is_array($answer_data)) {
                                $hebrew_letters = array('א', 'ב', 'ג', 'ד', 'ה', 'ו', 'ז', 'ח');
                                
                                foreach ($answer_data as $index => $answer) {
                                    $answer_text = strip_tags($answer->getAnswer());
                                    $letter = isset($hebrew_letters[$index]) ? $hebrew_letters[$index] : ($index + 1);
                                    
                                    if ($this->text_contains($answer_text, $search_term)) {
                                        $match_in_answers = true;
                                        $matched_answers[] = $letter;
                                    }
                                }
                            }
                        }
                    }
                } catch (Exception $e) {
                }
            }
            
            if ($this->text_contains(strip_tags($question_text), $search_term)) {
                $match_in_question = true;
            }
            
            if ($this->text_contains($title_text, $search_term)) {
                $match_in_question = true;
            }
            
            if ($match_in_question || $match_in_answers || $match_in_quiz) {
                $highlighted_title = $this->highlight_text($title_text, $search_term);
                
                $results[] = array(
                    'id' => $question_id,
                    'quiz_id' => $quiz_id,
                    'quiz_title' => $quiz_title,
                    'highlighted_title' => $highlighted_title,
                    'match_in_question' => $match_in_question,
                    'match_in_answers' => $match_in_answers,
                    'match_in_quiz' => $match_in_quiz,
                    'matched_answers' => $matched_answers
                );
            }
        }
        
        return $results;
    }
    
    private function text_contains($haystack, $needle) {
        return mb_stripos($haystack, $needle) !== false;
    }
    
    private function highlight_text($text, $search_term) {
        $escaped = preg_quote($search_term, '/');
        $pattern = '/(' . $escaped . ')/iu';
        return preg_replace($pattern, '<mark class="ld-highlight">$1</mark>', esc_html($text));
    }
}