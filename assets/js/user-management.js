jQuery(document).ready(function ($) {
    var currentPage = 1;
    var currentSearch = '';
    var currentUserId = 0;

    function loadUsers(search, page) {
        currentSearch = search || '';
        currentPage = page || 1;

        console.log('LD User Management: Loading users with search:', currentSearch, 'page:', currentPage);

        var apiUrl = ldUserManagement.root + 'ld-user-management/v1/users';
        var params = {
            search: currentSearch,
            page: currentPage
        };

        $('#user-list-tbody').html('<tr><td colspan="4" class="no-users-message"><div class="ld-loading-container"><div class="ld-loading-spinner"></div>Loading...</div></td></tr>');

        $.ajax({
            url: apiUrl,
            method: 'GET',
            data: params,
            beforeSend: function (xhr) {
                xhr.setRequestHeader('X-WP-Nonce', ldUserManagement.nonce);
            },
            success: function (response) {
                console.log('LD User Management: REST response:', response);
                if (response.success) {
                    $('#user-list-tbody').html(response.data.html);
                    $('#user-pagination').html(response.data.pagination);
                } else {
                    console.error('LD User Management: Server error:', response.data);
                    $('#user-list-tbody').html('<tr><td colspan="4" class="no-users-message">Error: ' + (response.data || 'Unknown error') + '</td></tr>');
                }
            },
            error: function (xhr, status, error) {
                console.error('LD User Management: REST error:', status, error);
                console.error('LD User Management: Response text:', xhr.responseText);
                var errorMessage = 'Error loading users. Please check console for details.';
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    errorMessage = 'Error: ' + xhr.responseJSON.message;
                }
                $('#user-list-tbody').html('<tr><td colspan="4" class="no-users-message">' + errorMessage + '</td></tr>');
            }
        });
    }

    function loadUserQuizzes(userId, quizType) {
        currentUserId = userId;
        var type = quizType || 'summary';

        var apiUrl = ldUserManagement.root + 'ld-user-management/v1/user/' + userId + '/quizzes';

        $('#modal-user-name').html('');
        $('#modal-user-email').html('');
        $('#modal-quiz-list').html('<div class="ld-loading-container"><div class="ld-loading-spinner"></div><span class="ld-loading-text">Loading quiz data...</span></div>');
        $('#user-modal').show();

        // Ensure UI tab matches the currently loading type
        $('.ld-quiz-tab-links a').each(function () {
            var tabParent = $(this).parent('li');
            if ($(this).data('quiz-type') === type) {
                tabParent.addClass('active');
            } else {
                tabParent.removeClass('active');
            }
        });

        $.ajax({
            url: apiUrl,
            method: 'GET',
            data: { quiz_type: type },
            beforeSend: function (xhr) {
                xhr.setRequestHeader('X-WP-Nonce', ldUserManagement.nonce);
            },
            success: function (response) {
                console.log('LD User Management: Quiz REST response:', response);
                if (response.success) {
                    $('#modal-user-name').html(response.data.user_name);
                    $('#modal-user-email').html(response.data.user_email);
                    $('#modal-quiz-list').html(response.data.html);
                } else {
                    console.error('LD User Management: Quiz server error:', response.data);
                    $('#modal-quiz-list').html('<p>Error: ' + (response.data || 'Unknown error') + '</p>');
                }
            },
            error: function (xhr, status, error) {
                console.error('LD User Management: Quiz REST error:', status, error);
                console.error('LD User Management: Quiz response text:', xhr.responseText);
                var errorMessage = 'Error loading quiz data. Please check console for details.';
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    errorMessage = 'Error: ' + xhr.responseJSON.message;
                }
                $('#modal-quiz-list').html('<p>' + errorMessage + '</p>');
            }
        });
    }

    function resetUserQuiz(userId, quizId) {
        showConfirmation(
            'Are you sure you want to reset the progress for this quiz?',
            function () {
                performReset(userId, quizId);
            }
        );
    }

    function resetAllUserQuizzes(userId) {
        showConfirmation(
            'Are you sure you want to reset ALL quiz progress for this user? This action cannot be undone.',
            function () {
                performResetAll(userId);
            }
        );
    }

    function showConfirmation(message, onConfirm) {
        $('#confirmation-message').html(message);
        $('#confirmation-modal').show();

        $('#confirm-reset').off('click').on('click', function () {
            $('#confirmation-modal').hide();
            onConfirm();
        });

        $('#cancel-reset').off('click').on('click', function () {
            $('#confirmation-modal').hide();
        });
    }

    function performReset(userId, quizId) {
        showProgress('<div class="ld-loading-spinner"></div><span class="ld-loading-text">Resetting quiz progress...</span>');

        var apiUrl = ldUserManagement.root + 'ld-user-management/v1/user/' + userId + '/quiz/' + quizId + '/reset';

        $.ajax({
            url: apiUrl,
            method: 'POST',
            beforeSend: function (xhr) {
                xhr.setRequestHeader('X-WP-Nonce', ldUserManagement.nonce);
            },
            success: function (response) {
                hideProgress();
                if (response.success) {
                    showSuccessMessage(response.data);
                    var currentTab = $('.ld-quiz-tab-links li.active a').data('quiz-type') || 'summary';
                    loadUserQuizzes(userId, currentTab);
                    loadUsers(currentSearch, currentPage);
                } else {
                    showErrorMessage(response.data);
                }
            },
            error: function (xhr) {
                hideProgress();
                var errorMessage = 'Error resetting quiz progress.';
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    errorMessage = 'Error: ' + xhr.responseJSON.message;
                }
                showErrorMessage(errorMessage);
            }
        });
    }

    function performResetAll(userId) {
        showProgress('<div class="ld-loading-spinner"></div><span class="ld-loading-text">Resetting all quiz progress...</span>');

        var apiUrl = ldUserManagement.root + 'ld-user-management/v1/user/' + userId + '/quizzes/reset';

        $.ajax({
            url: apiUrl,
            method: 'POST',
            beforeSend: function (xhr) {
                xhr.setRequestHeader('X-WP-Nonce', ldUserManagement.nonce);
            },
            success: function (response) {
                hideProgress();
                if (response.success) {
                    showSuccessMessage(response.data);
                    var currentTab = $('.ld-quiz-tab-links li.active a').data('quiz-type') || 'summary';
                    loadUserQuizzes(userId, currentTab);
                    loadUsers(currentSearch, currentPage);
                } else {
                    showErrorMessage(response.data);
                }
            },
            error: function (xhr) {
                hideProgress();
                var errorMessage = 'Error resetting quiz progress.';
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    errorMessage = 'Error: ' + xhr.responseJSON.message;
                }
                showErrorMessage(errorMessage);
            }
        });
    }

    function showProgress(message) {
        $('#reset-status').html(message);
        $('#reset-progress .progress-bar').css('width', '50%');
        $('#reset-progress').show();
    }

    function hideProgress() {
        $('#reset-progress').hide();
        $('#reset-progress .progress-bar').css('width', '0%');
    }

    function showSuccessMessage(message) {
        var notice = $('<div class="notice notice-success is-dismissible"><p>' + message + '</p></div>');
        $('.wrap h1').after(notice);
        setTimeout(function () {
            notice.fadeOut(function () {
                notice.remove();
            });
        }, 3000);
    }

    function showErrorMessage(message) {
        var notice = $('<div class="notice notice-error is-dismissible"><p>' + message + '</p></div>');
        $('.wrap h1').after(notice);
        setTimeout(function () {
            notice.fadeOut(function () {
                notice.remove();
            });
        }, 5000);
    }

    $('#user-search-btn').on('click', function () {
        var search = $('#user-search-input').val().trim();
        loadUsers(search, 1);
    });

    $('#user-search-input').on('keypress', function (e) {
        if (e.which === 13) {
            var search = $(this).val().trim();
            loadUsers(search, 1);
        }
    });

    $('#user-search-reset').on('click', function () {
        $('#user-search-input').val('');
        loadUsers('', 1);
    });

    $(document).on('click', '.manage-user-btn', function () {
        var userId = $(this).data('user-id');
        loadUserQuizzes(userId, 'summary');
    });

    $(document).on('click', '.ld-quiz-tab-links a', function (e) {
        e.preventDefault();
        if ($(this).parent('li').hasClass('active')) {
            return;
        }
        var quizType = $(this).data('quiz-type');
        loadUserQuizzes(currentUserId, quizType);
    });

    $(document).on('click', '.reset-quiz-btn', function () {
        var userId = $(this).data('user-id');
        var quizId = $(this).data('quiz-id');
        resetUserQuiz(userId, quizId);
    });

    $('#reset-all-quizzes').on('click', function () {
        resetAllUserQuizzes(currentUserId);
    });

    $(document).on('click', '.page-numbers, .prev-page, .next-page', function (e) {
        e.preventDefault();
        var page = $(this).data('page');
        if (page && page !== currentPage) {
            loadUsers(currentSearch, page);
        }
    });

    $('.ld-modal-close').on('click', function () {
        $(this).closest('.ld-user-modal').hide();
    });

    $(window).on('click', function (e) {
        if ($(e.target).hasClass('ld-user-modal')) {
            $('.ld-user-modal').hide();
        }
        if ($(e.target).hasClass('ld-confirmation-modal')) {
            $('.ld-confirmation-modal').hide();
        }
    });

    loadUsers('', 1);
});
