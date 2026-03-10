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

$exam_data = LD_Exam::get_exam_data($course_id, $user_id);
if (!$exam_data['success']) {
    wp_redirect(home_url('/true-exam/'));
    exit;
}

$exam_started = LD_Exam::check_exam_started($course_id, $user_id);

$result_url = add_query_arg(
    array(
        'course_id' => $course_id,
        'exam_action' => 'result',
    ),
    home_url('/true-exam/')
);

include(LD_INTERACTIVE_TRAINING_PLUGIN_DIR . 'templates/exam/parts/header.php');
?>
<div id="exam_loader_overlay">
    <div class="spinner"></div>
</div>

<!-- Result Box -->
<div class="result_box font500">
    <script src="https://unpkg.com/@dotlottie/player-component@2.7.12/dist/dotlottie-player.mjs"
        type="module"></script>
    <dotlottie-player src="https://lottie.host/4f19c013-9d75-498f-86bd-c4f1185e390b/vU5phBm8w0.lottie"
        background="transparent" speed="1" loop autoplay></dotlottie-player>
    <img class="quize_img02 img-fluid" src="<?php echo LD_INTERACTIVE_TRAINING_PLUGIN_URL; ?>assets/img/quize_img02.png" alt="quize_img02">
    <h2 class="text02 mt_30">!כל הכבוד</h2>
    <h2 class="text02 mt_5">!סיימת לפתור בחינה מלאה</h2>
    <div class="buttons mt_20">
        <a href="<?php echo $result_url; ?>" class="quit training_btn bg1 ">תחקור תשובות</a>
        <a href="<?php echo home_url('/true-exam/'); ?>" class="result training_btn">חזרה לאימוני דרך</a>
    </div>
</div>

<div class="yes_no_entrance_wrapper" style="display: <?php echo $exam_started ? 'none' : 'block'; ?>;">
    <div class="container">
        <div class="yes_no_entrance_main">
        <div class="yes_no_entrance_wrap">
            <nav>
                <h3 class="text02 font600 text-center"><?php echo $course_title; ?></h3>
            </nav>
            <div class="d-flex justify-content-center yes_no_entrance_content text-center">
                <img class="yes_no_entrance_img img-fluid" src="<?php echo LD_INTERACTIVE_TRAINING_PLUGIN_URL; ?>assets/img/yes_no_entrance_img.png"
                    alt="yes_no_entrance_img">
                <div class="yes_no_entrance_sub01 default font500">
                    <?php echo LD_Exam::get_exam_description_html($course_id); ?>
                    <div class="button mt_20">
                    <a class="start_exam training_btn bg1" href="#">הגשת תשובות</a>
                    <a class="quit_exam training_btn" href="<?php echo home_url('/true-exam/'); ?>">תחקור הבחינה</a>
                    </div>
                    <?php 
                    $legislation_file = LD_Exam::get_legislation_file($course_id);
                    if ($legislation_file && !empty($legislation_file['url'])): 
                    ?>
                    <div class="legislation_file default mt_15 d-flex flex-column flex-md-row">
                    <p class="default"><img src="<?php echo LD_INTERACTIVE_TRAINING_PLUGIN_URL; ?>assets/img/icon11_white.png" alt="icon11"><span>לצורך פתרון השאלות בפרק
                            המחוז מומלץ להיעזר בקובץ החקיקה</span></p>
                    <a class="training_btn mt_15 mt-md_0" href="<?php echo esc_url($legislation_file['url']); ?>" download="<?php echo esc_attr($legislation_file['filename']); ?>" target="_blank">
                        <img src="<?php echo LD_INTERACTIVE_TRAINING_PLUGIN_URL; ?>assets/img/icon10_white.png" alt="icon10">הורדת קובץ החקיקה
                    </a>
                    </div>
                    <?php endif; ?>
                    <p class="legislation_file_download mt_10">
                    <img src="<?php echo LD_INTERACTIVE_TRAINING_PLUGIN_URL; ?>assets/img/icon11_white.png" alt="icon11">
                    <span>תוספת זמן ולא עדכנת זאת, ניתן לעדכן זאת </span><a href="#">כאן</a></span>
                    </p>
                </div>
            </div>
        </div>
        </div>
    </div>
</div>
<!-- yes or no entrance end -->

<div class="training_question_wrapper" style="display: <?php echo $exam_started ? 'block' : 'none'; ?>;">
  <div class="row">
    <div class="col-lg-8 col-md-7">
      <div class="question_right_box">
        <div class="stepper_wrapper" id="wizard">
          <?php echo LD_Exam::render_stepper_header($exam_data, $course_title) ?>
          <?php echo LD_Exam::render_stepper_body($exam_data) ?>
        </div>
      </div>
    </div>
    <div class="col-lg-4 col-md-5 d-none d-md-block">
      <div class="question_left_box fixed-left">
        <h2 class="text01 font700">פרקי הבחינה</h2>
        <?php echo LD_Exam::render_sidebar_nav($exam_data); ?>
      </div>
    </div>
    </div>
  </div>
</div>

<div class="exam_validation_modal" id="examValidationModal" style="display: none;">
  <div class="exam_validation_overlay"></div>
  <div class="exam_validation_content">
    <div class="exam_validation_header">
      <h3 class="font700 text02">שאלות ללא תשובה</h3>
    </div>
    <div class="exam_validation_body">
      <p class="text03 font500">לא ענית על כל השאלות בפרק זה.</p>
      <p class="text03 font500">האם ברצונך להמשיך?</p>
    </div>
    <div class="exam_validation_footer">
      <button type="button" class="exam_validation_cancel bg1">חזור לשאלות</button>
      <button type="button" class="exam_validation_proceed bg-gray">המשך בכל זאת</button>
    </div>
  </div>
</div>

<div class="exam_error_modal" id="examErrorModal" style="display: none;">
  <div class="exam_error_overlay"></div>
  <div class="exam_error_content">
    <div class="exam_error_header">
      <h3 class="font700 text02">שגיאה</h3>
    </div>
    <div class="exam_error_body">
      <p class="text03 font500" id="examErrorMessage">משהו השתבש</p>
    </div>
    <div class="exam_error_footer">
      <button type="button" class="exam_error_retry bg1" id="examErrorRetry">נסה שוב</button>
      <button type="button" class="exam_error_close bg-gray" id="examErrorClose">סגור</button>
    </div>
  </div>
</div>

<?php include(LD_INTERACTIVE_TRAINING_PLUGIN_DIR . 'templates/exam/parts/footer.php'); ?>
<script src="<?php echo LD_INTERACTIVE_TRAINING_PLUGIN_URL; ?>assets/js/jquery.validate.min.js"></script>
<script>
    jQuery(document).ready(function($) {
        const courseId = <?php echo $course_id; ?>;
        const examData = <?php echo json_encode($exam_data); ?>;
        const storageKey = 'exam_progress_' + courseId;
        const stepStorageKey = 'exam_step_' + courseId;
        const assignmentStorageKey = 'exam_assignment_' + courseId;
        
        let examProgress = loadProgress() || {};
        let examResults = {};
        let currentStep = loadStep() || 1;
        let pendingStepChange = null;
        let isSaving = false;
        let hasSubmissionError = false;

        function loadProgress() {
            try {
                // localStorage.removeItem(storageKey);
                const data = localStorage.getItem(storageKey);
                if (data) {
                    return JSON.parse(data);
                }
            } catch (e) {}
            return null;
        }

        function loadStep() {
            try {
                const step = localStorage.getItem(stepStorageKey);
                if (step) {
                    return parseInt(step) || 1;
                }
            } catch (e) {}
            return null;
        }

        function saveProgress() {
            localStorage.setItem(storageKey, JSON.stringify(examProgress));
        }

        function saveStep(step) {
            localStorage.setItem(stepStorageKey, step.toString());
            currentStep = step;
        }

        function saveAssignmentChoice(assignmentId) {
            localStorage.setItem(assignmentStorageKey, assignmentId.toString());
        }

        function loadAssignmentChoice() {
            try {
                const assignmentId = localStorage.getItem(assignmentStorageKey);
                return assignmentId ? parseInt(assignmentId) : null;
            } catch (e) {}
            return null;
        }

        function restoreAssignmentChoice() {
            const savedAssignmentId = loadAssignmentChoice();
            if (savedAssignmentId) {
                const $taskBtn = $('.task_btn[data-assignment-id="' + savedAssignmentId + '"]');
                if ($taskBtn.length) {
                    $taskBtn.addClass('active');
                    const $nextBtn = $taskBtn.closest('.step_content').find('.next_chapter_btn[data-type="assignment"]');
                    $nextBtn.prop('disabled', false);
                }
            }
        }

        function restoreProgressToUI() {
            for (let quizId in examProgress) {
                for (let questionId in examProgress[quizId]) {
                    let data = examProgress[quizId][questionId];
                    let row = $('tr[data-question-id="' + questionId + '"]');
                    
                    if (data.answer && Array.isArray(data.answer)) {
                        let selectedIdx = data.answer.indexOf(1);
                        if (selectedIdx !== -1) {
                            let optionNum = selectedIdx + 1;
                            $('#q' + questionId + '_' + optionNum).prop('checked', true);
                        }
                    }
                    if (data.action) {
                        row.find('.custom_btn').removeClass('active');
                        if (data.action === 'stamp') {
                            row.find('.custom_btn01').addClass('active');
                        } else if (data.action === 'dice') {
                            row.find('.custom_btn02').addClass('active');
                        }
                    }
                    if (data.law_help) {
                        $('#law_help_q' + questionId + '_' + data.law_help).prop('checked', true);
                    }
                }
            }
        }

        function updateAnswer(quizId, questionId, questionProId, questionIndex, selectedOption) {
            if (!examProgress[quizId]) examProgress[quizId] = {};
            if (!examProgress[quizId][questionId]) examProgress[quizId][questionId] = { answer: [0,0,0,0], action: null, law_help: null, question_pro_id: questionProId, question_index: questionIndex };
            let answerArray = [0, 0, 0, 0];
            let idx = parseInt(selectedOption) - 1;
            if (idx >= 0 && idx < 4) answerArray[idx] = 1;
            examProgress[quizId][questionId].answer = answerArray;
            examProgress[quizId][questionId].question_pro_id = questionProId;
            examProgress[quizId][questionId].question_index = questionIndex;
            saveProgress();
        }

        function updateAction(quizId, questionId, questionIndex, actionType) {
            if (!examProgress[quizId]) examProgress[quizId] = {};
            if (!examProgress[quizId][questionId]) examProgress[quizId][questionId] = { answer: [0,0,0,0], action: null, law_help: null };
            examProgress[quizId][questionId].action = actionType;
            examProgress[quizId][questionId].question_index = questionIndex;
            saveProgress();
        }

        function updateLawHelp(quizId, questionId, lawHelp) {
            if (!examProgress[quizId]) examProgress[quizId] = {};
            if (!examProgress[quizId][questionId]) examProgress[quizId][questionId] = { answer: [0,0,0,0], action: null, law_help: null };
            examProgress[quizId][questionId].law_help = lawHelp;
            saveProgress();
        }

        function getQuizId() {
            let stepNum = $('.step_item.active').data('step');
            return $('.step_item[data-step="' + stepNum + '"]').data('quiz-id');
        }

        function getStepQuizId(stepNum) {
            return $('#step_content_' + stepNum).data('quiz-id');
        }

        function getQuizProId(quizId) {
            let step = examData.steps.find(s => s.quiz_id == quizId);
            return step ? step.quiz_pro_id : null;
        }

        function formatQuizResponses(quizId) {
            if (!examProgress[quizId]) examProgress[quizId] = {};
            let responses = {};
            
            let $stepContent = $('.step_content[data-quiz-id="' + quizId + '"]');
            $stepContent.find('tr[data-question-id]').each(function(index) {
                let questionId = $(this).data('question-id');
                let questionProId = $(this).data('question-pro-id');
                let questionIndex = index + 1;
                
                if (!examProgress[quizId][questionId]) {
                    examProgress[quizId][questionId] = {
                        answer: [0, 0, 0, 0],
                        action: null,
                        law_help: null,
                        question_pro_id: questionProId,
                        question_index: questionIndex
                    };
                } else {
                    examProgress[quizId][questionId].question_pro_id = questionProId;
                    examProgress[quizId][questionId].question_index = questionIndex;
                }
                
                let data = examProgress[quizId][questionId];
                let answerArray = data.answer || [0, 0, 0, 0];
                
                let responseOptions = {};
                for (let i = 0; i < answerArray.length; i++) {
                    responseOptions[i.toString()] = answerArray[i] === 1;
                }
                
                responses[questionProId] = {
                    response: responseOptions,
                    question_pro_id: questionProId,
                    question_post_id: questionId
                };
            });
            
            return responses;
        }

        function formatQuizActions(quizId) {
            let quizProgress = examProgress[quizId] || {};
            let actions = {};
            
            for (let questionId in quizProgress) {
                let data = quizProgress[questionId];
                if (data.action) {
                    actions[questionId] = {
                        quiz_id: quizId,
                        question_index: data.question_index,
                        action_type: data.action
                    };
                }
            }
            return actions;
        }

        function getQuizNonce(quizId) {
            let step = examData.steps.find(s => s.quiz_id == quizId);
            return step ? step.quiz_nonce : '';
        }

        async function submitQuiz(quizId) {
            var startTime = 0;
            var timespent = 0;
            const nowUnix = Math.floor(Date.now() / 1000);
            const elapsed = 0;

            startTime = nowUnix;
            timespent = 0;

            if (!quizId) return Promise.resolve();
            
            let quizProId = getQuizProId(quizId);
            if (!quizProId) return Promise.resolve();

            let responses = formatQuizResponses(quizId);
            // console.log(responses);
            if (Object.keys(responses).length === 0) return Promise.resolve();

            let payload = {
                quiz: quizId,
                quizId: quizProId,
                course_id: courseId,
                quiz_nonce: getQuizNonce(quizId),
                responses: responses
            };

            let response = await fetch(ld_interactive_data.root + 'ld-interactive/v1/ld-ajax-quiz-submit', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-WP-Nonce': ld_interactive_data.nonce
                },
                body: JSON.stringify(payload)
            }).then(r => r.json());

            if (!response.success) {
                throw new Error('שליחת המבחן נכשלה: השרת החזיר סטטוס לא מוצלח');
            }

            const json = typeof response.data === 'string' ? JSON.parse(response.data) : response.data;
            
            if (!examResults[quizId]) {
                examResults[quizId] = {
                    comp: { 
                        points: 0, 
                        correctQuestions: 0, 
                        quizTime: elapsed,
                        quizStartTimestamp: nowUnix,
                        quizEndTimestamp: nowUnix
                    }
                };
            }

            let quizProgress = examProgress[quizId] || {};
            Object.keys(quizProgress).forEach(function(questionId) {
                let data = quizProgress[questionId];
                const question_pro_id = data.question_pro_id;
                
                if (!examResults[quizId][question_pro_id]) {
                    examResults[quizId][question_pro_id] = { time: 0 };
                }

                if (typeof json[question_pro_id] !== 'undefined') {
                    const result = json[question_pro_id];

                    examResults[quizId][question_pro_id].points = result.p;
                    examResults[quizId][question_pro_id].p_nonce = result.p_nonce || '';
                    examResults[quizId][question_pro_id].correct = Number(result.c);
                    examResults[quizId][question_pro_id].data = result.s;
                    examResults[quizId][question_pro_id].a_nonce = result.a_nonce || '';
                    examResults[quizId][question_pro_id].possiblePoints = result.e ? result.e.possiblePoints : 0;

                    if (!examResults[quizId][question_pro_id].data || 
                        Object.keys(examResults[quizId][question_pro_id].data || {}).length === 0) {
                        if (result.e && (result.e.type === 'single' || result.e.type === 'multiple')) {
                            let userAnswer = data.answer;
                            if (userAnswer && Array.isArray(userAnswer)) {
                                examResults[quizId][question_pro_id].data = userAnswer;
                            }
                        }
                    }

                    if (result.e && result.e.graded_id !== undefined && result.e.graded_id > 0) {
                        examResults[quizId][question_pro_id].graded_id = result.e.graded_id;
                    }

                    if (result.e && result.e.graded_status !== undefined) {
                        examResults[quizId][question_pro_id].graded_status = result.e.graded_status;
                    }

                    examResults[quizId].comp.points += result.p;

                    if (result.c) {
                        examResults[quizId].comp.correctQuestions += 1;
                    }
                }
            });

            // console.log(examResults);
            return response;
        }

        async function submitQuizActions(quizId) {
            if (!quizId) return Promise.resolve();
            
            let actions = formatQuizActions(quizId);
            if (Object.keys(actions).length === 0) return Promise.resolve();

            return fetch(ld_interactive_data.root + 'ld-interactive/v1/quiz-action', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-WP-Nonce': ld_interactive_data.nonce
                },
                body: JSON.stringify({
                    bulk: true,
                    quizId: quizId,
                    actions: Object.values(actions)
                })
            }).then(r => r.json());
        }

        async function checkIfQuizSubmitted(quizId) {
            if (!quizId) return { status: true };
            
            return fetch(ld_interactive_data.root + 'ld-interactive/v1/quiz-is-submitted/' + quizId, {
                method: 'GET',
                headers: {
                    'X-WP-Nonce': ld_interactive_data.nonce
                }
            }).then(r => r.json());
        }

        async function finalizeQuizComplete(quizId) {
            if (!quizId) return Promise.resolve();
            
            let quizProId = getQuizProId(quizId);
            let quizNonce = getQuizNonce(quizId);
            let quizResults = examResults[quizId];

            const payload = {
                action: 'wp_pro_quiz_completed_quiz',
                course_id: courseId,
                lesson_id: 0,
                topic_id: 0,
                quiz: quizId,
                quizId: quizProId,
                results: quizResults,
                timespent: 0,
                quiz_nonce: quizNonce
            };

            return fetch(ld_interactive_data.root + 'ld-interactive/v1/quiz-completed', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-WP-Nonce': ld_interactive_data.nonce
                },
                body: JSON.stringify(payload)
            }).then(r => r.json());
        }

        function setButtonLoading(btn, loading) {
            if (loading) {
                btn.prop('disabled', true).addClass('btn-loading');
            } else {
                btn.prop('disabled', false).removeClass('btn-loading');
            }
        }

        function showErrorModal(message, retryCallback) {
            hasSubmissionError = true;
            disableSidebarNavigation();
            $('#examErrorMessage').text(message);
            $('#examErrorModal').fadeIn(300);
            $('#examErrorRetry').off('click').on('click', function() {
                $('#examErrorModal').fadeOut(300);
                if (retryCallback) retryCallback();
            });
            $('#examErrorClose').off('click').on('click', function() {
                $('#examErrorModal').fadeOut(300);
            });
        }

        function clearSubmissionError() {
            hasSubmissionError = false;
            enableSidebarNavigation();
        }

        function disableSidebarNavigation() {
            $('.sidebar_nav_btn').prop('disabled', true).addClass('nav-disabled');
        }

        function enableSidebarNavigation() {
            $('.sidebar_nav_btn').prop('disabled', false).removeClass('nav-disabled');
        }

        function startExam() {
            $('#exam_loader_overlay').addClass('active');
            
            fetch(ld_interactive_data.root + 'ld-interactive/v1/exam-progress', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-WP-Nonce': ld_interactive_data.nonce
                },
                body: JSON.stringify({ course_id: courseId })
            })
            .then(response => response.json())
            .then(data => {
                console.log('Exam started:', data);
            })
            .catch(error => console.error('Error starting exam:', error))
            .finally(() => {
                setTimeout(function () {
                    $('#exam_loader_overlay').removeClass('active');
                    $('.yes_no_entrance_wrapper').hide();
                    $('.training_question_wrapper').show();
                    $('header').hide();
                    $('body').addClass('exam-mode');
                }, 2000);
            });
        }

        $('.start_exam').on('click', function (e) {
            e.preventDefault();
            startExam();
        });

        function activateStep(stepNumber) {
            $('.step_item').removeClass('active');
            $('.step_item[data-step="' + stepNumber + '"]').addClass('active');
            $('.sidebar_nav_btn').removeClass('active');
            $('.sidebar_nav_btn[data-target="' + stepNumber + '"]').addClass('active');
            $('.step_content').hide();
            $('#step_content_' + stepNumber).fadeIn(300);
            saveStep(stepNumber);
            
            $('html, body').animate({
                scrollTop: $('.stepper_wrapper').offset().top - 20
            }, 300);
        }


        function validateCurrentStep() {
            let currentStep = $('.step_item.active').data('step');
            let currentStepContent = $('#step_content_' + currentStep);
            let allQuestions = currentStepContent.find('.exam_option_input');
            
            if (allQuestions.length === 0) {
                return true;
            }

            let questionGroups = {};
            allQuestions.each(function() {
                let name = $(this).attr('name');
                if (!questionGroups[name]) {
                    questionGroups[name] = false;
                }
                if ($(this).is(':checked')) {
                    questionGroups[name] = true;
                }
            });

            for (let group in questionGroups) {
                if (!questionGroups[group]) {
                    return false;
                }
            }
            return true;
        }

        function showValidationModal(callback) {
            $('#examValidationModal').fadeIn(300);
            pendingStepChange = callback;
        }

        function hideValidationModal() {
            $('#examValidationModal').fadeOut(300);
            pendingStepChange = null;
        }

        $('.exam_validation_cancel').on('click', function() {
            hideValidationModal();
        });

        $('.exam_validation_proceed').on('click', async function() {
            hideValidationModal();
            let $btn = $('.next_chapter_btn');
            let current = $('.step_item.active').data('step');
            let next = parseInt(current) + 1;
            let totalSteps = $('.step_item').length;
            let quizId = getStepQuizId(current);
            
            async function submitIncompleteQuiz() {
                if (quizId) {
                    disableSidebarNavigation();
                    setButtonLoading($btn, true);
                    try {
                        await submitQuiz(quizId);
                        await finalizeQuizComplete(quizId);
                        await submitQuizActions(quizId);
                        const isSubmitted = await checkIfQuizSubmitted(quizId);
                        if (!isSubmitted.status) {
                            setButtonLoading($btn, false);
                            showErrorModal('שליחת המבחן נכשלה - נסה שוב', submitIncompleteQuiz);
                            return;
                        }
                        clearSubmissionError();
                        setButtonLoading($btn, false);
                        if (next <= totalSteps) {
                            activateStep(next);
                        } else {
                            localStorage.removeItem(storageKey);
                            localStorage.removeItem(stepStorageKey);
                            localStorage.removeItem(assignmentStorageKey);
                            $('.result_box').addClass('activeResult');
                        }
                    } catch (error) {
                        console.error('Quiz submission error:', error);
                        setButtonLoading($btn, false);
                        showErrorModal('משהו השתבש בעת שליחת התשובות', submitIncompleteQuiz);
                    }
                } else {
                    if (next <= totalSteps) {
                        activateStep(next);
                    } else {
                        $('.result_box').addClass('activeResult');
                    }
                }
            }

            submitIncompleteQuiz();
        });

        $('.exam_validation_overlay').on('click', function() {
            hideValidationModal();
        });

        $('.sidebar_nav_btn').on('click', function () {
            if (hasSubmissionError) return;
            let step = $(this).data('target');
            activateStep(step);
        });

        $('.next_chapter_btn').on('click', async function () {
            let $btn = $(this);
            let current = $('.step_item.active').data('step');
            let next = parseInt(current) + 1;
            let totalSteps = $('.step_item').length;
            let quizId = getStepQuizId(current);
            let isAssignment = $btn.data('type') === 'assignment';

            async function submitAssignmentAndProceed() {
                if (isAssignment) {
                    let selectedTask = $('.task_btn.active');
                    let assignmentId = selectedTask.data('assignment-id');
                    
                    if (!assignmentId) {
                        return;
                    }

                    let $stepContent = $btn.closest('.step_content');
                    $stepContent.find('.assignment-error').remove();
                    
                    setButtonLoading($btn, true);
                    disableSidebarNavigation();

                    try {
                        const response = await fetch(ld_interactive_data.root + 'ld-exam/v1/submit-assignment', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-WP-Nonce': ld_interactive_data.nonce
                            },
                            body: JSON.stringify({
                                course_id: courseId,
                                assignment_id: assignmentId
                            })
                        });

                        const data = await response.json();
                        
                        if (!response.ok || !data.success) {
                            setButtonLoading($btn, false);
                            enableSidebarNavigation();
                            
                            let errorMsg = data.message || 'שגיאה בשמירת המטלה';
                            $stepContent.find('.text-center').first().after(
                                `<div class="assignment-error text-center mt_20" style="color: #e74c3c; font-weight: 500;">${errorMsg}</div>`
                            );
                            return;
                        }

                        clearSubmissionError();
                        setButtonLoading($btn, false);
                        enableSidebarNavigation();
                        
                        if (next <= totalSteps) {
                            activateStep(next);
                        } else {
                            localStorage.removeItem(storageKey);
                            localStorage.removeItem(stepStorageKey);
                            localStorage.removeItem(assignmentStorageKey);
                            $('.result_box').addClass('activeResult');
                        }
                    } catch (error) {
                        console.error('Assignment submission error:', error);
                        setButtonLoading($btn, false);
                        enableSidebarNavigation();
                        
                        $stepContent.find('.text-center').first().after(
                            `<div class="assignment-error text-center mt_20" style="color: #e74c3c; font-weight: 500;">שגיאת רשת - אנא נסה שוב</div>`
                        );
                    }
                    return;
                }

                if (quizId) {
                    disableSidebarNavigation();
                    setButtonLoading($btn, true);
                    try {
                        await submitQuiz(quizId);
                        await finalizeQuizComplete(quizId);
                        await submitQuizActions(quizId);
                        const isSubmitted = await checkIfQuizSubmitted(quizId);
                        if (!isSubmitted.status) {
                            setButtonLoading($btn, false);
                            showErrorModal('שליחת המבחן נכשלה - נסה שוב', submitAndProceed);
                            return;
                        }
                        
                        clearSubmissionError();
                        setButtonLoading($btn, false);
                        if (next <= totalSteps) {
                            activateStep(next);
                        } else {
                            localStorage.removeItem(storageKey);
                            localStorage.removeItem(stepStorageKey);
                            localStorage.removeItem(assignmentStorageKey);
                            $('.result_box').addClass('activeResult');
                        }
                    } catch (error) {
                        console.error('Quiz submission error:', error);
                        setButtonLoading($btn, false);
                        showErrorModal('משהו השתבש בעת שליחת התשובות', submitAndProceed);
                    }
                } else {
                    if (next <= totalSteps) {
                        activateStep(next);
                    } else {
                        $('.result_box').addClass('activeResult');
                    }
                }
            }

            async function submitAndProceed() {
                if (isAssignment) {
                    await submitAssignmentAndProceed();
                } else if (quizId) {
                    disableSidebarNavigation();
                    setButtonLoading($btn, true);
                    try {
                        await submitQuiz(quizId);
                        await finalizeQuizComplete(quizId);
                        await submitQuizActions(quizId);
                        const isSubmitted = await checkIfQuizSubmitted(quizId);
                        if (!isSubmitted.status) {
                            setButtonLoading($btn, false);
                            showErrorModal('שליחת המבחן נכשלה - נסה שוב', submitAndProceed);
                            return;
                        }
                        
                        clearSubmissionError();
                        setButtonLoading($btn, false);
                        if (next <= totalSteps) {
                            activateStep(next);
                        } else {
                            localStorage.removeItem(storageKey);
                            localStorage.removeItem(stepStorageKey);
                            localStorage.removeItem(assignmentStorageKey);
                            $('.result_box').addClass('activeResult');
                        }
                    } catch (error) {
                        console.error('Quiz submission error:', error);
                        setButtonLoading($btn, false);
                        showErrorModal('משהו השתבש בעת שליחת התשובות', submitAndProceed);
                    }
                } else {
                    if (next <= totalSteps) {
                        activateStep(next);
                    } else {
                        $('.result_box').addClass('activeResult');
                    }
                }
            }

            if (isAssignment || !validateCurrentStep()) {
                if (isAssignment) {
                    submitAssignmentAndProceed();
                } else {
                    showValidationModal(submitAndProceed);
                }
            } else {
                submitAndProceed();
            }
        });

        $('.prev_chapter_btn').on('click', function () {
            let current = $('.step_item.active').data('step');
            let prev = parseInt(current) - 1;
            if (prev >= 1) {
                activateStep(prev);
            }
        });

        $('.task_btn').on('click', function () {
            $('.task_btn').removeClass('active');
            $(this).addClass('active');
            
            let assignmentId = $(this).data('assignment-id');
            saveAssignmentChoice(assignmentId);
            
            let $nextBtn = $(this).closest('.step_content').find('.next_chapter_btn[data-type="assignment"]');
            $nextBtn.prop('disabled', false);
        });

        $(document).on('change', '.exam_option_input', function() {
            let row = $(this).closest('tr');
            let questionId = $(this).attr('name').replace('q', '');
            let questionProId = row.data('question-pro-id');
            let questionIndex = row.closest('table').find('tr').index(row) + 1;
            let answer = $(this).attr('id').split('_').pop();
            let quizId = getQuizId();
            if (quizId) updateAnswer(quizId, questionId, questionProId, questionIndex, answer);
        });

        $(document).on('click', '.custom_btn01, .custom_btn02', function(e) {
            e.preventDefault();
            let actionType = $(this).hasClass('custom_btn01') ? 'stamp' : 'dice';
            let row = $(this).closest('tr');
            let questionId = row.find('.exam_option_input').first().attr('name').replace('q', '');
            let questionIndex = row.closest('table').find('tr').index(row) + 1;
            let quizId = getQuizId();
            
            row.find('.custom_btn').removeClass('active');
            $(this).addClass('active');
            
            if (quizId) updateAction(quizId, questionId, questionIndex, actionType);
        });

        $(document).on('change', '.custom_radio_input', function() {
            let questionId = $(this).attr('name').replace('law_help_q', '');
            let lawHelp = $(this).attr('id').split('_').pop();
            let quizId = getQuizId();
            if (quizId) updateLawHelp(quizId, questionId, lawHelp);
        });

        restoreProgressToUI();
        restoreAssignmentChoice();
        
        <?php if ($exam_started): ?>
        activateStep(currentStep);
        <?php else: ?>
        activateStep(1);
        <?php endif; ?>
    });
</script>
