jQuery(document).ready(function ($) {
    function initQuizTableTooltips() {
        function showTooltip($el) {
            $('.question-tooltip-portal').remove();

            const tooltipContent = $el.attr('data-tooltip-content') || '';
            const $tooltip = $('<div class="question-tooltip-portal"></div>');

            $tooltip.html(tooltipContent.replace(/\\n/g, '<br>'));
            $tooltip.css({
                position: 'absolute',
                background: '#fff',
                border: '2px solid #333',
                padding: '8px 12px',
                borderRadius: '4px',
                whiteSpace: 'pre-line',
                zIndex: 10000,
                maxWidth: $(window).width() <= 500 ? '95vw' : '350px',
                fontSize: '14px',
                boxShadow: '0 2px 8px rgba(0,0,0,0.18)'
            });

            const $arrow = $('<div></div>').css({
                position: 'absolute',
                left: '50%',
                bottom: '-8px',
                transform: 'translateX(-50%)',
                width: '0',
                height: '0',
                borderLeft: '8px solid transparent',
                borderRight: '8px solid transparent',
                borderTop: '8px solid #fff',
                filter: 'drop-shadow(0 1px 1px #333)'
            });

            $tooltip.append($arrow);
            $('body').append($tooltip);

            const rect = $el[0].getBoundingClientRect();
            const scrollY = $(window).scrollTop();
            const scrollX = $(window).scrollLeft();

            let left = rect.left + rect.width / 2 - $tooltip.outerWidth() / 2 + scrollX;
            left = Math.max(8, Math.min(left, $(window).width() - $tooltip.outerWidth() - 8));
            const top = rect.top + scrollY - $tooltip.outerHeight() - 12;

            $tooltip.css({
                left: left + 'px',
                top: top + 'px'
            });

            $el.data('tooltip-element', $tooltip);
        }

        function hideTooltip($el) {
            const $tooltip = $el.data('tooltip-element');
            if ($tooltip) {
                $tooltip.remove();
                $el.removeData('tooltip-element');
            }
        }

        $(document).off('mouseenter focus', '.question-tooltip');
        $(document).off('mouseleave blur', '.question-tooltip');

        $(document).on('mouseenter focus', '.question-tooltip', function () {
            showTooltip($(this));
        });

        $(document).on('mouseleave blur', '.question-tooltip', function () {
            hideTooltip($(this));
        });

        $(document).on('mouseenter', '.question-tooltip i', function () {
            showTooltip($(this).closest('.question-tooltip'));
        });

        $(document).on('mouseleave', '.question-tooltip i', function () {
            hideTooltip($(this).closest('.question-tooltip'));
        });
    }

    function initQuizTableModal() {
        const $modal = $('#extendedSolutionModal');
        const $modalContent = $('#extendedSolutionContent');
        const $questionContent = $('#questionAnswersContent .question-content');
        const $answersContent = $('#questionAnswersContent .answers-content');
        let $currentEyeIcon = null;

        $(document).off('click', '.eye_icon');
        $(document).on('click', '.eye_icon', function (e) {
            e.preventDefault();

            const $this = $(this);
            $currentEyeIcon = $this;
            const explanation = $this.attr('data-explanation') || '';
            const questionNumber = $this.attr('data-question-number') || '';
            const $questionRow = $this.closest('tr');

            if (questionNumber) {
                $('#extendedSolutionModalLabel').text('פתרון מורחב - שאלה ' + questionNumber);
            } else {
                $('#extendedSolutionModalLabel').text('פתרון מורחב');
            }

            $modalContent.html(explanation ? explanation.replace(/\\n/g, '<br>') : '<em>לא הוזן פתרון מורחב לשאלה זו.</em>');

            const questionTitle = $questionRow.find('.full-text').html() || '';
            const userAnswer = $questionRow.find('td:nth-child(4) p').text() || '';
            const correctAnswer = $questionRow.find('td:nth-child(5) p').text() || '';

            let answerOptions = [];
            try {
                const answerOptionsJson = $this.attr('data-answer-options') || '[]';
                answerOptions = JSON.parse(answerOptionsJson);
            } catch (error) {
                console.error('Failed to parse answer options:', error);
            }

            $questionContent.html(questionTitle);

            const hebrewLetters = ['א', 'ב', 'ג', 'ד', 'ה', 'ו', 'ז', 'ח', 'ט', 'י'];
            const userAnswerLetters = userAnswer.split(',').map(l => l.trim());
            const correctAnswerLetters = correctAnswer.split(',').map(l => l.trim());

            $answersContent.empty();

            if (answerOptions && answerOptions.length > 0) {
                answerOptions.forEach(function (option, index) {
                    const hebrewLetter = option.letter;
                    const isUserSelected = userAnswerLetters.includes(hebrewLetter);
                    const isCorrect = option.is_correct;

                    let cssClass = 'answer-option';
                    if (isCorrect) cssClass += ' answer-correct';
                    if (isUserSelected && !isCorrect) cssClass += ' answer-incorrect';

                    const $answerOption = $('<div></div>').addClass(cssClass);
                    const $letterSpan = $('<span class="answer-letter"></span>').text(hebrewLetter + '.');
                    const $contentSpan = $('<span class="answer-text"></span>').text(option.text || 'אפשרות ' + hebrewLetter);

                    if (isUserSelected) {
                        const badgeClass = isCorrect ? 'selected-badge correct-badge' : 'selected-badge incorrect-badge';
                        const $selectedBadge = $('<span></span>').addClass(badgeClass).text('נבחר');
                        $answerOption.append($selectedBadge);
                    }

                    $answerOption.append($letterSpan).append($contentSpan);
                    $answersContent.append($answerOption);
                });
            } else {
                let numOptions = Math.max(4,
                    userAnswerLetters[0] !== '-' ? hebrewLetters.indexOf(userAnswerLetters[userAnswerLetters.length - 1]) + 1 : 0,
                    correctAnswerLetters[0] !== '-' ? hebrewLetters.indexOf(correctAnswerLetters[correctAnswerLetters.length - 1]) + 1 : 0
                );

                for (let i = 0; i < numOptions; i++) {
                    const hebrewLetter = hebrewLetters[i];
                    const isUserSelected = userAnswerLetters.includes(hebrewLetter);
                    const isCorrect = correctAnswerLetters.includes(hebrewLetter);

                    let cssClass = 'answer-option';
                    if (isCorrect) cssClass += ' answer-correct';
                    if (isUserSelected && !isCorrect) cssClass += ' answer-incorrect';

                    const $answerOption = $('<div></div>').addClass(cssClass);
                    const $letterSpan = $('<span class="answer-letter"></span>').text(hebrewLetter + '.');
                    const $contentSpan = $('<span class="answer-text"></span>').text('אפשרות ' + hebrewLetter);

                    if (isUserSelected) {
                        const badgeClass = isCorrect ? 'selected-badge correct-badge' : 'selected-badge incorrect-badge';
                        const $selectedBadge = $('<span></span>').addClass(badgeClass).text('נבחר');
                        $answerOption.append($selectedBadge);
                    }

                    $answerOption.append($letterSpan).append($contentSpan);
                    $answersContent.append($answerOption);
                }

                if (questionTitle) {
                    const $tempDiv = $('<div></div>').html(questionTitle);
                    let answerElements = [];

                    const $wpProQuizItems = $tempDiv.find('.wpProQuiz_questionListItem');
                    if ($wpProQuizItems.length > 0) {
                        answerElements = $wpProQuizItems.toArray();
                    } else {
                        const $answerClassItems = $tempDiv.find('[class*="answer"], [class*="option"], [class*="choice"], .wpProQuiz_question_text + *');
                        if ($answerClassItems.length > 0) {
                            answerElements = $answerClassItems.toArray();
                        } else {
                            const $listItems = $tempDiv.find('li');
                            const answerLiItems = $listItems.filter(function () {
                                const text = $(this).text().trim();
                                return /^[א-י0-9]\s*[\\.\\)\\:]\s*/.test(text);
                            }).toArray();

                            if (answerLiItems.length > 0) {
                                answerElements = answerLiItems;
                            } else if ($listItems.length >= 2 && $listItems.length <= 6) {
                                answerElements = $listItems.toArray();
                            }
                        }
                    }

                    if (answerElements.length > 0) {
                        answerElements.slice(0, numOptions).forEach(function (answerEl, index) {
                            let answerText = $(answerEl).text().trim();
                            answerText = answerText.replace(/^[א-י]\s*[\\.\\)\\:]\s*/, '');
                            answerText = answerText.replace(/^[\d]+[\\.\\)]\s*/, '');
                            answerText = answerText.replace(/\s+/g, ' ').trim();

                            if (answerText && index < $answersContent.children().length && answerText.length > 2) {
                                $answersContent.children().eq(index).find('.answer-text').text(answerText);
                            }
                        });
                    }
                }
            }

            const $allEyeIcons = $('.quiz-results-table tbody tr:visible .eye_icon');
            const currentIndex = $allEyeIcons.index($this);

            if (currentIndex > 0) {
                $('#extendedSolutionPrevBtn').show();
            } else {
                $('#extendedSolutionPrevBtn').hide();
            }

            if (currentIndex !== -1 && currentIndex < $allEyeIcons.length - 1) {
                $('#extendedSolutionNextBtn').show();
            } else {
                $('#extendedSolutionNextBtn').hide();
            }

            $modal.modal('show');
        });

        $(document).off('click', '#extendedSolutionPrevBtn');
        $(document).on('click', '#extendedSolutionPrevBtn', function () {
            if ($currentEyeIcon) {
                const $allEyeIcons = $('.quiz-results-table tbody tr:visible .eye_icon');
                const currentIndex = $allEyeIcons.index($currentEyeIcon);
                if (currentIndex > 0) {
                    $allEyeIcons.eq(currentIndex - 1).trigger('click');
                }
            }
        });

        $(document).off('click', '#extendedSolutionNextBtn');
        $(document).on('click', '#extendedSolutionNextBtn', function () {
            if ($currentEyeIcon) {
                const $allEyeIcons = $('.quiz-results-table tbody tr:visible .eye_icon');
                const currentIndex = $allEyeIcons.index($currentEyeIcon);
                if (currentIndex !== -1 && currentIndex < $allEyeIcons.length - 1) {
                    $allEyeIcons.eq(currentIndex + 1).trigger('click');
                }
            }
        });

        $(document).off('click', '#extendedSolutionModal .close');
        $(document).on('click', '#extendedSolutionModal .close', function () {
            $modal.modal('hide');
        });
    }

    initQuizTableTooltips();
    initQuizTableModal();

    $(document).on('quiz-table-loaded', function () {
        initQuizTableTooltips();
        initQuizTableModal();
    });
});
