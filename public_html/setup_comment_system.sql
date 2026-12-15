-- Setup Comment System for Coaching Reviews
-- This creates a threaded comment system similar to Facebook

-- Drop existing coaching_reviews table if it exists
DROP TABLE IF EXISTS coaching_reviews;

-- Create the new coaching_reviews table with comment functionality
CREATE TABLE coaching_reviews (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    coaching_log_id INT UNSIGNED NOT NULL,
    reviewer_id INT UNSIGNED NOT NULL,
    parent_comment_id INT UNSIGNED NULL, -- For replies (NULL = top-level comment)
    comment_text TEXT NOT NULL,
    rating INT NULL, -- 1-10 rating (optional for replies)
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_coaching_log (coaching_log_id),
    KEY idx_reviewer (reviewer_id),
    KEY idx_parent (parent_comment_id),
    KEY idx_created (created_at),
    CONSTRAINT fk_reviews_log_id FOREIGN KEY (coaching_log_id) REFERENCES coaching_logs(id) ON DELETE CASCADE,
    CONSTRAINT fk_reviews_reviewer_id FOREIGN KEY (reviewer_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_reviews_parent_id FOREIGN KEY (parent_comment_id) REFERENCES coaching_reviews(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Add indexes for better performance
CREATE INDEX idx_reviews_thread ON coaching_reviews(coaching_log_id, parent_comment_id, created_at);
CREATE INDEX idx_reviews_rating ON coaching_reviews(coaching_log_id, rating);

-- Insert some sample data for testing (optional)
-- INSERT INTO coaching_reviews (coaching_log_id, reviewer_id, comment_text, rating) VALUES 
-- (1, 2, 'Great technique demonstration! The way you broke down the armbar was very clear.', 8),
-- (1, 3, 'I agree! The progression was well thought out.', NULL),
-- (1, 4, 'Maybe next time you could show the common mistakes students make.', 7);
