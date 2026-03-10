<?php
if (!defined('ABSPATH')) {
    exit;
}

$courses = LD_Extender_Data::get_all_courses();
?>

<div class="wrap ld-courses-quizzes-page">
    <h1><?php echo esc_html__('Courses & Quizzes', 'learndash-interactive-training'); ?></h1>
    
    <div class="courses-quizzes-container">
        <div class="cq-search-section">
            <input type="text" id="cq-search" class="regular-text" placeholder="<?php esc_attr_e('Search courses...', 'learndash-interactive-training'); ?>">
            <select id="cq-filter-type" class="postform">
                <option value=""><?php esc_html_e('הכל', 'learndash-interactive-training'); ?></option>
                <option value="summary"><?php esc_html_e('אימון מסכם', 'learndash-interactive-training'); ?></option>
                <option value="true_false"><?php esc_html_e('נכון/לא נכון', 'learndash-interactive-training'); ?></option>
                <option value="exam"><?php esc_html_e('בחינה', 'learndash-interactive-training'); ?></option>
            </select>
        </div>
        
        <div class="cq-accordion-container" id="courses-accordion">
            <?php if (!empty($courses)): ?>
                <?php foreach ($courses as $course): 
                    $quizzes = LD_Extender_Data::get_course_quizzes_for_admin($course->ID);
                    $quiz_count = count($quizzes);
                ?>
                    <div class="cq-accordion-item" data-course-id="<?php echo esc_attr($course->ID); ?>">
                        <div class="cq-accordion-header">
                            <div class="cq-course-info">
                                <span class="cq-toggle-icon dashicons dashicons-arrow-right-alt2"></span>
                                <h3 class="cq-course-title"><?php echo esc_html($course->post_title); ?></h3>
                                <span class="cq-quiz-count"><?php printf(esc_html__('%d Quizzes', 'learndash-interactive-training'), $quiz_count); ?></span>
                            </div>
                            <div class="cq-course-actions">
                                <a href="<?php echo esc_url(get_edit_post_link($course->ID)); ?>" class="button button-small" target="_blank">
                                    <span class="dashicons dashicons-edit"></span>
                                    <?php esc_html_e('Edit Course', 'learndash-interactive-training'); ?>
                                </a>
                            </div>
                        </div>
                        <div class="cq-accordion-content">
                            <?php if (!empty($quizzes)): ?>
                                <table class="wp-list-table widefat fixed striped cq-quizzes-table">
                                    <thead>
                                        <tr>
                                            <th class="column-title"><?php esc_html_e('Quiz Title', 'learndash-interactive-training'); ?></th>
                                            <th class="column-type"><?php esc_html_e('Type', 'learndash-interactive-training'); ?></th>
                                            <th class="column-questions"><?php esc_html_e('Questions', 'learndash-interactive-training'); ?></th>
                                            <th class="column-tags"><?php esc_html_e('Tags', 'learndash-interactive-training'); ?></th>
                                            <th class="column-actions"><?php esc_html_e('Actions', 'learndash-interactive-training'); ?></th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($quizzes as $quiz): ?>
                                            <tr class="cq-quiz-row" data-quiz-type="<?php echo esc_attr($quiz['type']); ?>">
                                                <td class="column-title"><strong><?php echo esc_html($quiz['title']); ?></strong></td>
                                                <td class="column-type">
                                                    <span class="cq-type-badge cq-type-<?php echo esc_attr($quiz['type']); ?>">
                                                        <?php echo esc_html(LD_Extender_Data::get_quiz_type_label($quiz['type'])); ?>
                                                    </span>
                                                </td>
                                                <td class="column-questions"><span class="cq-question-count"><?php echo esc_html($quiz['question_count']); ?></span></td>
                                                <td class="column-tags">
                                                    <?php if (!empty($quiz['tags'])): ?>
                                                        <?php foreach ($quiz['tags'] as $tag): ?>
                                                            <span class="cq-tag"><?php echo esc_html($tag); ?></span>
                                                        <?php endforeach; ?>
                                                    <?php else: ?>
                                                        <span class="cq-no-tags">—</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="column-actions">
                                                    <?php if ($quiz['edit_link']): ?>
                                                        <a href="<?php echo esc_url($quiz['edit_link']); ?>" class="button button-small" target="_blank"><span class="dashicons dashicons-edit"></span></a>
                                                    <?php endif; ?>
                                                    <!-- <a href="<?php echo esc_url($quiz['permalink']); ?>" class="button button-small" target="_blank"><span class="dashicons dashicons-visibility"></span></a> -->
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            <?php else: ?>
                                <div class="cq-no-quizzes"><p><?php esc_html_e('No quizzes found for this course.', 'learndash-interactive-training'); ?></p></div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="cq-no-courses"><p><?php esc_html_e('No courses found.', 'learndash-interactive-training'); ?></p></div>
            <?php endif; ?>
        </div>
    </div>
</div>

<style>
.ld-courses-quizzes-page { max-width: 1200px; }
.courses-quizzes-container { margin-top: 20px; }
.cq-search-section { display: flex; gap: 15px; margin-bottom: 20px; padding: 15px; background: #fff; border: 1px solid #ccd0d4; border-radius: 4px; }
.cq-search-section input[type="text"] { flex: 1; max-width: 400px; }
.cq-accordion-container { background: #fff; border: 1px solid #ccd0d4; border-radius: 4px; overflow: hidden; }
.cq-accordion-item { border-bottom: 1px solid #e1e1e1; }
.cq-accordion-item:last-child { border-bottom: none; }
.cq-accordion-header { display: flex; justify-content: space-between; align-items: center; padding: 15px 20px; background: #f9f9f9; cursor: pointer; transition: background-color 0.2s ease; }
.cq-accordion-header:hover { background: #f0f6fc; }
.cq-accordion-item.active .cq-accordion-header { background: #e8f0fe; border-bottom: 1px solid #ccd0d4; }
.cq-course-info { display: flex; align-items: center; gap: 10px; }
.cq-toggle-icon { transition: transform 0.3s ease; color: #666; }
.cq-accordion-item.active .cq-toggle-icon { transform: rotate(90deg); }
.cq-course-title { margin: 0; font-size: 15px; font-weight: 600; color: #23282d; }
.cq-quiz-count { background: #0073aa; color: #fff; padding: 2px 10px; border-radius: 12px; font-size: 12px; font-weight: 500; }
.cq-course-actions .button { display: flex; align-items: center; gap: 5px; }
.cq-course-actions .dashicons { font-size: 16px; width: 16px; height: 16px; }
.cq-accordion-content { display: none; padding: 0; background: #fff; }
.cq-accordion-item.active .cq-accordion-content { display: block; }
.cq-quizzes-table { margin: 0; border: none; border-radius: 0; }
.cq-quizzes-table thead th { background: #f0f0f1; border-bottom: 1px solid #ccd0d4; }
.cq-quizzes-table .column-title { width: 35%; }
.cq-quizzes-table .column-type { width: 15%; }
.cq-quizzes-table .column-questions { width: 10%; text-align: center; }
.cq-quizzes-table .column-tags { width: 25%; }
.cq-quizzes-table .column-actions { width: 15%; text-align: center; }
.cq-type-badge { display: inline-block; padding: 3px 10px; border-radius: 12px; font-size: 12px; font-weight: 500; }
.cq-type-summary { background: #dff0d8; color: #3c763d; }
.cq-type-true_false { background: #fcf8e3; color: #8a6d3b; }
.cq-type-exam { background: #f2dede; color: #a94442; }
.cq-tag { display: inline-block; background: #e1e1e1; padding: 2px 8px; border-radius: 10px; font-size: 11px; margin: 2px; color: #555; }
.cq-no-tags { color: #999; }
.cq-question-count { display: inline-block; background: #f0f0f1; padding: 3px 12px; border-radius: 12px; font-weight: 600; color: #555; }
.cq-quizzes-table .button { padding: 0 8px; min-height: 28px; line-height: 26px; }
.cq-quizzes-table .dashicons { font-size: 16px; width: 16px; height: 16px; vertical-align: middle; }
.cq-no-quizzes, .cq-no-courses { padding: 30px; text-align: center; color: #666; font-style: italic; }
.cq-quiz-row.filtered, .cq-accordion-item.filtered { display: none; }
@media screen and (max-width: 782px) {
    .cq-accordion-header { flex-direction: column; align-items: flex-start; gap: 10px; }
    .cq-search-section { flex-direction: column; }
    .cq-search-section input[type="text"] { max-width: 100%; }
}
</style>
