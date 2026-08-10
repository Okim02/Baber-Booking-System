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

ensureChatMessagesTable($conn);

$sessionUserId = (int) $_SESSION['user_id'];
$sessionRole = normalizeRole(isset($_SESSION['role']) ? $_SESSION['role'] : 'clients');
$toUserId = (int) postValue('to_user_id', 0);
$messageText = postValue('message');

if ($toUserId <= 0 || $toUserId === $sessionUserId) {
    jsonResponse('error', 'Invalid recipient.');
}
if ($messageText === '') {
    jsonResponse('warning', 'Message is required.');
}
if (strlen($messageText) > 1000) {
    jsonResponse('warning', 'Message is too long. Maximum is 1000 characters.');
}

$hasUserTypeColumn = hasColumn($conn, 'users', 'user_type');
$hasRoleColumn = hasColumn($conn, 'users', 'role');
$roleSelect = $hasUserTypeColumn
    ? "u.user_type AS role_value"
    : ($hasRoleColumn ? "u.role AS role_value" : "'clients' AS role_value");

$targetStmt = $conn->prepare("
    SELECT u.user_id, {$roleSelect}
    FROM users u
    WHERE u.user_id = ?
    LIMIT 1
");
if (!$targetStmt) {
    jsonResponse('error', 'Unable to validate recipient.');
}
$targetStmt->bind_param('i', $toUserId);
$targetStmt->execute();
$targetResult = $targetStmt->get_result();
if (!$targetResult || $targetResult->num_rows === 0) {
    jsonResponse('error', 'Recipient not found.');
}
$targetRow = $targetResult->fetch_assoc();
$targetRole = normalizeRole(isset($targetRow['role_value']) ? $targetRow['role_value'] : 'clients');

$isAllowed = false;
if ($sessionRole === 'admin') {
    $isAllowed = $targetRole !== 'admin';
} else {
    $isAllowed = $targetRole === 'admin';
}
if (!$isAllowed) {
    jsonResponse('error', 'Messaging with this user is not allowed.');
}

$insertStmt = $conn->prepare("
    INSERT INTO chat_messages (sender_user_id, receiver_user_id, message_text, is_read)
    VALUES (?, ?, ?, 0)
");
if (!$insertStmt) {
    jsonResponse('error', 'Unable to send message.');
}
$insertStmt->bind_param('iis', $sessionUserId, $toUserId, $messageText);
if (!$insertStmt->execute()) {
    jsonResponse('error', 'Unable to send message right now.');
}

jsonResponse('success', 'Message sent.');
