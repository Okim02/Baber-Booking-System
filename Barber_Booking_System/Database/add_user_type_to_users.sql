-- Step 1: Add a new role column with a safe default.
ALTER TABLE users
ADD COLUMN user_type ENUM('admin','clients') NOT NULL DEFAULT 'clients';

-- Step 2: Copy old role values into the new user_type column.
UPDATE users
SET user_type = CASE
    WHEN LOWER(COALESCE(role, 'clients')) = 'admin' THEN 'admin'
    ELSE 'clients'
END;

-- Step 3 (optional): Remove old role column after full migration.
-- ALTER TABLE users DROP COLUMN role;
