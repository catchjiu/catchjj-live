-- Add updated_at column to competition_entries table
-- This column will track when entries were last modified

-- Check if updated_at column exists, if not add it
SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
     WHERE TABLE_SCHEMA = DATABASE() 
     AND TABLE_NAME = 'competition_entries' 
     AND COLUMN_NAME = 'updated_at') > 0,
    'SELECT "updated_at column already exists" as message',
    'ALTER TABLE competition_entries ADD COLUMN updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER registration_date'
));

PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Add index on updated_at for better performance
SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS 
     WHERE TABLE_SCHEMA = DATABASE() 
     AND TABLE_NAME = 'competition_entries' 
     AND INDEX_NAME = 'idx_updated_at') > 0,
    'SELECT "updated_at index already exists" as message',
    'ALTER TABLE competition_entries ADD INDEX idx_updated_at (updated_at)'
));

PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Show the updated table structure
DESCRIBE competition_entries;
