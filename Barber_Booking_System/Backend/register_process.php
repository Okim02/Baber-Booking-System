<?php
include __DIR__ . "/../Includes/db.php";
include __DIR__ . "/appointment_utils.php";

$name = postValue('name');
$email = postValue('email');
$plainPassword = isset($_POST['password']) ? $_POST['password'] : '';
$requestedRole = isset($_POST['user_type'])
    ? $_POST['user_type']
    : (isset($_POST['role']) ? $_POST['role'] : 'clients');
$normalizedRole = normalizeRole($requestedRole);

if ($name === '' || $email === '' || $plainPassword === '') {
    jsonResponse('error', 'Please complete all fields.');
}

if (!preg_match("/^[a-zA-Z\\s'.-]{2,}$/", $name)) {
    jsonResponse('error', 'Name should contain letters/spaces only.');
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    jsonResponse('error', 'Please provide a valid email address.');
}

if (strlen($plainPassword) < 6) {
    jsonResponse('error', 'Password must be at least 6 characters.');
}

$hashedPassword = password_hash($plainPassword, PASSWORD_DEFAULT);

$existingEmailSql = "SELECT user_id FROM users WHERE email = ? LIMIT 1";
$existingEmailStmt = $conn->prepare($existingEmailSql);
if (!$existingEmailStmt) {
    jsonResponse('error', 'Registration is unavailable right now.');
}

$existingEmailStmt->bind_param("s", $email);
$existingEmailStmt->execute();
$existingEmailResult = $existingEmailStmt->get_result();
if ($existingEmailResult && $existingEmailResult->num_rows > 0) {
    jsonResponse('warning', 'Email already exists.');
}

$hasUserTypeColumn = hasColumn($conn, 'users', 'user_type');
$hasRoleColumn = !$hasUserTypeColumn && hasColumn($conn, 'users', 'role');
$hasLegacyRoleColumn = hasColumn($conn, 'users', 'role');

$legacyRoleValue = $normalizedRole;
if ($hasLegacyRoleColumn) {
    $roleType = '';
    $roleColumnResult = $conn->query("SHOW COLUMNS FROM users LIKE 'role'");
    if ($roleColumnResult && $roleColumnResult->num_rows > 0) {
        $roleColumn = $roleColumnResult->fetch_assoc();
        $roleType = strtolower(isset($roleColumn['Type']) ? (string) $roleColumn['Type'] : '');
    }
    if (strpos($roleType, "'customer'") !== false) {
        $legacyRoleValue = $normalizedRole === 'admin' ? 'admin' : 'customer';
    }
}

$insertSql = "INSERT INTO users (name, email, password) VALUES (?, ?, ?)";
if ($hasUserTypeColumn && $hasLegacyRoleColumn) {
    $insertSql = "INSERT INTO users (name, email, password, user_type, role) VALUES (?, ?, ?, ?, ?)";
} elseif ($hasUserTypeColumn) {
    $insertSql = "INSERT INTO users (name, email, password, user_type) VALUES (?, ?, ?, ?)";
} elseif ($hasRoleColumn) {
    $insertSql = "INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)";
}

$insertStmt = $conn->prepare($insertSql);
if (!$insertStmt) {
    jsonResponse('error', 'Registration is unavailable right now.');
}

if ($hasUserTypeColumn && $hasLegacyRoleColumn) {
    $insertStmt->bind_param("sssss", $name, $email, $hashedPassword, $normalizedRole, $legacyRoleValue);
} elseif ($hasUserTypeColumn) {
    $insertStmt->bind_param("ssss", $name, $email, $hashedPassword, $normalizedRole);
} elseif ($hasRoleColumn) {
    $insertStmt->bind_param("ssss", $name, $email, $hashedPassword, $legacyRoleValue);
} else {
    $insertStmt->bind_param("sss", $name, $email, $hashedPassword);
}

if ($insertStmt->execute()) {
    jsonResponse('success', 'Registration successful.');
}

jsonResponse('error', 'Unable to complete registration.');
