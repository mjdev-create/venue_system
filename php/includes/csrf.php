<?php
/**
 * php/includes/csrf.php
 * -------------------------------------------------------------
 * Handout Protection #3 — CSRF Protection.
 *
 * Every form on the site includes a hidden input:
 *   <input type="hidden" name="csrf_token" value="...">
 * whose value comes from $_SESSION['csrf_token'] (set once per
 * session in header.php).
 *
 * Every PHP endpoint that changes data (register, login, create
 * reservation, change password, etc.) calls requireValidCsrf()
 * as its very first line after reading input. If the token sent
 * by the browser does not match the one tied to the user's own
 * session, the request is rejected — this stops a malicious page
 * on another site from submitting hidden forms to our endpoints
 * using the victim's logged-in session.
 * -------------------------------------------------------------
 */

declare(strict_types=1);

function requireValidCsrf(?string $tokenFromRequest): void
{
    if (
        empty($_SESSION['csrf_token']) ||
        empty($tokenFromRequest) ||
        !hash_equals($_SESSION['csrf_token'], $tokenFromRequest)
    ) {
        respond(false, 'Your session has expired or the request could not be verified. Please refresh the page and try again.');
    }
}
