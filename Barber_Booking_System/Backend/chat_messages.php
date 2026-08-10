<?php
include __DIR__ . "/../Includes/db.php";
include __DIR__ . "/appointment_utils.php";
session_start();

if (!isset($_SESSION['user_id'])) {
    jsonResponse('error', 'Unauthorized.');
}

ensureChatMessagesTable($conn);

$sessionUserId = (int) $_SESSION['user_id'];
$sessionRole = normalizeRole(isset($_SESSION['role']) ? $_SESSION['role'] : 'clients');
$withUserId = (int) getValue('with_user_id', 0);

if ($withUserId <= 0 || $withUserId === $sessionUserId) {
    jsonResponse('error', 'Invalid chat user.');
}

$hasUserTypeColumn = hasColumn($conn, 'users', 'user_type');
$hasRoleColumn = hasColumn($conn, 'users', 'role');
$roleSelect = $hasUserTypeColumn
    ? "u.user_type AS role_value"
    : ($hasRoleColumn ? "u.role AS role_value" : "'clients' AS role_value");

// SUBQUERY LOCATION: This query is the main subquery example in the chat system.
// Type of subquery: scalar subquery in the SELECT list, and inside it a correlated EXISTS subquery.
// The EXISTS subquery is correlated because it references u.user_id from the outer query.
$partnerStmt = $conn->prepare("
    SELECT
        u.user_id,
        u.name,
        u.email,
        " . (
            $hasUserTypeColumn
                ? "(SELECT CASE WHEN EXISTS(SELECT 1 FROM users u2 WHERE u2.user_id = u.user_id AND u2.user_type = 'admin' LIMIT 1) THEN 'admin' ELSE 'clients' END) AS role_value"
                : ($hasRoleColumn
                    ? "(SELECT CASE WHEN EXISTS(SELECT 1 FROM users u2 WHERE u2.user_id = u.user_id AND u2.role = 'admin' LIMIT 1) THEN 'admin' ELSE 'clients' END) AS role_value"
                    : "'clients' AS role_value")
        ) . "
    FROM users u
    WHERE u.user_id = ?
    LIMIT 1
");
if (!$partnerStmt) {
    jsonResponse('error', 'Unable to load chat partner.');
}
$partnerStmt->bind_param('i', $withUserId);
$partnerStmt->execute();
$partnerResult = $partnerStmt->get_result();
if (!$partnerResult || $partnerResult->num_rows === 0) {
    jsonResponse('error', 'Chat partner not found.');
}
$partner = $partnerResult->fetch_assoc();
$partnerRole = normalizeRole(isset($partner['role_value']) ? $partner['role_value'] : 'clients');

$isAllowed = false;
if ($sessionRole === 'admin') {
    $isAllowed = $partnerRole !== 'admin';
} else {
    $isAllowed = $partnerRole === 'admin';
}
if (!$isAllowed) {
    jsonResponse('error', 'Messaging with this user is not allowed.');
}

$readStmt = $conn->prepare("
    UPDATE chat_messages
    SET is_read = 1
    WHERE sender_user_id = ? AND receiver_user_id = ? AND is_read = 0
");
if ($readStmt) {
    $readStmt->bind_param('ii', $withUserId, $sessionUserId);
    $readStmt->execute();
    $readStmt->close();
}

$messagesStmt = $conn->prepare("
    SELECT
        message_id,
        sender_user_id,
        receiver_user_id,
        message_text,
        created_at
    FROM chat_messages
    WHERE
        (sender_user_id = ? AND receiver_user_id = ?)
        OR
        (sender_user_id = ? AND receiver_user_id = ?)
    ORDER BY message_id ASC
    LIMIT 500
");
if (!$messagesStmt) {
    jsonResponse('error', 'Unable to load chat messages.');
}
$messagesStmt->bind_param('iiii', $sessionUserId, $withUserId, $withUserId, $sessionUserId);
$messagesStmt->execute();
$messagesResult = $messagesStmt->get_result();

$messages = [];
if ($messagesResult) {
    while ($row = $messagesResult->fetch_assoc()) {
        $senderId = (int) $row['sender_user_id'];
        $messages[] = [
            'message_id' => (int) $row['message_id'],
            'message_text' => isset($row['message_text']) ? $row['message_text'] : '',
            'created_at' => isset($row['created_at']) ? $row['created_at'] : '',
            'is_mine' => $senderId === $sessionUserId
        ];
    }
}

jsonResponse('success', 'Chat messages loaded.', [
    'partner' => [
        'user_id' => (int) $partner['user_id'],
        'name' => isset($partner['name']) ? $partner['name'] : 'User',
        'email' => isset($partner['email']) ? $partner['email'] : ''
    ],
    'messages' => $messages
]);
