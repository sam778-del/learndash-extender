<?php

class LD_Custom_Menu_Walker extends Walker_Nav_Menu {
    
    function start_lvl(&$output, $depth = 0, $args = null) {
        $indent = str_repeat("\t", $depth);
        $output .= "\n$indent<ul class=\"sub-menu\">\n";
    }
    
    function end_lvl(&$output, $depth = 0, $args = null) {
        $indent = str_repeat("\t", $depth);
        $output .= "$indent</ul>\n";
    }
    
    function start_el(&$output, $item, $depth = 0, $args = null, $id = 0) {
        $indent = ($depth) ? str_repeat("\t", $depth) : '';
        
        $classes = empty($item->classes) ? array() : (array) $item->classes;
        $classes[] = 'menu-item-' . $item->ID;
        
        $class_names = join(' ', apply_filters('nav_menu_css_class', array_filter($classes), $item, $args));
        $class_names = $class_names ? ' class="' . esc_attr($class_names) . '"' : '';
        
        $id = apply_filters('nav_menu_item_id', 'menu-item-' . $item->ID, $item, $args);
        $id = $id ? ' id="' . esc_attr($id) . '"' : '';
        
        $output .= $indent . '<li' . $id . $class_names .'>';
        
        $attributes = !empty($item->attr_title) ? ' title="'  . esc_attr($item->attr_title) .'"' : '';
        $attributes .= !empty($item->target)     ? ' target="' . esc_attr($item->target     ) .'"' : '';
        $attributes .= !empty($item->xfn)        ? ' rel="'    . esc_attr($item->xfn        ) .'"' : '';
        $attributes .= !empty($item->url)        ? ' href="'   . esc_attr($item->url        ) .'"' : '';
        
        // Add active class for current page
        $active_class = '';
        if (in_array('current-menu-item', $classes) || in_array('current_page_item', $classes)) {
            $active_class = ' class="active"';
        }
        
        $item_output = isset($args->before) ? $args->before : '';
        $item_output .= '<a' . $active_class . $attributes . '>';
        $item_output .= (isset($args->link_before) ? $args->link_before : '') . apply_filters('the_title', $item->title, $item->ID) . (isset($args->link_after) ? $args->link_after : '');
        $item_output .= '</a>';
        $item_output .= isset($args->after) ? $args->after : '';
        
        $output .= apply_filters('walker_nav_menu_start_el', $item_output, $item, $depth, $args);
    }
    
    function end_el(&$output, $item, $depth = 0, $args = null) {
        $output .= "</li>\n";
    }
}

class LD_Header_Shortcode {

    public function __construct() {
        add_shortcode('ld_extender_header', array($this, 'render_extender_header'));
        add_shortcode('ld_quiz_header', array($this, 'render_quiz_header'));
        add_action('init', array($this, 'register_menu_location'));
    }
    
    public function register_menu_location() {
        register_nav_menus(array(
            'learndash_header_menu' => 'תפריט הכותרת של LearnDash Extender'
        ));
    }

    public function render_extender_header($atts) {
        $atts = shortcode_atts(array(
            'courses_url' => '',
        ), $atts);

        $current_user = wp_get_current_user();
        $user_display_name = $current_user->display_name;
        
        $courses_url = !empty($atts['courses_url']) ? esc_url($atts['courses_url']) : $this->get_courses_url();

        ob_start();
        ?>
        <!DOCTYPE html>
        <html lang="en" dir="rtl">
           <head>
              <meta charset="utf-8">
              <meta name="description" content="LearnDash Extender">
              <meta name="viewport" content="width=device-width, initial-scale=1">

              <title><?php echo get_the_title(); ?></title>

              <?php if (get_site_icon_url()): ?>
              <link href="<?php echo esc_url(get_site_icon_url()); ?>" type="image/png" rel="icon">
              <?php endif; ?>
              
              <link href="<?php echo LD_INTERACTIVE_TRAINING_PLUGIN_URL; ?>assets/css/bootstrap.min.css" rel="stylesheet" type="text/css" />
              <link href="<?php echo LD_INTERACTIVE_TRAINING_PLUGIN_URL; ?>assets/css/fontawesome.min.css" rel="stylesheet" type="text/css" />
              <link href="<?php echo LD_INTERACTIVE_TRAINING_PLUGIN_URL; ?>assets/css/style.css?ver=<?php echo time() ?>" rel="stylesheet" type="text/css" />
              <link href="<?php echo LD_INTERACTIVE_TRAINING_PLUGIN_URL; ?>assets/css/responsive.css?ver=<?php echo time() ?>" rel="stylesheet" type="text/css" />
           </head>
           <body <?php body_class(); ?>>



        <header>
           <div class="container">
              <nav class="d-flex align-items-center justify-content-between">
                 <div class="menu_box d-flex align-items-center">
                    <a class="logo" href="<?php echo home_url(); ?>">
                       <img class="img-fluid" src="<?php echo LD_INTERACTIVE_TRAINING_PLUGIN_URL; ?>assets/img/hameamenet_new_logo.png" alt="logo">
                    </a>
                    <?php 
                    wp_nav_menu(array(
                        'theme_location' => 'learndash_header_menu',
                        'menu_class'     => '',
                        'container'      => false,
                        'fallback_cb'    => false,
                        'walker'         => new LD_Custom_Menu_Walker(),
                    )); 
                    ?>
                 </div>
                 <div class="d-flex align-items-center">
                    <div class="notification_menu_box dropdown">
                       <a class="dropdown-toggle notification_icon" role="button" data-toggle="dropdown" aria-expanded="false" href="#"><img src="<?php echo LD_INTERACTIVE_TRAINING_PLUGIN_URL; ?>assets/img/notification_icon.png" alt="notification_icon"></a>
                       <div class="dropdown-menu">
                          <a class="dropdown-item" href="#">
                             <div class="d-flex align-items-center justify-content-between">
                                <p class="text02">הודעות</p>
                                <span class="font700">לכל ההודעות</span>
                             </div>
                             <div class="notification_sub">
                                <div class="notification_item mt_20">
                                   <div class="d-flex align-items-start">
                                      <div class="dot_icon"></div>
                                      <div>
                                         <span class="text03 font700">המאמנת ענתה לך</span>
                                         <p class="text03">לורם איפסום דולור סיט אמט, קונסקטורר אדיפיסינג אלית לפרומי בלוף קינץ תתיח לרעח .</p>
                                         <span class="notification_date text04">28.11.21 19:08</span>
                                      </div>
                                   </div>
                                </div>
                                <div class="notification_item">
                                   <div class="d-flex align-items-start">
                                      <div class="dot_icon"></div>
                                      <div>
                                         <span class="text03 font700">המאמנת ענתה לך</span>
                                         <p class="text03">לורם איפסום דולור סיט אמט, קונסקטורר אדיפיסינג אלית לפרומי בלוף קינץ תתיח לרעח .</p>
                                         <span class="notification_date text04">28.11.21 19:08</span>
                                      </div>
                                   </div>
                                </div>
                                <div class="notification_item">
                                   <div class="d-flex align-items-start">
                                      <div class="dot_icon"></div>
                                      <div>
                                         <span class="text03 font700">המאמנת ענתה לך</span>
                                         <p class="text03">לורם איפסום דולור סיט אמט, קונסקטורר אדיפיסינג אלית לפרומי בלוף קינץ תתיח לרעח .</p>
                                         <span class="notification_date text04">28.11.21 19:08</span>
                                      </div>
                                   </div>
                                </div>
                             </div>
                          </a>
                      </div>
                    </div>
                    <div class="profile_menu_box dropdown">
                       <a class="dropdown-toggle profile_man" role="button" data-toggle="dropdown" aria-expanded="false" href="https://hameamenet.co.il/%d7%90%d7%96%d7%95%d7%a8-%d7%90%d7%99%d7%a9%d7%99/">
                          <img class="profile-avatar" src="https://hameamenet.co.il/wp-content/uploads/2023/04/icon-profile.png" alt="פרופיל">
                       </a>
                       <div class="dropdown-menu">
                        <p class="text01">היוש <?php echo esc_html($user_display_name); ?></p>
                        <a class="dropdown-item" style="display: none;" href="<?php echo admin_url('profile.php'); ?>"><img src="<?php echo LD_INTERACTIVE_TRAINING_PLUGIN_URL; ?>assets/img/icon01.svg" alt="icon01">החשבון שלי</a>
                        <a class="dropdown-item" href="<?php echo wp_logout_url(home_url()); ?>"><img src="<?php echo LD_INTERACTIVE_TRAINING_PLUGIN_URL; ?>assets/img/icon02.svg" alt="icon02">התנתקות</a>
                      </div>
                    </div>
                 </div>
              </nav>
              <div class="hamburger_menu">
                 <span class="line_top"></span>
                 <span class="line_center"></span>
                 <span class="line_bottom"></span>
              </div>
           </div>
        </header>
        <div class="overlay"></div>
        <?php
        return ob_get_clean();
    }

    public function render_quiz_header($atts) {
        $atts = shortcode_atts(array(
            'quiz_title' => '',
        ), $atts);

        $quiz_title = !empty($atts['quiz_title']) ? $atts['quiz_title'] : get_the_title();

        ob_start();
        ?>
        <!DOCTYPE html>
        <html lang="he" dir="rtl">
           <head>
              <meta charset="utf-8">
              <meta name="description" content="Hameamenet HTML5 Template">
              <meta name="keywords" content="app, landing, corporate, Creative, Html Template, Template">
              <meta name="author" content="web-themes">
              <meta http-equiv="x-ua-compatible" content="ie=edge">
              <meta name="viewport" content="width=device-width, initial-scale=1">

              <title><?php echo esc_html($quiz_title); ?> | <?php bloginfo('name'); ?></title>

              <?php if (get_site_icon_url()): ?>
              <link href="<?php echo esc_url(get_site_icon_url()); ?>" type="image/png" rel="icon">
              <?php endif; ?>
              
              <link href="<?php echo LD_INTERACTIVE_TRAINING_PLUGIN_URL; ?>assets/css/bootstrap.min.css" rel="stylesheet" type="text/css" />
              <link href="<?php echo LD_INTERACTIVE_TRAINING_PLUGIN_URL; ?>assets/css/fontawesome.min.css" rel="stylesheet" type="text/css" />
              <link href="<?php echo LD_INTERACTIVE_TRAINING_PLUGIN_URL; ?>assets/css/style.css?ver=<?php echo time() ?>" rel="stylesheet" type="text/css" />
              <link href="<?php echo LD_INTERACTIVE_TRAINING_PLUGIN_URL; ?>assets/css/responsive.css?ver=<?php echo time() ?>" rel="stylesheet" type="text/css" />

           </head>
           <body>
              <div id="preloader">
                 <div class="loader3">
                    <span></span>
                    <span></span>
                 </div>
              </div>

        <header class="header02">
           <div class="container">
              <nav class="text-center">
                 <a class="logo" href="<?php echo home_url(); ?>">
                    <?php if (has_custom_logo()): 
                       $custom_logo_id = get_theme_mod('custom_logo');
                       $logo = wp_get_attachment_image_src($custom_logo_id, 'full');
                    ?>
                    <img class="img-fluid" style="width: 65px" src="<?php echo esc_url($logo[0]); ?>" alt="<?php bloginfo('name'); ?>">
                    <?php else: ?>
                    <img class="img-fluid" style="width: 65px" src="<?php echo LD_INTERACTIVE_TRAINING_PLUGIN_URL; ?>assets/img/logo-circle.png" alt="<?php bloginfo('name'); ?>">
                    <?php endif; ?>
                 </a>
              </nav>
           </div>
        </header>
        <div class="overlay"></div>
        <?php
        return ob_get_clean();
    }

    private function get_courses_url() {
        $course_post_id = 11436;
        $course_url = get_permalink($course_post_id);
        
        if ($course_url && $course_url !== home_url('/')) {
            return $course_url;
        }
        
        return home_url('/learndash-extender/');
    }
}
