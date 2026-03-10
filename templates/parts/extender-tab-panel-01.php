<?php if (!defined('ABSPATH')) { exit; } ?>
<div class="tab-pane fade <?php echo (isset($_GET['tab']) && $_GET['tab'] == '01') ? 'show active' : ''; ?>" id="nav-home01" role="tabpanel" aria-labelledby="nav-home-tab01">
                            <?php 
    $diuni_courses = LD_Extender_Data::get_user_courses(['דיוני', 'פרק הדין הדיוני', 'הכל'], $search_term);
    echo '<script>window.diuniCourses=' . wp_json_encode($diuni_courses) . ';console.log("diuni_courses",window.diuniCourses);</script>';
    if (!empty($search_term) && empty($diuni_courses)) {
        echo '<div class="col-12 text-center mt-4"><p>אין תוצאות חיפוש עבור "' . esc_html($search_term) . '"</p>';
        echo '<a href="' . esc_url(add_query_arg('tab', '01', remove_query_arg('search'))) . '" class="training_btn bg1 mt-3 clear-search">נקה חיפוש</a></div>';
    } else {
        echo LD_Extender_Data::display_course_cards($diuni_courses, 'diuni-courses-container');
        
        if (!empty($search_term)) {
            echo '<div class="col-12 text-center mt-4">';
            echo '<a href="' . esc_url(add_query_arg('tab', '01', remove_query_arg('search'))) . '" class="training_btn bg1 mt-3 clear-search">נקה חיפוש</a>';
            echo '</div>';
        }
    }
    ?>
</div>