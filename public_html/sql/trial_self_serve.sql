-- Self-serve free trial signup / booking.
-- Idempotent: prefer cron/migrate_trial_self_serve.php (CLI), which skips
-- columns that already exist. This file documents the intended schema.
-- PHP (Asia/Taipei) supplies all dates/times; do not use SQL NOW()/CURDATE()
-- in application code.

-- users.phone_number (member signup required phone)
ALTER TABLE users
    ADD COLUMN phone_number VARCHAR(32) NULL AFTER email;

-- trial_members: password login + signup fields
ALTER TABLE trial_members
    ADD COLUMN password_hash VARCHAR(255) NULL AFTER email,
    ADD COLUMN dob DATE NULL AFTER age,
    ADD COLUMN gender VARCHAR(16) NULL AFTER dob,
    ADD COLUMN belt_color VARCHAR(50) NULL DEFAULT 'White' AFTER gender,
    ADD COLUMN address TEXT NULL AFTER line_id,
    ADD COLUMN chinese_name VARCHAR(100) NULL AFTER address,
    ADD COLUMN waiver_acceptance TINYINT(1) NOT NULL DEFAULT 0 AFTER chinese_name,
    ADD COLUMN profile_picture_url VARCHAR(255) NULL AFTER waiver_acceptance;

-- trial_bookings: email timestamps + cancel token
ALTER TABLE trial_bookings
    ADD COLUMN cancel_token VARCHAR(64) NULL AFTER notes,
    ADD COLUMN confirmation_sent_at DATETIME NULL AFTER cancel_token,
    ADD COLUMN reminder_sent_at DATETIME NULL AFTER confirmation_sent_at,
    ADD COLUMN followup_sent_at DATETIME NULL AFTER reminder_sent_at,
    ADD COLUMN cancelled_at DATETIME NULL AFTER followup_sent_at;

-- Optional unique index on cancel_token (safe even with NULLs)
ALTER TABLE trial_bookings
    ADD UNIQUE INDEX uq_trial_bookings_cancel_token (cancel_token);
