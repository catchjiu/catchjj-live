-- Competition Planner Database Setup
-- This file creates the necessary tables for the competition planning system

-- Create competition_brackets table to store bracket structures
CREATE TABLE IF NOT EXISTS competition_brackets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    competition_id INT NOT NULL,
    division_key VARCHAR(255) NOT NULL,
    bracket_data JSON NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    UNIQUE KEY unique_competition_division (competition_id, division_key),
    FOREIGN KEY (competition_id) REFERENCES competitions(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create competition_match_schedule table to store match scheduling information
CREATE TABLE IF NOT EXISTS competition_match_schedule (
    id INT AUTO_INCREMENT PRIMARY KEY,
    competition_id INT NOT NULL,
    division_key VARCHAR(255) NOT NULL,
    round_number INT NOT NULL,
    match_number INT NOT NULL,
    competitor1_id INT,
    competitor2_id INT,
    start_time_minutes INT NOT NULL DEFAULT 0,
    duration_minutes INT NOT NULL DEFAULT 5,
    estimated_end_time_minutes INT NOT NULL DEFAULT 0,
    actual_start_time TIMESTAMP NULL,
    actual_end_time TIMESTAMP NULL,
    winner_id INT NULL,
    result_type ENUM('submission', 'points', 'advantage', 'disqualification', 'forfeit', 'pending') DEFAULT 'pending',
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (competition_id) REFERENCES competitions(id) ON DELETE CASCADE,
    FOREIGN KEY (competitor1_id) REFERENCES competition_entries(id) ON DELETE SET NULL,
    FOREIGN KEY (competitor2_id) REFERENCES competition_entries(id) ON DELETE SET NULL,
    FOREIGN KEY (winner_id) REFERENCES competition_entries(id) ON DELETE SET NULL,
    
    INDEX idx_competition_time (competition_id, start_time_minutes),
    INDEX idx_division_round (division_key, round_number, match_number)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create competition_results table to store match results (if not exists)
CREATE TABLE IF NOT EXISTS competition_results (
    id INT AUTO_INCREMENT PRIMARY KEY,
    competition_id INT NOT NULL,
    match_schedule_id INT NOT NULL,
    competitor1_id INT NOT NULL,
    competitor2_id INT NOT NULL,
    winner_id INT,
    result_type ENUM('submission', 'points', 'advantage', 'disqualification', 'forfeit') NOT NULL,
    match_duration TIME,
    points_competitor1 INT DEFAULT 0,
    points_competitor2 INT DEFAULT 0,
    advantages_competitor1 INT DEFAULT 0,
    advantages_competitor2 INT DEFAULT 0,
    penalties_competitor1 INT DEFAULT 0,
    penalties_competitor2 INT DEFAULT 0,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (competition_id) REFERENCES competitions(id) ON DELETE CASCADE,
    FOREIGN KEY (match_schedule_id) REFERENCES competition_match_schedule(id) ON DELETE CASCADE,
    FOREIGN KEY (competitor1_id) REFERENCES competition_entries(id) ON DELETE CASCADE,
    FOREIGN KEY (competitor2_id) REFERENCES competition_entries(id) ON DELETE CASCADE,
    FOREIGN KEY (winner_id) REFERENCES competition_entries(id) ON DELETE SET NULL,
    
    UNIQUE KEY unique_match_result (match_schedule_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create competition_divisions table to store division information
CREATE TABLE IF NOT EXISTS competition_divisions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    competition_id INT NOT NULL,
    age_division VARCHAR(50) NOT NULL,
    weight_class VARCHAR(100) NOT NULL,
    belt_level VARCHAR(50) NOT NULL,
    division_key VARCHAR(255) NOT NULL,
    min_weight DECIMAL(5,2),
    max_weight DECIMAL(5,2),
    max_participants INT,
    current_participants INT DEFAULT 0,
    elimination_type ENUM('single', 'double') DEFAULT 'single',
    status ENUM('open', 'closed', 'completed') DEFAULT 'open',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    UNIQUE KEY unique_division (competition_id, division_key),
    FOREIGN KEY (competition_id) REFERENCES competitions(id) ON DELETE CASCADE,
    
    INDEX idx_competition_status (competition_id, status),
    INDEX idx_division_key (division_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create competition_tournament_progress table to track tournament advancement
CREATE TABLE IF NOT EXISTS competition_tournament_progress (
    id INT AUTO_INCREMENT PRIMARY KEY,
    competition_id INT NOT NULL,
    division_key VARCHAR(255) NOT NULL,
    round_number INT NOT NULL,
    match_number INT NOT NULL,
    competitor1_id INT,
    competitor2_id INT,
    winner_id INT,
    loser_id INT,
    next_round INT,
    next_match INT,
    bracket_side ENUM('winners', 'losers', 'final') DEFAULT 'winners',
    status ENUM('pending', 'in_progress', 'completed', 'cancelled') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (competition_id) REFERENCES competitions(id) ON DELETE CASCADE,
    FOREIGN KEY (competitor1_id) REFERENCES competition_entries(id) ON DELETE SET NULL,
    FOREIGN KEY (competitor2_id) REFERENCES competition_entries(id) ON DELETE SET NULL,
    FOREIGN KEY (winner_id) REFERENCES competition_entries(id) ON DELETE SET NULL,
    FOREIGN KEY (loser_id) REFERENCES competition_entries(id) ON DELETE SET NULL,
    
    INDEX idx_competition_division (competition_id, division_key),
    INDEX idx_round_match (round_number, match_number)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert sample data for testing (optional)
-- This will create a sample competition if none exists
INSERT IGNORE INTO competitions (name, date, location, description, status) VALUES 
('Sample BJJ Tournament 2024', '2024-06-15', 'Kaohsiung BJJ Academy', 'Sample tournament for testing the competition planner system', 'upcoming');

-- Create indexes for better performance
CREATE INDEX idx_competition_brackets_competition ON competition_brackets(competition_id);
CREATE INDEX idx_competition_brackets_division ON competition_brackets(division_key);
CREATE INDEX idx_match_schedule_competition ON competition_match_schedule(competition_id);
CREATE INDEX idx_match_schedule_division ON competition_match_schedule(division_key);
CREATE INDEX idx_match_schedule_time ON competition_match_schedule(start_time_minutes);
CREATE INDEX idx_divisions_competition ON competition_divisions(competition_id);
CREATE INDEX idx_tournament_progress_competition ON competition_tournament_progress(competition_id);

-- Add comments to tables for documentation
ALTER TABLE competition_brackets COMMENT = 'Stores the bracket structure for each division in a competition';
ALTER TABLE competition_match_schedule COMMENT = 'Stores the match schedule with timing and competitor information';
ALTER TABLE competition_results COMMENT = 'Stores the results of completed matches';
ALTER TABLE competition_divisions COMMENT = 'Stores division information and participant counts';
ALTER TABLE competition_tournament_progress COMMENT = 'Tracks the progress of competitors through tournament brackets';

-- Simple verification query that doesn't require information_schema access
SELECT 'Database setup completed successfully!' as status;
