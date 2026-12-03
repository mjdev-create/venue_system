/**
 * js/login.js
 * Handles the login form submit, CAPTCHA refresh, the "Forgot
 * password?" link reveal, and a live countdown timer when the
 * account gets locked out.
 */

const form         = document.getElementById('login-form');
const message      = document.getElementById('login-message');
const submitBtn     = document.getElementById('login-submit');
const captchaImg    = document.getElementById('captcha-img');
const captchaBtn     = document.getElementById('captcha-refresh');
const forgotWrap     = document.getElementById('forgot-link-wrap');

let countdownInterval = null;

function setMessage(text, type) {
  message.textContent = text;
  message.className = `form-message ${type}`;
}

function clearCountdown() {
  if (countdownInterval) {
    clearInterval(countdownInterval);
    countdownInterval = null;
  }
}

/**
 * Starts a live countdown in the message box, e.g.
 * "Account locked. Try again in 16 seconds." then ticking down
 * to 15, 14, 13... until it hits 0, at which point the form is
 * re-enabled automatically.
 */
function startLockoutCountdown(seconds) {
  clearCountdown();
  let remaining = seconds;

  submitBtn.disabled = true;

  function render() {
    setMessage(`Account locked due to too many failed attempts. Try again in ${remaining} second(s).`, 'error');
  }

  render();

  countdownInterval = setInterval(() => {
    remaining--;
    if (remaining <= 0) {
      clearCountdown();
      submitBtn.disabled = false;
      setMessage('You can try logging in again now.', 'success');
      return;
    }
    render();
  }, 1000);
}

async function refreshCaptcha() {
  try {
    const res = await fetch(window.BASE_URL + '/php/captcha_image.php?key=login_captcha_code&_=' + Date.now(), {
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

form.addEventListener('submit', async (e) => {
  e.preventDefault();
  clearCountdown();
  setMessage('', '');

  const formData = new FormData(form);
  const payload = Object.fromEntries(formData.entries());

  submitBtn.disabled = true;
  submitBtn.textContent = 'Logging in…';

  try {
    const res = await fetch(window.BASE_URL + '/php/auth/login.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload),
    });
    const result = await res.json();

    if (result.success) {
      setMessage(result.message, 'success');
      setTimeout(() => {
        window.location.href = window.BASE_URL + (result.redirect || '/verify_otp.php?purpose=login');
      }, 800);
    } else {
      await refreshCaptcha();
      document.getElementById('captcha_answer').value = '';

      if (result.show_forgot_link) {
        forgotWrap.style.display = 'block';
      }

      // If the server tells us exactly how many seconds are left,
      // start a live countdown instead of a static message.
      if (result.lockout_seconds && result.lockout_seconds > 0) {
        startLockoutCountdown(result.lockout_seconds);
      } else {
        setMessage(result.message, 'error');
        submitBtn.disabled = false;
      }
    }
  } catch (err) {
    setMessage('Could not reach the server. Please try again.', 'error');
    submitBtn.disabled = false;
  } finally {
    submitBtn.textContent = 'Log in';
  }
});