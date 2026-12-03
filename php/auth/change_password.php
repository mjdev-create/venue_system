<?php
/**
 * php/auth/change_password.php
 * -------------------------------------------------------------
 * Two ways to reach this endpoint:
 *   - flow=reset   : came from forgot-password → OTP verified.
 *                    $_SESSION['reset_verified_for'] must match.
 *   - flow=account : logged-in user changing their own password.
 *                    must supply + verify current_password first.
 *
 * Protection: password history — the new password is checked
 * against the user's last 3 stored hashes (password_history table)
 * and rejected if it matches any of them.
 * -------------------------------------------------------------
 */

declare(strict_types=1);
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/validation.php';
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

$flow        = $input['flow']        ?? '';
$userId      = trim((string)($input['user_id']        ?? ''));
$newPassword = (string)($input['new_password']        ?? '');
$currentPw   = (string)($input['current_password']    ?? '');

if (!in_array($flow, ['reset', 'account'], true) || $userId === '') {
    respond(false, 'Invalid request.');
}

// ── Authorize the request ───────────────────────────────────
if ($flow === 'reset') {
    if (empty($_SESSION['reset_verified_for']) || $_SESSION['reset_verified_for'] !== $userId) {
        respond(false, 'This password reset session has expired. Please start again.');
    }
} else { // account
    if (empty($_SESSION['user_id']) || $_SESSION['user_id'] !== $userId) {
        respond(false, 'You must be logged in to change your password.');
    }
}

if ($e = validatePassword($newPassword)) {
    respond(false, $e);
}

$pdo = getDbConnection();

$stmt = $pdo->prepare('SELECT first_name, email, password_hash FROM users WHERE id_number = :id');
$stmt->execute(['id' => $userId]);
$user = $stmt->fetch();

if (!$user) {
    respond(false, 'Account not found.');
}

// Logged-in flow: verify current password first
if ($flow === 'account') {
    if (!password_verify($currentPw, $user['password_hash'])) {
        respond(false, 'Your current password is incorrect.');
    }
}

// ── Password history check (last 3) ─────────────────────────
$stmt = $pdo->prepare('SELECT password_hash FROM password_history WHERE user_id = :id ORDER BY id DESC LIMIT 3');
$stmt->execute(['id' => $userId]);
$recentHashes = $stmt->fetchAll(PDO::FETCH_COLUMN);

foreach ($recentHashes as $oldHash) {
    if (password_verify($newPassword, $oldHash)) {
        respond(false, 'You cannot reuse one of your last 3 passwords. Please choose a different one.');
    }
}

$newHash = password_hash($newPassword, PASSWORD_DEFAULT);

try {
    $pdo->beginTransaction();

    $pdo->prepare('UPDATE users SET password_hash = :hash, failed_attempts = 0, locked_until = NULL WHERE id_number = :id')
        ->execute(['hash' => $newHash, 'id' => $userId]);

    $pdo->prepare('INSERT INTO password_history (user_id, password_hash) VALUES (:id, :hash)')
        ->execute(['id' => $userId, 'hash' => $newHash]);

    $pdo->commit();
} catch (PDOException $e) {
    $pdo->rollBack();
    error_log('Password change failed: ' . $e->getMessage());
    respond(false, 'Could not update your password. Please try again.');
}

// Clear the reset session flag so this link can't be reused
unset($_SESSION['reset_verified_for'], $_SESSION['reset_verified_at']);

// Security alert email
sendSecurityAlertEmail($user['email'], $user['first_name'], 'password_changed', 'Your account password was just changed. If this wasn\'t you, please contact the administrator immediately.');

logActivity('password_changed', $user['email'], $userId, "flow={$flow}");

// If this was the logged-in flow, keep the session; if reset flow, send to login
$redirect = $flow === 'account' ? '/index.php' : '/login.php';

respond(true, 'Your password has been updated successfully.', ['redirect' => $redirect]);
