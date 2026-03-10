(function ($) {
    'use strict';

    $(document).ready(function () {
        initAccordion();
        initSearch();
        initTypeFilter();
    });

    function initAccordion() {
        $(document).on('click', '.cq-accordion-header', function (e) {
            if ($(e.target).closest('a, button').length) return;
            $(this).closest('.cq-accordion-item').toggleClass('active');
        });
    }

    function initSearch() {
        var searchTimeout;
        $('#cq-search').on('input', function () {
            var searchTerm = $(this).val().toLowerCase().trim();
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(function () {
                filterCourses(searchTerm);
            }, 300);
        });
    }

    function initTypeFilter() {
        $('#cq-filter-type').on('change', function () {
            filterQuizzesByType($(this).val());
        });
    }

    function filterCourses(searchTerm) {
        var typeFilter = $('#cq-filter-type').val();

        $('.cq-accordion-item').each(function () {
            var $item = $(this);
            var courseTitle = $item.find('.cq-course-title').text().toLowerCase();
            var matchesSearch = !searchTerm || courseTitle.indexOf(searchTerm) !== -1;

            if (!matchesSearch) {
                $item.find('.cq-quiz-row').each(function () {
                    if ($(this).find('.column-title').text().toLowerCase().indexOf(searchTerm) !== -1) {
                        matchesSearch = true;
                        return false;
                    }
                });
            }

            var hasMatchingQuizzes = !typeFilter;
            if (typeFilter && matchesSearch) {
                $item.find('.cq-quiz-row').each(function () {
                    var quizType = $(this).data('quiz-type');
                    if (quizType === typeFilter || (!quizType && typeFilter === 'summary')) {
                        hasMatchingQuizzes = true;
                        return false;
                    }
                });
            }

            $item.toggleClass('filtered', !(matchesSearch && hasMatchingQuizzes));
        });

        if (typeFilter) filterQuizzesByType(typeFilter);
    }

    function filterQuizzesByType(type) {
        var searchTerm = $('#cq-search').val().toLowerCase().trim();

        $('.cq-accordion-item').each(function () {
            var $item = $(this);
            var hasVisibleQuizzes = false;
            var courseTitle = $item.find('.cq-course-title').text().toLowerCase();
            var matchesSearch = !searchTerm || courseTitle.indexOf(searchTerm) !== -1;

            $item.find('.cq-quiz-row').each(function () {
                var $row = $(this);
                var quizType = $row.data('quiz-type');
                var quizTitle = $row.find('.column-title').text().toLowerCase();
                var matchesType = !type || quizType === type || (!quizType && type === 'summary');
                var quizMatchesSearch = matchesSearch || quizTitle.indexOf(searchTerm) !== -1;

                $row.toggleClass('filtered', !(matchesType && quizMatchesSearch));
                if (matchesType && quizMatchesSearch) hasVisibleQuizzes = true;
            });

            if (!hasVisibleQuizzes && type) {
                $item.addClass('filtered');
            } else if (matchesSearch || hasVisibleQuizzes) {
                $item.removeClass('filtered');
            }

            var visibleCount = $item.find('.cq-quiz-row:not(.filtered)').length;
            var totalCount = $item.find('.cq-quiz-row').length;
            $item.find('.cq-quiz-count').text((type || searchTerm) ? visibleCount + ' Quizzes' : totalCount + ' Quizzes');
        });
    }

})(jQuery);
