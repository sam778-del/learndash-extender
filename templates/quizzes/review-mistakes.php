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

$extender_page_url = get_permalink( get_option( 'ld_extender_page_id' ) );
$quit_url = add_query_arg(
    [
        'quiz_id'     => $quiz_id,
        'quiz_action' => 'result',
    ],
    $extender_page_url
);

$quiz_pro_id = learndash_get_setting($quiz_id, 'quiz_pro');
$quiz_title = $quiz->post_title;
$course_id = get_post_meta($quiz_id, 'course_id', true);
$course = get_post($course_id);
$course_title = $course ? $course->post_title : '';

if ($course_id && !LD_WooCommerce_Integration::check_course_access($course_id)) {
    LD_WooCommerce_Integration::render_access_denied_page(home_url('/learndash-extender/'));
}

// Get quiz questions count
$total_questions = LD_Extender_Data::get_quiz_total_questions($quiz_id);
$quiz_data = new LD_Extender_Quiz_Data($quiz_id);

$user_id = get_current_user_id();

$quiz_time_info = LD_Extender_Data::get_quiz_recommended_time($quiz_id);
$total_recommended_seconds = $quiz_time_info['total_seconds'] * 60;
$total_recommended_minutes = $total_recommended_seconds / 60;

if ($total_questions > 0 && $total_recommended_minutes > 0) {
    $timer_per_question_minutes = round($total_recommended_minutes / $total_questions, 1);
    $timer_per_question_seconds = round($total_recommended_seconds / $total_questions);
} else {
    $timer_per_question_seconds = 15;
}

$quiz_nonce = '';
if ( ! empty( $user_id ) ) {
    $quiz_nonce = wp_create_nonce( 'sfwd-quiz-nonce-' . $quiz_id . '-' . $quiz_pro_id . '-' . $user_id );
} else {
    $quiz_nonce = wp_create_nonce( 'sfwd-quiz-nonce-' . $quiz_id . '-' . $quiz_pro_id . '-0' );
}

include(LD_INTERACTIVE_TRAINING_PLUGIN_DIR . 'templates/quizzes/parts/header.php');
?>
<!-- <div id="quiz-submission-overlay" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.7); z-index: 10000; justify-content: center; align-items: center; flex-direction: column; color: white; font-size: 1.5em; text-align: center; cursor: wait; direction: rtl;">
    <div class="quiz-spinner-animation" style="border: 5px solid #f3f3f3; border-top: 5px solid #5cb85c; border-radius: 50%; width: 40px; height: 40px; animation: spin 1s linear infinite; margin-bottom: 15px;"></div>
    <p id="quiz-submission-message" style="margin: 0; padding: 0;">שולח...</p>
</div> -->

<div class="quize_popup_wrap start_btn" style="display: none;">
   <div class="quize_popup_item">
      <img class="quize_img01" src="<?php echo LD_INTERACTIVE_TRAINING_PLUGIN_URL; ?>assets/img/quize_img01.png" alt="quize_img01">
      <h2 class="mt_10 text02 font700">זהו האימון המסכם הראשון שלך!</h2>
      <p class="mt_20">לפני שנתחיל נעבור על אפשרויות הסימון</p>
      <button class="training_btn bg1 mt_20">יאללה, בואו נתחיל</button>
      <div class="text-center">
         <a class="skip_btn" href="#">דלג</a>
      </div>
   </div>
</div>

<div class="info_box">
   <div class="info_item">
      <h3 class="text02 font700">כמה כללים של החידון הזה</h3>
      <ul>
         <li>1. יהיו לך רק <?php 
            if ($timer_per_question_seconds >= 60) {
                echo $timer_per_question_minutes . ' דקות';
            } else {
                echo $timer_per_question_seconds . ' שניות';
            }
         ?> לכל שאלה.</li>
         <li>2. לאחר שתבחר את התשובה שלך, לא ניתן לבטל אותה.</li>
         <li>3. השעון יכול לרדת מתחת לאפס אם תחרוג מהזמן המוקצב.</li>
         <li>4. אתה לא יכול לצאת מהחידון בזמן שאתה משחק.</li>
         <li>5. תקבל נקודות על בסיס התשובות הנכונות שלך.</li>
      </ul>
      <div class="buttons">
          <button class="quit training_btn">צא מהחידון</button>
          <button class="restart training_btn bg1">לְהַמשִׁיך</button>
      </div>
   </div>
</div>

<div class="result_box">
   <script src="https://unpkg.com/@dotlottie/player-component@2.7.12/dist/dotlottie-player.mjs" type="module"></script>
    <dotlottie-player src="https://lottie.host/4f19c013-9d75-498f-86bd-c4f1185e390b/vU5phBm8w0.lottie" background="transparent" speed="1" loop autoplay></dotlottie-player>
   <img class="quize_img02 img-fluid" src="<?php echo LD_INTERACTIVE_TRAINING_PLUGIN_URL; ?>assets/img/quize_img02.png" alt="quize_img02"> 
   <h2 class="text02 mt_50">כל הכבוד - סיימת את האימון!</h2>
   <div class="score_text mt_20"></div>
   <div class="buttons">
       <a href="<?php echo esc_url( $quit_url ); ?>" class="restart training_btn">לדו"ח התחקור</a>
       <a href="<?php echo esc_url(home_url('/learndash-extender/')); ?>" class="quit training_btn bg1 ">חזרה לאימונים המסכמים</a>
   </div>
</div>

<div class="training_question_wrapper">
   <div class="row">
      <div class="col-lg-8 col-md-7">
         <div class="question_right_box">
            <h2 class="topic_head font700 text02"><?php echo esc_html($course_title); ?> - <?php echo esc_html($quiz_title); ?></h2>
            <h3 class="total_que text01 font700 mt_40">שאלה <?php echo esc_html($total_questions); ?></h3>
            <div class="quiz_box mt_30">
                 <div>
                     <div class="que_text"><span></span></div>
                     <div class="option_list mt_5"></div>
                 </div>
                 <div class="d-flex align-items-center justify-content-end flex-wrap">
                     <div class="training_question_btn_wrap training_question_btn_wrap01">
                        <div class="overlay2"></div>
                        <a class="stamp_btn custom_btn" href="#"><svg xmlns="http://www.w3.org/2000/svg" width="20.429" height="23.342" viewBox="0 0 20.429 23.342">
                          <g id="stamp_3_" data-name="stamp (3)" transform="translate(-11.683 -14.866) rotate(30)">
                            <path id="Path_5980" data-name="Path 5980" d="M284.362,12.2c.225-1.106.572-2.822.574-2.824.656-.77,1.06-3.948,1.06-5.115a3.714,3.714,0,1,0-7.347,0c0,1.167.4,4.346,1.06,5.115l.574,2.824Z" transform="translate(-248.917)" fill="#8dc63f"/>
                            <path id="Path_5981" data-name="Path 5981" d="M71.9,793a.346.346,0,0,1-.048,0v.86A1.136,1.136,0,0,0,72.985,795H87.452a1.136,1.136,0,0,0,1.135-1.135V793l-.048,0Z" transform="translate(-46.812 -774.996)" fill="#8dc63f"/>
                            <path id="Path_5982" data-name="Path 5982" d="M42.12,575.684a1.169,1.169,0,0,0,.345-.2,1.135,1.135,0,0,0,.4-.863v-1.984a1.136,1.136,0,0,0-1.135-1.135H25.085a1.136,1.136,0,0,0-1.135,1.135v1.984a1.135,1.35,0,0,0,.4.863,1.17,1.17,0,0,0,.345.2,1.1,1.1,0,0,0,.345.068l.048,0h16.64a.337.337,0,0,0,.048,0A1.164,1.164,0,0,0,42.12,575.684Z" transform="translate(0 -558.525)" fill="#8dc63f"/>
                          </g>
                        </svg>חותמת </a>
                        <div class="question_toltip">
                           <p>נסמן כשיש לנו ביטחון בתשובה</p>
                           <a href="#" class="training_btn bg1 mt_5">הבא</a>
                        </div>
                     </div>
                     <div class="training_question_btn_wrap training_question_btn_wrap02">
                        <div class="overlay2"></div>
                        <a class="dice_btn custom_btn" href="#"><svg xmlns="http://www.w3.org/2000/svg" width="16.225" height="17" viewBox="0 0 16.225 17">
                          <g id="dice-roll" transform="translate(-0.616)">
                            <path id="Path_5945" data-name="Path 5945" d="M.616,1.353v14.3A1.351,1.351,0,0,0,1.967,17H15.489a1.352,1.352,0,0,0,1.352-1.352V1.353A1.356,1.356,0,0,0,15.488,0H1.967A1.354,1.354,0,0,0,.616,1.353ZM5.757,13.117a1.749,1.749,0,1,1-1.749-1.75A1.751,1.751,0,0,1,5.757,13.117Zm9.4-9.591A1.75,1.75,0,1,1,13.4,1.777,1.748,1.748,0,0,1,15.153,3.526ZM10.476,8.5A1.749,1.749,0,1,1,8.727,6.752,1.749,1.749,0,0,1,10.476,8.5Z" fill="#e30d0d"/>
                          </g>
                        </svg>רולטה </a>
                        <div class="question_toltip">
                           <p>נסמן כשמדובר בניחוש שאינו מבוסס על שום ידע</p>
                           <a href="#" class="training_btn bg1 mt_5">הבא</a>
                        </div>
                     </div>
                     <div class="training_question_btn_wrap training_question_btn_wrap03">
                        <div class="overlay2"></div>
                        <a class="paper_btn custom_btn" href="#"><svg xmlns="http://www.w3.org/2000/svg" width="20" height="19.995" viewBox="0 0 20 19.995">
                          <g id="_10-mark_-paper_-paper-pin_-pin_-reminder" data-name="10-mark,-paper,-paper-pin,-pin,-reminder" transform="translate(-5.44 -5.74)">
                            <path id="Path" d="M16.354,6.375a2.178,2.178,0,0,1,3.072,0L24.8,11.751a2.173,2.173,0,1,1-3.072,3.072l-.384-.384-3.206,3.206a7.655,7.655,0,0,1-1.787,7.932.546.546,0,0,1-.768,0l-4.609-4.609L7.521,24.425a.543.543,0,1,1-.768-.768L10.209,20.2,5.6,15.592a.538.538,0,0,1,0-.768,7.61,7.61,0,0,1,7.931-1.787L16.738,9.83l-.384-.383a2.173,2.173,0,0,1,0-3.072Z"/>
                          </g>
                        </svg>לחזור לשאלה  </a>
                        <div class="question_toltip">
                           <p>נסמן כשנרצה לשוב לשאלה</p>
                           <a href="#" class="training_btn bg1 mt_5">הבא</a>
                        </div>
                     </div>
                  </div>
                  <div class="text-center navigation-controls mt_50">
                     <button class="nav-button prev-arrow" title="השאלה הקודמת">
                        <span>השאלה הקודמת</span>
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M9 18l6-6-6-6"/>
                        </svg>
                     </button>
                     <button class="training_btn bg1 next_btn">לשאלה הבאה</button>
                     <button class="nav-button next-arrow" title="השאלה הבאה">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M15 18l-6-6 6-6"/>
                        </svg>
                        <span>השאלה הבאה</span>
                     </button>
                  </div>
             </div>
         </div>
      </div>
      <div class="col-lg-4 col-md-5 padding-mobile">
         <div class="question_left_box">
            <h2 class="text01 font700">שאלות</h2>
            <div class="qestion_identify d-flex align-items-center">
               <p class="d-flex align-items-center mt_26"><span class="answered"></span> נענה</p>
               <p class="d-flex align-items-center mt_26"><span></span> לא נענה</p>
            </div>
            <div class="mt_20 d-flex align-items-start justify-content-between">
               <div class="question_answer_item">
                  <?php 
                  $quiz_questions = range(1, $total_questions); 
                  $half_count = ceil($total_questions / 2);
                  $index = 1;
                  
                  foreach($quiz_questions as $question_id => $position) {
                      if ($index <= $half_count) {
                          echo '<div class="question_answer_item_sub" data-question-index="' . ($index - 1) . '">';
                          echo '<p>.' . $index . '</p>';
                          echo '<img class="mark_paper_icon" src="' . LD_INTERACTIVE_TRAINING_PLUGIN_URL . 'assets/img/mark_paper_icon.svg" alt="mark_paper_icon">';
                          echo '</div>';
                      }
                      $index++;
                  }
                  ?>
               </div>
               <div class="question_answer_item">
                  <?php 
                  $index = 1;
                  foreach($quiz_questions as $question_id => $position) {
                      if ($index > $half_count) {
                          echo '<div class="question_answer_item_sub" data-question-index="' . ($index - 1) . '">';
                          echo '<p>.' . $index . '</p>';
                          echo '<img class="mark_paper_icon" src="' . LD_INTERACTIVE_TRAINING_PLUGIN_URL . 'assets/img/mark_paper_icon.svg" alt="mark_paper_icon">';
                          echo '</div>';
                      }
                      $index++;
                  }
                  ?>
               </div>
            </div>
         </div>
      </div>
   </div>
</div>

<div class="time_counter_wrapper">
   <div class="container">
      <div class="time_counter_wrap d-flex align-items-center flex-wrap">
         <div class="training_question_btn_wrap training_question_btn_wrap05">
            <div class="overlay2"></div>
            <div class="eye_icon">
               <img class="eye_icon01 img-fluid" src="<?php echo LD_INTERACTIVE_TRAINING_PLUGIN_URL; ?>assets/img/eye_icon01.svg" alt="eye_icon01">
               <img class="eye_icon02 img-fluid" src="<?php echo LD_INTERACTIVE_TRAINING_PLUGIN_URL; ?>assets/img/eye_icon02.svg" alt="eye_icon02">
            </div>
            <div class="question_toltip">
               <p>ניתן ללחוץ כדי להסתיר את השעון</p>
               <a href="#" class="training_btn bg1 mt_5">סיום</a>
            </div>
         </div>
         <p class="count_down ml_50"><img class="clock_icon img-fluid" src="<?php echo LD_INTERACTIVE_TRAINING_PLUGIN_URL; ?>assets/img/clock_icon.svg" alt="clock_icon"><span id="countdown">00:00</span>דקות נותרו לאימון </p>
         <!-- <div class="timer ml_50">
            <div class="d-flex align-items-center">
               <p class="time_left_txt d-flex align-items-center"><img class="clock_icon img-fluid" src="<?php echo LD_INTERACTIVE_TRAINING_PLUGIN_URL; ?>assets/img/clock_icon.svg" alt="clock_icon"><span class="timer_sec">15</span> </p>
               :0 <span class="time_left">נותרו לשאלה  </span>
            </div>
         </div> -->
         <div class="training_question_btn_wrap training_question_btn_wrap04">
            <div class="overlay2"></div>
            <a class="training_btn" href="#">עצירת השעון</a>
            <div class="question_toltip">
               <p>ניתן לעצור את השעון לצורך הפסקה</p>
               <a href="#" class="training_btn bg1 mt_5">הבא</a>
            </div>
         </div>
         <div class="time_line"></div>
      </div>
   </div>
</div>

<?php include(LD_INTERACTIVE_TRAINING_PLUGIN_DIR . 'templates/quizzes/parts/footer.php'); ?>
<style>
    .padding-mobile {
        padding-bottom: 75px;
    }
    @media (max-width: 768px) {
        .padding-mobile {
            padding-bottom: 105px;
        }
    }
    
    /* Quiz result message styling */
    .score_text {
        text-align: center;
        font-size: 18px;
        line-height: 1.6;
        color: #333;
        margin: 20px 0;
    }
    
    .score_text br {
        margin-bottom: 10px;
    }
    
    @media (max-width: 768px) {
        .score_text {
            font-size: 16px;
            line-height: 1.5;
        }
    }
    .question_answer_item_sub {
        cursor: pointer;
        position: relative;
        transition: all 0.3s ease;
    }
    .question_answer_item_sub:hover {
        background-color: rgba(141, 198, 63, 0.1);
        transform: translateY(-2px);
    }
    .question_answer_item_sub:hover::after {
        width: 100%;
    }
    .question_answer_item_sub.active::after {
        width: 100%;
        background-color: #8dc63f;
    }
    
    .question_answer_item_sub.has_answered {
        background-color: #B3EBF2 !important;
    }
    
    .question_answer_item_sub.correctly-answered {
        background-color: rgba(144, 238, 144, 0.5) !important; /* Light green for correctly answered questions */
        border: 1px solid #90EE90;
    }
    
    .option.review-disabled {
        cursor: not-allowed;
        opacity: 0.8;
    }
    
    .option.user-correct {
        border: 2px solid #90EE90;
    }
    .navigation-controls {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 15px;
        margin-top: 30px;
        width: 100%;
        flex-wrap: wrap;
    }
    .nav-button {
        min-width: 150px;
        height: 50px;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 25px;
        background: #f5f5f5;
        border: 1px solid #ddd;
        cursor: pointer;
        transition: all 0.3s ease;
        color: #333;
        padding: 0 20px;
        font-size: 16px;
        font-weight: 500;
        gap: 10px;
        box-shadow: 0 2px 4px rgba(0,0,0,0.05);
    }
    .nav-button svg {
        flex-shrink: 0;
    }
    .nav-button span {
        white-space: nowrap;
    }
    .prev-arrow span {
        order: 2;
    }
    .prev-arrow svg {
        order: 1;
    }
    .next-arrow span {
        order: 1;
    }
    .next-arrow svg {
        order: 2;
    }
    .nav-button:hover {
        background: #e9e9e9;
        transform: translateY(-2px);
        box-shadow: 0 4px 8px rgba(0,0,0,0.1);
    }
    .nav-button:disabled {
        opacity: 0.5;
        cursor: not-allowed;
        transform: none;
        box-shadow: none;
    }
    .next_btn {
        min-width: 200px;
        padding: 0 20px;
        height: 50px;
        font-weight: 600;
        font-size: 18px;
        border-radius: 25px;
    }
    @media (max-width: 768px) {
        .navigation-controls {
            flex-direction: column;
            gap: 10px;
        }
        .nav-button, .next_btn {
            width: 100%;
            max-width: 320px;
        }
    }
</style>
<script>
    (function() {
        jQuery(document).ready(function($) {
        var quizId = <?php echo $quiz_id; ?>;
        var courseId = <?php echo absint($course_id); ?>;
        var lessonId = 0;
        var topicId = 0;
        var quizType = "<?php echo isset($_GET['type']) ? esc_js($_GET['type']) : ''; ?>";
        var quizQuestions = [];
        var currentQuestion = 0;
        var score = 0;
        var userAnswers = {};
        var confidenceMarks = {};
        var reviewFlags = {};
        var questionTimings = {};
        var quizStarted = false;
        var timerVisible = true;
        var quizTimer;
        var questionTimer;
        var questionStartTime;
        var timeLineTimer;
        var timeLine = $('.time_line');
        var $loadingDiv = $('#quiz-loading');
        var $quizBox = $('.quiz_box');
        var $resultBox = $('.result_box');
        var $trainingWrapper = $('.training_question_wrapper');
        var $timeCounter = $('.time_counter_wrapper');
        var $startBtn = $('.start_btn');
        var $infoBox = $('.info_box');
        var $quizPopup = $('.quize_popup_wrap');
        var $scoreText = $('.score_text');
        
        var shownTooltips = {
            'stamp': false,
            'dice': false,
            'paper': false,
            'timer': false,
            'eye': false
        };

        let results = new Object();
        let catResults = new Object();
        let quizActions = new Object();
        let startTime = 0;
        let quizEndTimer = 0;
        let quizStartTimer = 0;
        let timespent = 0;
        const reviewData = <?php echo wp_json_encode($quiz_data->get_review_data()['data']); ?>;
        console.log(reviewData);
        
        try {
            const savedTooltips = localStorage.getItem('ld_shown_tooltips');
            if (savedTooltips) {
                shownTooltips = JSON.parse(savedTooltips);
            }
        } catch (e) {
            console.error('Error loading tooltip state from localStorage:', e);
        }

        function saveTooltipState() {
            try {
                localStorage.setItem('ld_shown_tooltips', JSON.stringify(shownTooltips));
            } catch (e) {
                console.error('Error saving tooltip state to localStorage:', e);
            }
        }

        function shouldShowTooltip(tooltipType) {
            return !shownTooltips[tooltipType];
        }

        function updateTooltipVisibility() {
            if (!shouldShowTooltip('stamp')) {
                $('.training_question_btn_wrap01 .question_toltip').hide();
                $('.training_question_btn_wrap01 .overlay2').hide();
            }
            if (!shouldShowTooltip('dice')) {
                $('.training_question_btn_wrap02 .question_toltip').hide();
                $('.training_question_btn_wrap02 .overlay2').hide();
            }
            if (!shouldShowTooltip('paper')) {
                $('.training_question_btn_wrap03 .question_toltip').hide();
                $('.training_question_btn_wrap03 .overlay2').hide();
            }
            if (!shouldShowTooltip('timer')) {
                $('.training_question_btn_wrap04 .question_toltip').hide();
                $('.training_question_btn_wrap04 .overlay2').hide();
            }
            if (!shouldShowTooltip('eye')) {
                $('.training_question_btn_wrap05 .question_toltip').hide();
                $('.training_question_btn_wrap05 .overlay2').hide();
            }
        }

        // Call this function on page load
        updateTooltipVisibility();

        // Modified hover handlers to only show overlay for unviewed tooltips
        $('.training_question_btn_wrap01').hover(
            function() {
                if (shouldShowTooltip('stamp')) {
                    $(this).find('.overlay2').css({visibility: 'visible', opacity: 1});
                }
            },
            function() {
                $(this).find('.overlay2').css({visibility: 'hidden', opacity: 0});
            }
        );
        
        $('.training_question_btn_wrap02').hover(
            function() {
                if (shouldShowTooltip('dice')) {
                    $(this).find('.overlay2').css({visibility: 'visible', opacity: 1});
                }
            },
            function() {
                $(this).find('.overlay2').css({visibility: 'hidden', opacity: 0});
            }
        );
        
        $('.training_question_btn_wrap03').hover(
            function() {
                if (shouldShowTooltip('paper')) {
                    $(this).find('.overlay2').css({visibility: 'visible', opacity: 1});
                }
            },
            function() {
                $(this).find('.overlay2').css({visibility: 'hidden', opacity: 0});
            }
        );
        
        $('.training_question_btn_wrap04').hover(
            function() {
                if (shouldShowTooltip('timer')) {
                    $(this).find('.overlay2').css({visibility: 'visible', opacity: 1});
                }
            },
            function() {
                $(this).find('.overlay2').css({visibility: 'hidden', opacity: 0});
            }
        );
        
        $('.training_question_btn_wrap05').hover(
            function() {
                if (shouldShowTooltip('eye')) {
                    $(this).find('.overlay2').css({visibility: 'visible', opacity: 1});
                }
            },
            function() {
                $(this).find('.overlay2').css({visibility: 'hidden', opacity: 0});
            }
        );

        $(document).on('click', function(e) {
            if (!$(e.target).closest('.training_question_btn_wrap').length) {
                $('.training_question_btn_wrap').removeClass('add');
            }
        });

        window.addEventListener('beforeunload', async function (e) {
            if (quizStarted && !$resultBox.hasClass('activeResult')) {
                // sendQuizCompleted();
            }
        });

        function ensureOverlayExists() {
            let $overlay = $('#quiz-submission-overlay');
            if ($overlay.length === 0) {
                $('body').append(`
                    <div id="quiz-submission-overlay" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.7); z-index: 10000; justify-content: center; align-items: center; flex-direction: column; color: white; font-size: 1.5em; text-align: center; cursor: wait; direction: rtl;">
                        <style>
                            @keyframes spin {
                                0% { transform: rotate(0deg); }
                                100% { transform: rotate(360deg); }
                            }
                            .quiz-spinner-animation {
                                border: 5px solid #f3f3f3;
                                border-top: 5px solid #5cb85c;
                                border-radius: 50%;
                                width: 40px;
                                height: 40px;
                                animation: spin 1s linear infinite;
                                -webkit-animation: spin 1s linear infinite;
                                margin-bottom: 15px;
                            }
                            .button-spinner-animation {
                                display: inline-block;
                                width: 1em;
                                height: 1em;
                                border: 2px solid rgba(255,255,255,0.3);
                                border-radius: 50%;
                                border-top-color: #fff;
                                animation: spin 1s ease-in-out infinite;
                                -webkit-animation: spin 1s ease-in-out infinite;
                                margin-left: 5px;
                                vertical-align: middle;
                            }
                        </style>
                        <div class="quiz-spinner-animation" style="border: 5px solid #f3f3f3; border-top: 5px solid #FFE2AF; border-radius: 50%; width: 40px; height: 40px; animation: spin 1s linear infinite; -webkit-animation: spin 1s linear infinite; margin-bottom: 15px;"></div>
                        <p id="quiz-submission-message">שולח...</p>
                    </div>
                `);
                $overlay = $('#quiz-submission-overlay');
            }
            return $overlay;
        }

        function showSubmissionSpinner(message = 'מעבד נתונים...') {
            const $overlay = ensureOverlayExists();
            $overlay.find('#quiz-submission-message').text(message);
            $overlay.css('display', 'flex');
        }

        function hideSubmissionSpinner() {
            const $overlay = ensureOverlayExists();
            $overlay.hide();
        }

        function getSelectedOptionsFormatted() {
            const formattedResults = {};

            if (typeof quizQuestions === 'undefined' || quizQuestions === null || !Array.isArray(quizQuestions)) {
                return {};
            }

            for (let i = 0; i < quizQuestions.length; i++) {
                const question = quizQuestions[i];

                if (!question || typeof question.id === 'undefined' || !Array.isArray(question.options)) {
                    console.warn(`getSelectedOptionsFormatted: Skipping question at index ${i} due to missing or invalid data (e.g., missing id or options array).`);
                    continue;
                }

                const questionNumberKey = question.question_pro_id;

                const selectedOptionIndex = userAnswers[i];

                const responseOptions = {};
                for (let j = 0; j < question.options.length; j++) {
                    responseOptions[j.toString()] = (selectedOptionIndex === j);
                }

                formattedResults[questionNumberKey] = {
                    response: responseOptions,
                    question_pro_id: question.question_pro_id,
                    question_post_id: question.id
                };
            }

            return formattedResults;
        }

        async function finalizeQuizComplete() {
            const payload = {
                action: 'wp_pro_quiz_completed_quiz',
                course_id: courseId,
                lesson_id: lessonId,
                topic_id: topicId,
                quiz: quizId,
                quizId: <?php echo (int) $quiz_pro_id; ?>,
                results: results,
                timespent: timespent,
                quiz_nonce: '<?php echo esc_js($quiz_nonce); ?>'
            };

            return new Promise((resolve, reject) => {
                $.ajax({
                    url: ld_interactive_data.root + 'ld-interactive/v1/quiz-completed',
                    method: 'POST',
                    contentType: 'application/json',
                    data: JSON.stringify(payload),
                    beforeSend: function (xhr) {
                        xhr.setRequestHeader('X-WP-Nonce', ld_interactive_data.nonce);
                    },
                    success: function(response) {
                        console.log(response);
                        resolve(response);
                    },
                    error: function(xhr, status, error) {
                        reject(xhr);
                    }
                });
            });
        }

        async function sendQuizCompleted () {
            const answerResponse = getSelectedOptionsFormatted();

            const payload = {
                quiz: quizId,
                quizId: <?php echo (int) $quiz_pro_id; ?>,
                course_id: courseId,
                quiz_nonce: '<?php echo esc_js($quiz_nonce); ?>',
                responses: answerResponse
            };

            try {
                const response = await new Promise((resolve, reject) => {
                    $.ajax({
                        url: ld_interactive_data.root + 'ld-interactive/v1/ld-ajax-quiz-submit',
                        method: 'POST',
                        contentType: 'application/json',
                        data: JSON.stringify(payload),
                        beforeSend: function (xhr) {
                            xhr.setRequestHeader('X-WP-Nonce', ld_interactive_data.nonce);
                        },
                        success(response) {
                            resolve(response);
                        },
                        error(xhr) {
                            reject(xhr);
                        }
                    });
                });

                if (!response.success) return;

                const json = typeof response.data === 'string' ? JSON.parse(response.data) : response.data;

                $.each(quizQuestions, function (index, question) {
                    const question_id = question.question_pro_id;
                    var data = { id: question_id };

                    if (typeof json[question_id] !== 'undefined') {
                        const result = json[question_id];

                        results[data.id].points = result.p;
                        results[data.id].p_nonce = result.p_nonce || '';
                        results[data.id].correct = Number(result.c);
                        results[data.id].data = result.s;
                        results[data.id].a_nonce = result.a_nonce || '';
                        results[data.id].possiblePoints = result.e.possiblePoints;

                        if (
                            !results[data.id].data ||
                            $.isEmptyObject(results[data.id].data)
                        ) {
                            if (
                                result.e.type === 'single' ||
                                result.e.type === 'multiple'
                            ) {
                                const userAnswerIndex = userAnswers[index];
                                const totalOptions = quizQuestions[index]?.options?.length || 0;
                                const userAnswerArray = new Array(totalOptions).fill(0);

                                if (typeof userAnswerIndex === 'number' && userAnswerIndex >= 0 && userAnswerIndex < totalOptions) {
                                    userAnswerArray[userAnswerIndex] = 1;
                                }
                                results[data.id].data = userAnswerArray;
                            }
                        }

                        if (result.e.graded_id !== undefined && result.e.graded_id > 0) {
                            results[data.id].graded_id = result.e.graded_id;
                        }

                        if (result.e.graded_status !== undefined) {
                            results[data.id].graded_status = result.e.graded_status;
                        }

                        results.comp.points += result.p;
                        catResults[data.catId] += result.p;

                        if (result.c) {
                            results.comp.correctQuestions += 1;
                        }
                    }
                });

                await finalizeQuizComplete();

            } catch (xhr) {
                console.error('Quiz submission failed:', xhr.responseText || xhr.statusText);
            }
        }

        fetchQuizDataAndProgress();

        function getCurrentQuestionId() {
            return quizQuestions[currentQuestion].id;
        }

        function saveResponseTime(questionId, timeInSec) {
            const mins = Math.floor(timeInSec / 60);
            const secs = Math.floor(timeInSec % 60);
            const formatted = `${mins}:${secs < 10 ? '0' + secs : secs}`;
        }
        
        function fetchQuizDataAndProgress() {
            $loadingDiv.show();
            $quizBox.hide();
            $resultBox.hide();
            $trainingWrapper.hide();
            $timeCounter.hide();
            
            $.when(
                // $.ajax({
                //     url: ld_interactive_data.root + 'ld-interactive/v1/quiz-questions/' + quizId,
                //     method: 'GET',
                //     beforeSend: function(xhr) {
                //         xhr.setRequestHeader('X-WP-Nonce', ld_interactive_data.nonce);
                //     },
                //     data: {
                //         type: quizType
                //     }
                // }),
                $.ajax({
                    url: ld_interactive_data.root + 'ld-interactive/v1/quiz-progress/' + quizId,
                    method: 'GET',
                    beforeSend: function(xhr) {
                        xhr.setRequestHeader('X-WP-Nonce', ld_interactive_data.nonce);
                    }
                })
            ).done(async function(progressResponse) {
                console.log(progressResponse)
                $loadingDiv.hide();
                $quizBox.show();
                // $resultBox.show();
                $trainingWrapper.show();
                $timeCounter.show();
                
                if (false) {
                    var progress = progressResponse.progress;
                    if (progress.completed) {
                        currentQuestion = progress.current_question;
                        score = progress.score;
                        userAnswers = progress.user_answers;
                        await showResult();
                        return;
                    }
                    
                    if (progress.current_question > 0) {
                        currentQuestion = progress.current_question;
                        userAnswers = progress.user_answers;
                        score = progress.score;
                        
                        if (progress.actions) {
                            $.each(progress.actions, function(qIndex, actions) {
                                $.each(actions, function(i, action) {
                                    if (action === 'stamp') {
                                        confidenceMarks[qIndex] = true;
                                    } else if (action === 'dice') {
                                        // Handle dice action
                                    } else if (action === 'paper') {
                                        reviewFlags[qIndex] = true;
                                    }
                                });
                            });
                        }
                        
                        $startBtn.removeClass('activeInfo');
                        $infoBox.removeClass('activeInfo');
                        $quizPopup.removeClass('add');
                        $quizBox.addClass('activeInfo');
                        $trainingWrapper.addClass('activeInfo');
                        $timeCounter.addClass('activeInfo');
                        // $timeCounter.hide();
                        
                        await loadQuestion(currentQuestion);
                        quizStarted = true;
                        
                        startTimer();
                        
                        updateQuizUI();
                    } else {
                        $startBtn.addClass('activeInfo');
                    }
                } else {
                    $startBtn.addClass('activeInfo');
                }
            }).fail(function() {
                $loadingDiv.hide();
                alert('Error communicating with server. Please try again.');
                $startBtn.addClass('activeInfo');
            });
        }
        
        function updateQuizUI() {
            $('.question_answer_item_sub').each(function(index) {
                if (index < quizQuestions.length) {
                                    if (userAnswers[index] !== undefined) {
                    $(this).addClass('has_answered');
                }
                    
                    if (confidenceMarks[index]) {
                        if ($(this).find('.question_answer_bar').length === 0) {
                            $(this).find('p').after('<div class="question_answer_bar"></div>');
                        }
                        $(this).find('.question_answer_bar').html(
                            '<img src="<?php echo LD_INTERACTIVE_TRAINING_PLUGIN_URL; ?>assets/img/stamp_icon.svg" alt="stamp_icon">'
                        );
                    }
                    
                    if (reviewFlags[index]) {
                        $(this).addClass('active');
                    }
                }
            });
            
            if (currentQuestion === quizQuestions.length - 1) {
                $('.next_btn').text('סיימתי');
            }
        }
        
        $('.start_btn button, .skip_btn').click(async function() {
            if ($(this).hasClass('skip_btn')) {
                $startBtn.removeClass('activeInfo');
                $infoBox.removeClass('activeInfo');
                $quizPopup.toggleClass('add');

                if (!quizStarted) {
                    await loadQuestion(currentQuestion);
                    quizStarted = true;
                    lockQuiz(); // Lock the quiz when started
                    startTimer();
                }
            } else {
                $infoBox.addClass('activeInfo');
                $startBtn.removeClass('activeInfo');
                $quizPopup.addClass('add');
            }
        });
        
        $('.info_box .quit.training_btn').click(function() {
            unlockQuiz();
            window.location.href = ld_interactive_data.coursesPage;
        });
        
        $('.info_box .restart').click(async function() {
            $infoBox.removeClass('activeInfo');
            $quizBox.addClass('activeInfo');
            $trainingWrapper.addClass('activeInfo');
            $timeCounter.addClass('activeInfo');
            // $timeCounter.hide();
            
            if (!quizStarted) {
                await loadQuestion(currentQuestion);
                quizStarted = true;
                startTimer();
            }
        });
        
        $('.training_question_btn_wrap05').click(function() {
            timerVisible = !timerVisible;
            if (timerVisible) {
                $timeCounter.removeClass('hidden');
            } else {
                $timeCounter.addClass('hidden');
            }
            
            // Show tooltip only if it hasn't been shown before
            if (shouldShowTooltip('eye')) {
                $(this).addClass('add');
            }
        });
        
        $('.stamp_btn').click(function(e) {
            e.preventDefault();
            if (!quizStarted) return;
            
            confidenceMarks[currentQuestion] = true;
            $(this).closest('.training_question_btn_wrap01').addClass('stamped');
            
            var $questionItem = $('.question_answer_item_sub').eq(currentQuestion);
            if (!isQuestionAnswered(currentQuestion)) {
                $questionItem.addClass('running');
            }
            
            if ($questionItem.find('.question_answer_bar').length === 0) {
                $questionItem.find('p').after('<div class="question_answer_bar"></div>');
            }
            
            $questionItem.find('.question_answer_bar').html(
                '<img src="<?php echo LD_INTERACTIVE_TRAINING_PLUGIN_URL; ?>assets/img/stamp_icon.svg" alt="stamp_icon">'
            );
            
            saveQuizAction('stamp');
            
            // Show tooltip only if it hasn't been shown before
            if (shouldShowTooltip('stamp')) {
                $(this).closest('.training_question_btn_wrap01').addClass('add');
            }
        });
        
        $('.dice_btn').click(function(e) {
            e.preventDefault();
            if (!quizStarted) return;
            
            $(this).closest('.training_question_btn_wrap02').addClass('rolled');
            
            var $questionItem = $('.question_answer_item_sub').eq(currentQuestion);
            if (!isQuestionAnswered(currentQuestion)) {
                $questionItem.addClass('running');
            }
            
            if ($questionItem.find('.question_answer_bar').length === 0) {
                $questionItem.find('p').after('<div class="question_answer_bar"></div>');
            }
            
            $questionItem.find('.question_answer_bar').html(
                '<img src="<?php echo LD_INTERACTIVE_TRAINING_PLUGIN_URL; ?>assets/img/diceroll_icon.svg" alt="diceroll_icon">'
            );
            
            saveQuizAction('dice');
            
            if (shouldShowTooltip('dice')) {
                $(this).closest('.training_question_btn_wrap02').addClass('add');
            }
        });
        
        $('.paper_btn').click(function(e) {
            e.preventDefault();
            if (!quizStarted) return;
            
            reviewFlags[currentQuestion] = true;
            $(this).closest('.training_question_btn_wrap03').addClass('paper');
            
            var $questionItem = $('.question_answer_item_sub').eq(currentQuestion);
            if (!isQuestionAnswered(currentQuestion)) {
                $questionItem.addClass('running');
            }
            
            if ($questionItem.find('.question_answer_bar').length === 0) {
                $questionItem.find('p').after('<div class="question_answer_bar"></div>');
            }
            
            $questionItem.find('.question_answer_bar').html(
                '<img src="<?php echo LD_INTERACTIVE_TRAINING_PLUGIN_URL; ?>assets/img/paper_icon.svg" alt="mark_paper_icon">'
            );
            
            saveQuizAction('paper');

            if (shouldShowTooltip('paper')) {
                $(this).closest('.training_question_btn_wrap03').addClass('add');
            }
        });
        
        function saveCurrentQuestionTime() {
            if (!quizStarted || !quizQuestions || !quizQuestions[currentQuestion]) return;
            
            // Only record time if we've spent some time on this question
            if (questionStartTime) {
                const questionId = quizQuestions[currentQuestion].question_pro_id;
                
                // Calculate time spent on this question
                let timeSpent = Math.round((new Date() - questionStartTime) / 1000);
                
                // Don't count time if we were paused
                if (window.isPaused) {
                    console.log('Question time not recorded while paused');
                    return;
                }
                
                // Initialize if needed
                if (!results[questionId]) {
                    results[questionId] = { time: 0 };
                }
                
                // Add time to this question's total
                results[questionId].time += timeSpent;
                console.log('Saved time for question ' + (currentQuestion + 1) + ': +' + timeSpent + 's (total: ' + results[questionId].time + 's)');
            }
        }
        
        function updateNavigationButtons() {
            // Update question counter in navigation
            const totalQuestions = quizQuestions ? quizQuestions.length : 0;
            const questionNumber = currentQuestion + 1;
            
            // Disable previous arrow if on first question
            if (currentQuestion === 0) {
                $('.prev-arrow').prop('disabled', true);
                $('.prev-arrow').css('opacity', '0.5');
            } else {
                $('.prev-arrow').prop('disabled', false);
                $('.prev-arrow').css('opacity', '1');
            }
            
            // Disable next arrow if on last question
            if (currentQuestion === quizQuestions.length - 1) {
                $('.next-arrow').prop('disabled', true);
                $('.next-arrow').css('opacity', '0.5');
                $('.next_btn').text('סיימתי');
            } else {
                $('.next-arrow').prop('disabled', false);
                $('.next-arrow').css('opacity', '1');
                $('.next_btn').text('לשאלה הבאה');
            }
            
            // Update navigation button text to include question numbers
            $('.prev-arrow span').text(`השאלה הקודמת (${questionNumber-1})`);
            $('.next-arrow span').text(`השאלה הבאה (${questionNumber+1})`);
            
            // Hide numbers if they would be out of range
            if (questionNumber <= 1) {
                $('.prev-arrow span').text('השאלה הקודמת');
            }
            if (questionNumber >= totalQuestions) {
                $('.next-arrow span').text('השאלה הבאה');
            }
        }
        
        $('.next_btn').click(async function() {
            if (!quizStarted) return;
            
            $(this).removeClass('show');
            
            saveProgress(0);
            
            if (currentQuestion < quizQuestions.length - 1) {
                currentQuestion++;
                await loadQuestion(currentQuestion);
                updateNavigationButtons();
            } else {
                showSubmissionSpinner('מעבד נתונים...');
                $(this).addClass('show');
                $(this).prop('disabled', true)
                    .html('מעבד... <span class="button-spinner-animation"></span>');

                try {
                    stopQuiz();
                    saveProgress(1);
                    await showResult(); 
                } catch (error) {
                    hideSubmissionSpinner();
                    $(this).text(originalButtonText).prop('disabled', false); 
                    alert("אירעה שגיאה בעת שליחת המבחן. אנא נסה שוב.");
                }
            }
        });
        
        $('.next-arrow').click(async function() {
            if (!quizStarted || $(this).prop('disabled')) return;
            
            // Save current question state
            saveProgress(0);
            
            // Save time spent on current question
            if (!window.isPaused) {
                saveCurrentQuestionTime();
            }
            
            // Save timer state if paused
            if (window.isPaused) {
                // If we're on a new question, we need to save the current timer values
                if (window.questionTime !== undefined) {
                    window.savedQuestionTime = window.questionTime;
                }
            }
            
            if (currentQuestion < quizQuestions.length - 1) {
                currentQuestion++;
                await loadQuestion(currentQuestion);
                updateNavigationButtons();
            }
        });
        
        $('.prev-arrow').click(async function() {
            if (!quizStarted || $(this).prop('disabled')) return;
            
            // Save current question state
            saveProgress(0);
            
            // Save time spent on current question
            if (!window.isPaused) {
                saveCurrentQuestionTime();
            }
            
            // Save timer state if paused
            if (window.isPaused) {
                // If we're on a new question, we need to save the current timer values
                if (window.questionTime !== undefined) {
                    window.savedQuestionTime = window.questionTime;
                }
            }
            
            currentQuestion--;
            await loadQuestion(currentQuestion);
            updateNavigationButtons();
        });
        
        // Click handler for question number navigation
        $(document).on('click', '.question_answer_item_sub', async function() {
            if (!quizStarted) return;
            
            const questionIndex = parseInt($(this).attr('data-question-index'));
            
            if (isNaN(questionIndex) || questionIndex < 0 || questionIndex >= quizQuestions.length) {
                return;
            }
            
            if (questionIndex !== currentQuestion) {
                // Save current question state
                saveProgress(0);
                
                // Save time spent on current question
                if (!window.isPaused) {
                    saveCurrentQuestionTime();
                }
                
                // Save timer state if paused
                if (window.isPaused) {
                    // If we're on a new question, we need to save the current timer values
                    if (window.questionTime !== undefined) {
                        window.savedQuestionTime = window.questionTime;
                    }
                }
                
                currentQuestion = questionIndex;
                await loadQuestion(currentQuestion);
                updateNavigationButtons();
            }
        });
        
        $('.training_question_btn_wrap .question_toltip .training_btn').click(function(e) {
            e.preventDefault();
            const $tooltipWrap = $(this).parent().parent();
            
            let tooltipType = '';
            if ($tooltipWrap.hasClass('training_question_btn_wrap01')) {
                tooltipType = 'stamp';
            } else if ($tooltipWrap.hasClass('training_question_btn_wrap02')) {
                tooltipType = 'dice';
            } else if ($tooltipWrap.hasClass('training_question_btn_wrap03')) {
                tooltipType = 'paper';
            } else if ($tooltipWrap.hasClass('training_question_btn_wrap04')) {
                tooltipType = 'timer';
            } else if ($tooltipWrap.hasClass('training_question_btn_wrap05')) {
                tooltipType = 'eye';
            }
            if (tooltipType) {
                shownTooltips[tooltipType] = true;
                saveTooltipState();
                
                // Also hide the overlay for this tooltip
                $tooltipWrap.find('.overlay2').hide();
            }
            
            // Hide the tooltip
            $tooltipWrap.removeClass('add');
            
            // If this is the last button in a tooltip, hide it permanently
            if ($(this).text() === 'סיום' || $(this).text() === 'הבא') {
                $(this).parent().hide();
            }
        });
        
        function isQuestionAnswered(questionIndex) {
            return userAnswers[questionIndex] !== undefined && userAnswers[questionIndex] !== null;
        }

        async function getQuizQuestions(quizId, quizType) {
            try {
                const questionsResponse = await new Promise((resolve, reject) => {
                    $.ajax({
                        url: ld_interactive_data.root + 'ld-interactive/v1/quiz-questions/' + quizId,
                        method: 'GET',
                        data: { type: quizType },
                        beforeSend: function (xhr) {
                            xhr.setRequestHeader('X-WP-Nonce', ld_interactive_data.nonce);
                        },
                        success(response) {
                            resolve(response);
                        },
                        error(xhr) {
                            reject(xhr);
                        }
                    });
                });

                if (questionsResponse.success) {
                    console.log(questionsResponse.questions);
                    return questionsResponse.questions;
                } else {
                    alert('Error loading quiz questions: ' + (questionsResponse.message || 'Unknown error'));
                    return null;
                }
            } catch (error) {
                const msg = error.responseJSON?.message || error.statusText || 'Unexpected error';
                alert('Error loading quiz questions: ' + msg);
                return null;
            }
        }

        function checkAnswerCorrectness(index) {
            if (!reviewData || !reviewData[index]) {
                return {
                    isAnswered: false,
                    isCorrect: false,
                    userAnswer: null,
                    correctAnswer: null
                };
            }
            
            const reviewQuestion = reviewData[index];
            const userAnswer = reviewQuestion.user_answer;
            const correctAnswer = reviewQuestion.correct_answer;
            const isMultiple = reviewQuestion.answer_options && reviewQuestion.answer_options.length > 0 
                ? reviewQuestion.answer_options.some(opt => opt.is_correct === true) && 
                reviewQuestion.answer_options.filter(opt => opt.is_correct === true).length > 1
                : false;
            
            if (userAnswer === null || userAnswer === undefined) {
                return {
                    isAnswered: false,
                    isCorrect: false,
                    userAnswer: null,
                    correctAnswer: correctAnswer
                };
            }
            
            let isCorrect = false;
            
            if (isMultiple) {
                const userAnswerArray = Array.isArray(userAnswer) ? userAnswer : [userAnswer];
                const correctAnswerArray = Array.isArray(correctAnswer) ? correctAnswer : [correctAnswer];
                
                if (userAnswerArray.length !== correctAnswerArray.length) {
                    isCorrect = false;
                } else {
                    const sortedUser = userAnswerArray.slice().sort();
                    const sortedCorrect = correctAnswerArray.slice().sort();
                    isCorrect = sortedUser.every((val, idx) => val === sortedCorrect[idx]);
                }
            } else {
                isCorrect = userAnswer === correctAnswer;
            }
            
            return {
                isAnswered: true,
                isCorrect: isCorrect,
                userAnswer: userAnswer,
                correctAnswer: correctAnswer,
                isMultiple: isMultiple
            };
        }
        
        async function loadQuestion(index) {
            showSubmissionSpinner('טוען שאלה...');
            try {
                if (!quizQuestions || !quizQuestions.length) {
                    quizQuestions = await getQuizQuestions(quizId, quizType);
                    if (!quizQuestions || !quizQuestions.length) {
                        hideSubmissionSpinner();
                        alert('Error loading quiz questions.');
                        return;
                    }
                }
                
                updateNavigationButtons();
                
                $('.question_answer_item_sub').removeClass('active');
                $(`.question_answer_item_sub[data-question-index="${index}"]`).addClass('active');
                
                if (!quizQuestions[index]) {
                    hideSubmissionSpinner();
                    alert('Question not found.');
                    return;
                }
                
                var question = quizQuestions[index];
                var questionNumber = index + 1;
                var totalQuestions = quizQuestions.length;
                
                $('.total_que').html('<span>שאלה <p>' + questionNumber + '</p> מתוך <p>' + totalQuestions + '</p></span>');
                $('.que_text span').html(question.content);
                
                var optionsHtml = '';
                $.each(question.options, function(i, option) {
                    optionsHtml += '<div class="option"><span>' + option.text + '</span></div>';
                });
                
                $('.option_list').html(optionsHtml);

                const isMultiple = question.type === 'multiple';
                const answerCheck = checkAnswerCorrectness(index);
                
                if (answerCheck.isAnswered && answerCheck.isCorrect) {
                    const reviewQuestion = reviewData[index];
                    
                    if (answerCheck.isMultiple) {
                        const userAnswerArray = Array.isArray(answerCheck.userAnswer) ? answerCheck.userAnswer : [answerCheck.userAnswer];
                        
                        userAnswerArray.forEach(answerLetter => {
                            const answerIndex = reviewQuestion.answer_options.findIndex(option => option.letter === answerLetter);
                            if (answerIndex !== -1) {
                                $('.option').eq(answerIndex).addClass('user-correct selected correct');
                            }
                        });
                    } else {
                        const userAnswerIndex = reviewQuestion.answer_options.findIndex(option => option.letter === answerCheck.userAnswer);
                        if (userAnswerIndex !== -1) {
                            $('.option').eq(userAnswerIndex).addClass('user-correct selected correct');
                        }
                    }
                    
                    $('.question_answer_item_sub').eq(index).addClass('has_answered');
                    $('.option').addClass('review-disabled');
                    $('.option').off('click');
                    
                    $('.next_btn').addClass('show');
                } else {
                    $('.option').click(function() {
                        if (!quizStarted) return;

                        const optionIndex = $(this).index();

                        if (isMultiple) {
                            $(this).toggleClass('selected correct');

                            let selected = [];
                            $('.option.selected').each(function () {
                                selected.push($(this).index());
                            });

                            userAnswers[index] = selected;
                        } else {
                            $('.option').removeClass('selected correct');
                            $(this).addClass('selected correct');
                            userAnswers[index] = optionIndex;
                        }

                        $('.question_answer_item_sub').eq(index).addClass('has_answered');
                        
                        $('.next_btn').addClass('show');
                        $('.next_btn').prop('disabled', false);
                        
                        const actualTimeSpent = Math.round((new Date() - questionStartTime) / 1000);
                        results[quizQuestions[index].question_pro_id].time += actualTimeSpent;
                        console.log('Time spent on question ' + (index + 1) + ': ' + actualTimeSpent + ' seconds');
                        saveProgress(0);
                    });
                }
                
                $('.training_question_btn_wrap01').removeClass('stamped');
                $('.training_question_btn_wrap02').removeClass('rolled');
                $('.training_question_btn_wrap03').removeClass('flagged');
                
                if (confidenceMarks[index]) {
                    $('.training_question_btn_wrap01').addClass('stamped');
                }
                
                if (reviewFlags[index]) {
                    $('.training_question_btn_wrap03').addClass('flagged');
                }
                
                if (quizStarted && !userAnswers[index] && !window.isPaused) {
                    resetQuestionTimer();
                } else if (quizStarted && window.isPaused) {
                    $('.training_question_btn_wrap04 a.training_btn').text('המשך את הבוחן');
                }
                
                updateTooltipVisibility();
                
                hideSubmissionSpinner();
            } catch (error) {
                console.error("Error loading question:", error);
                hideSubmissionSpinner();
                alert('שגיאה בטעינת השאלה');
            }
        }
                
        async function showResult() {
            $infoBox.removeClass('activeInfo');
            $quizBox.removeClass('activeQuiz');
            $trainingWrapper.removeClass('activeInfo');
            $timeCounter.removeClass('activeInfo');
            $timeCounter.hide();

            
            if (quizTimer) {
                clearInterval(quizTimer);
            }
            
            if (questionTimer) {
                clearInterval(questionTimer);
            }

            let time = (+new Date() - startTime) / 1000;
            timespent = time;

            try {
                await sendQuizCompleted();
                if(! $.isEmptyObject(quizActions)) {
                    await sendBulkQuizActions();
                }
                unlockQuiz(); // Unlock the quiz when finished
            } catch (error) {
                $('#quiz-submission-message').text('Error processing results. Please check your connection or contact support.');
                alert("There was an error processing your quiz results: " + error.message);
                return;
            }

            getQuizResult()
                .then(function(response) {
                    // Display the HTML custom message properly
                    if (response.custom_message) {
                        $scoreText.html(response.custom_message);
                    } else if (response.html) {
                        $scoreText.html(response.html);
                    } else {
                        $scoreText.html('תוצאות המבחן מוכנות');
                    }
                    hideSubmissionSpinner();
                    $resultBox.addClass('activeResult');
                })
                .catch(function(error) {
                    hideSubmissionSpinner();
                    $resultBox.addClass('activeResult');
                    console.error(error);
                    // Show a fallback message on error
                    $scoreText.html('אירעה שגיאה בטעינת התוצאות');
                });

            // var percentage = Math.round((score / quizQuestions.length) * 100);
            
            // var scoreTag = '';
            // if (percentage > 70) {
            //     scoreTag = '<span>ומזל טוב! 🎉, יש לך <p>'+ score +'</p> מִתוֹך <p>'+ quizQuestions.length +'</p></span>';
            // } else if (percentage > 40) {
            //     scoreTag = '<span>ונחמד 😎, יש לך <p>'+ score +'</p> מִתוֹך <p>'+ quizQuestions.length +'</p></span>';
            // } else {
            //     scoreTag = '<span>וסליחה 😐, יש לך רק <p>'+ score +'</p> מִתוֹך <p>'+ quizQuestions.length +'</p></span>';
            // }
            
            // $scoreText.html(scoreTag);
        }

        function getQuizResult() {
            console.log(results);
            const payload = {
                results: results,
                quizId: quizId
            };

            return new Promise(function(resolve, reject) {
                jQuery.ajax({
                    url: ld_interactive_data.root + 'ld-interactive/v1/ld-get-result',
                    method: 'POST',
                    contentType: 'application/json',
                    data: JSON.stringify(payload),
                    beforeSend: function (xhr) {
                        xhr.setRequestHeader('X-WP-Nonce', ld_interactive_data.nonce);
                    },
                    success: function(response) {
                        if (response.custom_message) {
                            resolve(response);
                        } else {
                            reject('No custom_message returned');
                        }
                    },
                    error: function(xhr, status, error) {
                        reject('AJAX request failed: ' + error);
                    }
                });
            });
        }
        
        function saveProgress(completed) {
            // console.log(completed);
            // console.log(quizQuestions)
            // $.ajax({
            //     url: ld_interactive_data.root + 'ld-interactive/v1/quiz-progress/update',
            //     method: 'POST',
            //     beforeSend: function(xhr) {
            //         xhr.setRequestHeader('X-WP-Nonce', ld_interactive_data.nonce);
            //     },
            //     data: {
            //         quiz_id: quizId,
            //         current_question: currentQuestion,
            //         user_answers: JSON.stringify(userAnswers),
            //         score: score,
            //         completed: completed
            //     },
            //     success: function(response) {
            //         console.log('Progress saved:', response);
            //     },
            //     error: function(xhr) {
            //         console.error('Error saving progress:', xhr.responseText);
            //     }
            // });
        }
        
        function saveQuizAction(actionType) {
            const questionId = currentQuestion;//getCurrentQuestionId();
            quizActions[questionId] = {
                quiz_id: quizId,
                question_index: questionId,
                action_type: actionType
            };
            
            console.log(quizActions);
        }

        function sendBulkQuizActions() {
            return new Promise((resolve, reject) => {
                $.ajax({
                    url: ld_interactive_data.root + 'ld-interactive/v1/quiz-action',
                    method: 'POST',
                    beforeSend: function(xhr) {
                        xhr.setRequestHeader('X-WP-Nonce', ld_interactive_data.nonce);
                    },
                    data: {
                        bulk: true,
                        quizId: quizId,
                        actions: Object.values(quizActions)
                    },
                    success: function(response) {
                        console.log('Bulk actions saved:', response);
                        resolve(response);
                    },
                    error: function(xhr) {
                        console.error('Error saving bulk actions:', xhr.responseText);
                        reject(xhr);
                    }
                });
            });
        }
        
        function startTimer() {
            const startingSeconds = <?php echo $total_recommended_seconds ?>;
            window.time = startingSeconds;

            if (quizStarted) {
                startTime = +new Date(),
                quizStartTimer = +new Date();

                results = {
                    comp: { points: 0, correctQuestions: 0, quizTime: 0 },
                };

                $.each(quizQuestions, function(index, question) {
                    const question_id = question.question_pro_id;
                    results[question_id] = { time: 0 };
                });

                catResults = {};
                // $.each(options.catPoints, function (i, v) {
                // 	catResults[i] = 0;
                // });
            }
            
            quizTimer = setInterval(async function() {
                const minutes = Math.floor(window.time / 60);
                let seconds = Math.abs(window.time % 60);
                
                seconds = seconds < 10 ? '0' + seconds : seconds;
                
                if (window.time < 0) {
                    $('#countdown').html('-' + Math.abs(minutes) + ':' + seconds);
                } else {
                    $('#countdown').html(minutes + ':' + seconds);
                }
                
                window.time--;
            }, 1000);
            
            resetQuestionTimer();
            startTimerLine();
        }

        function stopQuiz() {
            if (!quizStarted) {
                return;
            }

            quizEndTimer = +new Date();
            results.comp.quizTime += Math.round(
                (quizEndTimer - quizStartTimer) / 1000
            );

            results.comp.quizEndTimestamp = quizEndTimer;
            results.comp.quizStartTimestamp = quizStartTimer;

            quizStarted = false;
        }
        
        function resetQuestionTimer() {
            if (questionTimer) {
                clearInterval(questionTimer);
            }
            
            questionStartTime = new Date().getTime();
            window.questionTime = <?php echo $timer_per_question_seconds; ?>;
            
            if (!window.isPaused) {
                window.totalPauseTime = 0;
            }
            
            $('.timer_sec').text(window.questionTime);
            
            questionTimer = setInterval(function() {
                window.questionTime--;
                
                if (window.questionTime < 0) {
                    $('.timer_sec').text('-' + Math.abs(window.questionTime));
                } else if (window.questionTime < 10) {
                    $('.timer_sec').text('0' + window.questionTime);
                } else {
                    $('.timer_sec').text(window.questionTime);
                }
            }, 1000);
            
            if (timeLineTimer) {
                clearInterval(timeLineTimer);
            }
            
            timeLine.css('width', '0px');
            startTimerLine();
        }
        
        function startTimerLine() {
            window.timeLineWidth = 0;
            window.timeLineFull = 549;
            
            timeLineTimer = setInterval(function() {
                window.timeLineWidth += 1;
                timeLine.css('width', window.timeLineWidth + 'px');
                
                if (window.timeLineWidth >= window.timeLineFull) {
                    clearInterval(timeLineTimer);
                }
            }, 29);
        }
        
        function timeUpForQuestion() {
            var endTime = new Date().getTime();
            var elapsed = (endTime - questionStartTime) / 1000;

            // Calculate actual time spent on question, accounting for pauses
            const actualTimeSpent = Math.round((new Date() - questionStartTime) / 1000);
            results[quizQuestions[currentQuestion].question_pro_id].time += actualTimeSpent;
            console.log('Time up for question ' + (currentQuestion + 1) + ': ' + actualTimeSpent + ' seconds');

            saveProgress(0);
            
            // Timer continues to go negative, no automatic submission
            console.log('Question time expired, but timer continues to negative values');
        }

        
        $('.result_box .quit.training_btn').click(function() {
            unlockQuiz();
            window.location.href = ld_interactive_data.coursesPage;
        });
        
        $('.result_box .restart.training_btn').click(function() {
            unlockQuiz();
            window.location.href = ld_interactive_data.coursesPage;
        });
        
                // Global variables to store timer states
        window.savedTime = 0;
        window.savedQuestionTime = 0;
        window.savedTimeLineWidth = 0;
        window.isPaused = false;
        window.pauseStartTime = 0;
        window.totalPauseTime = 0; // Track total pause time for accurate question timing

        $('.training_question_btn_wrap04 a.training_btn').click(function(e) {
            e.preventDefault();
            
            // Check if we're pausing or continuing
            if ($(this).text() === 'עצירת השעון') {
                // We are pausing - store current values
                window.isPaused = true;
                window.pauseStartTime = new Date().getTime();
                
                // Save current timer values
                if (window.time !== undefined) {
                    window.savedTime = window.time;
                }
                
                if (window.questionTime !== undefined) {
                    window.savedQuestionTime = window.questionTime;
                }
                
                // Get current timeline width
                if (timeLine && timeLine.length) {
                    window.savedTimeLineWidth = parseInt(timeLine.css('width')) || 0;
                }
                
                // Pause all timers
                if (quizTimer) {
                    clearInterval(quizTimer);
                    quizTimer = null;
                }
                
                if (questionTimer) {
                    clearInterval(questionTimer);
                    questionTimer = null;
                }
                
                if (timeLineTimer) {
                    clearInterval(timeLineTimer);
                    timeLineTimer = null;
                }
                
                $('.training_question_btn_wrap04 a.training_btn').text('המשך את הבוחן');
                
                if (shouldShowTooltip('timer')) {
                    $(this).closest('.training_question_btn_wrap04').addClass('add');
                }
            } else {
                window.isPaused = false;
                
                const pauseDuration = Math.floor((new Date().getTime() - window.pauseStartTime) / 1000);
                window.totalPauseTime += pauseDuration; 
                console.log('Quiz was paused for ' + pauseDuration + ' seconds (Total pause time: ' + window.totalPauseTime + ' seconds)');
                
                questionStartTime = new Date().getTime() - (pauseDuration * 1000);
                
                $('.training_question_btn_wrap04 a.training_btn').text('עצירת השעון');
                
                if (window.savedTime > 0) {
                    resumeQuizTimer(window.savedTime);
                } else {
                    startTimer();
                }
                
                if (window.savedQuestionTime > 0) {
                    resumeQuestionTimer(window.savedQuestionTime);
                }

                if (window.savedTimeLineWidth > 0) {
                    resumeTimeLine(window.savedTimeLineWidth);
                }
            }
            
            return false;
        });
        
        // Function to resume quiz timer from saved value
        function resumeQuizTimer(savedValue) {
            window.time = savedValue;
            
            quizTimer = setInterval(async function() {
                const minutes = Math.floor(window.time / 60);
                let seconds = Math.abs(window.time % 60);
                
                seconds = seconds < 10 ? '0' + seconds : seconds;
                
                if (window.time < 0) {
                    $('#countdown').html('-' + Math.abs(minutes) + ':' + seconds);
                } else {
                    $('#countdown').html(minutes + ':' + seconds);
                }
                
                window.time--;
            }, 1000);
        }
        
        function resumeQuestionTimer(savedValue) {
            window.questionTime = savedValue;
            
            questionTimer = setInterval(function() {
                window.questionTime--;
                
                if (window.questionTime < 0) {
                    $('.timer_sec').text('-' + Math.abs(window.questionTime));
                } else if (window.questionTime < 10) {
                    $('.timer_sec').text('0' + window.questionTime);
                } else {
                    $('.timer_sec').text(window.questionTime);
                }
            }, 1000);
        }
        
        // Function to resume timeline from saved width
        function resumeTimeLine(savedWidth) {
            timeLine.css('width', savedWidth + 'px');
            
            timeLineTimer = setInterval(function() {
                savedWidth += 1;
                timeLine.css('width', savedWidth + 'px');
                
                if (savedWidth >= 549) { // Using fixed value for timeLineFull
                    clearInterval(timeLineTimer);
                }
            }, 29);
        }

        function setupQuizExitHandler() {
            let isSetup = false;
            function handleBeforeUnload(event) {
                if (quizStarted) {
                    event.preventDefault();
                    event.returnValue = '';
                    return '';
                }
            }
            async function handleUnload() {
                unlockQuiz();
            }
            function setupListeners() {
                if (isSetup) return;
                window.addEventListener('beforeunload', handleBeforeUnload);
                window.addEventListener('unload', handleUnload);
                isSetup = true;
            }
            function removeListeners() {
                if (!isSetup) return;
                window.removeEventListener('beforeunload', handleBeforeUnload);
                window.removeEventListener('unload', handleUnload);
                isSetup = false;
            }
            setupListeners();
            return {
                enable: setupListeners,
                disable: removeListeners,
                cleanup: removeListeners
            };
        }

        const quizExitHandler = setupQuizExitHandler();
        window.quizExitHandler = quizExitHandler;

        function startQuizAuto() {
            $startBtn.hide();
            $quizPopup.hide();
            $quizBox.show();
            $startBtn.removeClass('activeInfo');
            $infoBox.removeClass('activeInfo');
            $quizPopup.addClass('add');
            if (!quizStarted) {
                setTimeout(async function() {
                    if (typeof loadQuestion === 'function') {
                        await loadQuestion(currentQuestion);
                        quizStarted = true;
                        lockQuiz(); 
                        if (typeof startTimer === 'function') startTimer();
                        $quizBox.addClass('activeInfo');
                        $trainingWrapper.addClass('activeInfo');
                        $timeCounter.addClass('activeInfo');
                        // $timeCounter.hide();
                    }
                }, 100);
            }
        }

        function randomTabId() {
            return 'tab_' + Math.random().toString(36).substr(2, 12) + '_' + Date.now();
        }
        function setTabIdCookie(quizId, tabId) {
            document.cookie = 'ld_quiz_tab_' + quizId + '=' + tabId + ';path=/;SameSite=Lax';
        }
        function getTabIdCookie(quizId) {
            var name = 'ld_quiz_tab_' + quizId + '=';
            var ca = document.cookie.split(';');
            for(var i=0;i<ca.length;i++) {
                var c = ca[i].trim();
                if (c.indexOf(name) === 0) return c.substring(name.length, c.length);
            }
            return '';
        }
        function removeTabIdCookie(quizId) {
            document.cookie = 'ld_quiz_tab_' + quizId + '=;expires=Thu, 01 Jan 1970 00:00:00 UTC;path=/;SameSite=Lax';
        }
        var quizId = <?php echo $quiz_id; ?>;
        if (!quizId) {
            var el = document.querySelector('[data-quiz-id]');
            if (el) quizId = el.getAttribute('data-quiz-id');
        }
        var tabId = sessionStorage.getItem('ld_quiz_tab_' + quizId);
        if (!tabId) {
            tabId = randomTabId();
            sessionStorage.setItem('ld_quiz_tab_' + quizId, tabId);
        }
        setTabIdCookie(quizId, tabId);

        console.log('Current tabId for quiz', quizId, ':', tabId);

        function checkQuizLock() {
            fetch(ld_interactive_data.root + 'ld-interactive/v1/quiz-lock/' + quizId, {
                method: 'GET',
                credentials: 'same-origin',
                headers: { 'X-WP-Nonce': (window.ld_interactive_data && window.ld_interactive_data.nonce) || '' }
            })
            .then(function(resp) { return resp.json(); })
            .then(function(data) {
                console.log(data);
                if (data.locked && data.tab_id && data.tab_id !== tabId) {
                    // Show lock message and block UI
                    var main = document.querySelector('.main_wrapper') || document.body;
                    main.innerHTML = '<div style="text-align:center;margin:60px auto;font-size:1.3em;color:#b00;font-weight:600;">לא ניתן להיכנס לאותו מבחן פעמיים. אנא פנה למנהל המערכת במידת הצורך.</div>';
                    document.title = 'מבחן נעול';
                }
            });
        }

        function lockQuiz() {
            if (!quizId) return;
            fetch(ld_interactive_data.root + 'ld-interactive/v1/quiz-lock/' + quizId, {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'X-WP-Nonce': (window.ld_interactive_data && window.ld_interactive_data.nonce) || '', 'Content-Type': 'application/json' },
                body: JSON.stringify({ tab_id: tabId })
            });
        }

        function unlockQuiz() {
            if (!quizId) return;
            fetch(ld_interactive_data.root + 'ld-interactive/v1/quiz-lock/' + quizId, {
                method: 'DELETE',
                credentials: 'same-origin',
                headers: { 'X-WP-Nonce': (window.ld_interactive_data && window.ld_interactive_data.nonce) || '', 'Content-Type': 'application/json' },
                body: JSON.stringify({ tab_id: tabId }) // Always send tabId
            }).then(async function(resp) {
                let data = {};
                try { data = await resp.json(); } catch (e) {}
                if (data.locked === false) {
                    removeTabIdCookie(quizId);
                    sessionStorage.removeItem('ld_quiz_tab_' + quizId);
                }
            });
        }

        $.ajax({
            url: ld_interactive_data.root + 'ld-interactive/v1/quiz-popup-shown/' + quizId,
            method: 'GET',
            beforeSend: function(xhr) {
                xhr.setRequestHeader('X-WP-Nonce', ld_interactive_data.nonce);
            },
            success: function(response) {
                // if (response.shown) {
                //     startQuizAuto();
                // } else {
                //     $startBtn.show();
                //     $quizPopup.show();
                //     $startBtn.addClass('activeInfo');
                // }
                startQuizAuto();
            },
            error: function() {
                $startBtn.show();
                $quizPopup.show();
                $quizBox.hide();
                $startBtn.addClass('activeInfo');
            }
        });

        $('.start_btn button, .skip_btn').on('click', function() {
            $.ajax({
                url: ld_interactive_data.root + 'ld-interactive/v1/quiz-popup-shown/' + quizId,
                method: 'POST',
                beforeSend: function(xhr) {
                    xhr.setRequestHeader('X-WP-Nonce', ld_interactive_data.nonce);
                }
            });
        });

        // checkQuizLock();
    });
    })();
</script>

