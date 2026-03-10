<?php
if (!defined('ABSPATH')) {
    exit;
}
?>
<div class="wrap ld-statistics-page">
    <h1><?php _e('LearnDash Extender Statistics', 'learndash-interactive-training'); ?></h1>
    
    <nav class="ld-main-nav" role="tablist">
        <button class="ld-main-tab active" id="tab-summary-training" data-tab="summary-training" role="tab" aria-selected="false" aria-controls="panel-summary-training">
            <?php _e('אימונים מסכמים', 'learndash-interactive-training'); ?>
        </button>
        <button class="ld-main-tab" id="tab-study-legislation" data-tab="study-legislation" role="tab" aria-selected="true" aria-controls="panel-study-legislation">
            <?php _e('לימוד חקיקה', 'learndash-interactive-training'); ?>
        </button>
    </nav>
    
    <main class="ld-tab-panels">
        <section class="ld-tab-panel" id="panel-study-legislation" role="tabpanel" aria-labelledby="tab-study-legislation">
            <div class="ld-data-display">
                <div class="ld-sub-tab-content" id="all-chapter-content-true-false">
                    <!-- New Filter Radio Tabs for All Chapter -->
                    <div class="ld-filter-tabs-container">
                        <div class="ld-filter-radio-tabs">
                            <label class="ld-filter-radio-tab">
                                <input type="radio" name="all-chapter-filter-true-false" value="all-users" checked>
                                <span class="ld-filter-radio-label"><?php _e('כל המשתמשים', 'learndash-interactive-training'); ?></span>
                            </label>
                            <label class="ld-filter-radio-tab">
                                <input type="radio" name="all-chapter-filter-true-false" value="all-courses">
                                <span class="ld-filter-radio-label"><?php _e('כל הקורסים', 'learndash-interactive-training'); ?></span>
                            </label>
                            <label class="ld-filter-radio-tab">
                                <input type="radio" name="all-chapter-filter-true-false" value="all-quizzes">
                                <span class="ld-filter-radio-label"><?php _e('כל החידונים', 'learndash-interactive-training'); ?></span>
                            </label>
                        </div>
                    </div>
                    
                    <!-- Filter Content Container -->
                    <div class="ld-filter-content-container">
                        <div class="ld-filter-panel" id="all-users-filter-panel-true-false">
                            <div class="ld-filter-card">
                                <div class="ld-filter-header">
                                    <h3><?php _e('User Filters', 'learndash-interactive-training'); ?></h3>
                                </div>
                                <div class="ld-filter-content">
                                    <div class="ld-filter-row">
                                        <div class="ld-filter-group">
                                            <label for="all-users-multi-select"><?php _e('Select Users', 'learndash-interactive-training'); ?></label>
                                            <div class="ld-multi-select-container">
                                                <div class="ld-multi-select-trigger">
                                                    <span class="ld-multi-select-placeholder"><?php _e('Select users...', 'learndash-interactive-training'); ?></span>
                                                    <span class="ld-multi-select-arrow">▼</span>
                                                </div>
                                                <div class="ld-multi-select-dropdown">
                                                    <div class="ld-multi-select-search">
                                                        <input type="text" class="ld-search-input" placeholder="<?php _e('Search users...', 'learndash-interactive-training'); ?>">
                                                    </div>
                                                    <div class="ld-multi-select-options"></div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="ld-filter-actions">
                                        <button class="button button-primary ld-apply-filter" data-filter-type="all-users"><?php _e('Apply Filter', 'learndash-interactive-training'); ?></button>
                                        <button class="button ld-reset-filter" data-filter-type="all-users"><?php _e('Reset', 'learndash-interactive-training'); ?></button>
                                    </div>
                                </div>
                            </div>
                            <!-- Data Display Area -->
                            <div class="ld-data-display-area">
                                <div class="ld-loading" style="display: none;">
                                    <div class="spinner"></div>
                                    <p><?php _e('Loading data...', 'learndash-interactive-training'); ?></p>
                                </div>
                                <div class="ld-data-table-container">
                                    <table class="ld-data-table">
                                        <thead>
                                            <tr>
                                                <th><?php _e('שֵׁם מִשׁתַמֵשׁ', 'learndash-interactive-training'); ?></th>
                                                <th><?php _e('סך אימוני הדרך', 'learndash-interactive-training'); ?></th>
                                                <th><?php _e('הציון הממוצע שלי', 'learndash-interactive-training'); ?></th>
                                                <th><?php _e('פעולות', 'learndash-interactive-training'); ?></th>
                                            </tr>
                                        </thead>
                                        <tbody></tbody>
                                    </table>
                                </div>
                                <div class="ld-pagination"></div>
                            </div>
                        </div>
                        
                        <!-- All Courses Filter -->
                        <div class="ld-filter-panel" id="all-courses-filter-panel-true-false" style="display: none;">
                            <div class="ld-filter-card">
                                <div class="ld-filter-header">
                                    <h3><?php _e('Course Filters', 'learndash-interactive-training'); ?></h3>
                                </div>
                                <div class="ld-filter-content">
                                    <div class="ld-filter-row">
                                        <div class="ld-filter-group">
                                            <label for="all-courses-multi-select"><?php _e('Select Courses', 'learndash-interactive-training'); ?></label>
                                            <div class="ld-multi-select-container">
                                                <div class="ld-multi-select-trigger">
                                                    <span class="ld-multi-select-placeholder"><?php _e('Select courses...', 'learndash-interactive-training'); ?></span>
                                                    <span class="ld-multi-select-arrow">▼</span>
                                                </div>
                                                <div class="ld-multi-select-dropdown">
                                                    <div class="ld-multi-select-search">
                                                        <input type="text" class="ld-search-input" placeholder="<?php _e('Search courses...', 'learndash-interactive-training'); ?>">
                                                    </div>
                                                    <div class="ld-multi-select-options"></div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="ld-filter-actions">
                                        <button class="button button-primary ld-apply-filter" data-filter-type="all-courses"><?php _e('Apply Filter', 'learndash-interactive-training'); ?></button>
                                        <button class="button ld-reset-filter" data-filter-type="all-courses"><?php _e('Reset', 'learndash-interactive-training'); ?></button>
                                    </div>
                                </div>
                            </div>
                            <!-- Data Display Area -->
                            <div class="ld-data-display-area">
                                <div class="ld-loading" style="display: none;">
                                    <div class="spinner"></div>
                                    <p><?php _e('Loading data...', 'learndash-interactive-training'); ?></p>
                                </div>
                                <div class="ld-data-table-container">
                                    <table class="ld-data-table">
                                        <thead>
                                            <tr>
                                                <th><?php _e('שם הקורס', 'learndash-interactive-training'); ?></th>
                                                <th><?php _e('סך כל אימוני הדרך', 'learndash-interactive-training'); ?></th>
                                                <th><?php _e('ממוצע הציונים של כלל הנבחנים', 'learndash-interactive-training'); ?></th>
                                                <th class="text-center"><?php _e('סה״כ משתמשים שנבחנו בקורס', 'learndash-interactive-training'); ?></th>
                                            </tr>
                                        </thead>
                                        <tbody></tbody>
                                    </table>
                                </div>
                                <div class="ld-pagination"></div>
                            </div>
                        </div>
                        
                        <!-- All Quizzes Filter -->
                        <div class="ld-filter-panel" id="all-quizzes-filter-panel-true-false" style="display: none;">
                            <div class="ld-filter-card">
                                <div class="ld-filter-header">
                                    <h3><?php _e('Quiz Filters', 'learndash-interactive-training'); ?></h3>
                                </div>
                                <div class="ld-filter-content">
                                    <div class="ld-filter-row">
                                        <div class="ld-filter-group">
                                            <label for="all-quizzes-multi-select"><?php _e('Select Quizzes', 'learndash-interactive-training'); ?></label>
                                            <div class="ld-multi-select-container">
                                                <div class="ld-multi-select-trigger">
                                                    <span class="ld-multi-select-placeholder"><?php _e('Select quizzes...', 'learndash-interactive-training'); ?></span>
                                                    <span class="ld-multi-select-arrow">▼</span>
                                                </div>
                                                <div class="ld-multi-select-dropdown">
                                                    <div class="ld-multi-select-search">
                                                        <input type="text" class="ld-search-input" placeholder="<?php _e('Search quizzes...', 'learndash-interactive-training'); ?>">
                                                    </div>
                                                    <div class="ld-multi-select-options"></div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="ld-filter-actions">
                                        <button class="button button-primary ld-apply-filter" data-filter-type="all-quizzes"><?php _e('Apply Filter', 'learndash-interactive-training'); ?></button>
                                        <button class="button ld-reset-filter" data-filter-type="all-quizzes"><?php _e('Reset', 'learndash-interactive-training'); ?></button>
                                    </div>
                                </div>
                            </div>
                            <!-- Data Display Area -->
                            <div class="ld-data-display-area">
                                <div class="ld-loading" style="display: none;">
                                    <div class="spinner"></div>
                                    <p><?php _e('Loading data...', 'learndash-interactive-training'); ?></p>
                                </div>
                                <div class="ld-data-table-container">
                                    <table class="ld-data-table">
                                        <thead>
                                            <tr>
                                                <th><?php _e('שם האימון', 'learndash-interactive-training'); ?></th>
                                                <th><?php _e('סה״כ שאלות', 'learndash-interactive-training'); ?></th>
                                                <th><?php _e('ציון מממוצע', 'learndash-interactive-training'); ?></th>
                                                <th><?php _e('סה״כ משתמשים', 'learndash-interactive-training'); ?></th>
                                                <th><?php _e('משתמשים שניגשו', 'learndash-interactive-training'); ?></th>
                                            </tr>
                                        </thead>
                                        <tbody></tbody>
                                    </table>
                                </div>
                                <div class="ld-pagination"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
        
        <section class="ld-tab-panel active" id="panel-summary-training" role="tabpanel" aria-labelledby="tab-summary-training">
            <div class="ld-secondary-nav">
                <div class="ld-radio-tabs">
                    <label class="ld-radio-tab">
                        <input type="radio" name="summary-training" value="all-chapter" checked>
                        <span class="ld-radio-label"><?php _e('כל הפרק', 'learndash-interactive-training'); ?></span>
                    </label>
                    <label class="ld-radio-tab">
                        <input type="radio" name="summary-training" value="essential-chapter">
                        <span class="ld-radio-label"><?php _e('הפרק המהותי', 'learndash-interactive-training'); ?></span>
                    </label>
                    <label class="ld-radio-tab">
                        <input type="radio" name="summary-training" value="discussion-chapter">
                        <span class="ld-radio-label"><?php _e('הפרק הדיוני', 'learndash-interactive-training'); ?></span>
                    </label>
                </div>
            </div>
            
            <div class="ld-data-display">
                <div class="ld-sub-tab-content" id="all-chapter-content">
                    <!-- New Filter Radio Tabs for All Chapter -->
                    <div class="ld-filter-tabs-container">
                        <div class="ld-filter-radio-tabs">
                            <label class="ld-filter-radio-tab">
                                <input type="radio" name="all-chapter-filter" value="all-users" checked>
                                <span class="ld-filter-radio-label"><?php _e('כל המשתמשים', 'learndash-interactive-training'); ?></span>
                            </label>
                            <label class="ld-filter-radio-tab">
                                <input type="radio" name="all-chapter-filter" value="all-courses">
                                <span class="ld-filter-radio-label"><?php _e('כל הקורסים', 'learndash-interactive-training'); ?></span>
                            </label>
                            <label class="ld-filter-radio-tab">
                                <input type="radio" name="all-chapter-filter" value="all-quizzes">
                                <span class="ld-filter-radio-label"><?php _e('כל החידונים', 'learndash-interactive-training'); ?></span>
                            </label>
                        </div>
                    </div>
                    
                    <!-- Filter Content Container -->
                    <div class="ld-filter-content-container">
                        <div class="ld-filter-panel" id="all-users-filter-panel">
                            <div class="ld-filter-card">
                                <div class="ld-filter-header">
                                    <h3><?php _e('User Filters', 'learndash-interactive-training'); ?></h3>
                                </div>
                                <div class="ld-filter-content">
                                    <div class="ld-filter-row">
                                        <div class="ld-filter-group">
                                            <label for="all-users-multi-select"><?php _e('Select Users', 'learndash-interactive-training'); ?></label>
                                            <div class="ld-multi-select-container">
                                                <div class="ld-multi-select-trigger">
                                                    <span class="ld-multi-select-placeholder"><?php _e('Select users...', 'learndash-interactive-training'); ?></span>
                                                    <span class="ld-multi-select-arrow">▼</span>
                                                </div>
                                                <div class="ld-multi-select-dropdown">
                                                    <div class="ld-multi-select-search">
                                                        <input type="text" class="ld-search-input" placeholder="<?php _e('Search users...', 'learndash-interactive-training'); ?>">
                                                    </div>
                                                    <div class="ld-multi-select-options"></div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="ld-filter-actions">
                                        <button class="button button-primary ld-apply-filter" data-filter-type="all-users"><?php _e('Apply Filter', 'learndash-interactive-training'); ?></button>
                                        <button class="button ld-reset-filter" data-filter-type="all-users"><?php _e('Reset', 'learndash-interactive-training'); ?></button>
                                    </div>
                                </div>
                            </div>
                            <!-- Data Display Area -->
                            <div class="ld-data-display-area">
                                <div class="ld-loading" style="display: none;">
                                    <div class="spinner"></div>
                                    <p><?php _e('Loading data...', 'learndash-interactive-training'); ?></p>
                                </div>
                                <div class="ld-data-table-container">
                                    <table class="ld-data-table">
                                        <thead>
                                            <tr>
                                                <th><?php _e('Name', 'learndash-interactive-training'); ?></th>
                                                <th><?php _e('סך אימוני הדרך', 'learndash-interactive-training'); ?></th>
                                                <th><?php _e('הציון הממוצע שלי', 'learndash-interactive-training'); ?></th>
                                                <th><?php _e('זמן ממוצע לשאלה', 'learndash-interactive-training'); ?></th>
                                                <th><?php _e('מדד תוחן מנטלי', 'learndash-interactive-training'); ?></th>
                                                <th><?php _e('Actions', 'learndash-interactive-training'); ?></th>
                                            </tr>
                                        </thead>
                                        <tbody></tbody>
                                    </table>
                                </div>
                                <div class="ld-pagination"></div>
                            </div>
                        </div>
                        
                        <!-- All Courses Filter -->
                        <div class="ld-filter-panel" id="all-courses-filter-panel" style="display: none;">
                            <div class="ld-filter-card">
                                <div class="ld-filter-header">
                                    <h3><?php _e('Course Filters', 'learndash-interactive-training'); ?></h3>
                                </div>
                                <div class="ld-filter-content">
                                    <div class="ld-filter-row">
                                        <div class="ld-filter-group">
                                            <label for="all-courses-multi-select"><?php _e('Select Courses', 'learndash-interactive-training'); ?></label>
                                            <div class="ld-multi-select-container">
                                                <div class="ld-multi-select-trigger">
                                                    <span class="ld-multi-select-placeholder"><?php _e('Select courses...', 'learndash-interactive-training'); ?></span>
                                                    <span class="ld-multi-select-arrow">▼</span>
                                                </div>
                                                <div class="ld-multi-select-dropdown">
                                                    <div class="ld-multi-select-search">
                                                        <input type="text" class="ld-search-input" placeholder="<?php _e('Search courses...', 'learndash-interactive-training'); ?>">
                                                    </div>
                                                    <div class="ld-multi-select-options"></div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="ld-filter-actions">
                                        <button class="button button-primary ld-apply-filter" data-filter-type="all-courses"><?php _e('Apply Filter', 'learndash-interactive-training'); ?></button>
                                        <button class="button ld-reset-filter" data-filter-type="all-courses"><?php _e('Reset', 'learndash-interactive-training'); ?></button>
                                    </div>
                                </div>
                            </div>
                            <!-- Data Display Area -->
                            <div class="ld-data-display-area">
                                <div class="ld-loading" style="display: none;">
                                    <div class="spinner"></div>
                                    <p><?php _e('Loading data...', 'learndash-interactive-training'); ?></p>
                                </div>
                                <div class="ld-data-table-container">
                                    <table class="ld-data-table">
                                        <thead>
                                            <tr>
                                                <th><?php _e('שם הקורס', 'learndash-interactive-training'); ?></th>
                                                <th><?php _e('סך כל אימוני הדרך', 'learndash-interactive-training'); ?></th>
                                                <th><?php _e('ממוצע הציונים של כלל הנבחנים', 'learndash-interactive-training'); ?></th>
                                                <th class="text-center"><?php _e('סה״כ משתמשים שנבחנו בקורס', 'learndash-interactive-training'); ?></th>
                                            </tr>
                                        </thead>
                                        <tbody></tbody>
                                    </table>
                                </div>
                                <div class="ld-pagination"></div>
                            </div>
                        </div>
                        
                        <!-- All Quizzes Filter -->
                        <div class="ld-filter-panel" id="all-quizzes-filter-panel" style="display: none;">
                            <div class="ld-filter-card">
                                <div class="ld-filter-header">
                                    <h3><?php _e('Quiz Filters', 'learndash-interactive-training'); ?></h3>
                                </div>
                                <div class="ld-filter-content">
                                    <div class="ld-filter-row">
                                        <div class="ld-filter-group">
                                            <label for="all-quizzes-multi-select"><?php _e('Select Quizzes', 'learndash-interactive-training'); ?></label>
                                            <div class="ld-multi-select-container">
                                                <div class="ld-multi-select-trigger">
                                                    <span class="ld-multi-select-placeholder"><?php _e('Select quizzes...', 'learndash-interactive-training'); ?></span>
                                                    <span class="ld-multi-select-arrow">▼</span>
                                                </div>
                                                <div class="ld-multi-select-dropdown">
                                                    <div class="ld-multi-select-search">
                                                        <input type="text" class="ld-search-input" placeholder="<?php _e('Search quizzes...', 'learndash-interactive-training'); ?>">
                                                    </div>
                                                    <div class="ld-multi-select-options"></div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="ld-filter-actions">
                                        <button class="button button-primary ld-apply-filter" data-filter-type="all-quizzes"><?php _e('Apply Filter', 'learndash-interactive-training'); ?></button>
                                        <button class="button ld-reset-filter" data-filter-type="all-quizzes"><?php _e('Reset', 'learndash-interactive-training'); ?></button>
                                    </div>
                                </div>
                            </div>
                            <!-- Data Display Area -->
                            <div class="ld-data-display-area">
                                <div class="ld-loading" style="display: none;">
                                    <div class="spinner"></div>
                                    <p><?php _e('Loading data...', 'learndash-interactive-training'); ?></p>
                                </div>
                                <div class="ld-data-table-container">
                                    <table class="ld-data-table">
                                        <thead>
                                            <tr>
                                                <th><?php _e('שם האימון', 'learndash-interactive-training'); ?></th>
                                                <th><?php _e('סה״כ שאלות', 'learndash-interactive-training'); ?></th>
                                                <th><?php _e('ציון מממוצע', 'learndash-interactive-training'); ?></th>
                                                <th><?php _e('סה״כ משתמשים', 'learndash-interactive-training'); ?></th>
                                                <th><?php _e('זמן ממוצע לשאלה', 'learndash-interactive-training'); ?></th>
                                                <th><?php _e('משתמשים שניגשו', 'learndash-interactive-training'); ?></th>
                                            </tr>
                                        </thead>
                                        <tbody></tbody>
                                    </table>
                                </div>
                                <div class="ld-pagination"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </main>
</div>