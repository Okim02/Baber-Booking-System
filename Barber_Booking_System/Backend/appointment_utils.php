<?php

function hasColumn($connection, $tableName, $columnName)
{
    $query = sprintf("SHOW COLUMNS FROM %s LIKE '%s'", $tableName, $columnName);
    $result = $connection->query($query);
    return $result && $result->num_rows > 0;
}

function normalizeRole($roleValue)
{
    return strtolower(trim((string) $roleValue)) === 'admin' ? 'admin' : 'clients';
}

function syncCompletedAppointments($connection)
{
    if (!hasColumn($connection, 'appointments', 'duration_minutes')) {
        return;
    }

    $sql = "
        UPDATE appointments
        SET status = 'Done'
        WHERE status IN ('Pending', 'Done')
          AND DATE_ADD(
                TIMESTAMP(appointment_date, appointment_time),
                INTERVAL duration_minutes MINUTE
              ) <= NOW()
    ";
    $connection->query($sql);
}

function canCancelStatus($status)
{
    $normalized = strtolower(trim((string) $status));
    return $normalized === 'pending' || $normalized === 'done';
}

function jsonResponse($status, $message, $data = [], $httpCode = 200)
{
    http_response_code($httpCode);
    header('Content-Type: application/json');
    echo json_encode([
        'status' => $status,
        'message' => $message,
        'data' => is_array($data) ? $data : []
    ]);
    exit;
}

function postValue($key, $default = '')
{
    return isset($_POST[$key]) ? trim((string) $_POST[$key]) : $default;
}

function getValue($key, $default = '')
{
    return isset($_GET[$key]) ? trim((string) $_GET[$key]) : $default;
}

function ensureChatMessagesTable($connection)
{
    $sql = "
        CREATE TABLE IF NOT EXISTS chat_messages (
            message_id INT(11) NOT NULL AUTO_INCREMENT,
            sender_user_id INT(11) NOT NULL,
            receiver_user_id INT(11) NOT NULL,
            message_text TEXT NOT NULL,
            is_read TINYINT(1) NOT NULL DEFAULT 0,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (message_id),
            KEY idx_chat_sender (sender_user_id),
            KEY idx_chat_receiver (receiver_user_id),
            KEY idx_chat_created (created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ";
    $connection->query($sql);
}

function ensureAdvancedAppointmentTables($connection)
{
    // Deprecated: kept for backward compatibility with old endpoint calls.
    return;
}
