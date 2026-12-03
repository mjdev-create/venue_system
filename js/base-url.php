<?php
/**
 * js/base-url.php
 * -------------------------------------------------------------
 * Outputs a tiny JavaScript file that sets window.BASE_URL.
 *
 * Why this exists: our Content-Security-Policy header (protection
 * #12, set in .htaccess) only allows scripts from 'self' — i.e.
 * actual .js files served by this same origin, not inline
 * <script> blocks written directly into the HTML. That CSP rule
 * is exactly what stops an attacker from injecting a malicious
 * inline <script> via an XSS hole elsewhere on the page.
 *
 * So instead of printing <script>window.BASE_URL = "...";</script>
 * directly in header.php (which CSP correctly blocks), we serve
 * BASE_URL from a real .php file that outputs JavaScript — this
 * satisfies 'self' because it IS a same-origin script file, while
 * still letting every other .js file on the site read the project's
 * base path without hardcoding it in multiple places.
 * -------------------------------------------------------------
 */
declare(strict_types=1);
require_once __DIR__ . '/../config/config.php';

header('Content-Type: application/javascript; charset=UTF-8');
header('Cache-Control: no-store');

echo 'window.BASE_URL = ' . json_encode(BASE_URL) . ';';
echo 'window.OTP_EXPIRY_MINUTES = ' . json_encode(SEED_OTP_EXPIRY_MINUTES) . ';';