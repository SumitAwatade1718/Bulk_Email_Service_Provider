-- Simple script to add missing columns to email_log table
-- Run this in your 'sukdya' database

-- Show current table structure first
DESCRIBE `email_log`;

-- Try to add missing columns (will fail if they already exist, which is fine)

-- Add retry_count column
ALTER TABLE `email_log` ADD COLUMN `retry_count` int(11) DEFAULT 0;

-- Add error_message column  
ALTER TABLE `email_log` ADD COLUMN `error_message` text;

-- Show final table structure
SELECT 'Columns added successfully!' as message;
DESCRIBE `email_log`;
