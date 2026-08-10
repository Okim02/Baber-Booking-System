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

$hasUserTypeColumn = hasColumn($conn, 'users', 'user_type');
$hasRoleColumn = hasColumn($conn, 'users', 'role');
$method = strtoupper(isset($_SERVER['REQUEST_METHOD']) ? $_SERVER['REQUEST_METHOD'] : 'GET');

if ($method === 'GET') {
    $roleSelect = $hasUserTypeColumn
        ? "u.user_type AS role_value"
        : ($hasRoleColumn ? "u.role AS role_value" : "'clients' AS role_value");

    $sql = "
        SELECT
            u.user_id,
            u.name,
            u.email,
            u.created_at,
            {$roleSelect}
        FROM users u
        ORDER BY u.created_at DESC, u.user_id DESC
        LIMIT 500
    ";

    $result = $conn->query($sql);
    if (!$result) {
        jsonResponse('error', 'Unable to load users right now.', ['users' => []]);
    }

    $users = [];
    while ($row = $result->fetch_assoc()) {
        $users[] = [
            'user_id' => (int) $row['user_id'],
            'name' => $row['name'],
            'email' => $row['email'],
            'created_at' => $row['created_at'],
            'role' => normalizeRole(isset($row['role_value']) ? $row['role_value'] : 'clients')
        ];
    }

    jsonResponse('success', 'Users loaded.', ['users' => $users]);
}

$action = postValue('action');
if ($action !== 'update_role') {
    jsonResponse('error', 'Invalid action.');
}

$targetUserId = (int) postValue('user_id', 0);
$targetRole = normalizeRole(postValue('role', 'clients'));
$sessionUserId = (int) $_SESSION['user_id'];

if ($targetUserId <= 0) {
    jsonResponse('error', 'Invalid user.');
}

if ($targetUserId === $sessionUserId && $targetRole !== 'admin') {
    jsonResponse('warning', 'You cannot remove your own admin role.');
}

if ($hasUserTypeColumn) {
    $stmt = $conn->prepare("UPDATE users SET user_type = ? WHERE user_id = ? LIMIT 1");
    if (!$stmt) {
        jsonResponse('error', 'Unable to initialize role update.');
    }
    $stmt->bind_param("si", $targetRole, $targetUserId);
    if (!$stmt->execute()) {
        jsonResponse('error', 'Unable to update user role.');
    }
}

if ($hasRoleColumn) {
    $legacyRole = $targetRole === 'admin' ? 'admin' : 'customer';
    $stmt = $conn->prepare("UPDATE users SET role = ? WHERE user_id = ? LIMIT 1");
    if (!$stmt) {
        jsonResponse('error', 'Unable to initialize role update.');
    }
    $stmt->bind_param("si", $legacyRole, $targetUserId);
    if (!$stmt->execute()) {
        jsonResponse('error', 'Unable to update user role.');
    }
}

jsonResponse('success', 'User role updated successfully.');
