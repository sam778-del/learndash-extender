<?php
if (!defined('ABSPATH')) {
    exit;
}
?>
      <a href="#" class="back-to-top"><i class="fal fa-angle-up"></i></a>
      
      <script>
        var ld_interactive_data = {
            root: '<?php echo esc_url_raw(rest_url()); ?>',
            nonce: '<?php echo wp_create_nonce('wp_rest'); ?>'
        };
      </script>
      <script src="<?php echo LD_INTERACTIVE_TRAINING_PLUGIN_URL; ?>assets/js/jquery-3.4.1.min.js"></script>
      <script src="<?php echo LD_INTERACTIVE_TRAINING_PLUGIN_URL; ?>assets/js/plugins.js?ver=<?php echo time() ?>"></script>
      <script src="<?php echo LD_INTERACTIVE_TRAINING_PLUGIN_URL; ?>assets/js/main.js?ver=<?php echo time() ?>"></script>
   </body>
</html>