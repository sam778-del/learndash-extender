<?php
if (!defined('ABSPATH')) {
    exit;
}

wp_nonce_field('ld_user_management_nonce', '_wpnonce');
?>
<div class="wrap ld-interactive-user-management">
    <h1><?php _e('User Management', 'learndash-interactive-training'); ?></h1>
    
    <div class="user-management-container">
        <div class="user-search-section">
            <h2><?php _e('Search Users', 'learndash-interactive-training'); ?></h2>
            <div class="search-form">
                <input type="text" id="user-search-input" placeholder="<?php _e('Search by name, email, or ID...', 'learndash-interactive-training'); ?>" class="regular-text">
                <button type="button" id="user-search-btn" class="button"><?php _e('Search', 'learndash-interactive-training'); ?></button>
                <button type="button" id="user-search-reset" class="button"><?php _e('Reset', 'learndash-interactive-training'); ?></button>
            </div>
        </div>
        
        <div class="user-list-section">
            <h2><?php _e('User List', 'learndash-interactive-training'); ?></h2>
            <div class="user-list-table-wrapper">
                <table class="wp-list-table widefat fixed striped user-management-table">
                    <thead>
                        <tr>
                            <th scope="col" class="manage-column column-user"><?php _e('User', 'learndash-interactive-training'); ?></th>
                            <th scope="col" class="manage-column column-email"><?php _e('Email', 'learndash-interactive-training'); ?></th>
                            <th scope="col" class="manage-column column-quizzes"><?php _e('Quiz Progress', 'learndash-interactive-training'); ?></th>
                            <th scope="col" class="manage-column column-actions"><?php _e('Actions', 'learndash-interactive-training'); ?></th>
                        </tr>
                    </thead>
                    <tbody id="user-list-tbody">
                        <tr>
                            <td colspan="4" class="no-users-message"><?php _e('Loading users...', 'learndash-interactive-training'); ?></td>
                        </tr>
                    </tbody>
                </table>
                <div class="tablenav bottom">
                    <div class="tablenav-pages" id="user-pagination">
                        <span class="displaying-num"></span>
                        <span class="pagination-links">
                            <span class="tablenav-pages-navspan button" id="table-paging"></span>
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div id="user-modal" class="ld-user-modal" style="display:none;">
        <div class="ld-modal-content">
            <div class="ld-modal-header">
                <h3 id="modal-title"><?php _e('User Quiz Management', 'learndash-interactive-training'); ?></h3>
                <span class="ld-modal-close">&times;</span>
            </div>
            <div class="ld-modal-body">
                <div class="user-info">
                    <h4><?php _e('User Information', 'learndash-interactive-training'); ?></h4>
                    <div class="user-details">
                        <p><strong><?php _e('Name:', 'learndash-interactive-training'); ?></strong> <span id="modal-user-name"></span></p>
                        <p><strong><?php _e('Email:', 'learndash-interactive-training'); ?></strong> <span id="modal-user-email"></span></p>
                    </div>
                </div>
                
                <div class="quiz-progress-section">
                    <h4><?php _e('Quiz Progress', 'learndash-interactive-training'); ?></h4>
                    <div class="ld-quiz-tabs">
                        <ul class="ld-quiz-tab-links" style="direction:rtl;">
                            <li class="active"><a href="#" data-quiz-type="summary">אימון מסכם</a></li>
                            <li><a href="#" data-quiz-type="true_false">נכון / לא נכון</a></li>
                            <li><a href="#" data-quiz-type="exam">בחינות</a></li>
                        </ul>
                        <div class="ld-quiz-tab-content" style="direction:rtl; text-align:right;">
                            <div class="quiz-list" id="modal-quiz-list">
                                <p><?php _e('Loading quiz data...', 'learndash-interactive-training'); ?></p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="action-section">
                    <h4><?php _e('Reset Actions', 'learndash-interactive-training'); ?></h4>
                    <div class="reset-actions">
                        <button type="button" id="reset-all-quizzes" class="button button-danger"><?php _e('Reset All Quiz Progress', 'learndash-interactive-training'); ?></button>
                        <p class="description"><?php _e('This will reset all quiz progress for this user.', 'learndash-interactive-training'); ?></p>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div id="confirmation-modal" class="ld-confirmation-modal" style="display:none;">
        <div class="ld-modal-content">
            <div class="ld-modal-header">
                <h3><?php _e('Confirm Reset', 'learndash-interactive-training'); ?></h3>
            </div>
            <div class="ld-modal-body">
                <p id="confirmation-message"></p>
                <div class="confirmation-actions">
                    <button type="button" id="confirm-reset" class="button button-primary"><?php _e('Confirm', 'learndash-interactive-training'); ?></button>
                    <button type="button" id="cancel-reset" class="button"><?php _e('Cancel', 'learndash-interactive-training'); ?></button>
                </div>
            </div>
        </div>
    </div>
    
    <div id="reset-progress" class="ld-reset-progress" style="display:none;">
        <div class="user-progress-bar-container">
            <div class="progress-bar"></div>
        </div>
        <p id="reset-status"></p>
    </div>
</div>

<style>
.ld-interactive-user-management {
    margin: 20px 0;
}

.user-management-container {
    background: #fff;
    border: 1px solid #ccd0d4;
    box-shadow: 0 1px 1px rgba(0,0,0,.04);
    margin-top: 20px;
}

.user-search-section,
.user-list-section {
    padding: 20px;
    border-bottom: 1px solid #e1e1e1;
}

.user-list-section:last-child {
    border-bottom: none;
}

.user-search-section h2,
.user-list-section h2 {
    margin-top: 0;
    margin-bottom: 15px;
    font-size: 1.3em;
}

.search-form {
    display: flex;
    gap: 10px;
    align-items: center;
}

.search-form input {
    flex: 1;
    max-width: 400px;
}

.user-management-table {
    margin-top: 10px;
}

.user-management-table th {
    font-weight: 600;
}

.user-management-table td {
    vertical-align: middle;
}

.user-info-cell {
    display: flex;
    align-items: center;
    gap: 10px;
}

.user-avatar {
    width: 32px;
    height: 32px;
    border-radius: 50%;
    background: #f0f0f1;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 600;
    color: #50575e;
}

.quiz-progress-badge {
    display: inline-block;
    padding: 3px 8px;
    border-radius: 3px;
    font-size: 12px;
    font-weight: 600;
}

.quiz-progress-completed {
    background: #d4edda;
    color: #155724;
}

.quiz-progress-in-progress {
    background: #fff3cd;
    color: #856404;
}

.quiz-progress-not-attempted {
    background: #f8d7da;
    color: #721c24;
}

.action-buttons {
    display: flex;
    gap: 5px;
}

.ld-user-modal,
.ld-confirmation-modal {
    position: fixed;
    z-index: 100000;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0,0,0,0.5);
}

.ld-modal-content {
    background-color: #fefefe;
    margin: 5% auto;
    padding: 0;
    border: 1px solid #888;
    border-radius: 4px;
    width: 80%;
    max-width: 800px;
    max-height: 90vh;
    overflow-y: auto;
}

.ld-modal-header {
    background: #f8f9fa;
    padding: 15px 20px;
    border-bottom: 1px solid #dee2e6;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.ld-modal-header h3 {
    margin: 0;
    font-size: 1.2em;
}

.ld-modal-close {
    color: #aaa;
    font-size: 28px;
    font-weight: bold;
    cursor: pointer;
}

.ld-modal-close:hover {
    color: #000;
}

.ld-modal-body {
    padding: 20px;
}

.user-info,
.quiz-progress-section,
.action-section {
    margin-bottom: 25px;
}

.user-info h4,
.quiz-progress-section h4,
.action-section h4 {
    margin-top: 0;
    margin-bottom: 10px;
    font-size: 1.1em;
    color: #23282d;
}

.user-details p {
    margin: 5px 0;
}

.quiz-item {
    background: #f8f9fa;
    border: 1px solid #dee2e6;
    border-radius: 4px;
    padding: 15px;
    margin-bottom: 10px;
}

.quiz-item-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 10px;
}

.quiz-title {
    font-weight: 600;
    margin: 0;
}

.quiz-status {
    font-size: 12px;
    padding: 3px 8px;
    border-radius: 3px;
    font-weight: 600;
}

.quiz-details {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 10px;
    margin-bottom: 10px;
}

.quiz-detail {
    font-size: 13px;
}

.quiz-progress-bar-container {
    position: relative;
    width: 100%;
    height: 20px;
    background-color: #f0f0f1;
    border-radius: 10px;
    overflow: hidden;
    margin-top: 5px;
}

.quiz-progress-bar {
    height: 100%;
    background-color: #2271b1;
    border-radius: 10px;
    transition: width 0.3s ease;
}

.quiz-progress-percentage {
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    color: #50575e;
    font-weight: 600;
    font-size: 12px;
}

.reset-actions {
    background: #fef7f7;
    border: 1px solid #fcf0f0;
    border-radius: 4px;
    padding: 15px;
}

.button-danger {
    background: #d63638;
    color: #fff;
    border: 1px solid #d63638;
}

.button-danger:hover {
    background: #c42225;
    border-color: #c42225;
}

.description {
    margin: 10px 0 0 0;
    font-style: italic;
    color: #646970;
    font-size: 13px;
}

.confirmation-actions {
    display: flex;
    gap: 10px;
    justify-content: flex-end;
    margin-top: 20px;
}

.ld-reset-progress {
    position: fixed;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    background: #fff;
    border: 1px solid #ccc;
    border-radius: 4px;
    padding: 20px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    z-index: 100001;
}

.progress-bar-container {
    width: 300px;
    height: 20px;
    background: #f0f0f1;
    border: 1px solid #dcdcde;
    border-radius: 3px;
    margin-bottom: 10px;
}

.progress-bar {
    height: 100%;
    background: #2271b1;
    border-radius: 3px;
    width: 0%;
    transition: width 0.3s ease;
}

#reset-status {
    margin: 0;
    text-align: center;
    font-weight: 600;
}

.no-users-message {
    text-align: center;
    padding: 20px;
    color: #646970;
}

.tablenav-pages {
    margin-top: 10px;
}

.displaying-num {
    margin-right: 10px;
}

.pagination-links {
    display: flex;
    gap: 5px;
}

.tablenav-pages-navspan {
    padding: 0 10px;
    line-height: 26px;
    text-decoration: none;
    border: 1px solid #ccc;
    background: #f7f7f7;
    border-radius: 3px;
}

.tablenav-pages-navspan:hover {
    background: #e7e7e7;
}

@media screen and (max-width: 782px) {
    .search-form {
        flex-direction: column;
        align-items: stretch;
    }
    
    .search-form input {
        max-width: 100%;
    }
    
    .ld-modal-content {
        width: 95%;
        margin: 10px auto;
    }
    
    .quiz-details {
        grid-template-columns: 1fr;
    }
}

/* Tabs CSS */
.ld-quiz-tabs {
    margin-top: 15px;
}
.ld-quiz-tab-links {
    margin: 0;
    padding: 0;
    list-style: none;
    display: flex;
    border-bottom: 1px solid #ccc;
    background: #f8f9fa;
    padding-top: 10px;
    padding-right: 10px;
}
.ld-quiz-tab-links li {
    margin: 0;
    margin-bottom: -1px;
}
.ld-quiz-tab-links li a {
    display: block;
    padding: 10px 15px;
    text-decoration: none;
    color: #555;
    background: #f1f1f1;
    border: 1px solid #ccc;
    border-bottom: none;
    margin-left: 5px;
    border-radius: 4px 4px 0 0;
}
.ld-quiz-tab-links li.active a {
    background: #fff;
    color: #000;
    font-weight: bold;
    border-bottom-color: #fff;
}
.ld-quiz-tab-content {
    background: #fff;
    border: 1px solid #ccc;
    border-top: none;
    padding: 15px;
}
</style>