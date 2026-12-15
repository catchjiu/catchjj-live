-- Add featured_image column if it doesn't exist
ALTER TABLE blog_posts 
ADD COLUMN IF NOT EXISTS featured_image VARCHAR(500) DEFAULT NULL AFTER content_zh;

-- Create blog categories table
CREATE TABLE IF NOT EXISTS blog_categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(100) NOT NULL UNIQUE,
    description TEXT,
    color VARCHAR(7) DEFAULT '#667eea',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create blog post categories junction table
CREATE TABLE IF NOT EXISTS blog_post_categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    post_id INT NOT NULL,
    category_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (post_id) REFERENCES blog_posts(id) ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES blog_categories(id) ON DELETE CASCADE,
    UNIQUE KEY unique_post_category (post_id, category_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert predefined categories
INSERT IGNORE INTO blog_categories (name, slug, description, color) VALUES
('Kids BJJ', 'kids-bjj', 'Content related to children\'s Brazilian Jiu-Jitsu training', '#FF6B6B'),
('Coaching Philosophy', 'coaching-philosophy', 'Insights into teaching methods and coaching approaches', '#4ECDC4'),
('Safety', 'safety', 'Safety guidelines and injury prevention', '#45B7D1'),
('Comp Team', 'comp-team', 'Competition team updates and training', '#96CEB4'),
('BJJ Basics', 'bjj-basics', 'Fundamental techniques and concepts', '#FFEAA7'),
('Techniques', 'techniques', 'Specific techniques and drills', '#DDA0DD');

-- Add category filter settings
CREATE TABLE IF NOT EXISTS blog_filter_settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(100) NOT NULL UNIQUE,
    setting_value TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert default filter settings
INSERT IGNORE INTO blog_filter_settings (setting_key, setting_value) VALUES
('enable_category_filter', '1'),
('show_category_count', '1'),
('default_category_view', 'all');
