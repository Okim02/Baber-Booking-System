-- Run this once to remove deprecated appointment detail tables.
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS appointment_audit_logs;
DROP TABLE IF EXISTS appointment_contacts;
SET FOREIGN_KEY_CHECKS = 1;
