<?php
if (!defined('ABSPATH')) {
    exit;
}

$quiz_id = isset($_GET['quiz_id']) ? intval($_GET['quiz_id']) : 0;
$quiz = get_post($quiz_id);

if (!$quiz || $quiz->post_type !== 'sfwd-quiz') {
    wp_redirect(home_url('/study-legislation/'));
    exit;
}

$quiz_title = $quiz->post_title;
$course_id = get_post_meta($quiz_id, 'course_id', true);
$course = get_post($course_id);
$course_title = $course ? $course->post_title : '';

if ($course_id && !LD_WooCommerce_Integration::check_course_access($course_id)) {
    LD_WooCommerce_Integration::render_access_denied_page(home_url('/study-legislation/'));
}

$quizData = new LD_Extender_Quiz_Data($quiz_id);
$question_result = $quizData->get_question_data();
$questions = $question_result['data'] ?? [];

include(LD_INTERACTIVE_TRAINING_PLUGIN_DIR . 'templates/quizzes/parts/header.php');
?>

<div class="yes_no_result_wrapper">
    <div class="container">
        <div class="yes_no_result_inner">
            <div class="ynr-heading">
                <h2><?php echo esc_html($quiz_title); ?></h2>
            </div>

            <div class="diuni_traing_table_box table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th class="radius01">#</th>
                            <th>ההיגד</th>
                            <th>תשובה שסימנת</th>
                            <th>התשובה הנכונה</th>
                            <th class="radius02">הסבר</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($questions)) : ?>
                            <?php foreach ($questions as $row) :
                                $user_answer_raw = $row['user_answer'] ?? '-';
                                $correct_answer_raw = $row['correct_answer'] ?? '-';

                                $user_said_true = ($user_answer_raw === 'א');
                                $correct_is_true = ($correct_answer_raw === 'א');

                                $user_display = ($user_answer_raw === '-') ? '-' : ($user_said_true ? 'נכון' : 'לא נכון');
                                $correct_display = ($correct_answer_raw === '-') ? '-' : ($correct_is_true ? 'נכון' : 'לא נכון');

                                $is_correct = ($user_answer_raw !== '-' && $user_answer_raw === $correct_answer_raw);

                                $explanation = $row['explanation'] ?? '';
                            ?>
                                <tr>
                                    <td class="text-center"><?php echo esc_html($row['question_number'] ?? '-'); ?></td>
                                    <td><?php echo wp_kses_post($row['full_title'] ?? '-'); ?></td>
                                    <td class="text-center">
                                        <span class="ynr-answer-badge <?php echo $is_correct ? 'ynr-badge-correct' : 'ynr-badge-incorrect'; ?>">
                                            <?php echo esc_html($user_display); ?>
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <span class="ynr-answer-badge ynr-badge-correct">
                                            <?php echo esc_html($correct_display); ?>
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <?php if (!empty($explanation)) : ?>
                                            <button type="button" class="ynr-info-btn"
                                                data-explanation="<?php echo esc_attr($explanation); ?>">
                                                ℹ️
                                            </button>
                                        <?php else : ?>
                                            <span class="ynr-no-info">—</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else : ?>
                            <tr>
                                <td colspan="5" class="text-center">לא נמצאו נתונים להצגה.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <div class="ynr-actions">
                <a href="<?php echo esc_url(home_url('/study-legislation/')); ?>" class="training_btn bg1">חזרה ללימוד חקיקה</a>
            </div>

        </div>
    </div>
</div>

<div class="ynr-modal-overlay" id="ynrExplanationOverlay">
    <div class="ynr-modal">
        <div class="ynr-modal-header" style="direction: rtl;">
            <h3 class="ynr-modal-title">הסבר</h3>
            <button type="button" class="ynr-modal-close" id="ynrModalClose">&times;</button>
        </div>
        <div class="ynr-modal-body" style="direction: rtl; text-align: right;">
            <div class="ynr-modal-explanation" id="ynrExplanationText"></div>
        </div>
    </div>
</div>

<?php include(LD_INTERACTIVE_TRAINING_PLUGIN_DIR . 'templates/quizzes/parts/footer.php'); ?>
<script>
jQuery(function($) {
    var $overlay = $('#ynrExplanationOverlay');
    var $explanationEl = $('#ynrExplanationText');

    function openModal(btn) {
        var $btn = $(btn);
        var explanation = $btn.data('explanation') || '';

        $explanationEl.html(explanation);

        $overlay.addClass('ynr-modal-active');
        $('body').css('overflow', 'hidden');
    }

    function closeModal() {
        $overlay.removeClass('ynr-modal-active');
        $('body').css('overflow', '');
    }

    $(document).on('click', '.ynr-info-btn', function() {
        openModal(this);
    });

    $('#ynrModalClose').on('click', closeModal);

    $overlay.on('click', function(e) {
        if ($(e.target).is($overlay)) {
            closeModal();
        }
    });

    $(document).on('keydown', function(e) {
        if (e.key === 'Escape' && $overlay.hasClass('ynr-modal-active')) {
            closeModal();
        }
    });
});
</script>
