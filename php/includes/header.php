<?php
/**
 * php/includes/header.php
 * -------------------------------------------------------------
 * Included at the top of every page. Responsible for:
 *  - Starting the shared session (via config.php)
 *  - Generating a per-session CSRF token (Protection #3)
 *  - Enforcing the idle session timeout (seed: 6 minutes)
 *  - Printing the opening <html>/<head>/nav markup
 *
 * Any page that needs the logged-in user just reads $_SESSION
 * after requiring this file — no duplicate session logic anywhere.
 * -------------------------------------------------------------
 */

declare(strict_types=1);
require_once __DIR__ . '/../../config/config.php';

// ── CSRF token (Protection #3) ────────────────────────────────
// One random token per session. Every state-changing form must
// send this back; we compare it server-side before acting.
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// ── Idle session timeout (seed: 6 minutes) ────────────────────
if (!empty($_SESSION['user_id'])) {
  $sessionLimit = SEED_IDLE_TIMEOUT_MINUTES * 60;
  if (isset($_SESSION['login_time']) && (time() - $_SESSION['login_time']) > $sessionLimit) {
      session_unset();
      session_destroy();
      header('Location: ' . BASE_URL . '/login.php?timeout=1');
      exit;
  }
}

$isLoggedIn = !empty($_SESSION['user_id']);
$isAdmin    = $isLoggedIn && ($_SESSION['role'] ?? '') === 'admin';
$pageTitle  = $pageTitle ?? 'VenueBook';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= htmlspecialchars($pageTitle) ?> — VenueBook</title>
<link rel="stylesheet" href="<?= BASE_URL ?>/css/style.css">
<link rel="stylesheet" href="<?= BASE_URL ?>/css/animations.css">
<script src="<?= BASE_URL ?>/js/base-url.php"></script>
<script src="<?= BASE_URL ?>/js/animations.js" defer></script>
</head>
<body>

<nav class="topnav">
  <a href="<?= BASE_URL ?>/index.php" class="brand">
    <span class="brand-mark">🏛️</span>
    <span>VenueBook</span>
  </a>

  <div class="nav-links">
    <a href="<?= BASE_URL ?>/index.php">Venues</a>
    <?php if ($isLoggedIn): ?>
      <a href="<?= BASE_URL ?>/reservations.php">My Reservations</a>
      <?php if ($isAdmin): ?>
        <a href="<?= BASE_URL ?>/admin/dashboard.php">Admin Dashboard</a>
      <?php endif; ?>
      <span class="nav-user">Hi, <?= htmlspecialchars(explode(' ', $_SESSION['full_name'] ?? '')[0] ?? 'User') ?></span>
      <a href="<?= BASE_URL ?>/php/auth/logout.php" class="nav-logout">Log out</a>
    <?php else: ?>
      <a href="<?= BASE_URL ?>/login.php">Log in</a>
      <a href="<?= BASE_URL ?>/register.php" class="nav-cta">Reserve Now</a>
    <?php endif; ?>
  </div>
</nav>

<main class="page-wrap">