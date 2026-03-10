<?php
if (!defined('ABSPATH')) {
    exit;
}

if (!is_user_logged_in()) {
    auth_redirect();
    exit;
}

// require_once LD_INTERACTIVE_TRAINING_PLUGIN_DIR . 'includes/class-ld-extender-data.php';
// require_once LD_INTERACTIVE_TRAINING_PLUGIN_DIR . 'includes/class-ld-woocommerce-integration.php';

// Get search term if any
$search_term = isset($_GET['search']) ? sanitize_text_field($_GET['search']) : '';
$debug_enabled = isset($_GET['debug']) && strtolower((string) $_GET['debug']) === 'true' && is_page('learndash-extender');

// Debug info - gather data
$current_user = wp_get_current_user();
$user_id = get_current_user_id();
$user_roles = $current_user->roles;
$is_privileged = LD_Extender_Data::user_has_privileged_role($user_id);
$is_restricted = LD_Extender_Data::user_is_restricted_role($user_id);

$debug_access_info = [];
$debug_entitled_course_lines = [];
$debug_visible_course_lines = [];
$debug_private_audit_lines = [];
$debug_private_missing_lines = [];
$debug_group_lines = [];

if ($debug_enabled) {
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

    $entitled_course_ids = $debug_access_info['merged'] ?? [];
    foreach ($entitled_course_ids as $course_id) {
        $course_post = get_post($course_id);
        if (!$course_post) {
            continue;
        }

        $course_quizzes = LD_Extender_Data::get_course_quizzes((int) $course_id, $user_id, [], '', false);
        $quiz_titles = [];
        foreach ($course_quizzes as $quiz) {
            if (!empty($quiz['title'])) {
                $quiz_titles[] = $quiz['title'];
            }
        }

        $debug_entitled_course_lines[] = '[ID ' . $course_id . '][' . $course_post->post_status . '] ' . $course_post->post_title . ': ' . (empty($quiz_titles) ? '(ללא מבחנים)' : implode(', ', $quiz_titles));
    }
}

// Get courses for both tabs
$diuni_courses = LD_Extender_Data::get_user_courses(['דיוני', 'פרק הדין הדיוני', 'הכל'], $search_term);
$mahuti_courses = LD_Extender_Data::get_user_courses(['מהותי', 'פרק הדין המהותי', 'הכל'], $search_term);

if ($debug_enabled && function_exists('ld_log')) {
    $visible_courses_map = [];
    foreach (array_merge($diuni_courses, $mahuti_courses) as $course) {
        if (!isset($course['id'], $course['title'])) {
            continue;
        }
        $course_post = get_post((int) $course['id']);
        $visible_courses_map[$course['id']] = [
            'id' => (int) $course['id'],
            'title' => $course['title'],
            'status' => $course_post ? $course_post->post_status : 'unknown',
        ];
    }
    foreach ($visible_courses_map as $course_row) {
        $debug_visible_course_lines[] = '[ID ' . $course_row['id'] . '][' . $course_row['status'] . '] ' . $course_row['title'];
    }

    $ld_ids = array_map('intval', (array) ($debug_access_info['learndash'] ?? []));
    $woo_ids = array_map('intval', (array) ($debug_access_info['woo'] ?? []));
    $merged_ids = array_map('intval', (array) ($debug_access_info['merged'] ?? []));
    $visible_ids = array_map('intval', array_keys($visible_courses_map));

    $ld_lookup = array_fill_keys($ld_ids, true);
    $woo_lookup = array_fill_keys($woo_ids, true);
    $merged_lookup = array_fill_keys($merged_ids, true);
    $visible_lookup = array_fill_keys($visible_ids, true);

    $woo_debug = new LD_WooCommerce_Integration($user_id);
    $user_group_ids = (array) $woo_debug->get_user_groups();
    $group_course_lookup = [];
    $full_access_group_course_lookup = [];

    foreach ($user_group_ids as $group_id) {
        $group_id = (int) $group_id;
        if ($group_id <= 0) {
            continue;
        }

        $group_title = get_the_title($group_id);
        $is_group_full_access = $woo_debug->is_group_full_access($group_id);
        $full_access_debug_values = $woo_debug->get_group_full_access_debug_values($group_id);
        $raw_group_courses = function_exists('learndash_get_group_courses_list')
            ? (array) learndash_get_group_courses_list($group_id)
            : [];

        $group_course_ids = [];
        foreach ($raw_group_courses as $course_item) {
            if (is_numeric($course_item)) {
                $course_id = absint($course_item);
            } elseif (is_object($course_item) && isset($course_item->ID)) {
                $course_id = absint($course_item->ID);
            } elseif (is_array($course_item) && isset($course_item['ID'])) {
                $course_id = absint($course_item['ID']);
            } else {
                $course_id = 0;
            }

            if ($course_id > 0) {
                $group_course_ids[] = $course_id;
                $group_course_lookup[$course_id] = true;
                if ($is_group_full_access) {
                    $full_access_group_course_lookup[$course_id] = true;
                }
            }
        }

        $debug_group_lines[] = '[Group ' . $group_id . '] '
            . ($group_title ?: '(ללא שם)')
            . ' | full_access: ' . ($is_group_full_access ? 'כן' : 'לא')
            . ' | courses: ' . (empty($group_course_ids) ? '(none)' : implode(', ', array_values(array_unique($group_course_ids))))
            . ' | raw_full_access_values: ' . wp_json_encode($full_access_debug_values, JSON_UNESCAPED_UNICODE);
    }

    if (empty($debug_group_lines)) {
        $debug_group_lines[] = '(למשתמשת אין קבוצות LearnDash)';
    }

    $private_course_ids = get_posts([
        'post_type' => 'sfwd-courses',
        'post_status' => ['private'],
        'posts_per_page' => -1,
        'fields' => 'ids',
    ]);

    foreach ($private_course_ids as $private_course_id) {
        $private_course_id = (int) $private_course_id;
        $course_post = get_post($private_course_id);
        if (!$course_post) {
            continue;
        }

        $is_in_ld = isset($ld_lookup[$private_course_id]);
        $is_in_woo = isset($woo_lookup[$private_course_id]);
        $is_entitled = isset($merged_lookup[$private_course_id]);
        $is_visible = isset($visible_lookup[$private_course_id]);
        $is_in_any_user_group = isset($group_course_lookup[$private_course_id]);
        $is_in_full_access_group = isset($full_access_group_course_lookup[$private_course_id]);

        $course_quizzes = LD_Extender_Data::get_course_quizzes($private_course_id, $user_id, [], '', false);
        $quiz_count = count($course_quizzes);

        $reasons = [];
        if (!$is_entitled) {
            if (empty($user_group_ids)) {
                $reasons[] = 'למשתמשת אין קבוצות LearnDash';
            } elseif (!$is_in_any_user_group) {
                $reasons[] = 'הקורס לא משויך לאף קבוצה של המשתמשת';
            } elseif ($is_in_any_user_group && !$is_in_full_access_group) {
                $reasons[] = 'הקורס משויך לקבוצה של המשתמשת, אבל לקבוצה הזו אין full access';
            }

            if (!$is_in_ld && !$is_in_woo) {
                $reasons[] = 'לא משויך ב-LearnDash וגם לא ב-Woo/קבוצת full access';
            } elseif (!$is_in_ld) {
                $reasons[] = 'לא משויך ב-LearnDash';
            } elseif (!$is_in_woo) {
                $reasons[] = 'לא משויך ב-Woo/קבוצת full access';
            }
        }

        if ($is_entitled && !$is_visible) {
            if ($quiz_count === 0) {
                $reasons[] = 'אין מבחנים זמינים בקורס';
            } else {
                $reasons[] = 'נפל בסינון טאב/תגיות (דיוני/מהותי/הכל)';
            }
        }

        if ($search_term !== '' && stripos($course_post->post_title, $search_term) === false) {
            $reasons[] = 'לא תואם למונח החיפוש הנוכחי';
        }

        $line = '[ID ' . $private_course_id . '] '
            . $course_post->post_title
            . ' | זכאות: ' . ($is_entitled ? 'כן' : 'לא')
            . ' | מוצג ברשימה: ' . ($is_visible ? 'כן' : 'לא')
            . ' | בקבוצות משתמשת: ' . ($is_in_any_user_group ? 'כן' : 'לא')
            . ' | בקבוצת full access: ' . ($is_in_full_access_group ? 'כן' : 'לא')
            . ' | מבחנים: ' . $quiz_count;

        if (!empty($reasons)) {
            $line .= ' | סיבה: ' . implode('; ', $reasons);
        }

        $debug_private_audit_lines[] = $line;
        if (!$is_entitled || !$is_visible) {
            $debug_private_missing_lines[] = $line;
        }
    }

    ld_log('Road training results summary', [
        'user_id' => $user_id,
        'entitled_courses' => $debug_entitled_course_lines,
        'visible_courses' => $debug_visible_course_lines,
        'user_groups_audit' => $debug_group_lines,
        'private_audit' => $debug_private_audit_lines,
        'private_missing_or_hidden' => $debug_private_missing_lines,
    ]);
}

$template_path = LD_INTERACTIVE_TRAINING_PLUGIN_DIR . 'templates/parts/';

include_once($template_path . 'extender-header.php');
?>
<div class="main_wrapper">
    <div class="custom_width">
        <div class="row justify-content-end">
            <div class="col-xl-4 sidebar_position">
                <?php include_once($template_path . 'extender-sidebar.php'); ?>
            </div>
            <div class="col-xl-8">
                <div class="road_training_wrapper default_wrapper">
                    <div class="text-center">
                        <h2 class="text02 font400">אימונים מסכמים</h2>
                    </div>
                    <div class="row custom_row">
                        <div class="col-lg-8 custom_col">
                            <nav>
                                <div class="nav default" id="nav-tab" role="tablist">
                                    <button data-attr="02" class="nav-link <?php echo (!isset($_GET['tab']) || $_GET['tab'] == '02') ? 'active' : ''; ?>" id="nav-home-tab02" data-toggle="tab" data-target="#nav-home02" type="button" role="tab" aria-controls="nav-home02" aria-selected="<?php echo (!isset($_GET['tab']) || $_GET['tab'] == '02') ? 'true' : 'false'; ?>">הפרק המהותי</button>
                                    <button data-attr="01" class="nav-link <?php echo (isset($_GET['tab']) && $_GET['tab'] == '01') ? 'active' : ''; ?>" id="nav-home-tab01" data-toggle="tab" data-target="#nav-home01" type="button" role="tab" aria-controls="nav-home01" aria-selected="<?php echo (isset($_GET['tab']) && $_GET['tab'] == '01') ? 'true' : 'false'; ?>">הפרק הדיוני</button>
                                    <!-- <button data-attr="03" class="nav-link <?php echo (isset($_GET['tab']) && $_GET['tab'] == '03') ? 'active' : ''; ?>" id="nav-home-tab03" data-toggle="tab" data-target="#nav-home03" type="button" role="tab" aria-controls="nav-home03" aria-selected="<?php echo (isset($_GET['tab']) && $_GET['tab'] == '03') ? 'true' : 'false'; ?>">היסטורית אימונים</button> -->
                                </div>
                            </nav>
                        </div>
                        <div class="col-lg-4 custom_col">
                            <div class="search_item">
                                <form id="search-form" method="get">
                                    <button type="submit"><img src="<?php echo LD_INTERACTIVE_TRAINING_PLUGIN_URL; ?>assets/img/icon10.svg" alt="icon10"></button>
                                    <input type="text" id="search" name="search" placeholder="חיפוש נושא לימוד…" value="<?php echo esc_attr($search_term); ?>" />
                                    <input type="hidden" id="active-tab" name="tab" value="<?php echo isset($_GET['tab']) ? esc_attr($_GET['tab']) : '02'; ?>" />
                                </form>
                            </div>
                        </div>
                        <div class="col-12 custom_col">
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
                            <div class="tab-content" id="nav-tabContent">
                                <?php include_once($template_path . 'extender-tab-panel-01.php'); ?>
                                <?php include_once($template_path . 'extender-tab-panel-02.php'); ?>
                                <!-- <?php include_once($template_path . 'extender-tab-panel-03.php'); ?> -->
                            </div>
                        </div>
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
    
    <h3 style="margin-top: 0; color: #333; border-bottom: 2px solid #333; padding-bottom: 10px;">Debug Information - Road Training</h3>

    <h4 style="color: #0073aa; margin-top: 20px;">קורסים שהלקוח זכאי להם + רשימת מבחנים</h4>
    <pre style="background: #f5f5f5; padding: 10px; border-radius: 3px; overflow-x: auto; font-size: 11px;"><?php
        if (empty($debug_entitled_course_lines)) {
            echo "(לא נמצאו קורסים זכאים)";
        } else {
            foreach ($debug_entitled_course_lines as $line) {
                echo $line . "\n";
            }
        }
    ?></pre>

    <h4 style="color: #0073aa;">סיכום סטטוסים</h4>
    <pre style="background: #f5f5f5; padding: 10px; border-radius: 3px; overflow-x: auto; font-size: 11px;"><?php
        $entitled_private_count = 0;
        foreach (($debug_access_info['courses'] ?? []) as $course_row) {
            if (($course_row['status'] ?? '') === 'private') {
                $entitled_private_count++;
            }
        }

        $visible_private_count = 0;
        foreach ($debug_visible_course_lines as $visible_line) {
            if (strpos($visible_line, '[private]') !== false) {
                $visible_private_count++;
            }
        }

        echo "Private בזכאות: {$entitled_private_count}\n";
        echo "Private שמופיעים בפועל: {$visible_private_count}\n";
    ?></pre>

    <h4 style="color: #0073aa;">קורסים שמופיעים כרגע ברשימה בעמוד</h4>
    <pre style="background: #f5f5f5; padding: 10px; border-radius: 3px; overflow-x: auto; font-size: 11px;"><?php
        if (empty($debug_visible_course_lines)) {
            echo "(לא מוצגים קורסים כרגע)";
        } else {
            foreach ($debug_visible_course_lines as $course_title) {
                echo $course_title . "\n";
            }
        }
    ?></pre>

    <h4 style="color: #0073aa;">בדיקת קבוצות של המשתמשת</h4>
    <pre style="background: #f5f5f5; padding: 10px; border-radius: 3px; overflow-x: auto; font-size: 11px;"><?php
        foreach ($debug_group_lines as $line) {
            echo $line . "\n";
        }
    ?></pre>

    <h4 style="color: #0073aa;">תשאול קורסים פרטיים בלבד (כולל סיבת אי-זכאות/אי-הצגה)</h4>
    <pre style="background: #f5f5f5; padding: 10px; border-radius: 3px; overflow-x: auto; font-size: 11px;"><?php
        if (empty($debug_private_audit_lines)) {
            echo "(לא נמצאו קורסים פרטיים במערכת)";
        } else {
            foreach ($debug_private_audit_lines as $line) {
                echo $line . "\n";
            }
        }
    ?></pre>

    <h4 style="color: #0073aa;">קורסים פרטיים בעייתיים (לא זכאית או לא מוצגים)</h4>
    <pre style="background: #f5f5f5; padding: 10px; border-radius: 3px; overflow-x: auto; font-size: 11px;"><?php
        if (empty($debug_private_missing_lines)) {
            echo "(כל הקורסים הפרטיים זכאים ומוצגים)";
        } else {
            foreach ($debug_private_missing_lines as $line) {
                echo $line . "\n";
            }
        }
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
include_once($template_path . 'extender-modals.php');
?>

<script>
$(document).ready(function($) {
    var urlParams = new URLSearchParams(window.location.search);
    var activeTab = urlParams.get('tab') || '02';
    
    $('#nav-home-tab' + activeTab).tab('show');
    $('#active-tab').val(activeTab);
    
    $('.nav-link').on('click', function() {
        var tabId = $(this).attr('data-attr');

        $('#active-tab').val(tabId);
        
        if ($('#search').val().trim() !== '') {
            $('#search-form').submit();
        }
    });
    
    $('.clear-search').on('click', function(e) {
        e.preventDefault();
        $('#search').val('');
        $('#search-form').submit();
    });
});
</script>