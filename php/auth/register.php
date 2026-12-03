<?php
/**
 * php/auth/register.php
 * -------------------------------------------------------------
 * Handles account creation. Order of checks:
 *   1. CSRF token
 *   2. Honeypot field
 *   3. CAPTCHA
 *   4. Server-side field validation
 *   5. Duplicate email/username check
 *   6. Password hashing (bcrypt) + contact number encryption (AES-256)
 *   7. Insert user (NO security answers here anymore — that now
 *      happens on its own page, security_questions.php, right
 *      after this step, before the OTP email is sent)
 * -------------------------------------------------------------
 */

declare(strict_types=1);
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/validation.php';
require_once __DIR__ . '/../includes/captcha.php';
require_once __DIR__ . '/../includes/crypto.php';
require_once __DIR__ . '/../includes/activity_log.php';
require_once __DIR__ . '/../includes/id_generator.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond(false, 'Invalid request method.');
}

$raw   = file_get_contents('php://input');
$input = json_decode($raw, true);

if (!is_array($input)) {
    respond(false, 'Invalid request data.');
}

requireValidCsrf($input['csrf_token'] ?? null);

if (!empty($input['website'])) {
    logActivity('honeypot_triggered', $input['email'] ?? null, null, 'register form honeypot filled');
    respond(true, 'If your details are valid, a verification code has been sent to your email.');
}

if (!verifyCaptcha((string)($input['captcha_answer'] ?? ''), 'captcha_code')) {
    logActivity('register_captcha_fail', $input['email'] ?? null);
    respond(false, 'The CAPTCHA code was incorrect. Please try again.');
}

$firstName    = trim((string)($input['first_name'] ?? ''));
$middleName   = trim((string)($input['middle_name'] ?? ''));
$familyName   = trim((string)($input['family_name'] ?? ''));
$nameExt      = trim((string)($input['name_extension'] ?? ''));
$birthdate    = trim((string)($input['birthdate'] ?? ''));
$purokStreet  = trim((string)($input['purok_street'] ?? ''));
$barangay     = trim((string)($input['barangay'] ?? ''));
$city         = trim((string)($input['municipality_city'] ?? ''));
$province     = trim((string)($input['province'] ?? ''));
$country      = trim((string)($input['country'] ?? ''));
$zipCode      = trim((string)($input['zip_code'] ?? ''));
$email        = trim((string)($input['email'] ?? ''));
$username     = trim((string)($input['username'] ?? ''));
$password     = (string)($input['password'] ?? '');
$orgName      = trim((string)($input['organization_name'] ?? ''));
$contactRaw   = trim((string)($input['contact_number'] ?? ''));
$idType       = trim((string)($input['id_type'] ?? ''));
$consent      = !empty($input['privacy_consent']);

$errors = [];

if ($e = validateNameField($firstName, 'First name')) $errors[] = $e;
if ($middleName !== '' && ($e = validateNameField($middleName, 'Middle name', false))) $errors[] = $e;
if ($e = validateNameField($familyName, 'Family name')) $errors[] = $e;
if ($e = validateBirthdateAdult($birthdate)) $errors[] = $e;
if ($purokStreet === '') $errors[] = 'Purok/Street is required.';
if ($barangay === '')    $errors[] = 'Barangay is required.';
if ($city === '')        $errors[] = 'Municipality/City is required.';
if ($province === '')    $errors[] = 'Province is required.';
if ($country === '')     $errors[] = 'Country is required.';
if ($e = validateZipCode($zipCode)) $errors[] = $e;
if ($e = validateEmail($email)) $errors[] = $e;
if ($e = validateUsername($username)) $errors[] = $e;
if ($e = validatePassword($password)) $errors[] = $e;
if ($e = validateContactNumber($contactRaw)) $errors[] = $e;
if (!in_array($idType, ['Student', 'Staff', 'Community'], true)) $errors[] = 'Please select a valid reservation type.';
if (!$consent) $errors[] = 'You must agree to the Privacy Notice to continue.';

if (!empty($errors)) {
    respond(false, $errors[0]);
}

$pdo = getDbConnection();

$stmt = $pdo->prepare('SELECT id_number FROM users WHERE email = :email OR username = :username');
$stmt->execute(['email' => $email, 'username' => $username]);
if ($stmt->fetch()) {
    respond(false, 'An account with that email or username already exists.');
}

$passwordHash    = password_hash($password, PASSWORD_DEFAULT);
$contactEncrypted = encryptValue($contactRaw);
$idNumber         = generateIdNumber($pdo);

try {
    $stmt = $pdo->prepare(
        'INSERT INTO users (
            id_number, first_name, middle_name, family_name, name_extension,
            birthdate, purok_street, barangay, municipality_city, province, country, zip_code,
            email, username, password_hash,
            organization_name, contact_number_enc, id_type,
            role, privacy_consent_at, is_verified
        ) VALUES (
            :id_number, :first_name, :middle_name, :family_name, :name_extension,
            :birthdate, :purok_street, :barangay, :city, :province, :country, :zip_code,
            :email, :username, :password_hash,
            :org_name, :contact_enc, :id_type,
            "user", NOW(), 0
        )'
    );
    $stmt->execute([
        'id_number'      => $idNumber,
        'first_name'     => $firstName,
        'middle_name'    => $middleName !== '' ? $middleName : null,
        'family_name'    => $familyName,
        'name_extension' => $nameExt !== '' ? $nameExt : null,
        'birthdate'      => $birthdate,
        'purok_street'   => $purokStreet,
        'barangay'       => $barangay,
        'city'           => $city,
        'province'       => $province,
        'country'        => $country,
        'zip_code'       => $zipCode,
        'email'          => $email,
        'username'       => $username,
        'password_hash'  => $passwordHash,
        'org_name'       => $orgName !== '' ? $orgName : null,
        'contact_enc'    => $contactEncrypted,
        'id_type'        => $idType,
    ]);

    // First password history entry
    $pdo->prepare('INSERT INTO password_history (user_id, password_hash) VALUES (:uid, :hash)')
        ->execute(['uid' => $idNumber, 'hash' => $passwordHash]);

} catch (PDOException $e) {
    error_log('Registration insert failed: ' . $e->getMessage());
    respond(false, 'Could not create your account. Please try again.');
}

logActivity('register_account_created', $email, $idNumber, 'awaiting security questions');

// No OTP sent yet — that now happens after security_questions.php
respond(true, 'Account created! Next, set up your security questions.', [
    'user_id'  => $idNumber,
    'redirect' => '/security_questions.php?id=' . urlencode($idNumber),
]);