-- Add missing columns to existing email_log table
-- Run this in your 'email' database

-- Add scheduled_email_id column (if it doesn't exist)
ALTER TABLE `email_log` ADD COLUMN `scheduled_email_id` int(11) DEFAULT NULL;

-- Add retry_count column (if it doesn't exist)
ALTER TABLE `email_log` ADD COLUMN `retry_count` int(11) DEFAULT 0;

-- Add error_message column (if it doesn't exist)
ALTER TABLE `email_log` ADD COLUMN `error_message` text;

-- Add indexes for better performance (if they don't exist)
ALTER TABLE `email_log` ADD INDEX `idx_scheduled_email_id` (`scheduled_email_id`);
ALTER TABLE `email_log` ADD INDEX `idx_date_sent` (`date_sent`);
ALTER TABLE `email_log` ADD INDEX `idx_status` (`status`);

-- Show success message
SELECT 'Columns added successfully to email_log table!' as message;
