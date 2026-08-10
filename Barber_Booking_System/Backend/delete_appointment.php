<?php
include __DIR__ . "/../Includes/db.php";
include __DIR__ . "/appointment_utils.php";
session_start();

if (!isset($_SESSION['user_id'])) {
    jsonResponse('error', 'Unauthorized.');
}

$sessionUserId = (int) $_SESSION['user_id'];
$sessionRole = normalizeRole(isset($_SESSION['role']) ? $_SESSION['role'] : 'clients');
$appointmentId = (int) postValue('appointment_id', 0);

if ($appointmentId <= 0) {
    jsonResponse('error', 'Invalid appointment ID.');
}

$readStmt = $conn->prepare("SELECT appointment_id, user_id FROM appointments WHERE appointment_id = ? LIMIT 1");
if (!$readStmt) {
    jsonResponse('error', 'Unable to validate appointment.');
}
$readStmt->bind_param('i', $appointmentId);
$readStmt->execute();
$readResult = $readStmt->get_result();
if (!$readResult || $readResult->num_rows === 0) {
    jsonResponse('warning', 'Appointment not found.');
}
$appointment = $readResult->fetch_assoc();

$isOwner = (int) $appointment['user_id'] === $sessionUserId;
if (!$isOwner && $sessionRole !== 'admin') {
    jsonResponse('error', 'You are not allowed to delete this appointment.');
}

$deleteStmt = $conn->prepare("DELETE FROM appointments WHERE appointment_id = ? LIMIT 1");
if (!$deleteStmt) {
    jsonResponse('error', 'Unable to initialize delete action.');
}

try {
    $deleteStmt->bind_param('i', $appointmentId);
    if (!$deleteStmt->execute()) {
        throw new Exception('Delete failed.');
    }
} catch (Throwable $throwable) {
    $errorCode = isset($conn->errno) ? (int) $conn->errno : 0;
    if ($errorCode === 1451) {
        jsonResponse('warning', 'Cannot delete appointment due to related records.');
    }

    jsonResponse('error', 'Unable to delete appointment right now.');
}

jsonResponse('success', 'Appointment deleted successfully.');
