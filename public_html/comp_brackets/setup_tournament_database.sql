-- Tournament Management Database Setup
-- This script creates tables for managing the competition brackets and running order

-- Create tournament_matches table
CREATE TABLE IF NOT EXISTS tournament_matches (
    id INT AUTO_INCREMENT PRIMARY KEY,
    match_number INT NOT NULL,
    start_time TIME NOT NULL,
    division_id VARCHAR(100) NOT NULL,
    division_name VARCHAR(200) NOT NULL,
    round_type VARCHAR(50) NOT NULL,
    competitor1 VARCHAR(100) NOT NULL,
    competitor2 VARCHAR(100) NOT NULL,
    competitor1_id VARCHAR(50) DEFAULT NULL,
    competitor2_id VARCHAR(50) DEFAULT NULL,
    duration_minutes INT NOT NULL,
    status ENUM('pending', 'in_progress', 'completed', 'cancelled') DEFAULT 'pending',
    winner VARCHAR(100) DEFAULT NULL,
    winner_id VARCHAR(50) DEFAULT NULL,
    match_notes TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_match_number (match_number),
    INDEX idx_division (division_id),
    INDEX idx_status (status),
    INDEX idx_start_time (start_time)
);

-- Create tournament_divisions table for reference
CREATE TABLE IF NOT EXISTS tournament_divisions (
    id VARCHAR(100) PRIMARY KEY,
    name VARCHAR(200) NOT NULL,
    weight_class VARCHAR(50) NOT NULL,
    belt_color VARCHAR(20) NOT NULL,
    gender VARCHAR(10) NOT NULL,
    age_group VARCHAR(20) NOT NULL,
    format VARCHAR(30) NOT NULL,
    total_competitors INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Create match_results table for detailed tracking
CREATE TABLE IF NOT EXISTS match_results (
    id INT AUTO_INCREMENT PRIMARY KEY,
    match_id INT NOT NULL,
    competitor1_score INT DEFAULT 0,
    competitor2_score INT DEFAULT 0,
    round1_winner VARCHAR(100) DEFAULT NULL,
    round2_winner VARCHAR(100) DEFAULT NULL,
    round3_winner VARCHAR(100) DEFAULT NULL,
    final_winner VARCHAR(100) NOT NULL,
    match_duration_actual INT DEFAULT NULL,
    referee_notes TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (match_id) REFERENCES tournament_matches(id) ON DELETE CASCADE
);

-- Create tournament_settings table for configuration
CREATE TABLE IF NOT EXISTS tournament_settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(50) UNIQUE NOT NULL,
    setting_value TEXT NOT NULL,
    description TEXT DEFAULT NULL,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Insert default settings
INSERT INTO tournament_settings (setting_key, setting_value, description) VALUES
('tournament_name', 'Catch Jiu Jitsu Academy Tournament', 'Name of the tournament'),
('tournament_date', '2024-01-01', 'Date of the tournament'),
('current_match', '1', 'Currently active match number'),
('tournament_status', 'pending', 'Overall tournament status'),
('time_zone', 'UTC+8', 'Tournament time zone');

-- Insert division data
INSERT INTO tournament_divisions (id, name, weight_class, belt_color, gender, age_group, format, total_competitors) VALUES
('kid2-light-feather-male', 'Kid 2 - Light Feather Male', '~22.7kg', 'White', 'Male', 'Kid 2', 'Best of 3 Series', 2),
('kid2-light-feather-female', 'Kid 2 - Light Feather Female', '~22.7kg', 'White', 'Female', 'Kid 2', 'Best of 3 Series', 2),
('kid2-feather-male', 'Kid 2 - Feather Male', '~27.2kg', 'White', 'Male', 'Kid 2', 'Elimination Bracket', 5),
('kid2-feather-female', 'Kid 2 - Feather Female', '~27.2kg', 'White', 'Female', 'Kid 2', 'Round Robin', 3),
('kid3-rooster-female', 'Kid 3 - Rooster Female', '~22.7kg', 'White', 'Female', 'Kid 3', 'Best of 3 Series', 2),
('kid3-light-feather-female', 'Kid 3 - Light Feather Female', '~27.2kg', 'White', 'Female', 'Kid 3', 'Round Robin', 3),
('kid3-feather-male', 'Kid 3 - Feather Male', '~31.8kg', 'White', 'Male', 'Kid 3', 'Elimination Bracket', 7),
('kid3-feather-grey-male', 'Kid 3 - Feather Grey Male', '~31.8kg', 'Grey', 'Male', 'Kid 3', 'Round Robin', 3),
('kid3-light-female', 'Kid 3 - Light Female', '~36.3kg', 'White', 'Female', 'Kid 3', 'Best of 3 Series', 2),
('kid4-rooster-grey-female', 'Kid 4 - Rooster Grey Female', '~27.2kg', 'Grey', 'Female', 'Kid 4', 'Round Robin', 3),
('kid4-light-feather-female', 'Kid 4 - Light Feather Female', '~31.8kg', 'White', 'Female', 'Kid 4', 'Best of 3 Series', 2),
('kid4-light-feather-grey-male', 'Kid 4 - Light Feather Grey Male', '~31.8kg', 'Grey', 'Male', 'Kid 4', 'Best of 3 Series', 2),
('kid4-feather-female', 'Kid 4 - Feather Female', '~36.3kg', 'White', 'Female', 'Kid 4', 'Best of 3 Series', 2),
('kid4-light-grey-male', 'Kid 4 - Light Grey Male', '~40.8kg', 'Grey', 'Male', 'Kid 4', 'Round Robin', 3),
('kid4-light-grey-female', 'Kid 4 - Light Grey Female', '~40.8kg', 'Grey', 'Female', 'Kid 4', 'Best of 3 Series', 2),
('kid5-light-feather-female', 'Kid 5 - Light Feather Female', '~37.6kg', 'White', 'Female', 'Kid 5', 'Best of 3 Series', 2),
('kid5-feather-grey-male', 'Kid 5 - Feather Grey Male', '~44.0kg', 'Grey', 'Male', 'Kid 5', 'Elimination Bracket', 5),
('kid5-feather-grey-female', 'Kid 5 - Feather Grey Female', '~44.0kg', 'Grey', 'Female', 'Kid 5', 'Best of 3 Series', 2),
('kid5-middle-female', 'Kid 5 - Middle Female', '~56.7kg', 'White', 'Female', 'Kid 5', 'Best of 3 Series', 2),
('kid5-middle-grey-male', 'Kid 5 - Middle Grey Male', '~56.7kg', 'Grey', 'Male', 'Kid 5', 'Elimination Bracket', 4),
('kid6-feather-grey-female', 'Kid 6 - Feather Grey Female', '~57.2kg', 'Grey', 'Female', 'Kid 6', 'Best of 3 Series', 2),
('juvenile-feather-female', 'Juvenile - Feather Female', '~59.0kg', 'White', 'Female', 'Juvenile', 'Best of 3 Series', 2),
('adult-rooster-male', 'Adult - Rooster Male', '~57.6kg', 'White', 'Male', 'Adult', 'Best of 3 Series', 2),
('adult-light-feather-male', 'Adult - Light Feather Male', '~64.0kg', 'White', 'Male', 'Adult', 'Best of 3 Series', 2),
('adult-feather-male', 'Adult - Feather Male', '~70.0kg', 'White', 'Male', 'Adult', 'Elimination Bracket', 5),
('adult-middle-male', 'Adult - Middle Male', '~82.1kg', 'White', 'Male', 'Adult', 'Round Robin', 3),
('master30-middle-male', 'Master 30 - Middle Male', '~82.1kg', 'White', 'Male', 'Master 30', 'Best of 3 Series', 2),
('master36-light-male', 'Master 36 - Light Male', '~76.0kg', 'Blue', 'Male', 'Master 36', 'Best of 3 Series', 2);
