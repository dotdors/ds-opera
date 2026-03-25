document.addEventListener("DOMContentLoaded", () => {
  const overlay = document.createElement("div");
  overlay.id = "spotlight-overlay";
  document.body.appendChild(overlay);

  const body = document.body;
  let mouseX = window.innerWidth / 2;
  let mouseY = window.innerHeight / 2;
  let ticking = false;

  const minWidth = 768; // px breakpoint for desktop-only
  
  // Get settings from WordPress (with fallbacks)
  const settings = window.dsSpotlightSettings || {
    mode: 'spotlight',
    fuzzy_brightness: 1.8,
    fuzzy_size: 150
  };
  
  // Apply fuzzy mode custom settings via CSS variables
  if (settings.fuzzy_brightness || settings.fuzzy_size) {
    document.documentElement.style.setProperty('--fuzzy-brightness', settings.fuzzy_brightness);
    document.documentElement.style.setProperty('--fuzzy-size', settings.fuzzy_size + 'px');
  }

  function updateSpotlight() {
    document.documentElement.style.setProperty("--circle-x", `${mouseX}px`);
    document.documentElement.style.setProperty("--circle-y", `${mouseY}px`);
    ticking = false;
  }

  function onMouseMove(e) {
    if (window.innerWidth < minWidth) return;
    mouseX = e.clientX;
    mouseY = e.clientY;
    if (!ticking) {
      window.requestAnimationFrame(updateSpotlight);
      ticking = true;
    }
  }

  function enableEffect(mode) {
    // Remove all spotlight mode classes
    body.classList.remove("spotlight-active", "fuzzy-active", "invert-active", "rgbspotlight-active");
    if (mode && mode !== 'off') {
      body.classList.add(`${mode}-active`);
      window.addEventListener("mousemove", onMouseMove);
    } else {
      window.removeEventListener("mousemove", onMouseMove);
    }
  }

  // Apply default mode from settings
  if (window.innerWidth >= minWidth && settings.mode !== 'off') {
    enableEffect(settings.mode);
  }

  // Resize handling
  window.addEventListener("resize", () => {
    if (window.innerWidth < minWidth) {
      enableEffect(null);
    } else if (!body.classList.contains("spotlight-active") &&
               !body.classList.contains("fuzzy-active") &&
               !body.classList.contains("invert-active") &&
               !body.classList.contains("rgbspotlight-active")) {
      // Re-enable default mode if no mode is active
      if (settings.mode !== 'off') {
        enableEffect(settings.mode);
      }
    }
  });

  // Shrink spotlight to zero when hovering over videos/iframes
  const originalCircleSize = getComputedStyle(document.documentElement).getPropertyValue('--circle-size').trim();
  const originalFuzzySize = getComputedStyle(document.documentElement).getPropertyValue('--fuzzy-size').trim();
  
  function setupVideoHoverListeners() {
    // Find all video elements and iframes
    const videoElements = document.querySelectorAll('iframe, video, .vimeo-container, .video-container');
    
    videoElements.forEach(element => {
      element.addEventListener('mouseenter', () => {
        // Shrink both circle sizes to nothing
        document.documentElement.style.setProperty('--circle-size', '0px');
        document.documentElement.style.setProperty('--fuzzy-size', '0px');
      });
      
      element.addEventListener('mouseleave', () => {
        // Restore original circle sizes
        document.documentElement.style.setProperty('--circle-size', originalCircleSize);
        document.documentElement.style.setProperty('--fuzzy-size', originalFuzzySize);
      });
    });
  }

  // Setup video listeners after DOM is ready
  setupVideoHoverListeners();
  
  // Re-setup if new videos are added dynamically
  const observer = new MutationObserver(() => {
    setupVideoHoverListeners();
  });
  observer.observe(document.body, { childList: true, subtree: true });

  // Expose toggle function for manual control
  // Usage: window.toggleCursorEffect("spotlight") | window.toggleCursorEffect("fuzzy") | window.toggleCursorEffect(null)
  window.toggleCursorEffect = enableEffect;
});
