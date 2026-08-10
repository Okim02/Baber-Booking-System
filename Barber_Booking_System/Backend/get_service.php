<?php
include __DIR__ . "/../Includes/db.php";
include __DIR__ . "/appointment_utils.php";

$services = [];
$result = $conn->query("SELECT service_id, service_name, price FROM services ORDER BY service_name ASC");

if ($result) {
    while ($row = $result->fetch_assoc()) {
        $services[] = $row;
    }
}

jsonResponse('success', 'Services loaded.', [
    'services' => $services
]);
