-- Stress test seed script: generates 1000 appointments.
-- Precondition: users and services tables must have data.

SET @first_user := (SELECT user_id FROM users ORDER BY user_id ASC LIMIT 1);
SET @first_service := (SELECT service_id FROM services ORDER BY service_id ASC LIMIT 1);

-- UNION LOCATION: This recursive CTE uses UNION ALL to build the numbers 1..1000.
-- Type of set operation: UNION ALL (not UNION DISTINCT) because it appends the recursive rows.
WITH RECURSIVE sequence_1_to_1000 AS (
    SELECT 1 AS n
    UNION ALL
    SELECT n + 1 FROM sequence_1_to_1000 WHERE n < 1000
)
INSERT INTO appointments (user_id, service_id, appointment_date, appointment_time, duration_minutes, status)
SELECT
    COALESCE(@first_user, 1) AS user_id,
    COALESCE(@first_service, 1) AS service_id,
    DATE_ADD(CURDATE(), INTERVAL (n % 60) DAY) AS appointment_date,
    MAKETIME(9 + (n % 9), (n * 5) % 60, 0) AS appointment_time,
    30 + (n % 5) * 10 AS duration_minutes,
    CASE
        WHEN n % 9 = 0 THEN 'Cancelled'
        WHEN n % 5 = 0 THEN 'Done'
        WHEN n % 3 = 0 THEN 'Done'
        ELSE 'Pending'
    END AS status
FROM sequence_1_to_1000;
