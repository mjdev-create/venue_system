<?php
/**
 * php/includes/activity_log.php
 * -------------------------------------------------------------
 * Handout Protection #9 — Activity/Audit Logging.
 *
 * ONE function, called from every security-relevant event in the
 * system (register, login success/fail, lockout, OTP sent/failed,
 * password change, reservation created, admin actions, etc).
 *
 * This single log table is what:
 *   - the admin Security Monitoring Dashboard reads from (read-only)
 *   - the CLI monitoring script (scripts/monitor.php) scans for
 *     the 4 required attack patterns
 *
 * Logging is "fail open" on purpose: if writing the log row fails
 * for some reason, we do NOT want that to block the user's actual
 * action (e.g. a successful login should never fail just because
 * the log insert had a hiccup) — so errors here are swallowed and
 * written to the PHP error log instead.
 * -------------------------------------------------------------
 */

declare(strict_types=1);

/**
 * @param string      $eventType     e.g. 'register_success','login_fail','lockout_tier1',
 *                                   'otp_sent','otp_fail','password_change','reservation_created',
 *                                   'admin_action', 'honeypot_triggered'
 * @param string|null $usernameTyped the raw username/email the visitor typed (even if login failed)
 * @param string|null $userId        the matched user's id_number, if known
 * @param string|null $details       short human-readable extra context
 */
function logActivity(
    string $eventType,
    ?string $usernameTyped = null,
    ?string $userId = null,
    ?string $details = null
): void {
    try {
        $pdo = getDbConnection();
        $stmt = $pdo->prepare(
            'INSERT INTO activity_log (event_type, username_typed, user_id, ip_address, user_agent, details)
             VALUES (:event_type, :username_typed, :user_id, :ip, :ua, :details)'
        );
        $stmt->execute([
            'event_type'     => $eventType,
            'username_typed' => $usernameTyped,
            'user_id'        => $userId,
            'ip'             => getClientIp(),
            'ua'             => getUserAgent(),
            'details'        => $details,
        ]);
    } catch (Throwable $e) {
        error_log('logActivity failed: ' . $e->getMessage());
    }
}
