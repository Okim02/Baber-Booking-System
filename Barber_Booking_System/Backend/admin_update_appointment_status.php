<?php
include __DIR__ . "/../Includes/db.php";
include __DIR__ . "/appointment_utils.php";
session_start();

if (!isset($_SESSION['user_id'])) {
    jsonResponse('error', 'Unauthorized.');
}

$sessionRole = normalizeRole(isset($_SESSION['role']) ? $_SESSION['role'] : 'clients');
if ($sessionRole !== 'admin') {
    jsonResponse('error', 'Admin access required.');
}

$appointmentId = (int) postValue('appointment_id', 0);
$status = postValue('status');
$allowedStatuses = ['Pending', 'Done', 'Cancelled'];

if ($appointmentId <= 0) {
    jsonResponse('error', 'Invalid appointment.');
}
if (!in_array($status, $allowedStatuses, true)) {
    jsonResponse('error', 'Invalid status.');
}

$stmt = $conn->prepare("UPDATE appointments SET status = ? WHERE appointment_id = ? LIMIT 1");
if (!$stmt) {
    jsonResponse('error', 'Unable to initialize status update.');
}

$stmt->bind_param("si", $status, $appointmentId);
if (!$stmt->execute()) {
    jsonResponse('error', 'Unable to update appointment status.');
}

jsonResponse('success', 'Appointment status updated.');
