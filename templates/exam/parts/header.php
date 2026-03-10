<?php
if (!defined('ABSPATH')) {
    exit;
}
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

      <title><?php echo esc_html($course_title); ?> | <?php bloginfo('name'); ?></title>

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

      <header class="header02" style="display: <?php echo $exam_started ? 'none' : 'block'; ?>;">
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