<?php
if (!defined('ABSPATH')) {
    exit;
}

class LD_Extender_Quiz_Data
{
    protected $quiz_id;
    protected $user_id;
    protected $quiz_pro_id;
    protected $questions = [];
    protected $user_statistics = [];
    
    protected $cached_statistic_ref_id = null;
    protected $cached_question_data = null;
    protected $cached_statistics_display_data = null;
    protected $cached_question_mapping = null;
    protected $cached_question_resolution_index = null;

    public function __construct($quiz_id, $user_id = null)
    {
        try {
            $this->quiz_id = (int) $quiz_id;
            $this->user_id = $user_id !== null ? (int) $user_id : get_current_user_id();
            $this->quiz_pro_id = learndash_get_setting($this->quiz_id, 'quiz_pro');

        } catch (Exception $e) {
            $this->quiz_id = 0;
            $this->user_id = 0;
            $this->quiz_pro_id = 0;
        }
    }

    protected $cached_actions = null;
    
    public function get_all_actions() {
        if ($this->cached_actions !== null) {
            return $this->cached_actions;
        }
        
        global $wpdb;
        try {
            $statistics_ref_id = $this->get_statistic_ref_id();
            $action_table = $wpdb->prefix . 'ld_quiz_actions';

            $actions = $wpdb->get_results($wpdb->prepare(
                "SELECT question_index, action_type FROM $action_table 
                 WHERE user_id = %d AND quiz_id = %d AND statistic_ref_id = %d
                 ORDER BY question_index ASC",
                $this->user_id,
                $this->quiz_id,
                $statistics_ref_id
            ), ARRAY_A);

            if ($wpdb->last_error) {
                return [];
            }

            $action_map = [];
            foreach ($actions as $action) {
                $action_map[$action['question_index']] = $action['action_type'];
            }
            
            $this->cached_actions = $action_map;
            return $action_map;
        } catch (Exception $e) {
            return [];
        }
    }
    
    protected function get_action_by_index($index)
    {
        $actions = $this->get_all_actions();
        return isset($actions[$index]) ? $actions[$index] : null;
    }

    protected function get_difficulty_label($difficulty = 2)
    {
        switch ((int)$difficulty) {
            case 3:
                return '🔴 קשה';
            case 2:
                return '🟡 בינוני';
            default:
                return '🟢 קל';
        }
    }

    protected function format_seconds($seconds)
    {
        if (empty($seconds)) {
            return '00:00';
        }
        $minutes = floor($seconds / 60);
        $remaining_seconds = $seconds % 60;
        return sprintf('%02d:%02d', $minutes, $remaining_seconds);
    }

    protected function get_selected_answer(array $answers): string
    {
        try {
            $hebrew_numbers = ['א', 'ב', 'ג', 'ד', 'ה', 'ו', 'ז', 'ח', 'ט', 'י'];
            $correct_labels = [];

            foreach ($answers as $index => $value) {
                if ((int)$value === 1) {
                    $correct_labels[] = $hebrew_numbers[$index] ?? (string)($index + 1);
                }
            }

            return empty($correct_labels) ? '-' : implode(',', $correct_labels);
        } catch (Exception $e) {
            return '-';
        }
    }

    protected function get_correct_answer($answers)
    {
        try {
            $hebrew_numbers = ['א', 'ב', 'ג', 'ד', 'ה', 'ו', 'ז', 'ח', 'ט', 'י'];
            $correct_labels = [];

            if (is_array($answers) || $answers instanceof Traversable) {
                foreach ($answers as $index => $answer) {
                    if (is_object($answer) && method_exists($answer, 'isCorrect') && $answer->isCorrect()) {
                        $correct_labels[] = $hebrew_numbers[$index] ?? (string)($index + 1);
                    }
                }
            } else {
                return '-';
            }


            if (empty($correct_labels)) {
                return '-';
            }

            return implode(',', $correct_labels);
        } catch (Exception $e) {
            return '-';
        }
    }

    private function get_confidence_level($action_type)
    {
        switch ($action_type) {
            case 'stamp':
                return 'חותמת';
            case 'dice':
                return '🎲 רולטה';
            default:
                return '-';
        }
    }

    // Add caching method for statistic ref ID
    public function get_statistic_ref_id() 
    {
        if ($this->cached_statistic_ref_id !== null) {
            return $this->cached_statistic_ref_id;
        }
        
        global $wpdb;
        
        $statistic_ref_table = $wpdb->prefix . 'learndash_pro_quiz_statistic_ref';
        
        $statistic_ref_id = $wpdb->get_var($wpdb->prepare(
            "SELECT MAX(statistic_ref_id) 
             FROM $statistic_ref_table 
             WHERE quiz_post_id = %d AND user_id = %d",
            $this->quiz_id,
            $this->user_id
        ));
        
        $this->cached_statistic_ref_id = $statistic_ref_id ? (int) $statistic_ref_id : 0;
        return $this->cached_statistic_ref_id;
    }

    public function get_question_post_id($refIdUserId) {
        if ($this->cached_question_mapping !== null) {
            return $this->cached_question_mapping;
        }
        
        global $wpdb;
        
        if (empty($refIdUserId) || !is_numeric($refIdUserId)) {
            return null;
        }
        
        $statistic_table = $wpdb->prefix . 'learndash_pro_quiz_statistic';
        
        $query = $wpdb->prepare(
            "SELECT 
                s.question_id,
                s.question_post_id
            FROM 
                {$statistic_table} AS s
            WHERE 
                s.statistic_ref_id = %d
            ORDER BY 
                s.question_id ASC",
            $refIdUserId
        );
        
        $results = $wpdb->get_results($query);
        
        if ($wpdb->last_error) {
            return null;
        }
        
        if (empty($results)) {
            return null;
        }
        
        $question_mapping = [];
        foreach ($results as $row) {
            $question_id = isset($row->question_id) ? (int) $row->question_id : 0;
            $stored_question_post_id = isset($row->question_post_id) ? (int) $row->question_post_id : 0;
            $resolved_question_post_id = $this->resolve_question_post_id(
                $question_id,
                $this->quiz_id,
                $stored_question_post_id
            );

            if ($question_id > 0 && $resolved_question_post_id > 0) {
                $question_mapping[$question_id] = $resolved_question_post_id;
            }
        }
        
        $this->cached_question_mapping = $question_mapping;
        return $question_mapping;
    }

    protected function resolve_question_post_id($question_id, $quiz_post_id = 0, $stored_question_post_id = 0) {
        $question_id = (int) $question_id;
        $quiz_post_id = (int) $quiz_post_id;
        $stored_question_post_id = (int) $stored_question_post_id;

        if ($question_id <= 0) {
            return 0;
        }

        if ($stored_question_post_id > 0 && get_post_type($stored_question_post_id) === 'sfwd-question') {
            return $stored_question_post_id;
        }

        $resolution_index = $this->get_question_resolution_index($quiz_post_id);

        return isset($resolution_index[$question_id]) ? (int) $resolution_index[$question_id] : 0;
    }

    protected function get_question_resolution_index($quiz_post_id = 0) {
        if ($this->cached_question_resolution_index !== null) {
            return $this->cached_question_resolution_index;
        }

        $quiz_questions = $this->get_quiz_questions_map($quiz_post_id);
        $resolution_index = [];

        foreach ($quiz_questions as $question_post_id => $current_pro_question_id) {
            $question_post_id = (int) $question_post_id;
            $current_pro_question_id = (int) $current_pro_question_id;

            if ($question_post_id <= 0) {
                continue;
            }

            if ($current_pro_question_id > 0) {
                $resolution_index[$current_pro_question_id] = $question_post_id;
            }

            $legacy_pro_question_ids = $this->get_legacy_question_pro_ids($question_post_id);
            foreach ($legacy_pro_question_ids as $legacy_pro_question_id) {
                if (!isset($resolution_index[$legacy_pro_question_id])) {
                    $resolution_index[$legacy_pro_question_id] = $question_post_id;
                }
            }
        }

        $this->cached_question_resolution_index = $resolution_index;

        return $this->cached_question_resolution_index;
    }

    protected function get_quiz_questions_map($quiz_post_id = 0) {
        $quiz_post_id = (int) ($quiz_post_id ?: $this->quiz_id);

        if ($quiz_post_id <= 0 || !function_exists('learndash_get_quiz_questions')) {
            return [];
        }

        $quiz_questions = learndash_get_quiz_questions($quiz_post_id);

        return is_array($quiz_questions) ? $quiz_questions : [];
    }

    protected function get_legacy_question_pro_ids($question_post_id) {
        $legacy_ids = get_post_meta($question_post_id, '_legacy_question_pro_ids', true);

        if (!is_array($legacy_ids)) {
            $legacy_ids = empty($legacy_ids) ? [] : [$legacy_ids];
        }

        return array_values(array_unique(array_filter(array_map('intval', $legacy_ids))));
    }

    public function get_statistic_data()
    {
        global $wpdb;
        
        $quiz_id = $this->quiz_id;
        $user_id = $this->user_id;
        
        if (!$quiz_id || !$user_id) {
            return [];
        }
        
        $statistic_ref_table = $wpdb->prefix . 'learndash_pro_quiz_statistic_ref';
        $statistic_table = $wpdb->prefix . 'learndash_pro_quiz_statistic';
        
        $statistic_refs = $wpdb->get_results($wpdb->prepare(
            "SELECT 
                statistic_ref_id,
                quiz_id,
                quiz_post_id,
                course_post_id,
                user_id,
                create_time,
                is_old,
                form_data
            FROM $statistic_ref_table 
            WHERE quiz_id = %d AND user_id = %d
            ORDER BY create_time DESC",
            $quiz_id,
            $user_id
        ));
        
        if (empty($statistic_refs)) {
            return [];
        }
        
        $statistics_data = [];
        
        foreach ($statistic_refs as $ref) {
            $statistics = $wpdb->get_results($wpdb->prepare(
                "SELECT 
                    statistic_ref_id,
                    question_id,
                    question_post_id,
                    correct_count,
                    incorrect_count,
                    hint_count,
                    points,
                    question_time,
                    answer_data
                FROM $statistic_table 
                WHERE statistic_ref_id = %d
                ORDER BY question_id ASC",
                $ref->statistic_ref_id
            ));
            
            $statistics_data[] = [
                'ref_data' => [
                    'statistic_ref_id' => $ref->statistic_ref_id,
                    'quiz_id' => $ref->quiz_id,
                    'quiz_post_id' => $ref->quiz_post_id,
                    'course_post_id' => $ref->course_post_id,
                    'user_id' => $ref->user_id,
                    'create_time' => $ref->create_time,
                    'is_old' => $ref->is_old,
                    'form_data' => $ref->form_data
                ],
                'questions' => $statistics
            ];
        }
        
        return $statistics_data;
    }

    protected function calculate_time_difference($response_time_seconds, $recommended_time_minutes) {
        if ($recommended_time_minutes <= 0) {
            return '';
        }

        $recommended_time_seconds = $recommended_time_minutes * 60;
        $time_exceeded = $response_time_seconds > $recommended_time_seconds;
        
        if ($time_exceeded) {
            $diff_seconds = $response_time_seconds - $recommended_time_seconds;
            $diff_minutes = floor($diff_seconds / 60);
            $diff_remaining_seconds = $diff_seconds % 60;
            $formatted_diff = sprintf('%02d:%02d', $diff_minutes, $diff_remaining_seconds);
            
            return 'חריגה: ' . $formatted_diff . ' | זמן מומלץ: ' . $this->format_seconds($recommended_time_seconds);
        } else {
            return 'זמן מומלץ: ' . $this->format_seconds($recommended_time_seconds);
        }
    }

    public function get_question_data()
    {
        if ($this->cached_question_data !== null) {
            return $this->cached_question_data;
        }
        
        try {
            $data = [];

            $action_stats = [
                'stamp_questions_count' => 0,
                'stamp_questions_score' => 0,
                'stamp_total_possible_score_on_stamped' => 0,
                'roulette_questions_count' => 0,
                'roulette_questions_score' => 0,
                'roulette_total_possible_score_on_roulette' => 0,
                'total_questions_in_attempt' => 0,
            ];

            $refId = absint($this->get_statistic_ref_id());
            $quizId = absint($this->quiz_pro_id);
            $userId = absint($this->user_id);
            $avg = 0;

            $refIdUserId = $avg ? $userId : $refId;

            if (!class_exists('WpProQuiz_Model_StatisticRefMapper') ||
                !class_exists('WpProQuiz_Model_StatisticUserMapper') ||
                !class_exists('WpProQuiz_Model_FormMapper')) {
                return [
                     'data' => [],
                    'action_stats' => $action_stats, 
                ];
            }

            $statisticRefMapper = new WpProQuiz_Model_StatisticRefMapper();
            $statisticModel     = $statisticRefMapper->fetchByRefId($refIdUserId, $quizId);
            if ($statisticModel instanceof WpProQuiz_Model_StatisticRefModel) {
                $userId = $statisticModel->getUserId();
            }

            $statisticUserMapper = new WpProQuiz_Model_StatisticUserMapper();

            $statisticUsers = $statisticUserMapper->fetchUserStatistic($refIdUserId, $quizId, $avg);

            $quiz_post_id = learndash_get_quiz_id_by_pro_quiz_id($quizId);
            $quiz_post_id = absint($quiz_post_id);
            $question_mapping = [];
            if ($refIdUserId > 0) {
                $question_mapping = $this->get_question_post_id($refIdUserId) ?: [];
            }

            if ((!empty($statisticUsers)) && (!empty($quiz_post_id))) {
                $quiz_questions = $this->get_quiz_questions_map($quiz_post_id);
                if (!empty($quiz_questions)) {
                    $questions_new = array();
                    foreach ($quiz_questions as $question_post_id_loop => $question_pro_id) {
                        $question_post_id_loop = absint($question_post_id_loop);
                        foreach ($statisticUsers as $stat_question_idx => $stat_question) {
                            if (is_object($stat_question) && method_exists($stat_question, 'getQuestionId')) {
                                $stat_question_id = $stat_question->getQuestionId();
                                $stat_question_id = absint($stat_question_id);
                                $resolved_question_post_id = $question_mapping[$stat_question_id] ?? 0;
                                if ($question_post_id_loop === $resolved_question_post_id) {
                                    unset($statisticUsers[$stat_question_idx]);
                                    $questions_new[] = $stat_question;
                                    break;
                                }
                            }
                        }
                    }

                    if (!empty($statisticUsers)) {
                        $questions_new = array_merge($questions_new, array_values($statisticUsers)); 
                    }

                    if (!empty($questions_new)) {
                        $statisticUsers = $questions_new;
                    }
                }
            }

            $counter = 1;

            foreach ($statisticUsers as $statistic) {
                if (!is_object($statistic) ||
                    !method_exists($statistic, 'getCorrectCount') ||
                    !method_exists($statistic, 'getIncorrectCount') ||
                    !method_exists($statistic, 'getHintCount') ||
                    !method_exists($statistic, 'getQuestionTime') ||
                    !method_exists($statistic, 'getPoints') ||
                    !method_exists($statistic, 'getGPoints') ||
                    !method_exists($statistic, 'getStatisticAnswerData') ||
                    !method_exists($statistic, 'getQuestionName') ||
                    !method_exists($statistic, 'getQuestionAnswerData') ||
                    !method_exists($statistic, 'getAnswerType') ||
                    !method_exists($statistic, 'getQuestionId')) {
                    continue; 
                }

                $title = $statistic->getQuestionName();
                $short_title = wp_trim_words(strip_tags($title), 10, '...');
                $full_title = wpautop(do_shortcode($title));

                $user_answer = $this->get_selected_answer($statistic->getStatisticAnswerData() ?? []);

                $correct_answer = $this->get_correct_answer($statistic->getQuestionAnswerData());
                $response_time = $this->format_seconds($statistic->getQuestionTime());

                $action_type = $this->get_action_by_index((int)$counter - 1);
                $confidence_label = $this->get_confidence_level($action_type);
                $question_mapper = new WpProQuiz_Model_QuestionMapper();
                $question_model = $question_mapper->fetchById($statistic->getQuestionId());
                
                $explanation = '';
                $the_issue = '';
                $difficulty_value = null;
                $question_post_id = 0;

                if (!empty($quiz_post_id) && function_exists('get_post_meta')) {
                    $question_post_id = $question_mapping[$statistic->getQuestionId()] ?? 0;
                    if (!$question_post_id) {
                        $question_post_id = $this->resolve_question_post_id($statistic->getQuestionId(), $quiz_post_id);
                    }
                    
                    if ($question_post_id) {
                        $explanation = get_post_meta($question_post_id, '_explanation', true);
                        $extended_solution = get_post_meta($question_post_id, 'extended_solution', true);
                        if (!empty($extended_solution)) {
                            $explanation = $extended_solution;
                        }
                        $the_issue = get_post_meta($question_post_id, '_the_issue', true);

                        $difficulty_value = get_post_meta($question_post_id, '_question_difficulty', true);
                        if (empty($difficulty_value)) {
                            $difficulty_value = get_post_meta($question_post_id, '_question_difficulty_level', true);
                        }
                    }
                }

                if ($action_type === 'stamp') {
                    $action_stats['stamp_questions_count']++;
                    $action_stats['stamp_questions_score'] += $statistic->getPoints();
                    $action_stats['stamp_total_possible_score_on_stamped'] += $statistic->getCorrectCount();
                } elseif ($action_type === 'dice') {
                    $action_stats['roulette_questions_count']++;
                    $action_stats['roulette_questions_score'] += $statistic->getPoints();
                    $action_stats['roulette_total_possible_score_on_roulette'] += $statistic->getCorrectCount(); 
                }

                $answer_options = [];
                $question_answers = $statistic->getQuestionAnswerData();
                
                if (is_array($question_answers) || $question_answers instanceof Traversable) {
                    $hebrew_numbers = ['א', 'ב', 'ג', 'ד', 'ה', 'ו', 'ז', 'ח', 'ט', 'י'];
                    foreach ($question_answers as $index => $answer) {
                        if (is_object($answer) && method_exists($answer, 'getAnswer')) {
                            $answer_text = $answer->getAnswer();
                            $is_correct = (method_exists($answer, 'isCorrect')) ? $answer->isCorrect() : false;
                            $answer_options[] = [
                                'letter' => $hebrew_numbers[$index] ?? (string)($index + 1),
                                'text' => $answer_text,
                                'is_correct' => $is_correct,
                            ];
                        }
                    }
                }
                
                $is_correct = ($user_answer === $correct_answer && $user_answer !== '-');
                $response_time_seconds = (int)$statistic->getQuestionTime();
                $recommended_time = 0;
                
                if ($question_post_id) {
                    $recommended_time = (int)get_field('time_per_question_seconds', $question_post_id);
                    if (!$recommended_time) {
                        $recommended_time = (int)get_post_meta($question_post_id, '_time_per_question_seconds', true);
                    }
                }
                
                $data[] = [
                    'the_issue' => $the_issue,
                    'question_number' => $counter,
                    'short_title' => $short_title,
                    'full_title' => $full_title,
                    'user_answer' => $user_answer,
                    'correct_answer' => $correct_answer,
                    'is_correct' => $is_correct,
                    'confidence' => $confidence_label,
                    'difficulty' => $this->get_difficulty_label($difficulty_value),
                    'difficulty_value' => $difficulty_value,
                    'response_time' => $response_time,
                    'response_time_seconds' => $response_time_seconds,
                    'recommended_time' => $recommended_time,
                    'explanation' => $explanation,
                    'action_type' => $action_type,
                    'answer_options' => $answer_options,
                ];
                $counter++;
            }

            $action_stats['total_questions_in_attempt'] = count($statisticUsers);

            $result = [
                'data' => $data,
                'action_stats' => $action_stats,
            ];
            
            // Cache the result
            $this->cached_question_data = $result;
            
            return $result;
        } catch (Exception $e) {
            return [
                'data' => [],
                'action_stats' => [ 
                    'stamp_questions_count' => 0,
                    'stamp_questions_score' => 0,
                    'stamp_total_possible_score_on_stamped' => 0,
                    'roulette_questions_count' => 0,
                    'roulette_questions_score' => 0,
                    'roulette_total_possible_score_on_roulette' => 0,
                    'total_questions_in_attempt' => 0,
                ],
                'error' => 'An unexpected error occurred while fetching question data.'
            ];
        }
    }

    public function render_table($guided = true, $is_true_exam = false)
    {
        try {
            $question_stat_result = $this->get_question_data();

            if (isset($question_stat_result['error'])) {
                return '<div class="error"><p>' . esc_html($question_stat_result['error']) . '</p></div>';
            }

            $questions = $question_stat_result['data'];

            ob_start();
            ?>
            <div class="quiz-table-filters">
                <button class="filter-btn active" data-filter="all">הכל</button>
                <button class="filter-btn" data-filter="incorrect">שאלות שגויות בלבד</button>
                <button class="filter-btn" data-filter="correct">שאלות נכונות בלבד</button>
            </div>
            
            <div class="diuni_traing_table_box table-responsive">
                <table class="table quiz-results-table">
                    <thead>
                        <tr>
                            <th class="radius01">מספר שאלה</th>
                            <th>הסוגיה</th>
                            <th>השאלה</th>
                            <th>החלופה שסימנתי</th>
                            <th>החלופה הנכונה</th>
                            <th>סיווג שאלה</th>
                            <th>נכון/שגוי</th>
                            <th>רמת קושי</th>
                            <?php if (!$is_true_exam): ?><th>זמן מענה</th><?php endif; ?>
                            <th class="radius02">פתרון</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($questions)) : ?>
                            <?php foreach ($questions as $row) : 
                                $is_correct = $row['is_correct'] ?? false;
                                $response_time_seconds = $row['response_time_seconds'] ?? 0;
                                $recommended_time = $row['recommended_time'] ?? 0;
                                $time_class = $time_exceeded ? 'time-exceeded' : '';
                                $time_difference = $this->calculate_time_difference($response_time_seconds, $recommended_time);
                                $row_class = $is_correct ? 'row-correct' : 'row-incorrect';
                                $action_type = $row['action_type'] ?? null;
                            ?>
                                <tr class="<?php echo esc_attr($row_class); ?>" data-correct="<?php echo $is_correct ? '1' : '0'; ?>">
                                    <td><p><?php echo esc_html($row['question_number'] ?? '-'); ?></p></td>
                                    <td><p><?php echo esc_html($row['the_issue'] ?? '-'); ?></p></td>
                                    <td>
                                        <div class="question-preview">
                                            <span class="short-text"><?php echo esc_html($row['short_title'] ?? ''); ?></span>
                                            <span class="full-text" style="display:none;"><?php echo wp_kses_post($row['full_title'] ?? ''); ?></span>
                                            <a href="#" class="toggle-text" onclick="event.preventDefault(); this.previousElementSibling.style.display = (this.previousElementSibling.style.display === 'none') ? 'block' : 'none'; this.textContent = (this.textContent === 'הצג עוד') ? '' : 'הצג עוד';">הצג עוד</a>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="question-tooltip" tabindex="0" data-tooltip-content="<?php
                                            if (!empty($row['answer_options']) && !empty($row['user_answer']) && $row['user_answer'] !== '-') {
                                                $user_letters = array_map('trim', explode(',', $row['user_answer']));
                                                $answers = array();
                                                foreach ($row['answer_options'] as $opt) {
                                                    if (in_array($opt['letter'], $user_letters, true)) {
                                                        $answers[] = $opt['text'];
                                                    }
                                                }
                                                echo esc_attr(implode('\n', $answers));
                                            } else {
                                                echo esc_attr($row['user_answer'] ?? '-');
                                            }
                                        ?>">
                                            <i class="fal fa-question-circle fa-fw" style="vertical-align:middle;"></i>
                                        </span>
                                        <span style="vertical-align:middle; margin-right: 6px;"><?php echo esc_html($row['user_answer'] ?? '-'); ?></span>
                                    </td>
                                    <td>
                                        <span class="question-tooltip" tabindex="0" data-tooltip-content="<?php
                                            if (!empty($row['answer_options'])) {
                                                $answers = array();
                                                foreach ($row['answer_options'] as $opt) {
                                                    if (!empty($opt['is_correct'])) {
                                                        $answers[] = $opt['text'];
                                                    }
                                                }
                                                echo esc_attr(implode("\n", $answers));
                                            } else {
                                                echo esc_attr($row['correct_answer'] ?? '-');
                                            }
                                        ?>">
                                            <i class="fal fa-question-circle fa-fw" style="vertical-align:middle;"></i>
                                        </span>
                                        <span style="vertical-align:middle; margin-right: 6px;"><?php echo esc_html($row['correct_answer'] ?? '-'); ?></span>
                                    </td>
                                    <td class="text-center">
                                        <?php if ($action_type === 'stamp'): ?>
                                            <img src="<?php echo LD_INTERACTIVE_TRAINING_PLUGIN_URL; ?>assets/img/stamp_icon.svg" alt="stamp_icon" class="action-icon" title="חותמת">
                                        <?php elseif ($action_type === 'dice'): ?>
                                            <img src="<?php echo LD_INTERACTIVE_TRAINING_PLUGIN_URL; ?>assets/img/diceroll_icon.svg" alt="diceroll_icon" class="action-icon" title="רולטה">
                                        <?php else: ?>
                                            <span>-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                        <?php if ($is_correct): ?>
                                            <span class="result-emoji correct-emoji" title="תשובה נכונה">✅</span>
                                        <?php else: ?>
                                            <span class="result-emoji incorrect-emoji" title="תשובה שגויה">❌</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><p><?php echo esc_html($row['difficulty'] ?? '-'); ?></p></td>
                                    <?php if (!$is_true_exam): ?>
                                        <td class="response-time <?php echo esc_attr($time_class); ?>" 
                                            <?php if (!empty($time_difference)): ?>
                                                title="<?php echo esc_attr($time_difference); ?>"
                                            <?php endif; ?>>
                                            <?php echo esc_html($row['response_time']); ?>
                                        </td>
                                    <?php endif; ?>
                                    <td class="dashboard_border02">
                                        <a class="eye_icon" href="#" 
                                           data-explanation="<?php echo esc_attr($row['explanation'] ?? ''); ?>"
                                           data-answer-options="<?php echo esc_attr(json_encode($row['answer_options'] ?? [])); ?>">
                                            <img src="<?php echo esc_url(defined('LD_INTERACTIVE_TRAINING_PLUGIN_URL') ? LD_INTERACTIVE_TRAINING_PLUGIN_URL . 'assets/img/eye_icon01.svg' : '#error-plugin-url-not-defined'); ?>" alt="eye_icon01">
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else : ?>
                            <tr>
                                <td colspan="10" style="text-align: center;">לא נמצאו נתונים להצגה.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <?php if (!$is_true_exam): ?>
            <div class="text-center">
                <a href="<?php echo esc_url(home_url('/learndash-extender/')); ?>" class="training_btn bg1 mt_50">חזרה לאימונים המסכמים</a>
            </div>
            <?php endif; ?>
            <div class="modal fade" id="extendedSolutionModal" tabindex="-1" role="dialog" aria-labelledby="extendedSolutionModalLabel" aria-hidden="true">
              <div class="modal-dialog extended-solution-modal-dialog" role="document">
                <div class="modal-content extended-solution-modal-content">
                  <div class="modal-header">
                    <h5 class="modal-title" id="extendedSolutionModalLabel">פתרון מורחב</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                      <span aria-hidden="true">&times;</span>
                    </button>
                  </div>
                  <div class="modal-body">
                    <div id="extendedSolutionContent"></div>
                    <div id="questionAnswersContent">
                      <h4 class="question-heading">השאלה:</h4>
                      <div class="question-content"></div>
                      <h4 class="answers-heading">אפשרויות:</h4>
                      <div class="answers-content"></div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
            <style>
            .quiz-table-filters {
                display: flex;
                gap: 10px;
                flex-wrap: wrap;
                margin-top: 20px;
            }
          .filter-btn {
                padding: 10px 20px;
                border: 2px solid #ddd;
                background: white;
                border-radius: 8px;
                cursor: pointer;
                font-weight: 600;
                transition: all 0.3s ease;
                white-space: nowrap;
            }
            .action-icon {
                width: 24px;
                height: 24px;
                display: inline-block;
                vertical-align: middle;
            }
            .filter-btn:hover {
                border-color: #f6c268;
                background: #ffffff;
            }

            .filter-btn.active {
                background: #f6c268;
                color: white;
                border-color: #f6c268;
            }

            @media (max-width: 768px) {
                .filter-btn {
                    padding: 8px 12px;
                    white-space: nowrap;
                }
            }

            .result-emoji {
                font-size: 20px;
                display: inline-block;
            }
            .time-exceeded {
                color: #d32f2f !important;
                font-weight: 700 !important;
                background-color: rgba(211, 47, 47, 0.1);
                padding: 4px 8px;
                border-radius: 4px;
            }
            .extended-solution-modal-dialog {
                max-width: 900px;
                width: 100%;
                margin: 1.75rem auto;
                direction: rtl;
            }
            .extended-solution-modal-content {
                border: none;
                border-radius: 16px;
                box-shadow: 0 15px 40px rgba(0,0,0,0.18);
                padding: 0;
                background: #fff;
                direction: rtl;
            }
            #extendedSolutionModal .modal-header {
                border-bottom: 1px solid #eee;
                border-top-left-radius: 16px;
                border-top-right-radius: 16px;
                background: #f8f9fa;
                direction: rtl;
                padding: 20px 25px;
            }
            #extendedSolutionModal .modal-title {
                font-weight: 700;
                font-size: 1.5rem;
                color: #222;
                direction: rtl;
            }
            #extendedSolutionModal .modal-body {
                padding: 32px;
                font-size: 1.1rem;
                color: #222;
                direction: rtl;
                word-break: break-word;
                max-height: 80vh;
                overflow-y: auto;
            }
            #extendedSolutionContent {
                margin-bottom: 30px;
                padding-bottom: 20px;
                border-bottom: 1px solid #eee;
            }
            #extendedSolutionContent:empty {
                margin: 0;
                padding: 0;
                border: none;
            }
            #extendedSolutionContent:empty + #questionAnswersContent .question-heading {
                margin-top: 0;
            }
            #questionAnswersContent .question-heading,
            #questionAnswersContent .answers-heading {
                font-weight: 700;
                margin-top: 25px;
                margin-bottom: 15px;
                font-size: 1.3rem;
                color: #333;
            }
            #questionAnswersContent .question-content {
                margin-bottom: 25px;
                background-color: #f8f9fa;
                padding: 20px;
                border-radius: 10px;
                border: 1px solid #e9ecef;
                line-height: 1.6;
            }
            #questionAnswersContent .answers-content {
                margin-top: 10px;
                display: flex;
                flex-direction: column;
                gap: 12px;
            }
            #questionAnswersContent .answer-option {
                padding: 14px 18px;
                border-radius: 10px;
                display: flex;
                align-items: flex-start;
                transition: all 0.3s ease;
                margin-bottom: 3px;
                box-shadow: 0 1px 3px rgba(0,0,0,0.05);
                position: relative;
            }
            #questionAnswersContent .answer-option:hover {
                box-shadow: 0 3px 8px rgba(0,0,0,0.08);
                transform: translateY(-1px);
            }
            #questionAnswersContent .answer-correct {
                background-color: rgba(25, 115, 28, 0.15);
                border: 1px solid rgba(76, 175, 80, 0.3);
            }
            #questionAnswersContent .answer-incorrect {
                background-color: rgba(244, 67, 54, 0.15);
                border: 1px solid rgba(244, 67, 54, 0.3);
            }
            #questionAnswersContent .answer-option {
                border: 1px solid rgba(0, 0, 0, 0.1);
            }
            #questionAnswersContent .answer-option .answer-letter {
                font-weight: 700;
                margin-left: 12px;
                min-width: 24px;
                background-color: rgba(0, 0, 0, 0.05);
                border-radius: 50%;
                width: 28px;
                height: 28px;
                display: flex;
                align-items: center;
                justify-content: center;
            }
            #questionAnswersContent .answer-correct .answer-letter {
                background-color: rgba(76, 175, 80, 0.2);
            }
            #questionAnswersContent .answer-incorrect .answer-letter {
                background-color: rgba(244, 67, 54, 0.2);
            }
            #questionAnswersContent .selected-badge {
                position: absolute;
                top: 10px;
                left: 10px;
                padding: 3px 8px;
                border-radius: 12px;
                font-size: 0.75rem;
                font-weight: 700;
                color: white;
                box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            }
            #questionAnswersContent .correct-badge {
                background-color: #4CAF50;
            }
            #questionAnswersContent .incorrect-badge {
                background-color: #f44336;
            }
            #questionAnswersContent .answer-text {
                padding-top: 4px;
            }
            #extendedSolutionModal .close {
                outline: none;
                border: none;
                background: transparent;
                font-size: 2rem;
                color: #222;
                opacity: 0.7;
                margin: 0;
                padding: 0 16px 0 0;
                direction: rtl;
                transition: opacity 0.2s ease;
            }
            #extendedSolutionModal .close:hover {
                opacity: 1;
            }
            .question-tooltip-text {
                display: none;
                position: absolute;
                background: #fff;
                border: 1px solid #ccc;
                padding: 8px 12px;
                border-radius: 4px;
                white-space: pre-line;
                z-index: 1000;
            }
            .question-tooltip:hover .question-tooltip-text,
            .question-tooltip:focus .question-tooltip-text {
                display: block;
            }
            @media (max-width: 700px) {
                .extended-solution-modal-dialog {
                    max-width: 98vw;
                    width: 100vw;
                    margin: 0;
                }
                .extended-solution-modal-content {
                    border-radius: 12px;
                }
                #extendedSolutionModal .modal-header {
                    border-top-left-radius: 12px;
                    border-top-right-radius: 12px;
                }
            }
            @media (max-width: 480px) {
                .extended-solution-modal-dialog {
                    max-width: 100vw;
                    width: 100vw;
                    margin: 0;
                }
                .extended-solution-modal-content {
                    border-radius: 10px;
                }
                #extendedSolutionModal .modal-header {
                    border-top-left-radius: 10px;
                    border-top-right-radius: 10px;
                    padding: 15px 20px;
                }
                #extendedSolutionModal .modal-body {
                    padding: 20px 15px;
                }
            }
            </style>
            <script>
            jQuery(document).ready(function($) {
                $('.filter-btn').on('click', function() {
                    $('.filter-btn').removeClass('active');
                    $(this).addClass('active');
                    
                    const filter = $(this).data('filter');
                    const $rows = $('.quiz-results-table tbody tr');
                    
                    if (filter === 'all') {
                        $rows.show();
                    } else if (filter === 'incorrect') {
                        $rows.each(function() {
                            const isCorrect = $(this).data('correct');
                            if (isCorrect === 1) {
                                $(this).hide();
                            } else {
                                $(this).show();
                            }
                        });
                    } else if (filter === 'correct') {
                        $rows.each(function() {
                            const isCorrect = $(this).data('correct');
                            if (isCorrect === 1) {
                                $(this).show();
                            } else {
                                $(this).hide();
                            }
                        });
                    }
                });
            });
            </script>
            <?php
            return ob_get_clean();
        } catch (Exception $e) {
            if (ob_get_level() > 0) {
                ob_end_clean(); 
            }
            return '<div class="error"><p>שגיאה בעת הצגת הטבלה. נסה שוב מאוחר יותר.</p></div>';
        }
    }


    public function averageTimePerQuestion($statistic_ref_id)
    {
        global $wpdb;
        try {
            $statistic_ref_id = absint($statistic_ref_id);
            if (empty($statistic_ref_id)) {
                return null;
            }

            $statistic_table_name = '';
            if (class_exists('LDLMS_DB') && method_exists('LDLMS_DB', 'get_table_name')) {
                $statistic_table_name = LDLMS_DB::get_table_name('quiz_statistic');
            } else {
                $statistic_table_name = $wpdb->prefix . 'wp_pro_quiz_statistic';
            }

            if (empty($statistic_table_name)) {
                return null;
            }

            if (preg_match('/[^a-zA-Z0-9_]/', str_replace($wpdb->prefix, '', $statistic_table_name))) {
                 return null;
            }


            $query = $wpdb->prepare(
                "SELECT AVG(question_time) FROM `{$statistic_table_name}` WHERE statistic_ref_id = %d",
                $statistic_ref_id
            );

            $average_time = $wpdb->get_var($query);

            if ($wpdb->last_error !== '') {
                return null;
            }

            if ($average_time === null) {
                return null;
            }

            return (float) $average_time;
        } catch (Exception $e) {
            return null;
        }
    }

    public function ld_interactive_get_quiz_statistics_display_data()
    {
        // Return cached data if available
        if ($this->cached_statistics_display_data !== null) {
            return $this->cached_statistics_display_data;
        }
        
        $default_data = [
            'userScoreNumeric'       => 'N/A',
            'averageScoreNumeric'    => 'N/A',
            'passingScoreNumeric'    => 'N/A',
            'userScoreFraction'      => 'N/A',
            'averageScoreFraction'   => 'N/A',
            'passingScoreFraction'   => 'N/A',
            'stampQuestionsPercent'  => '0%',
            'stampQuestionsScore'    => 'N/A', 
            'rouletteQuestionsPercent' => '0%',
            'rouletteQuestionsScore' => 'N/A', 
            'totalQuizTime'          => 'N/A',
            'avgTimePerQuestion'     => 'N/A',
            'mentalResilienceScore'  => 'N/A',
        ];

        try {
            $statistic_ref_id = absint($this->get_statistic_ref_id());
            $data = $default_data;

            if (!class_exists('WpProQuiz_Model_StatisticRefMapper') ||
                !class_exists('WpProQuiz_Model_StatisticUserMapper') ||
                !class_exists('WpProQuiz_Model_QuizMapper') ||
                !class_exists('LDLMS_DB')) { 
                return ['error' => 'Required classes not found. Is LearnDash active and WpProQuiz components available?'] + $default_data;
            }

            $statistic_ref_mapper = new WpProQuiz_Model_StatisticRefMapper();
            $statistic_user_mapper = new WpProQuiz_Model_StatisticUserMapper();
            $quiz_mapper = new WpProQuiz_Model_QuizMapper();

            $stat_ref_model = $statistic_ref_mapper->fetchAllByRef($statistic_ref_id);
            
            if (is_array($stat_ref_model) && !empty($stat_ref_model)) {
                $stat_ref_model = $stat_ref_model[0];
            } elseif (empty($stat_ref_model) || !$stat_ref_model instanceof WpProQuiz_Model_StatisticRefModel || !$stat_ref_model->getStatisticRefId()) {
                 return ['error' => 'Statistic reference not found.'] + $default_data;
            }

            $pro_quiz_id = (int) $stat_ref_model->getQuizId();

            $quiz_model = $quiz_mapper->fetch($pro_quiz_id);
            if (!$quiz_model || !$quiz_model->getId()) {
                return ['error' => 'Quiz data not found.'] + $default_data;
            }
            $quiz_post_id = learndash_get_quiz_id_by_pro_quiz_id($pro_quiz_id);


            $user_statistics_for_attempt = $statistic_user_mapper->fetchUserStatistic($statistic_ref_id, $pro_quiz_id, false);

            $user_total_earned_points = 0;
            $user_total_g_points = 0;
            $total_questions_answered_in_attempt = is_array($user_statistics_for_attempt) ? count($user_statistics_for_attempt) : 0;

            if (!empty($user_statistics_for_attempt)) {
                foreach ($user_statistics_for_attempt as $stat_item) {
                    if (is_object($stat_item) && method_exists($stat_item, 'getPoints') && method_exists($stat_item, 'getGPoints') && method_exists($stat_item, 'getCorrectCount')) {
                        $user_total_earned_points += $stat_item->getPoints();
                        $user_total_g_points += $stat_item->getGPoints();
                    }
                }
            }
            
            $overall_quiz_max_points = $quiz_model->fetchSumQuestionPoints();
            $overall_total_questions = $quiz_model->fetchCountQuestions();

            if ($user_total_g_points > 0) {
                $data['userScoreNumeric'] = round(($user_total_earned_points / $user_total_g_points) * 100);
                $data['userScoreFraction'] = $user_total_earned_points . '/' . $user_total_g_points;
            }


            if ($quiz_post_id) {
                // $passing_percentage = learndash_get_setting($quiz_post_id, 'passingpercentage');
                $passing_percentage = get_field('standard_grade', $quiz_post_id) 
                        ?: get_field('standard_grade') 
                        ?: 0;
                if ($passing_percentage !== null && is_numeric($passing_percentage)) {
                    $data['passingScoreNumeric'] = intval($passing_percentage);
                    $target_points_for_fraction = ($user_total_g_points > 0) ? $user_total_g_points : $overall_quiz_max_points;

                    // $target_points_for_fraction = get_field('standard_grade', $quiz_post_id) 
                    //     ?: get_field('standard_grade') 
                    //     ?: 0;

                    if ($target_points_for_fraction > 0) {
                        $passing_points_raw = ($passing_percentage / 100) * $target_points_for_fraction;
                        $data['passingScoreFraction'] = ceil($passing_points_raw) . '/' . $target_points_for_fraction;
                    } elseif ($overall_total_questions > 0) { 
                        $passing_questions_raw = ($passing_percentage / 100) * $overall_total_questions;
                        $data['passingScoreFraction'] = ceil($passing_questions_raw) . '/' . $overall_total_questions;
                    }
                }
            }

            $avg_stats = $statistic_ref_mapper->fetchFrontAvg($pro_quiz_id);
            if ($avg_stats && isset($avg_stats['points'], $avg_stats['g_points']) && $avg_stats['g_points'] > 0) {
                $data['averageScoreNumeric'] = round(($avg_stats['points'] / $avg_stats['g_points']) * 100);
                
                $total_attempts_for_avg = $statistic_ref_mapper->countHistory($pro_quiz_id, -1, 0, 0);
                 if ($total_attempts_for_avg > 0) {
                     $avg_earned_raw = round($avg_stats['points'] / $total_attempts_for_avg); 
                     $avg_gpoints_raw = round($avg_stats['g_points'] / $total_attempts_for_avg); 
                     if ($avg_gpoints_raw > 0) {
                        $data['averageScoreFraction'] = $avg_earned_raw . '/' . $avg_gpoints_raw;
                     } else {
                        $data['averageScoreFraction'] = 'N/A'; 
                     }
                 } else {
                     $data['averageScoreFraction'] = 'N/A';
                 }
            }

            $quiz_time_info = LD_Extender_Data::get_quiz_recommended_time($this->quiz_id);
            $time_limit_seconds = $quiz_time_info['total_seconds'];
            // $time_limit_seconds = (int) $quiz_model->getTimeLimit();
            if ($time_limit_seconds <= 0) { 
                $data['totalQuizTime'] = 'ללא הגבלה';
            } elseif ($time_limit_seconds < 60) {
                $data['totalQuizTime'] = $time_limit_seconds . ' שנ׳';
            } elseif ($time_limit_seconds < 3600) {
                $minutes = floor($time_limit_seconds / 60);
                $data['totalQuizTime'] = $minutes . ' דק׳';
            } else {
                $hours = floor($time_limit_seconds / 3600);
                $rem_minutes = floor(($time_limit_seconds % 3600) / 60);
                $time_str = $hours . ' שע' . ($hours > 1 ? 'ות' : 'ה');
                if ($rem_minutes > 0) {
                    $time_str .= ' ו-' . $rem_minutes . ' דק׳';
                }
                $data['totalQuizTime'] = $time_str;
            }

            $avg_time_per_q_seconds = $this->averageTimePerQuestion($statistic_ref_id);

            if ($avg_time_per_q_seconds !== null && is_numeric($avg_time_per_q_seconds)) {
                $avg_minutes = floor($avg_time_per_q_seconds / 60);
                $avg_seconds_rem = round($avg_time_per_q_seconds) % 60;
                $data['avgTimePerQuestion'] = sprintf('%02d:%02d', $avg_minutes, $avg_seconds_rem);
            } 

            $question_stat_result = $this->get_question_data(); 

            $action_stats = $question_stat_result['action_stats'] ?? $default_data; 


            if (isset($action_stats['total_questions_in_attempt']) && $action_stats['total_questions_in_attempt'] > 0) {
                $totalQuestions = $action_stats['total_questions_in_attempt'];

                $data['stampQuestionsPercent'] = round(
                    ($action_stats['stamp_questions_count'] / $totalQuestions) * 100
                ) . '%';
                
                $data['stampQuestionsScore'] = round(( $action_stats['stamp_total_possible_score_on_stamped'] / $totalQuestions ) * 100);


                $data['rouletteQuestionsPercent'] = round(
                    ($action_stats['roulette_questions_count'] / $totalQuestions) * 100
                ) . '%';

                $data['rouletteQuestionsScore'] = round(( $action_stats['roulette_total_possible_score_on_roulette'] / $totalQuestions ) * 100);

            }

            $mental_resilience = $this->calculate_mental_resilience_metric();
            if (isset($mental_resilience['classification'])) {
                $data['mentalResilienceScore'] = $mental_resilience['classification'];
                $data['mentalResilienceMessage'] = $mental_resilience['message'];
            } else {
                $data['mentalResilienceScore'] = 'N/A';
                $data['mentalResilienceMessage'] = '';
            }
            
            // Cache the result
            $this->cached_statistics_display_data = $data;
            
            return $data;

        } catch (Exception $e) {
            return ['error' => 'An unexpected error occurred while fetching statistics.'] + $default_data;
        }
    }


    public function ld_interactive_display_quiz_statistics_html()
    {
        $stats_data = null;
        try {
            $stats_data = $this->ld_interactive_get_quiz_statistics_display_data();
        } catch (Exception $th) { 
            $stats_data = ['error' => 'שגיאה בקבלת נתוני סטטיסטיקה.'];
        }

        if (isset($stats_data['error'])) {
            return '<div class="error" style="text-align: center; padding: 20px; border: 1px solid red; background-color: #ffebee; color: #c62828;">
                        <p style="margin:0;">' . esc_html($stats_data['error']) . '</p>
                        <p style="margin:5px 0 0 0; font-size: 0.9em;">אנא נסה שוב מאוחר יותר או פנה לתמיכה.</p>
                    </div>';
        }

        $defaults = [
            'userScoreNumeric'       => 'N/A', 'averageScoreNumeric'    => 'N/A', 'passingScoreNumeric'    => 'N/A',
            'userScoreFraction'      => 'N/A', 'averageScoreFraction'   => 'N/A', 'passingScoreFraction'   => 'N/A',
            'stampQuestionsPercent'  => '0%',  'stampQuestionsScore'    => 'N/A',
            'rouletteQuestionsPercent' => '0%', 'rouletteQuestionsScore' => 'N/A',
            'totalQuizTime'          => 'N/A', 'avgTimePerQuestion'     => 'N/A', 'mentalResilienceScore'  => 'N/A',
        ];
        $stats_data = array_merge($defaults, $stats_data);


        ob_start();
        ?>
        <div class="row custom_row3 ld-quiz-stats-summary">
            <div class="col-xl-3 col-lg-4 col-md-5 col-sm-6 diuni_train_order1 custom_col3 mt_30">
                <div class="diuni_training_item h-100">
                    <div class="text-center">
                        <h3 class="text05 font700">ציון</h3>
                    </div>
                    <nav>
                        <div class="nav" id="ld-interactive-score-nav-tab" role="tablist">
                            <button class="active font700" id="nav-score-numeric-tab" data-toggle="tab" data-target="#nav-score-numeric" type="button" role="tab" aria-controls="nav-score-numeric" aria-selected="true"><span></span>מספרי </button>
                            <button class="font700" id="nav-score-answers-tab" data-toggle="tab" data-target="#nav-score-answers" type="button" role="tab" aria-controls="nav-score-answers" aria-selected="false"><span></span>תשובות  </button>
                        </div>
                    </nav>
                    <div class="tab-content" id="nav-tabContentScore">
                        <div class="tab-pane fade show active" id="nav-score-numeric" role="tabpanel" aria-labelledby="nav-score-numeric-tab">
                            <table class="w-100">
                                <tbody>
                                    <tr><td>הציון שלי</td><td id="userScoreNumeric"><?php echo esc_html( $stats_data['userScoreNumeric'] ); ?></td></tr>
                                    <!-- <tr><td>ציון ממוצע</td><td id="averageScoreNumeric"><?php echo esc_html( $stats_data['averageScoreNumeric'] ); ?></td></tr> -->
                                    <tr><td>ציון תקין</td><td id="passingScoreNumeric"><?php echo esc_html( $stats_data['passingScoreNumeric'] ); ?></td></tr>
                                </tbody>
                            </table>
                        </div>
                        <div class="tab-pane fade" id="nav-score-answers" role="tabpanel" aria-labelledby="nav-score-answers-tab">
                            <table class="w-100">
                                <tbody>
                                    <tr><td>הציון שלי</td><td id="userScoreFraction"><?php echo esc_html( $stats_data['userScoreFraction'] ); ?></td></tr>
                                    <!-- <tr><td>ציון ממוצע</td><td id="averageScoreFraction"><?php echo esc_html( $stats_data['averageScoreFraction'] ); ?></td></tr> -->
                                    <tr><td>ציון תקין</td><td id="passingScoreFraction"><?php echo esc_html( $stats_data['passingScoreFraction'] ); ?></td></tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-6 col-lg-8 col-md-7 custom_col3 diuni_train_order2 mt_30">
                <div class="diuni_training_item diuni_training_item02 h-100">
                    <div class="text-center">
                        <h3 class="text05 font700">מדד ביטחון</h3>
                    </div>
                    <table class="w-100 text-center">
                        <thead>
                            <tr>
                                <th><p class="mt_30 font700"><img class="diuni_table_icon" src="<?php echo LD_INTERACTIVE_TRAINING_PLUGIN_URL; ?>assets/img/stamp_icon.svg" alt="stamp_icon">חותמת</p></th>
                                <th><p class="mt_30 font700"><img class="diuni_table_icon" src="<?php echo LD_INTERACTIVE_TRAINING_PLUGIN_URL; ?>assets/img/diceroll_icon.svg" alt="stamp_icon">רולטה</p></th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center justify-content-center">
                                        <div class="text-center w-100 mt_20">
                                            <div class="d-inline-flex justify-content-center align-items-center"><p>אחוז שאלות</p><div class="tooltip_icon" data-toggle="tooltip" data-placement="top" title="אחוז השאלות שסומנו כשאלות בטוחות "><i class="fal fa-question-circle fa-fw"></i></div></div>
                                            <p class="mt_15" id="stampQuestionsPercent"><?php echo esc_html( $stats_data['stampQuestionsPercent'] ); ?></p>
                                        </div>
                                        <div class="text-center w-100 mt_20">
                                            <div class="d-inline-flex justify-content-center align-items-center"><p>ציון</p><div class="tooltip_icon" data-toggle="tooltip" data-placement="top" title="הציון בשאלות הבטוחות "><i class="fal fa-question-circle fa-fw"></i></div></div>
                                            <p class="mt_15" id="stampQuestionsScore"><?php echo esc_html( $stats_data['stampQuestionsScore'] ); ?></p>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div class="d-flex align-items-center justify-content-center">
                                        <div class="text-center w-100 mt_20">
                                            <div class="d-inline-flex justify-content-center align-items-center"><p>אחוז שאלות</p><div class="tooltip_icon" data-toggle="tooltip" data-placement="top" title="אחוז השאלות שניחשנו בלי להתבסס על שום ידע "><i class="fal fa-question-circle fa-fw"></i></div></div>
                                            <p class="mt_15" id="rouletteQuestionsPercent"><?php echo esc_html( $stats_data['rouletteQuestionsPercent'] ); ?></p>
                                        </div>
                                        <div class="text-center w-100 mt_20">
                                            <div class="d-inline-flex justify-content-center align-items-center"><p>ציון</p><div class="tooltip_icon" data-toggle="tooltip" data-placement="top" title="הציון בשאלות שניחשנו בלי להתבסס על שום ידע "><i class="fal fa-question-circle fa-fw"></i></div></div>
                                            <p class="mt_15" id="rouletteQuestionsScore"><?php echo esc_html( $stats_data['rouletteQuestionsScore'] ); ?></p>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="col-xl-3 col-lg-4 col-md-5 col-sm-6 diuni_train_order3 custom_col3 mt_30">
                <div class="diuni_training_item d-flex align-items-center justify-content-between">
                    <h3 class="text05 font700">זמן כולל לאימון</h3>
                    <p id="totalQuizTime"><?php echo esc_html( $stats_data['totalQuizTime'] ); ?></p>
                </div>
                <!-- <div class="diuni_training_item mt_12 d-flex align-items-center justify-content-between">
                    <h3 class="text05 font700">זמן ממוצע לשאלה</h3>
                    <p id="avgTimePerQuestion"><?php echo esc_html( $stats_data['avgTimePerQuestion'] ); ?></p>
                </div> -->
                <div class="diuni_training_item mt_12 d-flex align-items-center justify-content-between">
                    <div class="d-flex align-items-center flex-wrap">
                        <h3 class="text05 font700">מדד חוסן מנטלי</h3>
                        <div class="tooltip_icon" data-toggle="tooltip" data-placement="top" title="מדד הבודק את רמת התפקוד במצב של חוסר ידע"><i class="fal fa-question-circle fa-fw"></i></div>
                    </div>
                    <?php
                    $mentalResilienceScore = $stats_data['mentalResilienceScore'];
                    if ($mentalResilienceScore === 'N/A' || $mentalResilienceScore === 'אין נתונים להצגה') {
                        echo '<p class="no-data-message" id="mentalResilienceScore" style="color:#888;text-align:center;font-weight:500;">אין נתונים להצגה</p>';
                    } else {
                        echo '<p class="red_color" id="mentalResilienceScore">' . esc_html($mentalResilienceScore) . '</p>';
                    }
                    ?>
                </div>
            </div>
        </div>
        <?php
        try {
             return ob_get_clean();
        } catch (Exception $e) {
            return '<div class="error"><p>שגיאה סופית בהכנת התצוגה.</p></div>';
        }
    }

    public function calculate_mental_resilience_metric()
    {
        $question_data = $this->get_question_data();
        $questions = $question_data['data'] ?? [];
        if (empty($questions)) {
            return [
                'normalized_score' => null,
                'classification' => 'N/A',
                'message' => 'לא נמצאו נתונים לחישוב מדד חוסן מנטלי.',
            ];
        }

        $per_question = [];
        $total = count($questions);
        for ($i = 0; $i < $total; $i++) {
            $action_type = $this->get_action_by_index($i);
            $is_correct = null;
           
            $user_answer = $questions[$i]['user_answer'] ?? '-';
            $correct_answer = $questions[$i]['correct_answer'] ?? '-';
            if ($user_answer !== '-' && $correct_answer !== '-') {
                $is_correct = ($user_answer === $correct_answer);
            }
            $per_question[] = [
                'action_type' => $action_type,
                'is_correct' => $is_correct,
            ];
        }

        $guess_indices = [];
        foreach ($per_question as $idx => $q) {
            if ($q['action_type'] === 'dice') {
                $guess_indices[] = $idx;
            }
        }
        $num_events = count($guess_indices);
        if ($num_events === 0) {
            return [
                'normalized_score' => null,
                'classification' => 'N/A',
                'message' => 'לא סומנו שאלות "רולטה" (ניחוש) באימון זה.',
            ];
        }

        $per_event_scores = [];
        foreach ($guess_indices as $guess_idx) {
            $score = 0;
            $next_idx = $guess_idx + 1;
            if ($next_idx < $total && $per_question[$next_idx]['is_correct'] !== null) {
                if ($per_question[$next_idx]['is_correct']) {
                    $score = 3;
                    $per_event_scores[] = $score;
                    continue;
                } else {
                    $wrong_count = 0;
                    for ($offset = 1; $offset <= 5; $offset++) {
                        $check_idx = $guess_idx + $offset;
                        if ($check_idx >= $total) break;
                        if ($per_question[$check_idx]['is_correct'] === false) {
                            $wrong_count--;
                            if ($wrong_count <= -3) {
                                $score = -3;
                                break;
                            }
                        }
                    }
                    if ($score === 0) {
                        $score = $wrong_count;
                        if ($score < -3) $score = -3;
                    }
                }
            } else {
                $score = 0;
            }
            $per_event_scores[] = $score;
        }

        $total_score = array_sum($per_event_scores);
        $max_score = $num_events * 3;
        $min_score = $num_events * -3;
        $normalized_score = ($total_score - $min_score) / ($max_score - $min_score);

        if ($normalized_score >= 0.8) {
            $classification = 'גבוה';
            $emoji = '🟢';
            $message = 'הביצועים שלך נשארו יציבים גם לאחר שניחשת שאלות ללא ידע קודם.';
        } elseif ($normalized_score >= 0.4) {
            $classification = 'בינוני';
            $emoji = '🟡';
            $message = 'נרשמה ירידה מסוימת בביצועים לאחר שניחשת שאלות ללא ידע קודם.';
        } else {
            $classification = 'נמוך';
            $emoji = '🔴';
            $message = 'נרשמה ירידה משמעותית בביצועים לאחר שניחשת שאלות ללא ידע קודם.';
        }
        return [
            'normalized_score' => round($normalized_score, 2),
            'classification' => $classification . ' ' . $emoji,
            'message' => $message,
        ];
    }

    public function get_incorrect_question_ids($user_id = null) {
        if ($user_id === null) {
            $user_id = $this->user_id;
        }

        if (!$user_id || !$this->quiz_id) {
            return [];
        }

        try {
            $statistic_ref_id = $this->get_statistic_ref_id();
            if (!$statistic_ref_id) {
                return [];
            }

            global $wpdb;
            $statistic_table = $wpdb->prefix . 'learndash_pro_quiz_statistic';
            
            $incorrect_questions = $wpdb->get_col($wpdb->prepare(
                "SELECT question_id
                 FROM $statistic_table
                 WHERE statistic_ref_id = %d AND correct_count = 0",
                $statistic_ref_id
            ));

            if ($wpdb->last_error || empty($incorrect_questions)) {
                return [];
            }

            $quiz_post_id = learndash_get_quiz_id_by_pro_quiz_id($this->quiz_pro_id);
            if (!$quiz_post_id) {
                return [];
            }

            $incorrect_post_ids = [];
            $question_mapping = $this->get_question_post_id($statistic_ref_id) ?: [];

            foreach ($incorrect_questions as $incorrect_question_id) {
                $incorrect_question_id = (int) $incorrect_question_id;
                $resolved_post_id = $question_mapping[$incorrect_question_id] ?? 0;

                if (!$resolved_post_id) {
                    $resolved_post_id = $this->resolve_question_post_id($incorrect_question_id, $quiz_post_id);
                }

                if ($resolved_post_id > 0) {
                    $incorrect_post_ids[] = $resolved_post_id;
                }
            }

            return array_values(array_unique($incorrect_post_ids));

        } catch (Exception $e) {
            error_log('Error getting incorrect question IDs: ' . $e->getMessage());
            return [];
        }
    }

    public function has_incorrect_answers($user_id = null) {
        $incorrect_ids = $this->get_incorrect_question_ids($user_id);
        return !empty($incorrect_ids);
    }

    public function get_review_data() {
        $question_data = $this->get_question_data();
        return ['data' => $question_data['data'] ];
    }
}