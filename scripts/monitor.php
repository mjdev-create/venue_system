<?php
/**
 * scripts/monitor.php
 * -------------------------------------------------------------
 * Run from the command line:   php scripts/monitor.php
 *
 * Scans activity_log for the 4 required attack patterns and
 * writes any findings into security_flags, which the admin
 * dashboard then displays (read-only). This is meant to be run
 * periodically (e.g. via Windows Task Scheduler every few minutes),
 * or manually before your live demo to show fresh flags.
 *
 * Patterns detected:
 *   1. ip_over_threshold   — one IP with >= SEED_IP_BLOCK_THRESHOLD
 *                             failed logins in the last 10 minutes
 *   2. account_targeted    — one specific username/email targeted
 *                             by >= 5 failed logins in the last hour
 *                             from multiple different IPs (credential
 *                             stuffing pattern, not just one person
 *                             forgetting their own password)
 *   3. otp_guessing         — >= 5 otp_fail events for the same user
 *                             within 10 minutes (brute-forcing a code)
 *   4. off_hours_login      — a successful login between 12am-5am
 *                             local time (unusual access pattern)
 * -------------------------------------------------------------
 */

declare(strict_types=1);
require_once __DIR__ . '/../config/config.php';

$pdo = getDbConnection();
$today = date('Y-m-d');
$flagsWritten = 0;

function writeFlag(PDO $pdo, string $pattern, string $target, string $severity, string $details, string $today): int
{
    try {
        $stmt = $pdo->prepare(
            'INSERT IGNORE INTO security_flags (pattern_type, target, severity, details, flag_date)
             VALUES (:pattern, :target, :sev, :details, :date)'
        );
        $stmt->execute([
            'pattern' => $pattern,
            'target'  => $target,
            'sev'     => $severity,
            'details' => $details,
            'date'    => $today,
        ]);
        return $stmt->rowCount();
    } catch (Throwable $e) {
        echo "  [!] Could not write flag: " . $e->getMessage() . "\n";
        return 0;
    }
}

echo "========================================\n";
echo " VenueBook Security Monitor\n";
echo " Run time: " . date('Y-m-d H:i:s') . "\n";
echo "========================================\n\n";

// ── Pattern 1: IP over threshold ─────────────────────────────
echo "[1] Checking for IPs over the failed-login threshold (" . SEED_IP_BLOCK_THRESHOLD . " in 10 min)...\n";
$stmt = $pdo->prepare(
    "SELECT ip_address, COUNT(*) AS fails
     FROM activity_log
     WHERE event_type IN ('login_fail', 'register_captcha_fail', 'login_captcha_fail')
       AND created_at >= (NOW() - INTERVAL 10 MINUTE)
     GROUP BY ip_address
     HAVING fails >= :threshold"
);
$stmt->execute(['threshold' => SEED_IP_BLOCK_THRESHOLD]);
foreach ($stmt->fetchAll() as $row) {
    $written = writeFlag(
        $pdo, 'ip_over_threshold', $row['ip_address'], 'HIGH',
        "{$row['fails']} failed attempts from this IP in the last 10 minutes",
        $today
    );
    $flagsWritten += $written;
    echo "  -> {$row['ip_address']}: {$row['fails']} fails" . ($written ? " [FLAGGED]" : " [already flagged today]") . "\n";

    // Also actively block the IP for the lockout window
    $pdo->prepare('INSERT INTO ip_blocks (ip_address, blocked_until) VALUES (:ip, :until)')
        ->execute(['ip' => $row['ip_address'], 'until' => date('Y-m-d H:i:s', time() + SEED_LOCKOUT_TIER3_SECONDS)]);
}
if ($stmt->rowCount() === 0) echo "  (none found)\n";

// ── Pattern 2: specific account targeted from multiple IPs ──
echo "\n[2] Checking for accounts targeted from multiple IPs (credential stuffing)...\n";
$stmt = $pdo->query(
    "SELECT username_typed, COUNT(*) AS fails, COUNT(DISTINCT ip_address) AS distinct_ips
     FROM activity_log
     WHERE event_type = 'login_fail'
       AND username_typed IS NOT NULL
       AND created_at >= (NOW() - INTERVAL 1 HOUR)
     GROUP BY username_typed
     HAVING fails >= 5 AND distinct_ips >= 3"
);
foreach ($stmt->fetchAll() as $row) {
    $written = writeFlag(
        $pdo, 'account_targeted', $row['username_typed'], 'HIGH',
        "{$row['fails']} failed logins from {$row['distinct_ips']} different IPs in the last hour",
        $today
    );
    $flagsWritten += $written;
    echo "  -> {$row['username_typed']}: {$row['fails']} fails from {$row['distinct_ips']} IPs" . ($written ? " [FLAGGED]" : " [already flagged today]") . "\n";
}
if ($stmt->rowCount() === 0) echo "  (none found)\n";

// ── Pattern 3: OTP guessing ───────────────────────────────────
echo "\n[3] Checking for OTP brute-force attempts...\n";
$stmt = $pdo->query(
    "SELECT user_id, COUNT(*) AS fails
     FROM activity_log
     WHERE event_type = 'otp_fail'
       AND user_id IS NOT NULL
       AND created_at >= (NOW() - INTERVAL 10 MINUTE)
     GROUP BY user_id
     HAVING fails >= 5"
);
foreach ($stmt->fetchAll() as $row) {
    $written = writeFlag(
        $pdo, 'otp_guessing', $row['user_id'], 'MED',
        "{$row['fails']} failed OTP attempts for this account in 10 minutes",
        $today
    );
    $flagsWritten += $written;
    echo "  -> {$row['user_id']}: {$row['fails']} OTP fails" . ($written ? " [FLAGGED]" : " [already flagged today]") . "\n";
}
if ($stmt->rowCount() === 0) echo "  (none found)\n";

// ── Pattern 4: off-hours login ─────────────────────────────────
echo "\n[4] Checking for off-hours successful logins (12am-5am)...\n";
$stmt = $pdo->query(
    "SELECT user_id, username_typed, created_at
     FROM activity_log
     WHERE event_type = 'login_success'
       AND HOUR(created_at) BETWEEN 0 AND 4
       AND created_at >= (NOW() - INTERVAL 1 DAY)"
);
foreach ($stmt->fetchAll() as $row) {
    $written = writeFlag(
        $pdo, 'off_hours_login', $row['username_typed'] ?? $row['user_id'], 'LOW',
        "Login at {$row['created_at']} (between 12am-5am)",
        $today
    );
    $flagsWritten += $written;
    echo "  -> {$row['username_typed']} at {$row['created_at']}" . ($written ? " [FLAGGED]" : " [already flagged today]") . "\n";
}
if ($stmt->rowCount() === 0) echo "  (none found)\n";

echo "\n========================================\n";
echo " Scan complete. {$flagsWritten} new flag(s) written.\n";
echo "========================================\n";
