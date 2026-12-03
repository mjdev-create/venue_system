const form      = document.getElementById('change-password-form');
const message   = document.getElementById('change-password-message');
const submitBtn = document.getElementById('change-password-submit');

function setMessage(text, type) {
  message.textContent = text;
  message.className = `form-message ${type}`;
}

form.addEventListener('submit', async (e) => {
  e.preventDefault();
  setMessage('', '');

  const newPw  = document.getElementById('new_password').value;
  const confPw = document.getElementById('confirm_password').value;
  if (newPw !== confPw) {
    return setMessage('Passwords do not match.', 'error');
  }

  const payload = Object.fromEntries(new FormData(form).entries());

  submitBtn.disabled = true;
  submitBtn.textContent = 'Saving…';

  try {
    const res = await fetch(window.BASE_URL + '/php/auth/change_password.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload),
    });
    const result = await res.json();
    setMessage(result.message, result.success ? 'success' : 'error');

    if (result.success) {
      setTimeout(() => {
        window.location.href = window.BASE_URL + (result.redirect || '/login.php');
      }, 1200);
    }
  } catch (err) {
    setMessage('Could not reach the server. Please try again.', 'error');
  } finally {
    submitBtn.disabled = false;
    submitBtn.textContent = 'Set new password';
  }
});
