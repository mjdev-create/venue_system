/**
 * js/security_questions.js
 * Keeps the 3 question dropdowns from allowing the same question
 * twice: whenever any dropdown changes, every OTHER dropdown's
 * currently-disabled options are recalculated based on what's
 * selected elsewhere.
 */

const selects = Array.from(document.querySelectorAll('.question-select'));

function syncDisabledOptions() {
  const chosen = selects.map(s => s.value).filter(v => v !== '');

  selects.forEach(select => {
    const myValue = select.value;
    Array.from(select.options).forEach(opt => {
      if (opt.value === '') return; // keep the placeholder enabled
      // Disable this option if it's chosen in ANOTHER dropdown
      opt.disabled = chosen.includes(opt.value) && opt.value !== myValue;
    });
  });
}

selects.forEach(select => {
  select.addEventListener('change', syncDisabledOptions);
});

syncDisabledOptions();

// ── Submit ────────────────────────────────────────────────────
const form      = document.getElementById('security-questions-form');
const message   = document.getElementById('security-questions-message');
const submitBtn = document.getElementById('security-questions-submit');

function setMessage(text, type) {
  message.textContent = text;
  message.className = `form-message ${type}`;
}

form.addEventListener('submit', async (e) => {
  e.preventDefault();
  setMessage('', '');

  const qa = document.getElementById('question_a').value;
  const qb = document.getElementById('question_b').value;
  const qc = document.getElementById('question_c').value;

  if (qa === qb || qa === qc || qb === qc) {
    return setMessage('Please choose 3 different questions.', 'error');
  }

  const payload = Object.fromEntries(new FormData(form).entries());

  submitBtn.disabled = true;
  submitBtn.textContent = 'Saving…';

  try {
    const res = await fetch(window.BASE_URL + '/php/auth/save_security_questions.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload),
    });
    const result = await res.json();
    setMessage(result.message, result.success ? 'success' : 'error');

    if (result.success) {
      setTimeout(() => {
        window.location.href = window.BASE_URL + result.redirect;
      }, 800);
    }
  } catch (err) {
    setMessage('Could not reach the server. Please try again.', 'error');
  } finally {
    submitBtn.disabled = false;
    submitBtn.textContent = 'Continue';
  }
});