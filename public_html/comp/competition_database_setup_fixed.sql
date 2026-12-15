-- Competition Database Setup (Fixed Version)
-- This file creates the necessary tables to track BJJ competition entries
-- Fixed to handle data type compatibility issues

-- Create competitions table to store tournament information
CREATE TABLE IF NOT EXISTS competitions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    date DATE NOT NULL,
    location VARCHAR(255),
    description TEXT,
    registration_deadline DATE,
    max_participants INT,
    status ENUM('upcoming', 'active', 'completed', 'cancelled') DEFAULT 'upcoming',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create competition_entries table to store individual registrations
CREATE TABLE IF NOT EXISTS competition_entries (
    id INT AUTO_INCREMENT PRIMARY KEY,
    competition_id INT NOT NULL,
    user_id INT UNSIGNED NOT NULL,
    birth_year INT NOT NULL,
    weight DECIMAL(5,2) NOT NULL,
    belt_level VARCHAR(50) NOT NULL,
    age_division VARCHAR(50) NOT NULL,
    weight_class VARCHAR(100) NOT NULL,
    registration_status ENUM('pending', 'confirmed', 'cancelled', 'withdrawn') DEFAULT 'pending',
    payment_status ENUM('pending', 'paid', 'refunded') DEFAULT 'pending',
    registration_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    notes TEXT,
    
    -- Unique constraint to prevent duplicate registrations
    UNIQUE KEY unique_registration (competition_id, user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create competition_categories table to store age divisions and weight classes
CREATE TABLE IF NOT EXISTS competition_categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    competition_id INT NOT NULL,
    age_division VARCHAR(50) NOT NULL,
    weight_class VARCHAR(100) NOT NULL,
    min_weight DECIMAL(5,2),
    max_weight DECIMAL(5,2),
    max_participants INT,
    current_participants INT DEFAULT 0,
    
    UNIQUE KEY unique_category (competition_id, age_division, weight_class)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create competition_results table to store match results
CREATE TABLE IF NOT EXISTS competition_results (
    id INT AUTO_INCREMENT PRIMARY KEY,
    competition_id INT NOT NULL,
    competitor1_id INT NOT NULL,
    competitor2_id INT NOT NULL,
    winner_id INT,
    match_type ENUM('elimination', 'consolation', 'final') NOT NULL,
    round INT NOT NULL,
    result_type ENUM('submission', 'points', 'advantage', 'disqualification', 'forfeit') NOT NULL,
    match_duration TIME,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Add foreign key constraints after table creation (to avoid compatibility issues)
-- First, check if the users table exists and get its structure
SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES 
     WHERE TABLE_SCHEMA = DATABASE() 
     AND TABLE_NAME = 'users') > 0,
    'SELECT "users table exists" as message',
    'SELECT "users table does not exist" as message'
));
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Add foreign key constraints only if they don't exist
-- This prevents errors if the constraints already exist or if there are compatibility issues

-- Add foreign key for competition_entries.competition_id
SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE 
     WHERE TABLE_SCHEMA = DATABASE() 
     AND TABLE_NAME = 'competition_entries' 
     AND COLUMN_NAME = 'competition_id' 
     AND REFERENCED_TABLE_NAME = 'competitions') = 0,
    'ALTER TABLE competition_entries ADD CONSTRAINT fk_competition_entries_competition FOREIGN KEY (competition_id) REFERENCES competitions(id) ON DELETE CASCADE',
    'SELECT "competition_entries.competition_id foreign key already exists" as message'
));
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Add foreign key for competition_entries.user_id (only if users table exists and is compatible)
SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES 
     WHERE TABLE_SCHEMA = DATABASE() 
     AND TABLE_NAME = 'users') > 0 
    AND (SELECT COUNT(*) FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE 
         WHERE TABLE_SCHEMA = DATABASE() 
         AND TABLE_NAME = 'competition_entries' 
         AND COLUMN_NAME = 'user_id' 
         AND REFERENCED_TABLE_NAME = 'users') = 0,
    'ALTER TABLE competition_entries ADD CONSTRAINT fk_competition_entries_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE',
    'SELECT "competition_entries.user_id foreign key already exists or users table not compatible" as message'
));
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Add foreign key for competition_categories.competition_id
SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE 
     WHERE TABLE_SCHEMA = DATABASE() 
     AND TABLE_NAME = 'competition_categories' 
     AND COLUMN_NAME = 'competition_id' 
     AND REFERENCED_TABLE_NAME = 'competitions') = 0,
    'ALTER TABLE competition_categories ADD CONSTRAINT fk_competition_categories_competition FOREIGN KEY (competition_id) REFERENCES competitions(id) ON DELETE CASCADE',
    'SELECT "competition_categories.competition_id foreign key already exists" as message'
));
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Add foreign keys for competition_results
SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE 
     WHERE TABLE_SCHEMA = DATABASE() 
     AND TABLE_NAME = 'competition_results' 
     AND COLUMN_NAME = 'competition_id' 
     AND REFERENCED_TABLE_NAME = 'competitions') = 0,
    'ALTER TABLE competition_results ADD CONSTRAINT fk_competition_results_competition FOREIGN KEY (competition_id) REFERENCES competitions(id) ON DELETE CASCADE',
    'SELECT "competition_results.competition_id foreign key already exists" as message'
));
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE 
     WHERE TABLE_SCHEMA = DATABASE() 
     AND TABLE_NAME = 'competition_results' 
     AND COLUMN_NAME = 'competitor1_id' 
     AND REFERENCED_TABLE_NAME = 'competition_entries') = 0,
    'ALTER TABLE competition_results ADD CONSTRAINT fk_competition_results_competitor1 FOREIGN KEY (competitor1_id) REFERENCES competition_entries(id) ON DELETE CASCADE',
    'SELECT "competition_results.competitor1_id foreign key already exists" as message'
));
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE 
     WHERE TABLE_SCHEMA = DATABASE() 
     AND TABLE_NAME = 'competition_results' 
     AND COLUMN_NAME = 'competitor2_id' 
     AND REFERENCED_TABLE_NAME = 'competition_entries') = 0,
    'ALTER TABLE competition_results ADD CONSTRAINT fk_competition_results_competitor2 FOREIGN KEY (competitor2_id) REFERENCES competition_entries(id) ON DELETE CASCADE',
    'SELECT "competition_results.competitor2_id foreign key already exists" as message'
));
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE 
     WHERE TABLE_SCHEMA = DATABASE() 
     AND TABLE_NAME = 'competition_results' 
     AND COLUMN_NAME = 'winner_id' 
     AND REFERENCED_TABLE_NAME = 'competition_entries') = 0,
    'ALTER TABLE competition_results ADD CONSTRAINT fk_competition_results_winner FOREIGN KEY (winner_id) REFERENCES competition_entries(id) ON DELETE CASCADE',
    'SELECT "competition_results.winner_id foreign key already exists" as message'
));
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Insert sample competition data
INSERT INTO competitions (name, date, location, description, registration_deadline, max_participants, status) VALUES
('Spring Kids BJJ Tournament 2024', '2024-04-15', 'Kaohsiung BJJ Academy', 'Annual spring tournament for kids aged 6-14', '2024-04-10', 100, 'upcoming'),
('Summer BJJ Championship 2024', '2024-07-20', 'Kaohsiung Sports Center', 'Summer championship event', '2024-07-15', 150, 'upcoming');

-- Insert sample competition categories based on the existing age divisions
INSERT INTO competition_categories (competition_id, age_division, weight_class, min_weight, max_weight, max_participants) VALUES
-- Spring Tournament Categories
(1, 'KID 1', 'ROOSTER', 0, 17.7, 8),
(1, 'KID 1', 'LIGHT FEATHER', 17.7, 20.0, 8),
(1, 'KID 1', 'FEATHER', 20.0, 22.2, 8),
(1, 'KID 1', 'LIGHT', 22.2, 24.5, 8),
(1, 'KID 1', 'MIDDLE', 24.5, 26.8, 8),
(1, 'KID 1', 'MEDIUM HEAVY', 26.8, 999, 8),

(1, 'KID 2', 'ROOSTER', 0, 20.4, 8),
(1, 'KID 2', 'LIGHT FEATHER', 20.4, 22.7, 8),
(1, 'KID 2', 'FEATHER', 22.7, 27.2, 8),
(1, 'KID 2', 'LIGHT', 27.2, 31.8, 8),
(1, 'KID 2', 'MIDDLE', 31.8, 36.3, 8),
(1, 'KID 2', 'MEDIUM HEAVY', 36.3, 999, 8),

(1, 'KID 3', 'ROOSTER', 0, 22.7, 8),
(1, 'KID 3', 'LIGHT FEATHER', 22.7, 27.2, 8),
(1, 'KID 3', 'FEATHER', 27.2, 31.8, 8),
(1, 'KID 3', 'LIGHT', 31.8, 36.3, 8),
(1, 'KID 3', 'MIDDLE', 36.3, 40.8, 8),
(1, 'KID 3', 'MEDIUM HEAVY', 40.8, 45.4, 8),
(1, 'KID 3', 'HEAVY', 45.4, 49.9, 8),
(1, 'KID 3', 'SUPER HEAVY', 49.9, 999, 8),

(1, 'KID 4', 'ROOSTER', 0, 27.2, 8),
(1, 'KID 4', 'LIGHT FEATHER', 27.2, 31.8, 8),
(1, 'KID 4', 'FEATHER', 31.8, 36.3, 8),
(1, 'KID 4', 'LIGHT', 36.3, 40.8, 8),
(1, 'KID 4', 'MIDDLE', 40.8, 45.4, 8),
(1, 'KID 4', 'MEDIUM HEAVY', 45.4, 49.9, 8),
(1, 'KID 4', 'HEAVY', 49.9, 54.4, 8),
(1, 'KID 4', 'SUPER HEAVY', 54.4, 59.0, 8),
(1, 'KID 4', 'ULTRA HEAVY', 59.0, 999, 8),

(1, 'KID 5', 'ROOSTER', 0, 31.8, 8),
(1, 'KID 5', 'LIGHT FEATHER', 31.8, 37.6, 8),
(1, 'KID 5', 'FEATHER', 37.6, 44.0, 8),
(1, 'KID 5', 'LIGHT', 44.0, 50.3, 8),
(1, 'KID 5', 'MIDDLE', 50.3, 56.7, 8),
(1, 'KID 5', 'MEDIUM HEAVY', 56.7, 63.0, 8),
(1, 'KID 5', 'HEAVY', 63.0, 69.4, 8),
(1, 'KID 5', 'SUPER HEAVY', 69.4, 74.8, 8),
(1, 'KID 5', 'ULTRA HEAVY', 74.8, 999, 8),

(1, 'KID 6', 'ROOSTER', 0, 45.4, 8),
(1, 'KID 6', 'LIGHT FEATHER', 45.4, 51.3, 8),
(1, 'KID 6', 'FEATHER', 51.3, 57.2, 8),
(1, 'KID 6', 'LIGHT', 57.2, 63.0, 8),
(1, 'KID 6', 'MIDDLE', 63.0, 68.9, 8),
(1, 'KID 6', 'MEDIUM HEAVY', 68.9, 74.8, 8),
(1, 'KID 6', 'HEAVY', 74.8, 80.7, 8),
(1, 'KID 6', 'SUPER HEAVY', 80.7, 86.6, 8),
(1, 'KID 6', 'ULTRA HEAVY', 86.6, 999, 8);

-- Create indexes for better performance
CREATE INDEX IF NOT EXISTS idx_competition_entries_user ON competition_entries(user_id);
CREATE INDEX IF NOT EXISTS idx_competition_entries_competition ON competition_entries(competition_id);
CREATE INDEX IF NOT EXISTS idx_competition_entries_status ON competition_entries(registration_status);
CREATE INDEX IF NOT EXISTS idx_competition_entries_age_weight ON competition_entries(age_division, weight_class);
CREATE INDEX IF NOT EXISTS idx_competition_results_competition ON competition_results(competition_id);
CREATE INDEX IF NOT EXISTS idx_competition_results_competitors ON competition_results(competitor1_id, competitor2_id);

-- Show completion message
SELECT 'Competition database setup completed successfully!' as status;
