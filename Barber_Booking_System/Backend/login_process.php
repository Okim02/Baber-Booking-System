<?php
include __DIR__ . "/../Includes/db.php";
include __DIR__ . "/appointment_utils.php";
session_start();

$email = postValue('email');
$plainPassword = isset($_POST['password']) ? $_POST['password'] : '';

if ($email === '' || $plainPassword === '') {
    jsonResponse('error', 'Email and password are required.');
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    jsonResponse('error', 'Please provide a valid email address.');
}

$hasUserTypeColumn = hasColumn($conn, 'users', 'user_type');
$hasRoleColumn = !$hasUserTypeColumn && hasColumn($conn, 'users', 'role');

$sql = $hasUserTypeColumn
    ? "SELECT user_id, name, email, password, user_type FROM users WHERE email = ? LIMIT 1"
    : ($hasRoleColumn
        ? "SELECT user_id, name, email, password, role FROM users WHERE email = ? LIMIT 1"
        : "SELECT user_id, name, email, password FROM users WHERE email = ? LIMIT 1");

$statement = $conn->prepare($sql);
if (!$statement) {
    jsonResponse('error', 'Login is unavailable right now.');
}

$statement->bind_param("s", $email);
$statement->execute();
$result = $statement->get_result();

if (!$result || $result->num_rows === 0) {
    jsonResponse('error', 'Invalid email or password.');
}

$user = $result->fetch_assoc();
// Backward-compatible login: accept both hashed and legacy plain-text passwords.
$storedPassword = isset($user['password']) ? (string) $user['password'] : '';
$isPasswordValid = password_verify($plainPassword, $storedPassword) || hash_equals($storedPassword, $plainPassword);
if (!$isPasswordValid) {
    jsonResponse('error', 'Invalid email or password.');
}

session_regenerate_id(true);

$roleSource = '';
if ($hasUserTypeColumn && isset($user['user_type'])) {
    $roleSource = $user['user_type'];
} elseif ($hasRoleColumn && isset($user['role'])) {
    $roleSource = $user['role'];
}
$normalizedRole = normalizeRole($roleSource);

$_SESSION['user_id'] = (int) $user['user_id'];
$_SESSION['name'] = $user['name'];
$_SESSION['email'] = $user['email'];
$_SESSION['role'] = $normalizedRole;
$_SESSION['user_type'] = $normalizedRole;

jsonResponse('success', 'Login successful.', [
    'redirect' => 'dashboard.php',
    'user' => [
        'user_id' => (int) $user['user_id'],
        'name' => $user['name'],
        'email' => $user['email'],
        'role' => $normalizedRole,
        'user_type' => $normalizedRole
    ]
]);
