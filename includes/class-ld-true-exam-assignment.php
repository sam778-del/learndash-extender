<?php

class LD_True_Exam_Assignment {
    private $wpdb;
    private $user_id;
    private $assignment_table;
    private $answer_table;

    public function __construct($user_id = null) {
        global $wpdb;
        $this->wpdb = $wpdb;
        $this->user_id = $user_id ? $user_id : get_current_user_id();
        $this->assignment_table = $wpdb->prefix . 'ld_v1_true_exam_assignment';
        $this->answer_table = $wpdb->prefix . 'ld_v1_true_exam_assignment_answer';

        add_action('rest_api_init', array($this, 'register_rest_routes'));
    }

    public function register_rest_routes() {
        register_rest_route('ld-assignment/v1', '/user-assignments', array(
            'methods' => 'GET',
            'callback' => array($this, 'get_user_assignments_html'),
            'permission_callback' => array($this, 'can_user_access_assignments'),
            'args' => array(
                'filter' => array(
                    'validate_callback' => function($param) {
                        return in_array($param, array('all', 'solved', 'unsolved'));
                    },
                    'default' => 'all',
                    'required' => false
                )
            )
        ));

        register_rest_route('ld-assignment/v1', '/admin/assignments', array(
            'methods' => 'GET',
            'callback' => array($this, 'rest_get_all_assignments'),
            'permission_callback' => function() {
                return current_user_can('manage_options');
            }
        ));

        register_rest_route('ld-assignment/v1', '/admin/assignment/(?P<id>\d+)', array(
            'methods' => 'GET',
            'callback' => array($this, 'rest_get_assignment'),
            'permission_callback' => function() {
                return current_user_can('manage_options');
            }
        ));

        register_rest_route('ld-assignment/v1', '/admin/assignment', array(
            'methods' => 'POST',
            'callback' => array($this, 'rest_create_assignment'),
            'permission_callback' => function() {
                return current_user_can('manage_options');
            }
        ));

        register_rest_route('ld-assignment/v1', '/admin/assignment/(?P<id>\d+)', array(
            'methods' => 'PUT',
            'callback' => array($this, 'rest_update_assignment'),
            'permission_callback' => function() {
                return current_user_can('manage_options');
            }
        ));

        register_rest_route('ld-assignment/v1', '/admin/assignment/(?P<id>\d+)', array(
            'methods' => 'DELETE',
            'callback' => array($this, 'rest_delete_assignment'),
            'permission_callback' => function() {
                return current_user_can('manage_options');
            }
        ));

        register_rest_route('ld-assignment/v1', '/upload-feedback', array(
            'methods' => 'POST',
            'callback' => array($this, 'rest_upload_feedback_file'),
            'permission_callback' => array($this, 'can_user_access_assignments')
        ));

        register_rest_route('ld-assignment/v1', '/toggle-assignment-status', array(
            'methods' => 'POST',
            'callback' => array($this, 'rest_toggle_assignment_status'),
            'permission_callback' => array($this, 'can_user_access_assignments')
        ));
    }

    public function can_user_access_assignments() {
        return is_user_logged_in() && LD_WooCommerce_Integration::can_access_assignments();
    }

    public function rest_upload_feedback_file($request) {
        $answer_id = isset($_POST['answer_id']) ? intval($_POST['answer_id']) : 0;
        $assignment_id = isset($_POST['assignment_id']) ? intval($_POST['assignment_id']) : 0;
        
        if (empty($_FILES['file'])) {
            return new WP_REST_Response(array('success' => false, 'message' => 'לא נבחר קובץ'), 400);
        }
        
        $user_id = get_current_user_id();
        
        if ($answer_id > 0) {
            $answer = $this->wpdb->get_row(
                $this->wpdb->prepare("SELECT * FROM {$this->answer_table} WHERE id = %d AND user_id = %d", $answer_id, $user_id),
                ARRAY_A
            );
            if (!$answer) {
                return new WP_REST_Response(array('success' => false, 'message' => 'תשובה לא נמצאה'), 404);
            }
        }
        
        require_once(ABSPATH . 'wp-admin/includes/file.php');
        require_once(ABSPATH . 'wp-admin/includes/image.php');
        require_once(ABSPATH . 'wp-admin/includes/media.php');
        
        $uploaded = wp_handle_upload($_FILES['file'], array('test_form' => false));
        
        if (isset($uploaded['error'])) {
            return new WP_REST_Response(array('success' => false, 'message' => $uploaded['error']), 400);
        }
        
        $file_url = $uploaded['url'];
        
        if ($answer_id > 0) {
            $this->wpdb->update(
                $this->answer_table,
                array(
                    'file_path' => $file_url,
                    'feedback_status' => 'waiting'
                ),
                array('id' => $answer_id),
                array('%s', '%s'),
                array('%d')
            );
        } else {
            $this->wpdb->insert(
                $this->answer_table,
                array(
                    'assignment_id' => $assignment_id,
                    'user_id' => $user_id,
                    'file_path' => $file_url,
                    'status' => 'completed',
                    'feedback_status' => 'waiting',
                    'submitted_at' => current_time('mysql')
                ),
                array('%d', '%d', '%s', '%s', '%s', '%s')
            );
            $answer_id = $this->wpdb->insert_id;
        }
        
        return new WP_REST_Response(array(
            'success' => true, 
            'message' => 'הקובץ הועלה בהצלחה',
            'file_url' => $file_url,
            'answer_id' => $answer_id
        ), 200);
    }

    public function rest_toggle_assignment_status($request) {
        $assignment_id = isset($request['assignment_id']) ? intval($request['assignment_id']) : 0;
        $requested_status = isset($request['status']) ? sanitize_text_field($request['status']) : '';
        $user_id = get_current_user_id();

        if ($assignment_id <= 0) {
            return new WP_REST_Response(array(
                'success' => false,
                'message' => 'מזהה מטלה לא תקין'
            ), 400);
        }

        if (!empty($requested_status) && !in_array($requested_status, array('completed', 'pending'), true)) {
            return new WP_REST_Response(array(
                'success' => false,
                'message' => 'סטטוס לא תקין'
            ), 400);
        }

        $assignment = $this->get_assignment($assignment_id);
        if (!$assignment) {
            return new WP_REST_Response(array(
                'success' => false,
                'message' => 'מטלה לא נמצאה'
            ), 404);
        }

        $existing_answer = $this->get_assignment_answer_by_assignment($assignment_id, $user_id);
        $current_status = (!empty($existing_answer) && isset($existing_answer['status'])) ? $existing_answer['status'] : 'pending';
        $new_status = !empty($requested_status)
            ? $requested_status
            : (($current_status === 'completed') ? 'pending' : 'completed');

        $submitted_at = ($new_status === 'completed') ? current_time('mysql') : null;
        $result = false;
        $answer_id = !empty($existing_answer) ? intval($existing_answer['id']) : 0;

        if (!empty($existing_answer)) {
            $result = $this->update_assignment_answer($answer_id, array(
                'status' => $new_status,
                'submitted_at' => $submitted_at
            ));
        } elseif ($new_status === 'completed') {
            $result = $this->insert_assignment_answer(array(
                'assignment_id' => $assignment_id,
                'user_id' => $user_id,
                'course_id' => $this->extract_assignment_course_id($assignment),
                'status' => 'completed',
                'submitted_at' => $submitted_at
            ));
            $answer_id = $result ? intval($result) : 0;
        } else {
            // Nothing to persist when assignment remains pending and no row exists yet.
            $result = true;
        }

        if ($result === false) {
            return new WP_REST_Response(array(
                'success' => false,
                'message' => 'עדכון הסטטוס נכשל'
            ), 500);
        }

        return new WP_REST_Response(array(
            'success' => true,
            'assignment_id' => $assignment_id,
            'answer_id' => $answer_id,
            'status' => $new_status,
            'filter_status' => ($new_status === 'completed') ? 'solved' : 'unsolved'
        ), 200);
    }

    public function rest_get_all_assignments($request) {
        $assignments = $this->get_assignments();
        return new WP_REST_Response(array('success' => true, 'data' => $assignments), 200);
    }

    public function rest_get_assignment($request) {
        $id = intval($request['id']);
        $assignment = $this->get_assignment($id);
        if (!$assignment) {
            return new WP_REST_Response(array('success' => false, 'message' => 'Assignment not found'), 404);
        }
        return new WP_REST_Response(array('success' => true, 'data' => $assignment), 200);
    }

    public function rest_create_assignment($request) {
        $params = $request->get_json_params();
        $data = array(
            'assignment_name' => sanitize_text_field($params['assignment_name']),
            'total_question' => isset($params['total_question']) ? intval($params['total_question']) : 20,
            'course_id' => isset($params['course_id']) ? json_encode(array_map('intval', $params['course_id'])) : null,
            'file_path' => isset($params['file_path']) ? esc_url_raw($params['file_path']) : null,
            'file_path_solution' => isset($params['file_path_solution']) ? esc_url_raw($params['file_path_solution']) : null,
            'file_path_grade' => isset($params['file_path_grade']) ? esc_url_raw($params['file_path_grade']) : null
        );
        
        $id = $this->insert_assignment($data);
        if ($id) {
            return new WP_REST_Response(array('success' => true, 'id' => $id), 201);
        }
        return new WP_REST_Response(array('success' => false, 'message' => 'יצירת המטלה נכשלה'), 500);
    }

    public function rest_update_assignment($request) {
        $id = intval($request['id']);
        $params = $request->get_json_params();
        
        $data = array();
        if (isset($params['assignment_name'])) {
            $data['assignment_name'] = sanitize_text_field($params['assignment_name']);
        }
        if (isset($params['total_question'])) {
            $data['total_question'] = intval($params['total_question']);
        }
        if (array_key_exists('course_id', $params)) {
            $data['course_id'] = !empty($params['course_id']) ? json_encode(array_map('intval', $params['course_id'])) : null;
        }
        if (array_key_exists('file_path', $params)) {
            $data['file_path'] = !empty($params['file_path']) ? esc_url_raw($params['file_path']) : null;
        }
        if (array_key_exists('file_path_solution', $params)) {
            $data['file_path_solution'] = !empty($params['file_path_solution']) ? esc_url_raw($params['file_path_solution']) : null;
        }
        if (array_key_exists('file_path_grade', $params)) {
            $data['file_path_grade'] = !empty($params['file_path_grade']) ? esc_url_raw($params['file_path_grade']) : null;
        }
        
        $result = $this->update_assignment($id, $data);
        return new WP_REST_Response(array('success' => true), 200);
    }

    public function rest_delete_assignment($request) {
        $id = intval($request['id']);
        
        $answer_count = $this->wpdb->get_var(
            $this->wpdb->prepare("SELECT COUNT(*) FROM {$this->answer_table} WHERE assignment_id = %d", $id)
        );
        
        if ($answer_count > 0) {
            return new WP_REST_Response(array(
                'success' => false, 
                'message' => 'לא ניתן למחוק מטלה עם תשובות קיימות. נמצאו ' . $answer_count . ' תשובות.'
            ), 400);
        }
        
        $result = $this->delete_assignment($id);
        if ($result) {
            return new WP_REST_Response(array('success' => true), 200);
        }
        return new WP_REST_Response(array('success' => false, 'message' => 'מחיקת המטלה נכשלה'), 500);
    }

    public function get_assignments($course_ids = array()) {
        $sql = "SELECT * FROM {$this->assignment_table}";
        
        if (!empty($course_ids) && is_array($course_ids)) {
            $json_array = json_encode(array_map('intval', $course_ids));
            $sql .= $this->wpdb->prepare(" WHERE JSON_OVERLAPS(CAST(course_id AS JSON), CAST(%s AS JSON))", $json_array);
        }
        
        $sql .= " ORDER BY id ASC";
        
        return $this->wpdb->get_results($sql, ARRAY_A);
    }

    public function count_user_assignments($filter = 'all', $user_id = null) {
        $user_id = $user_id ? $user_id : $this->user_id;
        
        $sql = "SELECT COUNT(*) FROM {$this->assignment_table} a
            LEFT JOIN {$this->answer_table} ans ON a.id = ans.assignment_id AND ans.user_id = %d";
        
        $params = array($user_id);
        
        if ($filter === 'solved') {
            $sql .= " WHERE ans.status = 'completed'";
        } elseif ($filter === 'unsolved') {
            $sql .= " WHERE ans.status IS NULL OR ans.status = 'pending'";
        }
        
        return (int) $this->wpdb->get_var($this->wpdb->prepare($sql, $params));
    }

    public function get_user_assignments($filter = 'all', $course_ids = array(), $user_id = null, $page = 1, $per_page = 10) {
        $user_id = $user_id ? $user_id : $this->user_id;
        
        $sql = "SELECT 
                a.id as assignment_id,
                a.assignment_name,
                a.total_question,
                a.course_id as assignment_course_id,
                a.file_path as assignment_file_path,
                a.file_path_solution as assignment_solution_file_path,
                a.file_path_grade as assignment_grade_file_path,
                ans.id as answer_id,
                ans.file_path as user_file_path,
                ans.status,
                ans.course_id as answer_course_id,
                ans.feedback_status,
                ans.feedback_text,
                ans.score,
                ans.submitted_at
            FROM {$this->assignment_table} a
            LEFT JOIN {$this->answer_table} ans ON a.id = ans.assignment_id AND ans.user_id = %d";
        
        $params = array($user_id);
        
        if ($filter === 'solved') {
            $sql .= " WHERE ans.status = 'completed'";
        } elseif ($filter === 'unsolved') {
            $sql .= " WHERE ans.status IS NULL OR ans.status = 'pending'";
        }
        
        $sql .= " ORDER BY a.id ASC";
        
        $offset = ($page - 1) * $per_page;
        $sql .= $this->wpdb->prepare(" LIMIT %d OFFSET %d", $per_page, $offset);
        
        return $this->wpdb->get_results($this->wpdb->prepare($sql, $params), ARRAY_A);
    }

    public function get_user_assignments_html($request) {
        $filter = isset($request['filter']) ? sanitize_text_field($request['filter']) : 'all';
        $page = isset($request['page']) ? max(1, intval($request['page'])) : 1;
        $per_page = isset($request['per_page']) ? max(1, min(50, intval($request['per_page']))) : 10;
        $course_ids = isset($request['course_ids']) ? array_map('intval', explode(',', $request['course_ids'])) : array();
        
        $total = $this->count_user_assignments($filter);
        $total_pages = ceil($total / $per_page);
        
        $html = $this->render_assignments_table($filter, $course_ids, null, $page, $per_page);
        $pagination_html = $this->render_pagination($page, $total_pages);
        
        return new WP_REST_Response(array(
            'success' => true,
            'html' => $html,
            'pagination_html' => $pagination_html,
            'filter' => $filter,
            'page' => $page,
            'per_page' => $per_page,
            'total' => $total,
            'total_pages' => $total_pages
        ), 200);
    }

    public function render_pagination($current_page, $total_pages) {
        if ($total_pages <= 1) {
            return '';
        }
        
        $html = '';
        
        $prev_disabled = $current_page <= 1 ? ' disabled' : '';
        $html .= '<a href="#" class="table-pagination__arrow table-pagination__arrow--prev' . $prev_disabled . '" data-page="' . ($current_page - 1) . '">';
        $html .= '<svg width="8" height="14" viewBox="0 0 8 14" fill="none"><path d="M7 1L1 7L7 13" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>';
        $html .= '</a>';
        
        $start = max(1, $current_page - 2);
        $end = min($total_pages, $current_page + 2);
        
        if ($start > 1) {
            $html .= '<a href="#" class="table-pagination__number" data-page="1">1</a>';
            if ($start > 2) {
                $html .= '<span class="table-pagination__dots">...</span>';
            }
        }
        
        for ($i = $start; $i <= $end; $i++) {
            $active = $i === $current_page ? ' active' : '';
            $html .= '<a href="#" class="table-pagination__number' . $active . '" data-page="' . $i . '">' . $i . '</a>';
        }
        
        if ($end < $total_pages) {
            if ($end < $total_pages - 1) {
                $html .= '<span class="table-pagination__dots">...</span>';
            }
            $html .= '<a href="#" class="table-pagination__number" data-page="' . $total_pages . '">' . $total_pages . '</a>';
        }
        
        $next_disabled = $current_page >= $total_pages ? ' disabled' : '';
        $html .= '<a href="#" class="table-pagination__arrow table-pagination__arrow--next' . $next_disabled . '" data-page="' . ($current_page + 1) . '">';
        $html .= '<svg width="8" height="14" viewBox="0 0 8 14" fill="none"><path d="M1 1L7 7L1 13" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>';
        $html .= '</a>';
        
        return $html;
    }

    public function render_assignments_table($filter = 'all', $course_ids = array(), $user_id = null, $page = 1, $per_page = 10) {
        $assignments = $this->get_user_assignments($filter, $course_ids, $user_id, $page, $per_page);
        
        if (empty($assignments)) {
            return '<tr><td colspan="4" class="text-center"><p>לא נמצאו מטלות</p></td></tr>';
        }
        
        $html = '';
        
        foreach ($assignments as $assignment) {
            $status = isset($assignment['status']) ? $assignment['status'] : null;
            $is_completed = ($status === 'completed');
            $status_class = $is_completed ? 'active' : '';
            
            $assignment_name = isset($assignment['assignment_name']) ? $assignment['assignment_name'] : '';
            $assignment_id = isset($assignment['assignment_id']) ? $assignment['assignment_id'] : '';
            $assignment_file = isset($assignment['assignment_file_path']) ? $assignment['assignment_file_path'] : '';
            $solution_file = isset($assignment['assignment_solution_file_path']) ? $assignment['assignment_solution_file_path'] : '';
            $grade_file = isset($assignment['assignment_grade_file_path']) ? $assignment['assignment_grade_file_path'] : '';
            $answer_id = isset($assignment['answer_id']) ? $assignment['answer_id'] : '';
            
            $answer_course_id = isset($assignment['answer_course_id']) ? $assignment['answer_course_id'] : '';
            $course_title = '';
            if (!empty($answer_course_id)) {
                $course = get_post($answer_course_id);
                $course_title = $course ? $course->post_title : '';
            }
            
            $assignment_name_link = !empty($assignment_file) ? $assignment_file : '';
            $solution_link = !empty($solution_file) ? $solution_file : '';
            $scored_link = !empty($grade_file) ? $grade_file : '';
            
            $html .= '<tr data-assignment-id="' . esc_attr($assignment_id) . '" data-answer-id="' . esc_attr($answer_id) . '" data-course-id="' . esc_attr($answer_course_id) . '" data-course-title="' . esc_attr($course_title) . '" data-assignment-name="' . esc_attr($assignment_name) . '" data-status="' . ($is_completed ? 'solved' : 'unsolved') . '">';
            $html .= '<td class="dashboard_border01"><span class="status_icon status_icon_toggle ' . $status_class . '" role="button" tabindex="0" aria-label="סימון סטטוס מטלה"><i class="far fa-check"></i></span></td>';
            if (!empty($assignment_name_link)) {
                $html .= '<td><p><a href="' . esc_url($assignment_name_link) . '" target="_blank" rel="noopener noreferrer">' . esc_html($assignment_name) . '</a></p></td>';
            } else {
                $html .= '<td><p>' . esc_html($assignment_name) . '</p></td>';
            }
            if (!empty($solution_link)) {
                $html .= '<td class="solution_link"><a href="' . esc_url($solution_link) . '" target="_blank" rel="noopener noreferrer"> צפייה</a></td>';
            } else {
                $html .= '<td class="solution_link"><span>לא זמין</span></td>';
            }
            if (!empty($scored_link)) {
                $html .= '<td class="solution_link"><a href="' . esc_url($scored_link) . '" target="_blank" rel="noopener noreferrer"> צפייה</a></td>';
            } else {
                $html .= '<td class="solution_link"><span>לא זמין</span></td>';
            }
            $html .= '</tr>';
        }
        
        return $html;
    }

    private function extract_assignment_course_id($assignment) {
        if (!is_array($assignment) || empty($assignment['course_id'])) {
            return 0;
        }

        $raw_course_id = $assignment['course_id'];
        $decoded = json_decode($raw_course_id, true);

        if (is_array($decoded)) {
            foreach ($decoded as $course_id) {
                $course_id = intval($course_id);
                if ($course_id > 0) {
                    return $course_id;
                }
            }
        }

        $single_course_id = intval($raw_course_id);
        return $single_course_id > 0 ? $single_course_id : 0;
    }

    public function assignments_exist() {
        $count = $this->wpdb->get_var(
            "SELECT COUNT(*) FROM {$this->assignment_table}"
        );
        
        return intval($count) > 0;
    }

    public function get_assignment($assignment_id) {
        return $this->wpdb->get_row(
            $this->wpdb->prepare(
                "SELECT * FROM {$this->assignment_table} WHERE id = %d",
                $assignment_id
            ),
            ARRAY_A
        );
    }

    public function get_assignment_answer($course_id, $user_id = null) {
        $user_id = $user_id ? $user_id : $this->user_id;
        
        return $this->wpdb->get_row(
            $this->wpdb->prepare(
                "SELECT * FROM {$this->answer_table} 
                WHERE user_id = %d AND course_id = %d",
                $user_id,
                $course_id
            ),
            ARRAY_A
        );
    }

    public function get_user_assignment_answers($course_id, $user_id = null) {
        $user_id = $user_id ? $user_id : $this->user_id;
        
        return $this->wpdb->get_results(
            $this->wpdb->prepare(
                "SELECT * FROM {$this->answer_table} 
                WHERE user_id = %d AND course_id = %d 
                ORDER BY assignment_id ASC",
                $user_id,
                $course_id
            ),
            ARRAY_A
        );
    }

    public function has_assignment_answer($course_id, $user_id = null) {
        $answer = $this->get_assignment_answer($course_id, $user_id);
        return !empty($answer);
    }

    public function insert_assignment($data) {
        $defaults = array(
            'assignment_name' => '',
            'total_question' => 20,
            'course_id' => null,
            'file_path' => null,
            'file_path_solution' => null,
            'file_path_grade' => null
        );

        $data = wp_parse_args($data, $defaults);

        $result = $this->wpdb->insert(
            $this->assignment_table,
            $data,
            array('%s', '%d', '%s', '%s', '%s', '%s')
        );

        return $result ? $this->wpdb->insert_id : false;
    }

    public function update_assignment($assignment_id, $data) {
        $allowed_fields = array('assignment_name', 'total_question', 'course_id', 'file_path', 'file_path_solution', 'file_path_grade');
        $update_data = array();
        $format = array();

        foreach ($allowed_fields as $field) {
            if (array_key_exists($field, $data)) {
                $update_data[$field] = $data[$field];
                $format[] = in_array($field, array('total_question')) ? '%d' : '%s';
            }
        }

        if (empty($update_data)) {
            return false;
        }

        return $this->wpdb->update(
            $this->assignment_table,
            $update_data,
            array('id' => $assignment_id),
            $format,
            array('%d')
        );
    }

    public function delete_assignment($assignment_id) {
        return $this->wpdb->delete(
            $this->assignment_table,
            array('id' => $assignment_id),
            array('%d')
        );
    }

    public function insert_assignment_answer($data) {
        $defaults = array(
            'assignment_id' => 0,
            'user_id' => $this->user_id,
            'course_id' => 0,
            'file_path' => null,
            'status' => 'pending',
            'feedback_status' => 'waiting',
            'feedback_text' => null,
            'score' => null,
            'submitted_at' => null,
            'feedback_at' => null
        );

        $data = wp_parse_args($data, $defaults);

        $result = $this->wpdb->insert(
            $this->answer_table,
            $data,
            array('%d', '%d', '%d', '%s', '%s', '%s', '%s', '%f', '%s', '%s')
        );

        return $result ? $this->wpdb->insert_id : false;
    }

    public function update_assignment_answer($answer_id, $data) {
        $allowed_fields = array(
            'assignment_id', 'file_path', 'status', 'feedback_status', 
            'feedback_text', 'score', 'submitted_at', 'feedback_at'
        );
        
        $update_data = array();
        $format = array();

        foreach ($allowed_fields as $field) {
            if (isset($data[$field])) {
                $update_data[$field] = $data[$field];
                
                if ($field === 'score') {
                    $format[] = '%f';
                } elseif ($field === 'assignment_id') {
                    $format[] = '%d';
                } else {
                    $format[] = '%s';
                }
            }
        }

        if (empty($update_data)) {
            return false;
        }

        return $this->wpdb->update(
            $this->answer_table,
            $update_data,
            array('id' => $answer_id),
            $format,
            array('%d')
        );
    }

    public function update_or_create_assignment_answer($course_id, $assignment_id, $data, $user_id = null) {
        $user_id = $user_id ? $user_id : $this->user_id;
        $existing = $this->get_assignment_answer($course_id, $user_id);

        if ($existing) {
            $data['assignment_id'] = $assignment_id;
            return $this->update_assignment_answer($existing['id'], $data);
        } else {
            $data['assignment_id'] = $assignment_id;
            $data['user_id'] = $user_id;
            $data['course_id'] = $course_id;
            return $this->insert_assignment_answer($data);
        }
    }

    public function delete_assignment_answer($answer_id) {
        return $this->wpdb->delete(
            $this->answer_table,
            array('id' => $answer_id),
            array('%d')
        );
    }

    public function submit_assignment($course_id, $assignment_id, $user_id = null) {
        $data = array(
            'status' => 'completed',
            'submitted_at' => current_time('mysql')
        );

        return $this->update_or_create_assignment_answer($course_id, $assignment_id, $data, $user_id);
    }

    public function provide_feedback($answer_id, $feedback_text, $score = null) {
        $data = array(
            'feedback_text' => $feedback_text,
            'feedback_status' => 'provided',
            'feedback_at' => current_time('mysql')
        );

        if ($score !== null) {
            $data['score'] = $score;
        }

        return $this->update_assignment_answer($answer_id, $data);
    }

    public function calculate_assignment_grade($score, $total_question) {
        if ($total_question <= 0) {
            return 0;
        }
        return round(($score / $total_question) * 100);
    }

    public function get_assignment_answer_by_assignment($assignment_id, $user_id = null, $course_id = null, $status = null) {
        $user_id = $user_id ? $user_id : $this->user_id;
        
        $query = "SELECT * FROM {$this->answer_table} WHERE assignment_id = %d AND user_id = %d";
        $params = array($assignment_id, $user_id);
        
        if ($course_id !== null) {
            $query .= " AND course_id = %d";
            $params[] = $course_id;
        }
        
        if ($status !== null) {
            $query .= " AND status = %s";
            $params[] = $status;
        }
        
        return $this->wpdb->get_row(
            $this->wpdb->prepare($query, $params),
            ARRAY_A
        );
    }

    public function get_assignment_statistics($assignment_id, $user_id = null, $course_id = null) {
        $user_id = $user_id ? $user_id : $this->user_id;
        
        $assignment = $this->get_assignment($assignment_id);
        if (!$assignment) {
            return null;
        }
        
        $answer = $this->get_assignment_answer_by_assignment($assignment_id, $user_id, $course_id, 'completed');
        
        if (!$answer) {
            return null;
        }
        
        $score = isset($answer['score']) ? floatval($answer['score']) : 0;
        $total_question = isset($assignment['total_question']) ? intval($assignment['total_question']) : 0;
        
        $grade = $total_question > 0 ? round(($score / $total_question) * 100) : 0;
        $standard_grade = 100;
        
        return array(
            'score' => $score,
            'total_obtainable' => $total_question,
            'grade' => $grade,
            'standard_grade' => $standard_grade
        );
    }
}
