/**
 * Admin JavaScript for CSV Import
 */

jQuery(document).ready(function ($) {
    var $form = $('#csv-import-form');
    var $importButton = $('#import-button');
    var $importProgress = $('#import-progress');
    var $importResults = $('#import-results');
    var $importStatus = $('#import-status');
    var $importSummary = $('#import-summary');
    var $importErrors = $('#import-errors');
    var $progressBar = $('.progress-bar');

    $form.on('submit', function (e) {
        e.preventDefault();

        if ($('#import_mode').val() === 'replace') {
            if (!confirm(ldInteractiveAdmin.strings.confirmReplace)) {
                return false;
            }
        }

        var files = $('#csv_file')[0].files;
        if (files.length === 0) {
            alert('Please select at least one file.');
            return false;
        }

        $importButton.prop('disabled', true);
        $importProgress.show();
        $importResults.hide();
        $importSummary.html('');
        $importErrors.html('');

        var totalFiles = files.length;
        var currentFileIndex = 0;
        var allResults = [];

        function processNextFile() {
            if (currentFileIndex >= totalFiles) {
                showFinalResults();
                return;
            }

            var file = files[currentFileIndex];
            var fileProgress = Math.round(((currentFileIndex) / totalFiles) * 100);
            $progressBar.css('width', fileProgress + '%');
            $importStatus.text('Processing file ' + (currentFileIndex + 1) + ' of ' + totalFiles + ': ' + file.name);

            var formData = new FormData();
            formData.append('action', 'ld_process_csv_import');
            formData.append('nonce', ldInteractiveAdmin.nonce);
            formData.append('csv_file', file);
            formData.append('import_mode', $('#import_mode').val());
            formData.append('import_type', $('input[name="import_type"]:checked').val());
            formData.append('legislation_file_id', $('#legislation_file_id').val());

            $.ajax({
                url: ldInteractiveAdmin.ajaxUrl,
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                success: function (response) {
                    allResults.push({
                        file: file.name,
                        success: response.success,
                        data: response.data
                    });
                    currentFileIndex++;
                    processNextFile();
                },
                error: function (xhr, status, error) {
                    console.log(xhr, status, error);
                    allResults.push({
                        file: file.name,
                        success: false,
                        data: { message: 'Error: ' + error }
                    });
                    currentFileIndex++;
                    processNextFile();
                }
            });
        }

        function showFinalResults() {
            $progressBar.css('width', '100%');
            $importStatus.text(ldInteractiveAdmin.strings.importComplete);

            var successCount = 0;
            var errorCount = 0;
            var totalImported = 0;
            var totalSkipped = 0;
            var summaryHtml = '';
            var logHtml = '<h4>Import Details</h4><div class="import-log"><ul>';

            $.each(allResults, function (index, result) {
                if (result.success) {
                    successCount++;
                    totalImported += result.data.imported || 0;
                    totalSkipped += result.data.skipped || 0;
                    logHtml += '<li class="success"><strong>' + result.file + '</strong>: ' + result.data.message + '</li>';
                } else {
                    errorCount++;
                    logHtml += '<li class="error"><strong>' + result.file + '</strong>: ' + result.data.message + '</li>';
                }
            });

            logHtml += '</ul></div>';

            if (errorCount === 0) {
                summaryHtml = '<div class="notice notice-success"><p>';
                summaryHtml += 'All ' + totalFiles + ' files imported successfully. ';
                summaryHtml += 'Total Questions Imported: ' + totalImported + ', Skipped: ' + totalSkipped;
                summaryHtml += '</p></div>';
            } else if (successCount === 0) {
                summaryHtml = '<div class="notice notice-error"><p>';
                summaryHtml += 'All ' + totalFiles + ' files failed to import.';
                summaryHtml += '</p></div>';
            } else {
                summaryHtml = '<div class="notice notice-warning"><p>';
                summaryHtml += successCount + ' of ' + totalFiles + ' files imported successfully. ';
                summaryHtml += 'Total Questions Imported: ' + totalImported + ', Skipped: ' + totalSkipped;
                summaryHtml += '</p></div>';
            }

            $importSummary.html(summaryHtml);
            $importErrors.html(logHtml);
            $importResults.show();
            $importButton.prop('disabled', false);
        }

        processNextFile();
    });

    $('#download-sample-csv').on('click', function (e) {
        e.preventDefault();

        var data = {
            action: 'ld_download_sample_csv',
            nonce: ldInteractiveAdmin.nonce
        };

        var $form = $('<form>', {
            'method': 'POST',
            'action': ldInteractiveAdmin.ajaxUrl
        });

        $.each(data, function (key, value) {
            $form.append($('<input>', {
                'type': 'hidden',
                'name': key,
                'value': value
            }));
        });

        $('body').append($form);
        $form.submit();
        $form.remove();
    });

    $('input[name="import_type"]').on('change', function () {
        if ($(this).val() === 'exam') {
            $('#legislation-file-row').show();
        } else {
            $('#legislation-file-row').hide();
            $('#legislation_file_id').val('');
            $('#legislation_file_preview').html('');
            $('#remove_legislation_btn').hide();
        }
    });

    var legislationMediaUploader;

    $('#upload_legislation_btn').on('click', function (e) {
        e.preventDefault();

        if (legislationMediaUploader) {
            legislationMediaUploader.open();
            return;
        }

        legislationMediaUploader = wp.media({
            title: 'Select Legislation File',
            button: {
                text: 'Use this file'
            },
            library: {
                type: ['application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document']
            },
            multiple: false
        });

        legislationMediaUploader.on('select', function () {
            var attachment = legislationMediaUploader.state().get('selection').first().toJSON();

            $('#legislation_file_id').val(attachment.id);

            $('#legislation_file_preview').html(
                '<div style="padding: 10px; background: #f0f0f0; border-radius: 4px; display: inline-block;">' +
                '<strong>' + attachment.filename + '</strong> ' +
                '</div>'
            );

            $('#remove_legislation_btn').show();
        });

        legislationMediaUploader.open();
    });

    $('#remove_legislation_btn').on('click', function (e) {
        e.preventDefault();
        $('#legislation_file_id').val('');
        $('#legislation_file_preview').html('');
        $(this).hide();
    });
});