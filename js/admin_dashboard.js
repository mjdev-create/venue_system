document.querySelectorAll('.approve-btn, .reject-btn').forEach(btn => {
  btn.addEventListener('click', async () => {
    const id     = btn.dataset.id;
    const action = btn.classList.contains('approve-btn') ? 'approve' : 'reject';

    if (!confirm(`Are you sure you want to ${action} this reservation?`)) return;

    btn.disabled = true;

    try {
      const res = await fetch(window.BASE_URL + '/php/admin/update_reservation.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ id, action }),
      });
      const result = await res.json();
      if (result.success) {
        btn.closest('tr').remove();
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
