/**
 * Frontend Login AJAX Handler
 * File: assets/js/frontend-login.js
 */

(function($) {
    'use strict';
    
    $(document).ready(function() {
        const $form = $('#ovpFrontendLoginForm');
        const $messageContainer = $('#ovpLoginMessage');
        
        if (!$form.length) {
            return;
        }
        
        /**
         * Display message to user
         */
        function showMessage(message, type) {
            $messageContainer
                .removeClass('ovp-form-error ovp-form-success')
                .addClass(type === 'error' ? 'ovp-form-error' : 'ovp-form-success')
                .html(message)
                .slideDown(200);
        }
        
        /**
         * Clear message
         */
        function clearMessage() {
            $messageContainer.slideUp(200, function() {
                $(this).html('').removeClass('ovp-form-error ovp-form-success');
            });
        }
        
        /**
         * Set loading state
         */
        function setLoading(isLoading) {
            if (isLoading) {
                $form.addClass('is-loading');
                $form.find('button[type="submit"]').prop('disabled', true);
            } else {
                $form.removeClass('is-loading');
                $form.find('button[type="submit"]').prop('disabled', false);
            }
        }
        
        /**
         * Handle form submission
         */
        $form.on('submit', function(e) {
            e.preventDefault();
            
            clearMessage();
            setLoading(true);
            
            const formData = {
                action: 'ovp_frontend_login',
                nonce: ovpLogin.nonce,
                user_email: $('#ovp_user_email').val(),
                user_password: $('#ovp_user_password').val(),
                remember_me: $('#ovp_remember_me').is(':checked') ? '1' : '0',
                redirect_to: $form.find('input[name="redirect_to"]').val() || ''
            };
            
            $.ajax({
                url: ovpLogin.ajaxurl,
                type: 'POST',
                data: formData,
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        showMessage(response.data.message, 'success');
                        
                        // Redirect after short delay
                        setTimeout(function() {
                            window.location.href = response.data.redirect;
                        }, 1000);
                    } else {
                        showMessage(response.data.message, 'error');
                        setLoading(false);
                    }
                },
                error: function(xhr, status, error) {
                    showMessage('An error occurred. Please try again.', 'error');
                    setLoading(false);
                    console.error('Login error:', error);
                }
            });
        });
        
        /**
         * Clear message when user starts typing
         */
        $form.find('input').on('input', function() {
            if ($messageContainer.is(':visible')) {
                clearMessage();
            }
        });
    });
    
})(jQuery);
