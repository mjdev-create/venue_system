<?php
declare(strict_types=1);
require_once __DIR__ . '/config/config.php';

$purpose = $_GET['purpose'] ?? 'register';
$userId  = $_GET['id'] ?? '';

if (!in_array($purpose, ['register', 'login', 'reset'], true) || $userId === '') {
    header('Location: ' . BASE_URL . '/register.php');
    exit;
}

$pageTitle = 'Verify Your Code';
require __DIR__ . '/php/includes/header.php';

$purposeText = match ($purpose) {
    'register' => 'Enter the code we emailed you to activate your account.',
    'login'    => 'Enter the code we emailed you to finish logging in.',
    'reset'    => 'Enter the code we emailed you to reset your password.',
    default    => 'Enter the verification code we emailed you.',
};
?>

<div class="auth-wrap">
  <div class="auth-card">
    <h1>Enter verification code</h1>
    <p class="page-subtitle"><?= htmlspecialchars($purposeText) ?></p>

    <form id="otp-form" novalidate>
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
      <input type="hidden" name="purpose" value="<?= htmlspecialchars($purpose) ?>">
      <input type="hidden" name="user_id" value="<?= htmlspecialchars($userId) ?>">

      <div class="otp-boxes">
        <input type="text" inputmode="numeric" maxlength="1" class="otp-digit" data-index="0">
        <input type="text" inputmode="numeric" maxlength="1" class="otp-digit" data-index="1">
        <input type="text" inputmode="numeric" maxlength="1" class="otp-digit" data-index="2">
        <input type="text" inputmode="numeric" maxlength="1" class="otp-digit" data-index="3">
        <input type="text" inputmode="numeric" maxlength="1" class="otp-digit" data-index="4">
        <input type="text" inputmode="numeric" maxlength="1" class="otp-digit" data-index="5">
      </div>

      <p class="otp-timer" id="otp-timer" data-seconds="<?= SEED_OTP_EXPIRY_MINUTES * 60 ?>">Code expires in <?= SEED_OTP_EXPIRY_MINUTES ?>:00</p>

      <div id="otp-message" class="form-message"></div>

      <button type="submit" class="btn btn-primary btn-block" id="otp-submit">Verify code</button>

      <p class="switch-line">
        Didn't get the code?
        <a href="#" id="resend-link">Resend code</a>
      </p>
    </form>
  </div>
</div>

<script src="<?= BASE_URL ?>/js/verify_otp.js"></script>

<?php require __DIR__ . '/php/includes/footer.php'; ?>