<?php
declare(strict_types=1);
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/captcha.php';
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

if (!verifyCaptcha((string)($input['captcha_answer'] ?? ''), 'forgot_captcha_code')) {
    respond(false, 'The CAPTCHA code was incorrect. Please try again.');
}

$identifier = trim((string)($input['identifier'] ?? ''));
if ($identifier === '') {
    respond(false, 'Please enter your username or email.');
}

$pdo = getDbConnection();
$stmt = $pdo->prepare('SELECT id_number FROM users WHERE username = :u1 OR email = :u2');
$stmt->execute(['u1' => $identifier, 'u2' => $identifier]);
$user = $stmt->fetch();

// Always respond the same way whether or not the account exists —
// prevents attackers from using this form to enumerate valid accounts.
$genericMessage = 'If that account exists, a security question will be shown.';

if (!$user) {
    logActivity('forgot_password_start', $identifier, null, 'no matching account');
    respond(false, $genericMessage);
}

// Pick one of the user's 3 security questions at random to ask
$stmt = $pdo->prepare('SELECT question_key FROM security_answers WHERE user_id = :uid');
$stmt->execute(['uid' => $user['id_number']]);
$questions = $stmt->fetchAll(PDO::FETCH_COLUMN);

if (empty($questions)) {
    respond(false, $genericMessage);
}

$chosenKey = $questions[array_rand($questions)];
$_SESSION['forgot_question_key'] = $chosenKey;
$_SESSION['forgot_user_id']      = $user['id_number'];

logActivity('forgot_password_start', $identifier, $user['id_number'], "question={$chosenKey}");

respond(true, 'Please answer the question below.', [
    'user_id'  => $user['id_number'],
    'question' => SECURITY_QUESTIONS[$chosenKey] ?? 'Security question',
]);
