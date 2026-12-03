<?php
declare(strict_types=1);
require_once __DIR__ . '/../../config/config.php';

if (empty($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: ' . BASE_URL . '/login.php');
    exit;
}

$pageTitle = 'Add Admin';
require __DIR__ . '/../includes/header.php';
?>

<div class="auth-wrap">
  <div class="auth-card">
    <h1>Add a new admin</h1>
    <p class="page-subtitle">Promotes an existing verified user account to admin, or creates a brand-new admin account directly.</p>

    <form id="add-admin-form" novalidate>
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

      <div class="field">
        <label for="email">Existing user's email (to promote)</label>
        <input type="email" id="email" name="email" placeholder="Leave blank to create a brand-new admin instead">
      </div>

      <p class="page-subtitle" style="margin: 4px 0 18px;">— OR create a new admin account —</p>

      <div class="field">
        <label for="first_name">First name</label>
        <input type="text" id="first_name" name="first_name" maxlength="<?= SEED_MAX_NAME_LEN ?>">
      </div>
      <div class="field">
        <label for="family_name">Family name</label>
        <input type="text" id="family_name" name="family_name" maxlength="<?= SEED_MAX_NAME_LEN ?>">
      </div>
      <div class="field">
        <label for="new_email">New admin email</label>
        <input type="email" id="new_email" name="new_email">
      </div>
      <div class="field">
        <label for="username">Username</label>
        <input type="text" id="username" name="username" minlength="<?= SEED_MIN_USERNAME_LEN ?>" maxlength="<?= SEED_MAX_USERNAME_LEN ?>">
      </div>
      <div class="field">
        <label for="password">Password</label>
        <input type="password" id="password" name="password" minlength="<?= SEED_MIN_PASSWORD_LEN ?>">
      </div>

      <div id="add-admin-message" class="form-message"></div>
      <button type="submit" class="btn btn-primary btn-block" id="add-admin-submit">Create / promote admin</button>
    </form>
  </div>
</div>

<script src="<?= BASE_URL ?>/js/add_admin.js"></script>

<?php require __DIR__ . '/../includes/footer.php'; ?>
