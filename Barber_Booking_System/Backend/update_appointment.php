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
$serviceId = (int) postValue('service_id', 0);
$appointmentDate = postValue('appointment_date');
$appointmentTime = postValue('appointment_time');
$durationMinutes = (int) postValue('duration_minutes', 0);
$status = postValue('status');
$hasDurationColumn = hasColumn($conn, 'appointments', 'duration_minutes');

if (
    $appointmentId <= 0 ||
    $serviceId <= 0 ||
    $appointmentDate === '' ||
    $appointmentTime === '' ||
    ($hasDurationColumn && $durationMinutes <= 0)
) {
    jsonResponse('error', 'Please complete all required update fields.');
}

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $appointmentDate) || strtotime($appointmentDate) === false) {
    jsonResponse('error', 'Invalid appointment date.');
}

if (!preg_match('/^\d{2}:\d{2}$/', $appointmentTime)) {
    jsonResponse('error', 'Invalid appointment time.');
}

if ($hasDurationColumn && ($durationMinutes < 5 || $durationMinutes > 480)) {
    jsonResponse('error', 'Duration must be between 5 and 480 minutes.');
}

$allowedStatuses = ['Pending', 'Done', 'Cancelled'];
if ($status === '' || !in_array($status, $allowedStatuses, true)) {
    $status = 'Pending';
}

$serviceCheck = $conn->prepare("
    SELECT EXISTS(
        SELECT 1
        FROM services
        WHERE service_id = ?
        LIMIT 1
    ) AS service_exists
");
if (!$serviceCheck) {
    jsonResponse('error', 'Unable to validate service.');
}
$serviceCheck->bind_param('i', $serviceId);
$serviceCheck->execute();
$serviceResult = $serviceCheck->get_result();
$serviceRow = $serviceResult ? $serviceResult->fetch_assoc() : null;
if (!$serviceRow || (int) $serviceRow['service_exists'] !== 1) {
    jsonResponse('error', 'Selected service is not available.');
}

$readSql = "
    SELECT
        a.appointment_id,
        (SELECT user_id FROM appointments a2 WHERE a2.appointment_id = a.appointment_id LIMIT 1) AS user_id,
        (SELECT service_id FROM appointments a2 WHERE a2.appointment_id = a.appointment_id LIMIT 1) AS service_id,
        a.appointment_date,
        a.appointment_time,
        " . ($hasDurationColumn ? "a.duration_minutes" : "30 AS duration_minutes") . ",
        a.status
    FROM appointments a
    WHERE a.appointment_id = ?
    LIMIT 1
";

$readStmt = $conn->prepare($readSql);
if (!$readStmt) {
    jsonResponse('error', 'Unable to validate appointment.');
}
$readStmt->bind_param('i', $appointmentId);
$readStmt->execute();
$readResult = $readStmt->get_result();
if (!$readResult || $readResult->num_rows === 0) {
    jsonResponse('warning', 'Appointment not found.');
}
$current = $readResult->fetch_assoc();

$isOwner = (int) $current['user_id'] === $sessionUserId;
if (!$isOwner && $sessionRole !== 'admin') {
    jsonResponse('error', 'You are not allowed to update this appointment.');
}

if ($sessionRole !== 'admin') {
    $status = $current['status'];
}

$hasChanges =
    (int) $current['service_id'] !== $serviceId ||
    $current['appointment_date'] !== $appointmentDate ||
    $current['appointment_time'] !== $appointmentTime ||
    (int) $current['duration_minutes'] !== $durationMinutes ||
    (string) $current['status'] !== $status;

if (!$hasChanges) {
    jsonResponse('info', 'No changes were made.', ['no_changes' => true]);
}

$slotCheck = $conn->prepare(
    "SELECT EXISTS(
        SELECT 1
        FROM appointments
        WHERE appointment_id <> ?
          AND appointment_date = ?
          AND appointment_time = ?
          AND status IN ('Pending', 'Done')
        LIMIT 1
    ) AS slot_taken"
);
if (!$slotCheck) {
    jsonResponse('error', 'Unable to validate timeslot.');
}
$slotCheck->bind_param('iss', $appointmentId, $appointmentDate, $appointmentTime);
$slotCheck->execute();
$slotResult = $slotCheck->get_result();
$slotRow = $slotResult ? $slotResult->fetch_assoc() : null;
if ($slotRow && (int) $slotRow['slot_taken'] === 1) {
    jsonResponse('warning', 'Selected timeslot is already booked.');
}

$updateSql = $hasDurationColumn
    ? "UPDATE appointments
       SET service_id = ?, appointment_date = ?, appointment_time = ?, duration_minutes = ?, status = ?
       WHERE appointment_id = ?
       LIMIT 1"
    : "UPDATE appointments
       SET service_id = ?, appointment_date = ?, appointment_time = ?, status = ?
       WHERE appointment_id = ?
       LIMIT 1";
$updateAppointmentStmt = $conn->prepare($updateSql);
if (!$updateAppointmentStmt) {
    jsonResponse('error', 'Unable to initialize update actions.');
}

$conn->begin_transaction();
try {
    if ($hasDurationColumn) {
        $updateAppointmentStmt->bind_param('issisi', $serviceId, $appointmentDate, $appointmentTime, $durationMinutes, $status, $appointmentId);
    } else {
        $updateAppointmentStmt->bind_param('isssi', $serviceId, $appointmentDate, $appointmentTime, $status, $appointmentId);
    }
    if (!$updateAppointmentStmt->execute()) {
        throw new Exception('Failed to update appointment.');
    }

    $conn->commit();
} catch (Exception $exception) {
    $conn->rollback();
    jsonResponse('error', $exception->getMessage());
}

jsonResponse('success', 'Appointment updated successfully.');
