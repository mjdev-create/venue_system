<?php
/**
 * php/includes/validation.php
 * -------------------------------------------------------------
 * All server-side validation rules in one place, using the SEED_*
 * constants from config.php. The same rules are mirrored in
 * js/validation.js for instant client-side feedback, but the
 * server-side copy here is the one that actually decides whether
 * data gets saved — client-side validation can always be bypassed,
 * so it is UX only, never the real security boundary.
 * -------------------------------------------------------------
 */

declare(strict_types=1);

/** Returns an error message, or null if the username is valid. */
function validateUsername(string $username): ?string
{
    $len = strlen($username);
    if ($len < SEED_MIN_USERNAME_LEN || $len > SEED_MAX_USERNAME_LEN) {
        return 'Username must be between ' . SEED_MIN_USERNAME_LEN . ' and ' . SEED_MAX_USERNAME_LEN . ' characters.';
    }
    if (!preg_match('/^[A-Za-z0-9_]+$/', $username)) {
        return 'Username may only contain letters, numbers, and underscores.';
    }
    return null;
}

/** Returns an error message, or null if the password is strong enough. */
function validatePassword(string $password): ?string
{
    if (strlen($password) < SEED_MIN_PASSWORD_LEN) {
        return 'Password must be at least ' . SEED_MIN_PASSWORD_LEN . ' characters long.';
    }
    if (!preg_match('/[A-Z]/', $password)) {
        return 'Password must include at least one uppercase letter.';
    }
    if (!preg_match('/[a-z]/', $password)) {
        return 'Password must include at least one lowercase letter.';
    }
    if (!preg_match('/[0-9]/', $password)) {
        return 'Password must include at least one number.';
    }
    if (!preg_match('/[^A-Za-z0-9]/', $password)) {
        return 'Password must include at least one special character.';
    }
    return null;
}

/** Returns an error message, or null if the name field is valid. */
function validateNameField(string $value, string $label, bool $required = true): ?string
{
    if ($value === '') {
        return $required ? "{$label} is required." : null;
    }
    if (strlen($value) > SEED_MAX_NAME_LEN) {
        return "{$label} must be " . SEED_MAX_NAME_LEN . ' characters or fewer.';
    }
    if (!preg_match("/^[A-Za-zÀ-ÿ' \-\.]+$/u", $value)) {
        return "{$label} may only contain letters, spaces, apostrophes, periods, and hyphens.";
    }
    return null;
}

/** Returns an error message, or null if the PH mobile number is valid. */
function validateContactNumber(string $value): ?string
{
    if (!preg_match('/^09\d{9}$/', $value)) {
        return 'Contact number must be 11 digits starting with 09 (e.g. 09171234567).';
    }
    return null;
}

/** Returns an error message, or null if the email looks valid. */
function validateEmail(string $value): ?string
{
    if (!filter_var($value, FILTER_VALIDATE_EMAIL)) {
        return 'Please enter a valid email address.';
    }
    return null;
}

/** Returns an error message, or null if the zip code is valid. */
function validateZipCode(string $value): ?string
{
    if (!preg_match('/^\d{4}$/', $value)) {
        return 'ZIP code must be exactly 4 digits.';
    }
    return null;
}

/** Returns an error message, or null if the birthdate indicates the user is 18+. */
function validateBirthdateAdult(string $value): ?string
{
    $date = DateTime::createFromFormat('Y-m-d', $value);
    if (!$date) {
        return 'Please enter a valid birthdate.';
    }
    $age = $date->diff(new DateTime())->y;
    if ($age < 18) {
        return 'You must be at least 18 years old to register.';
    }
    if ($age > 100) {
        return 'Please enter a valid birthdate.';
    }
    return null;
}
