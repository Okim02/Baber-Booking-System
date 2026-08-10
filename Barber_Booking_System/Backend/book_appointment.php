<?php
include __DIR__ . "/../Includes/db.php";
include __DIR__ . "/appointment_utils.php";
session_start();

if (!isset($_SESSION['user_id'])) {
    jsonResponse('error', 'Please login first before booking.');
}

$sessionRole = normalizeRole(isset($_SESSION['role']) ? $_SESSION['role'] : 'clients');
if ($sessionRole !== 'clients') {
    jsonResponse('error', 'Only client accounts can create bookings.');
}

$userId = (int) $_SESSION['user_id'];
$serviceId = isset($_POST['service_id']) ? (int) $_POST['service_id'] : 0;
$appointmentDate = postValue('appointment_date');
$appointmentTime = postValue('appointment_time');
$durationMinutes = isset($_POST['duration_minutes']) ? (int) $_POST['duration_minutes'] : 0;
$hasDurationColumn = hasColumn($conn, 'appointments', 'duration_minutes');

if (
    $userId <= 0 ||
    $serviceId <= 0 ||
    $appointmentDate === '' ||
    $appointmentTime === '' ||
    ($hasDurationColumn && $durationMinutes <= 0)
) {
    jsonResponse('error', 'Please complete all required fields.');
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

if ($appointmentDate < date('Y-m-d')) {
    jsonResponse('error', 'Appointment date cannot be in the past.');
}

$serviceCheckStmt = $conn->prepare("
    SELECT EXISTS(
        SELECT 1
        FROM services
        WHERE service_id = ?
        LIMIT 1
    ) AS service_exists
");
if (!$serviceCheckStmt) {
    jsonResponse('error', 'Unable to validate service right now.');
}

$serviceCheckStmt->bind_param("i", $serviceId);
$serviceCheckStmt->execute();
$serviceResult = $serviceCheckStmt->get_result();
$serviceRow = $serviceResult ? $serviceResult->fetch_assoc() : null;
if (!$serviceRow || (int) $serviceRow['service_exists'] !== 1) {
    jsonResponse('error', 'Selected service is not available.');
}

$slotCheckStmt = $conn->prepare(
    "SELECT EXISTS(
        SELECT 1
        FROM appointments
        WHERE appointment_date = ?
          AND appointment_time = ?
          AND status IN ('Pending', 'Done')
        LIMIT 1
    ) AS slot_taken"
);
if (!$slotCheckStmt) {
    jsonResponse('error', 'Unable to validate timeslot right now.');
}

$slotCheckStmt->bind_param("ss", $appointmentDate, $appointmentTime);
$slotCheckStmt->execute();
$slotResult = $slotCheckStmt->get_result();
$slotRow = $slotResult ? $slotResult->fetch_assoc() : null;
if ($slotRow && (int) $slotRow['slot_taken'] === 1) {
    jsonResponse('warning', 'Selected timeslot is already booked. Please choose another time.');
}

$insertAppointmentSql = $hasDurationColumn
    ? "INSERT INTO appointments (user_id, service_id, appointment_date, appointment_time, duration_minutes, status)
       VALUES (?, ?, ?, ?, ?, 'Pending')"
    : "INSERT INTO appointments (user_id, service_id, appointment_date, appointment_time, status)
       VALUES (?, ?, ?, ?, 'Pending')";
$insertAppointmentStmt = $conn->prepare($insertAppointmentSql);
if (!$insertAppointmentStmt) {
    jsonResponse('error', 'Unable to create appointment right now.');
}

$conn->begin_transaction();
try {
    if ($hasDurationColumn) {
        $insertAppointmentStmt->bind_param("iissi", $userId, $serviceId, $appointmentDate, $appointmentTime, $durationMinutes);
    } else {
        $insertAppointmentStmt->bind_param("iiss", $userId, $serviceId, $appointmentDate, $appointmentTime);
    }
    if (!$insertAppointmentStmt->execute()) {
        throw new Exception('Unable to save appointment.');
    }
    $appointmentId = (int) $conn->insert_id;

    $conn->commit();
} catch (Exception $exception) {
    $conn->rollback();
    jsonResponse('error', $exception->getMessage());
}

jsonResponse('success', 'Appointment booked successfully!', [
    'appointment_id' => $appointmentId
]);
