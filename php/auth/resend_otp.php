<?php
/**
 * php/auth/resend_otp.php
 * -------------------------------------------------------------
 * Issues a fresh OTP for the same user+purpose and emails it.
 * Rate-limited to 1 resend per 30 seconds per user+purpose to
 * stop someone from hammering the email send endpoint.
 * -------------------------------------------------------------
 */

declare(strict_types=1);
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/otp.php';
require_once __DIR__ . '/../includes/mailer.php';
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

if (!in_array($purpose, ['register', 'login', 'reset'], true) || $userId === '') {
    respond(false, 'Invalid request.');
}

// Simple session-based rate limit: 1 resend per 30 seconds per purpose+user
$rateLimitKey = "resend_otp_{$purpose}_{$userId}";
if (!empty($_SESSION[$rateLimitKey]) && (time() - $_SESSION[$rateLimitKey]) < 30) {
    respond(false, 'Please wait a moment before requesting another code.');
}

$pdo = getDbConnection();
$stmt = $pdo->prepare('SELECT id_number, first_name, email FROM users WHERE id_number = :id');
$stmt->execute(['id' => $userId]);
$user = $stmt->fetch();

if (!$user) {
    respond(false, 'Account not found.');
}

$code = generateOtp($pdo, $userId, $purpose);
$sent = sendOtpEmail($user['email'], $user['first_name'], $code, $purpose);

$_SESSION[$rateLimitKey] = time();

logActivity('otp_resend', $user['email'], $userId, "purpose={$purpose}, sent=" . ($sent ? 'yes' : 'FAILED'));

if (!$sent) {
    respond(false, 'Could not send the email. Please try again in a moment.');
}

respond(true, 'A new code has been sent to your email.');