<?php
include __DIR__ . "/../Includes/db.php";
include __DIR__ . "/appointment_utils.php";
session_start();

if (!isset($_SESSION['user_id'])) {
    jsonResponse('error', 'Unauthorized.');
}

$sessionUserId = (int) $_SESSION['user_id'];
$sessionRole = normalizeRole(isset($_SESSION['role']) ? $_SESSION['role'] : 'clients');
$appointmentId = (int) getValue('appointment_id', 0);
$hasDurationColumn = hasColumn($conn, 'appointments', 'duration_minutes');
$durationSelect = $hasDurationColumn ? "a.duration_minutes" : "30 AS duration_minutes";

if ($appointmentId <= 0) {
    jsonResponse('error', 'Invalid appointment ID.');
}

$sql = "
    SELECT
        a.appointment_id,
        a.user_id,
        a.service_id,
        a.appointment_date,
        a.appointment_time,
        {$durationSelect},
        a.status
    FROM appointments a
    WHERE a.appointment_id = ?
    LIMIT 1
";

$stmt = $conn->prepare($sql);
if (!$stmt) {
    jsonResponse('error', 'Unable to load appointment details.');
}

$stmt->bind_param('i', $appointmentId);
$stmt->execute();
$result = $stmt->get_result();
if (!$result || $result->num_rows === 0) {
    jsonResponse('warning', 'Appointment not found.');
}

$appointment = $result->fetch_assoc();
$isOwner = (int) $appointment['user_id'] === $sessionUserId;
if (!$isOwner && $sessionRole !== 'admin') {
    jsonResponse('error', 'You are not allowed to view this appointment.');
}

jsonResponse('success', 'Appointment details loaded.', [
    'appointment' => $appointment
]);
