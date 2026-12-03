<?php
/**
 * php/auth/login.php
 * -------------------------------------------------------------
 * Step 1 of the 2-step login (password check), using progressive
 * lockout tiers from the student's seed table:
 *
 *   failures 1-2  → normal "invalid" message
 *   failures 3+   → "Forgot password?" link revealed on the page
 *                   (SEED_FAILS_BEFORE_FORGOT_LINK = 3)
 *   failures = 3  → lockout tier 1 (16 seconds)
 *   failures = 6  → lockout tier 2 (32 seconds)
 *   failures = 9+ → lockout tier 3 (64 seconds), repeats every 3
 *                   additional failures after that
 *
 * On a CORRECT password, we do NOT log the user in yet — we send
 * an OTP and require step 2 (verify_otp.php, purpose=login) before
 * the session actually starts.
 * -------------------------------------------------------------
 */

declare(strict_types=1);
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/captcha.php';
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

// Honeypot
if (!empty($input['website'])) {
    logActivity('honeypot_triggered', $input['username'] ?? null, null, 'login form honeypot filled');
    respond(false, 'Invalid username/email or password.');
}

// CAPTCHA
if (!verifyCaptcha((string)($input['captcha_answer'] ?? ''), 'login_captcha_code')) {
    logActivity('login_captcha_fail', $input['username'] ?? null);
    respond(false, 'The CAPTCHA code was incorrect. Please try again.');
}

$usernameOrEmail = trim((string)($input['username'] ?? ''));
$password        = (string)($input['password'] ?? '');

if ($usernameOrEmail === '' || $password === '') {
    respond(false, 'Please enter your username/email and password.');
}

$pdo = getDbConnection();

$stmt = $pdo->prepare(
    'SELECT id_number, first_name, family_name, email, username, password_hash,
            role, is_verified, failed_attempts, locked_until
     FROM users WHERE username = :u1 OR email = :u2'
);
$stmt->execute(['u1' => $usernameOrEmail, 'u2' => $usernameOrEmail]);
$user = $stmt->fetch();

$genericError = 'Invalid username/email or password.';

if (!$user) {
    logActivity('login_fail', $usernameOrEmail, null, 'no matching account');
    respond(false, $genericError);
}

// ── Lockout check (already locked from a previous attempt) ──────
if (!empty($user['locked_until']) && strtotime($user['locked_until']) > time()) {
    $secondsLeft = strtotime($user['locked_until']) - time();
    respond(false, "Account locked due to too many failed attempts. Try again in {$secondsLeft} second(s).", [
        'show_forgot_link' => true,
        'lockout_seconds'  => $secondsLeft,
    ]);
}

if ((int)$user['is_verified'] !== 1) {
    respond(false, 'Please verify your email before logging in. Check your inbox for the verification code.');
}

// ── Password check ──────────────────────────────────────────────
if (!password_verify($password, $user['password_hash'])) {
    $attempts = (int)$user['failed_attempts'] + 1;
    $lockedUntil = null;
    $lockoutSeconds = 0;

    // Progressive lockout tiers from the seed table
    if ($attempts >= 9 && $attempts % 3 === 0) {
        $lockoutSeconds = SEED_LOCKOUT_TIER3_SECONDS;
    } elseif ($attempts === 6) {
        $lockoutSeconds = SEED_LOCKOUT_TIER2_SECONDS;
    } elseif ($attempts === 3) {
        $lockoutSeconds = SEED_LOCKOUT_TIER1_SECONDS;
    }

    if ($lockoutSeconds > 0) {
        $lockedUntil = date('Y-m-d H:i:s', time() + $lockoutSeconds);

        sendSecurityAlertEmail(
            $user['email'],
            $user['first_name'],
            'lockout',
            "Your account was locked for {$lockoutSeconds} seconds after {$attempts} failed login attempts. If this wasn't you, please reset your password."
        );
    }

    $pdo->prepare('UPDATE users SET failed_attempts = :a, locked_until = :l WHERE id_number = :id')
        ->execute(['a' => $attempts, 'l' => $lockedUntil, 'id' => $user['id_number']]);

    logActivity('login_fail', $usernameOrEmail, $user['id_number'], "attempt #{$attempts}");

    $showForgotLink = $attempts >= SEED_FAILS_BEFORE_FORGOT_LINK;

    if ($lockedUntil) {
        respond(false, "Too many failed attempts. Account locked for {$lockoutSeconds} seconds.", [
            'show_forgot_link' => true,
            'lockout_seconds'  => $lockoutSeconds,
        ]);
    }

    respond(false, $genericError, ['show_forgot_link' => $showForgotLink]);
}

// ── Password correct — now require OTP (step 2) ─────────────────
$otpCode = generateOtp($pdo, $user['id_number'], 'login');
$emailSent = sendOtpEmail($user['email'], $user['first_name'], $otpCode, 'login');

logActivity('login_password_ok', $usernameOrEmail, $user['id_number'], 'OTP sent: ' . ($emailSent ? 'yes' : 'FAILED'));

respond(true, 'Password correct! Check your email for a one-time code.', [
    'redirect' => '/verify_otp.php?purpose=login&id=' . urlencode($user['id_number']),
]);