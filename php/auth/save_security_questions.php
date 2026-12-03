<?php
/**
 * php/auth/save_security_questions.php
 * -------------------------------------------------------------
 * Saves the 3 security questions the user picked (from the full
 * pool of 8 in SECURITY_QUESTIONS) along with their hashed answers.
 * Called right after registration, before OTP verification.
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

$userId = trim((string)($input['user_id'] ?? ''));
$qa = $input['question_a'] ?? '';
$qb = $input['question_b'] ?? '';
$qc = $input['question_c'] ?? '';
$aa = trim((string)($input['answer_a'] ?? ''));
$ab = trim((string)($input['answer_b'] ?? ''));
$ac = trim((string)($input['answer_c'] ?? ''));

$validKeys = array_keys(SECURITY_QUESTIONS);

if ($userId === '' || !in_array($qa, $validKeys, true) || !in_array($qb, $validKeys, true) || !in_array($qc, $validKeys, true)) {
    respond(false, 'Please select a valid question for each of the 3 fields.');
}

if ($qa === $qb || $qa === $qc || $qb === $qc) {
    respond(false, 'Please choose 3 different questions.');
}

if ($aa === '' || $ab === '' || $ac === '') {
    respond(false, 'Please answer all 3 questions.');
}

$pdo = getDbConnection();

$stmt = $pdo->prepare('SELECT id_number, email FROM users WHERE id_number = :id');
$stmt->execute(['id' => $userId]);
$user = $stmt->fetch();

if (!$user) {
    respond(false, 'Account not found.');
}

try {
    $pdo->beginTransaction();

    // Clear any previous answers for this user (in case of a retry)
    $pdo->prepare('DELETE FROM security_answers WHERE user_id = :uid')->execute(['uid' => $userId]);

    $insert = $pdo->prepare(
        'INSERT INTO security_answers (user_id, question_key, answer_hash) VALUES (:uid, :qkey, :ahash)'
    );
    $insert->execute(['uid' => $userId, 'qkey' => $qa, 'ahash' => password_hash(strtolower($aa), PASSWORD_DEFAULT)]);
    $insert->execute(['uid' => $userId, 'qkey' => $qb, 'ahash' => password_hash(strtolower($ab), PASSWORD_DEFAULT)]);
    $insert->execute(['uid' => $userId, 'qkey' => $qc, 'ahash' => password_hash(strtolower($ac), PASSWORD_DEFAULT)]);

    $pdo->commit();
} catch (PDOException $e) {
    $pdo->rollBack();
    error_log('Saving security questions failed: ' . $e->getMessage());
    respond(false, 'Could not save your security questions. Please try again.');
}

// Now send the registration OTP (this step was moved here from register.php)
$stmt = $pdo->prepare('SELECT first_name FROM users WHERE id_number = :id');
$stmt->execute(['id' => $userId]);
$firstName = $stmt->fetchColumn();

$otpCode = generateOtp($pdo, $userId, 'register');
$emailSent = sendOtpEmail($user['email'], $firstName, $otpCode, 'register');

logActivity('security_questions_saved', $user['email'], $userId, 'OTP sent: ' . ($emailSent ? 'yes' : 'FAILED'));

respond(true, 'Security questions saved! Check your email for a verification code.', [
    'redirect' => '/verify_otp.php?purpose=register&id=' . urlencode($userId),
]);