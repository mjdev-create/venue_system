const form      = document.getElementById('add-admin-form');
const message   = document.getElementById('add-admin-message');
const submitBtn = document.getElementById('add-admin-submit');

function setMessage(text, type) {
  message.textContent = text;
  message.className = `form-message ${type}`;
}

form.addEventListener('submit', async (e) => {
  e.preventDefault();
  setMessage('', '');

  const payload = Object.fromEntries(new FormData(form).entries());
  submitBtn.disabled = true;

  try {
    const res = await fetch(window.BASE_URL + '/php/admin/add_admin_handler.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload),
    });
    const result = await res.json();
    setMessage(result.message, result.success ? 'success' : 'error');
    if (result.success) form.reset();
  } catch (err) {
    setMessage('Could not reach the server. Please try again.', 'error');
  } finally {
    submitBtn.disabled = false;
  }
});
