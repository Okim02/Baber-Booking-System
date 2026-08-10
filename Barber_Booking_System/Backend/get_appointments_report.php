<?php
include __DIR__ . "/../Includes/db.php";
include __DIR__ . "/appointment_utils.php";
session_start();

if (!isset($_SESSION['user_id'])) {
    jsonResponse('error', 'Unauthorized.');
}

syncCompletedAppointments($conn);
$hasDurationColumn = hasColumn($conn, 'appointments', 'duration_minutes');
$durationSelect = $hasDurationColumn ? "a.duration_minutes" : "30 AS duration_minutes";

$sessionUserId = (int) $_SESSION['user_id'];
$sessionRole = normalizeRole(isset($_SESSION['role']) ? $_SESSION['role'] : 'clients');

$dateFrom = getValue('date_from');
$dateTo = getValue('date_to');
$search = getValue('search');
$statusFilter = getValue('status');

$whereParts = [];
$paramTypes = '';
$params = [];

if ($sessionRole !== 'admin') {
    $whereParts[] = "a.user_id = ?";
    $paramTypes .= 'i';
    $params[] = $sessionUserId;
}
if ($dateFrom !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom)) {
    $whereParts[] = "a.appointment_date >= ?";
    $paramTypes .= 's';
    $params[] = $dateFrom;
}
if ($dateTo !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo)) {
    $whereParts[] = "a.appointment_date <= ?";
    $paramTypes .= 's';
    $params[] = $dateTo;
}
if ($statusFilter !== '') {
    $whereParts[] = "LOWER(a.status) = LOWER(?)";
    $paramTypes .= 's';
    $params[] = $statusFilter;
}
if ($search !== '') {
    $searchLike = '%' . $search . '%';
    $whereParts[] = "(" .
        "u.name LIKE ? OR " .
        "u.email LIKE ? OR " .
        "s.service_name LIKE ? OR " .
        "a.status LIKE ? OR " .
        "a.appointment_date LIKE ?" .
    ")";
    $paramTypes .= 'sssss';
    $params[] = $searchLike;
    $params[] = $searchLike;
    $params[] = $searchLike;
    $params[] = $searchLike;
    $params[] = $searchLike;
}

$whereSql = '';
if (count($whereParts) > 0) {
    $whereSql = ' WHERE ' . implode(' AND ', $whereParts);
}

$summarySql = "
    SELECT
        COUNT(*) AS total_records,
        COALESCE(SUM(s.price), 0) AS total_revenue,
        SUM(CASE WHEN LOWER(a.status) = 'pending' THEN 1 ELSE 0 END) AS pending_total,
        SUM(CASE WHEN LOWER(a.status) = 'done' THEN 1 ELSE 0 END) AS done_total,
        SUM(CASE WHEN LOWER(a.status) = 'cancelled' THEN 1 ELSE 0 END) AS cancelled_total
    FROM appointments a
    INNER JOIN users u ON u.user_id = a.user_id
    INNER JOIN services s ON s.service_id = a.service_id
    {$whereSql}
";

$summaryStmt = $conn->prepare($summarySql);
if (!$summaryStmt) {
    jsonResponse('error', 'Unable to build report summary.');
}
if ($paramTypes !== '') {
    $summaryStmt->bind_param($paramTypes, ...$params);
}
$summaryStmt->execute();
$summaryResult = $summaryStmt->get_result();
$summary = $summaryResult ? $summaryResult->fetch_assoc() : [
    'total_records' => 0,
    'total_revenue' => 0,
    'pending_total' => 0,
    'done_total' => 0,
    'cancelled_total' => 0
];

$detailsSql = "
    SELECT
        a.appointment_date,
        a.appointment_time,
        {$durationSelect},
        a.status,
        u.name AS client_name,
        u.email AS client_email,
        s.service_name,
        (SELECT (
            SELECT s2.price
            FROM services s2
            WHERE s2.service_id = a.service_id
            LIMIT 1
        )) AS price
    FROM appointments a
    INNER JOIN users u ON u.user_id = a.user_id
    INNER JOIN services s ON s.service_id = a.service_id
    {$whereSql}
    ORDER BY a.appointment_date DESC, a.appointment_time DESC
    LIMIT 300
";

$detailsStmt = $conn->prepare($detailsSql);
if (!$detailsStmt) {
    jsonResponse('error', 'Unable to build report details.');
}
if ($paramTypes !== '') {
    $detailsStmt->bind_param($paramTypes, ...$params);
}
$detailsStmt->execute();
$detailsResult = $detailsStmt->get_result();

$rows = [];
if ($detailsResult) {
    while ($row = $detailsResult->fetch_assoc()) {
        $rows[] = $row;
    }
}

jsonResponse('success', 'Report generated successfully.', [
    'filters' => [
        'date_from' => $dateFrom,
        'date_to' => $dateTo,
        'search' => $search,
        'status' => $statusFilter
    ],
    'summary' => $summary,
    'rows' => $rows
]); 
