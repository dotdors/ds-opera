/**
 * Side Sliding Menu - Opera Video Plugin
 * Handles menu toggle, overlay, and close behaviors
 * 
 * IMPORTANT: Uses requestAnimationFrame for initialization to handle browser timing differences.
 * Edge/Chromium can execute scripts before DOM elements are fully parsed, causing race conditions.
 * The safeInit() function keeps checking until elements exist before initializing event listeners.
 */

(function() {
    'use strict';

    let menuOverlay = null;
    
    /**
     * Create overlay backdrop
     */
    function createOverlay() {
        if (menuOverlay) return menuOverlay;
        
        menuOverlay = document.createElement('div');
        menuOverlay.className = 'menu-overlay';
        document.body.appendChild(menuOverlay);
        
        // Click overlay to close menu
        menuOverlay.addEventListener('click', closeMenu);
        
        return menuOverlay;
    }
    
    /**
     * Open the slide-out menu
     */
    function openMenu() {
        const navigation = document.querySelector('.main-navigation');
        const menuToggle = document.querySelector('.mobile-menu-toggle');
        const overlay = createOverlay();
        
        if (navigation && menuToggle) {
            navigation.classList.add('mobile-menu-open');
            menuToggle.classList.add('active');
            document.body.classList.add('mobile-menu-open');
            menuToggle.setAttribute('aria-expanded', 'true');
            
            // Show overlay
            if (overlay) {
                overlay.classList.add('active');
            }
        }
    }
    
    /**
     * Close the slide-out menu
     */
    function closeMenu() {
        const navigation = document.querySelector('.main-navigation');
        const menuToggle = document.querySelector('.mobile-menu-toggle');
        const overlay = document.querySelector('.menu-overlay');
        
        if (navigation && menuToggle) {
            navigation.classList.remove('mobile-menu-open');
            menuToggle.classList.remove('active');
            document.body.classList.remove('mobile-menu-open');
            menuToggle.setAttribute('aria-expanded', 'false');
            
            // Hide overlay
            if (overlay) {
                overlay.classList.remove('active');
            }
        }
    }
    
    /**
     * Toggle menu open/closed state
     */
    function toggleMenu() {
        const navigation = document.querySelector('.main-navigation');
        
        if (navigation && navigation.classList.contains('mobile-menu-open')) {
            closeMenu();
        } else {
            openMenu();
        }
    }
    
    /**
     * Initialize menu functionality - bind all event listeners
     * Only runs once elements are confirmed to exist in DOM
     */
    function initMenu() {
        const menuToggle = document.querySelector('.mobile-menu-toggle');
        const navigation = document.querySelector('.main-navigation');
        
        if (!menuToggle || !navigation) {
            console.warn('Menu elements not found');
            return;
        }
        
        // Prevent double initialization if called multiple times
        if (navigation.hasAttribute('data-menu-initialized')) {
            return;
        }
        navigation.setAttribute('data-menu-initialized', 'true');
        
        // Create overlay element
        createOverlay();
        
        // Toggle button click
        menuToggle.addEventListener('click', function(e) {
            e.stopPropagation();
            toggleMenu();
        });
        
        // Close menu when clicking on a link
        const menuLinks = navigation.querySelectorAll('a');
        menuLinks.forEach(link => {
            link.addEventListener('click', function() {
                closeMenu();
            });
        });
        
        // Close menu on escape key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeMenu();
            }
        });
        
        // Click outside to close - click on body
        document.addEventListener('click', function(e) {
            const isMenuOpen = navigation.classList.contains('mobile-menu-open');
            const clickedInsideMenu = navigation.contains(e.target);
            const clickedToggle = menuToggle.contains(e.target);
            
            if (isMenuOpen && !clickedInsideMenu && !clickedToggle) {
                closeMenu();
            }
        });
        
        // Prevent menu clicks from bubbling
        navigation.addEventListener('click', function(e) {
            e.stopPropagation();
        });
    }
    
    /**
     * Safe initialization with timing fix for Edge/Chromium browsers
     * 
     * RACE CONDITION FIX:
     * Edge can execute scripts microseconds before DOM elements are parsed.
     * This function uses requestAnimationFrame() to keep checking until both
     * menu elements exist before binding event listeners.
     * 
     * requestAnimationFrame() is preferred over setTimeout() because:
     * - Syncs with browser's render cycle (more efficient)
     * - Automatically pauses when tab is hidden (better performance)
     * - Non-blocking and won't cause repaints
     * 
     * This pattern is useful anytime you need to wait for:
     * - Dynamically loaded content
     * - AJAX-loaded elements
     * - Lazy-loaded sections
     * - Elements that may not exist at script execution time
     */
    function safeInit() {
        if (document.querySelector('.mobile-menu-toggle') && 
            document.querySelector('.main-navigation')) {
            initMenu();
        } else {
            // Elements not ready yet, check again on next frame
            requestAnimationFrame(safeInit);
        }
    }
    
    /**
     * Initialize on both DOMContentLoaded and immediately (if already loaded)
     * This catches both early and late script execution scenarios
     */
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', safeInit);
    } else {
        safeInit();
    }
    
})();
