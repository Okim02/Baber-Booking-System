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
if ($method !== 'POST') {
    jsonResponse('error', 'Invalid request method.');
}

$targetUserId = (int) postValue('user_id', 0);
$newName = postValue('name');
$newName = preg_replace('/\s+/', ' ', trim($newName));

if ($targetUserId <= 0) {
    jsonResponse('warning', 'Invalid user.');
}

if ($newName === '') {
    jsonResponse('warning', 'Name is required.');
}

if (strlen($newName) < 2 || strlen($newName) > 100) {
    jsonResponse('warning', 'Name must be between 2 and 100 characters.');
}

if (!preg_match('/^[A-Za-z0-9 .,\-\'"]+$/', $newName)) {
    jsonResponse('warning', 'Name contains invalid characters.');
}

$stmt = $conn->prepare("UPDATE users SET name = ? WHERE user_id = ? LIMIT 1");
if (!$stmt) {
    jsonResponse('error', 'Unable to update user name.');
}
$stmt->bind_param('si', $newName, $targetUserId);
if (!$stmt->execute()) {
    jsonResponse('error', 'Failed to update user name.');
}

if ((int) $_SESSION['user_id'] === $targetUserId) {
    $_SESSION['name'] = $newName;
}

jsonResponse('success', 'User name updated successfully.', [
    'user_id' => $targetUserId,
    'name' => $newName
]);
