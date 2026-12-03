<?php
declare(strict_types=1);
require_once __DIR__ . '/config/config.php';

$userIdFromLink = $_GET['id'] ?? null;
$isResetFlow    = !empty($_SESSION['reset_verified_for']) && $_SESSION['reset_verified_for'] === $userIdFromLink;
$isLoggedInFlow = !empty($_SESSION['user_id']);

if (!$isResetFlow && !$isLoggedInFlow) {
    header('Location: ' . BASE_URL . '/login.php');
    exit;
}

$targetUserId = $isResetFlow ? $userIdFromLink : $_SESSION['user_id'];

$pageTitle = 'Change Password';
require __DIR__ . '/php/includes/header.php';
?>

<div class="auth-wrap">
  <div class="auth-card">
    <h1>Set a new password</h1>
    <p class="page-subtitle">Choose a strong password you haven't used before on this account.</p>

    <form id="change-password-form" novalidate>
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
      <input type="hidden" name="user_id" value="<?= htmlspecialchars($targetUserId) ?>">
      <input type="hidden" name="flow" value="<?= $isResetFlow ? 'reset' : 'account' ?>">

      <?php if ($isLoggedInFlow && !$isResetFlow): ?>
        <div class="field">
          <label for="current_password">Current password</label>
          <input type="password" id="current_password" name="current_password" required>
        </div>
      <?php endif; ?>

      <div class="field">
        <label for="new_password">New password</label>
        <input type="password" id="new_password" name="new_password" minlength="<?= SEED_MIN_PASSWORD_LEN ?>" required>
        <p class="hint">At least <?= SEED_MIN_PASSWORD_LEN ?> characters, with uppercase, lowercase, a number, and a symbol. Cannot match your last 3 passwords.</p>
      </div>

      <div class="field">
        <label for="confirm_password">Confirm new password</label>
        <input type="password" id="confirm_password" name="confirm_password" required>
      </div>

      <div id="change-password-message" class="form-message"></div>
      <button type="submit" class="btn btn-primary btn-block" id="change-password-submit">Set new password</button>
    </form>
  </div>
</div>

<script src="<?= BASE_URL ?>/js/change_password.js"></script>

<?php require __DIR__ . '/php/includes/footer.php'; ?>
