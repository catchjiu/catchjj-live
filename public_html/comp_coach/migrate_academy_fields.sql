-- Migration script to update comp_coaches table for academy integration
-- Run this after updating the table structure

-- First, add the academy_id column if it doesn't exist
ALTER TABLE comp_coaches ADD COLUMN IF NOT EXISTS academy_id INT AFTER full_name;

-- Add foreign key constraint if it doesn't exist
ALTER TABLE comp_coaches ADD CONSTRAINT fk_comp_coaches_academy 
    FOREIGN KEY (academy_id) REFERENCES academies(id) ON DELETE SET NULL;

-- Update existing coaches to link to academies based on academy_name
-- This will need to be run after the academies table is populated
UPDATE comp_coaches c 
JOIN academies a ON c.academy_name = a.name 
SET c.academy_id = a.id 
WHERE c.academy_name IS NOT NULL AND c.academy_name != '';

-- After migration is complete, you can optionally remove the old academy_name column
-- ALTER TABLE comp_coaches DROP COLUMN academy_name;

-- Verify the migration
SELECT c.id, c.username, c.full_name, c.academy_id, a.name as academy_name, a.logo_url
FROM comp_coaches c
LEFT JOIN academies a ON c.academy_id = a.id
ORDER BY c.id;
