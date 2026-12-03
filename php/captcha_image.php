<?php
/**
 * php/captcha_image.php
 * Serves a fresh CAPTCHA PNG directly (used as an <img src="..."> target
 * when JS wants to "refresh" the captcha without reloading the whole page).
 */
declare(strict_types=1);
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/includes/captcha.php';

$sessionKey = $_GET['key'] ?? 'captcha_code';
$dataUri = generateCaptcha($sessionKey);

// Strip the data URI prefix and output raw PNG bytes
$base64 = substr($dataUri, strpos($dataUri, ',') + 1);
header('Content-Type: image/png');
header('Cache-Control: no-store, no-cache, must-revalidate');
echo base64_decode($base64);
