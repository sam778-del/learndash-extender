jQuery(document).ready(function ($) {
    const CHAPTER_TYPES = {
        TRAINING: 'all-chapter',
        LEGISLATION: 'true_false'
    };

    let activeAjaxRequests = {
        statistics: null,
        options: {}
    };

    const spinnerStyles = `
        <style id="ld-spinner-styles">
            .ld-spinner-container {
                display: flex;
                flex-direction: column;
                align-items: center;
                justify-content: center;
                padding: 40px 20px;
                min-height: 200px;
            }
            
            .ld-spinner {
                width: 50px;
                height: 50px;
                border: 4px solid #f3f3f3;
                border-top: 4px solid #3498db;
                border-radius: 50%;
                animation: ld-spin 1s linear infinite;
                margin-bottom: 16px;
            }
            
            @keyframes ld-spin {
                0% { transform: rotate(0deg); }
                100% { transform: rotate(360deg); }
            }
            
            .ld-spinner-text {
                color: #555;
                font-size: 14px;
                font-weight: 500;
                text-align: center;
            }
            
            .ld-mini-spinner-container {
                display: flex;
                flex-direction: column;
                align-items: center;
                justify-content: center;
                padding: 20px;
            }
            
            .ld-mini-spinner {
                width: 30px;
                height: 30px;
                border: 3px solid #f3f3f3;
                border-top: 3px solid #3498db;
                border-radius: 50%;
                animation: ld-spin 0.8s linear infinite;
                margin-bottom: 10px;
            }
            
            .ld-mini-spinner-text {
                color: #666;
                font-size: 12px;
                text-align: center;
            }
        </style>
    `;

    if (!$('#ld-spinner-styles').length) {
        $('head').append(spinnerStyles);
    }

    function getSpinnerHTML(text, mini = false) {
        if (mini) {
            return `
                <div class="ld-mini-spinner-container">
                    <div class="ld-mini-spinner"></div>
                    <div class="ld-mini-spinner-text">${text || ldStatistics.strings.loading}</div>
                </div>
            `;
        }
        return `
            <div class="ld-spinner-container">
                <div class="ld-spinner"></div>
                <div class="ld-spinner-text">${text || ldStatistics.strings.loading}</div>
            </div>
        `;
    }

    function getCurrentChapterType() {
        const activeTab = $('.ld-main-tab.active').data('tab');
        if (activeTab === 'study-legislation') {
            return CHAPTER_TYPES.LEGISLATION;
        }
        return $('input[name="summary-training"]:checked').val() || CHAPTER_TYPES.TRAINING;
    }

    function loadStatisticsByFilter() {
        const chapterType = getCurrentChapterType();
        const activeFilterName = chapterType === CHAPTER_TYPES.LEGISLATION 
            ? 'all-chapter-filter-true-false' 
            : 'all-chapter-filter';
        const activeFilter = $(`input[name="${activeFilterName}"]:checked`).val();

        if (activeFilter === 'all-courses') {
            loadCourseStatistics([], chapterType);
        } else if (activeFilter === 'all-quizzes') {
            loadQuizStatistics([], chapterType);
        } else {
            loadUserStatistics([], chapterType);
        }
    }

    function initializeMainTabs() {
        $('.ld-main-tab').on('click', function () {
            const tabId = $(this).data('tab');

            $('.ld-main-tab').removeClass('active').attr('aria-selected', 'false');
            $(this).addClass('active').attr('aria-selected', 'true');

            $('.ld-tab-panel').removeClass('active');
            $('#panel-' + tabId).addClass('active');
            
            if (tabId === 'study-legislation') {
                loadStatisticsByFilter();
            }
        });
    }

    function initializeRadioTabs() {
        $('input[name="users-sub-tab"]').on('change', function () {
            const value = $(this).val();
            $('.ld-sub-tab-content').hide();
            if (value === 'detailed') {
                $('#users-detailed-content').show();
            }
        });

        $('input[name="summary-training"]').on('change', function () {
            loadStatisticsByFilter();
        });
    }

    function initializeFilterRadioTabs() {
        const filterTabNames = [
            'all-chapter-filter',
            'essential-chapter-filter',
            'discussion-chapter-filter',
            'all-chapter-filter-true-false'
        ];

        filterTabNames.forEach(function (tabName) {
            $(`input[name="${tabName}"]`).on('change', function () {
                const value = $(this).val();
                const container = $(this).closest('.ld-sub-tab-content');

                container.find('.ld-filter-panel').hide().removeClass('active');

                const panelId = container.find(`#${value}-filter-panel${tabName.includes('true-false') ? '-true-false' : ''}`);
                if (panelId.length) {
                    panelId.show().addClass('active');
                }

                loadStatisticsByFilter();
            });

            const checkedRadio = $(`input[name="${tabName}"]:checked`);
            if (checkedRadio.length) {
                checkedRadio.trigger('change');
            }
        });
    }

    function initializeMultiSelectDropdowns() {
        $('.ld-multi-select-container').each(function () {
            const container = $(this);
            const trigger = container.find('.ld-multi-select-trigger');
            const dropdown = container.find('.ld-multi-select-dropdown');
            const searchInput = container.find('.ld-search-input');
            const optionsContainer = container.find('.ld-multi-select-options');

            trigger.on('click', function (e) {
                e.stopPropagation();
                const isOpen = dropdown.hasClass('show');

                $('.ld-multi-select-dropdown').removeClass('show');
                $('.ld-multi-select-trigger').removeClass('active');

                if (!isOpen) {
                    dropdown.addClass('show');
                    trigger.addClass('active');
                    searchInput.focus();

                    if (optionsContainer.find('.ld-multi-select-option').length === 0) {
                        const filterType = container.closest('.ld-filter-panel').attr('id');
                        
                        if (filterType && filterType.includes('users')) {
                            loadOptionsViaAjax(container, 'users');
                        } else if (filterType && filterType.includes('courses')) {
                            loadOptionsViaAjax(container, 'courses');
                        } else if (filterType && filterType.includes('quizzes')) {
                            loadOptionsViaAjax(container, 'quizzes');
                        }
                    }
                }
            });

            searchInput.on('input', function () {
                const searchTerm = $(this).val().toLowerCase();
                const options = container.find('.ld-multi-select-options .ld-multi-select-option');

                options.each(function () {
                    const label = $(this).find('.ld-option-label').text().toLowerCase();
                    $(this).toggle(label.includes(searchTerm));
                });
            });

            optionsContainer.on('change', '.ld-multi-select-option input[type="checkbox"]', function () {
                updateMultiSelectDisplay(container);
            });

            $(document).on('click', function (e) {
                if (!container.is(e.target) && container.has(e.target).length === 0) {
                    dropdown.removeClass('show');
                    trigger.removeClass('active');
                }
            });
        });
    }

    function loadOptionsViaAjax(container, type) {
        const optionsContainer = container.find('.ld-multi-select-options');
        const chapterType = getCurrentChapterType();
        const endpoint = `learndash-extender/v1/${type}-html`;
        const requestKey = `${type}-${chapterType}`;

        if (activeAjaxRequests.options[requestKey]) {
            activeAjaxRequests.options[requestKey].abort();
        }

        optionsContainer.html(getSpinnerHTML(ldStatistics.strings.loading, true));

        activeAjaxRequests.options[requestKey] = $.ajax({
            url: ldStatistics.root + endpoint,
            method: 'GET',
            data: { type: chapterType },
            beforeSend: function (xhr) {
                xhr.setRequestHeader('X-WP-Nonce', ldStatistics.nonce);
            },
            success: function (response) {
                if (response.success && response.html) {
                    optionsContainer.html(response.html);
                } else {
                    optionsContainer.html('<div class="ld-no-options">' + ldStatistics.strings.noData + '</div>');
                }
                activeAjaxRequests.options[requestKey] = null;
            },
            error: function (xhr) {
                if (xhr.statusText === 'abort') {
                    return;
                }
                console.error(`Error loading ${type}:`, xhr.responseText);
                const errorMessage = (xhr.responseJSON && xhr.responseJSON.message) 
                    ? xhr.responseJSON.message 
                    : ldStatistics.strings.error;
                optionsContainer.html('<div class="ld-error">' + errorMessage + '</div>');
                activeAjaxRequests.options[requestKey] = null;
            }
        });
    }

    function updateMultiSelectDisplay(container) {
        const trigger = container.find('.ld-multi-select-trigger');
        const placeholder = trigger.find('.ld-multi-select-placeholder');
        const checkedOptions = container.find('.ld-multi-select-option input:checked');

        if (checkedOptions.length === 0) {
            placeholder.text(placeholder.data('placeholder') || 'Select items...');
        } else if (checkedOptions.length === 1) {
            const text = checkedOptions.siblings('.ld-option-label').text();
            placeholder.text(text.length > 20 ? text.substring(0, 20) + '...' : text);
        } else {
            placeholder.text(`${checkedOptions.length} selected`);
        }
    }

    function loadStatistics(endpoint, ids, chapterType, page = 1) {
        const activeContent = $('.ld-sub-tab-content:visible');
        const tableBody = activeContent.find('.ld-data-table tbody');
        const loadingIndicator = activeContent.find('.ld-loading');
        const tableContainer = activeContent.find('.ld-data-table-container');
        const paginationContainer = activeContent.find('.ld-pagination');

        if (activeAjaxRequests.statistics) {
            activeAjaxRequests.statistics.abort();
        }

        const requestId = Date.now();
        tableBody.data('request-id', requestId);

        activeAjaxRequests.statistics = $.ajax({
            url: ldStatistics.root + endpoint,
            method: 'POST',
            data: JSON.stringify({
                [endpoint.includes('users') ? 'user_ids' : endpoint.includes('courses') ? 'course_ids' : 'quiz_ids']: ids.length > 0 ? ids : null,
                chapter_type: chapterType,
                page: page,
                per_page: 20
            }),
            contentType: 'application/json',
            beforeSend: function (xhr) {
                xhr.setRequestHeader('X-WP-Nonce', ldStatistics.nonce);
                loadingIndicator.html(getSpinnerHTML(ldStatistics.strings.loading)).show();
                tableContainer.hide();
                paginationContainer.hide();
            },
            success: function (response) {
                if (tableBody.data('request-id') !== requestId) {
                    return;
                }

                loadingIndicator.hide();
                tableContainer.show();
                
                if (response.success && response.html) {
                    tableBody.html(response.html);
                    if (endpoint.includes('users')) {
                        initializeExpandableRows();
                    }
                    initializeUserAvatarTooltips();
                    
                    if (response.pagination) {
                        const type = endpoint.includes('users') ? 'users' : endpoint.includes('courses') ? 'courses' : 'quizzes';
                        renderPagination(response.pagination, ids, chapterType, type);
                        paginationContainer.show();
                    }
                } else {
                    const colspan = endpoint.includes('users') ? '6' : '4';
                    tableBody.html(`<tr><td colspan="${colspan}" class="text-center">No data available</td></tr>`);
                    paginationContainer.hide();
                }

                activeAjaxRequests.statistics = null;
            },
            error: function (xhr) {
                if (xhr.statusText === 'abort') {
                    return;
                }

                if (tableBody.data('request-id') !== requestId) {
                    return;
                }

                console.error(`Error loading statistics:`, xhr.responseText);
                loadingIndicator.hide();
                tableContainer.show();
                const colspan = endpoint.includes('users') ? '6' : '4';
                tableBody.html(`<tr><td colspan="${colspan}" class="text-center">Error loading data</td></tr>`);
                paginationContainer.hide();
                activeAjaxRequests.statistics = null;
            }
        });
    }

    function loadUserStatistics(userIds, chapterType, page) {
        loadStatistics('learndash-extender/v1/users-statistics', userIds, chapterType || getCurrentChapterType(), page);
    }

    function loadCourseStatistics(courseIds, chapterType, page) {
        loadStatistics('learndash-extender/v1/courses-statistics', courseIds, chapterType || getCurrentChapterType(), page);
    }

    function loadQuizStatistics(quizIds, chapterType, page) {
        loadStatistics('learndash-extender/v1/quizzes-statistics', quizIds, chapterType || getCurrentChapterType(), page);
    }

    function renderPagination(pagination, ids, chapterType, type) {
        const activeContent = $('.ld-sub-tab-content:visible');
        const paginationContainer = activeContent.find('.ld-pagination');
        
        if (!paginationContainer.length) {
            activeContent.find('.ld-data-display-area').append('<div class="ld-pagination"></div>');
        }
        
        const itemLabel = type === 'users' ? 'users' : type === 'courses' ? 'courses' : 'quizzes';
        
        const paginationHtml = `
            <div class="ld-pagination-info">
                Showing ${((pagination.current_page - 1) * pagination.per_page) + 1} to ${Math.min(pagination.current_page * pagination.per_page, pagination.total_items)} of ${pagination.total_items} ${itemLabel}
            </div>
            <div class="ld-pagination-controls">
                <button class="ld-page-btn ld-page-prev" data-page="${pagination.current_page - 1}" ${!pagination.has_prev ? 'disabled' : ''}>
                    ‹ Previous
                </button>
                <span class="ld-page-numbers">
                    ${renderPageNumbers(pagination)}
                </span>
                <button class="ld-page-btn ld-page-next" data-page="${pagination.current_page + 1}" ${!pagination.has_next ? 'disabled' : ''}>
                    Next ›
                </button>
            </div>
        `;
        
        paginationContainer.html(paginationHtml);
        
        paginationContainer.find('.ld-page-btn:not([disabled])').off('click').on('click', function() {
            const page = parseInt($(this).data('page'));
            
            if (type === 'users') {
                loadUserStatistics(ids, chapterType, page);
            } else if (type === 'courses') {
                loadCourseStatistics(ids, chapterType, page);
            } else {
                loadQuizStatistics(ids, chapterType, page);
            }
            
            $('html, body').animate({
                scrollTop: activeContent.find('.ld-data-table').offset().top - 100
            }, 300);
        });
    }

    function renderPageNumbers(pagination) {
        const current = pagination.current_page;
        const total = pagination.total_pages;
        const delta = 2;
        let pages = [];
        
        for (let i = 1; i <= total; i++) {
            if (i === 1 || i === total || (i >= current - delta && i <= current + delta)) {
                pages.push(i);
            }
        }
        
        let html = '';
        let lastPage = 0;
        
        pages.forEach(page => {
            if (lastPage && page - lastPage > 1) {
                html += '<span class="ld-page-ellipsis">...</span>';
            }
            
            const isActive = page === current ? 'active' : '';
            html += `<button class="ld-page-btn ld-page-number ${isActive}" data-page="${page}">${page}</button>`;
            
            lastPage = page;
        });
        
        return html;
    }

    function initializeFilterActions() {
        $('.ld-apply-filter').on('click', function () {
            const filterType = $(this).data('filter-type');
            const container = $(this).closest('.ld-filter-panel');
            const selectedValues = [];

            container.find('.ld-multi-select-option input:checked').each(function () {
                selectedValues.push($(this).val());
            });

            const chapterType = getCurrentChapterType();

            if (filterType.includes('users')) {
                loadUserStatistics(selectedValues, chapterType);
            } else if (filterType.includes('courses')) {
                loadCourseStatistics(selectedValues, chapterType);
            } else if (filterType.includes('quizzes')) {
                loadQuizStatistics(selectedValues, chapterType);
            }
        });

        $('.ld-reset-filter').on('click', function () {
            const filterType = $(this).data('filter-type');
            const container = $(this).closest('.ld-filter-panel');

            container.find('.ld-multi-select-option input:checked').prop('checked', false);
            container.find('.ld-multi-select-container').each(function () {
                updateMultiSelectDisplay($(this));
            });
            container.find('.ld-search-input').val('');
            container.find('.ld-multi-select-option').show();

            const chapterType = getCurrentChapterType();

            if (filterType.includes('users')) {
                loadUserStatistics([], chapterType);
            } else if (filterType.includes('courses')) {
                loadCourseStatistics([], chapterType);
            } else if (filterType.includes('quizzes')) {
                loadQuizStatistics([], chapterType);
            }
        });
    }

    function initializeTooltips() {
        $('[data-toggle="tooltip"]').each(function () {
            $(this).tooltip({
                placement: 'top',
                trigger: 'hover'
            });
        });
        
        initializeUserAvatarTooltips();
    }

    function initializeUserAvatarTooltips() {
        $('.user-avatar-tooltip').each(function() {
            const $container = $(this);
            const $tooltip = $container.find('.user-tooltip');
            
            $container.off('mouseenter.userTooltip mouseleave.userTooltip');
            
            $container.on('mouseenter.userTooltip', function() {
                $tooltip.css({
                    'visibility': 'visible',
                    'opacity': '1'
                });
            });
            
            $container.on('mouseleave.userTooltip', function() {
                $tooltip.css({
                    'visibility': 'hidden',
                    'opacity': '0'
                });
            });
        });
    }

    function initializeAnimations() {
        $('.ld-overview-card, .ld-filter-card').on('mouseenter', function () {
            $(this).addClass('hovered');
        }).on('mouseleave', function () {
            $(this).removeClass('hovered');
        });
    }

    function initializeResponsive() {
        function handleResize() {
            const isMobile = $(window).width() < 768;
            $('.ld-filter-row, .ld-overview-cards').toggleClass('mobile-layout', isMobile);
        }

        $(window).on('resize', handleResize);
        handleResize();
    }

    function initializeAccessibility() {
        $('.ld-main-tab, .button').on('keydown', function (e) {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                $(this).click();
            }
        });

        $('.ld-radio-tab input').on('keydown', function (e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                $(this).click();
            }
        });
    }

    function initializeExpandableRows() {
        $('.ld-expandable-row').off('click').on('click', function (e) {
            const detailRow = $(this).next('.ld-detail-row');
            const expandBtn = $(this).find('.ld-expand-btn');
            const isExpanded = detailRow.is(':visible');

            $('.ld-detail-row').not(detailRow).slideUp();
            $('.ld-expandable-row').not(this).removeClass('expanded');
            $('.ld-expand-btn').not(expandBtn).text('▼');

            if (!isExpanded) {
                detailRow.slideDown();
                $(this).addClass('expanded');
                expandBtn.text('▲');
            } else {
                detailRow.slideUp();
                $(this).removeClass('expanded');
                expandBtn.text('▼');
            }
        });

        $('.ld-expand-btn').off('click').on('click', function (e) {
            e.stopPropagation();
            $(this).closest('.ld-expandable-row').trigger('click');
        });
    }

    initializeMainTabs();
    initializeRadioTabs();
    initializeFilterRadioTabs();
    initializeMultiSelectDropdowns();
    initializeFilterActions();
    initializeTooltips();
    initializeAnimations();
    initializeResponsive();
    initializeAccessibility();

    $('.ld-data-table-container').each(function () {
        const tbody = $(this).find('tbody');
        tbody.data('original-data', tbody.html());
    });

    initializeExpandableRows();
    loadStatisticsByFilter();
});