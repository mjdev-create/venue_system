<?php
/**
 * php/includes/auth_illustration.php
 * -------------------------------------------------------------
 * A single reusable inline illustration (person at a desk booking
 * a venue, simplified flat style) shown on the auth pages (login,
 * register, forgot password), colored to match the forest/clay
 * theme. Include with:  require __DIR__ . '/auth_illustration.php';
 * -------------------------------------------------------------
 */
?>
<div class="auth-illustration">
  <span class="deco-orb o1"></span>
  <span class="deco-orb o2"></span>
  <span class="deco-orb o3"></span>
  <svg viewBox="0 0 360 420" xmlns="http://www.w3.org/2000/svg">
    <!-- Desk -->
    <rect x="60" y="300" width="240" height="18" rx="4" fill="#A8633A"/>
    <rect x="80" y="318" width="14" height="60" fill="#8a4f2d"/>
    <rect x="266" y="318" width="14" height="60" fill="#8a4f2d"/>

    <!-- Laptop -->
    <rect x="150" y="268" width="90" height="56" rx="6" fill="#1B3A2F"/>
    <rect x="156" y="274" width="78" height="40" rx="3" fill="#E4E8DF"/>
    <rect x="140" y="300" width="110" height="10" rx="4" fill="#122821"/>

    <!-- Chair -->
    <rect x="150" y="330" width="70" height="12" rx="4" fill="#C97B4A"/>

    <!-- Person body -->
    <rect x="150" y="190" width="70" height="110" rx="24" fill="#C97B4A"/>
    <!-- Person head -->
    <circle cx="185" cy="150" r="38" fill="#E7B98C"/>
    <!-- Hair -->
    <path d="M147 140 a38 38 0 0 1 76 0 q-6 -18 -38 -18 t-38 18z" fill="#2E2118"/>
    <!-- Simple face -->
    <circle cx="172" cy="150" r="3.5" fill="#2E2118"/>
    <circle cx="198" cy="150" r="3.5" fill="#2E2118"/>
    <path d="M174 164 q11 8 22 0" stroke="#2E2118" stroke-width="3" fill="none" stroke-linecap="round"/>

    <!-- Arms reaching to laptop -->
    <path d="M160 210 q-10 40 10 60" stroke="#E7B98C" stroke-width="14" fill="none" stroke-linecap="round"/>
    <path d="M210 210 q10 40 -10 60" stroke="#E7B98C" stroke-width="14" fill="none" stroke-linecap="round"/>

    <!-- Floating calendar card (top right) -->
    <g transform="translate(250,40) rotate(8)">
      <rect width="70" height="56" rx="8" fill="#F6F3EC" stroke="#1B3A2F" stroke-width="3"/>
      <rect width="70" height="16" rx="8" fill="#1B3A2F"/>
      <circle cx="18" cy="8" r="2.5" fill="#F6F3EC"/>
      <circle cx="52" cy="8" r="2.5" fill="#F6F3EC"/>
      <rect x="10" y="26" width="14" height="10" rx="2" fill="#C97B4A"/>
      <rect x="28" y="26" width="14" height="10" rx="2" fill="#E4E8DF"/>
      <rect x="46" y="26" width="14" height="10" rx="2" fill="#E4E8DF"/>
      <rect x="10" y="40" width="14" height="10" rx="2" fill="#E4E8DF"/>
      <rect x="28" y="40" width="14" height="10" rx="2" fill="#3A7D5C"/>
    </g>

    <!-- Floating checkmark badge (left) -->
    <g transform="translate(26,230)">
      <circle r="26" fill="#3A7D5C"/>
      <path d="M-11 0 l8 8 l16 -18" stroke="#fff" stroke-width="5" fill="none" stroke-linecap="round" stroke-linejoin="round"/>
    </g>

    <!-- Floating location pin (bottom right) -->
    <g transform="translate(300,210)">
      <path d="M0 -24 C14 -24 24 -14 24 0 C24 18 0 40 0 40 C0 40 -24 18 -24 0 C-24 -14 -14 -24 0 -24Z" fill="#C97B4A"/>
      <circle cy="0" r="8" fill="#fff"/>
    </g>
  </svg>
</div>