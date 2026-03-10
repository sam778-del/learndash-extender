<?php

class LD_Question_Time_Limit {
    
    public function __construct() {
        add_action('admin_footer', array($this, 'inject_inline_script'), 999);
        add_action('wp_ajax_ld_save_single_question_time_limit', array($this, 'ajax_save_time_limit'));
        add_action('wp_ajax_ld_get_question_time_limit', array($this, 'ajax_get_time_limit'));
        add_filter('learndash_quiz_builder_question_data', array($this, 'add_time_limit_to_builder_data'), 10, 2);
    }

    public function add_time_limit_to_builder_data($data, $post) {
        $data['question_time_limit'] = get_post_meta($post->ID, '_time_per_question_seconds', true);
        return $data;
    }

    public function ajax_save_time_limit() {
        check_ajax_referer('ld_time_limit_nonce', 'nonce');

        if (!current_user_can('edit_posts')) {
            wp_send_json_error('Permission denied');
        }

        $question_id = intval($_POST['question_id']);
        $time_limit  = floatval($_POST['time_limit']);

        if ($question_id > 0) {
            update_post_meta($question_id, '_time_per_question_seconds', $time_limit);
            wp_send_json_success(array('message' => 'Saved!', 'limit' => $time_limit));
        }

        wp_send_json_error('Invalid ID');
    }

    public function ajax_get_time_limit() {
        check_ajax_referer('ld_time_limit_nonce', 'nonce');

        if (!current_user_can('edit_posts')) {
            wp_send_json_error('Permission denied');
        }

        $question_id = intval($_POST['question_id']);

        if ($question_id > 0) {
            $time_limit = get_post_meta($question_id, '_time_per_question_seconds', true);
            wp_send_json_success(array('limit' => $time_limit));
        }

        wp_send_json_error('Invalid ID');
    }

    public function inject_inline_script() {
        $screen = get_current_screen();
        
        if (!$screen || $screen->post_type !== 'sfwd-quiz') {
            return;
        }
        
        $ajax_url = admin_url('admin-ajax.php');
        $nonce = wp_create_nonce('ld_time_limit_nonce');
        
        ?>
        <style>
        .ld-q-time-limit-wrapper {
            display: inline-flex;
            align-items: center;
            margin: 0 10px;
            background: #ffffff;
            padding: 6px 12px;
            border-radius: 6px;
            border: 1px solid #dcdcde;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
            gap: 8px;
        }
        .ld-q-time-limit-wrapper label {
            font-size: 12px;
            font-weight: 500;
            color: #1d2327;
            white-space: nowrap;
        }
        .ld-time-limit-input-container {
            position: relative;
            display: inline-flex;
            align-items: center;
        }
        .ld-question-time-limit-input {
            width: 70px;
            height: 32px;
            padding: 0 28px 0 10px;
            font-size: 13px;
            border-radius: 4px;
            border: 1px solid #8c8f94;
            background: #fff;
            transition: all 0.2s ease;
            font-weight: 500;
            color: #1d2327;
        }
        .ld-question-time-limit-input:focus {
            border-color: #2271b1;
            outline: none;
            box-shadow: 0 0 0 1px #2271b1;
        }
        .ld-question-time-limit-input:disabled {
            background: #f6f7f7;
            cursor: not-allowed;
            opacity: 0.6;
        }
        .ld-input-suffix {
            position: absolute;
            right: 10px;
            font-size: 11px;
            color: #757575;
            font-weight: 500;
            pointer-events: none;
        }
        .ld-time-limit-save-btn {
            height: 32px;
            padding: 0 16px;
            font-size: 13px;
            font-weight: 500;
            line-height: 30px;
            background: #2271b1;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            transition: all 0.2s ease;
            white-space: nowrap;
        }
        .ld-time-limit-save-btn:hover {
            background: #135e96;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }
        .ld-time-limit-save-btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }
        .ld-save-status {
            font-size: 12px;
            color: #00a32a;
            font-weight: 600;
            white-space: nowrap;
        }
        
        /* Loader Styles */
        .ld-input-loader {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: 18px;
            height: 18px;
            pointer-events: none;
        }
        .ld-input-loader::after {
            content: "";
            display: block;
            width: 18px;
            height: 18px;
            border-radius: 50%;
            border: 2px solid #f3f3f3;
            border-top-color: #2271b1;
            animation: ld-spin 0.8s linear infinite;
        }
        @keyframes ld-spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        .ld-time-limit-input-container.loading .ld-question-time-limit-input {
            color: transparent;
        }
        .ld-time-limit-input-container.loading .ld-input-suffix {
            display: none;
        }
        </style>
        
        <script>
        (function($) {
            
            var LD_TimeLimitManager = {
                ajax_url: '<?php echo $ajax_url; ?>',
                nonce: '<?php echo $nonce; ?>',
                
                init: function() {
                    var self = this;
                    
                    setTimeout(function() {
                        self.injectInputs();
                        self.setupObserver();
                        self.bindSaveButtons();
                    }, 500);
                },
                
                injectInputs: function() {
                    var self = this;
                    
                    $('.ld__builder--parent.ld__builder--question').each(function() {
                        var $question = $(this);
                        
                        if ($question.find('.ld-q-time-limit-wrapper').length > 0) {
                            return;
                        }
                        
                        var $dragHandle = $question.find('.ld-node-header__drag-handle span[data-rbd-drag-handle-draggable-id]').first();
                        
                        if (!$dragHandle.length) {
                            return;
                        }
                        
                        var jsonData = $dragHandle.attr('data-rbd-drag-handle-draggable-id');
                        var questionData = {};
                        
                        try {
                            questionData = JSON.parse(jsonData);
                        } catch(e) {
                            return;
                        }
                        
                        var qID = questionData.ID;
                        
                        if (!qID) {
                            return;
                        }
                        
                        var html = '<div class="ld-q-time-limit-wrapper">' +
                            '<label>Time Limit:</label>' +
                            '<div class="ld-time-limit-input-container loading" id="ld_container_' + qID + '">' +
                            '<div class="ld-input-loader"></div>' +
                            '<input type="number" class="ld-question-time-limit-input" ' +
                            'id="ld_time_limit_' + qID + '" data-question-id="' + qID + '" ' +
                            'value="" placeholder="0" min="0" step="0.1" disabled>' +
                            '<span class="ld-input-suffix">Min</span>' +
                            '</div>' +
                            '<button type="button" class="ld-time-limit-save-btn" ' +
                            'data-question-id="' + qID + '" disabled>Save</button>' +
                            '<span class="ld-save-status" style="display:none;">✓ Saved</span>' +
                            '</div>';
                        
                        var $actions = $question.find('.ld__builder--question-settings').first();
                        
                        if ($actions.length) {
                            $actions.append(html);
                            self.fetchCurrentLimit(qID);
                        }
                    });
                },
                
                fetchCurrentLimit: function(qID) {
                    var self = this;
                    var $container = $('#ld_container_' + qID);
                    var $input = $('#ld_time_limit_' + qID);
                    var $btn = $('.ld-time-limit-save-btn[data-question-id="' + qID + '"]');
                    
                    $.ajax({
                        url: self.ajax_url,
                        type: 'POST',
                        data: {
                            action: 'ld_get_question_time_limit',
                            nonce: self.nonce,
                            question_id: qID
                        },
                        success: function(res) {
                            $container.removeClass('loading');
                            $container.find('.ld-input-loader').remove();
                            
                            if (res.success) {
                                var limit = res.data.limit || 0;
                                $input.val(limit).prop('disabled', false);
                                $btn.prop('disabled', false);
                            } else {
                                $input.val(0).prop('disabled', false);
                                $btn.prop('disabled', false);
                            }
                        },
                        error: function() {
                            $container.removeClass('loading');
                            $container.find('.ld-input-loader').remove();
                            $input.val(0).prop('disabled', false);
                            $btn.prop('disabled', false);
                        }
                    });
                },
                
                setupObserver: function() {
                    var self = this;
                    var targetNode = document.querySelector('.ld__builder');
                    
                    if (targetNode) {
                        var observer = new MutationObserver(function(mutations) {
                            self.injectInputs();
                        });
                        observer.observe(targetNode, { childList: true, subtree: true });
                    }
                },
                
                bindSaveButtons: function() {
                    var self = this;
                    
                    $(document).on('click', '.ld-time-limit-save-btn', function(e) {
                        e.preventDefault();
                        
                        var $btn = $(this);
                        var qID = $btn.data('question-id');
                        var $input = $('#ld_time_limit_' + qID);
                        var limitVal = $input.val();
                        var $status = $btn.next('.ld-save-status');
                        
                        $btn.prop('disabled', true).text('Saving...');
                        
                        $.ajax({
                            url: self.ajax_url,
                            type: 'POST',
                            data: {
                                action: 'ld_save_single_question_time_limit',
                                nonce: self.nonce,
                                question_id: qID,
                                time_limit: limitVal
                            },
                            success: function(res) {
                                $btn.prop('disabled', false).text('Save');
                                
                                if (res.success) {
                                    $status.fadeIn().delay(2000).fadeOut();
                                }
                            },
                            error: function() {
                                $btn.prop('disabled', false).text('Save');
                            }
                        });
                    });
                }
            };
            
            if (document.readyState === 'loading') {
                $(document).ready(function() {
                    LD_TimeLimitManager.init();
                });
            } else {
                LD_TimeLimitManager.init();
            }
            
        })(jQuery);
        </script>
        <?php
    }
}