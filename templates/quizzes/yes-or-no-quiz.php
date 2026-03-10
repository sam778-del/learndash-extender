<?php
if (!defined('ABSPATH')) {
    exit;
}

$quiz_id = get_query_var('quiz_id');
$quiz = get_post($quiz_id);

if (!$quiz || $quiz->post_type !== 'sfwd-quiz') {
    wp_redirect(home_url('/study-legislation/'));
    exit;
}

$quiz_pro_id = learndash_get_setting($quiz_id, 'quiz_pro');
$quiz_title = $quiz->post_title;
$course_id = get_post_meta($quiz_id, 'course_id', true);
$course = get_post($course_id);
$course_title = $course ? $course->post_title : '';

if ($course_id && !LD_WooCommerce_Integration::check_course_access($course_id)) {
    LD_WooCommerce_Integration::render_access_denied_page(home_url('/study-legislation/'));
}

$total_questions = LD_Extender_Data::get_quiz_total_questions($quiz_id);

$user_id = get_current_user_id();

$quiz_nonce = '';
if ( ! empty( $user_id ) ) {
    $quiz_nonce = wp_create_nonce( 'sfwd-quiz-nonce-' . $quiz_id . '-' . $quiz_pro_id . '-' . $user_id );
} else {
    $quiz_nonce = wp_create_nonce( 'sfwd-quiz-nonce-' . $quiz_id . '-' . $quiz_pro_id . '-0' );
}

include(LD_INTERACTIVE_TRAINING_PLUGIN_DIR . 'templates/quizzes/parts/header.php');
?>
<div class="yes_no_entrance_wrapper">
   <div class="container">
      <div class="yes_no_entrance_main">
         <div class="yes_no_entrance_wrap">
            <nav>
               <h3 class="text02 font400"><?php echo esc_html($course_title . ' - ' . $quiz_title); ?></h3>
            </nav>
            <div class="yes_no_entrance_content text-center">
               <img class="yes_no_entrance_img img-fluid" src="<?php echo LD_INTERACTIVE_TRAINING_PLUGIN_URL; ?>assets/img/yes_no_entrance_img.png" alt="yes_no_entrance_img">
               <div class="yes_no_entrance_sub01">
                  <h3 class="text02 font700">לימוד חקיקה לפרק הדין המהותי</h3>
                  <p class="mt_50">המקבץ כולל <?php echo intval($total_questions); ?> היגדים .<br> יש לסמן האם ההיגד נכון או לא נכון.<br>בהצלחה!</p>
                  <a href="#" class="yes_no_entrance_btn01 mt_120 training_btn bg1">יצאנו לדרך</a>
               </div>
               <div class="yes_no_entrance_sub02">
                  <p class="text04 question-counter">שאלה 1/<?php echo intval($total_questions); ?></p>
                  <h3 class="text02 font400 mt_50 question-text"></h3>
                  <div class="mt_80">
                     <a href="#" class="yes_no_entrance_btn03 training_btn bg1">נכון</a>
                     <a href="#" class="yes_no_entrance_btn02 training_btn bg1">לא נכון</a>
                  </div>
               </div>
               <div class="yes_no_entrance_sub05">
                  <img class="yes_no_entrance_img02 img-fluid" src="<?php echo LD_INTERACTIVE_TRAINING_PLUGIN_URL; ?>assets/img/yes_no_entrance_img02.png" alt="yes_no_entrance_img02">
                  <h3 class="text02 font700">כל הכבוד! סיימת את המקבץ!</h3>
                  <p class="text01 mt_40 results-summary"></p>
                  <div>
                     <a href="#" class="next_group_btn01 training_btn bg1">למקבץ הבא</a>
                     <a href="<?php echo esc_url(home_url('/study-legislation/')); ?>" class="next_group_btn02 training_btn">סיום האימון</a>
                  </div>
               </div>
            </div>
            <div class="yes_no_entrance_sub03">
                <div class="btn_wrap01 d-flex flex-column align-items-center justify-content-center">
                    <p class="custom_para01 text01 font700">הפעם לא צדקת</p>
                    <p class="custom_para02 text01 font700">כל הכבוד - צדקת!</p>
                    <a data-toggle="modal" data-target="#explanation" class="text01 font700" href="#">הסבר</a>
                </div>
                <div class="btn_wrap02">
                    <a href="#" class="next_statement_btn01 training_btn bg1">להיגד הבא</a>
                    <a href="#" class="next_statement_btn02 training_btn bg1">סיום האימון</a>
                </div>
            </div>
            <div class="yes_no_entrance_sub04">
                <div class="btn_wrap01 d-flex flex-column align-items-center justify-content-center">
                    <p class="text01 font700"><span>כל הכבוד - </span>צדקת!  </p>
                    <a data-toggle="modal" data-target="#explanation" class="text01 font700" href="#">הסבר</a>
                </div>
                <div class="btn_wrap02">
                    <a href="#" class="next_statement_btn01 training_btn bg1">להיגד הבא</a>
                    <a href="#" class="next_statement_btn02 training_btn bg1">סיום האימון</a>
                </div>
            </div>
         </div>
         <a class="exiting_workout_btn mt_50" href="<?php echo esc_url(home_url('/study-legislation/')); ?>">יציאה מהאימון<i class="far fa-arrow-left"></i></a>
      </div>
   </div>
</div>

<div class="explanation_wrapper modal fade" id="explanation" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
        <button class="explanation_close" type="button" data-dismiss="modal" aria-label="Close">
          <i class="fal fa-times"></i>
        </button>
         <div class="modal-body">
            <div class="text-center">
               <h3 class="text02 font700">ההיגד</h3>
            </div>
            <div class="text-right">
               <p class="mt_30 explanation-content text-right"></p>
            </div>
            <div class="text-center mt_80">
               <a data-dismiss="modal" aria-label="Close" href="#" class="training_btn bg1">הבנתי</a>
            </div>
         </div>
    </div>
  </div>
</div>

<?php include(LD_INTERACTIVE_TRAINING_PLUGIN_DIR . 'templates/quizzes/parts/footer.php'); ?>
<script>
jQuery(document).ready(function($) {
    $('<style>')
        .prop('type', 'text/css')
        .html(`
            @keyframes spin {
                0% { transform: rotate(0deg); }
                100% { transform: rotate(360deg); }
            }
            
            .yes_no_entrance_main .yes_no_entrance_sub03,
            .yes_no_entrance_main .yes_no_entrance_sub04 {
                background: #EFEFEF;
                position: relative;
                width: 100%;
                z-index: 11;
                display: none;
            }
            
            .yes_no_entrance_main.selected2 .yes_no_entrance_sub03 {
                display: block;
            }
            
            .yes_no_entrance_main.selected3 .yes_no_entrance_sub04 {
                display: block;
            }
            
            .yes_no_entrance_main .yes_no_entrance_sub03 .btn_wrap01 a,
            .yes_no_entrance_main .yes_no_entrance_sub04 .btn_wrap01 a {
                height: 34px;
                background: #E30D0D;
                padding: 0 40px;
                display: inline-flex;
                align-items: center;
                border-radius: 20px;
                color: #FFFFFF;
                transition: 0.4s all ease-in-out;
            }
            
            .yes_no_entrance_main .yes_no_entrance_sub03 .btn_wrap01 a:hover,
            .yes_no_entrance_main .yes_no_entrance_sub04 .btn_wrap01 a:hover {
                background: #692121;
            }
            
            .yes_no_entrance_main .yes_no_entrance_sub03 .btn_wrap01 p,
            .yes_no_entrance_main .yes_no_entrance_sub04 .btn_wrap01 p {
                margin-left: 20px;
                color: #E30D0D;
            }
            
            .yes_no_entrance_main .yes_no_entrance_sub03 .btn_wrap02,
            .yes_no_entrance_main .yes_no_entrance_sub04 .btn_wrap02 {
                padding: 20px 20px 20px 50px;
                text-align: left;
            }
            
            .yes_no_entrance_main .yes_no_entrance_sub03 .btn_wrap02 .next_statement_btn02,
            .yes_no_entrance_main .yes_no_entrance_sub04 .btn_wrap02 .next_statement_btn02 {
                display: none;
            }
            
            .yes_no_entrance_main .yes_no_entrance_sub04 .btn_wrap01 p span {
                display: none;
            }
            
            .btn_wrap01.correct {
                background-color: #D0EFDF !important;
            }
            .btn_wrap01.correct {
                text-align: center;
                line-height: 1.8;
            }
            .btn_wrap01.correct p {
                color: #000000 !important;
                text-align: center;
                line-height: 1.8;
            }            
            .btn_wrap01.correct a {
                background: #5FA302 !important;
                color: #FFFFFF !important;
            }
            
            .btn_wrap01.incorrect {
                background-color: #FFDEE0 !important;
            }
            
            .btn_wrap01.incorrect p {
                color:rgb(41, 12, 12) !important;
            }
            
            .btn_wrap01.incorrect a {
                background: #E30D0D !important;
                color: #FFFFFF !important;
            }
        `)
        .appendTo('head');

    var quizId = <?php echo intval($quiz_id); ?>;
    var courseId = <?php echo absint($course_id); ?>;
    var lessonId = 0;
    var topicId = 0;
    var totalQuestions = <?php echo intval($total_questions); ?>;
    var quizType = "<?php echo isset($_GET['type']) ? esc_js(sanitize_text_field($_GET['type'])) : ''; ?>";
    
    var questions = [];
    var currentQuestion = 0;
    var userAnswers = {};
    var correctAnswers = 0;
    var results = new Object();
    var catResults = new Object();
    var startTime = 0;
    var timespent = 0;
    
    $(window).on('load', function() {
        setTimeout(function() {
            $('#preloader').fadeOut(500);
        }, 500);
    });
    
    
    function loadQuizQuestions() {
        var apiUrl = ld_interactive_data.root + 'ld-interactive/v1/quiz-questions/' + quizId;
        
        if (quizType) {
            apiUrl += '?type=' + quizType;
        }
        
        $.ajax({
            url: apiUrl,
            method: 'GET',
            beforeSend: function(xhr) {
                xhr.setRequestHeader('X-WP-Nonce', ld_interactive_data.nonce);
            },
            success: function(response) {
                $('#loading-spinner').remove();
                if (response.success && response.questions && response.questions.length > 0) {
                    questions = response.questions;
                    totalQuestions = questions.length;
                    $('.question-counter').text('שאלה 1/' + totalQuestions);
                    showQuestion(0);
                } else {
                    alert('לא נמצאו שאלות עבור קוויז זה');
                }
            },
            error: function() {
                $('#loading-spinner').remove();
                alert('שגיאה בטעינת השאלות');
            }
        });
    }
    
    function showQuestion(index) {
        var question = questions[index];
        $('.question-counter').text('שאלה ' + (index + 1) + '/' + totalQuestions);
        $('.question-text').html(question.content);
        
        if (index === questions.length - 1) {
            $('.next_statement_btn01').text('סיום האימון');
        } else {
            $('.next_statement_btn01').text('הבא');
        }
    }
    
    function checkAnswer(isTrue) {
        var question = questions[currentQuestion];
        var isCorrect = false;
        
        if ((isTrue && question.options[0].correct) || 
            (!isTrue && question.options[1].correct)) {
            isCorrect = true;
            correctAnswers++;
        }
        
        userAnswers[question.id] = {
            answer: isTrue,
            correct: isCorrect
        };
        
        return isCorrect;
    }
    
    function showExplanation() {
        var question = questions[currentQuestion];
        if (question.explanation) {
            $('.explanation-content').html(question.explanation);
        } else {
            $('.explanation-content').html(question.content);
        }
    }
    
    function displayAnswerResult(isCorrect) {
        var message = '';
        
        if (isCorrect) {
            message = '<p class="text01 font700"><span>כל הכבוד - </span>צדקת!</p>';
            $('.btn_wrap01').removeClass('incorrect').addClass('correct');
        } else {
            message = '<p class="custom_para01 text01 font700">הפעם לא צדקת</p>';
            $('.btn_wrap01').removeClass('correct').addClass('incorrect');
        }

        var question = questions[currentQuestion];
        var explanation = question.explanation ? question.explanation : question.content;

        message += '<p class="explanation-content text-right">' + explanation + '</p>';
        
        $('.btn_wrap01').html(message);
        $('.btn_wrap01').css('padding', '15px 20px');
    }
    
    function showResults() {
        $('.results-summary').text('במקבץ זה צדקת ב-' + correctAnswers + '/' + totalQuestions + ' מההיגדים.');
    }
    
    function handleFinalQuestion() {
        if (currentQuestion === questions.length - 1) {
            submitQuiz();
        }
    }
    
    function getSelectedOptionsFormatted() {
        const formattedResults = {};

        if (typeof questions === 'undefined' || questions === null || !Array.isArray(questions)) {
            return {};
        }

        for (let i = 0; i < questions.length; i++) {
            const question = questions[i];

            if (!question || typeof question.id === 'undefined' || !Array.isArray(question.options)) {
                console.warn(`getSelectedOptionsFormatted: Skipping question at index ${i} due to missing or invalid data.`);
                continue;
            }

            const questionNumberKey = question.question_pro_id;
            const selectedOptionIndex = userAnswers[question.id];

            const responseOptions = {};
            for (let j = 0; j < question.options.length; j++) {
                responseOptions[j.toString()] = (selectedOptionIndex && selectedOptionIndex.answer === (j === 0));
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

    function sendQuizCompleted() {
        const answerResponse = getSelectedOptionsFormatted();

        const payload = {
            quiz: quizId,
            quizId: <?php echo (int) $quiz_pro_id; ?>,
            course_id: <?php echo absint($course_id); ?>,
            quiz_nonce: '<?php echo esc_js(wp_create_nonce('sfwd-quiz-nonce-' . $quiz_id . '-' . $quiz_pro_id . '-' . $user_id)); ?>',
            responses: answerResponse
        };

        return new Promise((resolve, reject) => {
            $.ajax({
                url: ld_interactive_data.root + 'ld-interactive/v1/ld-ajax-quiz-submit',
                method: 'POST',
                contentType: 'application/json',
                data: JSON.stringify(payload),
                timeout: 10000,
                beforeSend: function (xhr) {
                    xhr.setRequestHeader('X-WP-Nonce', ld_interactive_data.nonce);
                },
                success: function(response) {
                    if (!response.success) {
                        reject(new Error('Quiz submission failed'));
                        return;
                    }

                    const json = typeof response.data === 'string' ? JSON.parse(response.data) : response.data;

                    $.each(questions, function (index, question) {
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

                            if (!results[data.id].data || $.isEmptyObject(results[data.id].data)) {
                                if (result.e.type === 'single' || result.e.type === 'multiple') {
                                    const userAnswerIndex = userAnswers[question.id] && userAnswers[question.id].answer ? 0 : 1;
                                    const totalOptions = question.options.length;
                                    const userAnswerArray = new Array(totalOptions).fill(0);
                                    userAnswerArray[userAnswerIndex] = 1;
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
                            if (result.c) {
                                results.comp.correctQuestions += 1;
                            }
                        }
                    });

                    resolve();
                },
                error: function(xhr) {
                    console.error('Quiz submission failed:', xhr.responseText || xhr.statusText);
                    reject(xhr);
                }
            });
        });
    }

    function submitQuiz() {
        const nowUnix = Math.floor(Date.now() / 1000);
        const elapsed = 0;

        startTime = nowUnix;
        timespent = 0;

        results = {
            comp: {
                points: 0,
                correctQuestions: 0,
                quizTime: elapsed,
                quizStartTimestamp: nowUnix,
                quizEndTimestamp: nowUnix
            },
        };

        $.each(questions, function(index, question) {
            const question_id = question.question_pro_id;
            results[question_id] = { time: 0 };
        });
    }
    
    $('.yes_no_entrance_btn01').on('click', function(event){
        event.preventDefault();
        $(this).closest('.yes_no_entrance_main').toggleClass('selected1');
        
        $('.yes_no_entrance_content').append('<div id="loading-spinner" style="position: fixed; top: 0; left: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.7); z-index: 10000; display: flex; justify-content: center; align-items: center; flex-direction: column; color: white; font-size: 1.5em; text-align: center;"><div style="border: 5px solid #f3f3f3; border-top: 5px solid #5cb85c; border-radius: 50%; width: 40px; height: 40px; animation: spin 1s linear infinite; margin-bottom: 15px;"></div><p>טוען שאלות...</p></div>');
        
        loadQuizQuestions();
    });

    $('.yes_no_entrance_btn02').on('click', function(event){
        event.preventDefault();
        var isCorrect = checkAnswer(false);
        displayAnswerResult(isCorrect);
        $(this).closest('.yes_no_entrance_main').toggleClass('selected2');
        showExplanation();
    });

    $('.yes_no_entrance_btn03').on('click', function(event){
        event.preventDefault();
        var isCorrect = checkAnswer(true);
        displayAnswerResult(isCorrect);
        $(this).closest('.yes_no_entrance_main').toggleClass('selected3');
        showExplanation();
    });

    $('.next_statement_btn01').on('click', function(event){
        event.preventDefault();
        if (currentQuestion === questions.length - 1) {
            $('.yes_no_entrance_btn03').closest('.yes_no_entrance_main').removeClass('selected3');
            $('.yes_no_entrance_btn02').closest('.yes_no_entrance_main').removeClass('selected2');
            
            $('.yes_no_entrance_content').append('<div id="submitting-spinner" style="position: fixed; top: 0; left: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.7); z-index: 10000; display: flex; justify-content: center; align-items: center; flex-direction: column; color: white; font-size: 1.5em; text-align: center;"><div style="border: 5px solid #f3f3f3; border-top: 5px solid #5cb85c; border-radius: 50%; width: 40px; height: 40px; animation: spin 1s linear infinite; margin-bottom: 15px;"></div><p>שולח תשובות...</p></div>');
            
            submitQuiz();
            sendQuizCompleted().then(function() {
                return finalizeQuizComplete();
            }).then(function() {
                $('.next_statement_btn01').closest('.yes_no_entrance_main').toggleClass('selected5');
                showResults();
                $('#submitting-spinner').remove();
            }).catch(function(error) {
                $('#submitting-spinner').html('<div style="text-align: center;"><p style="color: #ff6b6b; margin-bottom: 20px;">שגיאה בשליחת התשובות</p><button id="resubmit-btn" style="background: #5cb85c; color: white; border: none; padding: 10px 20px; border-radius: 5px; cursor: pointer;">נסה שוב</button></div>');
                
                $('#resubmit-btn').on('click', function() {
                    $('#submitting-spinner').html('<div style="border: 5px solid #f3f3f3; border-top: 5px solid #5cb85c; border-radius: 50%; width: 40px; height: 40px; animation: spin 1s linear infinite; margin-bottom: 15px;"></div><p>שולח תשובות...</p>');
                    sendQuizCompleted().then(function() {
                        return finalizeQuizComplete();
                    }).then(function() {
                        $('.next_statement_btn01').closest('.yes_no_entrance_main').toggleClass('selected5');
                        showResults();
                        $('#submitting-spinner').remove();
                    });
                });
            });
        } else {
            currentQuestion++;
            $('.yes_no_entrance_btn03').closest('.yes_no_entrance_main').removeClass('selected3');
            $('.yes_no_entrance_btn02').closest('.yes_no_entrance_main').removeClass('selected2');
            showQuestion(currentQuestion);
        }
    });

    $('.next_statement_btn02').on('click', function(event){
        event.preventDefault();
        $(this).closest('.yes_no_entrance_main').toggleClass('selected7');
        showResults();
        submitQuiz();
    });

    $('.end_training_btn01').on('click', function(event){
        event.preventDefault();
        $(this).closest('.yes_no_entrance_main').toggleClass('selected4');
        showResults();
        submitQuiz();
    });

    $('.end_training_btn02').on('click', function(event){
        event.preventDefault();
        $(this).closest('.yes_no_entrance_main').toggleClass('selected5');
    });

    $('.next_group_btn02').on('click', function(event){
        event.preventDefault();
        window.location.href = '<?php echo esc_url(home_url('/study-legislation/')); ?>';
    });

    function getNextQuizUrl() {
        return new Promise((resolve, reject) => {
            $.ajax({
                url: ld_interactive_data.root + 'ld-interactive/v1/next-quiz/' + courseId,
                method: 'GET',
                data: {
                    exclude_quiz_id: quizId
                },
                beforeSend: function (xhr) {
                    xhr.setRequestHeader('X-WP-Nonce', ld_interactive_data.nonce);
                },
                success: function(response) {
                    if (response.success && response.next_quiz_url) {
                        resolve(response.next_quiz_url);
                    } else {
                        resolve('<?php echo esc_url(home_url('/study-legislation/')); ?>');
                    }
                },
                error: function(xhr, status, error) {
                    console.log(error)
                    resolve('<?php echo esc_url(home_url('/study-legislation/')); ?>');
                }
            });
        });
    }

    $('.next_group_btn01').on('click', async function(e) {
        e.preventDefault();
        var $button = $(this);
        var originalText = $button.text();
        
        $button.text('טוען...').prop('disabled', true);
    
        try {
            let nextQuizUrl = await getNextQuizUrl();
            window.location.href = nextQuizUrl;
        } catch (error) {
            window.location.href = "<?php echo esc_url(home_url('/study-legislation/')); ?>";
        } finally {
            $button.text(originalText).prop('disabled', false);
        }
    });
    
    $('.exiting_workout_btn').on('click', function(e) {
        if (!confirm('האם אתה בטוח שברצונך לצאת מהאימון?')) {
            e.preventDefault();
        }
    });
});
</script>