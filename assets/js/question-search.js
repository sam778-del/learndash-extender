(function ($) {
    'use strict';

    var state = {
        isSearching: false,
        results: {},
        cardVisible: false,
        columnAdded: false,
        searchTerm: ''
    };

    function init() {
        var $card = $('#ld-question-search-card');
        var $tablenav = $('.tablenav.top');
        if ($card.length && $tablenav.length) {
            $card.insertAfter($tablenav);
        }
        bindEvents();
    }

    function getPageQuestionIds() {
        var ids = [];
        $('.wp-list-table tbody tr[id^="post-"]').each(function () {
            var id = $(this).attr('id').replace('post-', '');
            if (id) {
                ids.push(parseInt(id, 10));
            }
        });
        return ids;
    }

    function bindEvents() {
        $(document).on('click', '#ld-advanced-search-btn', function () {
            var $card = $('#ld-question-search-card');
            if (state.cardVisible) {
                $card.slideUp(150);
                $(this).removeClass('active');
                state.cardVisible = false;
                clearSearch();
            } else {
                $card.slideDown(150);
                $(this).addClass('active');
                state.cardVisible = true;
                $('#ld-question-search-input').focus();
            }
        });

        $(document).on('click', '#ld-search-close-btn', function () {
            $('#ld-question-search-card').slideUp(150);
            $('#ld-advanced-search-btn').removeClass('active');
            state.cardVisible = false;
            clearSearch();
        });

        $(document).on('click', '#ld-search-submit-btn', doSearch);

        $(document).on('keypress', '#ld-question-search-input', function (e) {
            if (e.which === 13) {
                e.preventDefault();
                doSearch();
            }
        });

        $(document).on('click', '#ld-search-clear-btn', clearSearch);
    }

    function doSearch() {
        var term = $('#ld-question-search-input').val().trim();
        var ids = getPageQuestionIds();

        if (term.length < 2) {
            showStatus(ldQuestionSearch.strings.typeToSearch, 'no-results');
            return;
        }

        if (ids.length === 0) {
            showStatus(ldQuestionSearch.strings.noResults, 'no-results');
            return;
        }

        if (state.isSearching) return;
        state.isSearching = true;
        state.searchTerm = term;

        $('#ld-search-status').show();
        $('#ld-search-loader').addClass('is-active').show();
        $('#ld-search-results-info').text(ldQuestionSearch.strings.searching);
        $('#ld-search-clear-btn').hide();

        $.post(ldQuestionSearch.ajaxUrl, {
            action: 'ld_search_questions',
            nonce: ldQuestionSearch.nonce,
            search: term,
            question_ids: ids
        }, function (response) {
            state.isSearching = false;
            $('#ld-search-loader').removeClass('is-active').hide();

            if (response.success) {
                handleResults(response.data.results, response.data.count);
            } else {
                showStatus(response.data.message || ldQuestionSearch.strings.error, 'error');
                resetTable();
            }
        }).fail(function () {
            state.isSearching = false;
            $('#ld-search-loader').removeClass('is-active').hide();
            showStatus(ldQuestionSearch.strings.error, 'error');
            resetTable();
        });
    }

    function showStatus(msg, type) {
        var $status = $('#ld-search-status');
        $status.removeClass('success no-results error').addClass(type).show();
        $('#ld-search-results-info').text(msg);
    }

    function handleResults(results, count) {
        state.results = {};
        for (var i = 0; i < results.length; i++) {
            state.results[results[i].id] = results[i];
        }

        if (count > 0) {
            var msg = count === 1 ? ldQuestionSearch.strings.resultFound : ldQuestionSearch.strings.resultsFound.replace('%d', count);
            showStatus(msg, 'success');
            $('#ld-search-clear-btn').show();
            addColumn();
            filterTable();
        } else {
            showStatus(ldQuestionSearch.strings.noResults, 'no-results');
            resetTable();
        }
    }

    function addColumn() {
        if (state.columnAdded) return;

        var $table = $('.wp-list-table');
        var th = '<th class="manage-column column-ld_search_match">' + ldQuestionSearch.strings.searchMatches + '</th>';

        $table.find('thead tr th.column-title, tfoot tr th.column-title').after(th);
        $table.find('tbody tr').each(function () {
            $(this).find('td.column-title').after('<td class="column-ld_search_match"></td>');
        });

        state.columnAdded = true;
    }

    function removeColumn() {
        if (!state.columnAdded) return;
        $('.column-ld_search_match').remove();
        state.columnAdded = false;
    }

    function highlightText(text, term) {
        if (!term || !text) return text;
        var escaped = term.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
        var regex = new RegExp('(' + escaped + ')', 'gi');
        return text.replace(regex, '<mark class="ld-highlight">$1</mark>');
    }

    function filterTable() {
        var $table = $('.wp-list-table');
        $table.addClass('ld-search-active');

        $table.find('tbody tr[id^="post-"]').each(function () {
            var $row = $(this);
            var qid = $row.attr('id').replace('post-', '');
            var result = state.results[qid];
            var $cell = $row.find('td.column-ld_search_match');
            var $titleCell = $row.find('td.column-title .row-title');

            if (result) {
                $row.removeClass('ld-hidden-row').addClass('ld-match-row');

                if (result.highlighted_title && $titleCell.length) {
                    $titleCell.html(result.highlighted_title);
                }

                var badges = [];

                if (result.match_in_question) {
                    badges.push('<span class="ld-match-badge match-question">' + ldQuestionSearch.strings.inQuestion + '</span>');
                }
                if (result.match_in_answers) {
                    badges.push('<span class="ld-match-badge match-answer">' + ldQuestionSearch.strings.inAnswers + ' (' + result.matched_answers.join(', ') + ')</span>');
                }
                if (result.match_in_quiz) {
                    badges.push('<span class="ld-match-badge match-quiz">' + ldQuestionSearch.strings.inQuiz + '</span>');
                }

                $cell.html(badges.join(' '));
            } else {
                $row.removeClass('ld-match-row').addClass('ld-hidden-row');
                $cell.empty();
            }
        });
    }

    function resetTable() {
        var $table = $('.wp-list-table');
        $table.removeClass('ld-search-active');
        $table.find('tbody tr').removeClass('ld-match-row ld-hidden-row');

        $table.find('tbody tr[id^="post-"]').each(function () {
            var $row = $(this);
            var $titleCell = $row.find('td.column-title .row-title');
            if ($titleCell.length) {
                var originalText = $titleCell.text();
                $titleCell.text(originalText);
            }
        });

        removeColumn();
        state.results = {};
        state.searchTerm = '';
    }

    function clearSearch() {
        $('#ld-question-search-input').val('');
        $('#ld-search-clear-btn').hide();
        $('#ld-search-status').hide();
        resetTable();
    }

    $(document).ready(init);

})(jQuery);
