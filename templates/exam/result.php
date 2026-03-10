<?php
if (!defined('ABSPATH')) {
    exit;
}

$course_id = get_query_var('course_id');

if (!$course_id) {
    wp_redirect(home_url('/true-exam/'));
    exit;
}

$course = get_post($course_id);
$course_title = $course ? $course->post_title : '';

if (!LD_WooCommerce_Integration::check_course_access($course_id)) {
    LD_WooCommerce_Integration::render_access_denied_page(home_url('/true-exam/'));
}

$user_id = get_current_user_id();

$exam = new LD_Exam();
$exam_data = LD_Exam::get_exam_data($course_id, $user_id);
if (!$exam_data['success']) {
    wp_redirect(home_url('/true-exam/'));
    exit;
}

include(LD_INTERACTIVE_TRAINING_PLUGIN_DIR . 'templates/parts/extender-header.php');
?>
<!-- diuni training start -->
<div class="diuni_training_wrapper">
    <div class="container">
        <div class="diuni_training_wrap">
            <div class="diuni_head_para">
                <h2 class="text02 font700"><?php echo $course_title; ?></h2>
                <p class="text04 font400" style="color: var(--color-707070); margin-top: 5px;">גרסה: 1.0<?php echo get_current_user_id(); ?></p>
            </div>
            <div class="row custom_row3 score-summary-card mt_30">
                <div class="col-12">
                    <?php echo $exam->render_score_summary_box($course_id); ?>
                </div>
            </div>
            <div class="exam-section-tabs d-flex flex-column mt_30">
                <nav class="exam-section-nav w-100 w-md-80">
                    <div class="nav default" id="nav-tab" role="tablist">
                        <?php
                        $tabs = LD_Exam::get_exam_tabs_from_course($course_id);
                        $first_tab = true;
                        $tab_index = 3;
                        
                        foreach ($tabs as $tab):
                            $active_class = $first_tab ? 'active' : '';
                            $aria_selected = $first_tab ? 'true' : 'false';
                            $tab_id = 'nav-home-tab' . str_pad($tab_index, 2, '0', STR_PAD_LEFT);
                            $tab_target = '#nav-home' . str_pad($tab_index, 2, '0', STR_PAD_LEFT);
                            $first_tab = false;
                        ?>
                        <button class="font500 <?php echo $active_class; ?>" id="<?php echo $tab_id; ?>" data-tab="<?php echo esc_attr($tab['type']); ?>" data-quiz-id="<?php echo esc_attr($tab['quiz_id']); ?>" data-toggle="tab"
                            data-target="<?php echo $tab_target; ?>" type="button" role="tab" aria-controls="<?php echo substr($tab_target, 1); ?>"
                            aria-selected="<?php echo $aria_selected; ?>"><?php echo esc_html($tab['title']); ?></button>
                        <?php 
                            $tab_index++;
                        endforeach; 
                        ?>
                    </div>
                </nav>
                <div class="tab-content" id="nav-tabContent">
                    <?php
                    $tabs = LD_Exam::get_exam_tabs_from_course($course_id);
                    $first_pane = true;
                    $pane_index = 3;
                    $total_tabs = count($tabs);
                    $current_tab_num = 0;
                    
                    foreach ($tabs as $tab):
                        $current_tab_num++;
                        $is_first_tab = ($current_tab_num === 1);
                        $is_last_tab = ($current_tab_num === $total_tabs);
                        
                        $active_class = $first_pane ? 'show active' : '';
                        $pane_id = 'nav-home' . str_pad($pane_index, 2, '0', STR_PAD_LEFT);
                        $pane_label = 'nav-home-tab' . str_pad($pane_index, 2, '0', STR_PAD_LEFT);
                        $first_pane = false;
                    ?>
                    <div class="tab-pane fade <?php echo $active_class; ?>" id="<?php echo $pane_id; ?>" role="tabpanel"
                        aria-labelledby="<?php echo $pane_label; ?>">
                        <?php if ($tab['type'] === 'assignment'): 
                            $assignment_handler = new LD_True_Exam_Assignment();
                            $assignment_answer = $assignment_handler->get_assignment_answer($course_id, $user_id);
                            $assignment_id = $assignment_answer ? $assignment_answer['assignment_id'] : 0;
                            $assignment_name = '';
                            $current_score = '';
                            $assignment_file_path = '';
                            
                            if ($assignment_id > 0) {
                                $assignment = $assignment_handler->get_assignment($assignment_id);
                                $assignment_name = $assignment ? $assignment['assignment_name'] : '';
                                $assignment_file_path = $assignment && !empty($assignment['file_path']) ? $assignment['file_path'] : '';
                                if (isset($assignment_answer['score']) && $assignment_answer['score'] !== null) {
                                    $current_score = rtrim(rtrim(number_format($assignment_answer['score'], 2, '.', ''), '0'), '.');
                                }
                            }
                        ?>
                            <div class="drafting_task_wrapper mt_20">
                                <?php if (isset($_GET['score_updated']) && $_GET['score_updated'] === 'success'): ?>
                                    <div class="alert alert-success alert-dismissible fade show" role="alert" style="background-color: #d4edda; border-color: #c3e6cb; color: #155724; padding: 15px; border-radius: 5px; margin-bottom: 20px;">
                                        <strong>הצלחה!</strong> הציון עודכן בהצלחה.
                                        <button type="button" class="close" data-dismiss="alert" aria-label="Close" style="background: none; border: none; font-size: 1.5rem; font-weight: 700; line-height: 1; color: #000; opacity: .5; cursor: pointer;">
                                            <span aria-hidden="true">&times;</span>
                                        </button>
                                    </div>
                                <?php elseif (isset($_GET['score_updated']) && $_GET['score_updated'] === 'error'): ?>
                                    <div class="alert alert-danger alert-dismissible fade show" role="alert" style="background-color: #f8d7da; border-color: #f5c6cb; color: #721c24; padding: 15px; border-radius: 5px; margin-bottom: 20px;">
                                        <strong>שגיאה!</strong> אירעה שגיאה בעדכון הציון. אנא נסה שוב.
                                        <button type="button" class="close" data-dismiss="alert" aria-label="Close" style="background: none; border: none; font-size: 1.5rem; font-weight: 700; line-height: 1; color: #000; opacity: .5; cursor: pointer;">
                                            <span aria-hidden="true">&times;</span>
                                        </button>
                                    </div>
                                <?php endif; ?>
                                
                                <h2 class="text03 font700">חלק ראשון - מטלת ניסוח משפטי</h2>
                                <?php if ($assignment_name): ?>
                                    <p class="text04 mt_10">בחרת ב<?php echo esc_html($assignment_name); ?>, לצפייה בפתרון שלה:</p>
                                <?php else: ?>
                                    <p class="text04 mt_10">לא נבחרה מטלה</p>
                                <?php endif; ?>
                                <?php if ($assignment_file_path): ?>
                                    <a href="<?php echo esc_url($assignment_file_path); ?>" target="_blank" class="training_btn bg1 mt_20">פתרון המטלה</a>
                                <?php else: ?>
                                    <span class="training_btn bg1 mt_20" style="opacity: 0.5; cursor: not-allowed;">פתרון המטלה (לא זמין)</span>
                                <?php endif; ?>

                                <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="assignment-score-form">
                                    <input type="hidden" name="action" value="update_assignment_score">
                                    <input type="hidden" name="course_id" value="<?php echo esc_attr($course_id); ?>">
                                    <input type="hidden" name="assignment_nonce" value="<?php echo wp_create_nonce('update_assignment_score_' . $course_id); ?>">
                                    
                                    <div class="rating_section mt_40">
                                        <h3 class="text04 font700">
                                            בהסתמך על הפתרון המוצע, יש להזין את הציון למטלת הניסוח:
                                        </h3>
                                        <div class="actions_row d-flex flex-column flex-md-row align-items-center mt_20">
                                            <input 
                                                type="number" 
                                                name="score" 
                                                class="score_input text-center" 
                                                value="<?php echo esc_attr($current_score); ?>" 
                                                min="0" 
                                                max="20"
                                                step="0.5"
                                                required
                                                placeholder="0-20"
                                            >
                                            <button type="submit" class="training_btn bg1 submit-score-btn">שמירה</button>
                                            <a href="<?php echo esc_url(home_url('/assignments/')); ?>" class="training_btn bg1">בקשת משוב</a>
                                        </div>
                                    </div>
                                </form>

                                <div class="exam-controls d-flex justify-content-between align-items-center mt_50">
                                    <button
                                        class="btn-prev-chapter d-flex align-items-center bg-transparent border-0 text03"
                                        <?php echo $is_first_tab ? 'style="visibility: hidden;"' : ''; ?>>
                                        <i class="fas fa-chevron-right ml_10"></i> לפרק הקודם
                                    </button>
                                    <a href="<?php echo esc_url(home_url('/true-exam/')); ?>" class="training_btn">חזרה לבחינות</a>
                                    <button
                                        class="btn-next-chapter d-flex align-items-center bg-transparent border-0 text03"
                                        <?php echo $is_last_tab ? 'style="visibility: hidden;"' : ''; ?>>
                                        לפרק הבא <i class="fas fa-chevron-left mr_10"></i>
                                    </button>
                                </div>
                            </div>
                        <?php else: ?>
                            <h2 class="text02 font400 mt_20"><?php echo esc_html($tab['title']); ?></h2>
                            <div class="row custom_row3 stat-html"></div>
                            <h2 class="text02 font400 mt_40">תחקור שאלות</h2>
                            <div class="exam-table-container"></div>
                            
                            <div class="exam-controls d-flex justify-content-between align-items-center mt_50">
                                <button
                                    class="btn-prev-chapter d-flex align-items-center bg-transparent border-0 text03"
                                    <?php echo $is_first_tab ? 'style="visibility: hidden;"' : ''; ?>>
                                    <i class="fas fa-chevron-right ml_10"></i> לפרק הקודם
                                </button>
                                <a href="<?php echo esc_url(home_url('/true-exam/')); ?>" class="training_btn">חזרה לבחינות</a>
                                <button
                                    class="btn-next-chapter d-flex align-items-center bg-transparent border-0 text03"
                                    <?php echo $is_last_tab ? 'style="visibility: hidden;"' : ''; ?>>
                                    לפרק הבא <i class="fas fa-chevron-left mr_10"></i>
                                </button>
                            </div>
                            <!-- <nav class="diuni_traing_tab_nav">
                                <div class="nav mt_15" id="exam-table-tab" role="tablist">
                                    <button class="active font400" id="exam-table-tab-<?php echo esc_attr($tab['quiz_id']); ?>" data-toggle="tab"
                                        data-target="#exam-table-<?php echo esc_attr($tab['quiz_id']); ?>" type="button" role="tab" aria-controls="exam-table-<?php echo esc_attr($tab['quiz_id']); ?>"
                                        aria-selected="true">תחקור
                                        מודרך</button>
                                    <button class="font400" id="exam-table-tab-<?php echo esc_attr($tab['quiz_id']); ?>" data-toggle="tab"
                                        data-target="#exam-table-<?php echo esc_attr($tab['quiz_id']); ?>" type="button" role="tab" aria-controls="exam-table-<?php echo esc_attr($tab['quiz_id']); ?>"
                                        aria-selected="false">תחקור לפי סדר
                                        השאלות</button>
                                </div>
                            </nav>
                            <div class="tab-content" id="exam-table-tabContent">
                                <div class="tab-pane fade show active" id="exam-table-<?php echo esc_attr($tab['quiz_id']); ?>" role="tabpanel"
                                    aria-labelledby="exam-table-tab-<?php echo esc_attr($tab['quiz_id']); ?>">
                                    <div class="exam-table-container"></div>
                                </div>
                                <div class="tab-pane fade" id="exam-table-<?php echo esc_attr($tab['quiz_id']); ?>" role="tabpanel"
                                    aria-labelledby="exam-table-tab-<?php echo esc_attr($tab['quiz_id']); ?>">
                                    <div class="exam-table-container"></div>
                                    <div class="exam-controls d-flex justify-content-between align-items-center mt_50">
                                        <button
                                            class="btn-prev-chapter d-flex align-items-center bg-transparent border-0 text03 font700"
                                            style="visibility: hidden;">
                                            <i class="fas fa-chevron-right ml_10"></i> לפרק הקודם
                                        </button>
                                        <a href="<?php echo esc_url(home_url('/true-exam/')); ?>" class="training_btn bg1">חזרה לבחינות</a>
                                        <button
                                            class="btn-next-chapter d-flex align-items-center bg-transparent border-0 text03 font700">
                                            לפרק הבא <i class="fas fa-chevron-left mr_10"></i>
                                        </button>
                                    </div>
                                </div>
                            </div> -->
                        <?php endif; ?>
                    </div>
                    <?php 
                        $pane_index++;
                    endforeach; 
                    ?>
                </div>
            </div>
        </div>
    </div>
</div>
<!-- diuni training end -->
<?php include(LD_INTERACTIVE_TRAINING_PLUGIN_DIR . 'templates/parts/extender-footer.php'); ?>
<script src="<?php echo LD_INTERACTIVE_TRAINING_PLUGIN_URL; ?>assets/js/quiz-table.js?ver=<?php echo time() ?>"></script>
<script>
    jQuery(document).ready(function ($) {
        var courseId = <?php echo intval($course_id); ?>;
        var loadedTabs = {};

        function loadTabContent($btn) {
            var tab = $btn.data('tab');
            var quizId = $btn.data('quiz-id');
            var $target = $($btn.data('target'));

            if (loadedTabs[quizId]) {
                return;
            }

            if (quizId == 0) {
                loadedTabs[quizId] = true;
                return;
            }

            $target.find('.exam-table-container').html('<div class="text-center p-4"><i class="fas fa-spinner fa-spin"></i></div>');
            $target.find('.stat-html').html('<div class="w-100 text-center p-4"><i class="fas fa-spinner fa-spin"></i></div>');

            $.ajax({
                url: ld_interactive_data.root+ 'ld-exam/v1/section-tab',
                method: 'GET',
                data: {
                    course_id: courseId,
                    tab: tab,
                    quiz_id: quizId
                },
                beforeSend: function (xhr) {
                    xhr.setRequestHeader('X-WP-Nonce', ld_interactive_data.nonce);
                },
                success: function (response) {
                    if (response.success) {
                        $target.find('.exam-table-container').html(response.exam_table);
                        
                        if (response.stat_html) {
                            $target.find('.stat-html').html(response.stat_html);
                        }
                        
                        loadedTabs[quizId] = true;
                        $(document).trigger('quiz-table-loaded');
                    }
                },
                error: function (err) {
                    $target.find('.exam-table-container').html('<div class="text-center p-4 text-danger">שגיאה בטעינת התוכן</div>');
                    $target.find('.stat-html').html('<div class="w-100 text-center p-4 text-danger">שגיאה בטעינת הסטטיסטיקה</div>');
                }
            });
        }

        $('.exam-section-nav button[data-tab]').on('click', function () {
            loadTabContent($(this));
        });

        var $firstBtn = $('.exam-section-nav button[data-tab].active');
        if ($firstBtn.length) {
            loadTabContent($firstBtn);
        }

        $('.assignment-score-form').on('submit', function() {
            var $btn = $(this).find('.submit-score-btn');
            $btn.prop('disabled', true).text('שומר...');
        });

        $('.btn-next-chapter').on('click', function() {
            var $currentTab = $('.exam-section-nav button.active');
            var $nextTab = $currentTab.next('button');
            
            if ($nextTab.length) {
                $nextTab.click();
                window.scrollTo({ top: 0, behavior: 'smooth' });
            }
        });

        $('.btn-prev-chapter').on('click', function() {
            var $currentTab = $('.exam-section-nav button.active');
            var $prevTab = $currentTab.prev('button');
            
            if ($prevTab.length) {
                $prevTab.click();
                window.scrollTo({ top: 0, behavior: 'smooth' });
            }
        });

        setTimeout(function() {
            $('.alert-dismissible').fadeOut('slow');
        }, 5000);
    });
</script>