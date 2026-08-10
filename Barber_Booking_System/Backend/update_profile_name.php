<?php
include __DIR__ . "/../Includes/db.php";
include __DIR__ . "/appointment_utils.php";
session_start();

if (!isset($_SESSION['user_id'])) {
    jsonResponse('error', 'Unauthorized.');
}

$method = strtoupper(isset($_SERVER['REQUEST_METHOD']) ? $_SERVER['REQUEST_METHOD'] : 'GET');
if ($method !== 'POST') {
    jsonResponse('error', 'Invalid request method.');
}

$newName = postValue('name');
$newName = preg_replace('/\s+/', ' ', trim($newName));

if ($newName === '') {
    jsonResponse('warning', 'Name is required.');
}

if (strlen($newName) < 2 || strlen($newName) > 100) {
    jsonResponse('warning', 'Name must be between 2 and 100 characters.');
}

if (!preg_match('/^[A-Za-z0-9 .,\-\'"]+$/', $newName)) {
    jsonResponse('warning', 'Name contains invalid characters.');
}

$sessionUserId = (int) $_SESSION['user_id'];
$stmt = $conn->prepare("UPDATE users SET name = ? WHERE user_id = ? LIMIT 1");
if (!$stmt) {
    jsonResponse('error', 'Unable to update your name.');
}
$stmt->bind_param('si', $newName, $sessionUserId);
if (!$stmt->execute()) {
    jsonResponse('error', 'Failed to update your name.');
}

$_SESSION['name'] = $newName;

jsonResponse('success', 'Name updated successfully.', [
    'name' => $newName
]);
