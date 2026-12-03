/**
 * js/verify_otp.js
 * Handles the 6-box OTP input (auto-advance, backspace, paste),
 * the countdown timer, resend, and the AJAX submit to
 * php/auth/verify_otp.php.
 */

const form      = document.getElementById('otp-form');
const message   = document.getElementById('otp-message');
const submitBtn = document.getElementById('otp-submit');
const timerEl   = document.getElementById('otp-timer');
const resendLink= document.getElementById('resend-link');
const digits    = Array.from(document.querySelectorAll('.otp-digit'));

function setMessage(text, type) {
  message.textContent = text;
  message.className = `form-message ${type}`;
}

// ── Auto-advance between boxes ──────────────────────────────
digits.forEach((input, i) => {
  input.addEventListener('input', () => {
    input.value = input.value.replace(/\D/g, '');
    if (input.value && i < digits.length - 1) {
      digits[i + 1].focus();
    }
  });

  input.addEventListener('keydown', (e) => {
    if (e.key === 'Backspace' && !input.value && i > 0) {
      digits[i - 1].focus();
    }
  });

  input.addEventListener('paste', (e) => {
    e.preventDefault();
    const pasted = (e.clipboardData.getData('text') || '').replace(/\D/g, '').slice(0, digits.length);
    pasted.split('').forEach((char, idx) => {
      if (digits[idx]) digits[idx].value = char;
    });
    const nextEmpty = digits.findIndex(d => !d.value);
    (nextEmpty === -1 ? digits[digits.length - 1] : digits[nextEmpty]).focus();
  });
});

digits[0].focus();

// ── Countdown timer ──────────────────────────────────────────
let secondsLeft = parseInt(timerEl.dataset.seconds || (window.OTP_EXPIRY_MINUTES * 60), 10) || 300;

function tick() {
  secondsLeft--;
  if (secondsLeft <= 0) {
    timerEl.textContent = 'Code expired — request a new one below.';
    submitBtn.disabled = true;
    return;
  }
  const m = Math.floor(secondsLeft / 60);
  const s = secondsLeft % 60;
  timerEl.textContent = `Code expires in ${m}:${String(s).padStart(2, '0')}`;
  setTimeout(tick, 1000);
}
setTimeout(tick, 1000);

// ── Submit ────────────────────────────────────────────────────
form.addEventListener('submit', async (e) => {
  e.preventDefault();
  setMessage('', '');

  const code = digits.map(d => d.value).join('');
  if (code.length !== digits.length) {
    return setMessage('Please enter all 6 digits.', 'error');
  }

  const formData = new FormData(form);
  const payload = Object.fromEntries(formData.entries());
  payload.code = code;

  submitBtn.disabled = true;
  submitBtn.textContent = 'Verifying…';

  try {
    const res = await fetch(window.BASE_URL + '/php/auth/verify_otp.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload),
    });
    const result = await res.json();

    setMessage(result.message, result.success ? 'success' : 'error');

    if (result.success) {
      setTimeout(() => {
        window.location.href = window.BASE_URL + (result.redirect || '/login.php');
      }, 1000);
    } else {
      digits.forEach(d => d.value = '');
      digits[0].focus();
    }
  } catch (err) {
    setMessage('Could not reach the server. Please try again.', 'error');
  } finally {
    submitBtn.disabled = false;
    submitBtn.textContent = 'Verify code';
  }
});

// ── Resend code ────────────────────────────────────────────────
resendLink.addEventListener('click', async (e) => {
  e.preventDefault();
  setMessage('', '');

  const payload = {
    csrf_token: form.querySelector('[name="csrf_token"]').value,
    purpose:    form.querySelector('[name="purpose"]').value,
    user_id:    form.querySelector('[name="user_id"]').value,
  };

  try {
    const res = await fetch(window.BASE_URL + '/php/auth/resend_otp.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload),
    });
    const result = await res.json();
    setMessage(result.message, result.success ? 'success' : 'error');

    if (result.success) {
      secondsLeft = (window.OTP_EXPIRY_MINUTES || 5) * 60;
      digits.forEach(d => d.value = '');
      digits[0].focus();
    }
  } catch (err) {
    setMessage('Could not reach the server. Please try again.', 'error');
  }
});