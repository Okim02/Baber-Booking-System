<?php
include __DIR__ . "/appointment_utils.php";
session_start();

session_unset();
session_destroy();

if (ini_get("session.use_cookies")) {
    $cookieParams = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $cookieParams["path"],
        $cookieParams["domain"],
        $cookieParams["secure"],
        $cookieParams["httponly"]
    );
}

jsonResponse('success', 'Logged out successfully.');
