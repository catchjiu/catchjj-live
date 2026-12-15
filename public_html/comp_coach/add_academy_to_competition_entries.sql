-- Add academy_id column to competition_entries table
-- This will make it easier to query athletes by academy for competitions

-- 1. Add the academy_id column
ALTER TABLE competition_entries ADD COLUMN academy_id INT AFTER user_id;

-- 2. Add foreign key constraint
ALTER TABLE competition_entries ADD CONSTRAINT fk_competition_entries_academy 
    FOREIGN KEY (academy_id) REFERENCES academies(id) ON DELETE SET NULL;

-- 3. Update existing entries with academy_id from users table
UPDATE competition_entries ce
JOIN users u ON ce.user_id = u.id
SET ce.academy_id = u.academy_id
WHERE ce.academy_id IS NULL;

-- 4. Add index for better performance
CREATE INDEX idx_competition_entries_academy ON competition_entries(academy_id);

-- 5. Verify the changes
SELECT 
    ce.id,
    ce.user_id,
    ce.academy_id,
    u.first_name,
    u.last_name,
    a.name as academy_name
FROM competition_entries ce
JOIN users u ON ce.user_id = u.id
LEFT JOIN academies a ON ce.academy_id = a.id
LIMIT 10;
