<?php
/**
 * php/includes/mailer.php
 * -------------------------------------------------------------
 * All outgoing email goes through PHPMailer + Gmail SMTP (using
 * an App Password, never the real Gmail account password).
 *
 * Three kinds of email the system sends:
 *   1. OTP codes          (register / login / reset)
 *   2. Security alerts    (lockout triggered, password changed)
 *   3. Reservation status (approved / rejected) — optional extra
 *
 * Install PHPMailer first:  composer require phpmailer/phpmailer
 * (run that in the project root — vendor/ is gitignored).
 * -------------------------------------------------------------
 */

declare(strict_types=1);

require_once __DIR__ . '/../../vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

/**
 * Low-level sender shared by every email function below.
 * Returns true/false — callers decide what to do if sending fails
 * (e.g. registration still succeeds even if the email bounces,
 * but we log it so it shows up in troubleshooting).
 */
function sendEmail(string $toEmail, string $toName, string $subject, string $htmlBody): bool
{
    $mail = new PHPMailer(true);

    try {
        $mail->isSMTP();
        $mail->Host       = SMTP_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = SMTP_USERNAME;
        $mail->Password   = SMTP_PASSWORD;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = SMTP_PORT;

        $mail->setFrom(SMTP_FROM_EMAIL, SMTP_FROM_NAME);
        $mail->addAddress($toEmail, $toName);

        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $htmlBody;
        $mail->AltBody = strip_tags($htmlBody);

        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log('Mailer error: ' . ($mail->ErrorInfo ?? $e->getMessage()));
        return false;
    }
}

/** Sends the 6-digit OTP for the given purpose. */
function sendOtpEmail(string $toEmail, string $firstName, string $code, string $purpose): bool
{
    $purposeLabel = match ($purpose) {
        'register' => 'verify your new account',
        'login'    => 'complete your login',
        'reset'    => 'reset your password',
        default    => 'continue',
    };

    $subject = "Your VenueBook verification code: {$code}";
    $body = "
        <div style='font-family:Arial,sans-serif; max-width:480px; margin:0 auto;'>
            <h2 style='color:#1B3A2F;'>VenueBook</h2>
            <p>Hi " . htmlspecialchars($firstName) . ",</p>
            <p>Use the code below to {$purposeLabel}. This code expires in " . SEED_OTP_EXPIRY_MINUTES . " minutes.</p>
            <p style='font-size:32px; font-weight:bold; letter-spacing:8px; background:#F6F3EC; padding:16px 24px; text-align:center; border-radius:8px; color:#1B3A2F;'>{$code}</p>
            <p style='color:#777; font-size:13px;'>If you did not request this, you can safely ignore this email.</p>
        </div>
    ";

    return sendEmail($toEmail, $firstName, $subject, $body);
}

/** Sends a security alert (lockout triggered, password changed, etc). */
function sendSecurityAlertEmail(string $toEmail, string $firstName, string $alertType, string $details): bool
{
    $labels = [
        'lockout'          => 'Your account was temporarily locked',
        'password_changed' => 'Your password was changed',
        'login_new_device' => 'New login detected',
    ];
    $title = $labels[$alertType] ?? 'Security alert on your account';

    $subject = "VenueBook security alert: {$title}";
    $body = "
        <div style='font-family:Arial,sans-serif; max-width:480px; margin:0 auto;'>
            <h2 style='color:#B33A3A;'>Security Alert</h2>
            <p>Hi " . htmlspecialchars($firstName) . ",</p>
            <p><strong>" . htmlspecialchars($title) . "</strong></p>
            <p>" . htmlspecialchars($details) . "</p>
            <p style='color:#777; font-size:13px;'>If this wasn't you, please reset your password immediately and contact the administrator.</p>
        </div>
    ";

    return sendEmail($toEmail, $firstName, $subject, $body);
}
