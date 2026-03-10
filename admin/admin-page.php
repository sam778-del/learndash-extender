<?php
/**
 * Admin page for LearnDash Interactive Training
 */
if (!defined("WPINC")) {
    die;
}
?>

<div class="wrap">
    <h1><?php echo esc_html(get_admin_page_title()); ?></h1>
    
    <div class="ld-interactive-admin-container">
        <div class="ld-interactive-admin-card">
            <h2><?php _e("Plugin Overview", "learndash-interactive-training"); ?></h2>
            <p><?php _e("LearnDash Interactive Training enhances your LearnDash quizzes with:", "learndash-interactive-training"); ?></p>
            <ul>
                <li><?php _e("Confidence tracking to see how confident users are in their answers", "learndash-interactive-training"); ?></li>
                <li><?php _e("Response timing to measure how quickly users answer questions", "learndash-interactive-training"); ?></li>
                <li><?php _e("Improved quiz UI with new question display types", "learndash-interactive-training"); ?></li>
            </ul>
        </div>
        
        <div class="ld-interactive-admin-card">
            <h2><?php _e("Usage Instructions", "learndash-interactive-training"); ?></h2>
            <p><?php _e("To use the enhanced quiz interfaces:", "learndash-interactive-training"); ?></p>
            <ol>
                <li><?php _e("Create quizzes in LearnDash as normal", "learndash-interactive-training"); ?></li>
                <li><?php _e("Access the enhanced quiz interface at:", "learndash-interactive-training"); ?> <code><?php echo home_url("learndash-extender/quiz/QUIZ_ID"); ?></code></li>
                <li><?php _e("Replace QUIZ_ID with your actual quiz ID", "learndash-interactive-training"); ?></li>
            </ol>
        </div>
    </div>
</div>