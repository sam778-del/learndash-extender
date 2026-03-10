console.log('=== LD QUESTION TIME LIMIT SCRIPT STARTING ===');
alert('SCRIPT LOADED - CHECK 1');

jQuery(document).ready(function ($) {
    console.log('=== JQUERY READY FIRED ===');
    alert('JQUERY READY - CHECK 2');

    console.log('Builder elements found:', $('.ld__builder').length);
    console.log('Question elements found:', $('.ld__builder--child.-question').length);

    if ($('.ld__builder').length) {
        alert('BUILDER FOUND! Questions: ' + $('.ld__builder--child.-question').length);
    } else {
        alert('NO BUILDER FOUND ON THIS PAGE');
    }

    var questionTimeLimit = {

        init: function () {
            console.log('=== INIT FUNCTION CALLED ===');
            alert('INIT FUNCTION - CHECK 3');

            if ($('.ld__builder').length) {
                console.log('Initializing builder mode');
                alert('STARTING BUILDER INJECTION');
                this.initBuilderInjector();
                this.bindBuilderSaveButton();
            } else {
                console.log('No builder found, skipping injection');
            }
        },

        initBuilderInjector: function () {
            var self = this;
            console.log('=== INJECTOR STARTED ===');
            alert('INJECTOR FUNCTION RUNNING');

            self.injectInputs();

            var targetNode = document.querySelector('.ld__builder');
            if (targetNode) {
                console.log('MutationObserver attached');
                var observer = new MutationObserver(function (mutations) {
                    console.log('DOM changed, re-injecting');
                    self.injectInputs();
                });
                observer.observe(targetNode, { childList: true, subtree: true });
            }
        },

        injectInputs: function () {
            console.log('=== INJECT INPUTS CALLED ===');
            var self = this;
            var questionsFound = 0;
            var questionsInjected = 0;
            var questionsSkipped = 0;

            $('.ld__builder--child.-question').each(function (index) {
                questionsFound++;
                console.log('Processing question #' + (index + 1));

                var $row = $(this);

                if ($row.find('.ld-q-time-limit-wrapper').length > 0) {
                    console.log('Question #' + (index + 1) + ' already has wrapper, skipping');
                    questionsSkipped++;
                    return;
                }

                var $handle = $row.find('.ld-node-header__drag-handle span[data-rbd-drag-handle-draggable-id]');
                console.log('Handle found for question #' + (index + 1) + ':', $handle.length);

                var questionData = {};

                if ($handle.length) {
                    try {
                        var jsonData = $handle.attr('data-rbd-drag-handle-draggable-id');
                        console.log('Raw JSON for question #' + (index + 1) + ':', jsonData);
                        questionData = JSON.parse(jsonData);
                        console.log('Parsed data:', questionData);
                    } catch (e) {
                        console.error('JSON parse error for question #' + (index + 1) + ':', e);
                    }
                }

                var qID = questionData.ID;
                var currentLimit = questionData.question_time_limit || 0;

                console.log('Question ID:', qID, 'Current limit:', currentLimit);

                if (!qID) {
                    console.warn('No ID found for question #' + (index + 1));
                    return;
                }

                var html = '<div class="ld-q-time-limit-wrapper" style="display: flex; align-items: center; margin: 0 10px; background: yellow; padding: 10px;">' +
                    '<label style="margin-right: 5px; font-size: 11px; font-weight: 600;">TIME:</label>' +
                    '<input type="number" class="ld-question-time-limit-input" id="ld_time_limit_' + qID + '" ' +
                    'data-question-id="' + qID + '" value="' + currentLimit + '" placeholder="Sec" min="0" ' +
                    'style="width: 60px; height: 30px; padding: 5px; font-size: 12px; border-radius: 4px; border: 2px solid red;">' +
                    '<button type="button" class="button button-small ld-time-limit-save-btn" data-question-id="' + qID + '" ' +
                    'style="margin-left: 5px; height: 30px; line-height: 28px; background: green; color: white;">SAVE</button>' +
                    '<span class="ld-save-status" style="margin-left:5px; font-size:10px; color:green; display:none;">Saved!</span>' +
                    '</div>';

                var $actions = $row.find('.ld-node-header__quiz-actions');
                console.log('Actions container found:', $actions.length);

                if ($actions.length) {
                    $actions.append(html);
                    questionsInjected++;
                    console.log('✓ INJECTED wrapper for question ID:', qID);
                } else {
                    console.log('Trying alternative selector for question #' + (index + 1));
                    var $header = $row.find('.ld-node-header');
                    if ($header.length) {
                        $header.append(html);
                        questionsInjected++;
                        console.log('✓ INJECTED to header for question ID:', qID);
                    } else {
                        console.error('✗ NO CONTAINER found for question #' + (index + 1));
                    }
                }
            });

            console.log('=== INJECTION SUMMARY ===');
            console.log('Found:', questionsFound, 'Injected:', questionsInjected, 'Skipped:', questionsSkipped);

            if (questionsFound > 0) {
                alert('INJECTION COMPLETE!\nFound: ' + questionsFound + '\nInjected: ' + questionsInjected + '\nSkipped: ' + questionsSkipped);
            } else {
                alert('NO QUESTIONS FOUND!');
            }
        },

        bindBuilderSaveButton: function () {
            console.log('=== BINDING SAVE BUTTONS ===');

            $(document).on('click', '.ld-time-limit-save-btn', function (e) {
                e.preventDefault();
                console.log('SAVE BUTTON CLICKED!');
                alert('SAVE BUTTON CLICKED!');

                var $btn = $(this);
                var qID = $btn.data('question-id');
                var $input = $('#ld_time_limit_' + qID);
                var limitVal = $input.val();
                var $status = $btn.next('.ld-save-status');

                console.log('Saving - Question ID:', qID, 'Limit:', limitVal);

                $btn.prop('disabled', true).text('...');

                $.ajax({
                    url: ld_time_limit_vars.ajax_url,
                    type: 'POST',
                    data: {
                        action: 'ld_save_single_question_time_limit',
                        nonce: ld_time_limit_vars.nonce,
                        question_id: qID,
                        time_limit: limitVal
                    },
                    success: function (res) {
                        console.log('AJAX Response:', res);
                        $btn.prop('disabled', false).text('SAVE');

                        if (res.success) {
                            console.log('✓ Save successful');
                            alert('SAVED SUCCESSFULLY!');
                            $status.text('Saved!').fadeIn().delay(2000).fadeOut();
                        } else {
                            console.error('✗ Save failed:', res.data);
                            alert('ERROR: ' + res.data);
                        }
                    },
                    error: function (xhr, status, error) {
                        console.error('AJAX Error:', status, error);
                        console.error('Response:', xhr.responseText);
                        $btn.prop('disabled', false).text('SAVE');
                        alert('SERVER ERROR: ' + error);
                    }
                });
            });

            console.log('Save button handler bound');
        }
    };

    questionTimeLimit.init();
});

console.log('=== SCRIPT FILE FINISHED LOADING ===');