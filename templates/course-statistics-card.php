<?php
if (!defined('ABSPATH')) {
    exit;
}
?>
<div class="col-xl-6 col-lg-6 col-md-6 custom_col3 diuni_train_order2 mt_30">
    <div class="diuni_training_item diuni_training_item02 h-100">
        <div class="statistic_card_header">
            <div class="text-right">
                <h3 class="text05 font700"><?php echo esc_html($course['title']); ?></h3>
            </div>
            <div class="text-right mt_20">
                <p class="text01 font700">ציון ממוצע: <?php echo esc_html($stats['avg_grade']); ?></p>
            </div>
        </div>

        <div class="text-right mt_30">
            <h3 class="text05 font700">מדד ביטחון</h3>
        </div>
        <div class="row custom_row3">
            <div class="statistic_column_card statistic_column_white">
                <p class="mt_30 font700 text-center">
                    <img class="diuni_table_icon ml_10" src="<?php echo LD_INTERACTIVE_TRAINING_PLUGIN_URL; ?>assets/img/stamp_icon.svg" alt="stamp_icon">
                    חותמת
                </p>
                <div class="d-flex align-items-center justify-content-center">
                    <div class="text-center w-100 mt_20">
                        <div class="d-inline-flex justify-content-center align-items-center">
                            <p>אחוז שאלות</p>
                        </div>
                        <p class="mt_15"><?php echo esc_html($stats['avg_stamp_percent']); ?>%</p>
                    </div>
                    <div class="text-center w-100 mt_20">
                        <div class="d-inline-flex justify-content-center align-items-center">
                            <p>ציון</p>
                        </div>
                        <p class="mt_15"><?php echo esc_html($stats['avg_stamp_score']); ?></p>
                    </div>
                </div>
            </div>
            <div class="statistic_column_card statistic_column_white">
                <p class="mt_30 font700 text-center">
                    <img class="diuni_table_icon ml_10" src="<?php echo LD_INTERACTIVE_TRAINING_PLUGIN_URL; ?>assets/img/diceroll_icon.svg" alt="roulette_icon">
                    רולטה
                </p>
                <div class="d-flex align-items-center justify-content-center">
                    <div class="text-center w-100 mt_20">
                        <div class="d-inline-flex justify-content-center align-items-center">
                            <p>אחוז שאלות</p>
                        </div>
                        <p class="mt_15"><?php echo esc_html($stats['avg_roulette_percent']); ?>%</p>
                    </div>
                    <div class="text-center w-100 mt_20">
                        <div class="d-inline-flex justify-content-center align-items-center">
                            <p>ציון</p>
                        </div>
                        <p class="mt_15"><?php echo esc_html($stats['avg_roulette_score']); ?></p>
                    </div>
                </div>
            </div>
        </div>

        <div class="statistic_card_footer">
            <div class="d-flex align-items-center justify-content-between">
                <div class="d-flex align-items-center">
                    <p class="text01 font700">מדד חוסן מנטלי</p>
                    <div class="tooltip_icon ml_10" data-toggle="tooltip" data-placement="top" title="<?php echo esc_attr($stats['mental_resilience']['message']); ?>">
                        <i class="fal fa-question-circle fa-fw"></i>
                    </div>
                </div>
                <p class="text01"><?php echo esc_html($stats['mental_resilience']['classification']); ?></p>
            </div>
        </div>

        <div class="statistic_card_footer mt_15">
            <div class="text-right">
                <h3 class="text05 font700">אימונים שהושלמו</h3>
            </div>
            <?php foreach ($quizzes_completed as $quiz_data): ?>
                <div class="d-flex align-items-center justify-content-between mt_10">
                    <div class="quiz-title-preview">
                        <span class="short-title"><?php 
                            $full_title = $quiz_data['quiz_title'];
                            $short_title = mb_strlen($full_title) > 30 ? mb_substr($full_title, 0, 30) . '...' : $full_title;
                            echo esc_html($short_title); 
                        ?></span>
                        <?php if (mb_strlen($full_title) > 30): ?>
                            <a href="#" class="show-more-link" onclick="event.preventDefault(); var parent = this.closest('.quiz-title-preview'); parent.querySelector('.short-title').style.display = parent.querySelector('.short-title').style.display === 'none' ? 'inline' : 'none'; parent.querySelector('.full-title').style.display = parent.querySelector('.full-title').style.display === 'none' ? 'inline' : 'none'; this.textContent = this.textContent === 'הצג עוד' ? 'הצג פחות' : 'הצג עוד';">הצג עוד</a>
                            <span class="full-title" style="display:none;"><?php echo esc_html($full_title); ?></span>
                        <?php endif; ?>
                    </div>
                    <div class="d-flex align-items-center">
                        <i class="fas fa-check check-icon ml_10"></i>
                        <p>
                            <?php 
                                echo esc_html($quiz_data['stats']['userScoreFraction'] . ' נכונות'); 
                            ?>
                        </p>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>