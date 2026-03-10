<?php
if (!defined('ABSPATH')) {
    exit;
}
?>
    <!-- footer area start -->
    <footer>
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-4 footer_order1 text-right">
                    <p class="footer_para text04 mt_20">לתשומת לבכם כי רכישת קורס באתר מקנה זכויות צפייה עד למועד הקרוב של בחינת הלשכה</p>
                </div>
                <div class="col-lg-8 footer_order2">
                    <nav class="d-flex custom_justify align-items-center justify-content-between flex-wrap">
                        <a class="text04 mt_20" href="<?php echo home_url('privacy-policy'); ?>">מדיניות פרטיות</a>
                        <a class="text04 mt_20" href="<?php echo home_url('terms'); ?>">תקנון אתר</a>
                        <a class="text04 mt_20" href="#">לאתר המאמנת</a>
                        <p class="text04 mt_20">© המאמנת <?php echo date('Y'); ?></p>
                    </nav>
                </div>
            </div>
        </div>
    </footer>
    <!-- footer area end -->

    <a href="#" class="back-to-top"><i class="fal fa-angle-up"></i></a>
    <script>
        var ld_interactive_data = {
            root: '<?php echo esc_url_raw(rest_url()); ?>',
            nonce: '<?php echo wp_create_nonce('wp_rest'); ?>'
        };
    </script>
    <script src="<?php echo LD_INTERACTIVE_TRAINING_PLUGIN_URL; ?>assets/js/jquery-3.4.1.min.js"></script>
    <script src="<?php echo LD_INTERACTIVE_TRAINING_PLUGIN_URL; ?>assets/js/plugins.js"></script>
    <script src="<?php echo LD_INTERACTIVE_TRAINING_PLUGIN_URL; ?>assets/js/main.js"></script>
   </body>
</html>