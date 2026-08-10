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

$method = strtoupper(isset($_SERVER['REQUEST_METHOD']) ? $_SERVER['REQUEST_METHOD'] : 'GET');

if ($method === 'GET') {
    $services = [];
    $result = $conn->query("SELECT service_id, service_name, price, duration_minutes FROM services ORDER BY service_name ASC");
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $services[] = $row;
        }
    }

    jsonResponse('success', 'Services loaded.', ['services' => $services]);
}

$action = postValue('action');
if ($action === '') {
    jsonResponse('error', 'Invalid action.');
}

if ($action === 'save') {
    $serviceId = (int) postValue('service_id', 0);
    $serviceName = postValue('service_name');
    $price = (float) postValue('price', 0);
    $durationMinutes = (int) postValue('duration_minutes', 0);

    if ($serviceName === '' || strlen($serviceName) < 2) {
        jsonResponse('error', 'Service name must be at least 2 characters.');
    }
    if ($price < 0) {
        jsonResponse('error', 'Price must be zero or higher.');
    }
    if ($durationMinutes < 5 || $durationMinutes > 480) {
        jsonResponse('error', 'Duration must be between 5 and 480 minutes.');
    }

    if ($serviceId > 0) {
        $stmt = $conn->prepare("UPDATE services SET service_name = ?, price = ?, duration_minutes = ? WHERE service_id = ? LIMIT 1");
        if (!$stmt) {
            jsonResponse('error', 'Unable to initialize service update.');
        }
        $stmt->bind_param("sdii", $serviceName, $price, $durationMinutes, $serviceId);
        if (!$stmt->execute()) {
            jsonResponse('error', 'Unable to update service.');
        }
        jsonResponse('success', 'Service updated successfully.');
    }

    $stmt = $conn->prepare("INSERT INTO services (service_name, price, duration_minutes) VALUES (?, ?, ?)");
    if (!$stmt) {
        jsonResponse('error', 'Unable to initialize service creation.');
    }
    $stmt->bind_param("sdi", $serviceName, $price, $durationMinutes);
    if (!$stmt->execute()) {
        jsonResponse('error', 'Unable to create service.');
    }

    jsonResponse('success', 'Service created successfully.');
}

if ($action === 'delete') {
    $serviceId = (int) postValue('service_id', 0);
    if ($serviceId <= 0) {
        jsonResponse('error', 'Invalid service.');
    }

    $stmt = $conn->prepare("DELETE FROM services WHERE service_id = ? LIMIT 1");
    if (!$stmt) {
        jsonResponse('error', 'Unable to initialize service delete.');
    }
    $stmt->bind_param("i", $serviceId);

    try {
        if (!$stmt->execute()) {
            throw new Exception('Delete failed.');
        }
    } catch (Throwable $throwable) {
        $errorCode = isset($conn->errno) ? (int) $conn->errno : 0;
        if ($errorCode === 1451) {
            jsonResponse('warning', 'Cannot delete service that is used by appointments.');
        }
        jsonResponse('error', 'Unable to delete service right now.');
    }

    jsonResponse('success', 'Service deleted successfully.');
}

jsonResponse('error', 'Unknown action.');
