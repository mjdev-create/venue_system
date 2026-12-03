<?php
/**
 * php/auth/verify_otp.php
 * -------------------------------------------------------------
 * Verifies the 6-digit OTP code for all three purposes:
 *   - register: activates the new account (is_verified = 1)
 *   - login:    completes the 2-step login, starts the session
 *   - reset:    confirms identity, lets the user set a new password
 *               (hands control to change_password.php next)
 * -------------------------------------------------------------
 */

declare(strict_types=1);
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/otp.php';
require_once __DIR__ . '/../includes/activity_log.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond(false, 'Invalid request method.');
}

$raw   = file_get_contents('php://input');
$input = json_decode($raw, true);

if (!is_array($input)) {
    respond(false, 'Invalid request data.');
}

requireValidCsrf($input['csrf_token'] ?? null);

$purpose = $input['purpose'] ?? '';
$userId  = trim((string)($input['user_id'] ?? ''));
$code    = trim((string)($input['code']    ?? ''));

if (!in_array($purpose, ['register', 'login', 'reset'], true)) {
    respond(false, 'Invalid verification purpose.');
}

if ($userId === '' || $code === '' || !preg_match('/^\d{6}$/', $code)) {
    respond(false, 'Please enter the 6-digit code.');
}

$pdo = getDbConnection();

$stmt = $pdo->prepare(
    'SELECT id_number, first_name, family_name, email, role,
            CONCAT(first_name, " ", family_name) AS full_name
     FROM users WHERE id_number = :id'
);
$stmt->execute(['id' => $userId]);
$user = $stmt->fetch();

if (!$user) {
    respond(false, 'Account not found.');
}

$isValid = verifyOtp($pdo, $userId, $purpose, $code);

if (!$isValid) {
    logActivity('otp_verify_fail', $user['email'], $userId, "purpose={$purpose}");
    respond(false, 'That code is incorrect or has expired. Please try again or request a new one.');
}

// ── Success — branch by purpose ──────────────────────────────
if ($purpose === 'register') {
    $pdo->prepare('UPDATE users SET is_verified = 1 WHERE id_number = :id')
        ->execute(['id' => $userId]);

    logActivity('register_verified', $user['email'], $userId);

    respond(true, 'Your account is verified! You can now log in.', ['redirect' => '/login.php']);
}

if ($purpose === 'login') {
    // Complete the login: start the real session now.
    session_regenerate_id(true);
    $_SESSION['user_id']   = $user['id_number'];
    $_SESSION['full_name'] = $user['full_name'];
    $_SESSION['email']     = $user['email'];
    $_SESSION['role']      = $user['role'];
    $_SESSION['login_time'] = time();

    $pdo->prepare('UPDATE users SET failed_attempts = 0, locked_until = NULL WHERE id_number = :id')
        ->execute(['id' => $userId]);

    logActivity('login_success', $user['email'], $userId);

    $redirect = $user['role'] === 'admin' ? '/php/admin/dashboard.php' : '/index.php';
    respond(true, 'Login successful!', ['redirect' => $redirect]);
}

if ($purpose === 'reset') {
    // Mark a short-lived session flag allowing exactly one password change.
    $_SESSION['reset_verified_for'] = $userId;
    $_SESSION['reset_verified_at']  = time();

    logActivity('reset_otp_verified', $user['email'], $userId);

    respond(true, 'Identity confirmed. Please set your new password.', [
        'redirect' => '/change_password.php?id=' . urlencode($userId),
    ]);
}