/**
 * Video page header auto-hide with mouse trigger
 */
(function() {
    'use strict';
    
    function initVideoPageHeader() {
        if (!document.body.classList.contains('single-video')) {
            return;
        }
        
        const header = document.querySelector('.site-header');
        if (!header) return;
        
        let hasAutoHidden = false;
        let hideTimeout;
        
        // Auto-hide after 2 seconds
        setTimeout(function() {
            header.classList.add('header-hidden');
            hasAutoHidden = true;
        }, 2000);
        
        // Show header when mouse moves near top of screen
        document.addEventListener('mousemove', function(e) {
            if (hasAutoHidden) {
                // Show if mouse is within 100px of top
                if (e.clientY < 100) {
                    header.classList.remove('header-hidden');
                    
                    // Auto-hide again after 3 seconds
                    clearTimeout(hideTimeout);
                    hideTimeout = setTimeout(function() {
                        header.classList.add('header-hidden');
                    }, 3000);
                }
            }
        });
        
        // Also show on touch near top (mobile)
        document.addEventListener('touchstart', function(e) {
            if (hasAutoHidden && e.touches[0].clientY < 100) {
                header.classList.remove('header-hidden');
                
                clearTimeout(hideTimeout);
                hideTimeout = setTimeout(function() {
                    header.classList.add('header-hidden');
                }, 3000);
            }
        });
    }
    
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initVideoPageHeader);
    } else {
        initVideoPageHeader();
    }
})();