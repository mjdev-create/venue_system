<?php
/**
 * php/includes/otp.php
 * -------------------------------------------------------------
 * One-Time Password generation/verification for: registration
 * verification, 2-step login, and password reset.
 *
 * Security choices worth explaining in the demo:
 *  - The 6-digit code itself is HASHED before storage (same as a
 *    password) — if the otps table leaked, no one could read the
 *    actual codes or reuse them.
 *  - Each code expires after SEED_OTP_EXPIRY_MINUTES (5 min for
 *    this student) — enforced by comparing against expires_at,
 *    never trusting the client's clock.
 *  - A code can only be used once (`used` flag flips to 1 the
 *    moment it succeeds).
 *  - verifyOtp() counts attempts and will refuse the row entirely
 *    after 5 wrong tries, closing the brute-force window on the
 *    OTP itself (this is also one of the 4 patterns the
 *    monitoring script looks for: OTP guessing).
 * -------------------------------------------------------------
 */

declare(strict_types=1);

/**
 * Creates a new OTP row for this user+purpose and returns the
 * PLAIN 6-digit code (only this call ever sees the plain value —
 * it is for sending in the email right now, then discarded).
 */
function generateOtp(PDO $pdo, string $userId, string $purpose): string
{
    $code = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    $hash = password_hash($code, PASSWORD_DEFAULT);
    $expiresAt = date('Y-m-d H:i:s', time() + SEED_OTP_EXPIRY_MINUTES * 60);

    // Invalidate any previous unused OTP of the same purpose for this user
    $pdo->prepare('UPDATE otps SET used = 1 WHERE user_id = :uid AND purpose = :purpose AND used = 0')
        ->execute(['uid' => $userId, 'purpose' => $purpose]);

    $pdo->prepare(
        'INSERT INTO otps (user_id, purpose, code_hash, expires_at) VALUES (:uid, :purpose, :hash, :expires)'
    )->execute(['uid' => $userId, 'purpose' => $purpose, 'hash' => $hash, 'expires' => $expiresAt]);

    return $code;
}

/**
 * Verifies a submitted OTP code. Returns true/false. On repeated
 * wrong attempts for the same row, the row is permanently spent
 * (used=1) once attempts >= 5, forcing the user to request a new one.
 */
function verifyOtp(PDO $pdo, string $userId, string $purpose, string $submittedCode): bool
{
    $stmt = $pdo->prepare(
        'SELECT id, code_hash, attempts, expires_at, used FROM otps
         WHERE user_id = :uid AND purpose = :purpose
         ORDER BY id DESC LIMIT 1'
    );
    $stmt->execute(['uid' => $userId, 'purpose' => $purpose]);
    $row = $stmt->fetch();

    if (!$row || (int)$row['used'] === 1) {
        return false;
    }

    if (strtotime($row['expires_at']) < time()) {
        return false; // expired
    }

    if ((int)$row['attempts'] >= 5) {
        return false; // too many guesses — this row is dead
    }

    $isValid = password_verify($submittedCode, $row['code_hash']);

    if ($isValid) {
        $pdo->prepare('UPDATE otps SET used = 1 WHERE id = :id')->execute(['id' => $row['id']]);
        return true;
    }

    $pdo->prepare('UPDATE otps SET attempts = attempts + 1 WHERE id = :id')->execute(['id' => $row['id']]);
    logActivity('otp_fail', null, $userId, "purpose={$purpose}");
    return false;
}
