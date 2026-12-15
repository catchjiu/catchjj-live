-- Competition Coach Database Setup
-- This file creates the necessary tables for competition coaches to manage their athletes

-- Create comp_coaches table to store coach account information
CREATE TABLE IF NOT EXISTS comp_coaches (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    email VARCHAR(100),
    full_name VARCHAR(100) NOT NULL,
    academy_id INT,
    phone VARCHAR(20),
    status ENUM('active', 'inactive', 'suspended') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    last_login TIMESTAMP NULL,
    created_by INT UNSIGNED COMMENT 'Admin who created this coach account',
    FOREIGN KEY (academy_id) REFERENCES academies(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create comp_coach_athletes table to link coaches with their athletes
CREATE TABLE IF NOT EXISTS comp_coach_athletes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    coach_id INT NOT NULL,
    user_id INT UNSIGNED NOT NULL,
    assigned_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    status ENUM('active', 'inactive') DEFAULT 'active',
    notes TEXT,
    
    UNIQUE KEY unique_coach_athlete (coach_id, user_id),
    FOREIGN KEY (coach_id) REFERENCES comp_coaches(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create comp_coach_permissions table to define what coaches can do
CREATE TABLE IF NOT EXISTS comp_coach_permissions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    coach_id INT NOT NULL,
    permission_type ENUM('view_athletes', 'edit_athletes', 'register_athletes', 'view_competitions', 'edit_divisions') NOT NULL,
    granted BOOLEAN DEFAULT TRUE,
    granted_by INT UNSIGNED COMMENT 'Admin who granted this permission',
    granted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    UNIQUE KEY unique_coach_permission (coach_id, permission_type),
    FOREIGN KEY (coach_id) REFERENCES comp_coaches(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert default permissions for new coaches
INSERT IGNORE INTO comp_coach_permissions (coach_id, permission_type) VALUES
(1, 'view_athletes'),
(1, 'edit_athletes'),
(1, 'register_athletes'),
(1, 'view_competitions'),
(1, 'edit_divisions');

-- Create indexes for better performance
CREATE INDEX IF NOT EXISTS idx_comp_coaches_username ON comp_coaches(username);
CREATE INDEX IF NOT EXISTS idx_comp_coaches_status ON comp_coaches(status);
CREATE INDEX IF NOT EXISTS idx_comp_coach_athletes_coach ON comp_coach_athletes(coach_id);
CREATE INDEX IF NOT EXISTS idx_comp_coach_athletes_user ON comp_coach_athletes(user_id);
CREATE INDEX IF NOT EXISTS idx_comp_coach_permissions_coach ON comp_coach_permissions(coach_id);

-- Show completion message
SELECT 'Competition coach database setup completed successfully!' as status;
