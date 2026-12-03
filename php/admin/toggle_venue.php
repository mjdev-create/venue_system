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
$active = (int)($input['active'] ?? -1);

if ($id <= 0 || !in_array($active, [0, 1], true)) {
    respond(false, 'Invalid request.');
}

$pdo = getDbConnection();
$pdo->prepare('UPDATE venues SET is_active = :active WHERE id = :id')
    ->execute(['active' => $active, 'id' => $id]);

logActivity('admin_action', $_SESSION['email'] ?? null, $_SESSION['user_id'], "venue #{$id} set active={$active}");

respond(true, 'Venue updated.');