/**
 * js/register.js
 * Handles the registration form: live validation hints, CAPTCHA
 * refresh, and the AJAX submit to php/auth/register.php.
 * On success, redirects to security_questions.php (not straight
 * to OTP anymore — that happens after questions are set up).
 */

const form        = document.getElementById('register-form');
const message     = document.getElementById('register-message');
const submitBtn   = document.getElementById('register-submit');
const captchaImg  = document.getElementById('captcha-img');
const captchaBtn  = document.getElementById('captcha-refresh');

function setMessage(text, type) {
  message.textContent = text;
  message.className = `form-message ${type}`;
}

async function refreshCaptcha() {
  try {
    const res = await fetch(window.BASE_URL + '/php/captcha_image.php?key=captcha_code&_=' + Date.now(), {
      cache: 'no-store',
    });
    if (!res.ok) return;
    const blob = await res.blob();
    const oldUrl = captchaImg.src;
    captchaImg.src = URL.createObjectURL(blob);
    if (oldUrl.startsWith('blob:')) URL.revokeObjectURL(oldUrl);
  } catch (err) {
    console.error('CAPTCHA refresh error:', err);
  }
}

captchaBtn.addEventListener('click', refreshCaptcha);

document.getElementById('username').addEventListener('input', (e) => {
  setFieldError(e.target, validateUsernameClient(e.target.value));
});
document.getElementById('password').addEventListener('input', (e) => {
  setFieldError(e.target, validatePasswordClient(e.target.value));
});
document.getElementById('contact_number').addEventListener('input', (e) => {
  setFieldError(e.target, validateContactNumberClient(e.target.value));
});

form.addEventListener('submit', async (e) => {
  e.preventDefault();
  setMessage('', '');

  const password = document.getElementById('password').value;
  const confirm  = document.getElementById('confirm_password').value;
  if (password !== confirm) {
    return setMessage('Passwords do not match.', 'error');
  }

  const formData = new FormData(form);
  const payload = Object.fromEntries(formData.entries());
  payload.privacy_consent = document.getElementById('privacy_consent').checked;

  submitBtn.disabled = true;
  submitBtn.textContent = 'Creating account…';

  try {
    const res = await fetch(window.BASE_URL + '/php/auth/register.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload),
    });
    const result = await res.json();

    setMessage(result.message, result.success ? 'success' : 'error');

    if (result.success) {
      setTimeout(() => {
        window.location.href = window.BASE_URL + result.redirect;
      }, 1000);
    } else {
      await refreshCaptcha();
      document.getElementById('captcha_answer').value = '';
    }
  } catch (err) {
    setMessage('Could not reach the server. Please try again.', 'error');
  } finally {
    submitBtn.disabled = false;
    submitBtn.textContent = 'Create account';
  }
});