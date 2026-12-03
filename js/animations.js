/**
 * js/animations.js
 * -------------------------------------------------------------
 * Purely cosmetic — generates floating background icons (venue/
 * event themed: building, calendar, ticket, key, clock, star) and
 * adds a ripple effect to every .btn click. Loaded on every page
 * right after animations.css. No security logic lives here.
 * -------------------------------------------------------------
 */

(function () {
    // Simple inline SVG icon set — civic/event themed, matches the
    // "notice board" aesthetic (building, calendar, ticket, clock, key, star)
    const ICONS = [
      '<svg viewBox="0 0 24 24" fill="currentColor"><path d="M4 21V9l8-6 8 6v12h-5v-7h-6v7H4z"/></svg>', // building
      '<svg viewBox="0 0 24 24" fill="currentColor"><path d="M19 4h-1V2h-2v2H8V2H6v2H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6a2 2 0 0 0-2-2zm0 16H5V10h14zm0-12H5V6h14z"/></svg>', // calendar
      '<svg viewBox="0 0 24 24" fill="currentColor"><path d="M20 12a2 2 0 0 1 2-2V6a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2v4a2 2 0 0 1 0 4v4a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-4a2 2 0 0 1-2-2zm-9 7.5h-2v-2h2zm0-4.5h-2v-2h2zm0-4.5h-2v-2h2zm0-4.5h-2v-2h2z"/></svg>', // ticket
      '<svg viewBox="0 0 24 24" fill="currentColor"><path d="M12 2a10 10 0 1 0 10 10A10 10 0 0 0 12 2zm1 10.59V7h-2v6l5.25 3.15 1-1.64z"/></svg>', // clock
      '<svg viewBox="0 0 24 24" fill="currentColor"><path d="M12 2L9 9l-7 1 5 5-1.5 7L12 18l6.5 4L17 15l5-5-7-1z"/></svg>', // star
    ];
  
    function createFloatLayer() {
      const layer = document.createElement('div');
      layer.className = 'float-bg';
      layer.setAttribute('aria-hidden', 'true');
  
      const count = window.innerWidth < 640 ? 5 : 9;
  
      for (let i = 0; i < count; i++) {
        const icon = document.createElement('div');
        icon.className = 'float-icon';
        icon.innerHTML = ICONS[i % ICONS.length];
  
        const size = 28 + Math.random() * 40; // 28px–68px
        icon.style.width  = size + 'px';
        icon.style.height = size + 'px';
        icon.style.top  = Math.random() * 100 + '%';
        icon.style.left = Math.random() * 100 + '%';
        icon.style.animationDuration = (14 + Math.random() * 14) + 's'; // 14s–28s
        icon.style.animationDelay   = (-Math.random() * 20) + 's';
  
        layer.appendChild(icon);
      }
  
      document.body.insertBefore(layer, document.body.firstChild);
    }
  
    // ── Button ripple effect ──────────────────────────────────
    function attachRipple() {
      document.addEventListener('click', (e) => {
        const btn = e.target.closest('.btn');
        if (!btn) return;
  
        const rect = btn.getBoundingClientRect();
        const ripple = document.createElement('span');
        const size = Math.max(rect.width, rect.height);
  
        ripple.className = 'ripple';
        ripple.style.width  = size + 'px';
        ripple.style.height = size + 'px';
        ripple.style.left = (e.clientX - rect.left - size / 2) + 'px';
        ripple.style.top  = (e.clientY - rect.top  - size / 2) + 'px';
  
        btn.appendChild(ripple);
        setTimeout(() => ripple.remove(), 500);
      });
    }
  
    if (document.readyState === 'loading') {
      document.addEventListener('DOMContentLoaded', () => {
        createFloatLayer();
        attachRipple();
      });
    } else {
      createFloatLayer();
      attachRipple();
    }
  })();