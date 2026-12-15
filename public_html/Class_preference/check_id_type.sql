-- Quick SQL queries to check if users.id is INT UNSIGNED
-- Run these in phpMyAdmin or your MySQL client

-- Method 1: DESCRIBE the users table (shows all columns)
DESCRIBE users;

-- Method 2: Show only the id column details
SELECT 
    COLUMN_NAME,
    DATA_TYPE,
    COLUMN_TYPE,
    IS_NULLABLE,
    COLUMN_KEY,
    EXTRA
FROM INFORMATION_SCHEMA.COLUMNS
WHERE TABLE_SCHEMA = DATABASE()
AND TABLE_NAME = 'users'
AND COLUMN_NAME = 'id';

-- Method 3: Show the full CREATE TABLE statement
SHOW CREATE TABLE users;

-- Method 4: Quick check - if the result shows "int unsigned" or "int(11) unsigned", 
-- then you need to use INT UNSIGNED for user_id
SELECT COLUMN_TYPE 
FROM INFORMATION_SCHEMA.COLUMNS
WHERE TABLE_SCHEMA = DATABASE()
AND TABLE_NAME = 'users'
AND COLUMN_NAME = 'id';

