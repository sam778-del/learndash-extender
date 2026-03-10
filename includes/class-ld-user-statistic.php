<?php

if (!defined('ABSPATH')) {
    exit;
}

class UserStatistic
{
    private const CACHE_GROUP = 'ld_interactive';
    private const CACHE_DURATION = 300;
    private const MAX_TITLE_LENGTH = 30;
    
    private $user_id;
    private static $memory_cache = [];

    public function __construct($user_id = null)
    {
        $this->user_id = $user_id ?: get_current_user_id();
        add_action('rest_api_init', [$this, 'register_rest_routes']);
    }

    public function register_rest_routes(): void
    {
        $routes = [
            'road-training' => 'get_road_training_data',
            'study-legislation' => 'get_study_legislation_data',
        ];

        foreach ($routes as $endpoint => $callback) {
            register_rest_route('ld-interactive/v1', "/{$endpoint}", [
                'methods' => 'GET',
                'callback' => [$this, $callback],
                'permission_callback' => fn() => is_user_logged_in(),
            ]);
        }
    }

    public function get_road_training_data(WP_REST_Request $request): WP_REST_Response
    {
        try {
            $type = sanitize_text_field($request->get_param('type'));
            $cache_key = "road_training_{$this->user_id}_{$type}";
            
            $cached = $this->get_cached_data($cache_key);
            if ($cached !== false) {
                return new WP_REST_Response($cached, 200);
            }

            $response_data = [
                'status' => true,
                'my_overall_average' => $this->my_overall_average($type),
                'discussion_chapter_html' => $this->render_all_quiz_statistics($this->discussion_chapter(), $type),
                'essential_chapter_html' => $this->render_all_quiz_statistics($this->essential_chapter(), $type),
                'exam_html' => $this->render_all_quiz_statistics($this->exam_data($type), $type),
            ];

            $this->set_cached_data($cache_key, $response_data);
            
            return new WP_REST_Response($response_data, 200);
        } catch (Exception $e) {
            return $this->error_response('Failed to retrieve road training data: ' . $e->getMessage());
        }
    }

    public function get_study_legislation_data(): WP_REST_Response
    {
        try {
            $cache_key = "study_legislation_{$this->user_id}";
            
            $cached = $this->get_cached_data($cache_key);
            if ($cached !== false) {
                return new WP_REST_Response($cached, 200);
            }

            $response_data = [
                'status' => true,
                'true_false_statistics_html' => $this->render_all_true_false_quiz_statistics(),
            ];

            $this->set_cached_data($cache_key, $response_data);
            
            return new WP_REST_Response($response_data, 200);
        } catch (Exception $e) {
            return $this->error_response('Failed to retrieve study legislation data: ' . $e->getMessage());
        }
    }

    private function process_chapter_data(array $courses, string $type = ''): array
    {
        $result = [
            'courses' => $courses,
            'quiz_statistics' => [],
            'is_assignment' => false,
        ];

        foreach ($courses as $course) {
            foreach ($course['quizzes'] as $quiz) {
                $quiz_id = $quiz['id'];

                if ($this->is_assignment_quiz($quiz)) {
                    $result['is_assignment'] = true;
                    $result['quiz_statistics'][$quiz_id] = $this->process_assignment_quiz($quiz, $course['id']);
                    continue;
                }

                $quiz_result = $this->get_cached_quiz_or_process($quiz, $quiz['title']);
                if ($quiz_result) {
                    $result['quiz_statistics'][$quiz_id] = $quiz_result;
                }
            }
        }

        return $result;
    }

    private function is_assignment_quiz(array $quiz): bool
    {
        return isset($quiz['is_assignment'], $quiz['assignment_id']) && $quiz['assignment_id'] !== 0;
    }

    private function get_cached_quiz_or_process(array $quiz, string $quiz_title): ?array
    {
        $quiz_id = $quiz['id'];
        $cache_key = "quiz_data_{$quiz_id}_{$this->user_id}";
        $cached = $this->get_cached_data($cache_key);

        if ($cached !== false) {
            return $cached;
        }

        $quiz_result = $this->process_regular_quiz($quiz, $quiz_title);
        if ($quiz_result) {
            $this->set_cached_data($cache_key, $quiz_result);
        }

        return $quiz_result;
    }

    private function process_assignment_quiz(array $quiz, int $course_id): array
    {
        $assignment_stats = null;

        if (isset($quiz['assignment_id']) && $quiz['assignment_id'] !== 0) {
            if (!empty($quiz['status']['score']) && $quiz['status']['score'] != 0) {
                $assignment_handler = new LD_True_Exam_Assignment();
                $assignment_stats = $assignment_handler->get_assignment_statistics(
                    $quiz['assignment_id'],
                    $this->user_id,
                    $course_id
                );
            }
        }

        return $this->build_quiz_result([
            'quiz_title' => $quiz['title'],
            'average_grade' => $assignment_stats['grade'] ?? 0,
            'score' => $assignment_stats['score'] ?? 0,
            'total_possible_score' => $assignment_stats['total_obtainable'] ?? 0,
            'userScoreFraction' => $assignment_stats
                ? ($assignment_stats['score'] ?? 0) . '/' . ($assignment_stats['total_obtainable'] ?? 0)
                : '0/20',
            'is_assignment' => true,
            'assignment_id' => $quiz['assignment_id'] ?? 0,
        ]);
    }

    private function process_regular_quiz(array $quiz, string $quiz_title): ?array
    {
        $quiz_id = $quiz['id'];
        $quiz_data = new LD_Extender_Quiz_Data($quiz_id);
        $statistic_ref_id = $quiz_data->get_statistic_ref_id();

        if (!$statistic_ref_id) {
            return null;
        }

        $average_time = $quiz_data->averageTimePerQuestion($statistic_ref_id);
        $quiz_stats = $quiz_data->ld_interactive_get_quiz_statistics_display_data();
        $question_data = $quiz_data->get_question_data();
        $mental_resilience = $quiz_data->calculate_mental_resilience_metric();

        return $this->build_quiz_result([
            'quiz_title' => $quiz_title,
            'average_time_per_question' => [
                'average_seconds' => $average_time,
                'formatted_time' => $this->format_time($average_time),
            ],
            'total_quiz_time' => $quiz_stats['totalQuizTime'] ?? 'N/A',
            'average_grade' => $quiz_stats['userScoreNumeric'] ?? 'N/A',
            'score' => $quiz['status']['score'] ?? 0,
            'total_possible_score' => $quiz['status']['total_points'] ?? 0,
            'userScoreFraction' => $quiz_stats['userScoreFraction'] ?? '',
            'stamp_questions_percent' => $quiz_stats['stampQuestionsPercent'] ?? '0%',
            'stamp_questions_score' => $quiz_stats['stampQuestionsScore'] ?? 'N/A',
            'roulette_questions_percent' => $quiz_stats['rouletteQuestionsPercent'] ?? '0%',
            'roulette_questions_score' => $quiz_stats['rouletteQuestionsScore'] ?? 'N/A',
            'mental_resilience' => [
                'score' => $mental_resilience['normalized_score'] ?? null,
                'classification' => $mental_resilience['classification'] ?? 'N/A',
                'message' => $mental_resilience['message'] ?? '',
            ],
            'action_stats' => $question_data['action_stats'] ?? [],
        ]);
    }

    private function build_quiz_result(array $data): array
    {
        $defaults = [
            'quiz_title' => '',
            'average_time_per_question' => [
                'average_seconds' => null,
                'formatted_time' => 'N/A',
            ],
            'total_quiz_time' => 'N/A',
            'average_grade' => 0,
            'score' => 0,
            'total_possible_score' => 0,
            'userScoreFraction' => '0/0',
            'stamp_questions_percent' => '0%',
            'stamp_questions_score' => 'N/A',
            'roulette_questions_percent' => '0%',
            'roulette_questions_score' => 'N/A',
            'mental_resilience' => [
                'score' => null,
                'classification' => 'N/A',
                'message' => '',
            ],
            'action_stats' => [],
        ];

        return array_merge($defaults, $data);
    }

    public function get_chapter_data(string $type = ''): array
    {
        $cache_key = "chapter_data_{$type}_{$this->user_id}";
        
        $cached = $this->get_cached_data($cache_key);
        if ($cached !== false) {
            return $cached;
        }

        $tag_filter = LD_Admin_Statistics::get_tag_filter_by_type($type);
        $quiz_type = self::get_road_training_type($type);

        $courses = LD_Extender_Data::get_user_courses($tag_filter, '', $quiz_type, $this->user_id);
        $result = $this->process_chapter_data($courses, $type);

        $this->set_cached_data($cache_key, $result);
        
        return $result;
    }

    public function discussion_chapter(): array
    {
        return $this->get_chapter_data('discussion-chapter');
    }

    public function essential_chapter(): array
    {
        return $this->get_chapter_data('essential-chapter');
    }

    public function exam_data(string $type = 'exam'): array
    {
        return $this->get_chapter_data($type);
    }

    public static function get_road_training_type(string $type = ''): string
    {
        $type_map = [
            'true_false' => 'true_false',
            'exam' => 'exam',
            'exam-essential-chapter' => 'exam',
            'exam-discussion-chapter' => 'exam',
            'legal-drafting' => 'exam',
        ];

        return $type_map[$type] ?? '';
    }

    public function my_overall_average(string $type = ''): array
    {
        $cache_key = "user_avg_{$this->user_id}_{$type}";

        if (isset(self::$memory_cache[$cache_key])) {
            return self::$memory_cache[$cache_key];
        }

        $cached = $this->get_cached_data($cache_key);
        if ($cached !== false) {
            self::$memory_cache[$cache_key] = $cached;
            return $cached;
        }

        $tag_filter = LD_Admin_Statistics::get_tag_filter_by_type($type);
        $quiz_type = self::get_road_training_type($type);
        $all_courses = LD_Extender_Data::get_user_courses($tag_filter, '', $quiz_type, $this->user_id);

        $totals = $this->calculate_course_totals($all_courses, $quiz_type);

        $result = [
            'average' => $totals['total_possible'] > 0
                ? round(($totals['total_score'] / $totals['total_possible']) * 100)
                : 0,
            'average_standard_grade' => $totals['standard_grade'] > 0
                ? round($totals['standard_grade'] / $totals['total_quizzes'])
                : 0,
            'total_score' => $totals['total_score'],
            'total_grade' => $totals['total_grade'],
            'total_possible' => $totals['total_possible'],
            'total_quizzes' => $totals['total_quizzes'],
        ];

        $this->set_cached_data($cache_key, $result);
        self::$memory_cache[$cache_key] = $result;

        return $result;
    }

    private function calculate_course_totals(array $courses, string $quiz_type): array
    {
        $totals = [
            'total_score' => 0,
            'total_possible' => 0,
            'total_quizzes' => 0,
            'total_grade' => 0,
            'standard_grade' => 0,
        ];

        foreach ($courses as $course) {
            if ($quiz_type === 'exam' && (!isset($course['is_course_completed']) || !$course['is_course_completed'])) {
                continue;
            }

            foreach ($course['quizzes'] as $quiz) {
                $quiz_totals = $this->process_quiz_for_totals($quiz, $course['id']);
                
                foreach ($quiz_totals as $key => $value) {
                    $totals[$key] += $value;
                }
            }
        }

        return $totals;
    }

    private function process_quiz_for_totals(array $quiz, int $course_id): array
    {
        $totals = [
            'total_score' => 0,
            'total_possible' => 0,
            'total_quizzes' => 0,
            'total_grade' => 0,
            'standard_grade' => 0,
        ];

        if ($this->is_assignment_quiz($quiz)) {
            if (empty($quiz['status']['score']) || $quiz['status']['score'] == 0) {
                return $totals;
            }

            $assignment_handler = new LD_True_Exam_Assignment();
            $assignment_stats = $assignment_handler->get_assignment_statistics(
                $quiz['assignment_id'],
                $this->user_id,
                $course_id
            );

            if ($assignment_stats) {
                $totals['total_score'] = $assignment_stats['score'];
                $totals['total_possible'] = $assignment_stats['total_obtainable'];
                $totals['total_grade'] = $assignment_stats['grade'];
                $totals['standard_grade'] = $assignment_stats['standard_grade'];
                $totals['total_quizzes'] = 1;
            }

            return $totals;
        }

        if (isset($quiz['status']['score'], $quiz['status']['total_points'])) {
            $totals['total_score'] = $quiz['status']['score'];
            $totals['total_possible'] = $quiz['status']['total_points'];
            $totals['total_quizzes'] = 1;

            $quiz_data = new LD_Extender_Quiz_Data($quiz['id']);
            $quiz_stats = $quiz_data->ld_interactive_get_quiz_statistics_display_data();

            if (isset($quiz_stats['userScoreNumeric']) && is_numeric($quiz_stats['userScoreNumeric'])) {
                $totals['total_grade'] = $quiz_stats['userScoreNumeric'];
            }

            $totals['standard_grade'] = get_field('standard_grade', $quiz['id'])
                ?: get_field('standard_grade')
                ?: 0;
        }

        return $totals;
    }

    public function get_all_users_average(string $type = ''): array
    {
        $cache_key = "all_users_avg_{$type}";

        if (isset(self::$memory_cache[$cache_key])) {
            return self::$memory_cache[$cache_key];
        }

        $cached = $this->get_cached_data($cache_key);
        if ($cached !== false) {
            self::$memory_cache[$cache_key] = $cached;
            return $cached;
        }

        global $wpdb;

        $users_with_activity = $wpdb->get_col("
            SELECT DISTINCT user_id
            FROM {$wpdb->prefix}learndash_user_activity
            WHERE activity_type = 'quiz'
        ");

        if (empty($users_with_activity)) {
            return $this->empty_average_result();
        }

        $aggregated = $this->aggregate_user_averages($users_with_activity, $type);
        $result = $this->calculate_all_users_average($aggregated);

        $this->set_cached_data($cache_key, $result, 600);
        self::$memory_cache[$cache_key] = $result;

        return $result;
    }

    private function aggregate_user_averages(array $user_ids, string $type): array
    {
        $aggregated = [
            'total_score' => 0,
            'total_possible' => 0,
            'total_quizzes' => 0,
            'total_grade' => 0,
            'valid_users' => 0,
        ];

        foreach ($user_ids as $user_id) {
            $user_data = $this->get_user_average_data($user_id, $type);

            if ($user_data['total_possible'] > 0) {
                $aggregated['total_score'] += $user_data['total_score'];
                $aggregated['total_possible'] += $user_data['total_possible'];
                $aggregated['total_quizzes'] += $user_data['total_quizzes'];
                $aggregated['total_grade'] += $user_data['total_grade'];
                $aggregated['valid_users']++;
            }
        }

        return $aggregated;
    }

    private function get_user_average_data(int $user_id, string $type): array
    {
        $user_cache_key = "user_avg_{$user_id}_{$type}";
        $user_data = $this->get_cached_data($user_cache_key);

        if ($user_data === false) {
            $user_stat = new UserStatistic($user_id);
            $user_data = $user_stat->my_overall_average($type);
        }

        return $user_data;
    }

    private function calculate_all_users_average(array $aggregated): array
    {
        return [
            'average' => $aggregated['total_possible'] > 0
                ? round($aggregated['total_grade'] / $aggregated['total_quizzes'])
                : 0,
            'total_users' => $aggregated['valid_users'],
            'total_quizzes' => $aggregated['total_quizzes'],
            'total_score' => $aggregated['total_score'],
            'total_possible' => $aggregated['total_possible'],
        ];
    }

    private function empty_average_result(): array
    {
        return [
            'average' => 0,
            'total_users' => 0,
            'total_quizzes' => 0,
        ];
    }

    public function render_course_statistics_card(array $course, array $quizzes_completed, bool $is_assignment = false): string
    {
        $stats = $this->calculate_course_statistics($quizzes_completed);

        ob_start();
        include $this->get_template_path('course-statistics-card');
        return ob_get_clean();
    }

    private function calculate_course_statistics(array $quizzes_completed): array
    {
        $stats = [
            'total_quizzes' => count($quizzes_completed),
            'avg_grade' => 0,
            'user_score' => 0,
            'total_possible_score' => 0,
            'stamp' => ['percent' => 0, 'score' => 0, 'count' => 0],
            'roulette' => ['percent' => 0, 'score' => 0, 'count' => 0],
            'mental_resilience_scores' => [],
        ];

        foreach ($quizzes_completed as $quiz_data) {
            $this->aggregate_quiz_stats($quiz_data['stats'], $stats);
        }

        return $this->finalize_statistics($stats);
    }

    private function aggregate_quiz_stats(array $quiz_stats, array &$stats): void
    {
        if (isset($quiz_stats['score']) && is_numeric($quiz_stats['score'])) {
            $stats['user_score'] += $quiz_stats['score'];
        }

        if (isset($quiz_stats['total_possible_score']) && is_numeric($quiz_stats['total_possible_score'])) {
            $stats['total_possible_score'] += $quiz_stats['total_possible_score'];
        }

        $this->aggregate_confidence_stats($quiz_stats, 'stamp', $stats);
        $this->aggregate_confidence_stats($quiz_stats, 'roulette', $stats);

        if (isset($quiz_stats['mental_resilience']['score']) && is_numeric($quiz_stats['mental_resilience']['score'])) {
            $stats['mental_resilience_scores'][] = $quiz_stats['mental_resilience']['score'];
        }
    }

    private function aggregate_confidence_stats(array $quiz_stats, string $type, array &$stats): void
    {
        $percent_key = "{$type}_questions_percent";
        $score_key = "{$type}_questions_score";

        $percent = isset($quiz_stats[$percent_key])
            ? intval(str_replace('%', '', $quiz_stats[$percent_key]))
            : 0;

        $score = isset($quiz_stats[$score_key]) && is_numeric($quiz_stats[$score_key])
            ? $quiz_stats[$score_key]
            : 0;

        $stats[$type]['percent'] += $percent;
        $stats[$type]['score'] += $score;
        
        if ($percent > 0 || $score > 0) {
            $stats[$type]['count']++;
        }
    }

    private function finalize_statistics(array $stats): array
    {
        $total_quizzes = $stats['total_quizzes'];

        return [
            'total_quizzes' => $total_quizzes,
            'avg_grade' => $stats['total_possible_score'] > 0
                ? round(($stats['user_score'] / $stats['total_possible_score']) * 100)
                : 0,
            'avg_stamp_percent' => $this->calculate_average($stats['stamp']['percent'], $stats['stamp']['count']),
            'avg_stamp_score' => $this->calculate_average($stats['stamp']['score'], $stats['stamp']['count']),
            'avg_roulette_percent' => $this->calculate_average($stats['roulette']['percent'], $stats['roulette']['count']),
            'avg_roulette_score' => $this->calculate_average($stats['roulette']['score'], $stats['roulette']['count']),
            'mental_resilience' => $this->calculate_mental_resilience($stats['mental_resilience_scores']),
        ];
    }

    private function calculate_average(int $total, int $count): int
    {
        return $count > 0 ? round($total / $count) : 0;
    }

    private function calculate_mental_resilience(array $scores): array
    {
        if (empty($scores)) {
            return ['classification' => 'N/A', 'message' => ''];
        }

        $avg_score = array_sum($scores) / count($scores);

        if ($avg_score >= 0.8) {
            return [
                'classification' => 'גבוה 🟢',
                'message' => 'הביצועים שלך נשארו יציבים גם לאחר שניחשת שאלות ללא ידע קודם.',
            ];
        }

        if ($avg_score >= 0.4) {
            return [
                'classification' => 'בינוני 🟡',
                'message' => 'נרשמה ירידה מסוימת בביצועים לאחר שניחשת שאלות ללא ידע קודם.',
            ];
        }

        return [
            'classification' => 'נמוך 🔴',
            'message' => 'נרשמה ירידה משמעותית בביצועים לאחר שניחשת שאלות ללא ידע קודם.',
        ];
    }

    public function render_quiz_statistics_card(array $quiz_stats, string $quiz_title, string $course_title): string
    {
        ob_start();
        $this->render_statistics_card_header($course_title, $quiz_stats['average_grade']);
        $this->render_confidence_metrics($quiz_stats);
        $this->render_mental_resilience_footer($quiz_stats['mental_resilience']);
        $this->render_last_training_footer($course_title, $quiz_title, $quiz_stats['userScoreFraction']);
        return ob_get_clean();
    }

    private function render_statistics_card_header(string $course_title, $average_grade): void
    {
        ?>
        <div class="col-xl-6 col-lg-6 col-md-6 custom_col3 diuni_train_order2 mt_30">
            <div class="diuni_training_item diuni_training_item02 h-100">
                <div class="statistic_card_header">
                    <div class="text-right">
                        <h3 class="text05 font700"><?php echo esc_html($course_title); ?></h3>
                    </div>
                    <div class="text-right mt_20">
                        <p class="text01 font700">ציון ממוצע: <?php echo esc_html($average_grade); ?></p>
                    </div>
                </div>
        <?php
    }

    private function render_confidence_metrics(array $quiz_stats): void
    {
        ?>
        <div class="text-right mt_30">
            <h3 class="text05 font700">מדד ביטחון</h3>
        </div>
        <div class="row custom_row3">
            <?php
            $this->render_confidence_column('stamp', $quiz_stats['stamp_questions_percent'], $quiz_stats['stamp_questions_score']);
            $this->render_confidence_column('roulette', $quiz_stats['roulette_questions_percent'], $quiz_stats['roulette_questions_score']);
            ?>
        </div>
        <?php
    }

    private function render_confidence_column(string $type, string $percent, $score): void
    {
        $icons = [
            'stamp' => 'stamp_icon.svg',
            'roulette' => 'diceroll_icon.svg',
        ];

        $labels = [
            'stamp' => 'חותמת',
            'roulette' => 'רולטה',
        ];

        ?>
        <div class="statistic_column_card statistic_column_white">
            <p class="mt_30 font700 text-center">
                <img class="diuni_table_icon ml_10" src="<?php echo LD_INTERACTIVE_TRAINING_PLUGIN_URL; ?>assets/img/<?php echo $icons[$type]; ?>" alt="<?php echo $type; ?>_icon">
                <?php echo $labels[$type]; ?>
            </p>
            <div class="d-flex align-items-center justify-content-center">
                <div class="text-center w-100 mt_20">
                    <div class="d-inline-flex justify-content-center align-items-center">
                        <p>אחוז שאלות</p>
                    </div>
                    <p class="mt_15"><?php echo esc_html($percent); ?></p>
                </div>
                <div class="text-center w-100 mt_20">
                    <div class="d-inline-flex justify-content-center align-items-center">
                        <p>ציון</p>
                    </div>
                    <p class="mt_15"><?php echo esc_html($score); ?></p>
                </div>
            </div>
        </div>
        <?php
    }

    private function render_mental_resilience_footer(array $mental_resilience): void
    {
        ?>
        <div class="statistic_card_footer">
            <div class="d-flex align-items-center justify-content-between">
                <div class="d-flex align-items-center">
                    <p class="text01 font700">מדד חוסן מנטלי</p>
                    <div class="tooltip_icon ml_10" data-toggle="tooltip" data-placement="top" title="<?php echo esc_attr($mental_resilience['message']); ?>">
                        <i class="fal fa-question-circle fa-fw"></i>
                    </div>
                </div>
                <p class="text01"><?php echo esc_html($mental_resilience['classification']); ?></p>
            </div>
        </div>
        <?php
    }

    private function render_last_training_footer(string $course_title, string $quiz_title, string $user_score_fraction): void
    {
        $full_title = "{$course_title}, {$quiz_title}";
        ?>
        <div class="statistic_card_footer mt_15">
            <div class="text-right">
                <h3 class="text05 font700">אימון אחרון</h3>
            </div>
            <div class="d-flex align-items-center justify-content-between mt_10">
                <?php $this->render_quiz_title_preview($full_title); ?>
                <div class="d-flex align-items-center">
                    <i class="fas fa-check check-icon ml_10"></i>
                    <p><?php echo esc_html($user_score_fraction . ' נכונות'); ?></p>
                </div>
            </div>
        </div>
        </div>
        </div>
        <?php
    }

    private function render_quiz_title_preview(string $full_title): void
    {
        $short_title = mb_strlen($full_title) > self::MAX_TITLE_LENGTH
            ? mb_substr($full_title, 0, self::MAX_TITLE_LENGTH) . '...'
            : $full_title;

        $show_toggle = mb_strlen($full_title) > self::MAX_TITLE_LENGTH;
        ?>
        <div class="quiz-title-preview">
            <span class="short-title"><?php echo esc_html($short_title); ?></span>
            <?php if ($show_toggle): ?>
                <a href="#" class="show-more-link" onclick="event.preventDefault(); var parent = this.closest('.quiz-title-preview'); parent.querySelector('.short-title').style.display = parent.querySelector('.short-title').style.display === 'none' ? 'inline' : 'none'; parent.querySelector('.full-title').style.display = parent.querySelector('.full-title').style.display === 'none' ? 'inline' : 'none'; this.textContent = this.textContent === 'הצג עוד' ? 'הצג פחות' : 'הצג עוד';">הצג עוד</a>
                <span class="full-title" style="display:none;"><?php echo esc_html($full_title); ?></span>
            <?php endif; ?>
        </div>
        <?php
    }

    public function render_statistic_grade_content_box(array $chapter_data, bool $is_assignment, bool $is_exam): string
    {
        $metrics = $this->calculate_grade_metrics($chapter_data, $is_assignment);

        ob_start();
        ?>
        <div class="statistic_grade_content_box grey row custom_row3">
            <?php $this->render_grade_metric('statistic_graph1.png', $metrics['grade_display'], 'הציון הממוצע שלי', $is_exam ? 6 : 4); ?>
            <?php $this->render_grade_metric('statistic_overview.png', $metrics['total_quizzes'], $is_assignment ? 'סה״כ מטלות' : 'סך אימונים מסכמים', $is_exam ? 6 : 4); ?>
            <?php if (!$is_exam): ?>
                <?php $this->render_grade_metric('statistic_timer.png', $metrics['formatted_time'], 'זמן ממוצע לשאלה', 4); ?>
            <?php endif; ?>
        </div>
        <?php
        return ob_get_clean();
    }

    private function calculate_grade_metrics(array $chapter_data, bool $is_assignment): array
    {
        $totals = [
            'total_quizzes' => 0,
            'total_time' => 0,
            'quiz_count_with_time' => 0,
            'assignment_score' => 0,
            'assignment_total' => 0,
            'user_score' => 0,
            'total_possible' => 0,
            'average_grade' => 0,
        ];

        if (!empty($chapter_data['quiz_statistics'])) {
            foreach ($chapter_data['quiz_statistics'] as $quiz_stats) {
                $totals['total_quizzes']++;

                if ($is_assignment && isset($quiz_stats['userScoreFraction'])) {
                    $parts = explode('/', $quiz_stats['userScoreFraction']);
                    if (count($parts) === 2) {
                        $totals['assignment_score'] += intval($parts[0]);
                        $totals['assignment_total'] += intval($parts[1]);
                    }
                } else {
                    if(isset($quiz_stats['average_grade']) && is_numeric($quiz_stats['average_grade'])) {
                        $totals['average_grade'] += $quiz_stats['average_grade'];
                    }

                    if (isset($quiz_stats['score']) && is_numeric($quiz_stats['score'])) {
                        $totals['user_score'] += $quiz_stats['score'];
                    }

                    if (isset($quiz_stats['total_possible_score']) && is_numeric($quiz_stats['total_possible_score'])) {
                        $totals['total_possible'] += $quiz_stats['total_possible_score'];
                    }
                }

                if (isset($quiz_stats['average_time_per_question']['average_seconds'])
                    && is_numeric($quiz_stats['average_time_per_question']['average_seconds'])) {
                    $totals['total_time'] += $quiz_stats['average_time_per_question']['average_seconds'];
                    $totals['quiz_count_with_time']++;
                }
            }
        }

        $average_time = $totals['quiz_count_with_time'] > 0
            ? round($totals['total_time'] / $totals['quiz_count_with_time'])
            : 0;

        $grade_display = $is_assignment
            ? "{$totals['assignment_score']}/{$totals['assignment_total']}"
            : ($totals['total_quizzes'] > 0
                ? round($totals['average_grade'] / $totals['total_quizzes'])
                : 0);

        return [
            'grade_display' => $grade_display,
            'total_quizzes' => $totals['total_quizzes'],
            'formatted_time' => sprintf('%d:%02d', floor($average_time / 60), $average_time % 60),
        ];
    }

    private function render_grade_metric(string $icon, $value, string $label, int $col_width): void
    {
        ?>
        <div class="col-xl-<?php echo $col_width; ?> col-lg-<?php echo $col_width; ?> col-md-<?php echo $col_width; ?> col-sm-<?php echo $col_width; ?> custom_col3 mt_30">
            <div class="d-flex align-items-center justify-content-center">
                <img src="<?php echo LD_INTERACTIVE_TRAINING_PLUGIN_URL; ?>assets/img/<?php echo $icon; ?>" class="grade_img" alt="metric icon" />
                <div class="text-block">
                    <h3 class="text05 font600"><?php echo esc_html($value); ?></h3>
                    <p class="font600"><?php echo esc_html($label); ?></p>
                </div>
            </div>
        </div>
        <?php
    }

    public function render_overall_statistics_row(array $chapter_data): string
    {
        $stats = $this->calculate_overall_confidence_stats($chapter_data);

        ob_start();
        ?>
        <div class="row custom_row3">
            <div class="col-xl-8 col-lg-8 col-md-7 custom_col3 diuni_train_order2 mt_30">
                <div class="diuni_training_item diuni_training_item02 h-100">
                    <div class="text-center">
                        <h3 class="text05 font700">מדד ביטחון</h3>
                    </div>
                    <?php $this->render_confidence_table($stats); ?>
                </div>
            </div>
            <div class="col-xl-4 col-lg-4 col-md-5 col-sm-6 diuni_train_order2 custom_col3 mt_30">
                <div class="diuni_training_item d-flex flex-column align-items-center justify-content-center h-100">
                    <?php $this->render_mental_resilience_summary($stats['mental_resilience']); ?>
                </div>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }

    private function calculate_overall_confidence_stats(array $chapter_data): array
    {
        $stats = [
            'stamp' => ['questions' => 0, 'score' => 0, 'count' => 0],
            'roulette' => ['questions' => 0, 'score' => 0, 'count' => 0],
            'mental_resilience_scores' => [],
        ];

        if (!empty($chapter_data['quiz_statistics'])) {
            foreach ($chapter_data['quiz_statistics'] as $quiz_stats) {
                $this->accumulate_confidence_data($quiz_stats, 'stamp', $stats);
                $this->accumulate_confidence_data($quiz_stats, 'roulette', $stats);

                if (isset($quiz_stats['mental_resilience']['score'])
                    && is_numeric($quiz_stats['mental_resilience']['score'])) {
                    $stats['mental_resilience_scores'][] = $quiz_stats['mental_resilience']['score'];
                }
            }
        }

        return [
            'stamp' => [
                'percent' => $this->calculate_average($stats['stamp']['questions'], $stats['stamp']['count']),
                'score' => $this->calculate_average($stats['stamp']['score'], $stats['stamp']['count']),
            ],
            'roulette' => [
                'percent' => $this->calculate_average($stats['roulette']['questions'], $stats['roulette']['count']),
                'score' => $this->calculate_average($stats['roulette']['score'], $stats['roulette']['count']),
            ],
            'mental_resilience' => $this->calculate_mental_resilience($stats['mental_resilience_scores'])['classification'],
        ];
    }

    private function accumulate_confidence_data(array $quiz_stats, string $type, array &$stats): void
    {
        $percent_key = "{$type}_questions_percent";
        $score_key = "{$type}_questions_score";

        $percent = isset($quiz_stats[$percent_key])
            ? intval(str_replace('%', '', $quiz_stats[$percent_key]))
            : 0;

        $score = isset($quiz_stats[$score_key]) && is_numeric($quiz_stats[$score_key])
            ? $quiz_stats[$score_key]
            : 0;

        if ($percent > 0 || $score > 0) {
            $stats[$type]['questions'] += $percent;
            $stats[$type]['score'] += $score;
            $stats[$type]['count']++;
        }
    }

    private function render_confidence_table(array $stats): void
    {
        ?>
        <table class="w-100 text-center">
            <thead>
                <tr>
                    <th>
                        <p class="mt_30 font700">
                            <img class="diuni_table_icon" src="<?php echo LD_INTERACTIVE_TRAINING_PLUGIN_URL; ?>assets/img/stamp_icon.svg" alt="stamp_icon">
                            חותמת
                        </p>
                    </th>
                    <th>
                        <p class="mt_30 font700">
                            <img class="diuni_table_icon" src="<?php echo LD_INTERACTIVE_TRAINING_PLUGIN_URL; ?>assets/img/diceroll_icon.svg" alt="roulette_icon">
                            רולטה
                        </p>
                    </th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <?php $this->render_confidence_cell($stats['stamp'], 'stamp'); ?>
                    <?php $this->render_confidence_cell($stats['roulette'], 'roulette'); ?>
                </tr>
            </tbody>
        </table>
        <?php
    }

    private function render_confidence_cell(array $data, string $type): void
    {
        $tooltips = [
            'stamp' => [
                'percent' => 'אחוז השאלות שסימנת כחותמת מכלל השאלות באימון',
                'score' => 'הציון שקיבלת בשאלות שסימנת כשאלת חותמת',
            ],
            'roulette' => [
                'percent' => 'אחוז השאלות שסימנת כרולטה מכלל השאלות באימון',
                'score' => 'הציון שקיבלת בשאלות שסימנת כשאלת רולטה',
            ],
        ];

        ?>
        <td>
            <div class="d-flex align-items-center justify-content-center">
                <div class="text-center w-100 mt_20">
                    <div class="d-inline-flex justify-content-center align-items-center">
                        <p>אחוז שאלות</p>
                        <div class="tooltip_icon" data-toggle="tooltip" data-placement="top" title="<?php echo esc_attr($tooltips[$type]['percent']); ?>">
                            <i class="fal fa-question-circle fa-fw"></i>
                        </div>
                    </div>
                    <p class="mt_15"><?php echo esc_html($data['percent']); ?>%</p>
                </div>
                <div class="text-center w-100 mt_20">
                    <div class="d-inline-flex justify-content-center align-items-center">
                        <p>ציון</p>
                        <div class="tooltip_icon" data-toggle="tooltip" data-placement="top" title="<?php echo esc_attr($tooltips[$type]['score']); ?>">
                            <i class="fal fa-question-circle fa-fw"></i>
                        </div>
                    </div>
                    <p class="mt_15"><?php echo esc_html($data['score']); ?></p>
                </div>
            </div>
        </td>
        <?php
    }

    private function render_mental_resilience_summary(string $classification): void
    {
        ?>
        <div class="d-flex align-items-center flex-wrap">
            <h3 class="text05 font700">מדד חוסן מנטלי</h3>
            <div class="tooltip_icon" data-toggle="tooltip" data-placement="top" title="רמת התפקוד שלך במצב של חוסר ידע">
                <i class="fal fa-question-circle fa-fw"></i>
            </div>
        </div>
        <p class="red_color my-2"><?php echo esc_html($classification); ?></p>
        <?php
    }

    public function render_all_quiz_statistics(array $chapter_data, string $type = ''): string
    {
        $quiz_type = self::get_road_training_type($type);
        $is_exam = ($quiz_type === 'exam');
        $is_assignment = $chapter_data['is_assignment'] ?? false;

        ob_start();
        echo $this->render_statistic_grade_content_box($chapter_data, $is_assignment, $is_exam);

        if (!$is_assignment) {
            echo $this->render_overall_statistics_row($chapter_data);
            $this->render_quiz_cards($chapter_data, $is_exam);
        }

        return ob_get_clean();
    }

    private function render_quiz_cards(array $chapter_data, bool $is_exam): void
    {
        ?>
        <div class="row custom_row3 ld-quiz-stats-summary">
            <?php
            if (!empty($chapter_data['courses'])) {
                foreach ($chapter_data['courses'] as $course) {
                    if ($is_exam && (!isset($course['is_course_completed']) || !$course['is_course_completed'])) {
                        continue;
                    }

                    $completed_quizzes = $this->get_completed_quizzes($course, $chapter_data['quiz_statistics']);

                    if (!empty($completed_quizzes)) {
                        echo $this->render_course_statistics_card($course, $completed_quizzes, $is_exam);
                    }
                }
            } else {
                $this->render_no_data_message();
            }
            ?>
        </div>
        <?php
    }

    private function get_completed_quizzes(array $course, array $quiz_statistics): array
    {
        $completed = [];

        foreach ($course['quizzes'] as $quiz) {
            $quiz_id = $quiz['id'];
            if (isset($quiz_statistics[$quiz_id])) {
                $completed[] = [
                    'quiz_id' => $quiz_id,
                    'quiz_title' => $quiz['title'],
                    'stats' => $quiz_statistics[$quiz_id],
                ];
            }
        }

        return $completed;
    }

    private function render_no_data_message(): void
    {
        ?>
        <div class="col-12 text-center mt-4">
            <p class="text02">אין נתונים סטטיסטיים זמינים</p>
        </div>
        <?php
    }

    public function render_all_true_false_quiz_statistics(): string
    {
        $courses_data = $this->process_true_false_courses();
        $overall_stats = $this->calculate_overall_true_false_stats($courses_data);

        ob_start();
        $this->render_true_false_header($overall_stats);
        $this->render_true_false_courses($courses_data);
        return ob_get_clean();
    }

    private function process_true_false_courses(): array
    {
        $true_false_courses = LD_Extender_Data::get_user_courses([], '', 'true_false', $this->user_id);
        $courses_data = [];

        if (!empty($true_false_courses)) {
            foreach ($true_false_courses as $course) {
                $course_data = $this->calculate_course_true_false_stats($course);
                
                if ($course_data['total_possible'] > 0) {
                    $courses_data[] = [
                        'course_title' => $course['title'],
                        'percentage' => $course_data['completion_percentage'],
                        'course_average_grade' => $course_data['average_grade'],
                    ];
                }
            }
        }

        return $courses_data;
    }

    private function calculate_course_true_false_stats(array $course): array
    {
        $stats = [
            'total_score' => 0,
            'total_possible' => 0,
            'total_quizzes' => !empty($course['quizzes']) ? count($course['quizzes']) : 0,
            'completed_quizzes' => 0,
        ];

        foreach ($course['quizzes'] as $quiz) {
            if (isset($quiz['status']['score'], $quiz['status']['total_points'])) {
                $stats['total_score'] += $quiz['status']['score'];
                $stats['total_possible'] += $quiz['status']['total_points'];
                $stats['completed_quizzes']++;
            }
        }

        return [
            'total_possible' => $stats['total_possible'],
            'completion_percentage' => $stats['total_quizzes'] > 0
                ? round(($stats['completed_quizzes'] / $stats['total_quizzes']) * 100)
                : 0,
            'average_grade' => $stats['total_possible'] > 0
                ? round(($stats['total_score'] / $stats['total_possible']) * 100)
                : 0,
        ];
    }

    private function calculate_overall_true_false_stats(array $courses_data): array
    {
        $total_score = 0;
        $total_possible = 0;
        $total_quizzes = count($courses_data);

        foreach ($courses_data as $course) {
            $total_score += $course['course_average_grade'];
        }

        return [
            'average_grade' => $total_quizzes > 0 ? round($total_score / $total_quizzes) : 0,
            'total_quizzes' => $total_quizzes,
        ];
    }

    private function render_true_false_header(array $stats): void
    {
        ?>
        <div class="statistic_grade_content_box default row custom_row3">
            <?php $this->render_grade_metric('statistic_graph1.png', $stats['average_grade'], 'הציון הממוצע שלי', 6); ?>
            <?php $this->render_grade_metric('statistic_overview.png', $stats['total_quizzes'], 'סך האימונים שבוצעו', 6); ?>
        </div>
        <?php
    }

    private function render_true_false_courses(array $courses_data): void
    {
        if (empty($courses_data)) {
            $this->render_no_data_message();
            return;
        }

        ?>
        <div class="row justify-content-center custom_row2">
            <?php foreach ($courses_data as $course): ?>
                <div class="col-lg-3 col-md-4 col-sm-6 col-6 custom_col2 mt_20">
                    <div class="study_legislation_archive_item">
                        <div class="study_legislation_top">
                            <h3 class="text04 font700 text-center"><?php echo esc_html($course['course_title']); ?></h3>
                            <p class="text04 font600 mt_10">
                                <span class="ml-3">ציון ממוצע:</span>
                                <?php echo esc_html($course['course_average_grade']); ?>
                            </p>
                        </div>
                        <div class="progress mt_10">
                            <span><?php echo esc_html($course['percentage']); ?>%</span>
                            <div class="progress-bar" role="progressbar" style="width: <?php echo esc_html($course['percentage']); ?>%;" aria-valuenow="<?php echo esc_html($course['percentage']); ?>" aria-valuemin="0" aria-valuemax="100"></div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <?php
    }

    private function format_time(?float $seconds): string
    {
        if ($seconds === null) {
            return 'N/A';
        }

        return sprintf('%02d:%02d', floor($seconds / 60), round($seconds) % 60);
    }

    private function get_cached_data(string $key)
    {
        return wp_cache_get($key, self::CACHE_GROUP);
    }

    private function set_cached_data(string $key, $data, int $duration = null): bool
    {
        return wp_cache_set($key, $data, self::CACHE_GROUP, $duration ?? self::CACHE_DURATION);
    }

    private function error_response(string $message): WP_REST_Response
    {
        return new WP_REST_Response([
            'status' => false,
            'message' => $message,
        ], 500);
    }

    private function get_template_path(string $template): string
    {
        return LD_INTERACTIVE_TRAINING_PLUGIN_DIR . "templates/{$template}.php";
    }
}