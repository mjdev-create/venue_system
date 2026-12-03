<?php
declare(strict_types=1);
require_once __DIR__ . '/config/config.php';

if (empty($_SESSION['user_id'])) {
    header('Location: ' . BASE_URL . '/login.php');
    exit;
}

$pdo = getDbConnection();
$userId = $_SESSION['user_id'];

$venues = $pdo->query('SELECT id, name, capacity FROM venues WHERE is_active = 1 ORDER BY name')->fetchAll();

$preselectVenue = isset($_GET['new']) ? (int)$_GET['new'] : null;

$stmt = $pdo->prepare(
    'SELECT r.id, r.event_name, r.event_date, r.start_time, r.end_time, r.status, v.name AS venue_name
     FROM reservations r JOIN venues v ON v.id = r.venue_id
     WHERE r.user_id = :uid ORDER BY r.event_date DESC, r.start_time DESC'
);
$stmt->execute(['uid' => $userId]);
$myReservations = $stmt->fetchAll();

$pageTitle = 'My Reservations';
require __DIR__ . '/php/includes/header.php';
?>

<div class="section">
  <div class="section-head">
    <h1>Reserve a venue</h1>
  </div>

  <div class="auth-card" style="max-width:640px;">
    <form id="reservation-form" novalidate>
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

      <div class="field">
        <label for="venue_id">Venue</label>
        <select id="venue_id" name="venue_id" required>
          <option value="">Select a venue</option>
          <?php foreach ($venues as $v): ?>
            <option value="<?= $v['id'] ?>" <?= $preselectVenue === (int)$v['id'] ? 'selected' : '' ?>>
              <?= htmlspecialchars($v['name']) ?> (cap. <?= (int)$v['capacity'] ?>)
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="field">
        <label for="event_name">Event name</label>
        <input type="text" id="event_name" name="event_name" maxlength="150" required>
      </div>

      <div class="form-grid">
        <div class="field">
          <label for="event_date">Event date</label>
          <input type="date" id="event_date" name="event_date" required min="<?= date('Y-m-d') ?>">
        </div>
        <div class="field">
          <label for="expected_attendees">Expected attendees</label>
          <input type="number" id="expected_attendees" name="expected_attendees" min="1" required>
        </div>
        <div class="field">
          <label for="start_time">Start time</label>
          <input type="time" id="start_time" name="start_time" required>
        </div>
        <div class="field">
          <label for="end_time">End time</label>
          <input type="time" id="end_time" name="end_time" required>
        </div>
      </div>

      <div class="field full">
        <label for="purpose">Purpose / description</label>
        <textarea id="purpose" name="purpose" rows="3" maxlength="500"></textarea>
      </div>

      <div id="reservation-message" class="form-message"></div>
      <button type="submit" class="btn btn-primary" id="reservation-submit">Submit reservation</button>
    </form>
  </div>
</div>

<div class="section">
  <div class="section-head"><h2>Your reservations</h2></div>

  <?php if (empty($myReservations)): ?>
    <p class="page-subtitle">You haven't made any reservations yet.</p>
  <?php else: ?>
    <table class="data-table">
      <thead>
        <tr><th>Event</th><th>Venue</th><th>Date</th><th>Time</th><th>Status</th></tr>
      </thead>
      <tbody>
        <?php foreach ($myReservations as $r): ?>
          <tr>
            <td><?= htmlspecialchars($r['event_name']) ?></td>
            <td><?= htmlspecialchars($r['venue_name']) ?></td>
            <td><?= htmlspecialchars($r['event_date']) ?></td>
            <td><?= substr($r['start_time'], 0, 5) ?>–<?= substr($r['end_time'], 0, 5) ?></td>
            <td><span class="badge badge-<?= htmlspecialchars($r['status']) ?>"><?= htmlspecialchars(ucfirst($r['status'])) ?></span></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
</div>

<script src="<?= BASE_URL ?>/js/reservations.js"></script>

<?php require __DIR__ . '/php/includes/footer.php'; ?>
