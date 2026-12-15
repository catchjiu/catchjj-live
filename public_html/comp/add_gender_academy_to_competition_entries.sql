-- Migration script to add gender and academy_id columns to competition_entries table
-- This script adds the missing columns that the competition_handler.php expects

-- Add gender column to competition_entries table
ALTER TABLE competition_entries 
ADD COLUMN gender ENUM('male', 'female') NOT NULL AFTER user_id;

-- Add academy_id column to competition_entries table
ALTER TABLE competition_entries 
ADD COLUMN academy_id INT AFTER gender;

-- Add foreign key constraint for academy_id (if academies table exists)
-- First check if academies table exists
SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES 
     WHERE TABLE_SCHEMA = DATABASE() 
     AND TABLE_NAME = 'academies') > 0,
    'ALTER TABLE competition_entries ADD CONSTRAINT fk_competition_entries_academy FOREIGN KEY (academy_id) REFERENCES academies(id) ON DELETE SET NULL',
    'SELECT "academies table does not exist, skipping foreign key constraint" as message'
));
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Update existing records to have a default gender (male) if any exist
-- This prevents issues with existing data
UPDATE competition_entries SET gender = 'male' WHERE gender IS NULL OR gender = '';

-- Show the updated table structure
DESCRIBE competition_entries;
