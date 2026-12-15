-- Add gender columns to users and competition_entries tables
-- This script will add gender support for competition management

-- 1. Add gender column to users table if it doesn't exist
SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
     WHERE TABLE_SCHEMA = DATABASE() 
     AND TABLE_NAME = 'users' 
     AND COLUMN_NAME = 'gender') = 0,
    'ALTER TABLE users ADD COLUMN gender ENUM("male", "female", "other") DEFAULT NULL AFTER dob',
    'SELECT "gender column already exists in users table" as message'
));
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- 2. Add gender column to competition_entries table if it doesn't exist
SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
     WHERE TABLE_SCHEMA = DATABASE() 
     AND TABLE_NAME = 'competition_entries' 
     AND COLUMN_NAME = 'gender') = 0,
    'ALTER TABLE competition_entries ADD COLUMN gender ENUM("male", "female", "other") DEFAULT NULL AFTER weight_class',
    'SELECT "gender column already exists in competition_entries table" as message'
));
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- 3. Update existing competition_entries with gender from users table (if available)
UPDATE competition_entries ce
JOIN users u ON ce.user_id = u.id
SET ce.gender = u.gender
WHERE ce.gender IS NULL AND u.gender IS NOT NULL;

-- 4. Add indexes for better performance
SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS 
     WHERE TABLE_SCHEMA = DATABASE() 
     AND TABLE_NAME = 'users' 
     AND INDEX_NAME = 'idx_users_gender') = 0,
    'CREATE INDEX idx_users_gender ON users(gender)',
    'SELECT "users gender index already exists" as message'
));
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS 
     WHERE TABLE_SCHEMA = DATABASE() 
     AND TABLE_NAME = 'competition_entries' 
     AND INDEX_NAME = 'idx_competition_entries_gender') = 0,
    'CREATE INDEX idx_competition_entries_gender ON competition_entries(gender)',
    'SELECT "competition_entries gender index already exists" as message'
));
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- 5. Show the updated table structures
DESCRIBE users;
DESCRIBE competition_entries;

-- 6. Show sample data to verify the changes
SELECT 
    u.id,
    u.first_name,
    u.last_name,
    u.gender as user_gender,
    ce.gender as entry_gender
FROM users u
LEFT JOIN competition_entries ce ON u.id = ce.user_id
LIMIT 10;
