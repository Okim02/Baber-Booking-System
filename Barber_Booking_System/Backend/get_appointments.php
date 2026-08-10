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

$page = max(1, (int) getValue('page', 1));
$limit = (int) getValue('limit', 10);
$limit = max(5, min(50, $limit));
$offset = ($page - 1) * $limit;

$search = getValue('search');
$statusFilter = getValue('status');
$dateFrom = getValue('date_from');
$dateTo = getValue('date_to');

$whereParts = [];
$paramTypes = '';
$params = [];

if ($sessionRole !== 'admin') {
    $whereParts[] = "a.user_id = ?";
    $paramTypes .= 'i';
    $params[] = $sessionUserId;
}

if ($statusFilter !== '') {
    $whereParts[] = "LOWER(a.status) = LOWER(?)";
    $paramTypes .= 's';
    $params[] = $statusFilter;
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

if ($search !== '') {
    $whereParts[] = "(u.name LIKE ? OR u.email LIKE ? OR s.service_name LIKE ?)";
    $searchLike = '%' . $search . '%';
    $paramTypes .= 'sss';
    $params[] = $searchLike;
    $params[] = $searchLike;
    $params[] = $searchLike;
}

$whereSql = '';
if (count($whereParts) > 0) {
    $whereSql = ' WHERE ' . implode(' AND ', $whereParts);
}

$countSql = "
    SELECT COUNT(*) AS total_rows
    FROM appointments a
    INNER JOIN users u ON u.user_id = a.user_id
    INNER JOIN services s ON s.service_id = a.service_id
    {$whereSql}
";

$countStmt = $conn->prepare($countSql);
if (!$countStmt) {
    jsonResponse('error', 'Unable to count appointments right now.');
}

if ($paramTypes !== '') {
    $countStmt->bind_param($paramTypes, ...$params);
}
$countStmt->execute();
$countResult = $countStmt->get_result();
$totalRows = 0;
if ($countResult && $countResult->num_rows > 0) {
    $countRow = $countResult->fetch_assoc();
    $totalRows = (int) $countRow['total_rows'];
}

$totalPages = max(1, (int) ceil($totalRows / $limit));
if ($page > $totalPages) {
    $page = $totalPages;
    $offset = ($page - 1) * $limit;
}

$listSql = "
    SELECT
        a.appointment_id,
        a.user_id,
        a.service_id,
        a.appointment_date,
        a.appointment_time,
        {$durationSelect},
        a.status,
        u.name AS client_name,
        u.email AS client_email,
        s.service_name,
        s.price
    FROM appointments a
    INNER JOIN users u ON u.user_id = a.user_id
    INNER JOIN services s ON s.service_id = a.service_id
    {$whereSql}
    ORDER BY a.appointment_date DESC, a.appointment_time DESC, a.appointment_id DESC
    LIMIT ? OFFSET ?
";

$listStmt = $conn->prepare($listSql);
if (!$listStmt) {
    jsonResponse('error', 'Unable to load appointments right now.');
}

$listParamTypes = $paramTypes . 'ii';
$listParams = $params;
$listParams[] = $limit;
$listParams[] = $offset;
$listStmt->bind_param($listParamTypes, ...$listParams);
$listStmt->execute();
$listResult = $listStmt->get_result();

$appointments = [];
if ($listResult) {
    while ($row = $listResult->fetch_assoc()) {
        $appointments[] = $row;
    }
}

jsonResponse('success', 'Appointments loaded.', [
    'appointments' => $appointments,
    'meta' => [
        'total_records' => $totalRows,
        'current_page' => $page,
        'per_page' => $limit,
        'total_pages' => $totalPages,
        'search' => $search
    ]
]);
