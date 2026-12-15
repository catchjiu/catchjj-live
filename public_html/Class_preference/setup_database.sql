-- Database setup for Class Preference App
-- This creates the table to store member class time preferences

-- First, check your users table structure:
-- Run: DESCRIBE users; or SHOW CREATE TABLE users;
-- Look at the id column type (INT or INT UNSIGNED)

-- Drop table if it exists (to avoid conflicts)
DROP TABLE IF EXISTS `class_preferences`;

-- Create the table without foreign key first
-- Note: user_id is INT UNSIGNED to match users.id which is int(10) unsigned
CREATE TABLE `class_preferences` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(10) UNSIGNED NOT NULL,
  `monday_time` varchar(10) DEFAULT NULL COMMENT '19:00 or 19:30',
  `tuesday_time` varchar(10) DEFAULT NULL COMMENT '19:00 or 19:30',
  `thursday_time` varchar(10) DEFAULT NULL COMMENT '19:00 or 19:30',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `user_id` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Add foreign key constraint separately (this allows better error handling)
-- If this fails, check that users.id exists and the data types match
ALTER TABLE `class_preferences` 
ADD CONSTRAINT `fk_class_preferences_user_id` 
FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

