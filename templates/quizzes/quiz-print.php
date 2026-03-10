<?php
if (!defined('ABSPATH')) {
    exit;
}

$quiz_id = isset($_GET['quiz_id']) ? intval($_GET['quiz_id']) : 0;

if (!$quiz_id) {
    wp_die('Quiz ID is required');
}

$quiz_post = get_post($quiz_id);
if (!$quiz_post || $quiz_post->post_type !== 'sfwd-quiz') {
    wp_die('Invalid quiz');
}

$user_id = get_current_user_id();
$site_logo = get_custom_logo();
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?> dir="rtl">
<head>
    <meta charset="<?php bloginfo('charset'); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo esc_html($quiz_post->post_title); ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=David+Libre:wght@400;500;700&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: "David Libre", serif;
            font-optical-sizing: auto;
            font-style: normal;
            direction: rtl;
            background: #fff;
            color: #000;
            line-height: 1.6;
            letter-spacing: -1px;
        }

        .print-container {
            max-width: 310mm;
            margin: 0 auto;
            padding: 20mm;
            background: #fff;
            width: 100%;
            border-collapse: collapse;
        }

        .header-content {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding-bottom: 10px;
            border-bottom: 2px solid #000;
        }

        .header-content img {
            max-width: 125px;
            height: auto;
        }

        .header-content h1 {
            font-size: 18px;
            margin: 0;
            font-weight: 700;
            text-align: right;
        }

        .print-footer td {
            padding: 0;
            border: none;
        }

        .footer-content {
            margin-top: 50px;
            padding-top: 15px;
            border-top: 2px solid #000;
            text-align: center;
            font-size: 12px;
        }

        tbody td {
            padding: 0;
            border: none;
        }

        .question-item {
            display: block;
            width: 100%;
            break-inside: avoid;
            page-break-inside: avoid;
        }

        .question-wrapper {
            display: flex;
            width: 100%;
            gap: 15px;
            break-inside: avoid;
            page-break-inside: avoid;
        }

        .question-icon {
            display: flex;
            flex-direction: row;
            justify-content: center;
            width: 10%;
            flex-shrink: 0;
            text-align: left;
        }

        .question-icon img {
            width: 25px;
            height: 25px;
            margin-bottom: 10px;
            display: block;
            margin-right: auto;
            border: 1px solid #0c0c0cff;
        }

        .question-content {
            width: 90%;
            flex-grow: 1;
            direction: rtl;
        }

        .question-header {
            font-size: 18px;
            font-weight: 400;
            margin-bottom: 15px;
            line-height: 1.3;
            break-inside: avoid;
            page-break-inside: avoid;
        }

        .answer-options {
            display: block;
            break-inside: avoid;
            page-break-inside: avoid;
        }

        .answer-option {
            font-size: 18px;
            line-height: 1.3;
            padding: 4px 0;
            font-weight: 400;
            break-inside: avoid;
            page-break-inside: avoid;
            display: block;
        }

        .hebrew-letter {
            font-size: 18px;
            font-weight: 700;
            margin-left: 5px;
        }

        .answer-option:before {
            display: none;
        }

        .loading-message {
            text-align: center;
            padding: 50px;
            font-size: 18px;
        }

        @media print {
            @page {
                size: A4;
                margin: 0;
            }

            body {
                background: #fff;
                padding: 0;
                margin: 15px;
            }

            .print-container {
                max-width: 100%;
                padding: 0;
                margin: 0;
                width: 100%;
            }

            .no-print {
                display: none !important;
            }

             .answer-option {
                break-inside: avoid;
                page-break-inside: avoid;
            }

            .question-item {
                break-inside: avoid;
                page-break-inside: avoid;
            } 

            .header-content {
                padding-bottom: 10px;
                border-bottom: 2px solid #000;
            }
            tbody td {
                padding: 0 15px;
            }
        }

        @media screen {
            .footer-content {
                margin-top: 50px;
                padding-top: 15px;
                border-top: 2px solid #000;
                text-align: center;
                font-size: 12px;
            }
        }

        .print-footer {
            text-align: center;
            font-size: 14px;
        }

        .print-footer p {
            margin: 5px 0;
        }

        .print-footer .version {
            font-size: 12px;
            color: #666;
        }

        .print-controls {
            position: fixed;
            bottom: 30px;
            left: 30px;
            z-index: 1000;
            background: #007bff;
            padding: 0;
            border: none;
            border-radius: 50%;
            box-shadow: 0 4px 15px rgba(0,123,255,0.4);
            width: 60px;
            height: 60px;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s ease;
        }

        .print-controls:hover {
            transform: scale(1.1);
            box-shadow: 0 6px 20px rgba(0,123,255,0.6);
        }

        .print-btn {
            background: transparent;
            color: #fff;
            border: none;
            padding: 0;
            font-size: 24px;
            cursor: pointer;
            width: 100%;
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .print-btn:hover {
            background: transparent;
        }

        .footer-bottom {
            display: flex;
            justify-content: center;
            align-items: center;
            flex-direction: row;
            gap: 15px;
            margin-bottom: 10px;
        }
    </style>
</head>
<body>
    <!-- <div class="print-controls no-print">
        <button class="print-btn" onclick="window.print()" title="הדפס">
            <i class="fa fa-print"></i>
        </button>
    </div> -->

    <table class="print-container">
        <thead class="print-header">
            <tr>
                <td>
                    <div class="header-content">
                        <h1 id="quiz-title"><?php echo esc_html($quiz_post->post_title); ?></h1>
                        <img src="<?php 
                        if (has_custom_logo()): 
                            $custom_logo_id = get_theme_mod('custom_logo');
                            $logo = wp_get_attachment_image_src($custom_logo_id, 'full');
                            echo esc_url($logo[0]);
                        else:
                            echo LD_INTERACTIVE_TRAINING_PLUGIN_URL . 'assets/img/hameamenet_new_logo.png';
                        endif;
                        ?>" alt="<?php bloginfo('name'); ?>">
                    </div>
                </td>
            </tr>
        </thead>

        <tbody>
            <tr>
                <td>
                    <div id="questions-container">
                        <div class="loading-message">טוען שאלות...</div>
                    </div>
                </td>
            </tr>
        </tbody>

        <tfoot class="print-footer">
            <tr>
                <td>
                    <div class="footer-content">
                        <p><strong>הזינו את התשובות לקבלת פתרונות נרחבים ודוח ביצועים</strong></p>
                        <div class="footer-bottom">
                            <p class="version">גרסה: 1.<?php echo $user_id; ?></p>
                            <p>כל הזכויות שמורות למאמנת</p>
                        </div>
                    </div>
                </td>
            </tr>
        </tfoot>
    </table>

<script>
(function() {
    const quizId = <?php echo $quiz_id; ?>;
    const apiUrl = '<?php echo esc_url(rest_url('ld-interactive/v1/quiz-questions/' . $quiz_id)); ?>';
    const nonce = '<?php echo wp_create_nonce('wp_rest'); ?>';
    const stampIcon = '<?php echo LD_INTERACTIVE_TRAINING_PLUGIN_URL; ?>assets/img/stamp_icon.svg';
    const rouletteIcon = '<?php echo LD_INTERACTIVE_TRAINING_PLUGIN_URL; ?>assets/img/diceroll_icon.svg';
    const hebrewLetters = ['א', 'ב', 'ג', 'ד', 'ה', 'ו', 'ז', 'ח', 'ט', 'י', 'כ', 'ל', 'מ', 'נ', 'ס', 'ע', 'פ', 'צ', 'ק', 'ר', 'ש', 'ת'];
    const breakWords = ['מה הדין?'];

    fetch(apiUrl, {
        method: 'GET',
        headers: {
            'X-WP-Nonce': nonce,
            'Content-Type': 'application/json'
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success && data.questions) {
            renderQuestions(data.questions);
            setTimeout(() => {
                window.print();
            }, 300);
        } else {
            showError('לא נמצאו שאלות לחבילה זו.');
        }
    })
    .catch(error => {
        console.error('Error loading questions:', error);
        showError('אירעה שגיאה בטעינת השאלות.');
    });

    function renderQuestions(questions) {
        const container = document.getElementById('questions-container');
        container.innerHTML = '';

        questions.forEach((question, index) => {
            const questionDiv = document.createElement('div');
            questionDiv.className = 'question-item';
            const br = document.createElement('br');
            questionDiv.appendChild(br);

            const wrapperDiv = document.createElement('div');
            wrapperDiv.className = 'question-wrapper';

            const iconDiv = document.createElement('div');
            iconDiv.className = 'question-icon';
            iconDiv.innerHTML = `<img src="${stampIcon}" alt=""><img src="${rouletteIcon}" alt="">`;

            const contentDiv = document.createElement('div');
            contentDiv.className = 'question-content';

            const questionHeader = document.createElement('div');
            questionHeader.className = 'question-header';

            const tempDiv = document.createElement('div');
            tempDiv.innerHTML = question.content || question.title;
            let cleanQuestionText = tempDiv.textContent || tempDiv.innerText;

            cleanQuestionText = cleanQuestionText.replace(/\n+/g, '\n').replace(/(<br\s*\/?>\s*){2,}/gi, '<br>');

            let appliedBreak = false;
            breakWords.forEach(word => {
                if (!appliedBreak && cleanQuestionText.includes(word)) {
                    const checkRegex = new RegExp(`(<br>|\\n)\\s*${word}`);
                    if (!checkRegex.test(cleanQuestionText)) {
                        cleanQuestionText = cleanQuestionText.replace(word, `\n${word}`);
                    }
                    appliedBreak = true;
                }
            });

            questionHeader.innerHTML = `<span class="hebrew-letter">${index + 1}. </span>${cleanQuestionText.replace(/\n/g, '<br>')}`;

            contentDiv.appendChild(questionHeader);

            if (question.options && Array.isArray(question.options)) {
                const optionsDiv = document.createElement('div');
                optionsDiv.className = 'answer-options';

                question.options.forEach((option, optIndex) => {
                    const answerDiv = document.createElement('div');
                    answerDiv.className = 'answer-option';

                    const optText = option.text || option;

                    const tempOption = document.createElement('div');
                    tempOption.innerHTML = optText;
                    const cleanText = tempOption.textContent || tempOption.innerText;
                    const hebrewLetter = hebrewLetters[optIndex] || (optIndex + 1);

                    const letterSpan = document.createElement('span');
                    letterSpan.className = 'hebrew-letter';
                    letterSpan.textContent = `${hebrewLetter}.`;

                    answerDiv.appendChild(letterSpan);
                    answerDiv.appendChild(document.createTextNode(` ${cleanText}`));
                    optionsDiv.appendChild(answerDiv);
                });

                contentDiv.appendChild(optionsDiv);
            }

            wrapperDiv.appendChild(contentDiv);
            wrapperDiv.appendChild(iconDiv);
            questionDiv.appendChild(wrapperDiv);
            container.appendChild(questionDiv);
        });
    }

    function showError(message) {
        const container = document.getElementById('questions-container');
        container.innerHTML = `<div class="loading-message">${message}</div>`;
    }
})();
</script>
</body>
</html>