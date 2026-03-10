<?php
if (!defined('ABSPATH')) {
    exit;
}

$quiz_id = get_query_var('quiz_id');
$quiz = get_post($quiz_id);

if (!$quiz || $quiz->post_type !== 'sfwd-quiz') {
    wp_redirect(home_url('/learndash-extender/'));
    exit;
}

$quiz_title = $quiz->post_title;
$course_id = get_post_meta($quiz_id, 'course_id', true);
$course = get_post($course_id);
$course_title = $course ? $course->post_title : '';

if ($course_id && !LD_WooCommerce_Integration::check_course_access($course_id)) {
    LD_WooCommerce_Integration::render_access_denied_page(home_url('/learndash-extender/'));
}

$quizData = new LD_Extender_Quiz_Data($quiz_id);

$has_incorrect_answers = $quizData->has_incorrect_answers();
$review_mistakes_url = '';
if ($has_incorrect_answers) {
    $review_mistakes_url = add_query_arg(
        [
            'quiz_id' => $quiz_id,
            'type' => 'single_page',
            'review_mistakes' => '1',
        ],
        get_permalink( get_option( 'ld_extender_page_id' ) )
    );
}

include(LD_INTERACTIVE_TRAINING_PLUGIN_DIR . 'templates/parts/extender-header.php');
?>
<div class="sidebar_outer">
    <div class="row">
    <div class="col-xl-4 sidebar_position">
        <nav class="sidebar_wrap">
            <ul>
                <li><a class="text01" href="#"><img src="<?php echo LD_INTERACTIVE_TRAINING_PLUGIN_URL; ?>assets/img/icon01.png" alt="icon01"> דאשבורד</a></li>
                <li><a class="text01" href="#"><img src="<?php echo LD_INTERACTIVE_TRAINING_PLUGIN_URL; ?>assets/img/icon02.png" alt="icon02"> לימוד חקיקה</a></li>
                <li><a class="active text01" href="#"><img src="<?php echo LD_INTERACTIVE_TRAINING_PLUGIN_URL; ?>assets/img/icon03.png" alt="icon03">אימונים מסכמים </a></li>
                <li><a class="text01" href="#"><img src="<?php echo LD_INTERACTIVE_TRAINING_PLUGIN_URL; ?>assets/img/icon04.png" alt="icon04"> בחינות</a></li>
                <li><a class="text01" href="#"><img src="<?php echo LD_INTERACTIVE_TRAINING_PLUGIN_URL; ?>assets/img/icon05.png" alt="icon05"> סטטיסטיקה</a></li>
                <li><a class="text01" href="#"><img src="<?php echo LD_INTERACTIVE_TRAINING_PLUGIN_URL; ?>assets/img/icon06.png" alt="icon06"> מטלות הניסוח שלי</a></li>
                <li><a class="text01" href="#"><img src="<?php echo LD_INTERACTIVE_TRAINING_PLUGIN_URL; ?>assets/img/icon07.png" alt="icon07"> הודעות  <span>15</span></a></li>
                <li><a class="text01" href="#"><img src="<?php echo LD_INTERACTIVE_TRAINING_PLUGIN_URL; ?>assets/img/icon08.png" alt="icon08"> הגדרות פרופיל</a></li>
            </ul>
            <ul>
                <li><a class="text01" href="#"><img src="<?php echo LD_INTERACTIVE_TRAINING_PLUGIN_URL; ?>assets/img/icon09.png" alt="icon09">התנתקות</a></li>
            </ul>
        </nav>
    </div>
    </div>
</div>


<!-- diuni training start -->
<div class="diuni_training_wrapper">
    <div class="container">
    <div class="diuni_training_wrap">
        <div class="diuni_head_para">
            <h2 class="text02 font700"><?php echo esc_html($course_title); ?>, <?php echo esc_html($quiz_title); ?> <span class="text03 font400">שיטת הזנה: אימון בלייב</span></h2>
                <p class="text04 font400" style="color: var(--color-707070); margin-top: 5px;">גרסה: 1.0<?php echo get_current_user_id(); ?></p>
        </div>
        <?php echo $quizData->ld_interactive_display_quiz_statistics_html() ?>
        <h2 class="text02 font400 mt_40">תחקור שאלות</h2>
        
        <!-- <nav class="diuni_traing_tab_nav">
            <div class="nav mt_15" id="nav-tab" role="tablist">
                <button class="active font400" id="nav-home-tab03" data-toggle="tab" data-target="#nav-home03" type="button" role="tab" aria-controls="nav-home03" aria-selected="true">תחקור מודרך</button>
                <button class="font400" id="nav-home-tab04" data-toggle="tab" data-target="#nav-home04" type="button" role="tab" aria-controls="nav-home04" aria-selected="false">תחקור לפי סדר השאלות</button>
            </div>
        </nav> -->

        <div class="tab-content" id="nav-tabContent">
            <div class="tab-pane fade show active" id="nav-home03" role="tabpanel" aria-labelledby="nav-home-tab03">
                <div id="guided-table-container">
                    <div class="text-center" style="padding: 40px;">
                        <div class="spinner-border text-primary" role="status">
                            <span class="sr-only">טוען...</span>
                        </div>
                        <p class="mt-3">טוען נתוני תחקור...</p>
                    </div>
                </div>
            </div>
            <div class="tab-pane fade" id="nav-home04" role="tabpanel" aria-labelledby="nav-home-tab04">
                <div id="ordered-table-container">
                    <div class="text-center" style="padding: 40px;">
                        <div class="spinner-border text-primary" role="status">
                            <span class="sr-only">טוען...</span>
                        </div>
                        <p class="mt-3">טוען נתוני תחקור...</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
</div>
<!-- diuni training end -->

<?php if ($has_incorrect_answers && $review_mistakes_url): ?>
<!-- <div class="review-mistakes-section mt_40">
<div class="text-center">
    <a href="<?php echo esc_url($review_mistakes_url); ?>" class="training_btn bg2 review-mistakes-btn">
        <i class="fas fa-redo"></i>
        תחקור טעויות
    </a>
    <p class="mt_10 text-muted">סקור ותרגל רק את השאלות שענית עליהן לא נכון</p>
</div>
</div> -->
<style>
.review-mistakes-section {
background: #f8f9fa;
padding: 30px;
border-radius: 12px;
margin-top: 40px;
border: 1px solid #e9ecef;
}
.review-mistakes-btn {
background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
border: none;
padding: 15px 30px;
font-size: 18px;
font-weight: 600;
border-radius: 25px;
color: white;
text-decoration: none;
display: inline-flex;
align-items: center;
gap: 10px;
transition: all 0.3s ease;
box-shadow: 0 4px 15px rgba(102, 126, 234, 0.3);
}
.review-mistakes-btn:hover {
background: linear-gradient(135deg, #5a6fd8 0%, #6a4190 100%);
transform: translateY(-2px);
box-shadow: 0 6px 20px rgba(102, 126, 234, 0.4);
color: white;
text-decoration: none;
}
.review-mistakes-btn i {
font-size: 16px;
}
.text-muted {
color: #6c757d;
font-size: 14px;
}
</style>
<?php endif; ?>

<?php include(LD_INTERACTIVE_TRAINING_PLUGIN_DIR . 'templates/parts/extender-footer.php'); ?>
<script>
    jQuery(document).ready(function($) {
        function loadGuidedTable() {
            $.ajax({
                url: '<?php echo admin_url('admin-ajax.php'); ?>',
                type: 'POST',
                data: {
                    action: 'load_quiz_table',
                    quiz_id: <?php echo $quiz_id; ?>,
                    guided: true,
                    nonce: '<?php echo wp_create_nonce('load_quiz_table'); ?>'
                },
                success: function(response) {
                    if (response.success) {
                        $('#guided-table-container').html(response.data);
                    } else {
                        $('#guided-table-container').html('<div class="error"><p>שגיאה בטעינת הטבלה</p></div>');
                    }
                },
                error: function() {
                    $('#guided-table-container').html('<div class="error"><p>שגיאה בטעינת הטבלה</p></div>');
                }
            });
        }
        
        function loadOrderedTable() {
            $.ajax({
                url: '<?php echo admin_url('admin-ajax.php'); ?>',
                type: 'POST',
                data: {
                    action: 'load_quiz_table',
                    quiz_id: <?php echo $quiz_id; ?>,
                    guided: false,
                    nonce: '<?php echo wp_create_nonce('load_quiz_table'); ?>'
                },
                success: function(response) {
                    if (response.success) {
                        $('#ordered-table-container').html(response.data);
                    } else {
                        $('#ordered-table-container').html('<div class="error"><p>שגיאה בטעינת הטבלה</p></div>');
                    }
                },
                error: function() {
                    $('#ordered-table-container').html('<div class="error"><p>שגיאה בטעינת הטבלה</p></div>');
                }
            });
        }
        
        loadGuidedTable();
        
        $('#nav-home-tab04').on('click', function() {
            if ($('#ordered-table-container').find('.spinner-border').length > 0) {
                loadOrderedTable();
            }
        });
    });
</script>