<?php
include __DIR__ . "/appointment_utils.php";
session_start();

function getSessionValue($key, $default = '')
{
    return isset($_SESSION[$key]) ? $_SESSION[$key] : $default;
}

if (!isset($_SESSION['user_id'])) {
    jsonResponse('warning', 'No active session.', [
        'logged_in' => false,
        'user' => null
    ]);
}

$role = getSessionValue('role', 'clients');
$userType = getSessionValue('user_type', $role);

jsonResponse('success', 'Session loaded.', [
    'logged_in' => true,
    'user' => [
        'user_id' => (int) $_SESSION['user_id'],
        'name' => getSessionValue('name'),
        'email' => getSessionValue('email'),
        'role' => $role,
        'user_type' => $userType
    ]
]);
