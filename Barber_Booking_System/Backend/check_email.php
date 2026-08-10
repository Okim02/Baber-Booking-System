<?php
include __DIR__ . "/../Includes/db.php";
include __DIR__ . "/appointment_utils.php";

$email = getValue('email');
if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    jsonResponse('warning', 'Enter a valid email to check.', [
        'is_unique' => false
    ]);
}

$stmt = $conn->prepare("SELECT user_id FROM users WHERE email = ? LIMIT 1");
if (!$stmt) {
    jsonResponse('error', 'Unable to check email right now.', [
        'is_unique' => false
    ]);
}

$stmt->bind_param('s', $email);
$stmt->execute();
$result = $stmt->get_result();
$exists = $result && $result->num_rows > 0;

jsonResponse($exists ? 'warning' : 'success', $exists ? 'Email is already in use.' : 'Email is available.', [
    'is_unique' => !$exists
]);
