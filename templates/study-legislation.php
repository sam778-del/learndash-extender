<?php
if (!defined('ABSPATH')) {
    exit;
}

if (!is_user_logged_in()) {
    auth_redirect();
    exit;
}

require_once LD_INTERACTIVE_TRAINING_PLUGIN_DIR . 'includes/class-ld-extender-data.php';
require_once LD_INTERACTIVE_TRAINING_PLUGIN_DIR . 'includes/class-ld-woocommerce-integration.php';

$search_term = isset($_GET['search']) ? sanitize_text_field($_GET['search']) : '';
$debug_enabled = isset($_GET['debug']) && strtolower((string) $_GET['debug']) === 'true' && is_page('learndash-extender');
$courses = LD_Extender_Data::get_user_courses([], $search_term, 'true_false');

if ($debug_enabled) {
    echo '<script>console.log("study_legislation_courses", ' . wp_json_encode($courses) . ');</script>';
}

// Debug info - gather data
$current_user = wp_get_current_user();
$user_id = get_current_user_id();
$user_roles = $current_user->roles;
$is_privileged = LD_Extender_Data::user_has_privileged_role($user_id);
$is_restricted = LD_Extender_Data::user_is_restricted_role($user_id);

$all_course_ids = [];
$debug_access_info = [];

if ($debug_enabled) {
    $all_course_ids = get_posts([
        'post_type' => 'sfwd-courses',
        'post_status' => ['publish', 'private'],
        'posts_per_page' => -1,
        'fields' => 'ids'
    ]);
    if (method_exists('LD_Extender_Data', 'get_accessible_courses_debug_info')) {
        $debug_access_info = LD_Extender_Data::get_accessible_courses_debug_info($user_id);
    } else {
        $woo_integration = new LD_WooCommerce_Integration($user_id);
        $legacy_ids = (array) $woo_integration->get_user_full_access_courses();
        $debug_access_info = [
            'user_id' => $user_id,
            'is_privileged' => $is_privileged,
            'learndash' => [],
            'woo' => $legacy_ids,
            'merged' => $legacy_ids,
            'counts' => [
                'learndash' => 0,
                'woo' => count($legacy_ids),
                'merged' => count($legacy_ids),
            ],
            'courses' => [],
            'warning' => 'get_accessible_courses_debug_info is missing in this deployment',
        ];
    }
}

$template_path = LD_INTERACTIVE_TRAINING_PLUGIN_DIR . 'templates/parts/';

include_once($template_path . 'extender-header.php');

if (isset($_GET['locked']) && $_GET['locked'] == 1) {
    echo '<div style="text-align:center;margin:60px auto;font-size:1.3em;color:#b00;font-weight:600;">לא ניתן להיכנס לאותו מבחן פעמיים. אנא פנה למנהל המערכת במידת הצורך.</div>';
    return;
}
?>
<div class="main_wrapper">
    <div class="custom_width">
        <div class="row justify-content-end">
            <div class="col-xl-4 sidebar_position">
                <?php include_once($template_path . 'extender-sidebar.php'); ?>
            </div>
            <div class="col-xl-9">
                <div class="default_wrapper">
                    <div class="text-center">
                    <h2 class="text02 font400">לימוד חקיקה לפרק הדין המהותי</h2>
                    <h3 class="text01 mt_15 font400">נושא</h3>
                    <div class="pratice_notice">
                        <div class="pratice_notice-icon">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="12" cy="12" r="10"></circle>
                                <line x1="12" y1="16" x2="12" y2="12"></line>
                                <line x1="12" y1="8" x2="12.01" y2="8"></line>
                            </svg>
                        </div>
                        <p class="pratice_notice-text">שימו לב: כל אשכול אימון ניתן לתרגול פעם אחת בלבד. בחרו בקפידה ותרגלו כשאתם מוכנים!</p>
                    </div>
                    </div>
                    <div class="row mt_20 justify-content-center custom_row2">
                    <?php if (empty($courses)): ?>
                        <div class="col-12 text-center mt-4">
                            <p style="font-size: 1.2em; color: #666;">אין קורסים זמינים בקטגוריה זו</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($courses as $course): ?>
                            <div class="col-lg-3 col-md-4 col-sm-6 col-6 custom_col2 mt_20">
                                <a data-toggle="modal" data-target="#subject_law" href="#" class="yes_no_archive_item" 
                                   data-course-id="<?php echo esc_attr($course['id']); ?>"
                                   data-course-title="<?php echo esc_attr($course['title']); ?>">
                                    <p class="yes_no_bold"><?php echo esc_html($course['title']); ?></p>
                                    <?php 
                                    $total_quizzes = !empty($course['quizzes']) ? count($course['quizzes']) : 0;
                                    $completed_quizzes = 0;
                                    
                                    foreach ($course['quizzes'] as $quiz) {
                                        if ($quiz['status']['status'] === 'completed') {
                                            $completed_quizzes++;
                                        }
                                    }
                                    
                                    $percentage = $total_quizzes > 0 ? round(($completed_quizzes / $total_quizzes) * 100) : 0;
                                    ?>
                                    <p class="mt_32"><?php echo esc_html($completed_quizzes . '/' . $total_quizzes); ?> אימונים</p>
                                    <div class="progress mt_10">
                                    <span><?php echo esc_html($percentage); ?>%</span> 
                                    <div class="progress-bar" role="progressbar" style="width: <?php echo esc_attr($percentage); ?>%;" aria-valuenow="<?php echo esc_attr($percentage); ?>" aria-valuemin="0" aria-valuemax="100"></div>
                                    </div>
                                </a>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php if ($debug_enabled): ?>
<!-- Debug Info - Click to toggle -->
<div style="position: fixed; bottom: 10px; right: 10px; z-index: 9999;">
    <button id="toggle-debug" style="background: #333; color: #fff; border: none; padding: 10px 15px; border-radius: 5px; cursor: pointer; font-size: 12px;">
        🔍 Debug Info
    </button>
</div>

<div id="debug-info" style="display: none; position: fixed; top: 50%; left: 50%; transform: translate(-50%, -50%); background: white; border: 3px solid #333; padding: 20px; max-width: 90%; max-height: 80%; overflow: auto; z-index: 10000; box-shadow: 0 4px 20px rgba(0,0,0,0.3); direction: ltr; text-align: left;">
    <button id="close-debug" style="position: absolute; top: 10px; left: 10px; background: #f44336; color: white; border: none; padding: 5px 10px; border-radius: 3px; cursor: pointer;">Close</button>
    
    <h3 style="margin-top: 0; color: #333; border-bottom: 2px solid #333; padding-bottom: 10px;">Debug Information - Study Legislation</h3>
    
    <h4 style="color: #0073aa; margin-top: 20px;">User Info:</h4>
    <pre style="background: #f5f5f5; padding: 10px; border-radius: 3px; overflow-x: auto; font-size: 11px;"><?php
        echo "User ID: " . $user_id . "\n";
        echo "Username: " . $current_user->user_login . "\n";
        echo "Email: " . $current_user->user_email . "\n";
        echo "Roles: " . implode(', ', $user_roles) . "\n";
        echo "Is Privileged Role: " . ($is_privileged ? 'YES' : 'NO') . "\n";
        echo "Is Restricted Role: " . ($is_restricted ? 'YES' : 'NO') . "\n";
    ?></pre>

    <h4 style="color: #0073aa;">All Courses in System:</h4>
    <pre style="background: #f5f5f5; padding: 10px; border-radius: 3px; overflow-x: auto; font-size: 11px;"><?php
        echo "Total Courses (publish + private): " . count($all_course_ids) . "\n\n";
        foreach ($all_course_ids as $cid) {
            $course_post = get_post($cid);
            echo "ID: {$cid} | Status: {$course_post->post_status} | Title: {$course_post->post_title}\n";
        }
    ?></pre>

    <h4 style="color: #0073aa;">Accessible Course IDs for This User:</h4>
    <pre style="background: #f5f5f5; padding: 10px; border-radius: 3px; overflow-x: auto; font-size: 11px;"><?php
        $merged_ids = $debug_access_info['merged'] ?? [];
        $counts = $debug_access_info['counts'] ?? ['learndash' => 0, 'woo' => 0, 'merged' => 0];
        echo "Learndash Count: {$counts['learndash']}\n";
        echo "Woo Count: {$counts['woo']}\n";
        echo "Merged Count: {$counts['merged']}\n";
        echo "Merged IDs: " . (empty($merged_ids) ? '(none)' : implode(', ', $merged_ids)) . "\n\n";
        foreach (($debug_access_info['courses'] ?? []) as $course_row) {
            echo "ID: {$course_row['id']} | Status: {$course_row['status']} | Title: {$course_row['title']}\n";
        }
    ?></pre>

    <h4 style="color: #0073aa;">Courses Returned by get_user_courses():</h4>
    <pre style="background: #f5f5f5; padding: 10px; border-radius: 3px; overflow-x: auto; font-size: 11px;"><?php
        echo "Total Courses Returned: " . count($courses) . "\n\n";
        if (empty($courses)) {
            echo "NO COURSES FOUND!\n";
            echo "This means either:\n";
            echo "1. User has no accessible courses\n";
            echo "2. Courses have no quizzes with type 'true_false'\n";
            echo "3. Filter is excluding all courses\n";
        } else {
            foreach ($courses as $course) {
                echo "=================================\n";
                echo "Course ID: {$course['id']}\n";
                echo "Title: {$course['title']}\n";
                echo "Total Quizzes: " . count($course['quizzes']) . "\n";
                if (!empty($course['quizzes'])) {
                    echo "Quizzes:\n";
                    foreach ($course['quizzes'] as $quiz) {
                        echo "  - Quiz ID: {$quiz['id']} | Title: {$quiz['title']}\n";
                        echo "    Status: {$quiz['status']['status']} | Score: {$quiz['score']}\n";
                        echo "    Tags: " . implode(', ', $quiz['tags']) . "\n";
                    }
                }
                echo "\n";
            }
        }
    ?></pre>

    <h4 style="color: #0073aa;">Raw Data (JSON):</h4>
    <pre style="background: #f5f5f5; padding: 10px; border-radius: 3px; overflow-x: auto; font-size: 10px; max-height: 300px;"><?php
        echo json_encode([
            'user' => [
                'id' => $user_id,
                'username' => $current_user->user_login,
                'roles' => $user_roles,
                'is_privileged' => $is_privileged,
                'is_restricted' => $is_restricted,
            ],
            'all_course_ids' => $all_course_ids,
            'accessible_course_debug' => $debug_access_info,
            'courses_with_quizzes' => $courses,
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    ?></pre>
</div>

<script>
    document.getElementById('toggle-debug').addEventListener('click', function() {
        var debugDiv = document.getElementById('debug-info');
        debugDiv.style.display = debugDiv.style.display === 'none' ? 'block' : 'none';
    });
    
    document.getElementById('close-debug').addEventListener('click', function() {
        document.getElementById('debug-info').style.display = 'none';
    });
</script>
<?php endif; ?>

<?php
    include_once($template_path . 'extender-footer.php');
    include_once($template_path . 'extender-legislation-modals.php');
?>
