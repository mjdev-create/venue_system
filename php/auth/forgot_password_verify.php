<?php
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

$userId = trim((string)($input['user_id'] ?? ''));
$answer = trim((string)($input['security_answer'] ?? ''));

$expectedUserId = $_SESSION['forgot_user_id']      ?? null;
$questionKey    = $_SESSION['forgot_question_key'] ?? null;

if ($userId === '' || $answer === '' || $expectedUserId === null || $questionKey === null || $userId !== $expectedUserId) {
    respond(false, 'This verification session has expired. Please start again.');
}

$pdo = getDbConnection();
$stmt = $pdo->prepare('SELECT answer_hash FROM security_answers WHERE user_id = :uid AND question_key = :qkey');
$stmt->execute(['uid' => $userId, 'qkey' => $questionKey]);
$row = $stmt->fetch();

if (!$row || !password_verify(strtolower($answer), $row['answer_hash'])) {
    logActivity('forgot_password_answer_fail', null, $userId);
    respond(false, 'That answer is incorrect.');
}

// Correct — clean up the session flags, send a reset OTP
unset($_SESSION['forgot_user_id'], $_SESSION['forgot_question_key']);

$stmt = $pdo->prepare('SELECT first_name, email FROM users WHERE id_number = :id');
$stmt->execute(['id' => $userId]);
$user = $stmt->fetch();

$code = generateOtp($pdo, $userId, 'reset');
$sent = sendOtpEmail($user['email'], $user['first_name'], $code, 'reset');

logActivity('forgot_password_answer_ok', $user['email'], $userId, 'reset OTP sent: ' . ($sent ? 'yes' : 'FAILED'));

respond(true, 'Identity confirmed! Check your email for a code.', [
    'redirect' => '/verify_otp.php?purpose=reset&id=' . urlencode($userId),
]);
