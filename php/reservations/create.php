<?php
declare(strict_types=1);
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/activity_log.php';

if (empty($_SESSION['user_id'])) {
    respond(false, 'You must be logged in to make a reservation.');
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

$userId      = $_SESSION['user_id'];
$venueId     = (int)($input['venue_id'] ?? 0);
$eventName   = trim((string)($input['event_name'] ?? ''));
$eventDate   = trim((string)($input['event_date'] ?? ''));
$startTime   = trim((string)($input['start_time'] ?? ''));
$endTime     = trim((string)($input['end_time'] ?? ''));
$attendees   = (int)($input['expected_attendees'] ?? 0);
$purpose     = trim((string)($input['purpose'] ?? ''));

if ($venueId <= 0 || $eventName === '' || $eventDate === '' || $startTime === '' || $endTime === '' || $attendees <= 0) {
    respond(false, 'Please fill in all required fields.');
}

if (strtotime($eventDate) < strtotime(date('Y-m-d'))) {
    respond(false, 'Event date cannot be in the past.');
}

if (strtotime($startTime) >= strtotime($endTime)) {
    respond(false, 'End time must be after start time.');
}

$pdo = getDbConnection();

// Check venue capacity
$stmt = $pdo->prepare('SELECT capacity FROM venues WHERE id = :id AND is_active = 1');
$stmt->execute(['id' => $venueId]);
$venue = $stmt->fetch();
if (!$venue) {
    respond(false, 'Selected venue is not available.');
}
if ($attendees > (int)$venue['capacity']) {
    respond(false, "This venue's capacity is {$venue['capacity']}. Please reduce attendees or pick another venue.");
}

// Conflict check: any approved/pending reservation for the same venue
// and date whose time range overlaps the requested range
$stmt = $pdo->prepare(
    'SELECT COUNT(*) FROM reservations
     WHERE venue_id = :vid AND event_date = :edate
       AND status IN ("pending", "approved")
       AND start_time < :end_time AND end_time > :start_time'
);
$stmt->execute([
    'vid'        => $venueId,
    'edate'      => $eventDate,
    'start_time' => $startTime,
    'end_time'   => $endTime,
]);
if ((int)$stmt->fetchColumn() > 0) {
    respond(false, 'That venue is already booked for an overlapping time on this date. Please choose a different time or date.');
}

$stmt = $pdo->prepare(
    'INSERT INTO reservations (user_id, venue_id, event_name, event_date, start_time, end_time, expected_attendees, purpose, status)
     VALUES (:uid, :vid, :ename, :edate, :stime, :etime, :att, :purpose, "pending")'
);
$stmt->execute([
    'uid'     => $userId,
    'vid'     => $venueId,
    'ename'   => $eventName,
    'edate'   => $eventDate,
    'stime'   => $startTime,
    'etime'   => $endTime,
    'att'     => $attendees,
    'purpose' => $purpose !== '' ? $purpose : null,
]);

logActivity('reservation_created', $_SESSION['email'] ?? null, $userId, "venue={$venueId}, date={$eventDate}");

respond(true, 'Reservation submitted! It is pending approval.');
