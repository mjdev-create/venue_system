<?php
/**
 * config/config.sample.php
 * -------------------------------------------------------------
 * This is a TEMPLATE. Copy it to config.php and fill in real
 * values. THIS file (with fake values) is safe to commit to Git.
 * config.php (with real secrets) must NEVER be committed — it is
 * listed in .gitignore.
 * -------------------------------------------------------------
 */

declare(strict_types=1);

ini_set('display_errors', '0');
ini_set('log_errors', '1');
ini_set('error_log', __DIR__ . '/../logs/php-error.log');
error_reporting(E_ALL);

// Seed table values — replace with YOUR OWN, derived from YOUR student number
// (see handout section 2.2)
define('SEED_MIN_USERNAME_LEN', 6);
define('SEED_MAX_USERNAME_LEN', 16);
define('SEED_MIN_PASSWORD_LEN', 8);
define('SEED_MAX_NAME_LEN', 20);
define('SEED_FAILS_BEFORE_FORGOT_LINK', 2);
define('SEED_LOCKOUT_TIER1_SECONDS', 15);
define('SEED_LOCKOUT_TIER2_SECONDS', 30);
define('SEED_LOCKOUT_TIER3_SECONDS', 60);
define('SEED_OTP_EXPIRY_MINUTES', 3);
define('SEED_IDLE_TIMEOUT_MINUTES', 5);
define('SEED_IP_BLOCK_THRESHOLD', 8);
define('SEED_QUESTION_A', 'Q1');
define('SEED_QUESTION_B', 'Q2');
define('SEED_QUESTION_C', 'Q3');

define('DB_HOST',    '127.0.0.1');
define('DB_PORT',    3306);
define('DB_NAME',    'your_db_name');
define('DB_USER',    'root');
define('DB_PASS',    '');
define('DB_CHARSET', 'utf8mb4');

define('SMTP_HOST',       'smtp.gmail.com');
define('SMTP_PORT',       587);
define('SMTP_USERNAME',   'example@gmail.com');
define('SMTP_PASSWORD',   'xxxxxxxxxxxxxxxx');
define('SMTP_FROM_EMAIL', 'example@gmail.com');
define('SMTP_FROM_NAME',  'Your System Name');

define('CAPTCHA_LENGTH', 5);

define('ENCRYPTION_KEY', hex2bin('0000000000000000000000000000000000000000000000000000000000000000'));

ini_set('session.cookie_httponly', '1');
ini_set('session.use_strict_mode', '1');
ini_set('session.cookie_samesite', 'Lax');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');

function getDbConnection(): PDO
{
    static $pdo = null;
    if ($pdo !== null) return $pdo;

    $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', DB_HOST, DB_PORT, DB_NAME, DB_CHARSET);
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    } catch (PDOException $e) {
        error_log('DB connection failed: ' . $e->getMessage());
        http_response_code(500);
        die(json_encode(['success' => false, 'message' => 'A system error occurred. Please try again later.']));
    }

    return $pdo;
}

function respond(bool $success, string $message, array $extra = []): void
{
    header('Content-Type: application/json');
    echo json_encode(array_merge(['success' => $success, 'message' => $message], $extra), JSON_UNESCAPED_UNICODE);
    exit;
}

function getClientIp(): string
{
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

function getUserAgent(): string
{
    return substr($_SERVER['HTTP_USER_AGENT'] ?? 'unknown', 0, 255);
}
