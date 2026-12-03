<?php
declare(strict_types=1);
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../includes/csrf.php';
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

requireValidCsrf($input['csrf_token'] ?? null);

$name        = trim((string)($input['name']        ?? ''));
$location    = trim((string)($input['location']    ?? ''));
$capacity    = (int)($input['capacity']             ?? 0);
$description = trim((string)($input['description'] ?? ''));
$imagePath   = trim((string)($input['image_path']  ?? ''));

if ($name === '' || $location === '' || $capacity <= 0) {
    respond(false, 'Please fill in name, location, and capacity.');
}

$pdo = getDbConnection();
$stmt = $pdo->prepare(
    'INSERT INTO venues (name, location, capacity, description, image_path, is_active)
     VALUES (:name, :location, :capacity, :desc, :image, 1)'
);
$stmt->execute([
    'name'     => $name,
    'location' => $location,
    'capacity' => $capacity,
    'desc'     => $description !== '' ? $description : null,
    'image'    => $imagePath !== '' ? $imagePath : null,
]);

logActivity('admin_action', $_SESSION['email'] ?? null, $_SESSION['user_id'], "added venue: {$name}");

respond(true, "Venue \"{$name}\" added successfully.");