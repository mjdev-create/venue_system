<?php
declare(strict_types=1);
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/validation.php';
require_once __DIR__ . '/../includes/crypto.php';
require_once __DIR__ . '/../includes/id_generator.php';
require_once __DIR__ . '/../includes/activity_log.php';

if (empty($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    respond(false, 'Unauthorized.');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond(false, 'Invalid request method.');
}

$raw   = file_get_contents('php://input');
$input = json_decode($raw, true);
if (!is_array($input)) {
    respond(false, 'Invalid request data.');
}

requireValidCsrf($input['csrf_token'] ?? null);

$pdo = getDbConnection();

$promoteEmail = trim((string)($input['email'] ?? ''));

// ── Path 1: promote an existing user ────────────────────────
if ($promoteEmail !== '') {
    $stmt = $pdo->prepare('SELECT id_number, role FROM users WHERE email = :email');
    $stmt->execute(['email' => $promoteEmail]);
    $existing = $stmt->fetch();

    if (!$existing) {
        respond(false, 'No account found with that email.');
    }
    if ($existing['role'] === 'admin') {
        respond(false, 'That account is already an admin.');
    }

    $pdo->prepare('UPDATE users SET role = "admin" WHERE id_number = :id')
        ->execute(['id' => $existing['id_number']]);

    logActivity('admin_action', $_SESSION['email'] ?? null, $_SESSION['user_id'], "promoted {$promoteEmail} to admin");

    respond(true, "{$promoteEmail} has been promoted to admin.");
}

// ── Path 2: create a brand-new admin account ────────────────
$firstName = trim((string)($input['first_name'] ?? ''));
$familyName = trim((string)($input['family_name'] ?? ''));
$newEmail   = trim((string)($input['new_email'] ?? ''));
$username   = trim((string)($input['username'] ?? ''));
$password   = (string)($input['password'] ?? '');

if ($firstName === '' || $familyName === '' || $newEmail === '' || $username === '' || $password === '') {
    respond(false, 'Please fill in all fields to create a new admin, or enter an email above to promote an existing user.');
}

if ($e = validateNameField($firstName, 'First name')) respond(false, $e);
if ($e = validateNameField($familyName, 'Family name')) respond(false, $e);
if ($e = validateEmail($newEmail)) respond(false, $e);
if ($e = validateUsername($username)) respond(false, $e);
if ($e = validatePassword($password)) respond(false, $e);

$stmt = $pdo->prepare('SELECT id_number FROM users WHERE email = :email OR username = :username');
$stmt->execute(['email' => $newEmail, 'username' => $username]);
if ($stmt->fetch()) {
    respond(false, 'An account with that email or username already exists.');
}

$idNumber = generateIdNumber($pdo);
$hash = password_hash($password, PASSWORD_DEFAULT);
$placeholderPhone = encryptValue('00000000000'); // admin accounts created this way can update contact info later

$stmt = $pdo->prepare(
    'INSERT INTO users (
        id_number, first_name, family_name, birthdate,
        purok_street, barangay, municipality_city, province, country, zip_code,
        email, username, password_hash, contact_number_enc, id_type,
        role, privacy_consent_at, is_verified
    ) VALUES (
        :id, :fname, :lname, "2000-01-01",
        "N/A", "N/A", "N/A", "N/A", "Philippines", "0000",
        :email, :username, :hash, :phone, "Staff",
        "admin", NOW(), 1
    )'
);
$stmt->execute([
    'id'       => $idNumber,
    'fname'    => $firstName,
    'lname'    => $familyName,
    'email'    => $newEmail,
    'username' => $username,
    'hash'     => $hash,
    'phone'    => $placeholderPhone,
]);

logActivity('admin_action', $_SESSION['email'] ?? null, $_SESSION['user_id'], "created new admin {$newEmail}");

respond(true, "New admin account created for {$newEmail}.");
