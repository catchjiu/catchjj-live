-- Add 'competitor' role to users table
-- This script adds the 'competitor' role to the existing role ENUM

-- First, check if the role column exists and what values it currently has
SHOW COLUMNS FROM users LIKE 'role';

-- Add 'competitor' to the role ENUM
-- This will modify the existing ENUM to include the new 'competitor' value
ALTER TABLE users MODIFY COLUMN role ENUM('member', 'coach', 'admin', 'parent', 'competitor') DEFAULT 'member';

-- Verify the change was applied
SHOW COLUMNS FROM users LIKE 'role';

-- Optional: Check if there are any existing users with role = 'competitor' (should be 0 initially)
SELECT COUNT(*) as competitor_count FROM users WHERE role = 'competitor';
