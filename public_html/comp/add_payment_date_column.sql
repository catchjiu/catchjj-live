-- Add payment_date column to competition_entries table
-- This column will track when payments were confirmed

-- Check if payment_date column exists, if not add it
SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
     WHERE TABLE_SCHEMA = DATABASE() 
     AND TABLE_NAME = 'competition_entries' 
     AND COLUMN_NAME = 'payment_date') > 0,
    'SELECT "payment_date column already exists" as message',
    'ALTER TABLE competition_entries ADD COLUMN payment_date DATETIME NULL AFTER payment_status'
));

PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Add index on payment_date for better performance
SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS 
     WHERE TABLE_SCHEMA = DATABASE() 
     AND TABLE_NAME = 'competition_entries' 
     AND INDEX_NAME = 'idx_payment_date') > 0,
    'SELECT "payment_date index already exists" as message',
    'ALTER TABLE competition_entries ADD INDEX idx_payment_date (payment_date)'
));

PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Show the updated table structure
DESCRIBE competition_entries;
