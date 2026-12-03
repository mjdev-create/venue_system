<?php
declare(strict_types=1);
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../includes/activity_log.php';

if (empty($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    respond(false, 'Unauthorized.');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond(false, 'Invalid request method.');
}

$raw   = file_get_contents('php://input');
$input = json_decode($raw, true);
if (!is_array($input)) {
    respond(false, 'Invalid request data.');
}

$id     = (int)($input['id']     ?? 0);
$action = $input['action'] ?? '';

if ($id <= 0 || !in_array($action, ['approve', 'reject'], true)) {
    respond(false, 'Invalid request.');
}

$status = $action === 'approve' ? 'approved' : 'rejected';

$pdo = getDbConnection();
$stmt = $pdo->prepare('UPDATE reservations SET status = :status WHERE id = :id');
$stmt->execute(['status' => $status, 'id' => $id]);

logActivity('admin_action', $_SESSION['email'] ?? null, $_SESSION['user_id'], "reservation #{$id} {$status}");

respond(true, "Reservation {$status}.");
