<?php
declare(strict_types=1);
require_once __DIR__ . '/../../config/config.php';

if (empty($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: ' . BASE_URL . '/login.php');
    exit;
}

$pdo = getDbConnection();

// ── Stats ──────────────────────────────────────────────────────
$totalUsers        = (int)$pdo->query('SELECT COUNT(*) FROM users WHERE role = "user"')->fetchColumn();
$totalReservations = (int)$pdo->query('SELECT COUNT(*) FROM reservations')->fetchColumn();
$pendingReservations = (int)$pdo->query('SELECT COUNT(*) FROM reservations WHERE status = "pending"')->fetchColumn();
$lockedAccounts     = (int)$pdo->query('SELECT COUNT(*) FROM users WHERE locked_until IS NOT NULL AND locked_until > NOW()')->fetchColumn();

// ── Recent activity (read-only, last 50 rows) ───────────────────
$recentActivity = $pdo->query(
    'SELECT event_type, username_typed, ip_address, created_at
     FROM activity_log ORDER BY id DESC LIMIT 50'
)->fetchAll();

// ── Security flags written by the monitoring script ─────────────
$securityFlags = $pdo->query(
    'SELECT pattern_type, target, severity, details, flag_date, created_at
     FROM security_flags ORDER BY id DESC LIMIT 30'
)->fetchAll();

// ── Pending reservations needing admin action ────────────────────
$pendingList = $pdo->query(
    'SELECT r.id, r.event_name, r.event_date, r.start_time, r.end_time, v.name AS venue_name,
            u.first_name, u.family_name
     FROM reservations r
     JOIN venues v ON v.id = r.venue_id
     JOIN users u ON u.id_number = r.user_id
     WHERE r.status = "pending"
     ORDER BY r.event_date ASC'
)->fetchAll();

$pageTitle = 'Admin Dashboard';
require __DIR__ . '/../includes/header.php';
?>

<h1>Security Monitoring Dashboard</h1>
<p class="page-subtitle">Read-only view of system activity. No personal data is editable from here.</p>

<div class="stat-grid">
  <div class="stat-card"><div class="stat-num"><?= $totalUsers ?></div><div class="stat-label">Registered Users</div></div>
  <div class="stat-card"><div class="stat-num"><?= $totalReservations ?></div><div class="stat-label">Total Reservations</div></div>
  <div class="stat-card"><div class="stat-num"><?= $pendingReservations ?></div><div class="stat-label">Pending Approval</div></div>
  <div class="stat-card"><div class="stat-num"><?= $lockedAccounts ?></div><div class="stat-label">Currently Locked</div></div>
</div>

<div class="section">
  <div class="section-head"><h2>Pending Reservations</h2></div>
  <?php if (empty($pendingList)): ?>
    <p class="page-subtitle">No reservations waiting for approval.</p>
  <?php else: ?>
    <table class="data-table">
      <thead><tr><th>Event</th><th>Requested by</th><th>Venue</th><th>Date</th><th>Time</th><th>Action</th></tr></thead>
      <tbody>
        <?php foreach ($pendingList as $p): ?>
          <tr>
            <td><?= htmlspecialchars($p['event_name']) ?></td>
            <td><?= htmlspecialchars($p['first_name'] . ' ' . $p['family_name']) ?></td>
            <td><?= htmlspecialchars($p['venue_name']) ?></td>
            <td><?= htmlspecialchars($p['event_date']) ?></td>
            <td><?= substr($p['start_time'], 0, 5) ?>–<?= substr($p['end_time'], 0, 5) ?></td>
            <td>
              <button class="btn btn-primary approve-btn" data-id="<?= $p['id'] ?>" style="padding:5px 12px; font-size:12px;">Approve</button>
              <button class="btn btn-danger reject-btn" data-id="<?= $p['id'] ?>" style="padding:5px 12px; font-size:12px;">Reject</button>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
</div>

<div class="section">
  <div class="section-head"><h2>Security Flags (from monitoring script)</h2></div>
  <?php if (empty($securityFlags)): ?>
    <p class="page-subtitle">No flags raised. Run <code>scripts/monitor.php</code> to scan activity.</p>
  <?php else: ?>
    <table class="data-table">
      <thead><tr><th>Pattern</th><th>Target</th><th>Severity</th><th>Details</th><th>Date</th></tr></thead>
      <tbody>
        <?php foreach ($securityFlags as $f): ?>
          <tr>
            <td><?= htmlspecialchars($f['pattern_type']) ?></td>
            <td><?= htmlspecialchars($f['target']) ?></td>
            <td><span class="badge badge-<?= strtolower($f['severity']) ?>"><?= htmlspecialchars($f['severity']) ?></span></td>
            <td><?= htmlspecialchars($f['details']) ?></td>
            <td><?= htmlspecialchars($f['flag_date']) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
</div>

<div class="section">
  <div class="section-head"><h2>Recent Activity Log</h2></div>
  <table class="data-table">
    <thead><tr><th>Event</th><th>User/Email typed</th><th>IP</th><th>Time</th></tr></thead>
    <tbody>
      <?php foreach ($recentActivity as $a): ?>
        <tr>
          <td><?= htmlspecialchars($a['event_type']) ?></td>
          <td><?= htmlspecialchars($a['username_typed'] ?? '—') ?></td>
          <td><?= htmlspecialchars($a['ip_address']) ?></td>
          <td><?= htmlspecialchars($a['created_at']) ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<div class="section">
  <div class="section-head">
    <h2>Admin Accounts</h2>
    <a href="<?= BASE_URL ?>/php/admin/add_admin.php" class="btn btn-ghost">+ Add new admin</a>
  </div>
</div>

<div class="section">
  <div class="section-head">
    <h2>Venues</h2>
    <a href="<?= BASE_URL ?>/php/admin/add_venue.php" class="btn btn-ghost">+ Manage venues</a>
  </div>
</div>

<script src="<?= BASE_URL ?>/js/admin_dashboard.js"></script>

<?php require __DIR__ . '/../includes/footer.php'; ?>