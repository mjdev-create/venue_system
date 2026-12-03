const form      = document.getElementById('reservation-form');
const message   = document.getElementById('reservation-message');
const submitBtn = document.getElementById('reservation-submit');

function setMessage(text, type) {
  message.textContent = text;
  message.className = `form-message ${type}`;
}

form.addEventListener('submit', async (e) => {
  e.preventDefault();
  setMessage('', '');

  const payload = Object.fromEntries(new FormData(form).entries());

  submitBtn.disabled = true;
  submitBtn.textContent = 'Submitting…';

  try {
    const res = await fetch(window.BASE_URL + '/php/reservations/create.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload),
    });
    const result = await res.json();
    setMessage(result.message, result.success ? 'success' : 'error');

    if (result.success) {
      setTimeout(() => window.location.reload(), 1000);
    }
  } catch (err) {
    setMessage('Could not reach the server. Please try again.', 'error');
  } finally {
    submitBtn.disabled = false;
    submitBtn.textContent = 'Submit reservation';
  }
});
