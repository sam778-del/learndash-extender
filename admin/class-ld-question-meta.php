<?php
if (!defined('ABSPATH')) {
    exit;
}

class LD_Question_Meta {

    const NONCE_ACTION = 'ld_question_meta_save';
    const NONCE_NAME = 'ld_question_meta_nonce';
    const LEGACY_PRO_QUESTION_IDS_META_KEY = '_legacy_question_pro_ids';

    /**
     * Cache the current ProQuiz ID before LearnDash finishes its save cycle.
     *
     * @var array<int,int>
     */
    private $tracked_pro_question_ids = [];

    public function __construct() {
        add_action('add_meta_boxes', [$this, 'register_meta_box']);
        add_action('pre_post_update', [$this, 'capture_existing_pro_question_id'], 10, 2);
        add_action('save_post_sfwd-question', [$this, 'save_question_meta'], 20, 3);
        add_action('save_post_sfwd-question', [$this, 'track_question_pro_id_changes'], 1000, 3);
    }

    public function register_meta_box() {
        add_meta_box(
            'ld-question-meta',
            __('הגדרות שאלה מורחבות', 'learndash-interactive-training'),
            [$this, 'render_meta_box'],
            'sfwd-question',
            'normal',
            'default'
        );
    }

    public function render_meta_box($post) {
        wp_nonce_field(self::NONCE_ACTION, self::NONCE_NAME);

        $field_values = $this->get_editable_field_values($post->ID);
        ?>
        <table class="form-table" role="presentation">
            <tbody>
                <tr>
                    <th scope="row">
                        <label for="ld_question_the_issue"><?php esc_html_e('הסוגיה', 'learndash-interactive-training'); ?></label>
                    </th>
                    <td>
                        <input type="text" class="regular-text" id="ld_question_the_issue" name="ld_question_meta[_the_issue]" value="<?php echo esc_attr($field_values['_the_issue']); ?>">
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="ld_question_difficulty"><?php esc_html_e('רמת קושי', 'learndash-interactive-training'); ?></label>
                    </th>
                    <td>
                        <input type="text" class="regular-text" id="ld_question_difficulty" name="ld_question_meta[_question_difficulty]" value="<?php echo esc_attr($field_values['_question_difficulty']); ?>">
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="ld_question_difficulty_level"><?php esc_html_e('דרגת קושי', 'learndash-interactive-training'); ?></label>
                    </th>
                    <td>
                        <input type="text" class="regular-text" id="ld_question_difficulty_level" name="ld_question_meta[_question_difficulty_level]" value="<?php echo esc_attr($field_values['_question_difficulty_level']); ?>">
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="ld_question_time"><?php esc_html_e('זמן מומלץ לשאלה (שניות)', 'learndash-interactive-training'); ?></label>
                    </th>
                    <td>
                        <input type="number" min="0" step="1" class="small-text" id="ld_question_time" name="ld_question_meta[_time_per_question_seconds]" value="<?php echo esc_attr($field_values['_time_per_question_seconds']); ?>">
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="ld_question_hebrew_correct_alternative"><?php esc_html_e('תשובה נכונה בעברית', 'learndash-interactive-training'); ?></label>
                    </th>
                    <td>
                        <input type="text" class="regular-text" id="ld_question_hebrew_correct_alternative" name="ld_question_meta[_hebrew_correct_alternative]" value="<?php echo esc_attr($field_values['_hebrew_correct_alternative']); ?>">
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="ld_question_explanation"><?php esc_html_e('הסבר', 'learndash-interactive-training'); ?></label>
                    </th>
                    <td>
                        <textarea class="large-text" rows="5" id="ld_question_explanation" name="ld_question_meta[_explanation]"><?php echo esc_textarea($field_values['_explanation']); ?></textarea>
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="ld_question_extended_solution"><?php esc_html_e('פתרון מורחב', 'learndash-interactive-training'); ?></label>
                    </th>
                    <td>
                        <textarea class="large-text" rows="6" id="ld_question_extended_solution" name="ld_question_meta[extended_solution]"><?php echo esc_textarea($field_values['extended_solution']); ?></textarea>
                    </td>
                </tr>
            </tbody>
        </table>
        <?php
    }

    public function capture_existing_pro_question_id($post_id, $data) {
        if (empty($post_id) || !is_array($data)) {
            return;
        }

        if (($data['post_type'] ?? '') !== 'sfwd-question') {
            return;
        }

        $this->tracked_pro_question_ids[$post_id] = (int) get_post_meta($post_id, 'question_pro_id', true);
    }

    public function save_question_meta($post_id, $post, $update) {
        if ($this->should_skip_save($post_id, $post)) {
            return;
        }

        if (!isset($_POST[self::NONCE_NAME]) || !wp_verify_nonce($_POST[self::NONCE_NAME], self::NONCE_ACTION)) {
            return;
        }

        $submitted_meta = isset($_POST['ld_question_meta']) && is_array($_POST['ld_question_meta'])
            ? wp_unslash($_POST['ld_question_meta'])
            : [];

        foreach ($this->get_editable_meta_keys() as $meta_key) {
            if (!array_key_exists($meta_key, $submitted_meta)) {
                continue;
            }

            $sanitized_value = $this->sanitize_meta_value($meta_key, $submitted_meta[$meta_key]);
            update_post_meta($post_id, $meta_key, $sanitized_value);
        }
    }

    public function track_question_pro_id_changes($post_id, $post, $update) {
        if ($this->should_skip_save($post_id, $post)) {
            return;
        }

        $old_pro_question_id = isset($this->tracked_pro_question_ids[$post_id])
            ? (int) $this->tracked_pro_question_ids[$post_id]
            : 0;
        $new_pro_question_id = (int) get_post_meta($post_id, 'question_pro_id', true);

        unset($this->tracked_pro_question_ids[$post_id]);

        if ($old_pro_question_id <= 0 || $new_pro_question_id <= 0 || $old_pro_question_id === $new_pro_question_id) {
            return;
        }

        $legacy_ids = $this->normalize_legacy_pro_question_ids(
            get_post_meta($post_id, self::LEGACY_PRO_QUESTION_IDS_META_KEY, true)
        );
        $legacy_ids[] = $old_pro_question_id;
        $legacy_ids = $this->normalize_legacy_pro_question_ids($legacy_ids);

        update_post_meta($post_id, self::LEGACY_PRO_QUESTION_IDS_META_KEY, $legacy_ids);
    }

    private function should_skip_save($post_id, $post) {
        if (empty($post_id) || !$post || $post->post_type !== 'sfwd-question') {
            return true;
        }

        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return true;
        }

        if (wp_is_post_revision($post_id)) {
            return true;
        }

        if (!current_user_can('edit_post', $post_id)) {
            return true;
        }

        return false;
    }

    private function get_editable_field_values($post_id) {
        $values = [];

        foreach ($this->get_editable_meta_keys() as $meta_key) {
            $values[$meta_key] = get_post_meta($post_id, $meta_key, true);
        }

        return $values;
    }

    private function get_editable_meta_keys() {
        return [
            '_the_issue',
            '_question_difficulty',
            '_question_difficulty_level',
            '_time_per_question_seconds',
            '_hebrew_correct_alternative',
            '_explanation',
            'extended_solution',
        ];
    }

    private function sanitize_meta_value($meta_key, $value) {
        switch ($meta_key) {
            case '_time_per_question_seconds':
                return max(0, (int) $value);

            case '_explanation':
            case 'extended_solution':
                return wp_kses_post($value);

            default:
                return sanitize_text_field($value);
        }
    }

    private function normalize_legacy_pro_question_ids($legacy_ids) {
        if (!is_array($legacy_ids)) {
            $legacy_ids = empty($legacy_ids) ? [] : [$legacy_ids];
        }

        return array_values(array_unique(array_filter(array_map('intval', $legacy_ids))));
    }
}
