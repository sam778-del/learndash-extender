<?php
if (!defined('ABSPATH')) {
    exit;
}
?>
<div class="wrap ld-extender-assignments">
    <h1 class="wp-heading-inline"><?php _e('מטלות', 'learndash-interactive-training'); ?></h1>
    <button type="button" class="page-title-action" id="add-new-btn"><?php _e('הוסף חדש', 'learndash-interactive-training'); ?></button>
    <hr class="wp-header-end">
    
    <div class="tablenav top">
        <div class="alignleft actions bulkactions">
            <select id="bulk-action">
                <option value=""><?php _e('פעולות מרובות', 'learndash-interactive-training'); ?></option>
                <option value="delete"><?php _e('מחק', 'learndash-interactive-training'); ?></option>
            </select>
            <button type="button" class="button" id="bulk-apply-btn"><?php _e('החל', 'learndash-interactive-training'); ?></button>
        </div>
        <p class="search-box">
            <input type="search" id="search-input" placeholder="<?php _e('חיפוש...', 'learndash-interactive-training'); ?>">
        </p>
    </div>
    
    <table class="wp-list-table widefat fixed striped" id="assignments-table">
        <thead>
            <tr>
                <td class="manage-column column-cb check-column"><input type="checkbox" id="cb-select-all"></td>
                <th scope="col" class="manage-column column-name column-primary"><?php _e('שם המטלה', 'learndash-interactive-training'); ?></th>
                <th scope="col" class="manage-column column-questions"><?php _e('סך שאלות', 'learndash-interactive-training'); ?></th>
                <th scope="col" class="manage-column column-solution"><?php _e('הפתרון', 'learndash-interactive-training'); ?></th>
                <th scope="col" class="manage-column column-solution-grade"><?php _e('פתרון עם ניקוד', 'learndash-interactive-training'); ?></th>
            </tr>
        </thead>
        <tbody id="assignments-tbody">
            <tr class="loading-row">
                <td colspan="5"><span class="spinner is-active"></span><?php _e('טוען...', 'learndash-interactive-training'); ?></td>
            </tr>
        </tbody>
        <tfoot>
            <tr>
                <td class="manage-column column-cb check-column"><input type="checkbox" id="cb-select-all-footer"></td>
                <th scope="col" class="manage-column column-name column-primary"><?php _e('שם המטלה', 'learndash-interactive-training'); ?></th>
                <th scope="col" class="manage-column column-questions"><?php _e('סך שאלות', 'learndash-interactive-training'); ?></th>
                <th scope="col" class="manage-column column-solution"><?php _e('הפתרון', 'learndash-interactive-training'); ?></th>
                <th scope="col" class="manage-column column-solution-grade"><?php _e('פתרון עם ניקוד', 'learndash-interactive-training'); ?></th>
            </tr>
        </tfoot>
    </table>
</div>

<div id="assignment-modal" class="ld-user-modal" style="display: none;">
    <div class="ld-modal-content ld-assignment-modal-content">
        <div class="ld-modal-header">
            <h3 id="modal-title"><?php _e('יצירת מטלה חדשה', 'learndash-interactive-training'); ?></h3>
            <span class="ld-modal-close">&times;</span>
        </div>
        <div class="ld-modal-body">
            <form id="assignment-form">
                <input type="hidden" id="assignment-id" value="">
                <table class="form-table">
                    <tr>
                        <th scope="row"><label for="assignment-name"><?php _e('שם', 'learndash-interactive-training'); ?> <span class="required">*</span></label></th>
                        <td><input type="text" id="assignment-name" name="assignment_name" class="regular-text" required></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="total-question"><?php _e('סך שאלות', 'learndash-interactive-training'); ?></label></th>
                        <td><input type="number" id="total-question" name="total_question" class="small-text" min="1" value="20"></td>
                    </tr>
                    <tr>
                        <th scope="row"><label><?php _e('קובץ המטלה (PDF)', 'learndash-interactive-training'); ?></label></th>
                        <td>
                            <input type="hidden" id="file-path" name="file_path" value="">
                            <div id="file-preview" class="ld-file-preview" style="display: none;">
                                <span id="file-name"></span>
                                <a href="#" target="_blank" id="view-file-btn" class="button button-small"><?php _e('צפייה', 'learndash-interactive-training'); ?></a>
                                <button type="button" class="button button-small button-link-delete" id="remove-file-btn"><?php _e('הסר', 'learndash-interactive-training'); ?></button>
                            </div>
                            <button type="button" class="button" id="upload-file-btn"><?php _e('בחר קובץ', 'learndash-interactive-training'); ?></button>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label><?php _e('הפתרון (ללא ניקוד)', 'learndash-interactive-training'); ?></label></th>
                        <td>
                            <input type="hidden" id="file-path-solution" name="file_path_solution" value="">
                            <div id="file-preview-solution" class="ld-file-preview" style="display: none;">
                                <span id="file-name-solution"></span>
                                <a href="#" target="_blank" id="view-file-solution-btn" class="button button-small"><?php _e('צפייה', 'learndash-interactive-training'); ?></a>
                                <button type="button" class="button button-small button-link-delete" id="remove-file-solution-btn"><?php _e('הסר', 'learndash-interactive-training'); ?></button>
                            </div>
                            <button type="button" class="button" id="upload-file-solution-btn"><?php _e('בחר קובץ', 'learndash-interactive-training'); ?></button>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label><?php _e('פתרון עם ניקוד', 'learndash-interactive-training'); ?></label></th>
                        <td>
                            <input type="hidden" id="file-path-grade" name="file_path_grade" value="">
                            <div id="file-preview-grade" class="ld-file-preview" style="display: none;">
                                <span id="file-name-grade"></span>
                                <a href="#" target="_blank" id="view-file-grade-btn" class="button button-small"><?php _e('צפייה', 'learndash-interactive-training'); ?></a>
                                <button type="button" class="button button-small button-link-delete" id="remove-file-grade-btn"><?php _e('הסר', 'learndash-interactive-training'); ?></button>
                            </div>
                            <button type="button" class="button" id="upload-file-grade-btn"><?php _e('בחר קובץ', 'learndash-interactive-training'); ?></button>
                        </td>
                    </tr>
                </table>
                <div class="ld-modal-footer">
                    <button type="button" class="button ld-modal-close-btn"><?php _e('ביטול', 'learndash-interactive-training'); ?></button>
                    <button type="submit" class="button button-primary" id="save-btn"><?php _e('שמור', 'learndash-interactive-training'); ?></button>
                </div>
            </form>
        </div>
    </div>
</div>
