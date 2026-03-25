// JavaScript for Opera Homepage Logo Overlay
// Add this to your ds-theme-customizations plugin

(function() {
    'use strict';

    // Only run on homepage
    if (!document.body.classList.contains('home') && !document.body.classList.contains('front-page')) {
        return;
    }

    let logoOverlay = null;
    let hasInteracted = false;
    const header = document.getElementById('masthead');

    function forceHideHeader() {
        // Hide header immediately
        if (header) {
            header.style.transform = 'translateY(-100%)';
            header.style.opacity = '0';
            header.style.visibility = 'hidden';
            header.style.transition = 'all 0.6s ease-in-out';
            header.classList.add('header-hidden');
        }
    }

    function showHeader() {
        // Show header with slide down animation
        if (header) {
            setTimeout(() => {
                header.style.transform = 'translateY(0)';
                header.style.opacity = '1';
                header.style.visibility = 'visible';
                header.classList.remove('header-hidden');
            }, 300); // Small delay after logo starts shrinking
        }
    }

    function createLogoOverlay() {
        // Create the overlay container
        logoOverlay = document.createElement('div');
        logoOverlay.className = 'opera-logo-overlay';
        
        // Create the logo container
        const logoContainer = document.createElement('div');
        logoContainer.className = 'logo-container';
        
        // Create the logo image using the localized data from PHP
        const logoImg = document.createElement('img');
        logoImg.src = (typeof operaLogoData !== 'undefined' && operaLogoData.logoUrl) 
            ? operaLogoData.logoUrl 
            : '/wp-content/themes/dandysite/assets/images/logo.svg'; // fallback
        logoImg.alt = 'Opera Logo';
        logoImg.style.width = '100%';
        logoImg.style.height = 'auto';
        
        // Handle image load error - fallback to trying different paths
        logoImg.onerror = function() {
            console.log('Logo failed to load from:', logoImg.src);
            // Try alternative paths
            const altPaths = [
                (typeof operaLogoData !== 'undefined' && operaLogoData.themeDir) 
                    ? operaLogoData.themeDir + '/assets/images/logo.svg' 
                    : null,
                '/wp-content/themes/dandysite/assets/images/logo.svg',
                '/assets/images/logo.svg',
                '/wp-content/uploads/logo.svg'
            ].filter(path => path !== null);
            
            console.log('Trying alternative paths:', altPaths);
            if (altPaths.length > 0) {
                logoImg.src = altPaths[0];
                // Remove the used path and set up for next attempt
                altPaths.shift();
                if (altPaths.length > 0) {
                    logoImg.onerror = () => {
                        logoImg.src = altPaths[0];
                    };
                }
            }
        };
        
        logoContainer.appendChild(logoImg);
        logoOverlay.appendChild(logoContainer);
        
        // Add to body
        document.body.appendChild(logoOverlay);
        document.body.classList.add('opera-homepage');
        
        return logoOverlay;
    }

    function hideLogoOverlay() {
        if (!logoOverlay || hasInteracted) return;
        
        hasInteracted = true;
        logoOverlay.classList.add('hidden');
        document.body.classList.add('logo-hidden');
        
        // Show header after logo starts shrinking
        showHeader();
        
        // Remove overlay after animation completes
        setTimeout(() => {
            if (logoOverlay && logoOverlay.parentNode) {
                logoOverlay.parentNode.removeChild(logoOverlay);
            }
        }, 800); // Match CSS transition duration
    }

    // Initialize when DOM is ready
    function init() {
        // Force hide header immediately
        forceHideHeader();
        
        createLogoOverlay();
        
        // Set up interaction listeners
        const interactionEvents = [
            'click', 
            'touchstart', 
            'keydown', 
            'wheel', 
            'scroll',
            //'mousemove'
        ];
        
        let mouseMoveTimeout;
        
        interactionEvents.forEach(event => {
            if (event === 'mousemove') {
                // Debounce mousemove to avoid triggering on tiny movements
                document.addEventListener(event, function() {
                    clearTimeout(mouseMoveTimeout);
                    mouseMoveTimeout = setTimeout(() => {
                        hideLogoOverlay();
                    }, 100);
                }, { once: true, passive: true });
            } else {
                document.addEventListener(event, hideLogoOverlay, { once: true, passive: true });
            }
        });
        
        // Auto-hide after 8 seconds as fallback
        setTimeout(() => {
            hideLogoOverlay();
        }, 8000);
    }

    // Also try to hide header even before DOM ready
    if (document.getElementById('masthead')) {
        const earlyHeader = document.getElementById('masthead');
        earlyHeader.style.transform = 'translateY(-100%)';
        earlyHeader.style.opacity = '0';
        earlyHeader.style.visibility = 'hidden';
    }

    // Wait for DOM to be ready
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }

})();