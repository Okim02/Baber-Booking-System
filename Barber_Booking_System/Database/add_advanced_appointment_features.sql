-- Advanced schema support for interactive appointment system.
-- Run this once to add performance indexes only.

ALTER TABLE appointments
    ADD INDEX idx_appointments_user_date (user_id, appointment_date, appointment_time),
    ADD INDEX idx_appointments_service (service_id),
    ADD INDEX idx_appointments_status_date (status, appointment_date);
