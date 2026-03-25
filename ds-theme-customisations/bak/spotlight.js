document.addEventListener("DOMContentLoaded", () => {
  const overlay = document.createElement("div");
  overlay.id = "spotlight-overlay";
  document.body.appendChild(overlay);

  const body = document.body;
  let mouseX = window.innerWidth / 2;
  let mouseY = window.innerHeight / 2;
  let ticking = false;

  const minWidth = 768; // px breakpoint for desktop-only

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
    if (mode) {
      body.classList.add(`${mode}-active`);
      window.addEventListener("mousemove", onMouseMove);
    } else {
      window.removeEventListener("mousemove", onMouseMove);
    }
  }

  // Default: spotlight (hard edge)
  if (window.innerWidth >= minWidth) {
    enableEffect("spotlight");
  }

  // Resize handling
  window.addEventListener("resize", () => {
    if (window.innerWidth < minWidth) {
      enableEffect(null);
    } else if (!body.classList.contains("spotlight-active") &&
               !body.classList.contains("fuzzy-active") &&
               !body.classList.contains("invert-active") &&
               !body.classList.contains("rgbspotlight-active")) {
      enableEffect("spotlight");
    }
  });

  // Expose toggle function for manual control
  // Usage: window.toggleCursorEffect("spotlight") | window.toggleCursorEffect("fuzzy") | window.toggleCursorEffect(null)
  window.toggleCursorEffect = enableEffect;
});
