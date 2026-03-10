<?php
if (!defined('ABSPATH')) {
    exit;
}

if (!is_user_logged_in()) {
    auth_redirect();
    exit;
}

$template_path = LD_INTERACTIVE_TRAINING_PLUGIN_DIR . 'templates/parts/';

include_once($template_path . 'extender-header.php');
?>
<div class="main_wrapper">
    <div class="custom_width">
        <div class="row justify-content-end">
            <div class="col-xl-4 sidebar_position">
                <?php include_once($template_path . 'extender-sidebar.php'); ?>
            </div>
            <div class="col-xl-9">
                <div class="road_training_wrapper default_wrapper">
                    <div class="text-center">
                        <h2 class="text02 font400"> מטלות הניסוח שלי</h2>
                    </div>
                    <div class="row custom_row">
                        <div class="col-lg-4 custom_col">
                            <div class="search_item">
                                <button><img src="<?php echo LD_INTERACTIVE_TRAINING_PLUGIN_URL; ?>assets/img/icon10.svg" alt="icon10"></button>
                                <input type="text" id="assignment-search" placeholder="חיפוש נושא לימוד…" />
                            </div>
                        </div>
                        <div class="col-lg-8 custom_col">
                            <nav>
                                <div class="nav true_exam" id="nav-tab" role="tablist">
                                    <div class="nav-item">
                                        <input type="radio" class="nav-input" id="filter-all" name="question-filter" value="all" checked>
                                        <label for="filter-all">הכל</label>
                                    </div>
                                    <div class="nav-item">
                                        <input type="radio" class="nav-input" id="filter-solved" name="question-filter" value="solved">
                                        <label for="filter-solved">ניסחתי</label>
                                    </div>
                                    <div class="nav-item">
                                        <input type="radio" class="nav-input" id="filter-unsolved" name="question-filter" value="unsolved">
                                        <label for="filter-unsolved">טרם ניסחתי</label>
                                    </div>
                                </div>
                            </nav>
                        </div>
                        <div class="col-12 custom_col">
                            <div class="diuni_traing_table_box table-responsive">
                                <table class="table" id="assignments-table">
                                    <thead>
                                        <tr>
                                            <th class="radius01">סטטוס</th>
                                            <th>שם המטלה</th>
                                            <th>צפייה בפתרון</th>
                                            <th class="radius02">צפייה בפתרון<br>כולל ניקוד</th>
                                        </tr>
                                    </thead>
                                    <tbody id="assignments-tbody">
                                        <tr class="loading-row">
                                            <td colspan="4" class="text-center">
                                                <div class="assignments-spinner">
                                                    <i class="fas fa-spinner fa-spin"></i>
                                                    <span>טוען מטלות...</span>
                                                </div>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                            <div class="table-pagination" id="assignments-pagination" style="display: none;">
                                <a href="#" class="table-pagination__arrow table-pagination__arrow--prev">
                                    <svg width="8" height="14" viewBox="0 0 8 14" fill="none"><path d="M7 1L1 7L7 13" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                </a>
                                <a href="#" class="table-pagination__number active">1</a>
                                <a href="#" class="table-pagination__number">2</a>
                                <a href="#" class="table-pagination__number">3</a>
                                <a href="#" class="table-pagination__arrow table-pagination__arrow--next">
                                    <svg width="8" height="14" viewBox="0 0 8 14" fill="none"><path d="M1 1L7 7L1 13" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="assignment-upload-overlay" id="assignment-upload-modal" style="display: none;">
    <div class="assignment-upload-modal">
        <div class="assignment-upload-modal__header">
            <a href="#" class="assignment-upload-modal__back" id="modal-close-btn">
                <span>חזרה למטלות הניסוח</span>
                <i class="fas fa-arrow-left"></i>
            </a>
            <h2 class="assignment-upload-modal__title">העלאת קבצים לצורך קבלת משוב</h2>
        </div>
        <div class="assignment-upload-modal__content">
            <div class="assignment-upload-modal__info">
                <div class="assignment-upload-modal__info-row">
                    <span class="assignment-upload-modal__info-label">פרטי המטלה</span>
                    <span class="assignment-upload-modal__info-value" id="modal-assignment-name"></span>
                </div>
                <p class="assignment-upload-modal__instructions">יש לכתוב בכתב יד, ולהעלות את המטלה סרוקה באופן ברור, בקובץ <strong>PDF</strong> אחד המכיל שני עמודים סרוקים (לאותו כיוון).</p>
            </div>
            <div class="assignment-upload-modal__dropzone" id="upload-dropzone">
                <div class="assignment-upload-modal__dropzone-content" id="dropzone-default">
                    <i class="fas fa-cloud-upload-alt assignment-upload-modal__icon"></i>
                    <p class="assignment-upload-modal__dropzone-text">ניתן לגרור את הקבצים לכאן</p>
                    <span class="assignment-upload-modal__dropzone-or">או</span>
                    <button type="button" class="assignment-upload-modal__select-btn" id="select-file-btn">לבחור קובץ להעלאה</button>
                    <p class="assignment-upload-modal__dropzone-hint error-text">ניתן להעלות רק קובץ PDF</p>
                </div>
                <div class="assignment-upload-modal__dropzone-content assignment-upload-modal__dropzone-selected" id="dropzone-selected" style="display: none;">
                    <i class="fas fa-file-alt assignment-upload-modal__icon-file"></i>
                    <div class="assignment-upload-modal__file-info">
                        <button type="button" class="assignment-upload-modal__file-remove" id="remove-file-btn"><i class="fas fa-times-circle"></i></button>
                        <span class="assignment-upload-modal__file-name" id="file-name"></span>
                    </div>
                    <button type="button" class="assignment-upload-modal__submit" id="submit-upload-btn">שליחה לבדיקה</button>
                </div>
                <input type="file" id="file-input" accept=".pdf" style="display: none;">
            </div>
        </div>
    </div>
    <input type="hidden" id="modal-assignment-id" value="">
    <input type="hidden" id="modal-answer-id" value="">
    <input type="hidden" id="modal-course-id" value="">
</div>

<?php include_once($template_path . 'extender-footer.php'); ?>
<script>
(function($) {
    var currentFilter = 'all';
    var currentPage = 1;
    var perPage = 10;
    var selectedFile = null;

    function loadAssignments(filter, page) {
        currentFilter = filter || 'all';
        currentPage = page || 1;
        
        $('#assignments-tbody').html(
            '<tr class="loading-row">' +
                '<td colspan="4" class="text-center">' +
                    '<div class="assignments-spinner">' +
                        '<i class="fas fa-spinner fa-spin"></i>' +
                        '<span>טוען מטלות...</span>' +
                    '</div>' +
                '</td>' +
            '</tr>'
        );

        $.ajax({
            url: ld_interactive_data.root + 'ld-assignment/v1/user-assignments',
            method: 'GET',
            data: { filter: currentFilter, page: currentPage, per_page: perPage },
            beforeSend: function(xhr) {
                xhr.setRequestHeader('X-WP-Nonce', ld_interactive_data.nonce);
            },
            success: function(response) {
                if (response.success && response.html) {
                    $('#assignments-tbody').html(response.html);
                    if (response.pagination_html && response.total_pages > 1) {
                        $('#assignments-pagination').html(response.pagination_html).show();
                    } else {
                        $('#assignments-pagination').hide();
                    }
                } else {
                    $('#assignments-tbody').html(
                        '<tr><td colspan="4" class="text-center"><p>לא נמצאו מטלות</p></td></tr>'
                    );
                    $('#assignments-pagination').hide();
                }
            },
            error: function() {
                $('#assignments-tbody').html(
                    '<tr><td colspan="4" class="text-center"><p>שגיאה בטעינת המטלות</p></td></tr>'
                );
                $('#assignments-pagination').hide();
            }
        });
    }

    function toggleAssignmentStatus($statusIcon) {
        if ($statusIcon.data('loading')) {
            return;
        }

        var $row = $statusIcon.closest('tr');
        var assignmentId = $row.data('assignment-id');
        if (!assignmentId) {
            return;
        }

        var nextStatus = $statusIcon.hasClass('active') ? 'pending' : 'completed';

        $statusIcon.data('loading', true).addClass('is-loading');

        $.ajax({
            url: ld_interactive_data.root + 'ld-assignment/v1/toggle-assignment-status',
            method: 'POST',
            data: {
                assignment_id: assignmentId,
                status: nextStatus
            },
            beforeSend: function(xhr) {
                xhr.setRequestHeader('X-WP-Nonce', ld_interactive_data.nonce);
            },
            success: function(response) {
                if (!response || !response.success) {
                    alert((response && response.message) ? response.message : 'שגיאה בעדכון סטטוס המטלה');
                    return;
                }

                var isSolved = response.status === 'completed';
                $statusIcon.toggleClass('active', isSolved);
                $row.attr('data-status', isSolved ? 'solved' : 'unsolved');

                if (response.answer_id) {
                    $row.attr('data-answer-id', response.answer_id);
                }

                if (currentFilter !== 'all') {
                    loadAssignments(currentFilter, currentPage);
                }
            },
            error: function() {
                alert('שגיאה בעדכון סטטוס המטלה');
            },
            complete: function() {
                $statusIcon.data('loading', false).removeClass('is-loading');
            }
        });
    }

    function openUploadModal($btn) {
        var isCompleted = $btn.data('is-completed');
        if (isCompleted !== 1 && isCompleted !== '1') {
            return;
        }
        
        var $row = $btn.closest('tr');
        var assignmentId = $row.data('assignment-id');
        var answerId = $row.data('answer-id');
        var courseId = $row.data('course-id');
        var courseTitle = $row.data('course-title');
        var assignmentName = $row.data('assignment-name');
        
        var pendingModalData = {
            assignmentId: assignmentId,
            answerId: answerId,
            courseId: courseId,
            courseTitle: courseTitle,
            assignmentName: assignmentName
        };

        $('#modal-assignment-id').val(pendingModalData.assignmentId);
        $('#modal-answer-id').val(pendingModalData.answerId);
        $('#modal-course-id').val(pendingModalData.courseId);
        $('#modal-assignment-name').text(pendingModalData.assignmentName + (pendingModalData.courseTitle ? ' - ' + pendingModalData.courseTitle : ''));
        
        resetUploadForm();
        $('#assignment-upload-modal').fadeIn(200);
        $('body').css('overflow', 'hidden');
    }
    
    function closeIntroPopup() {
        // Kept for backward compatibility in case legacy handlers call it.
    }

    function closeUploadModal() {
        $('#assignment-upload-modal').fadeOut(200);
        $('body').css('overflow', '');
        resetUploadForm();
    }

    function resetUploadForm() {
        selectedFile = null;
        $('#file-input').val('');
        $('#dropzone-default').show();
        $('#dropzone-selected').hide();
        $('#upload-dropzone').removeClass('is-selected');
        $('#submit-upload-btn').text('שליחה לבדיקה');
    }

    function handleFileSelect(file) {
        if (!file) return;
        
        selectedFile = file;
        $('#file-name').text(file.name);
        $('#dropzone-default').hide();
        $('#dropzone-selected').show();
        $('#upload-dropzone').addClass('is-selected');
    }

    function uploadFile() {
        if (!selectedFile) return;
        
        var formData = new FormData();
        formData.append('file', selectedFile);
        formData.append('assignment_id', $('#modal-assignment-id').val());
        formData.append('answer_id', $('#modal-answer-id').val());
        
        var $btn = $('#submit-upload-btn');
        $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> מעלה...');
        
        $.ajax({
            url: ld_interactive_data.root + 'ld-assignment/v1/upload-feedback',
            method: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            beforeSend: function(xhr) {
                xhr.setRequestHeader('X-WP-Nonce', ld_interactive_data.nonce);
            },
            success: function(response) {
                if (response.success) {
                    $btn.html('<i class="fas fa-check"></i> הועלה בהצלחה');
                    setTimeout(function() {
                        closeUploadModal();
                        loadAssignments(currentFilter, currentPage);
                    }, 1500);
                } else {
                    alert(response.message || 'שגיאה בהעלאת הקובץ');
                    $btn.prop('disabled', false).text('שליחה לבדיקה');
                }
            },
            error: function() {
                alert('שגיאה בהעלאת הקובץ');
                $btn.prop('disabled', false).text('שליחה לבדיקה');
            }
        });
    }

    $('input[name="question-filter"]').on('change', function() {
        var filter = $(this).val();
        loadAssignments(filter, 1);
    });

    $(document).on('click', '#assignments-pagination a', function(e) {
        e.preventDefault();
        if ($(this).hasClass('disabled')) return;
        var page = $(this).data('page');
        if (page && page > 0) {
            loadAssignments(currentFilter, page);
        }
    });

    $('#assignment-search').on('keyup', function() {
        var searchTerm = $(this).val().toLowerCase();
        $('#assignments-tbody tr').each(function() {
            var assignmentName = $(this).find('td:nth-child(2) p').text().toLowerCase();
            if (assignmentName.indexOf(searchTerm) > -1 || searchTerm === '') {
                $(this).show();
            } else {
                $(this).hide();
            }
        });
    });

    $(document).on('click', '.btn_upload, .btn_upload_outline', function(e) {
        e.preventDefault();
        openUploadModal($(this));
    });

    $(document).on('click', '.status_icon_toggle', function(e) {
        e.preventDefault();
        toggleAssignmentStatus($(this));
    });

    $(document).on('keydown', '.status_icon_toggle', function(e) {
        if (e.key === 'Enter' || e.key === ' ') {
            e.preventDefault();
            toggleAssignmentStatus($(this));
        }
    });

    $('#modal-close-btn').on('click', function(e) {
        e.preventDefault();
        closeUploadModal();
    });

    $('#assignment-upload-modal').on('click', function(e) {
        if ($(e.target).is('#assignment-upload-modal')) {
            closeUploadModal();
        }
    });

    $('#select-file-btn').on('click', function(e) {
        e.stopPropagation();
        $('#file-input').click();
    });

    $('#dropzone-default').on('click', function() {
        $('#file-input').click();
    });

    $('#file-input').on('change', function() {
        if (this.files && this.files[0]) {
            handleFileSelect(this.files[0]);
        }
    });

    $('#upload-dropzone').on('dragover', function(e) {
        e.preventDefault();
        $(this).addClass('dragover');
    }).on('dragleave drop', function(e) {
        e.preventDefault();
        $(this).removeClass('dragover');
    }).on('drop', function(e) {
        var files = e.originalEvent.dataTransfer.files;
        if (files && files[0]) {
            handleFileSelect(files[0]);
        }
    });

    $('#remove-file-btn').on('click', function(e) {
        e.stopPropagation();
        resetUploadForm();
    });

    $('#submit-upload-btn').on('click', function() {
        uploadFile();
    });

    $(document).ready(function() {
        loadAssignments('all', 1);
    });
})(jQuery);
</script>