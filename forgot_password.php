<?php
declare(strict_types=1);
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/php/includes/captcha.php';

$captchaDataUri = generateCaptcha('forgot_captcha_code');
$pageTitle = 'Forgot Password';
require __DIR__ . '/php/includes/header.php';
?>

<div class="auth-wrap">
  <div class="auth-card">
    <h1>Forgot your password?</h1>
    <p class="page-subtitle">Enter your username or email, then answer one of your security questions to continue.</p>

    <form id="forgot-step1-form" novalidate>
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

      <div class="field">
        <label for="identifier">Username or email</label>
        <input type="text" id="identifier" name="identifier" required>
      </div>

      <div class="captcha-row">
        <img id="captcha-img" src="<?= $captchaDataUri ?>" alt="CAPTCHA code" width="160" height="56">
        <button type="button" class="captcha-refresh" id="captcha-refresh">Refresh</button>
      </div>
      <div class="field">
        <label for="captcha_answer">Enter the code shown above</label>
        <input type="text" id="captcha_answer" name="captcha_answer" maxlength="<?= CAPTCHA_LENGTH ?>" required autocomplete="off">
      </div>

      <div id="step1-message" class="form-message"></div>
      <button type="submit" class="btn btn-primary btn-block" id="step1-submit">Continue</button>
    </form>

    <form id="forgot-step2-form" novalidate style="display:none;">
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
      <input type="hidden" name="user_id" id="step2-user-id">

      <div class="field full">
        <label id="question-label"></label>
        <input type="text" id="security_answer" name="security_answer" required>
      </div>

      <div id="step2-message" class="form-message"></div>
      <button type="submit" class="btn btn-primary btn-block" id="step2-submit">Verify answer</button>
    </form>

    <p class="switch-line">Remembered it? <a href="<?= BASE_URL ?>/login.php">Log in</a></p>
  </div>
</div>

<script src="<?= BASE_URL ?>/js/forgot_password.js"></script>

<?php require __DIR__ . '/php/includes/footer.php'; ?>
