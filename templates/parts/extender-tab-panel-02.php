<?php if (!defined('ABSPATH')) { exit; } ?>
<div class="tab-pane fade <?php echo (!isset($_GET['tab']) || $_GET['tab'] == '02') ? 'show active' : ''; ?>" id="nav-home02" role="tabpanel" aria-labelledby="nav-home-tab02">
    <?php 
    $mahuti_courses = LD_Extender_Data::get_user_courses(['מהותי', 'פרק הדין המהותי', 'הכל'], $search_term);
    echo '<script>window.mahutiCourses=' . wp_json_encode($mahuti_courses) . ';console.log("mahuti_courses",window.mahutiCourses);</script>';
    if (!empty($search_term) && empty($mahuti_courses)) {
        echo '<div class="col-12 text-center mt-4"><p>אין תוצאות חיפוש עבור "' . esc_html($search_term) . '"</p>';
        echo '<a href="' . esc_url(add_query_arg('tab', '02', remove_query_arg('search'))) . '" class="training_btn bg1 mt-3 clear-search">נקה חיפוש</a></div>';
    } else {
        echo LD_Extender_Data::display_course_cards($mahuti_courses, 'mahuti-courses-container');
        
        if (!empty($search_term)) {
            echo '<div class="col-12 text-center mt-4">';
            echo '<a href="' . esc_url(add_query_arg('tab', '02', remove_query_arg('search'))) . '" class="training_btn bg1 mt-3 clear-search">נקה חיפוש</a>';
            echo '</div>';
        }
    }
    ?>
</div>