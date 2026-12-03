const step1Form = document.getElementById('forgot-step1-form');
const step2Form = document.getElementById('forgot-step2-form');
const step1Msg  = document.getElementById('step1-message');
const step2Msg  = document.getElementById('step2-message');
const captchaImg = document.getElementById('captcha-img');
const captchaBtn = document.getElementById('captcha-refresh');

function setMsg(el, text, type) {
  el.textContent = text;
  el.className = `form-message ${type}`;
}

captchaBtn.addEventListener('click', async () => {
  const res = await fetch(window.BASE_URL + '/php/captcha_image.php?key=forgot_captcha_code&_=' + Date.now());
  const blob = await res.blob();
  captchaImg.src = URL.createObjectURL(blob);
});

step1Form.addEventListener('submit', async (e) => {
  e.preventDefault();
  setMsg(step1Msg, '', '');

  const payload = Object.fromEntries(new FormData(step1Form).entries());
  const btn = document.getElementById('step1-submit');
  btn.disabled = true;

  try {
    const res = await fetch(window.BASE_URL + '/php/auth/forgot_password_start.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload),
    });
    const result = await res.json();
    setMsg(step1Msg, result.message, result.success ? 'success' : 'error');

    if (result.success) {
      document.getElementById('question-label').textContent = result.question;
      document.getElementById('step2-user-id').value = result.user_id;
      step1Form.style.display = 'none';
      step2Form.style.display = 'block';
    } else {
      captchaBtn.click();
    }
  } catch (err) {
    setMsg(step1Msg, 'Could not reach the server. Please try again.', 'error');
  } finally {
    btn.disabled = false;
  }
});

step2Form.addEventListener('submit', async (e) => {
  e.preventDefault();
  setMsg(step2Msg, '', '');

  const payload = Object.fromEntries(new FormData(step2Form).entries());
  const btn = document.getElementById('step2-submit');
  btn.disabled = true;

  try {
    const res = await fetch(window.BASE_URL + '/php/auth/forgot_password_verify.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload),
    });
    const result = await res.json();
    setMsg(step2Msg, result.message, result.success ? 'success' : 'error');

    if (result.success) {
      setTimeout(() => {
        window.location.href = window.BASE_URL + result.redirect;
      }, 1000);
    }
  } catch (err) {
    setMsg(step2Msg, 'Could not reach the server. Please try again.', 'error');
  } finally {
    btn.disabled = false;
  }
});
