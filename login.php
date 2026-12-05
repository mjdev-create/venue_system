<?php
declare(strict_types=1);
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/php/includes/captcha.php';

if (!empty($_SESSION['user_id'])) {
    header('Location: ' . BASE_URL . '/index.php');
    exit;
}

$captchaDataUri = generateCaptcha('login_captcha_code');
$pageTitle = 'Log In';
require __DIR__ . '/php/includes/header.php';
?>

<div class="auth-wrap with-illustration">
<?php require __DIR__ . '/php/includes/auth_illustration.php'; ?>
  <div class="auth-card">
    <h1>Welcome back</h1>
    <p class="page-subtitle">Log in to manage your venue reservations.</p>

    <form id="login-form" novalidate>
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

      <div class="field" style="position:absolute; left:-9999px;" aria-hidden="true">
        <label for="website">Website</label>
        <input type="text" id="website" name="website" tabindex="-1" autocomplete="off">
      </div>

      <div class="field">
        <label for="username">Username or email</label>
        <input type="text" id="username" name="username" required autocomplete="username">
      </div>

      <div class="field">
        <label for="password">Password</label>
        <input type="password" id="password" name="password" required autocomplete="current-password">
      </div>

      <div class="captcha-row">
        <img id="captcha-img" src="<?= $captchaDataUri ?>" alt="CAPTCHA code" width="160" height="56">
        <button type="button" class="captcha-refresh" id="captcha-refresh">Refresh</button>
      </div>
      <div class="field">
        <label for="captcha_answer">Enter the code shown above</label>
        <input type="text" id="captcha_answer" name="captcha_answer" maxlength="<?= CAPTCHA_LENGTH ?>" required autocomplete="off">
      </div>

      <div id="login-message" class="form-message"></div>
      <p id="forgot-link-wrap" style="display:none; margin: -8px 0 16px;">
        <a href="<?= BASE_URL ?>/forgot_password.php">Forgot your password?</a>
      </p>

      <button type="submit" class="btn btn-primary btn-block" id="login-submit">Log in</button>

      <p class="switch-line">New here? <a href="<?= BASE_URL ?>/register.php">Create an account</a></p>
    </form>
  </div>
</div>

<script src="<?= BASE_URL ?>/js/login.js"></script>

<?php require __DIR__ . '/php/includes/footer.php'; ?>