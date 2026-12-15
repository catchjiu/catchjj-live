-- Fix the unique constraint issue for competition_categories
-- This script will drop the old constraint and create a new one that includes belt_level

-- First, let's try to drop any existing unique constraints
-- We'll use a simple approach that tries to drop common constraint names

-- Try to drop the constraint if it exists (common names)
-- If any of these fail, just ignore the error and continue

-- Option 1: Try to drop 'unique_category'
ALTER TABLE competition_categories DROP INDEX unique_category;

-- Option 2: Try to drop 'unique_competition_category'  
ALTER TABLE competition_categories DROP INDEX unique_competition_category;

-- Option 3: Try to drop any constraint with 'unique' in the name
-- (This might fail if no such constraint exists, which is fine)

-- Now add the new unique constraint that includes belt_level
ALTER TABLE competition_categories ADD CONSTRAINT unique_competition_category_belt 
UNIQUE (competition_id, age_division, weight_class, belt_level);

-- If you get an error about the constraint already existing, you can manually check:
-- SHOW CREATE TABLE competition_categories;

-- And then manually drop the specific constraint name you see there
