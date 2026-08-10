<?php
// Database connection settings for local XAMPP.
$dbHost = "localhost";
$dbUser = "root";
$dbPassword = "";
$dbName = "barber_booking";

$conn = new mysqli($dbHost, $dbUser, $dbPassword, $dbName);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

