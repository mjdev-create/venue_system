/**
 * js/validation.js
 * -------------------------------------------------------------
 * Client-side mirror of php/includes/validation.php. This exists
 * purely for instant feedback (UX) — the server ALWAYS re-checks
 * everything in validation.php before saving anything, because
 * client-side checks can be bypassed by anyone using devtools or
 * calling the PHP endpoint directly with curl/Postman.
 * -------------------------------------------------------------
 */

const SEED = {
  minUsername: 7,
  maxUsername: 18,
  minPassword: 10,
  maxName: 22,
};

function validateUsernameClient(value) {
  if (value.length < SEED.minUsername || value.length > SEED.maxUsername) {
    return `Username must be ${SEED.minUsername}-${SEED.maxUsername} characters.`;
  }
  if (!/^[A-Za-z0-9_]+$/.test(value)) {
    return 'Username may only contain letters, numbers, and underscores.';
  }
  return null;
}

function validatePasswordClient(value) {
  if (value.length < SEED.minPassword) return `Password must be at least ${SEED.minPassword} characters.`;
  if (!/[A-Z]/.test(value)) return 'Password needs an uppercase letter.';
  if (!/[a-z]/.test(value)) return 'Password needs a lowercase letter.';
  if (!/[0-9]/.test(value)) return 'Password needs a number.';
  if (!/[^A-Za-z0-9]/.test(value)) return 'Password needs a special character.';
  return null;
}

function validateContactNumberClient(value) {
  if (!/^09\d{9}$/.test(value)) return 'Contact number must be 11 digits starting with 09.';
  return null;
}

function setFieldError(input, message) {
  input.setCustomValidity(message || '');
}
