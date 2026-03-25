/**
 * Carousel JavaScript for Opera Video Plugin
 * Handles hero carousel, landscape carousel, and portrait carousel
 */

(function() {
    'use strict';
    
    /**
     * Hero Carousel (auto-rotating full-width images)
     */
    function initHeroCarousel() {
        const heroCarousels = document.querySelectorAll('[data-carousel="hero"]');
        
        heroCarousels.forEach(carousel => {
            const slides = carousel.querySelectorAll('.ovp-hero-slide');
            const dots = carousel.querySelectorAll('.ovp-hero-dot');
            const prevBtn = carousel.querySelector('.ovp-hero-prev');
            const nextBtn = carousel.querySelector('.ovp-hero-next');
            
            if (slides.length <= 1) return; // No carousel needed
            
            let currentIndex = 0;
            let autoplayInterval;
            
            // Show slide by index
            function showSlide(index) {
                slides.forEach(slide => {
                    slide.classList.remove('active');
                });
                dots.forEach(dot => {
                    dot.classList.remove('active');
                });
                
                if (slides[index]) {
                    slides[index].classList.add('active');
                }
                if (dots[index]) {
                    dots[index].classList.add('active');
                }
                
                currentIndex = index;
            }
            
            // Next slide
            function nextSlide() {
                const next = (currentIndex + 1) % slides.length;
                showSlide(next);
            }
            
            // Previous slide
            function prevSlide() {
                const prev = (currentIndex - 1 + slides.length) % slides.length;
                showSlide(prev);
            }
            
            // Start autoplay
            function startAutoplay() {
                autoplayInterval = setInterval(nextSlide, 20000); // 20 seconds
            }
            
            // Stop autoplay
            function stopAutoplay() {
                clearInterval(autoplayInterval);
            }
            
            // Arrow button events
            if (prevBtn) {
                prevBtn.addEventListener('click', () => {
                    prevSlide();
                    stopAutoplay();
                    startAutoplay(); // Restart autoplay after manual interaction
                });
            }
            
            if (nextBtn) {
                nextBtn.addEventListener('click', () => {
                    nextSlide();
                    stopAutoplay();
                    startAutoplay();
                });
            }
            
            // Dot navigation
            dots.forEach((dot, index) => {
                dot.addEventListener('click', () => {
                    showSlide(index);
                    stopAutoplay();
                    startAutoplay();
                });
            });
            
            // Pause on hover
            carousel.addEventListener('mouseenter', stopAutoplay);
            carousel.addEventListener('mouseleave', startAutoplay);
            
            // Start autoplay
            startAutoplay();
        });
    }
    
    /**
     * Landscape & Portrait Carousels (horizontal scroll with arrows)
     */
    function initScrollCarousels() {
        const carousels = document.querySelectorAll('[data-carousel="landscape"], [data-carousel="portrait"]');
        
        carousels.forEach(carousel => {
            const track = carousel.querySelector('.ovp-carousel-track');
            const prevBtn = carousel.querySelector('.ovp-carousel-prev');
            const nextBtn = carousel.querySelector('.ovp-carousel-next');
            
            if (!track) return;
            
            const scrollAmount = 300; // Pixels to scroll per click
            
            // Update arrow states based on scroll position
            function updateArrows() {
                if (!prevBtn || !nextBtn) return;
                
                const isAtStart = track.scrollLeft <= 0;
                const isAtEnd = track.scrollLeft >= (track.scrollWidth - track.clientWidth - 1);
                
                prevBtn.disabled = isAtStart;
                nextBtn.disabled = isAtEnd;
            }
            
            // Scroll previous
            if (prevBtn) {
                prevBtn.addEventListener('click', () => {
                    track.scrollBy({
                        left: -scrollAmount,
                        behavior: 'smooth'
                    });
                });
            }
            
            // Scroll next
            if (nextBtn) {
                nextBtn.addEventListener('click', () => {
                    track.scrollBy({
                        left: scrollAmount,
                        behavior: 'smooth'
                    });
                });
            }
            
            // Update arrows on scroll
            track.addEventListener('scroll', updateArrows);
            
            // Initial arrow state
            updateArrows();
            
            // Update on window resize
            window.addEventListener('resize', updateArrows);
        });
    }
    
    /**
     * Initialize all carousels when DOM is ready
     */
    function init() {
        initHeroCarousel();
        initScrollCarousels();
    }
    
    // Run on DOM ready
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
    
})();
