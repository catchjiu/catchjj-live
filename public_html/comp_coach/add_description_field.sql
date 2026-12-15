-- Add description field to academies table for enhanced academy management
-- This script adds a description field to store additional information about each academy

-- 1. Add the description column
ALTER TABLE academies ADD COLUMN description TEXT AFTER name;

-- 2. Update existing academies with default descriptions (optional)
UPDATE academies SET description = CONCAT('Academy: ', name) WHERE description IS NULL;

-- 3. Verify the changes
DESCRIBE academies;

-- 4. Show sample data
SELECT id, name, description, is_active, created_at FROM academies LIMIT 5;
