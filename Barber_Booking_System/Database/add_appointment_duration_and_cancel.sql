-- Add duration column and status values needed for auto-complete + cancel flow.
-- Run this once in your barber_booking database.

ALTER TABLE appointments
ADD COLUMN duration_minutes INT NOT NULL DEFAULT 30 AFTER appointment_time;

-- Keep existing records valid.
UPDATE appointments
SET duration_minutes = 30
WHERE duration_minutes IS NULL OR duration_minutes < 5;

-- Ensure status supports Done and Cancelled states.
-- If your status column is VARCHAR already, you can skip this section.
ALTER TABLE appointments
MODIFY COLUMN status ENUM('Pending','Done','Cancelled') NOT NULL DEFAULT 'Pending';
