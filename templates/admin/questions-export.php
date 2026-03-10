<?php
if (!defined('ABSPATH')) {
    exit;
}

if (!current_user_can('manage_options')) {
    wp_die(__('You do not have sufficient permissions to access this page.', 'learndash-interactive-training'));
}

$exporter = new LD_Questions_Exporter();
$quiz_types = $exporter->get_quiz_types();

$courses = get_posts(array(
    'post_type' => 'sfwd-courses',
    'posts_per_page' => -1,
    'orderby' => 'title',
    'order' => 'ASC',
    'post_status' => 'publish'
));

$selected_course = isset($_GET['course_id']) ? intval($_GET['course_id']) : 0;
$active_tab = isset($_GET['tab']) ? sanitize_text_field($_GET['tab']) : 'summary';

if (!isset($quiz_types[$active_tab])) {
    $active_tab = 'summary';
}
?>

<div class="wrap ld-questions-export-wrap">
    <h1><?php _e('ייצוא שאלות LearnDash', 'learndash-interactive-training'); ?></h1>
    
    <?php if (isset($_GET['error'])): ?>
        <div class="notice notice-error is-dismissible">
            <p>
                <?php
                $error = sanitize_text_field($_GET['error']);
                if ($error === 'no_selection') {
                    _e('אנא בחר לפחות מקבץ אחד לייצוא.', 'learndash-interactive-training');
                } elseif ($error === 'no_questions') {
                    _e('לא נמצאו שאלות לייצוא.', 'learndash-interactive-training');
                } else {
                    _e('אירעה שגיאה בייצוא.', 'learndash-interactive-training');
                }
                ?>
            </p>
        </div>
    <?php endif; ?>
    
    <div class="export-filters" style="background: #fff; padding: 20px; margin: 20px 0; border: 1px solid #ccc; border-radius: 4px;">
        <form method="get" action="" style="display: flex; align-items: center; gap: 15px;">
            <input type="hidden" name="page" value="learndash-extender-questions-export">
            <input type="hidden" name="tab" value="<?php echo esc_attr($active_tab); ?>">
            
            <label for="course_filter" style="font-weight: 600;"><?php _e('סינון לפי קורס:', 'learndash-interactive-training'); ?></label>
            <select name="course_id" id="course_filter" style="min-width: 300px;">
                <option value="0"><?php _e('כל הקורסים', 'learndash-interactive-training'); ?></option>
                <?php foreach ($courses as $course): ?>
                    <option value="<?php echo esc_attr($course->ID); ?>" <?php selected($selected_course, $course->ID); ?>>
                        <?php echo esc_html($course->post_title); ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="button button-secondary">
                <?php _e('סנן', 'learndash-interactive-training'); ?>
            </button>
        </form>
    </div>

    <nav class="nav-tab-wrapper" style="margin-bottom: 0;">
        <?php foreach ($quiz_types as $type_key => $type_info): ?>
            <a href="<?php echo esc_url(add_query_arg(array('tab' => $type_key, 'course_id' => $selected_course))); ?>" 
               class="nav-tab <?php echo $active_tab === $type_key ? 'nav-tab-active' : ''; ?>">
                <?php echo esc_html($type_info['label']); ?>
            </a>
        <?php endforeach; ?>
    </nav>

    <div class="tab-content" style="background: #fff; padding: 20px; border: 1px solid #ccc; border-top: none;">
        <?php $quizzes = $exporter->get_quizzes_by_type($active_tab, $selected_course); ?>
        
        <form method="post" action="" id="export-form">
            <?php wp_nonce_field('ld_export_questions', 'export_nonce'); ?>
            <input type="hidden" name="action" value="export_questions">
            <input type="hidden" name="quiz_type" value="<?php echo esc_attr($active_tab); ?>">
            
            <div style="margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center;">
                <div>
                    <strong><?php printf(__('סה"כ מקבצים: %d', 'learndash-interactive-training'), count($quizzes)); ?></strong>
                </div>
                <div>
                    <button type="submit" name="export_selected" class="button button-primary" id="export-selected-btn" disabled>
                        <span class="dashicons dashicons-download" style="vertical-align: middle;"></span>
                        <?php _e('ייצוא נבחרים', 'learndash-interactive-training'); ?>
                    </button>
                </div>
            </div>
            
            <?php if (!empty($quizzes)): ?>
            <table class="wp-list-table widefat fixed striped">
                <thead>
                    <tr>
                        <th style="width: 40px;">
                            <input type="checkbox" id="select-all-quizzes">
                        </th>
                        <th><?php _e('שם המקבץ', 'learndash-interactive-training'); ?></th>
                        <th style="width: 120px;"><?php _e('מס\' שאלות', 'learndash-interactive-training'); ?></th>
                        <th><?php _e('קורס', 'learndash-interactive-training'); ?></th>
                        <th style="width: 150px;"><?php _e('פעולות', 'learndash-interactive-training'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($quizzes as $quiz): ?>
                    <tr>
                        <td>
                            <input type="checkbox" name="quiz_ids[]" value="<?php echo esc_attr($quiz['id']); ?>" class="quiz-checkbox">
                        </td>
                        <td>
                            <strong><?php echo esc_html($quiz['title']); ?></strong>
                            <div class="row-actions">
                                <span class="edit">
                                    <a href="<?php echo esc_url(get_edit_post_link($quiz['id'])); ?>"><?php _e('עריכה', 'learndash-interactive-training'); ?></a>
                                </span>
                            </div>
                        </td>
                        <td><?php echo esc_html($quiz['question_count']); ?></td>
                        <td><?php echo esc_html($quiz['course_title']); ?></td>
                        <td>
                            <button type="submit" name="export_single" value="<?php echo esc_attr($quiz['id']); ?>" class="button button-small">
                                <span class="dashicons dashicons-download" style="vertical-align: middle; font-size: 14px;"></span>
                                <?php _e('ייצוא', 'learndash-interactive-training'); ?>
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php else: ?>
            <div class="notice notice-info" style="margin: 0;">
                <p><?php _e('לא נמצאו מקבצים מסוג זה.', 'learndash-interactive-training'); ?></p>
            </div>
            <?php endif; ?>
        </form>
    </div>
</div>

<style>
.ld-questions-export-wrap .nav-tab-wrapper {
    border-bottom: 1px solid #ccc;
}
.ld-questions-export-wrap .nav-tab {
    background: #f1f1f1;
    border: 1px solid #ccc;
    border-bottom: none;
    margin-left: 0;
    margin-right: 4px;
}
.ld-questions-export-wrap .nav-tab-active {
    background: #fff;
    border-bottom: 1px solid #fff;
    margin-bottom: -1px;
}
.ld-questions-export-wrap .wp-list-table th,
.ld-questions-export-wrap .wp-list-table td {
    vertical-align: middle;
}
.ld-questions-export-wrap .button .dashicons {
    margin-right: 3px;
}
</style>

<script>
jQuery(document).ready(function($) {
    $('#select-all-quizzes').on('change', function() {
        $('.quiz-checkbox').prop('checked', $(this).prop('checked'));
        updateExportButton();
    });
    
    $('.quiz-checkbox').on('change', function() {
        updateExportButton();
        var allChecked = $('.quiz-checkbox:checked').length === $('.quiz-checkbox').length;
        $('#select-all-quizzes').prop('checked', allChecked);
    });
    
    function updateExportButton() {
        var checkedCount = $('.quiz-checkbox:checked').length;
        $('#export-selected-btn').prop('disabled', checkedCount === 0);
    }
});
</script>
