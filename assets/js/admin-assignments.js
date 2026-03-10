(function ($) {
    'use strict';

    var mediaFrames = {
        task: null,
        solution: null,
        grade: null
    };
    var allAssignments = [];
    var currentUploadType = null;

    function init() {
        loadAssignments();
        bindEvents();
    }

    function loadAssignments() {
        $('#assignments-tbody').html('<tr><td colspan="5"><span class="spinner is-active"></span> טוען...</td></tr>');

        $.ajax({
            url: ldAssignments.restUrl + 'admin/assignments',
            method: 'GET',
            beforeSend: function (xhr) {
                xhr.setRequestHeader('X-WP-Nonce', ldAssignments.nonce);
            },
            success: function (response) {
                if (response.success && response.data) {
                    allAssignments = response.data;
                    filterAndRender();
                } else {
                    $('#assignments-tbody').html('<tr><td colspan="5">לא נמצאו מטלות.</td></tr>');
                }
            },
            error: function () {
                $('#assignments-tbody').html('<tr><td colspan="5">שגיאה בטעינת מטלות.</td></tr>');
            }
        });
    }

    function filterAndRender() {
        var searchTerm = $('#search-input').val().toLowerCase();

        var filtered = allAssignments.filter(function (a) {
            if (searchTerm) {
                return a.assignment_name.toLowerCase().indexOf(searchTerm) !== -1;
            }
            return true;
        });

        renderTable(filtered);
    }

    function renderTable(assignments) {
        if (!assignments || assignments.length === 0) {
            $('#assignments-tbody').html('<tr><td colspan="5">לא נמצאו מטלות.</td></tr>');
            return;
        }

        var html = '';
        assignments.forEach(function (a) {
            var solutionHtml = a.file_path_solution ? '<a href="' + a.file_path_solution + '" target="_blank">צפייה</a>' : '—';
            var gradeHtml = a.file_path_grade ? '<a href="' + a.file_path_grade + '" target="_blank">צפייה</a>' : '—';

            // Name is clickable and downloads the task PDF
            var nameHtml = a.file_path
                ? '<a href="' + a.file_path + '" target="_blank" class="assignment-name-link">' + escapeHtml(a.assignment_name) + '</a>'
                : escapeHtml(a.assignment_name);

            html += '<tr data-id="' + a.id + '">';
            html += '<th scope="row" class="check-column"><input type="checkbox" class="cb-select-item" value="' + a.id + '"></th>';
            html += '<td class="column-primary"><strong>' + nameHtml + '</strong>';
            html += '<div class="row-actions">';
            html += '<span class="edit"><a href="#" class="edit-btn" data-id="' + a.id + '">עריכה</a></span>';
            html += '<span class="sep">|</span>';
            html += '<span class="delete"><a href="#" class="delete-btn" data-id="' + a.id + '">מחק</a></span>';
            html += '</div></td>';
            html += '<td>' + a.total_question + '</td>';
            html += '<td>' + solutionHtml + '</td>';
            html += '<td>' + gradeHtml + '</td>';
            html += '</tr>';
        });

        $('#assignments-tbody').html(html);
        $('#cb-select-all, #cb-select-all-footer').prop('checked', false);
    }

    function bindEvents() {
        $('#add-new-btn').on('click', openCreateModal);
        $('.ld-modal-close, .ld-modal-close-btn').on('click', closeModal);
        $('#assignment-form').on('submit', saveAssignment);
        $('#search-input').on('keyup', debounce(filterAndRender, 300));

        // Task PDF upload
        $('#upload-file-btn').on('click', function () { openMediaUploader('task'); });
        $('#remove-file-btn').on('click', function () { removeFile('task'); });

        // Solution PDF upload
        $('#upload-file-solution-btn').on('click', function () { openMediaUploader('solution'); });
        $('#remove-file-solution-btn').on('click', function () { removeFile('solution'); });

        // Grade PDF upload
        $('#upload-file-grade-btn').on('click', function () { openMediaUploader('grade'); });
        $('#remove-file-grade-btn').on('click', function () { removeFile('grade'); });

        $('#cb-select-all, #cb-select-all-footer').on('change', function () {
            $('.cb-select-item').prop('checked', $(this).is(':checked'));
            $('#cb-select-all, #cb-select-all-footer').prop('checked', $(this).is(':checked'));
        });

        $('#bulk-apply-btn').on('click', function () {
            var action = $('#bulk-action').val();
            if (action === 'delete') {
                bulkDelete();
            }
        });

        $(document).on('click', '.edit-btn', function (e) {
            e.preventDefault();
            openEditModal($(this).data('id'));
        });

        $(document).on('click', '.delete-btn', function (e) {
            e.preventDefault();
            if (confirm(ldAssignments.strings.confirmDelete)) {
                deleteAssignment($(this).data('id'));
            }
        });

        $('#assignment-modal').on('click', function (e) {
            if ($(e.target).is('#assignment-modal')) {
                closeModal();
            }
        });
    }

    function bulkDelete() {
        var ids = [];
        $('.cb-select-item:checked').each(function () {
            ids.push($(this).val());
        });

        if (ids.length === 0) {
            alert('בחר לפחות מטלה אחת.');
            return;
        }

        if (!confirm('האם אתה בטוח שברצונך למחוק ' + ids.length + ' מטלות?')) {
            return;
        }

        var deleted = 0;
        ids.forEach(function (id) {
            $.ajax({
                url: ldAssignments.restUrl + 'admin/assignment/' + id,
                method: 'DELETE',
                async: false,
                beforeSend: function (xhr) {
                    xhr.setRequestHeader('X-WP-Nonce', ldAssignments.nonce);
                },
                success: function () { deleted++; }
            });
        });

        loadAssignments();
    }

    function openCreateModal() {
        resetForm();
        $('#modal-title').text(ldAssignments.strings.createTitle);
        $('#assignment-modal').show();
    }

    function openEditModal(id) {
        var assignment = allAssignments.find(function (a) { return a.id == id; });
        if (!assignment) return;

        resetForm();
        $('#modal-title').text(ldAssignments.strings.editTitle);
        $('#assignment-id').val(assignment.id);
        $('#assignment-name').val(assignment.assignment_name);
        $('#total-question').val(assignment.total_question);

        // Task PDF
        if (assignment.file_path) {
            setFile('task', assignment.file_path, getFileName(assignment.file_path));
        }

        // Solution PDF
        if (assignment.file_path_solution) {
            setFile('solution', assignment.file_path_solution, getFileName(assignment.file_path_solution));
        }

        // Grade PDF
        if (assignment.file_path_grade) {
            setFile('grade', assignment.file_path_grade, getFileName(assignment.file_path_grade));
        }

        $('#assignment-modal').show();
    }

    function closeModal() {
        $('#assignment-modal').hide();
    }

    function resetForm() {
        $('#assignment-id').val('');
        $('#assignment-name').val('');
        $('#total-question').val('20');
        removeFile('task');
        removeFile('solution');
        removeFile('grade');
    }

    function openMediaUploader(type) {
        currentUploadType = type;

        if (mediaFrames[type]) {
            mediaFrames[type].open();
            return;
        }

        mediaFrames[type] = wp.media({
            title: ldAssignments.strings.selectFile,
            button: { text: ldAssignments.strings.selectFile },
            multiple: false
        });

        mediaFrames[type].on('select', function () {
            var attachment = mediaFrames[type].state().get('selection').first().toJSON();
            setFile(type, attachment.url, attachment.filename || attachment.title);
        });

        mediaFrames[type].open();
    }

    function setFile(type, url, filename) {
        var suffix = type === 'task' ? '' : '-' + type;
        $('#file-path' + suffix).val(url);
        $('#file-name' + suffix).text(filename);
        $('#view-file' + suffix + '-btn').attr('href', url);
        $('#file-preview' + suffix).show();
        $('#upload-file' + suffix + '-btn').hide();
    }

    function removeFile(type) {
        var suffix = type === 'task' ? '' : '-' + type;
        $('#file-path' + suffix).val('');
        $('#file-name' + suffix).text('');
        $('#view-file' + suffix + '-btn').attr('href', '#');
        $('#file-preview' + suffix).hide();
        $('#upload-file' + suffix + '-btn').show();
    }

    function saveAssignment(e) {
        e.preventDefault();

        var id = $('#assignment-id').val();
        var data = {
            assignment_name: $('#assignment-name').val(),
            total_question: parseInt($('#total-question').val()) || 20,
            file_path: $('#file-path').val() || null,
            file_path_solution: $('#file-path-solution').val() || null,
            file_path_grade: $('#file-path-grade').val() || null
        };

        if (!data.assignment_name) {
            alert('שם המטלה הוא שדה חובה.');
            return;
        }

        var $btn = $('#save-btn');
        $btn.text(ldAssignments.strings.saving).prop('disabled', true);

        $.ajax({
            url: id ? ldAssignments.restUrl + 'admin/assignment/' + id : ldAssignments.restUrl + 'admin/assignment',
            method: id ? 'PUT' : 'POST',
            contentType: 'application/json',
            data: JSON.stringify(data),
            beforeSend: function (xhr) {
                xhr.setRequestHeader('X-WP-Nonce', ldAssignments.nonce);
            },
            success: function (response) {
                if (response.success) {
                    closeModal();
                    loadAssignments();
                } else {
                    alert(response.message || ldAssignments.strings.error);
                }
            },
            error: function () {
                alert(ldAssignments.strings.error);
            },
            complete: function () {
                $btn.text('שמור').prop('disabled', false);
            }
        });
    }

    function deleteAssignment(id) {
        $.ajax({
            url: ldAssignments.restUrl + 'admin/assignment/' + id,
            method: 'DELETE',
            beforeSend: function (xhr) {
                xhr.setRequestHeader('X-WP-Nonce', ldAssignments.nonce);
            },
            success: function (response) {
                if (response.success) {
                    loadAssignments();
                } else {
                    alert(response.message || ldAssignments.strings.error);
                }
            },
            error: function () {
                alert(ldAssignments.strings.error);
            }
        });
    }

    function getFileName(url) {
        return url ? url.split('/').pop() : '';
    }

    function escapeHtml(text) {
        if (!text) return '';
        var div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    function debounce(func, wait) {
        var timeout;
        return function () {
            clearTimeout(timeout);
            timeout = setTimeout(func, wait);
        };
    }

    $(document).ready(init);

})(jQuery);
