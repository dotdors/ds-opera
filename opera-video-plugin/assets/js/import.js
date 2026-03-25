// assets/js/import.js
// Import functionality for Opera Video Plugin

jQuery(document).ready(function($) {
    
    $('#ovp-import-form').on('submit', function(e) {
        e.preventDefault();
        
        var formData = new FormData();
        var fileInput = $('#csv_file')[0];
        
        // Validate file selection
        if (!fileInput.files.length) {
            alert('Please select a CSV file first.');
            return;
        }
        
        // Validate file type
        var fileName = fileInput.files[0].name;
        if (!fileName.toLowerCase().endsWith('.csv')) {
            alert('Please select a CSV file.');
            return;
        }
        
        // Prepare form data
        formData.append('action', 'ovp_process_import');
        formData.append('nonce', ovp_import.nonce);
        formData.append('csv_file', fileInput.files[0]);
        formData.append('update_existing', $('#update_existing').is(':checked') ? '1' : '0');
        formData.append('default_status', $('#default_status').val());
        formData.append('default_access', $('#default_access').val());
        formData.append('auto_fetch_metadata', $('#auto_fetch_metadata').is(':checked') ? '1' : '0');
        
        // Debug: Log what we're sending
        console.log('Sending auto_fetch_metadata:', $('#auto_fetch_metadata').is(':checked') ? '1' : '0');
        console.log('Checkbox exists:', $('#auto_fetch_metadata').length > 0);
        console.log('All form data being sent:', {
            update_existing: $('#update_existing').is(':checked') ? '1' : '0',
            default_status: $('#default_status').val(),
            default_access: $('#default_access').val(),
            auto_fetch_metadata: $('#auto_fetch_metadata').is(':checked') ? '1' : '0'
        });
        
        // Show progress section
        $('#import-progress').show();
        $('#import-results').hide();
        $('.progress-fill').css('width', '0%');
        $('.progress-text').text('Starting import...');
        $('#import-log').empty();
        
        // Disable form
        $('#ovp-import-form input, #ovp-import-form button, #ovp-import-form select').prop('disabled', true);
        
        // Start import
        $.ajax({
            url: ovp_import.ajaxurl,
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            timeout: 300000, // 5 minutes
            xhr: function() {
                var xhr = new window.XMLHttpRequest();
                // Upload progress (for large files)
                xhr.upload.addEventListener('progress', function(evt) {
                    if (evt.lengthComputable) {
                        var percentComplete = (evt.loaded / evt.total) * 50; // Upload is 50% of progress
                        $('.progress-fill').css('width', percentComplete + '%');
                        $('.progress-text').text('Uploading file... ' + Math.round(percentComplete) + '%');
                    }
                }, false);
                return xhr;
            },
            success: function(response) {
                console.log('Import response:', response);
                if (response.success) {
                    showImportResults(response.data);
                } else {
                    showImportError(response.data);
                }
            },
            error: function(xhr, status, error) {
                console.log('Import error:', xhr.responseText);
                showImportError('Import failed: ' + error);
            },
            complete: function() {
                // Re-enable form
                $('#ovp-import-form input, #ovp-import-form button, #ovp-import-form select').prop('disabled', false);
            }
        });
    });
    
    function showImportResults(data) {
        $('.progress-fill').css('width', '100%');
        $('.progress-text').text('Import completed!');
        
        // Show results summary
        var summary = '<div class="notice notice-success"><p>';
        summary += '<strong>Import Summary:</strong><br>';
        summary += 'Total Rows: ' + data.total_rows + '<br>';
        summary += 'Videos Created: ' + data.created + '<br>';
        summary += 'Videos Updated: ' + data.updated + '<br>';
        summary += 'Productions Created: ' + data.productions_created + '<br>';
        summary += 'Skipped: ' + data.skipped + '<br>';
        summary += 'Errors: ' + data.errors;
        summary += '</p></div>';
        
        $('#results-summary').html(summary);
        
        // Show log entries
        if (data.log && data.log.length > 0) {
            var logHtml = '';
            data.log.forEach(function(entry) {
                logHtml += '<div class="log-entry log-' + entry.type + '">';
                logHtml += entry.message;
                logHtml += '</div>';
            });
            $('#import-log').html(logHtml);
        }
        
        // Show detailed results if there were errors
        if (data.errors > 0 && data.details) {
            var detailsHtml = '<h4>Detailed Results:</h4><table class="wp-list-table widefat striped">';
            detailsHtml += '<thead><tr><th>Row</th><th>Title</th><th>Result</th></tr></thead><tbody>';
            
            data.details.forEach(function(detail) {
                var rowClass = detail.result.success ? 'success' : 'error';
                detailsHtml += '<tr class="' + rowClass + '">';
                detailsHtml += '<td>' + detail.row + '</td>';
                detailsHtml += '<td>' + detail.title + '</td>';
                detailsHtml += '<td>' + detail.result.message + '</td>';
                detailsHtml += '</tr>';
            });
            
            detailsHtml += '</tbody></table>';
            $('#results-details').html(detailsHtml);
        }
        
        $('#import-results').show();
        
        // Scroll to results
        $('html, body').animate({
            scrollTop: $('#import-results').offset().top - 50
        }, 500);
    }
    
    function showImportError(errorMessage) {
        $('.progress-fill').css('width', '100%').css('background', '#dc3232');
        $('.progress-text').text('Import failed!');
        
        var errorHtml = '<div class="notice notice-error"><p>';
        errorHtml += '<strong>Import Error:</strong><br>';
        errorHtml += errorMessage;
        errorHtml += '</p></div>';
        
        $('#results-summary').html(errorHtml);
        $('#import-results').show();
        
        // Add error to log
        $('#import-log').html('<div class="log-entry log-error">' + errorMessage + '</div>');
    }
    
    // File input change handler - show file info
    $('#csv_file').on('change', function() {
        var fileInput = this;
        var $info = $('#file-info');
        
        if ($info.length === 0) {
            $info = $('<div id="file-info" style="margin-top: 10px; padding: 10px; background: #f9f9f9; border: 1px solid #ddd;"></div>');
            $(this).parent().append($info);
        }
        
        if (fileInput.files.length > 0) {
            var file = fileInput.files[0];
            var fileSize = (file.size / 1024).toFixed(2) + ' KB';
            
            $info.html('<strong>Selected file:</strong> ' + file.name + ' (' + fileSize + ')');
            
            // Try to preview first few rows
            if (file.size < 1024 * 1024) { // Only for files under 1MB
                var reader = new FileReader();
                reader.onload = function(e) {
                    var csv = e.target.result;
                    var lines = csv.split('\n').slice(0, 3); // First 3 lines
                    
                    if (lines.length > 1) {
                        $info.append('<br><strong>Preview:</strong><br><pre style="font-size: 11px; margin: 5px 0;">' + lines.join('\n') + '</pre>');
                    }
                };
                reader.readAsText(file);
            }
        } else {
            $info.empty();
        }
    });
    
    // Clear results when form changes
    $('#ovp-import-form input, #ovp-import-form select').on('change', function() {
        $('#import-results').hide();
        $('#import-progress').hide();
    });
    
});