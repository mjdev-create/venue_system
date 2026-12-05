<?php
declare(strict_types=1);
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/php/includes/captcha.php';

if (!empty($_SESSION['user_id'])) {
    header('Location: ' . BASE_URL . '/index.php');
    exit;
}

$captchaDataUri = generateCaptcha('captcha_code');
$pageTitle = 'Create an Account';
require __DIR__ . '/php/includes/header.php';
?>

<div class="auth-wrap with-illustration">
<?php require __DIR__ . '/php/includes/auth_illustration.php'; ?>
  <div class="auth-card">
    <h1>Reserve a venue</h1>
    <p class="page-subtitle">Create an account to book the gymnasium, function hall, or conference room for your event.</p>

    <form id="register-form" novalidate>
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

      <div class="field" style="position:absolute; left:-9999px;" aria-hidden="true">
        <label for="website">Website</label>
        <input type="text" id="website" name="website" tabindex="-1" autocomplete="off">
      </div>

      <h3>Personal Information</h3>
      <div class="form-grid">
        <div class="field">
          <label for="first_name">First name</label>
          <input type="text" id="first_name" name="first_name" maxlength="<?= SEED_MAX_NAME_LEN ?>" placeholder="e.g. Juan" required>
        </div>
        <div class="field">
          <label for="middle_name">Middle name (optional)</label>
          <input type="text" id="middle_name" name="middle_name" maxlength="<?= SEED_MAX_NAME_LEN ?>" placeholder="e.g. C.">
        </div>
        <div class="field">
          <label for="family_name">Family name</label>
          <input type="text" id="family_name" name="family_name" maxlength="<?= SEED_MAX_NAME_LEN ?>" placeholder="e.g. Dela Cruz" required>
        </div>
        <div class="field">
          <label for="name_extension">Suffix (optional)</label>
          <input type="text" id="name_extension" name="name_extension" maxlength="10" placeholder="e.g. Jr., III">
        </div>
        <div class="field full">
          <label for="birthdate">Birthdate</label>
          <input type="date" id="birthdate" name="birthdate" required>
          <p class="hint">You must be at least 18 years old to reserve a venue.</p>
        </div>
      </div>

      <h3>Address</h3>
      <div class="form-grid">
        <div class="field full">
          <label for="purok_street">Purok / Street</label>
          <input type="text" id="purok_street" name="purok_street" maxlength="50" placeholder="e.g. Purok 3, Rizal St." required>
        </div>
        <div class="field">
          <label for="barangay">Barangay</label>
          <input type="text" id="barangay" name="barangay" maxlength="50" placeholder="e.g. Poblacion" required>
        </div>
        <div class="field">
          <label for="municipality_city">Municipality / City</label>
          <input type="text" id="municipality_city" name="municipality_city" maxlength="50" placeholder="e.g. Cabadbaran City" required>
        </div>
        <div class="field">
          <label for="province">Province</label>
          <input type="text" id="province" name="province" maxlength="50" placeholder="e.g. Agusan del Norte" required>
        </div>
        <div class="field">
          <label for="country">Country</label>
          <input type="text" id="country" name="country" maxlength="50" value="Philippines" required>
        </div>
        <div class="field full">
          <label for="zip_code">ZIP code</label>
          <input type="text" id="zip_code" name="zip_code" maxlength="4" inputmode="numeric" placeholder="e.g. 8605" required>
        </div>
      </div>

      <h3>Account Details</h3>
      <div class="form-grid">
        <div class="field full">
          <label for="email">Email address</label>
          <input type="email" id="email" name="email" maxlength="100" placeholder="e.g. juan.delacruz@gmail.com" required>
        </div>
        <div class="field full">
          <label for="username">Username</label>
          <input type="text" id="username" name="username"
                 minlength="<?= SEED_MIN_USERNAME_LEN ?>" maxlength="<?= SEED_MAX_USERNAME_LEN ?>"
                 placeholder="e.g. juandc123" required>
          <p class="hint"><?= SEED_MIN_USERNAME_LEN ?>–<?= SEED_MAX_USERNAME_LEN ?> characters, letters/numbers/underscore only.</p>
        </div>
        <div class="field full">
          <label for="password">Password</label>
          <input type="password" id="password" name="password" minlength="<?= SEED_MIN_PASSWORD_LEN ?>" placeholder="At least <?= SEED_MIN_PASSWORD_LEN ?> characters" required>
          <p class="hint">At least <?= SEED_MIN_PASSWORD_LEN ?> characters, with uppercase, lowercase, a number, and a symbol.</p>
        </div>
        <div class="field full">
          <label for="confirm_password">Confirm password</label>
          <input type="password" id="confirm_password" name="confirm_password" placeholder="Re-enter your password" required>
        </div>
      </div>

      <h3>Reservation Contact Details</h3>
      <div class="form-grid">
        <div class="field full">
          <label for="organization_name">Organization / Department (optional)</label>
          <input type="text" id="organization_name" name="organization_name" maxlength="100" placeholder="e.g. BSIT Student Council">
        </div>
        <div class="field">
          <label for="contact_number">Contact number</label>
          <input type="text" id="contact_number" name="contact_number" maxlength="11" inputmode="numeric" placeholder="e.g. 09171234567" required>
        </div>
        <div class="field">
          <label for="id_type">You are reserving as</label>
          <select id="id_type" name="id_type" required>
            <option value="">Select one</option>
            <option value="Student">Student</option>
            <option value="Staff">Staff / Faculty</option>
            <option value="Community">Community Member</option>
          </select>
        </div>
      </div>

      <h3>Verify You're Human</h3>
      <div class="captcha-row">
        <img id="captcha-img" src="<?= $captchaDataUri ?>" alt="CAPTCHA code" width="160" height="56">
        <button type="button" class="captcha-refresh" id="captcha-refresh">Refresh</button>
      </div>
      <div class="field full">
        <label for="captcha_answer">Enter the code shown above</label>
        <input type="text" id="captcha_answer" name="captcha_answer" maxlength="<?= CAPTCHA_LENGTH ?>" placeholder="e.g. A1B2C" required autocomplete="off">
      </div>

      <div class="checkbox-row">
        <input type="checkbox" id="privacy_consent" name="privacy_consent" required>
        <label for="privacy_consent">I have read and agree to the <a href="<?= BASE_URL ?>/privacy.php" target="_blank">Privacy Notice</a>. I understand my contact number is encrypted and my data is used only for venue reservation purposes.</label>
      </div>

      <div id="register-message" class="form-message"></div>

      <button type="submit" class="btn btn-primary btn-block" id="register-submit">Create account</button>

      <p class="switch-line">Already have an account? <a href="<?= BASE_URL ?>/login.php">Log in</a></p>
    </form>
  </div>
</div>

<script src="<?= BASE_URL ?>/js/validation.js"></script>
<script src="<?= BASE_URL ?>/js/register.js"></script>

<?php require __DIR__ . '/php/includes/footer.php'; ?>