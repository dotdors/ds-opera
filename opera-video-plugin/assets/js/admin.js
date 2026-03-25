// assets/js/admin.js
// Admin-side JavaScript for Opera Video Plugin

jQuery(document).ready(function($) {
    // Fetch Video Data button handler
    $('#ovp_fetch_oembed').on('click', function(e) {
        e.preventDefault();
        
        var button = $(this);
        var vimeoUrl = $('#ovp_vimeo_url').val().trim();
        
        if (!vimeoUrl) {
            alert('Please enter a Vimeo URL first.');
            return;
        }
        
        // Show loading state
        button.prop('disabled', true).text('Fetching...');
        
        // Make AJAX request
        $.ajax({
            url: ovp_admin.ajaxurl,
            type: 'POST',
            data: {
            action: 'ovp_fetch_video_data',
            vimeo_url: vimeoUrl,
            post_id: $('#post_ID').val(), // Add this line - gets the current post ID
            nonce: ovp_admin.nonce
        },
            success: function(response) {
                if (response.success) {
                    var data = response.data;
                    
                    // Fill in the form fields with fetched data
                    if (data.title && !$('#title').val()) {
                        $('#title').val(data.title);
                    }
                    
                    if (data.thumbnail_url) {
                        $('#ovp_video_thumbnail').val(data.thumbnail_url);
                    }
                    
                    if (data.duration) {
                        $('#ovp_video_duration').val(data.duration);
                    }
                    
                    if (data.description && !$('#content').val()) {
                        // Handle both TinyMCE and text editor
                        if (typeof tinyMCE !== 'undefined' && tinyMCE.get('content')) {
                            tinyMCE.get('content').setContent(data.description);
                        } else {
                            $('#content').val(data.description);
                        }
                    }
                    
                    // Show success message
                    alert('Video data fetched successfully!');
                    
                    // Update the preview if thumbnail was fetched
                    if (data.thumbnail_url) {
                        updateThumbnailPreview(data.thumbnail_url, data.duration);
                    }
                    
                } else {
                    alert('Error: ' + response.data);
                }
            },
            error: function(xhr, status, error) {
                alert('Network error: ' + error);
            },
            complete: function() {
                // Reset button
                button.prop('disabled', false).text('Fetch Video Data');
            }
        });
    });
    
    // Helper function to update thumbnail preview
    function updateThumbnailPreview(thumbnailUrl, duration) {
        var previewContainer = $('.ovp-video-preview');
        var thumbnailHtml = '<div class="ovp-thumbnail-preview">' +
                           '<img src="' + thumbnailUrl + '" alt="Video thumbnail" style="max-width: 100%; height: auto; border-radius: 4px;">';
        
        if (duration) {
            var minutes = Math.floor(duration / 60);
            var seconds = duration % 60;
            var timeString = minutes + ':' + (seconds < 10 ? '0' : '') + seconds;
            thumbnailHtml += '<div class="ovp-duration-overlay">' + timeString + '</div>';
        }
        
        thumbnailHtml += '</div>';
        
        previewContainer.find('.ovp-thumbnail-preview, .ovp-no-thumbnail').remove();
        previewContainer.append(thumbnailHtml);
    }
    // Auto-fetch oEmbed when Vimeo URL changes
    $('#ovp_vimeo_url').on('blur', function() {
        var url = $(this).val();
        var $fetchButton = $('#ovp_fetch_oembed');
        
        // Only auto-fetch if setting is enabled and URL looks valid
        if (url && url.includes('vimeo.com') && $fetchButton.length) {
            // Check if auto-fetch is enabled (this would come from localized script)
            if (typeof ovp_admin.auto_fetch_oembed !== 'undefined' && ovp_admin.auto_fetch_oembed) {
                $fetchButton.trigger('click');
            }
        }
    });
    
    // Enhanced production selector with search
    if ($('#ovp_production_select').length) {
        $('#ovp_production_select').select2({
            placeholder: 'Search for a production...',
            allowClear: true,
            width: '100%'
        });
    }
    
    // Video category management
    $('.ovp-category-toggle').on('change', function() {
        var $container = $(this).closest('.ovp-categories-container');
        var checkedCount = $container.find('input:checked').length;
        
        if (checkedCount === 0) {
            $container.find('.ovp-no-categories-warning').show();
        } else {
            $container.find('.ovp-no-categories-warning').hide();
        }
    });
    
    // Bulk operations for video management
    $('#ovp-bulk-action').on('change', function() {
        var action = $(this).val();
        var $options = $('.ovp-bulk-options');
        
        $options.hide();
        if (action) {
            $options.filter('[data-action="' + action + '"]').show();
        }
    });
    
    // Video preview in admin
    $('.ovp-preview-video').on('click', function(e) {
        e.preventDefault();
        var videoId = $(this).data('video-id');
        var $modal = $('#ovp-video-preview-modal');
        
        if ($modal.length === 0) {
            $('body').append('<div id="ovp-video-preview-modal" class="ovp-modal"><div class="ovp-modal-content"><span class="ovp-close">&times;</span><div class="ovp-modal-body"></div></div></div>');
            $modal = $('#ovp-video-preview-modal');
        }
        
        $modal.find('.ovp-modal-body').html('<iframe src="https://player.vimeo.com/video/' + videoId + '" width="100%" height="400" frameborder="0" allowfullscreen></iframe>');
        $modal.show();
    });
    
    // Close modal
    $(document).on('click', '.ovp-close, .ovp-modal', function(e) {
        if (e.target === this) {
            $('.ovp-modal').hide().find('.ovp-modal-body').empty();
        }
    });
    
    // Escape key to close modal
    $(document).on('keyup', function(e) {
        if (e.keyCode === 27) { // ESC key
            $('.ovp-modal').hide().find('.ovp-modal-body').empty();
        }
    });
    
    // Copy shortcode functionality
    $('.ovp-copy-shortcode').on('click', function(e) {
        e.preventDefault();
        var shortcode = $(this).data('shortcode');
        var $temp = $('<input>');
        
        $('body').append($temp);
        $temp.val(shortcode).select();
        document.execCommand('copy');
        $temp.remove();
        
        // Show feedback
        var $button = $(this);
        var originalText = $button.text();
        $button.text('Copied!').addClass('copied');
        
        setTimeout(function() {
            $button.text(originalText).removeClass('copied');
        }, 2000);
    });
    
    // Access level change handler
    $('#ovp_access_level').on('change', function() {
        var level = $(this).val();
        var $membershipRow = $('tr').has('input[name="ovp_membership_levels[]"]');
        
        if (level === 'free') {
            $membershipRow.hide();
        } else {
            $membershipRow.show();
        }
    }).trigger('change');
    
    // Validate Vimeo URLs - UPDATED TO SUPPORT LIVE EVENTS
    $('#ovp_vimeo_url').on('blur', function() {
        var url = $(this).val();
        var $feedback = $(this).next('.ovp-url-feedback');
        
        if ($feedback.length === 0) {
            $feedback = $('<div class="ovp-url-feedback"></div>');
            $(this).after($feedback);
        }
        
        if (url) {
            // Check for live events first (more specific)
            if (url.match(/vimeo\.com\/event\/(\d+)/)) {
                $feedback.html('<span style="color: green;">✓ Valid Vimeo Live Event URL</span>');
            }
            // Then check for regular videos
            else if (url.match(/vimeo\.com\/(?:video\/)?(\d+)/)) {
                $feedback.html('<span style="color: green;">✓ Valid Vimeo Video URL</span>');
            } else {
                $feedback.html('<span style="color: red;">✗ Invalid Vimeo URL format sad noises</span>');
            }
        } else {
            $feedback.empty();
        }
    });
    
    // Production video list sorting
    if ($('.ovp-production-videos').length) {
        $('.ovp-production-videos').sortable({
            handle: '.ovp-sort-handle',
            placeholder: 'ovp-sort-placeholder',
            update: function(event, ui) {
                var order = $(this).sortable('toArray', { attribute: 'data-video-id' });
                
                $.ajax({
                    url: ovp_admin.ajaxurl,
                    type: 'POST',
                    data: {
                        action: 'ovp_update_video_order',
                        production_id: $(this).data('production-id'),
                        video_order: order,
                        nonce: ovp_admin.nonce
                    },
                    success: function(response) {
                        if (response.success) {
                            // Show success message
                            $('.ovp-order-success').show().delay(3000).fadeOut();
                        }
                    }
                });
            }
        });
    }
    
    // Conditional field display
    $('.ovp-conditional-field').each(function() {
        var $field = $(this);
        var condition = $field.data('condition');
        var conditionField = $field.data('condition-field');
        var conditionValue = $field.data('condition-value');
        
        function toggleConditionalField() {
            var currentValue = $('[name="' + conditionField + '"]').val();
            
            if (condition === 'equals' && currentValue === conditionValue) {
                $field.show();
            } else if (condition === 'not-equals' && currentValue !== conditionValue) {
                $field.show();
            } else {
                $field.hide();
            }
        }
        
        $('[name="' + conditionField + '"]').on('change', toggleConditionalField);
        toggleConditionalField(); // Initial state
    });
    
    // Character counter for text areas
    $('.ovp-char-counter').each(function() {
        var $textarea = $(this);
        var maxLength = $textarea.attr('maxlength');
        var $counter = $('<div class="ovp-counter-display">' + $textarea.val().length + ' / ' + maxLength + ' characters</div>');
        
        $textarea.after($counter);
        
        $textarea.on('input', function() {
            var currentLength = $(this).val().length;
            $counter.text(currentLength + ' / ' + maxLength + ' characters');
            
            if (currentLength > maxLength * 0.9) {
                $counter.addClass('ovp-counter-warning');
            } else {
                $counter.removeClass('ovp-counter-warning');
            }
        });
    });
    
});