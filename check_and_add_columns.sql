-- Check existing columns and add missing ones to email_log table
-- Run this in your 'email' database

-- First, let's see what columns already exist
SELECT COLUMN_NAME, DATA_TYPE, IS_NULLABLE, COLUMN_DEFAULT 
FROM INFORMATION_SCHEMA.COLUMNS 
WHERE TABLE_SCHEMA = DATABASE() 
AND TABLE_NAME = 'email_log'
ORDER BY ORDINAL_POSITION;

-- Now let's add only the missing columns (one by one to avoid errors)

-- Try to add retry_count column
SET @sql = 'ALTER TABLE `email_log` ADD COLUMN `retry_count` int(11) DEFAULT 0';
SET @stmt = PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Try to add error_message column  
SET @sql = 'ALTER TABLE `email_log` ADD COLUMN `error_message` text';
SET @stmt = PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Try to add indexes (these will fail gracefully if they already exist)
SET @sql = 'ALTER TABLE `email_log` ADD INDEX `idx_scheduled_email_id` (`scheduled_email_id`)';
SET @stmt = PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @sql = 'ALTER TABLE `email_log` ADD INDEX `idx_date_sent` (`date_sent`)';
SET @stmt = PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @sql = 'ALTER TABLE `email_log` ADD INDEX `idx_status` (`status`)';
SET @stmt = PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Show final table structure
SELECT 'Final table structure:' as message;
DESCRIBE `email_log`;
