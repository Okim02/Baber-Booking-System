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
$hasUserTypeColumn = hasColumn($conn, 'users', 'user_type');
$hasRoleColumn = hasColumn($conn, 'users', 'role');
$roleSelect = $hasUserTypeColumn
    ? "u.user_type AS role_value"
    : ($hasRoleColumn ? "u.role AS role_value" : "'clients' AS role_value");

$usersSql = "
    SELECT
        u.user_id,
        u.name,
        u.email,
        {$roleSelect}
    FROM users u
    WHERE u.user_id <> ?
    ORDER BY u.name ASC
";
$usersStmt = $conn->prepare($usersSql);
if (!$usersStmt) {
    jsonResponse('error', 'Unable to load contacts.');
}
$usersStmt->bind_param('i', $sessionUserId);
$usersStmt->execute();
$usersResult = $usersStmt->get_result();

$contacts = [];
if ($usersResult) {
    while ($row = $usersResult->fetch_assoc()) {
        $targetRole = normalizeRole(isset($row['role_value']) ? $row['role_value'] : 'clients');
        $isAllowed = false;
        if ($sessionRole === 'admin') {
            $isAllowed = $targetRole !== 'admin';
        } else {
            $isAllowed = $targetRole === 'admin';
        }
        if (!$isAllowed) {
            continue;
        }

        $targetUserId = (int) $row['user_id'];

        $unreadStmt = $conn->prepare("
            SELECT COUNT(*) AS unread_total
            FROM chat_messages
            WHERE sender_user_id = ? AND receiver_user_id = ? AND is_read = 0
        ");
        $unreadCount = 0;
        if ($unreadStmt) {
            $unreadStmt->bind_param('ii', $targetUserId, $sessionUserId);
            $unreadStmt->execute();
            $unreadResult = $unreadStmt->get_result();
            if ($unreadResult && $unreadResult->num_rows > 0) {
                $unreadRow = $unreadResult->fetch_assoc();
                $unreadCount = (int) $unreadRow['unread_total'];
            }
            $unreadStmt->close();
        }

        $lastStmt = $conn->prepare("
            SELECT message_text, created_at
            FROM chat_messages
            WHERE
                (sender_user_id = ? AND receiver_user_id = ?)
                OR
                (sender_user_id = ? AND receiver_user_id = ?)
            ORDER BY message_id DESC
            LIMIT 1
        ");

        $lastMessage = '';
        $lastCreatedAt = '';
        if ($lastStmt) {
            $lastStmt->bind_param('iiii', $sessionUserId, $targetUserId, $targetUserId, $sessionUserId);
            $lastStmt->execute();
            $lastResult = $lastStmt->get_result();
            if ($lastResult && $lastResult->num_rows > 0) {
                $lastRow = $lastResult->fetch_assoc();
                $lastMessage = isset($lastRow['message_text']) ? $lastRow['message_text'] : '';
                $lastCreatedAt = isset($lastRow['created_at']) ? $lastRow['created_at'] : '';
            }
            $lastStmt->close();
        }

        $contacts[] = [
            'user_id' => $targetUserId,
            'name' => isset($row['name']) ? $row['name'] : 'User',
            'email' => isset($row['email']) ? $row['email'] : '',
            'unread_count' => $unreadCount,
            'last_message' => $lastMessage,
            'last_created_at' => $lastCreatedAt
        ];
    }
}

usort($contacts, function ($a, $b) {
    $aTime = isset($a['last_created_at']) ? $a['last_created_at'] : '';
    $bTime = isset($b['last_created_at']) ? $b['last_created_at'] : '';
    if ($aTime === $bTime) {
        $aName = strtolower(isset($a['name']) ? $a['name'] : '');
        $bName = strtolower(isset($b['name']) ? $b['name'] : '');
        return strcmp($aName, $bName);
    }
    return strcmp($bTime, $aTime);
});

jsonResponse('success', 'Chat contacts loaded.', [
    'contacts' => $contacts
]);
