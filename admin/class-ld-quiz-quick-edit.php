<?php
if (!defined('ABSPATH')) {
    exit;
}

class LD_Quiz_Quick_Edit {
    
    public function __construct() {
        add_filter('manage_sfwd-quiz_posts_columns', [$this, 'add_columns']);
        add_action('manage_sfwd-quiz_posts_custom_column', [$this, 'render_columns'], 10, 2);
        add_action('quick_edit_custom_box', [$this, 'quick_edit_fields'], 10, 2);
        add_action('save_post_sfwd-quiz', [$this, 'save_quick_edit'], 10, 2);
        add_action('admin_enqueue_scripts', [$this, 'enqueue_scripts']);
        add_action('restrict_manage_posts', [$this, 'add_quiz_type_filter']);
        add_filter('parse_query', [$this, 'filter_by_quiz_type']);
    }
    
    public function add_columns($columns) {
        $new_columns = [];
        foreach ($columns as $key => $value) {
            $new_columns[$key] = $value;
            if ($key === 'title') {
                $new_columns['quiz_tags'] = __('סוג הנושא', 'learndash-interactive-training');
                $new_columns['quiz_type'] = __('סוג אימון', 'learndash-interactive-training');
            }
        }
        return $new_columns;
    }
    
    public function render_columns($column, $post_id) {
        if ($column === 'quiz_tags') {
            $tags = wp_get_post_tags($post_id, ['fields' => 'names']);
            $tags_string = !empty($tags) ? implode(', ', $tags) : '—';
            echo '<span class="quiz-tags-display" data-tags="' . esc_attr(!empty($tags) ? $tags[0] : '') . '">' . esc_html($tags_string) . '</span>';
        }
        
        if ($column === 'quiz_type') {
            $quiz_type = get_post_meta($post_id, 'quiz_type', true);
            $type_label = $this->get_quiz_type_label($quiz_type);
            echo '<span class="quiz-type-display" data-type="' . esc_attr($quiz_type) . '">' . esc_html($type_label) . '</span>';
        }
    }
    
    private function get_quiz_type_label($type) {
        $labels = [
            'exam' => 'בחינה',
            'true_false' => 'נכון/לא נכון',
            'summary' => 'אימון מסכם',
            '' => 'אימון מסכם'
        ];
        return $labels[$type] ?? 'אימון מסכם';
    }
    
    public function quick_edit_fields($column_name, $post_type) {
        if ($post_type !== 'sfwd-quiz') return;
        
        if ($column_name === 'quiz_tags') {
            ?>
            <fieldset class="inline-edit-col-right inline-edit-quiz-tags">
                <div class="inline-edit-col">
                    <label class="inline-edit-tags">
                        <span class="title"><?php esc_html_e('סוג הנושא', 'learndash-interactive-training'); ?></span>
                        <select name="quiz_tags" class="quiz-tags-select">
                            <option value=""><?php esc_html_e('— ללא —', 'learndash-interactive-training'); ?></option>
                            <option value="מהותי"><?php esc_html_e('פרק הדין המהותי', 'learndash-interactive-training'); ?></option>
                            <option value="דיוני"><?php esc_html_e('פרק הדין הדיוני', 'learndash-interactive-training'); ?></option>
                        </select>
                    </label>
                </div>
            </fieldset>
            <?php
        }
        
        if ($column_name === 'quiz_type') {
            ?>
            <fieldset class="inline-edit-col-right inline-edit-quiz-type">
                <div class="inline-edit-col">
                    <label class="inline-edit-type">
                        <span class="title"><?php esc_html_e('סוג אימון', 'learndash-interactive-training'); ?></span>
                        <select name="quiz_type" class="quiz-type-select">
                            <option value="summary"><?php esc_html_e('אימון מסכם', 'learndash-interactive-training'); ?></option>
                            <option value="true_false"><?php esc_html_e('נכון/לא נכון', 'learndash-interactive-training'); ?></option>
                            <option value="exam"><?php esc_html_e('בחינה', 'learndash-interactive-training'); ?></option>
                        </select>
                    </label>
                </div>
            </fieldset>
            <?php
        }
    }
    
    public function save_quick_edit($post_id, $post) {
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
        if (!current_user_can('edit_post', $post_id)) return;
        
        if (isset($_POST['quiz_tags'])) {
            $tag_input = sanitize_text_field($_POST['quiz_tags']);
            if (empty($tag_input)) {
                wp_set_post_tags($post_id, []);
            } else {
                wp_set_post_tags($post_id, [$tag_input]);
            }
        }
        
        if (isset($_POST['quiz_type'])) {
            $quiz_type = sanitize_text_field($_POST['quiz_type']);
            update_post_meta($post_id, 'quiz_type', $quiz_type);
        }
    }
    
    public function add_quiz_type_filter($post_type) {
        if ($post_type !== 'sfwd-quiz') return;
        
        $selected = isset($_GET['quiz_type_filter']) ? sanitize_text_field($_GET['quiz_type_filter']) : '';
        ?>
        <select name="quiz_type_filter">
            <option value=""><?php esc_html_e('כל סוגי האימון', 'learndash-interactive-training'); ?></option>
            <option value="summary" <?php selected($selected, 'summary'); ?>><?php esc_html_e('אימון מסכם', 'learndash-interactive-training'); ?></option>
            <option value="true_false" <?php selected($selected, 'true_false'); ?>><?php esc_html_e('נכון/לא נכון', 'learndash-interactive-training'); ?></option>
            <option value="exam" <?php selected($selected, 'exam'); ?>><?php esc_html_e('בחינה', 'learndash-interactive-training'); ?></option>
        </select>
        <?php
    }
    
    public function filter_by_quiz_type($query) {
        global $pagenow;
        
        if (!is_admin() || $pagenow !== 'edit.php') return;
        if (!isset($query->query_vars['post_type']) || $query->query_vars['post_type'] !== 'sfwd-quiz') return;
        if (!isset($_GET['quiz_type_filter']) || empty($_GET['quiz_type_filter'])) return;
        
        $quiz_type = sanitize_text_field($_GET['quiz_type_filter']);
        
        if ($quiz_type === 'summary') {
            $query->query_vars['meta_query'] = [
                'relation' => 'OR',
                [
                    'key' => 'quiz_type',
                    'value' => 'summary',
                    'compare' => '='
                ],
                [
                    'key' => 'quiz_type',
                    'value' => '',
                    'compare' => '='
                ],
                [
                    'key' => 'quiz_type',
                    'compare' => 'NOT EXISTS'
                ]
            ];
        } else {
            $query->query_vars['meta_query'] = [
                [
                    'key' => 'quiz_type',
                    'value' => $quiz_type,
                    'compare' => '='
                ]
            ];
        }
    }
    
    public function enqueue_scripts($hook) {
        if ($hook !== 'edit.php') return;
        
        $screen = get_current_screen();
        if (!$screen || $screen->post_type !== 'sfwd-quiz') return;
        
        wp_add_inline_script('inline-edit-post', $this->get_inline_script());
        wp_add_inline_style('wp-admin', $this->get_inline_styles());
    }
    
    private function get_inline_script() {
        return "
(function($) {
    var wpInlineEdit = inlineEditPost.edit;
    
    var tagGroups = {
        'מהותי': ['מהותי', 'פרק הדין המהותי', 'הכל'],
        'דיוני': ['דיוני', 'פרק הדין הדיוני', 'הכל']
    };
    
    function getTagValue(tag) {
        if (!tag) return '';
        for (var key in tagGroups) {
            if (tagGroups[key].indexOf(tag) !== -1) {
                return key;
            }
        }
        return '';
    }
    
    inlineEditPost.edit = function(id) {
        wpInlineEdit.apply(this, arguments);
        
        var postId = 0;
        if (typeof id === 'object') {
            postId = parseInt(this.getId(id));
        }
        
        if (postId > 0) {
            var editRow = $('#edit-' + postId);
            var postRow = $('#post-' + postId);
            
            var tag = postRow.find('.quiz-tags-display').data('tags') || '';
            var tagValue = getTagValue(tag);
            editRow.find('select[name=\"quiz_tags\"]').val(tagValue);
            
            var quizType = postRow.find('.quiz-type-display').data('type') || 'summary';
            if (!quizType) quizType = 'summary';
            editRow.find('select[name=\"quiz_type\"]').val(quizType);
        }
    };
})(jQuery);
";
    }
    
    private function get_inline_styles() {
        return "
.column-quiz_tags { width: 120px; }
.column-quiz_type { width: 100px; }
.inline-edit-quiz-tags, .inline-edit-quiz-type { margin-top: 10px; }
.inline-edit-tags .title, .inline-edit-type .title { width: 6em; display: inline-block; }
.quiz-tags-select, .quiz-type-select { width: 180px; }
";
    }
}
