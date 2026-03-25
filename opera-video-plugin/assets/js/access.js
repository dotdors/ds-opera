// assets/js/access.js
jQuery(document).ready(function($) {
    
    // Handle preview timer for restricted videos
    $('.ovp-preview-player').each(function() {
        var $container = $(this);
        var duration = parseInt($container.data('duration')) * 1000; // Convert to milliseconds
        var $overlay = $container.find('.ovp-preview-overlay');
        
        if (duration > 0) {
            setTimeout(function() {
                $overlay.fadeIn();
                $container.find('iframe').css('pointer-events', 'none');
            }, duration);
        }
    });
    
    // Handle login/signup links
    $('.ovp-login-link, .ovp-login-btn').on('click', function(e) {
        // Could redirect to custom login page or modal
        // For now, just use default WordPress login
    });
    
    $('.ovp-signup-link, .ovp-signup-btn').on('click', function(e) {
        e.preventDefault();
        // Redirect to membership signup page
        // This would be configured based on your membership plugin
        alert('Membership signup functionality to be configured');
    });
    
    // Video analytics (track when users start/stop videos)
    if (typeof Vimeo !== 'undefined') {
        $('iframe[src*="vimeo.com"]').each(function() {
            var iframe = this;
            var player = new Vimeo.Player(iframe);
            
            player.on('play', function() {
                // Track video play event
                if (typeof gtag !== 'undefined') {
                    gtag('event', 'video_play', {
                        'video_title': document.title,
                        'video_url': window.location.href
                    });
                }
            });
            
            player.on('ended', function() {
                // Track video completion
                if (typeof gtag !== 'undefined') {
                    gtag('event', 'video_complete', {
                        'video_title': document.title,
                        'video_url': window.location.href
                    });
                }
            });
        });
    }
});