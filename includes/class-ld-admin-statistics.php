<?php
if (!defined('ABSPATH')) {
    exit;
}

class LD_Admin_Statistics {
    public static $cache_group = 'ld_admin_statistics';
    public static $cache_duration = 300;
    
    public function __construct() {
        add_action('rest_api_init', array($this, 'register_rest_routes'));
        self::clear_quiz_cache();
    }

    public function register_rest_routes() {
        $routes = array(
            'users-html' => array('callback' => 'get_users_html', 'methods' => 'GET'),
            'courses-html' => array('callback' => 'get_courses_html', 'methods' => 'GET'),
            'quizzes-html' => array('callback' => 'get_quizzes_html', 'methods' => 'GET'),
            'users-statistics' => array('callback' => 'get_users_statistics', 'methods' => 'POST'),
            'courses-statistics' => array('callback' => 'get_courses_statistics', 'methods' => 'POST'),
            'quizzes-statistics' => array('callback' => 'get_quizzes_statistics', 'methods' => 'POST')
        );

        foreach ($routes as $route => $config) {
            register_rest_route('learndash-extender/v1', '/' . $route, array(
                'methods' => $config['methods'],
                'callback' => array($this, $config['callback']),
                'permission_callback' => array($this, 'check_admin_permission')
            ));
        }
    }

    public function check_admin_permission() {
        return current_user_can('manage_options') || current_user_can('group_leader');
    }

    public function get_users_statistics(WP_REST_Request $request) {
        try {
            $user_ids = $request->get_param('user_ids');
            $chapter_type = sanitize_text_field($request->get_param('chapter_type'));
            $page = max(1, absint($request->get_param('page')));
            $per_page = max(1, min(100, absint($request->get_param('per_page')) ?: 20));
            
            if (empty($user_ids) || !is_array($user_ids)) {
                $result = $this->get_paginated_users($page, $per_page);
                $user_ids = $result['ids'];
                $total_users = $result['total'];
            } else {
                $user_ids = array_map('absint', $user_ids);
                $total_users = count($user_ids);
                $user_ids = array_slice($user_ids, ($page - 1) * $per_page, $per_page);
            }
            
            $html = $this->render_users_statistics_table($user_ids, $chapter_type);
            
            return new WP_REST_Response(array(
                'success' => true,
                'html' => $html,
                'pagination' => $this->build_pagination_data($page, $per_page, $total_users)
            ), 200);
        } catch (Exception $e) {
            return $this->handle_error($e, __('Error loading statistics data', 'learndash-interactive-training'));
        }
    }

    public function get_courses_statistics(WP_REST_Request $request) {
        try {
            $course_ids = $request->get_param('course_ids');
            $chapter_type = sanitize_text_field($request->get_param('chapter_type'));
            $page = max(1, absint($request->get_param('page')));
            $per_page = max(1, min(100, absint($request->get_param('per_page')) ?: 20));
            
            $tag_filter = self::get_tag_filter_by_type($chapter_type);
            $courses = $this->get_all_user_courses($tag_filter, $chapter_type);
            
            if (empty($course_ids) || !is_array($course_ids)) {
                $course_ids = wp_list_pluck($courses, 'id');
                $total_courses = count($course_ids);
                $course_ids = array_slice($course_ids, ($page - 1) * $per_page, $per_page);
            } else {
                $course_ids = array_map('absint', $course_ids);
                $total_courses = count($course_ids);
                $course_ids = array_slice($course_ids, ($page - 1) * $per_page, $per_page);
            }
            
            $html = $this->render_courses_statistics_table($course_ids, $tag_filter, $courses);
            
            return new WP_REST_Response(array(
                'success' => true,
                'html' => $html,
                'pagination' => $this->build_pagination_data($page, $per_page, $total_courses)
            ), 200);
        } catch (Exception $e) {
            return $this->handle_error($e, __('Error loading course statistics data', 'learndash-interactive-training'));
        }
    }

    public function get_quizzes_statistics(WP_REST_Request $request) {
        try {
            set_time_limit(300);
            
            $quiz_ids = $request->get_param('quiz_ids');
            $chapter_type = sanitize_text_field($request->get_param('chapter_type'));
            $page = max(1, absint($request->get_param('page')));
            $per_page = max(1, min(50, absint($request->get_param('per_page')) ?: 20));
            
            $tag_filter = self::get_tag_filter_by_type($chapter_type);
            $quizzes = $this->get_all_user_quizzes($tag_filter, $chapter_type);
            
            if (empty($quiz_ids) || !is_array($quiz_ids)) {
                $quiz_ids = wp_list_pluck($quizzes, 'id');
                $total_quizzes = count($quiz_ids);
                $quiz_ids = array_slice($quiz_ids, ($page - 1) * $per_page, $per_page);
            } else {
                $quiz_ids = array_map('absint', $quiz_ids);
                $total_quizzes = count($quiz_ids);
                $quiz_ids = array_slice($quiz_ids, ($page - 1) * $per_page, $per_page);
            }
            
            $html = $this->render_quizzes_statistics_table($quiz_ids, $tag_filter, $quizzes, $chapter_type);
            
            return new WP_REST_Response(array(
                'success' => true,
                'html' => $html,
                'pagination' => $this->build_pagination_data($page, $per_page, $total_quizzes)
            ), 200);
        } catch (Exception $e) {
            return $this->handle_error($e, __('Error loading quiz statistics data', 'learndash-interactive-training'));
        }
    }

    private function get_paginated_users($page, $per_page) {
        $cache_key = sprintf('paginated_users_%d_%d', $page, $per_page);
        $cached = wp_cache_get($cache_key, self::$cache_group);
        
        if (false !== $cached) {
            return $cached;
        }
        
        $user_query = new WP_User_Query(array(
            'fields' => 'ids',
            'number' => $per_page,
            'offset' => ($page - 1) * $per_page,
            'orderby' => 'display_name',
            'order' => 'ASC',
            'count_total' => true
        ));
        
        $result = array(
            'ids' => $user_query->get_results(),
            'total' => $user_query->get_total()
        );
        
        wp_cache_set($cache_key, $result, self::$cache_group, self::$cache_duration);
        
        return $result;
    }

    private function build_pagination_data($current_page, $per_page, $total_items) {
        $total_pages = ceil($total_items / $per_page);
        
        return array(
            'current_page' => $current_page,
            'per_page' => $per_page,
            'total_items' => $total_items,
            'total_pages' => $total_pages,
            'has_prev' => $current_page > 1,
            'has_next' => $current_page < $total_pages
        );
    }

    private function render_courses_statistics_table($course_ids, $tag_filter = array(), $courses = array()) {
        if (empty($course_ids)) {
            return '<tr><td colspan="4" class="text-center">' . esc_html__('No course data found.', 'learndash-interactive-training') . '</td></tr>';
        }

        $cache_key = 'course_stats_' . md5(serialize($course_ids) . serialize($tag_filter));
        $cached = wp_cache_get($cache_key, self::$cache_group);
        
        if (false !== $cached) {
            return $cached;
        }
        
        $courses_by_id = array_column($courses, null, 'id');
        $post_ids = array_filter($course_ids, function($id) use ($courses_by_id) {
            return isset($courses_by_id[$id]);
        });
        
        if (empty($post_ids)) {
            return '<tr><td colspan="4" class="text-center">' . esc_html__('No course data found.', 'learndash-interactive-training') . '</td></tr>';
        }
        
        $posts = $this->get_posts_bulk($post_ids);
        $statistics_data = array();
        
        foreach ($course_ids as $course_id) {
            if (!isset($courses_by_id[$course_id]) || !isset($posts[$course_id])) {
                continue;
            }
            
            $course = $courses_by_id[$course_id];
            $course_post = $posts[$course_id];
            
            $course_stats = $this->calculate_course_statistics_fast($course_id, $course, $tag_filter);
            $avatars_html = $this->render_attempted_user_avatars($course_stats['attempted_user_ids'], $course_stats['user_scores']);

            $statistics_data[] = array(
                'course_id' => $course_id,
                'course_name' => $course_post->post_title,
                'total_road_trainings' => $course_stats['total_trainings'],
                'average_score' => $course_stats['average_score'],
                'attempted_users' => $avatars_html
            );
        }
        
        $html = $this->build_course_statistics_html($statistics_data);
        
        wp_cache_set($cache_key, $html, self::$cache_group, self::$cache_duration);
        
        return $html;
    }

    private function get_posts_bulk($post_ids) {
        global $wpdb;
        
        if (empty($post_ids)) {
            return array();
        }
        
        $placeholders = implode(',', array_fill(0, count($post_ids), '%d'));
        $query = $wpdb->prepare(
            "SELECT ID, post_title FROM {$wpdb->posts} WHERE ID IN ($placeholders)",
            $post_ids
        );
        
        $results = $wpdb->get_results($query);
        $posts = array();
        
        foreach ($results as $post) {
            $posts[$post->ID] = $post;
        }
        
        return $posts;
    }

    private function calculate_course_statistics_fast($course_id, $course_data, $tag_filter) {
        $cache_key = 'course_stats_fast_' . $course_id . '_' . md5(serialize($tag_filter));
        $cached = wp_cache_get($cache_key, self::$cache_group);
        if ($cached !== false) return $cached;

        $quizzes = isset($course_data['quizzes']) ? $course_data['quizzes'] : [];
        $total_trainings = count($quizzes);
        
        if ($total_trainings === 0) {
            $result = [
                'total_trainings' => 0,
                'average_score' => 0,
                'attempted_users_count' => 0,
                'attempted_user_ids' => [],
                'user_scores' => []
            ];
            wp_cache_set($cache_key, $result, self::$cache_group, self::$cache_duration);
            return $result;
        }

        $quiz_ids = array_column($quizzes, 'id');
        $activity_data = $this->get_course_user_activity($quiz_ids);

        if (empty($activity_data)) {
            $result = [
                'total_trainings' => $total_trainings,
                'average_score' => 0,
                'attempted_users_count' => 0,
                'attempted_user_ids' => [],
                'user_scores' => []
            ];
            wp_cache_set($cache_key, $result, self::$cache_group, self::$cache_duration);
            return $result;
        }

        $user_scores = [];
        $quiz_data_cache = [];
        
        foreach ($activity_data as $row) {
            $user_id = (int) $row->user_id;
            $quiz_id = (int) $row->post_id;
            
            $cache_key_quiz = $quiz_id . '_' . $user_id;
            
            if (!isset($quiz_data_cache[$cache_key_quiz])) {
                $quiz_data = new LD_Extender_Quiz_Data($quiz_id, $user_id);
                $quiz_data_cache[$cache_key_quiz] = $quiz_data->ld_interactive_get_quiz_statistics_display_data();
            }
            
            $quiz_stats = $quiz_data_cache[$cache_key_quiz];

            if (isset($quiz_stats['userScoreNumeric']) && is_numeric($quiz_stats['userScoreNumeric'])) {
                if (!isset($user_scores[$user_id])) $user_scores[$user_id] = [];
                $user_scores[$user_id][] = (float) $quiz_stats['userScoreNumeric'];
            }
        }

        $all_scores = $user_scores ? array_merge(...array_values($user_scores)) : [];
        $average_score = $all_scores ? round(array_sum($all_scores) / count($all_scores)) : 0;

        $result = [
            'total_trainings' => $total_trainings,
            'average_score' => $average_score,
            'attempted_users_count' => count($user_scores),
            'attempted_user_ids' => array_keys($user_scores),
            'user_scores' => $user_scores
        ];

        wp_cache_set($cache_key, $result, self::$cache_group, self::$cache_duration);
        return $result;
    }

    private function get_course_user_activity($quiz_ids) {
        global $wpdb;

        if (empty($quiz_ids)) return [];

        $cache_key = 'course_activity_' . md5(serialize($quiz_ids));
        $cached = wp_cache_get($cache_key, self::$cache_group);
        
        if (false !== $cached) {
            return $cached;
        }

        $activity_table = $wpdb->prefix . 'learndash_user_activity';
        $activity_meta_table = $wpdb->prefix . 'learndash_user_activity_meta';
        $placeholders = implode(',', array_fill(0, count($quiz_ids), '%d'));

        $query = $wpdb->prepare("
            SELECT a.user_id, a.post_id,
                MAX(CASE WHEN am.activity_meta_key = 'statistic_ref_id' THEN am.activity_meta_value END) as statistic_ref_id
            FROM {$activity_table} a
            INNER JOIN {$activity_meta_table} am ON a.activity_id = am.activity_id
            WHERE a.post_id IN ({$placeholders})
            AND a.activity_type = 'quiz'
            AND am.activity_meta_key = 'statistic_ref_id'
            GROUP BY a.user_id, a.post_id
            HAVING statistic_ref_id IS NOT NULL AND statistic_ref_id != 0
        ", $quiz_ids);

        $results = $wpdb->get_results($query);
        
        wp_cache_set($cache_key, $results, self::$cache_group, self::$cache_duration);
        
        return $results;
    }

    private function render_attempted_user_avatars($user_ids, $user_scores = []) {
        if (empty($user_ids)) {
            return '';
        }
        
        $cache_key = 'user_avatars_' . md5(serialize($user_ids) . serialize($user_scores));
        $cached = wp_cache_get($cache_key, self::$cache_group);
        
        if (false !== $cached) {
            return $cached;
        }
        
        $users_data = $this->get_users_data_bulk($user_ids);
        
        $avatars_html = '';
        $max_per_line = 7;
        $total_users = count($user_ids);

        foreach ($user_ids as $index => $user_id) {
            if (!isset($users_data[$user_id])) continue;
            
            $user_info = $users_data[$user_id];
            $first_name = trim($user_info->first_name);
            $last_name = trim($user_info->last_name);
            $name = trim($first_name . ' ' . $last_name);
            $initials = mb_substr($first_name, 0, 1, 'UTF-8') . mb_substr($last_name, 0, 1, 'UTF-8');

            $average = isset($user_scores[$user_id]) && !empty($user_scores[$user_id])
                ? round(array_sum($user_scores[$user_id]) / count($user_scores[$user_id]))
                : 0;

            $tooltip = htmlspecialchars($name . ' - ' . $average, ENT_QUOTES, 'UTF-8');

            $avatars_html .= "<div class='user-avatar-tooltip' style='display:inline-block;position:relative;margin:2px;vertical-align:middle;cursor:pointer'>
                <div style='width:24px;height:24px;border-radius:50%;background:#888;color:#fff;font-size:12px;line-height:24px;text-align:center;font-weight:bold'>{$initials}</div>
                <span class='user-tooltip' style='visibility:hidden;opacity:0;position:absolute;bottom:125%;left:50%;transform:translateX(-50%);background:#222;color:#fff;padding:2px 6px;border-radius:4px;white-space:nowrap;font-size:11px;transition:opacity 0.2s;z-index:1000'>{$tooltip}</span>
            </div>";

            if (($index + 1) % $max_per_line === 0 && ($index + 1) < $total_users) {
                $avatars_html .= '<br>';
            }
        }

        wp_cache_set($cache_key, $avatars_html, self::$cache_group, self::$cache_duration);
        
        return $avatars_html;
    }

    private function get_users_data_bulk($user_ids) {
        global $wpdb;
        
        if (empty($user_ids)) {
            return array();
        }
        
        $cache_key = 'users_data_bulk_' . md5(serialize($user_ids));
        $cached = wp_cache_get($cache_key, self::$cache_group);
        
        if (false !== $cached) {
            return $cached;
        }
        
        $placeholders = implode(',', array_fill(0, count($user_ids), '%d'));
        $query = $wpdb->prepare(
            "SELECT u.ID, u.display_name, 
                    MAX(CASE WHEN um.meta_key = 'first_name' THEN um.meta_value END) as first_name,
                    MAX(CASE WHEN um.meta_key = 'last_name' THEN um.meta_value END) as last_name
             FROM {$wpdb->users} u
             LEFT JOIN {$wpdb->usermeta} um ON u.ID = um.user_id AND um.meta_key IN ('first_name', 'last_name')
             WHERE u.ID IN ($placeholders)
             GROUP BY u.ID",
            $user_ids
        );
        
        $results = $wpdb->get_results($query);
        $users_data = array();
        
        foreach ($results as $user) {
            $users_data[$user->ID] = $user;
        }
        
        wp_cache_set($cache_key, $users_data, self::$cache_group, self::$cache_duration);
        
        return $users_data;
    }

    private function build_course_statistics_html($statistics_data) {
        if (empty($statistics_data)) {
            return '<tr><td colspan="6" class="text-center">' . esc_html__('No course data found.', 'learndash-interactive-training') . '</td></tr>';
        }

        $html = '';
        foreach ($statistics_data as $data) {
            $html .= '<tr>';
            $html .= '<td>' . esc_html($data['course_name']) . '</td>';
            $html .= '<td>' . absint($data['total_road_trainings']) . '</td>';
            $html .= '<td>' . floatval($data['average_score']) . '</td>';
            $html .= '<td class="text-center">' . $data['attempted_users'] . '</td>';
            $html .= '</tr>';
        }

        return $html;
    }

    private function render_quizzes_statistics_table($quiz_ids, $tag_filter = array(), $quizzes = array(), $chapter_type = '') {
        if (empty($quiz_ids)) {
            return '<tr><td colspan="6" class="text-center">' . esc_html__('No quiz data found.', 'learndash-interactive-training') . '</td></tr>';
        }

        $cache_key = 'quiz_stats_' . md5(serialize($quiz_ids) . serialize($tag_filter));
        $cached = wp_cache_get($cache_key, self::$cache_group);
        
        if (false !== $cached) {
            return $cached;
        }
        
        $quizzes_by_id = array_column($quizzes, null, 'id');
        $statistics_data = array();
        
        foreach ($quiz_ids as $quiz_id) {
            if (!isset($quizzes_by_id[$quiz_id])) {
                continue;
            }
            
            $quiz = $quizzes_by_id[$quiz_id];
            $quiz_stats = $this->calculate_quiz_statistics($quiz_id, $tag_filter);
            
            $avatars_html = $this->render_attempted_user_avatars(
                $quiz_stats['attempted_user_ids'], 
                $quiz_stats['user_scores']
            );

            $statistics_data[] = array(
                'quiz_id' => $quiz_id,
                'quiz_name' => $quiz['title'],
                'total_questions' => $quiz_stats['total_questions'],
                'average_score' => $quiz_stats['average_score'],
                'user_count' => $quiz_stats['user_count'],
                'average_time' => $quiz_stats['average_time'],
                'attempted_users' => $avatars_html
            );
        }
        
        $html = $this->build_quiz_statistics_html($statistics_data, $chapter_type);
        
        wp_cache_set($cache_key, $html, self::$cache_group, self::$cache_duration);
        
        return $html;
    }

    private function calculate_quiz_statistics($quiz_id, $tag_filter) {
        global $wpdb;
        
        $cache_key = 'quiz_stats_' . $quiz_id . '_' . md5(serialize($tag_filter));
        $cached = wp_cache_get($cache_key, self::$cache_group);
        if ($cached !== false) return $cached;
        
        $activity_table = $wpdb->prefix . 'learndash_user_activity';
        $activity_meta_table = $wpdb->prefix . 'learndash_user_activity_meta';
        
        $query = $wpdb->prepare("
            SELECT a.user_id,
                MAX(CASE WHEN am.activity_meta_key = 'statistic_ref_id' THEN am.activity_meta_value END) as statistic_ref_id
            FROM {$activity_table} a
            INNER JOIN {$activity_meta_table} am ON a.activity_id = am.activity_id
            WHERE a.post_id = %d
            AND a.activity_type = 'quiz'
            AND am.activity_meta_key = 'statistic_ref_id'
            GROUP BY a.user_id
            HAVING statistic_ref_id IS NOT NULL AND statistic_ref_id != 0
            LIMIT 100
        ", $quiz_id);
        
        $results = $wpdb->get_results($query);
        
        $scores = [];
        $times = [];
        $user_scores = [];
        $user_ids = [];
        $user_count = count($results);
        
        foreach ($results as $row) {
            $user_id = (int) $row->user_id;
            $statistic_ref_id = (int) $row->statistic_ref_id;
            
            if (!$statistic_ref_id) continue;

            $quiz_data = new LD_Extender_Quiz_Data($quiz_id, $user_id);
            $quiz_stats = $quiz_data->ld_interactive_get_quiz_statistics_display_data();

            if (isset($quiz_stats['userScoreNumeric']) && is_numeric($quiz_stats['userScoreNumeric'])) {
                $score = (float) $quiz_stats['userScoreNumeric'];
                $scores[] = $score;
                
                if (!isset($user_scores[$user_id])) {
                    $user_scores[$user_id] = [];
                    $user_ids[] = $user_id;
                }
                $user_scores[$user_id][] = $score;
            }

            $average_time = $quiz_data->averageTimePerQuestion($statistic_ref_id);
            if ($average_time !== null && is_numeric($average_time)) {
                $times[] = (float) $average_time;
            }
        }
        
        $average_score = $scores ? round(array_sum($scores) / count($scores)) : 0;
        $average_time_seconds = $times ? round(array_sum($times) / count($times)) : 0;
        $formatted_time = sprintf('%d:%02d', floor($average_time_seconds / 60), $average_time_seconds % 60);
        
        $total_questions = LD_Extender_Data::get_quiz_total_questions($quiz_id);
        
        $result = [
            'total_questions' => $total_questions,
            'average_score' => $average_score,
            'user_count' => $user_count,
            'average_time' => $formatted_time,
            'attempted_user_ids' => $user_ids,
            'user_scores' => $user_scores
        ];
        
        wp_cache_set($cache_key, $result, self::$cache_group, self::$cache_duration);
        return $result;
    }

    private function build_quiz_statistics_html($statistics_data, $current_tab = '') {
        $colspan = ($current_tab === 'true_false') ? 5 : 6;
        
        if (empty($statistics_data)) {
            return '<tr><td colspan="' . $colspan . '" class="text-center">' . esc_html__('No quiz data found.', 'learndash-interactive-training') . '</td></tr>';
        }
        
        $html = '';
        foreach ($statistics_data as $data) {
            $html .= '<tr>';
            $html .= '<td>' . esc_html($data['quiz_name']) . '</td>';
            $html .= '<td>' . absint($data['total_questions']) . '</td>';
            $html .= '<td>' . floatval($data['average_score']) . '</td>';
            $html .= '<td>' . absint($data['user_count']) . '</td>';
            if ($current_tab !== 'true_false') {
                $html .= '<td>' . esc_html($data['average_time']) . '</td>';
            }
            $html .= '<td class="text-center">' . $data['attempted_users'] . '</td>';
            $html .= '</tr>';
        }
        
        return $html;
    }

    private function render_users_statistics_table($user_ids, $chapter_type = '') {
        if (empty($user_ids)) {
            return '<tr><td colspan="6" class="text-center">' . esc_html__('No data found.', 'learndash-interactive-training') . '</td></tr>';
        }

        $cache_key = 'user_stats_' . md5(serialize($user_ids) . $chapter_type);
        $cached = wp_cache_get($cache_key, self::$cache_group);
        
        if (false !== $cached) {
            return $cached;
        }
        
        $tag_filter = self::get_tag_filter_by_type($chapter_type);
        $users = $this->get_users_by_ids($user_ids);
        $statistics_data = array();
        
        foreach ($users as $user) {
            $user_stats = $this->calculate_user_statistics($user->ID, $tag_filter, $chapter_type);
            $statistics_data[] = array_merge(array(
                'user_id' => $user->ID,
                'display_name' => $user->display_name
            ), $user_stats);
        }
        
        $html = $this->build_user_statistics_html($statistics_data, $chapter_type);
        
        wp_cache_set($cache_key, $html, self::$cache_group, self::$cache_duration);
        
        return $html;
    }

    private function get_users_by_ids($user_ids) {
        global $wpdb;
        
        if (empty($user_ids)) {
            return array();
        }
        
        $placeholders = implode(',', array_fill(0, count($user_ids), '%d'));
        $query = $wpdb->prepare(
            "SELECT ID, display_name FROM {$wpdb->users} WHERE ID IN ($placeholders) ORDER BY display_name ASC",
            $user_ids
        );
        
        return $wpdb->get_results($query);
    }

    private function calculate_user_statistics($user_id, $tag_filter, $chapter_type) {
        $cache_key = 'user_calc_stats_' . $user_id . '_' . md5(serialize($tag_filter) . $chapter_type);
        $cached = wp_cache_get($cache_key, self::$cache_group);
        
        if (false !== $cached) {
            return $cached;
        }
        
        $is_type = ($chapter_type === 'true_false') ? 'true_false' : '';
        $user_courses = LD_Extender_Data::get_user_courses($tag_filter, '', $is_type, $user_id);
        
        $metrics = array(
            'total_quizzes' => 0,
            'total_score' => 0,
            'total_possible' => 0,
            'total_time' => 0,
            'quiz_count_with_time' => 0,
            'total_grade' => 0,
            'mental_resilience_scores' => array(),
            'courses' => $user_courses
        );
        
        $quiz_data_cache = array();
        
        foreach ($user_courses as $course) {
            if (empty($course['quizzes'])) {
                continue;
            }
            
            foreach ($course['quizzes'] as $quiz) {
                $this->process_quiz_metrics($quiz, $user_id, $metrics, $quiz_data_cache);
            }
        }
        
        $result = $this->compile_user_statistics($metrics, $chapter_type);
        
        wp_cache_set($cache_key, $result, self::$cache_group, self::$cache_duration);
        
        return $result;
    }

    private function process_quiz_metrics($quiz, $user_id, &$metrics, &$quiz_data_cache) {
        $status = $quiz['status'];
        
        if (!isset($status['score'], $status['total_points'])) {
            return;
        }
        
        $metrics['total_quizzes']++;
        $metrics['total_score'] += $status['score'];
        $metrics['total_possible'] += $status['total_points'];
        
        $cache_key = $quiz['id'] . '_' . $user_id;
        
        if (!isset($quiz_data_cache[$cache_key])) {
            $quiz_data = new LD_Extender_Quiz_Data($quiz['id'], $user_id);
            $quiz_data_cache[$cache_key] = array(
                'stats' => $quiz_data->ld_interactive_get_quiz_statistics_display_data(),
                'statistic_ref_id' => $quiz_data->get_statistic_ref_id(),
                'quiz_data_obj' => $quiz_data
            );
        }
        
        $cached_data = $quiz_data_cache[$cache_key];
        $quiz_stats = $cached_data['stats'];
        
        if (isset($quiz_stats['userScoreNumeric']) && is_numeric($quiz_stats['userScoreNumeric'])) {
            $metrics['total_grade'] += (float) $quiz_stats['userScoreNumeric'];
        }
        
        $statistic_ref_id = $cached_data['statistic_ref_id'];
        if (!$statistic_ref_id) {
            return;
        }
        
        $average_time = $cached_data['quiz_data_obj']->averageTimePerQuestion($statistic_ref_id);
        if ($average_time !== null) {
            $metrics['total_time'] += $average_time;
            $metrics['quiz_count_with_time']++;
        }
        
        $mental_resilience = $cached_data['quiz_data_obj']->calculate_mental_resilience_metric();
        if (isset($mental_resilience['normalized_score']) && is_numeric($mental_resilience['normalized_score'])) {
            $metrics['mental_resilience_scores'][] = $mental_resilience['normalized_score'];
        }
    }

    private function compile_user_statistics($metrics, $current_tab = '') {
        $average_grade = $metrics['total_quizzes'] > 0 ? round($metrics['total_grade'] / $metrics['total_quizzes']) : 0;
        $average_time_seconds = $metrics['quiz_count_with_time'] > 0 ? round($metrics['total_time'] / $metrics['quiz_count_with_time']) : 0;
        $formatted_time = sprintf('%d:%02d', floor($average_time_seconds / 60), $average_time_seconds % 60);
        
        $result = array(
            'total_quizzes' => $metrics['total_quizzes'],
            'average_grade' => $average_grade,
            'courses' => $metrics['courses']
        );
        
        if ($current_tab !== 'true_false') {
            $resilience_data = $this->calculate_mental_resilience_display($metrics['mental_resilience_scores']);
            $result['mental_resilience'] = $resilience_data['display'];
            $result['mental_resilience_class'] = $resilience_data['class'];
            $result['average_time'] = $formatted_time;
        }
        
        return $result;
    }

    private function calculate_mental_resilience_display($scores) {
        if (empty($scores)) {
            return array('display' => 'N/A', 'class' => '');
        }
        
        $avg_score = array_sum($scores) / count($scores);
        
        if ($avg_score >= 0.8) {
            return array('display' => 'גבוה 🟢', 'class' => 'ld-resilience-high');
        } elseif ($avg_score >= 0.4) {
            return array('display' => 'בינוני 🟡', 'class' => 'ld-resilience-medium');
        }
        
        return array('display' => 'נמוך 🔴', 'class' => 'ld-resilience-low');
    }

    private function build_user_statistics_html($statistics_data, $current_tab = '') {
        $colspan = ($current_tab === 'true_false') ? 4 : 6;
        
        if (empty($statistics_data)) {
            return '<tr><td colspan="' . $colspan . '" class="text-center">' . esc_html__('No data found.', 'learndash-interactive-training') . '</td></tr>';
        }
        
        $html = '';
        foreach ($statistics_data as $data) {
            $html .= $this->build_user_row($data, $current_tab);
            $html .= $this->build_user_detail_row($data);
        }
        
        return $html;
    }

    private function build_user_row($data, $current_tab = '') {
        if ($current_tab === 'true_false') {
            return sprintf(
                '<tr class="ld-expandable-row" data-user-id="%d">
                    <td>%s</td>
                    <td>%d</td>
                    <td>%d</td>
                    <td><button class="ld-expand-btn button">▼</button></td>
                </tr>',
                absint($data['user_id']),
                esc_html($data['display_name']),
                absint($data['total_quizzes']),
                absint($data['average_grade'])
            );
        }
        
        return sprintf(
            '<tr class="ld-expandable-row" data-user-id="%d">
                <td>%s</td>
                <td>%d</td>
                <td>%d</td>
                <td>%s</td>
                <td><span class="%s">%s</span></td>
                <td><button class="ld-expand-btn button">▼</button></td>
            </tr>',
            absint($data['user_id']),
            esc_html($data['display_name']),
            absint($data['total_quizzes']),
            absint($data['average_grade']),
            esc_html($data['average_time']),
            esc_attr($data['mental_resilience_class']),
            esc_html($data['mental_resilience'])
        );
    }

    private function build_user_detail_row($data) {
        $detail_content = $this->build_course_progress_content($data['courses']);
        
        return sprintf(
            '<tr class="ld-detail-row" style="display: none;">
                <td colspan="6">
                    <div class="ld-detail-content">%s</div>
                </td>
            </tr>',
            $detail_content
        );
    }

    private function build_course_progress_content($courses) {
        if (empty($courses)) {
            return '<div class="ld-detail-section"><p>No course data available.</p></div>';
        }
        
        $html = '<div class="ld-detail-section"><h4>Course Progress</h4><ul>';
        
        foreach ($courses as $course) {
            $progress = $this->calculate_course_progress($course);
            $html .= sprintf(
                '<li>%s - %d%% (%d/%d completed)</li>',
                esc_html($course['title']),
                absint($progress['percentage']),
                absint($progress['completed']),
                absint($progress['total'])
            );
        }
        
        $html .= '</ul></div>';
        
        return $html;
    }

    private function calculate_course_progress($course) {
        $total = count($course['quizzes']);
        $completed = 0;
        $score = 0;
        $possible = 0;
        
        foreach ($course['quizzes'] as $quiz) {
            $status = $quiz['status'];
            if (is_array($status) && isset($status['status']) && $status['status'] === 'completed') {
                $completed++;
                if (isset($status['score'], $status['total_points'])) {
                    $score += $status['score'];
                    $possible += $status['total_points'];
                }
            }
        }
        
        return array(
            'total' => $total,
            'completed' => $completed,
            'percentage' => $possible > 0 ? round(($score / $possible) * 100) : 0
        );
    }

    public function get_users_html(WP_REST_Request $request) {
        try {
            $cache_key = 'all_users_html';
            $cached = wp_cache_get($cache_key, self::$cache_group);
            
            if (false !== $cached) {
                return new WP_REST_Response(array(
                    'success' => true,
                    'html' => $cached
                ), 200);
            }
            
            $html = $this->render_all_users_html();
            wp_cache_set($cache_key, $html, self::$cache_group, self::$cache_duration);
            
            return new WP_REST_Response(array(
                'success' => true,
                'html' => $html
            ), 200);
        } catch (Exception $e) {
            return $this->handle_error($e, __('Error loading users data', 'learndash-interactive-training'));
        }
    }

    public function get_courses_html(WP_REST_Request $request) {
        try {
            $type = sanitize_text_field($request->get_param('type'));
            $cache_key = 'all_courses_html_' . $type;
            $cached = wp_cache_get($cache_key, self::$cache_group);
            
            if (false !== $cached) {
                return new WP_REST_Response(array(
                    'success' => true,
                    'html' => $cached
                ), 200);
            }
            
            $html = $this->render_all_courses_html($type);
            wp_cache_set($cache_key, $html, self::$cache_group, self::$cache_duration);
            
            return new WP_REST_Response(array(
                'success' => true,
                'html' => $html
            ), 200);
        } catch (Exception $e) {
            return $this->handle_error($e, __('Error loading courses data', 'learndash-interactive-training'));
        }
    }

    public function get_quizzes_html(WP_REST_Request $request) {
        try {
            $type = sanitize_text_field($request->get_param('type'));
            $cache_key = 'all_quizzes_html_' . $type;
            $cached = wp_cache_get($cache_key, self::$cache_group);
            
            if (false !== $cached) {
                return new WP_REST_Response(array(
                    'success' => true,
                    'html' => $cached
                ), 200);
            }
            
            $html = $this->render_all_quiz_html($type);
            wp_cache_set($cache_key, $html, self::$cache_group, self::$cache_duration);
            
            return new WP_REST_Response(array(
                'success' => true,
                'html' => $html
            ), 200);
        } catch (Exception $e) {
            return $this->handle_error($e, __('Error loading quizzes data', 'learndash-interactive-training'));
        }
    }

    public function render_all_users_html() {
        $user_query = new WP_User_Query(array(
            'fields' => array('ID', 'display_name'),
            'number' => -1,
            'orderby' => 'display_name',
            'order' => 'ASC'
        ));
        
        $users = $user_query->get_results();
        
        if (empty($users)) {
            return sprintf(
                '<div class="ld-no-options">%s</div>',
                esc_html__('No users found.', 'learndash-interactive-training')
            );
        }
        
        return $this->build_checkbox_options($users, 'ID', 'display_name');
    }

    public static function get_tag_filter_by_type($type) {
        $filters = array(
            'essential-chapter' => array('מהותי', 'פרק הדין המהותי', 'הכל'),
            'discussion-chapter' => array('דיוני', 'פרק הדין הדיוני', 'הכל'),
            'exam-essential-chapter' => array('מהותי', 'פרק הדין המהותי', 'הכל'),
            'exam-discussion-chapter' => array('דיוני', 'פרק הדין הדיוני', 'הכל'),
            'legal-drafting' => array('assignment'),
            'exam' => array(),
            'true_false' => array()
        );
        
        return isset($filters[$type]) ? $filters[$type] : array();
    }

    private function get_all_user_courses($tag_filter, $type, $is_type = '') {
        $transient_key = 'ld_all_courses_' . md5($type . serialize($tag_filter));
        $cached = get_transient($transient_key);
        
        if (false !== $cached) {
            return $cached;
        }
        
        $user_ids = $this->get_all_user_ids();
        
        if (empty($user_ids)) {
            return array();
        }
        
        $all_courses = array();
        $seen_courses = array();
        
        $user_ids = array_slice($user_ids, 0, 50);
        
        foreach ($user_ids as $user_id) {
            $user_courses = ($type === 'true_false')
                ? LD_Extender_Data::get_user_courses($tag_filter, '', 'true_false', $user_id)
                : LD_Extender_Data::get_user_courses($tag_filter, '', $is_type, $user_id);
            
            foreach ($user_courses as $course) {
                $course_id = $course['id'];
                if (!isset($seen_courses[$course_id])) {
                    $seen_courses[$course_id] = true;
                    $all_courses[] = $course;
                }
            }
        }
        
        usort($all_courses, function($a, $b) {
            return strcmp($a['title'], $b['title']);
        });
        
        set_transient($transient_key, $all_courses, self::$cache_duration);
        
        return $all_courses;
    }

    private function get_all_user_ids() {
        $cache_key = 'all_user_ids';
        $cached = wp_cache_get($cache_key, self::$cache_group);
        
        if (false !== $cached) {
            return $cached;
        }
        
        $user_query = new WP_User_Query(array(
            'fields' => 'ids',
            'number' => 100,
            'orderby' => 'display_name',
            'order' => 'ASC'
        ));
        
        $user_ids = $user_query->get_results();
        
        wp_cache_set($cache_key, $user_ids, self::$cache_group, self::$cache_duration);
        
        return $user_ids;
    }

    public function render_all_courses_html($type = '') {
        $tag_filter = self::get_tag_filter_by_type($type);
        $courses = $this->get_all_user_courses($tag_filter, $type);
        
        if (empty($courses)) {
            return sprintf(
                '<div class="ld-no-options">%s</div>',
                esc_html__('No courses found.', 'learndash-interactive-training')
            );
        }
        
        return $this->build_checkbox_options($courses, 'id', 'title');
    }

    private function get_all_user_quizzes($tag_filter, $type, $is_type = '') {
        $cache_key = 'all_user_quizzes_' . md5($type . serialize($tag_filter));
        $cached = wp_cache_get($cache_key, self::$cache_group);
        
        if (false !== $cached) {
            return $cached;
        }
        
        $courses = $this->get_all_user_courses($tag_filter, $type, $is_type);
        
        $all_quizzes = array();
        $seen_quizzes = array();
        
        foreach ($courses as $course) {
            if (!isset($course['quizzes']) || !is_array($course['quizzes'])) {
                continue;
            }
            
            foreach ($course['quizzes'] as $quiz) {
                $quiz_id = $quiz['id'];
                if (!isset($seen_quizzes[$quiz_id])) {
                    $seen_quizzes[$quiz_id] = true;
                    $all_quizzes[] = $quiz;
                }
            }
        }
        
        usort($all_quizzes, function($a, $b) {
            return strcmp($a['title'], $b['title']);
        });
        
        wp_cache_set($cache_key, $all_quizzes, self::$cache_group, self::$cache_duration);
        
        return $all_quizzes;
    }

    public function render_all_quiz_html($type = '') {
        $tag_filter = self::get_tag_filter_by_type($type);
        $quizzes = $this->get_all_user_quizzes($tag_filter, $type);
        
        if (empty($quizzes)) {
            return sprintf(
                '<div class="ld-no-options">%s</div>',
                esc_html__('No quizzes found.', 'learndash-interactive-training')
            );
        }
        
        return $this->build_checkbox_options($quizzes, 'id', 'title');
    }

    private function build_checkbox_options($items, $id_key, $label_key) {
        $html = '';
        foreach ($items as $item) {
            $id = is_object($item) ? $item->$id_key : $item[$id_key];
            $label = is_object($item) ? $item->$label_key : $item[$label_key];
            
            $html .= sprintf(
                '<label class="ld-multi-select-option"><input type="checkbox" value="%d"> <span class="ld-option-label">%s</span></label>',
                absint($id),
                esc_html($label)
            );
        }
        
        return $html;
    }

    private function handle_error(Exception $e, $message) {        
        return new WP_REST_Response(array(
            'success' => false,
            'message' => $message,
            'code' => 'internal_error'
        ), 500);
    }

    public static function clear_cache() {
        global $wpdb;
        
        wp_cache_flush_group(self::$cache_group);
        
        $wpdb->query(
            "DELETE FROM {$wpdb->options}
            WHERE option_name LIKE '_transient_ld_%'
            OR option_name LIKE '_transient_timeout_ld_%'"
        );
    }
    
    public static function clear_quiz_cache() {
        global $wpdb;
        
        $wpdb->query(
            "DELETE FROM {$wpdb->options}
            WHERE option_name LIKE '%quiz_stats_%'"
        );
        
        wp_cache_flush_group(self::$cache_group);
    }
}