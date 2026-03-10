<?php
if (!defined('ABSPATH')) {
    exit;
}

require_once plugin_dir_path(__FILE__) . 'class-ld-user-management.php';
$user_management = new LD_User_Management();
?>
<div class="wrap">
    <h1><?php echo esc_html(get_admin_page_title()); ?></h1>
    
    <?php require_once plugin_dir_path(dirname(__FILE__)) . 'templates/admin/user-management.php'; ?>
</div>