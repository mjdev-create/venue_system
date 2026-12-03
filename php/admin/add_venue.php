<?php
declare(strict_types=1);
require_once __DIR__ . '/../../config/config.php';

if (empty($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: ' . BASE_URL . '/login.php');
    exit;
}

$pdo = getDbConnection();
$venues = $pdo->query('SELECT id, name, location, capacity, is_active FROM venues ORDER BY name')->fetchAll();

$pageTitle = 'Manage Venues';
require __DIR__ . '/../includes/header.php';
?>

<h1>Manage Venues</h1>
<p class="page-subtitle">Add a new venue, or deactivate one that's no longer available.</p>

<div class="section">
  <div class="auth-card" style="max-width:600px;">
    <h2 style="margin-bottom:16px;">Add a new venue</h2>
    <form id="add-venue-form" novalidate>
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

      <div class="field">
        <label for="name">Venue name</label>
        <input type="text" id="name" name="name" maxlength="100" required>
      </div>
      <div class="field">
        <label for="location">Location</label>
        <input type="text" id="location" name="location" maxlength="150" required>
      </div>
      <div class="field">
        <label for="capacity">Capacity</label>
        <input type="number" id="capacity" name="capacity" min="1" required>
      </div>
      <div class="field">
        <label for="description">Description</label>
        <textarea id="description" name="description" rows="3" maxlength="500"></textarea>
      </div>
      <div class="field">
        <label for="image_path">Image filename (place the file in images/ first)</label>
        <input type="text" id="image_path" name="image_path" placeholder="images/venue-newhall.jpg">
      </div>

      <div id="add-venue-message" class="form-message"></div>
      <button type="submit" class="btn btn-primary" id="add-venue-submit">Add venue</button>
    </form>
  </div>
</div>

<div class="section">
  <div class="section-head"><h2>Existing venues</h2></div>
  <table class="data-table">
    <thead><tr><th>Name</th><th>Location</th><th>Capacity</th><th>Status</th><th>Action</th></tr></thead>
    <tbody>
      <?php foreach ($venues as $v): ?>
        <tr>
          <td><?= htmlspecialchars($v['name']) ?></td>
          <td><?= htmlspecialchars($v['location']) ?></td>
          <td><?= (int)$v['capacity'] ?></td>
          <td><?= $v['is_active'] ? 'Active' : 'Inactive' ?></td>
          <td>
            <button class="btn btn-ghost toggle-venue-btn" data-id="<?= $v['id'] ?>" data-active="<?= $v['is_active'] ?>" style="padding:5px 12px; font-size:12px;">
              <?= $v['is_active'] ? 'Deactivate' : 'Activate' ?>
            </button>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<script src="<?= BASE_URL ?>/js/add_venue.js"></script>

<?php require __DIR__ . '/../includes/footer.php'; ?>