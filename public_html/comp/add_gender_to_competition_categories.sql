-- Migration script to add gender column to competition_categories table
-- This allows proper separation of male and female weight classes

-- Add gender column to competition_categories table
ALTER TABLE competition_categories 
ADD COLUMN gender ENUM('male', 'female') NOT NULL DEFAULT 'male' AFTER age_division;

-- Update the unique constraint to include gender
-- First drop the existing unique constraint
ALTER TABLE competition_categories 
DROP INDEX unique_category;

-- Add new unique constraint that includes gender
ALTER TABLE competition_categories 
ADD CONSTRAINT unique_category UNIQUE (competition_id, age_division, gender, weight_class);

-- Update existing records to have a default gender (male) if any exist
UPDATE competition_categories SET gender = 'male' WHERE gender IS NULL OR gender = '';

-- Show the updated table structure
DESCRIBE competition_categories;
