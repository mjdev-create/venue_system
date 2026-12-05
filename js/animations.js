/**
 * js/animations.js v2
 * -------------------------------------------------------------
 * REPLACES the previous animations.js entirely. Generates big
 * soft gradient orbs + floating line-icons (bigger, more colorful,
 * more of them), and keeps the button ripple effect. Purely
 * cosmetic — no security logic lives here.
 * -------------------------------------------------------------
 */

(function () {
  const ICONS = [
    '<svg viewBox="0 0 24 24" fill="currentColor"><path d="M4 21V9l8-6 8 6v12h-5v-7h-6v7H4z"/></svg>', // building
    '<svg viewBox="0 0 24 24" fill="currentColor"><path d="M19 4h-1V2h-2v2H8V2H6v2H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6a2 2 0 0 0-2-2zm0 16H5V10h14zm0-12H5V6h14z"/></svg>', // calendar
    '<svg viewBox="0 0 24 24" fill="currentColor"><path d="M20 12a2 2 0 0 1 2-2V6a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2v4a2 2 0 0 1 0 4v4a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-4a2 2 0 0 1-2-2zm-9 7.5h-2v-2h2zm0-4.5h-2v-2h2zm0-4.5h-2v-2h2zm0-4.5h-2v-2h2z"/></svg>', // ticket
    '<svg viewBox="0 0 24 24" fill="currentColor"><path d="M12 2a10 10 0 1 0 10 10A10 10 0 0 0 12 2zm1 10.59V7h-2v6l5.25 3.15 1-1.64z"/></svg>', // clock
    '<svg viewBox="0 0 24 24" fill="currentColor"><path d="M12 2L9 9l-7 1 5 5-1.5 7L12 18l6.5 4L17 15l5-5-7-1z"/></svg>', // star
    '<svg viewBox="0 0 24 24" fill="currentColor"><path d="M12 2C8.1 2 5 5.1 5 9c0 5.2 7 13 7 13s7-7.8 7-13c0-3.9-3.1-7-7-7zm0 9.5A2.5 2.5 0 1 1 12 6.5a2.5 2.5 0 0 1 0 5z"/></svg>', // pin (location)
    '<svg viewBox="0 0 24 24" fill="currentColor"><path d="M12 12c2.7 0 8 1.3 8 4v2H4v-2c0-2.7 5.3-4 8-4zm0-2a4 4 0 1 1 0-8 4 4 0 0 1 0 8z"/></svg>', // person
  ];

  const ORB_COLORS = ['orb-forest', 'orb-clay', 'orb-gold', 'orb-teal', 'orb-rose', 'orb-sage'];
  const ICON_COLORS = ['', 'c-clay', 'c-gold', 'c-teal']; // '' = default forest

  function createFloatLayer() {
    const layer = document.createElement('div');
    layer.className = 'float-bg';
    layer.setAttribute('aria-hidden', 'true');

    const isMobile = window.innerWidth < 640;

    // ── Big soft gradient orbs ──────────────────────────────
    const orbCount = isMobile ? 4 : 7;
    for (let i = 0; i < orbCount; i++) {
      const orb = document.createElement('div');
      orb.className = 'orb ' + ORB_COLORS[i % ORB_COLORS.length];

      const size = 140 + Math.random() * 220; // 140px–360px, much bigger
      orb.style.width  = size + 'px';
      orb.style.height = size + 'px';
      orb.style.top  = Math.random() * 100 + '%';
      orb.style.left = Math.random() * 100 + '%';
      orb.style.animationDuration = (16 + Math.random() * 16) + 's';
      orb.style.animationDelay   = (-Math.random() * 24) + 's';

      layer.appendChild(orb);
    }

    // ── Floating line icons ──────────────────────────────────
    const iconCount = isMobile ? 6 : 12;
    for (let i = 0; i < iconCount; i++) {
      const icon = document.createElement('div');
      const colorClass = ICON_COLORS[i % ICON_COLORS.length];
      icon.className = 'float-icon' + (colorClass ? ' ' + colorClass : '');
      icon.innerHTML = ICONS[i % ICONS.length];

      const size = 32 + Math.random() * 46; // 32px–78px, bigger than before
      icon.style.width  = size + 'px';
      icon.style.height = size + 'px';
      icon.style.top  = Math.random() * 100 + '%';
      icon.style.left = Math.random() * 100 + '%';
      icon.style.animationDuration = (12 + Math.random() * 14) + 's';
      icon.style.animationDelay   = (-Math.random() * 20) + 's';

      layer.appendChild(icon);
    }

    document.body.insertBefore(layer, document.body.firstChild);
  }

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