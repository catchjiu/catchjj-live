-- Add belt_level column to competition_categories table if it doesn't exist
SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
     WHERE TABLE_SCHEMA = DATABASE() 
     AND TABLE_NAME = 'competition_categories' 
     AND COLUMN_NAME = 'belt_level') = 0,
    'ALTER TABLE competition_categories ADD COLUMN belt_level VARCHAR(50) NOT NULL DEFAULT "White" AFTER weight_class',
    'SELECT "belt_level column already exists in competition_categories" as message'
));
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Update existing records to have a default belt level (only if column was just added)
UPDATE competition_categories SET belt_level = 'White' WHERE belt_level IS NULL OR belt_level = '';

-- Add index for better performance if it doesn't exist
SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS 
     WHERE TABLE_SCHEMA = DATABASE() 
     AND TABLE_NAME = 'competition_categories' 
     AND INDEX_NAME = 'idx_competition_categories_belt') = 0,
    'CREATE INDEX idx_competition_categories_belt ON competition_categories(belt_level)',
    'SELECT "belt_level index already exists in competition_categories" as message'
));
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Update the unique constraint to include belt_level
-- First check and drop the existing unique constraint if it exists
SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE 
     WHERE TABLE_SCHEMA = DATABASE() 
     AND TABLE_NAME = 'competition_categories' 
     AND CONSTRAINT_NAME = 'unique_competition_category') > 0,
    'ALTER TABLE competition_categories DROP INDEX unique_competition_category',
    'SELECT "unique_competition_category constraint does not exist" as message'
));
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Add new unique constraint including belt_level
ALTER TABLE competition_categories ADD CONSTRAINT unique_competition_category 
UNIQUE (competition_id, age_division, weight_class, belt_level);

-- Add belt_level column to competition_entries table if it doesn't exist
SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
     WHERE TABLE_SCHEMA = DATABASE() 
     AND TABLE_NAME = 'competition_entries' 
     AND COLUMN_NAME = 'belt_level') = 0,
    'ALTER TABLE competition_entries ADD COLUMN belt_level VARCHAR(50) NOT NULL DEFAULT "White" AFTER weight',
    'SELECT "belt_level column already exists in competition_entries" as message'
));
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Update existing records to have a default belt level (only if column was just added)
UPDATE competition_entries SET belt_level = 'White' WHERE belt_level IS NULL OR belt_level = '';

-- Add index for better performance if it doesn't exist
SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS 
     WHERE TABLE_SCHEMA = DATABASE() 
     AND TABLE_NAME = 'competition_entries' 
     AND INDEX_NAME = 'idx_competition_entries_belt') = 0,
    'CREATE INDEX idx_competition_entries_belt ON competition_entries(belt_level)',
    'SELECT "belt_level index already exists in competition_entries" as message'
));
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
