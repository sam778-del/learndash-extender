<?php
/**
 * Plugin Name: LearnDash Interactive Training
 * Plugin URI: https://hameamenet.co.il/learndash-interactive-training
 * Description: Enhances LearnDash quizzes with confidence tracking, response timing, and improved UI.
 * Version: 1.2.6
 * Author: Shal3v
 * License: GPL-2.0+
 * License URI: http://www.gnu.org/licenses/gpl-2.0.txt
 *
 * @package LearnDash_Interactive_Training
 */


if (!defined('WPINC')) {
    die;
}

define('LD_INTERACTIVE_TRAINING_VERSION', '1.2.6');
define('LD_INTERACTIVE_TRAINING_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('LD_INTERACTIVE_TRAINING_PLUGIN_URL', plugin_dir_url(__FILE__));
define('LD_INTERACTIVE_TRAINING_PLUGIN_FILE', __FILE__);

if (file_exists(plugin_dir_path(__FILE__) . 'vendor/autoload.php')) {
    require_once plugin_dir_path(__FILE__) . 'vendor/autoload.php';
}

function ld_interactive_training_check_learndash() {
    if (!class_exists('SFWD_LMS')) {
        add_action('admin_notices', 'ld_interactive_training_missing_learndash_notice');
        return false;
    }
    return true;
}

function ld_interactive_training_missing_learndash_notice() {
    ?>
    <div class="notice notice-error">
        <p><?php _e('LearnDash Interactive Training requires LearnDash LMS to be installed and active.', 'learndash-interactive-training'); ?></p>
    </div>
    <?php
}

function ld_interactive_training_init() {
    if (!ld_interactive_training_check_learndash()) {
        return;
    }

    require_once LD_INTERACTIVE_TRAINING_PLUGIN_DIR . 'includes/custom-config.php';
    require_once LD_INTERACTIVE_TRAINING_PLUGIN_DIR . 'includes/class-ld-interactive-logger.php';
    require_once LD_INTERACTIVE_TRAINING_PLUGIN_DIR . 'includes/class-ld-extender-data.php';
    require_once LD_INTERACTIVE_TRAINING_PLUGIN_DIR . 'includes/class-ld-true-exam-assignment.php';
    require_once LD_INTERACTIVE_TRAINING_PLUGIN_DIR . 'includes/class-ld-exam.php';
    require_once LD_INTERACTIVE_TRAINING_PLUGIN_DIR . 'includes/class-quiz-data.php';
    require_once LD_INTERACTIVE_TRAINING_PLUGIN_DIR . 'includes/class-ld-confidence-tracker.php';
    require_once LD_INTERACTIVE_TRAINING_PLUGIN_DIR . 'includes/class-ld-response-timer.php';
    require_once LD_INTERACTIVE_TRAINING_PLUGIN_DIR . 'includes/class-ld-csv-importer.php';
    require_once LD_INTERACTIVE_TRAINING_PLUGIN_DIR . 'includes/class-ld-questions-exporter.php';
    require_once LD_INTERACTIVE_TRAINING_PLUGIN_DIR . 'includes/class-ld-page-handler.php';
    require_once LD_INTERACTIVE_TRAINING_PLUGIN_DIR . 'includes/class-ld-interactive-rest-api.php';
    require_once LD_INTERACTIVE_TRAINING_PLUGIN_DIR . 'includes/class-ld-user-management-rest-api.php';
    require_once LD_INTERACTIVE_TRAINING_PLUGIN_DIR . 'admin/class-ld-user-management.php';
    require_once LD_INTERACTIVE_TRAINING_PLUGIN_DIR . 'includes/class-ld-user-statistic.php';
    require_once LD_INTERACTIVE_TRAINING_PLUGIN_DIR . 'includes/class-ld-admin-statistics.php';
    require_once LD_INTERACTIVE_TRAINING_PLUGIN_DIR . 'admin/class-ld-admin-menu.php';
    require_once LD_INTERACTIVE_TRAINING_PLUGIN_DIR . 'admin/class-ld-question-search.php';
    require_once LD_INTERACTIVE_TRAINING_PLUGIN_DIR . 'admin/class-ld-quiz-quick-edit.php';
    require_once LD_INTERACTIVE_TRAINING_PLUGIN_DIR . 'admin/class-ld-question-meta.php';
    require_once LD_INTERACTIVE_TRAINING_PLUGIN_DIR . 'includes/acf-exam-fields.php';
    require_once LD_INTERACTIVE_TRAINING_PLUGIN_DIR . 'includes/class-ld-woocommerce-integration.php';
    require_once LD_INTERACTIVE_TRAINING_PLUGIN_DIR . 'includes/class-ld-time-limit-add-on.php';
    require_once LD_INTERACTIVE_TRAINING_PLUGIN_DIR . 'includes/class-ld-header-shortcode.php';

    new LD_Extender_Data();
    new LD_True_Exam_Assignment();
    new LD_Exam();
    new LD_Confidence_Tracker();
    new LD_Response_Timer();
    new LD_CSV_Importer();
    new LD_Questions_Exporter();
    new LD_Page_Handler();
    new LD_Interactive_REST_API();
    new LD_User_Management_REST_API();
    new UserStatistic();
    new LD_Admin_Statistics();
    new LD_WooCommerce_Integration();
    new LD_Question_Search();
    new LD_Quiz_Quick_Edit();
    new LD_Question_Meta();
    new LD_Question_Time_Limit();
    new LD_Admin_Menu();
    new LD_Header_Shortcode();
}
add_action('plugins_loaded', 'ld_interactive_training_init');

function ld_interactive_training_activate() {
    require_once LD_INTERACTIVE_TRAINING_PLUGIN_DIR . 'includes/class-ld-activator.php';
    require_once LD_INTERACTIVE_TRAINING_PLUGIN_DIR . 'includes/class-ld-page-handler.php';

    LD_Activator::activate();

    if (!get_role('trainee')) {
        add_role('trainee', 'Trainee', array(
            'read' => true,
            'edit_posts' => false,
            'delete_posts' => false,
            'publish_posts' => false,
            'upload_files' => false,
        ));
    }

    if (!file_exists(LD_INTERACTIVE_TRAINING_PLUGIN_DIR . 'assets/css')) {
        mkdir(LD_INTERACTIVE_TRAINING_PLUGIN_DIR . 'assets/css', 0755, true);
    }
    if (!file_exists(LD_INTERACTIVE_TRAINING_PLUGIN_DIR . 'assets/js')) {
        mkdir(LD_INTERACTIVE_TRAINING_PLUGIN_DIR . 'assets/js', 0755, true);
    }
    if (!file_exists(LD_INTERACTIVE_TRAINING_PLUGIN_DIR . 'assets/img')) {
        mkdir(LD_INTERACTIVE_TRAINING_PLUGIN_DIR . 'assets/img', 0755, true);
    }
    if (!file_exists(LD_INTERACTIVE_TRAINING_PLUGIN_DIR . 'assets/webfonts')) {
        mkdir(LD_INTERACTIVE_TRAINING_PLUGIN_DIR . 'assets/webfonts', 0755, true);
    }

    if (!file_exists(LD_INTERACTIVE_TRAINING_PLUGIN_DIR . 'templates')) {
        mkdir(LD_INTERACTIVE_TRAINING_PLUGIN_DIR . 'templates', 0755, true);
    }

    if (!file_exists(LD_INTERACTIVE_TRAINING_PLUGIN_DIR . 'templates/parts')) {
        mkdir(LD_INTERACTIVE_TRAINING_PLUGIN_DIR . 'templates/parts', 0755, true);
    }

    if (!file_exists(LD_INTERACTIVE_TRAINING_PLUGIN_DIR . 'admin')) {
        mkdir(LD_INTERACTIVE_TRAINING_PLUGIN_DIR . 'admin', 0755, true);
    }

    $page_handler = new LD_Page_Handler();
    $page_handler->create_page();

    flush_rewrite_rules();
}
register_activation_hook(__FILE__, 'ld_interactive_training_activate');

function ld_interactive_training_deactivate() {
    remove_role('trainee');
    flush_rewrite_rules();
}
register_deactivation_hook(__FILE__, 'ld_interactive_training_deactivate');


function ld_interactive_training_enqueue_scripts() {
    wp_enqueue_script('jquery');
    wp_localize_script('jquery', 'ld_interactive_data', array(
        'root' => esc_url_raw(rest_url()),
        'nonce' => wp_create_nonce('wp_rest'),
        'user_id' => get_current_user_id()
    ));
}
add_action('wp_enqueue_scripts', 'ld_interactive_training_enqueue_scripts');

/**
 * Prevent Google from crawling PDF files in the media library.
 *
 * Note: This affects crawling via robots.txt. Already indexed URLs might still
 * appear temporarily in results until Google refreshes.
 */
function ld_interactive_training_block_pdf_crawling_for_google($output, $public) {
    if (!$public) {
        return $output;
    }

    $rules = array(
        'User-agent: Googlebot',
        'Disallow: /wp-content/uploads/*.pdf$',
        '',
        'User-agent: Googlebot-Image',
        'Disallow: /wp-content/uploads/*.pdf$',
        '',
    );

    return $output . implode("\n", $rules);
}
add_filter('robots_txt', 'ld_interactive_training_block_pdf_crawling_for_google', 10, 2);

function ld_interactive_load_quiz_table() {
    if (!wp_verify_nonce($_POST['nonce'], 'load_quiz_table')) {
        wp_die('Security check failed');
    }

    if (!is_user_logged_in()) {
        wp_die('User not logged in');
    }

    $quiz_id = intval($_POST['quiz_id']);
    $guided = $_POST['guided'] === 'true';

    if (!$quiz_id) {
        wp_send_json_error('Invalid quiz ID');
    }

    try {
        $quiz_data = new LD_Extender_Quiz_Data($quiz_id);
        $table_html = $quiz_data->render_table($guided);

        $init_script = "
        <script>
        (function() {
            function initTooltips() {
                function showTooltip(el) {
                    document.querySelectorAll('.question-tooltip-portal').forEach(function (t) { t.remove(); });
                    let tooltip = document.createElement('div');
                    tooltip.className = 'question-tooltip-portal';
                    tooltip.innerHTML = (el.getAttribute('data-tooltip-content') || '').replace(/\\n/g, '<br>');
                    tooltip.style.position = 'absolute';
                    tooltip.style.background = '#fff';
                    tooltip.style.border = '2px solid #333';
                    tooltip.style.padding = '8px 12px';
                    tooltip.style.borderRadius = '4px';
                    tooltip.style.whiteSpace = 'pre-line';
                    tooltip.style.zIndex = 10000;
                    tooltip.style.maxWidth = window.matchMedia('(max-width: 500px)').matches ? '95vw' : '350px';
                    tooltip.style.fontSize = '14px';
                    tooltip.style.boxShadow = '0 2px 8px rgba(0,0,0,0.18)';
                    let arrow = document.createElement('div');
                    arrow.style.position = 'absolute';
                    arrow.style.left = '50%';
                    arrow.style.bottom = '-8px';
                    arrow.style.transform = 'translateX(-50%)';
                    arrow.style.width = '0';
                    arrow.style.height = '0';
                    arrow.style.borderLeft = '8px solid transparent';
                    arrow.style.borderRight = '8px solid transparent';
                    arrow.style.borderTop = '8px solid #fff';
                    arrow.style.filter = 'drop-shadow(0 1px 1px #333)';
                    tooltip.appendChild(arrow);
                    document.body.appendChild(tooltip);
                    const rect = el.getBoundingClientRect();
                    const scrollY = window.scrollY || window.pageYOffset;
                    const scrollX = window.scrollX || window.pageXOffset;
                    let left = rect.left + rect.width / 2 - tooltip.offsetWidth / 2 + scrollX;
                    left = Math.max(8, Math.min(left, window.innerWidth - tooltip.offsetWidth - 8));
                    let top = rect.top + scrollY - tooltip.offsetHeight - 12;
                    tooltip.style.left = left + 'px';
                    tooltip.style.top = top + 'px';
                    el._tooltip = tooltip;
                }

                function hideTooltip(el) {
                    if (el._tooltip) {
                        el._tooltip.remove();
                        el._tooltip = null;
                    }
                }

                document.querySelectorAll('.question-tooltip').forEach(function(el) {
                    el.removeEventListener('mouseenter', el._showTooltipHandler);
                    el.removeEventListener('mouseleave', el._hideTooltipHandler);
                    el.removeEventListener('focus', el._showTooltipHandler);
                    el.removeEventListener('blur', el._hideTooltipHandler);

                    // Create new handlers
                    el._showTooltipHandler = function() { showTooltip(el); };
                    el._hideTooltipHandler = function() { hideTooltip(el); };

                    el.addEventListener('mouseenter', el._showTooltipHandler);
                    el.addEventListener('mouseleave', el._hideTooltipHandler);
                    el.addEventListener('focus', el._showTooltipHandler);
                    el.addEventListener('blur', el._hideTooltipHandler);

                    var icon = el.querySelector('i');
                    if (icon) {
                        icon.style.pointerEvents = 'auto';
                        icon.removeEventListener('mouseenter', icon._showTooltipHandler);
                        icon.removeEventListener('mouseleave', icon._hideTooltipHandler);

                        icon._showTooltipHandler = function(e) { showTooltip(el); };
                        icon._hideTooltipHandler = function(e) { hideTooltip(el); };

                        icon.addEventListener('mouseenter', icon._showTooltipHandler);
                        icon.addEventListener('mouseleave', icon._hideTooltipHandler);
                    }
                });
            }

            function initModal() {
                var modal = document.getElementById('extendedSolutionModal');
                var modalContent = document.getElementById('extendedSolutionContent');
                var questionContent = document.querySelector('#questionAnswersContent .question-content');
                var answersContent = document.querySelector('#questionAnswersContent .answers-content');

                document.querySelectorAll('.eye_icon').forEach(function(eye) {
                    // Remove existing event listeners to prevent duplicates
                    eye.removeEventListener('click', eye._clickHandler);

                    eye._clickHandler = function(e) {
                        e.preventDefault();
                        var explanation = this.getAttribute('data-explanation') || '';
                        var questionRow = this.closest('tr');

                        modalContent.innerHTML = explanation ? explanation.replace(/\\n/g, '<br>') : '<em>לא הוזן פתרון מורחב לשאלה זו.</em>';

                        var questionTitle = questionRow.querySelector('.full-text') ? questionRow.querySelector('.full-text').innerHTML : '';
                        var userAnswer = questionRow.querySelector('td:nth-child(4) p') ? questionRow.querySelector('td:nth-child(4) p').innerText : '';
                        var correctAnswer = questionRow.querySelector('td:nth-child(5) p') ? questionRow.querySelector('td:nth-child(5) p').innerText : '';

                        var answerOptionsJson = this.getAttribute('data-answer-options') || '[]';
                        var answerOptions = [];

                        try {
                            answerOptions = JSON.parse(answerOptionsJson);
                        } catch(e) {
                            console.error('Failed to parse answer options:', e);
                        }

                        questionContent.innerHTML = questionTitle;

                        var hebrewLetters = ['א', 'ב', 'ג', 'ד', 'ה', 'ו', 'ז', 'ח', 'ט', 'י'];
                        var userAnswerLetters = userAnswer.split(',');
                        var correctAnswerLetters = correctAnswer.split(',');

                        answersContent.innerHTML = '';

                        if (answerOptions && answerOptions.length > 0) {
                            for (var i = 0; i < answerOptions.length; i++) {
                                var option = answerOptions[i];
                                var hebrewLetter = option.letter;
                                var isUserSelected = userAnswerLetters.includes(hebrewLetter);
                                var isCorrect = option.is_correct;

                                var cssClass = '';

                                if(isCorrect) {
                                    cssClass += ' answer-correct';
                                }

                                if(isUserSelected && !isCorrect) {
                                    cssClass += ' answer-incorrect';
                                }

                                var answerOption = document.createElement('div');
                                answerOption.className = 'answer-option ' + cssClass;

                                var letterSpan = document.createElement('span');
                                letterSpan.className = 'answer-letter';
                                letterSpan.textContent = hebrewLetter + '.';

                                var contentSpan = document.createElement('span');
                                contentSpan.className = 'answer-text';
                                contentSpan.textContent = option.text || 'אפשרות ' + hebrewLetter;

                                if (isUserSelected) {
                                    var selectedBadge = document.createElement('span');
                                    selectedBadge.textContent = 'נבחר';
                                    selectedBadge.className = 'selected-badge';

                                    if (isCorrect) {
                                        selectedBadge.classList.add('correct-badge');
                                    } else {
                                        selectedBadge.classList.add('incorrect-badge');
                                    }

                                    answerOption.appendChild(selectedBadge);
                                }

                                answerOption.appendChild(letterSpan);
                                answerOption.appendChild(contentSpan);
                                answersContent.appendChild(answerOption);
                            }
                        } else {
                            var numOptions = Math.max(4, Math.max(
                                userAnswerLetters[0] !== '-' ? hebrewLetters.indexOf(userAnswerLetters[userAnswerLetters.length - 1]) + 1 : 0,
                                correctAnswerLetters[0] !== '-' ? hebrewLetters.indexOf(correctAnswerLetters[correctAnswerLetters.length - 1]) + 1 : 0
                            ));

                            numOptions = Math.max(numOptions, 4);

                            for (var i = 0; i < numOptions; i++) {
                                var hebrewLetter = hebrewLetters[i];
                                var isUserSelected = userAnswerLetters.includes(hebrewLetter);
                                var isCorrect = correctAnswerLetters.includes(hebrewLetter);

                                var cssClass = '';

                                if (isCorrect) {
                                    cssClass = 'answer-correct';
                                }

                                if (isUserSelected && !isCorrect) {
                                    cssClass = 'answer-incorrect';
                                }

                                var answerOption = document.createElement('div');
                                answerOption.className = 'answer-option ' + cssClass;

                                var letterSpan = document.createElement('span');
                                letterSpan.className = 'answer-letter';
                                letterSpan.textContent = hebrewLetter + '.';

                                var contentSpan = document.createElement('span');
                                contentSpan.className = 'answer-text';
                                contentSpan.textContent = 'אפשרות ' + hebrewLetter;

                                if (isUserSelected) {
                                    var selectedBadge = document.createElement('span');
                                    selectedBadge.textContent = 'נבחר';
                                    selectedBadge.className = 'selected-badge';

                                    if (isCorrect) {
                                        selectedBadge.classList.add('correct-badge');
                                    } else {
                                        selectedBadge.classList.add('incorrect-badge');
                                    }

                                    answerOption.appendChild(selectedBadge);
                                }

                                answerOption.appendChild(letterSpan);
                                answerOption.appendChild(contentSpan);
                                answersContent.appendChild(answerOption);
                            }

                            if (questionTitle) {
                                var tempDiv = document.createElement('div');
                                tempDiv.innerHTML = questionTitle;

                                var answerElements = [];
                                var foundAnswers = false;

                                var wpProQuizItems = tempDiv.querySelectorAll('.wpProQuiz_questionListItem');
                                if (wpProQuizItems.length > 0) {
                                    answerElements = wpProQuizItems;
                                    foundAnswers = true;
                                }

                                if (!foundAnswers) {
                                    var answerClassItems = tempDiv.querySelectorAll('[class*=\"answer\"], [class*=\"option\"], [class*=\"choice\"], .wpProQuiz_question_text + *');
                                    if (answerClassItems.length > 0) {
                                        answerElements = answerClassItems;
                                        foundAnswers = true;
                                    }
                                }

                                if (!foundAnswers) {
                                    var listItems = tempDiv.querySelectorAll('li');
                                    if (listItems.length > 0) {
                                        var answerLiItems = [];
                                        for (var i = 0; i < listItems.length; i++) {
                                            var text = listItems[i].textContent.trim();
                                            if (/^[א-י0-9]\\s*[\\.|\\)|\\:]\\s*/.test(text)) {
                                                answerLiItems.push(listItems[i]);
                                            }
                                        }

                                        if (answerLiItems.length > 0) {
                                            answerElements = answerLiItems;
                                            foundAnswers = true;
                                        } else if (listItems.length >= 2 && listItems.length <= 6) {
                                            answerElements = listItems;
                                            foundAnswers = true;
                                        }
                                    }
                                }

                                if (!foundAnswers) {
                                    var paragraphs = tempDiv.querySelectorAll('p');
                                    var possibleAnswerParagraphs = [];

                                    for (var i = 0; i < paragraphs.length; i++) {
                                        var text = paragraphs[i].textContent.trim();
                                        if (/^[א-י]\\s*[\\.|\\)|\\:]\\s*/.test(text)) {
                                            possibleAnswerParagraphs.push(paragraphs[i]);
                                        }
                                    }

                                    if (possibleAnswerParagraphs.length > 0) {
                                        answerElements = possibleAnswerParagraphs;
                                        foundAnswers = true;
                                    }
                                }

                                if (!foundAnswers) {
                                    var divs = tempDiv.querySelectorAll('div');
                                    var possibleAnswerDivs = [];

                                    for (var i = 0; i < divs.length; i++) {
                                        var text = divs[i].textContent.trim();
                                        if (/^[א-י]\\s*[\\.|\\)|\\:]\\s*/.test(text) && text.length < 200) {
                                            possibleAnswerDivs.push(divs[i]);
                                        }
                                    }

                                    if (possibleAnswerDivs.length > 0) {
                                        answerElements = possibleAnswerDivs;
                                        foundAnswers = true;
                                    }
                                }

                                if (answerElements.length > 0) {
                                    Array.from(answerElements).slice(0, numOptions).forEach(function(answerEl, index) {
                                        var answerText = answerEl.textContent.trim();

                                        answerText = answerText.replace(/^[א-י]\\s*[\\.|\\)|\\:]\\s*/, '');

                                        answerText = answerText.replace(/^[\\d]+[\\.\\)]\\s*/, '');

                                        answerText = answerText.replace(/\\s+/g, ' ').trim();

                                        if (answerText && index < answersContent.children.length) {
                                            if (answerText.length > 2) {
                                                answersContent.children[index].querySelector('.answer-text').textContent = answerText;
                                            }
                                        }
                                    });
                                }

                                for (var i = 0; i < answersContent.children.length; i++) {
                                    var hebrewLetter = hebrewLetters[i];
                                    var isCorrect = correctAnswerLetters.includes(hebrewLetter);
                                    var isUserSelected = userAnswerLetters.includes(hebrewLetter);

                                    if (isCorrect) {
                                        answersContent.children[i].classList.add('answer-correct');
                                    }

                                    if (isUserSelected && !isCorrect) {
                                        answersContent.children[i].classList.add('answer-incorrect');
                                    }
                                }
                            }
                        }

                        if (typeof jQuery !== 'undefined' && typeof jQuery(modal).modal === 'function') {
                            jQuery(modal).modal('show');
                        } else {
                            modal.style.display = 'block';
                        }
                    };

                    eye.addEventListener('click', eye._clickHandler);
                });

                document.querySelectorAll('#extendedSolutionModal .close').forEach(function(btn) {
                    btn.removeEventListener('click', btn._closeHandler);
                    btn._closeHandler = function() {
                        if (typeof jQuery !== 'undefined' && typeof jQuery(modal).modal === 'function') {
                            jQuery(modal).modal('hide');
                        } else {
                            modal.style.display = 'none';
                        }
                    };
                    btn.addEventListener('click', btn._closeHandler);
                });
            }

            initTooltips();
            initModal();
        })();
        </script>";

        wp_send_json_success($table_html . $init_script);
    } catch (Exception $e) {
        wp_send_json_error('Error loading table: ' . $e->getMessage());
    }
}
add_action('wp_ajax_load_quiz_table', 'ld_interactive_load_quiz_table');
add_action('wp_ajax_nopriv_load_quiz_table', 'ld_interactive_load_quiz_table');

function ld_interactive_register_rest_routes() {
    register_rest_route('ld-interactive/v1', '/course-quizzes/(?P<id>\d+)', array(
        'methods' => 'GET',
        'callback' => 'ld_interactive_get_course_quizzes',
        'permission_callback' => function() {
            return is_user_logged_in();
        }
    ));
}
add_action('rest_api_init', 'ld_interactive_register_rest_routes');

function ld_interactive_get_course_quizzes($request) {
    $course_id = $request['id'];

    if (!$course_id) {
        return new WP_Error('invalid_course', 'Invalid course ID', array('status' => 400));
    }

    $user_id = get_current_user_id();

    require_once LD_INTERACTIVE_TRAINING_PLUGIN_DIR . 'includes/class-ld-extender-data.php';
    $tags = $request->get_param('tags');
    if (!is_array($tags)) { $tags = []; }
    $type = $request->get_param('type');
    if (!is_string($type)) {
        $type = '';
    }
    $quizzes = LD_Extender_Data::get_course_quizzes($course_id, $user_id, $tags, $type, true);

    $page_handler = new LD_Page_Handler();
    foreach ($quizzes as &$quiz) {
        if ($type === 'true_false') {
            $quiz['url'] = add_query_arg([
                'quiz_id' => $quiz['id'],
                'type'    => 'yes_no',
            ], home_url('study-legislation/'));

            // if (isset($quiz['status']) && $quiz['status'] == 'completed') {
            //     $quiz['result_url'] = add_query_arg([
            //         'quiz_id'     => $quiz['id'],
            //         'quiz_action' => 'result',
            //     ], home_url('study-legislation/'));
            // }
        } else {
            $quiz['url'] = add_query_arg([
                'quiz_id' => $quiz['id'],
                'type'    => 'single_page',
            ], home_url('learndash-extender/'));

            $quiz['print_url'] = add_query_arg([
                'quiz_id' => $quiz['id'],
                'quiz_print' => true
            ], home_url('quiz-print/'));

            if (isset($quiz['status']['status']) && $quiz['status']['status'] == 'completed') {
                $quiz['result_url'] = add_query_arg([
                    'quiz_id'     => $quiz['id'],
                    'quiz_action' => 'result',
                ], home_url('learndash-extender/'));
            }
        }
    }

    return array(
        'quizzes' => $quizzes
    );
}

