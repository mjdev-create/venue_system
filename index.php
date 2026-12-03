<?php
declare(strict_types=1);
require_once __DIR__ . '/config/config.php';

$pdo = getDbConnection();
$venues = $pdo->query('SELECT id, name, location, capacity, description, image_path FROM venues WHERE is_active = 1 ORDER BY name')->fetchAll();

$pageTitle = 'Venues';
require __DIR__ . '/php/includes/header.php';
?>

<h1>Available Venues</h1>
<p class="page-subtitle">Browse our spaces and reserve one for your next event.</p>

<div class="venue-grid">
  <?php foreach ($venues as $v): ?>
    <div class="venue-card">
      <div class="venue-photo" style="<?= $v['image_path'] ? "background-image:url('" . htmlspecialchars(BASE_URL . '/' . $v['image_path']) . "')" : '' ?>">
        <?= $v['image_path'] ? '' : '🏛️' ?>
      </div>
      <div class="venue-body">
        <h3><?= htmlspecialchars($v['name']) ?></h3>
        <p class="venue-meta"><?= htmlspecialchars($v['location']) ?> · Capacity: <?= (int)$v['capacity'] ?></p>
        <p class="venue-desc"><?= htmlspecialchars($v['description']) ?></p>
        <?php if ($isLoggedIn): ?>
          <a href="<?= BASE_URL ?>/reservations.php?new=<?= (int)$v['id'] ?>" class="btn btn-primary">Reserve this venue</a>
        <?php else: ?>
          <a href="<?= BASE_URL ?>/register.php" class="btn btn-primary">Sign up to reserve</a>
        <?php endif; ?>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<?php require __DIR__ . '/php/includes/footer.php'; ?>
