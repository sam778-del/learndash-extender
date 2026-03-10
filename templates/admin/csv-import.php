<?php
/**
 * Template for CSV Import Tool in LearnDash Interactive Training
 */

if (!defined('ABSPATH')) {
    exit;
}
?>
<div class="wrap ld-interactive-import">
    <h1><?php _e('Import Questions', 'learndash-interactive-training'); ?></h1>
    
    <div class="import-instructions">
        <h2><?php _e('Instructions', 'learndash-interactive-training'); ?></h2>
        <p><?php _e('Use this tool to import questions from a CSV file into a LearnDash quiz.', 'learndash-interactive-training'); ?></p>
        
        <h3><?php _e('Sample CSV', 'learndash-interactive-training'); ?></h3>
        <button class="button" id="download-sample-csv"><?php _e('Download Sample CSV', 'learndash-interactive-training'); ?></button>
    </div>
    
    <div class="import-form-container">
        <form method="post" enctype="multipart/form-data" id="csv-import-form">
            <table class="form-table">
                <tr>
                    <th scope="row">
                        <label for="csv_file"><?php _e('CSV/XLSX Files', 'learndash-interactive-training'); ?></label>
                    </th>
                    <td>
                        <input type="file" name="csv_files[]" id="csv_file" accept=".csv,.xlsx" multiple required>
                        <p class="description"><?php _e('You can select multiple files to import at once.', 'learndash-interactive-training'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="import_mode"><?php _e('Import Mode', 'learndash-interactive-training'); ?></label>
                    </th>
                    <td>
                        <select name="import_mode" id="import_mode">
                            <option value="append"><?php _e('Append to existing questions', 'learndash-interactive-training'); ?></option>
                            <!-- <option value="replace"><?php _e('Replace all existing questions', 'learndash-interactive-training'); ?></option> -->
                        </select>
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label><?php _e('Type', 'learndash-interactive-training'); ?></label>
                    </th>
                    <td>
                        <label style="margin-right: 15px;">
                            <input type="radio" name="import_type" value="quiz" checked>
                            <?php _e('Quiz', 'learndash-interactive-training'); ?>
                        </label>
                        <label>
                            <input type="radio" name="import_type" value="exam">
                            <?php _e('Exam', 'learndash-interactive-training'); ?>
                        </label>
                    </td>
                </tr>
                <tr id="legislation-file-row" style="display: none;">
                    <th scope="row">
                        <label><?php _e('Legislation File', 'learndash-interactive-training'); ?></label>
                    </th>
                    <td>
                        <input type="hidden" name="legislation_file_id" id="legislation_file_id" value="">
                        <button type="button" class="button" id="upload_legislation_btn">
                            <?php _e('Upload Legislation File', 'learndash-interactive-training'); ?>
                        </button>
                        <button type="button" class="button" id="remove_legislation_btn" style="display:none;">
                            <?php _e('Remove File', 'learndash-interactive-training'); ?>
                        </button>
                        <div id="legislation_file_preview" style="margin-top: 10px;"></div>
                        <p class="description"><?php _e('Upload legislation file for exam course (PDF, DOC, DOCX)', 'learndash-interactive-training'); ?></p>
                    </td>
                </tr>
            </table>
            
            <p class="submit">
                <button type="submit" class="button button-primary" id="import-button">
                    <?php _e('Import Questions', 'learndash-interactive-training'); ?>
                </button>
            </p>
        </form>
    </div>
    
    <div id="import-progress" style="display:none;">
        <h3><?php _e('Import Progress', 'learndash-interactive-training'); ?></h3>
        <div class="progress-bar-container">
            <div class="progress-bar" style="width: 0%;"></div>
        </div>
        <p id="import-status"><?php _e('Preparing import...', 'learndash-interactive-training'); ?></p>
    </div>
    
    <div id="import-results" style="display:none;">
        <h3><?php _e('Import Results', 'learndash-interactive-training'); ?></h3>
        <div id="import-summary"></div>
        <div id="import-errors"></div>
    </div>
</div>