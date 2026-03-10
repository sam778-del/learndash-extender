<?php if (!defined('ABSPATH')) { exit; } ?>
<div class="tab-pane fade <?php echo (isset($_GET['tab']) && $_GET['tab'] == '03') ? 'show active' : ''; ?>" id="nav-home03" role="tabpanel" aria-labelledby="nav-home-tab03">
    <?php 
    $all_courses = LD_Extender_Data::get_user_courses_with_quiz_progress($search_term);
    
    if (!empty($search_term) && empty($all_courses)) {
        echo '<div class="col-12 text-center mt-4"><p>אין תוצאות חיפוש עבור "' . esc_html($search_term) . '"</p>';
        echo '<a href="' . esc_url(add_query_arg('tab', '03', remove_query_arg('search'))) . '" class="training_btn bg1 mt-3 clear-search">נקה חיפוש</a></div>';
    } else {
        echo LD_Extender_Data::display_course_cards($all_courses, 'all-courses-container');
        
        if (!empty($search_term)) {
            echo '<div class="col-12 text-center mt-4">';
            echo '<a href="' . esc_url(add_query_arg('tab', '03', remove_query_arg('search'))) . '" class="training_btn bg1 mt-3 clear-search">נקה חיפוש</a>';
            echo '</div>';
        }
    }
    ?>
</div>