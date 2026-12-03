const form      = document.getElementById('add-venue-form');
const message   = document.getElementById('add-venue-message');
const submitBtn = document.getElementById('add-venue-submit');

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
    const res = await fetch(window.BASE_URL + '/php/admin/add_venue_handler.php', {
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
  }
});

document.querySelectorAll('.toggle-venue-btn').forEach(btn => {
  btn.addEventListener('click', async () => {
    const id = btn.dataset.id;
    const makeActive = btn.dataset.active === '0' ? 1 : 0;

    btn.disabled = true;
    try {
      const res = await fetch(window.BASE_URL + '/php/admin/toggle_venue.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ id, active: makeActive }),
      });
      const result = await res.json();
      if (result.success) {
        window.location.reload();
      } else {
        alert(result.message);
        btn.disabled = false;
      }
    } catch (err) {
      alert('Could not reach the server.');
      btn.disabled = false;
    }
  });
});