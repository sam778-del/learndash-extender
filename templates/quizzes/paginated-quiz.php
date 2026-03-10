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

$quiz_questions = learndash_get_quiz_questions($quiz_id);
$total_questions = count($quiz_questions);

$user_id = get_current_user_id();

include(LD_INTERACTIVE_TRAINING_PLUGIN_DIR . 'templates/quizzes/parts/header.php');
?>
<div class="diuni_training_retro_wrapper">
   <div class="container">
      <div class="diuni_training_retro_wrap">
         <nav class="text-center">
            <h2 class="text02 font700"><?php echo esc_html($course_title . ' - ' . $quiz_title); ?></h2>
         </nav>
         <div class="diuni_training_retro_table table-responsive">
            <table class="table">
              <tbody id="quiz-questions-container">
                <tr class="loading-row">
                  <td class="text-center">
                     <div class="spinner-container text-center py-4">
                        <div class="spinner-border text-primary" role="status">
                           <span class="sr-only">טוען...</span>
                        </div>
                     </div>
                  </td>
                </tr>
              </tbody>
            </table>
            <div class="text-center mt_40">
               <a href="#" id="finish-quiz" class="training_btn bg1">סיום האימון</a>
            </div>
         </div>
      </div>
   </div>
</div>

<script>
jQuery(document).ready(function($) {
    var quizId = <?php echo intval($quiz_id); ?>;
    var totalQuestions = <?php echo intval($total_questions); ?>;
    var currentUserAnswers = {};
    var userConfidence = {};
    
    function loadQuizQuestions() {
        $.ajax({
            url: ld_interactive_data.root + 'ld-interactive/v1/quiz-questions/' + quizId,
            method: 'GET',
            beforeSend: function(xhr) {
                xhr.setRequestHeader('X-WP-Nonce', ld_interactive_data.nonce);
            },
            success: function(response) {
                if (response.questions && response.questions.length > 0) {
                    renderQuestions(response.questions);
                } else {
                    $('#quiz-questions-container').html('<tr><td class="text-center"><p>לא נמצאו שאלות עבור קוויז זה</p></td></tr>');
                }
            },
            error: function() {
                $('#quiz-questions-container').html('<tr><td class="text-center"><p>שגיאה בטעינת השאלות</p></td></tr>');
            }
        });
    }
    
    function renderQuestions(questions) {
        var container = $('#quiz-questions-container');
        container.empty();
        
        questions.forEach(function(question, index) {
            var questionNumber = index + 1;
            var options = '';
            
            question.options.forEach(function(option, optIndex) {
                var optionClass = 'item' + (questionNumber > 1 ? questionNumber : '');
                var activeClass = '';
                var optionLabel = '';
                
                switch(optIndex) {
                    case 0: optionLabel = 'א'; break;
                    case 1: optionLabel = 'ב'; break;
                    case 2: optionLabel = 'ג'; break;
                    case 3: optionLabel = 'ד'; break;
                }
                
                options += '<span class="' + optionClass + activeClass + '">' + optionLabel + '</span>';
            });
            
            var row = $('<tr data-question-id="' + question.id + '">' +
                '<td>' +
                    '<div class="d-flex align-items-center">' +
                        '<div class="d-flex align-items-center flex-wrap">' +
                            '<p class="font700 text01">שאלה ' + questionNumber + '</p>' +
                            '<div class="d-flex align-items-center question-options">' + options + '</div>' +
                        '</div>' +
                        '<div class="bar"></div>' +
                        '<div class="d-flex align-items-center">' +
                            '<div class="custom_btn_wrap">' +
                                '<a class="custom_btn custom_btn01" href="#"><svg xmlns="http://www.w3.org/2000/svg" width="20.429" height="23.342" viewBox="0 0 20.429 23.342"><g id="stamp_3_" data-name="stamp (3)" transform="translate(-11.683 -14.866) rotate(30)"><path id="Path_5980" data-name="Path 5980" d="M284.362,12.2c.225-1.106.572-2.822.574-2.824.656-.77,1.06-3.948,1.06-5.115a3.714,3.714,0,1,0-7.347,0c0,1.167.4,4.346,1.06,5.115l.574,2.824Z" transform="translate(-248.917)" fill="#8dc63f"/><path id="Path_5981" data-name="Path 5981" d="M71.9,793a.346.346,0,0,1-.048,0v.86A1.136,1.136,0,0,0,72.985,795H87.452a1.136,1.136,0,0,0,1.135-1.135V793l-.048,0Z" transform="translate(-46.812 -774.996)" fill="#8dc63f"/><path id="Path_5982" data-name="Path 5982" d="M42.12,575.684a1.169,1.169,0,0,0,.345-.2,1.135,1.135,0,0,0,.4-.863v-1.984a1.136,1.136,0,0,0-1.135-1.135H25.085a1.136,1.136,0,0,0-1.135,1.135v1.984a1.135,1.135,0,0,0,.4.863,1.17,1.17,0,0,0,.345.2,1.1,1.1,0,0,0,.345.068l.048,0h16.64a.337.337,0,0,0,.048,0A1.164,1.164,0,0,0,42.12,575.684Z" transform="translate(0 -558.525)" fill="#8dc63f"/></g></svg>חותמת</a>' +
                            '</div>' +
                            '<div class="custom_btn_wrap">' +
                                '<a class="custom_btn custom_btn02" href="#"><svg xmlns="http://www.w3.org/2000/svg" width="16.225" height="17" viewBox="0 0 16.225 17"><g id="dice-roll" transform="translate(-0.616)"><path id="Path_5945" data-name="Path 5945" d="M.616,1.353v14.3A1.351,1.351,0,0,0,1.967,17H15.489a1.352,1.352,0,0,0,1.352-1.352V1.353A1.356,1.356,0,0,0,15.488,0H1.967A1.354,1.354,0,0,0,.616,1.353ZM5.757,13.117a1.749,1.749,0,1,1-1.749-1.75A1.751,1.751,0,0,1,5.757,13.117Zm9.4-9.591A1.75,1.75,0,1,1,13.4,1.777,1.748,1.748,0,0,1,15.153,3.526ZM10.476,8.5A1.749,1.749,0,1,1,8.727,6.752,1.749,1.749,0,0,1,10.476,8.5Z" fill="#e30d0d"/></g></svg>רולטה</a>' +
                            '</div>' +
                        '</div>' +
                    '</div>' +
                '</td>' +
            '</tr>');
            
            container.append(row);
        });
        
        initializeQuestionInteractions();
    }
    
    function initializeQuestionInteractions() {
        for (var i = 1; i <= totalQuestions; i++) {
            var selector = i === 1 ? '.item' : '.item' + i;
            var activeClass = i === 1 ? 'active' : 'active' + i;
            
            (function(currentSelector, currentActiveClass) {
                $(document).on('click', currentSelector, function() {
                    var $this = $(this);
                    var questionRow = $this.closest('tr');
                    var questionId = questionRow.data('question-id');
                    
                    $(currentSelector).removeClass(currentActiveClass);
                    $this.addClass(currentActiveClass);
                    
                    var answerIndex = $this.index();
                    currentUserAnswers[questionId] = answerIndex;
                });
            })(selector, activeClass);
        }
        
        $(document).on('click', '.custom_btn01', function(e) {
            e.preventDefault();
            var questionId = $(this).closest('tr').data('question-id');
            userConfidence[questionId] = 'high';
            $(this).addClass('selected');
            $(this).closest('tr').find('.custom_btn02').removeClass('selected');
        });
        
        $(document).on('click', '.custom_btn02', function(e) {
            e.preventDefault();
            var questionId = $(this).closest('tr').data('question-id');
            userConfidence[questionId] = 'low';
            $(this).addClass('selected');
            $(this).closest('tr').find('.custom_btn01').removeClass('selected');
        });
        
        $('#finish-quiz').on('click', function(e) {
            e.preventDefault();
            submitQuiz();
        });
        
        $('.toltip_box01 .question_toltip .training_btn').on('click', function () {
            $(this).parent().parent().toggleClass('add');
        });
        
        $('.toltip_box02 .question_toltip .training_btn').on('click', function () {
            $(this).parent().parent().toggleClass('add');
        });
    }
    
    function submitQuiz() {
        var answersData = {
            quiz_id: quizId,
            answers: currentUserAnswers,
            confidence: userConfidence
        };
        
        $.ajax({
            url: ldExtenderQuiz.root + 'ld-interactive/v1/submit-quiz',
            method: 'POST',
            data: JSON.stringify(answersData),
            contentType: 'application/json',
            beforeSend: function(xhr) {
                xhr.setRequestHeader('X-WP-Nonce', ldExtenderQuiz.nonce);
            },
            success: function(response) {
                if (response.redirect) {
                    window.location.href = response.redirect;
                } else {
                    alert('האימון הושלם בהצלחה!');
                    window.location.href = '<?php echo esc_url(home_url('/learndash-extender/')); ?>';
                }
            },
            error: function() {
                alert('אירעה שגיאה בשליחת תשובות האימון');
            }
        });
    }
    
    loadQuizQuestions();
});
</script>
<?php include(LD_INTERACTIVE_TRAINING_PLUGIN_DIR . 'templates/quizzes/parts/footer.php'); ?>