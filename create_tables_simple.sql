-- Simple Email Scheduling Tables (Compatible with older MySQL versions)
-- Run this in your existing 'email' database

-- Table for scheduled emails
CREATE TABLE IF NOT EXISTS `scheduled_emails` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `subject` varchar(255) NOT NULL,
  `body` longtext NOT NULL,
  `attachment_path` varchar(500) DEFAULT NULL,
  `recipients` longtext NOT NULL,
  `scheduled_time` datetime NOT NULL,
  `status` enum('pending','processing','sent','failed','partial') NOT NULL DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `processing_started_at` datetime DEFAULT NULL,
  `processed_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_status_scheduled_time` (`status`, `scheduled_time`),
  KEY `idx_scheduled_time` (`scheduled_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Table for email logs (if it doesn't exist)
CREATE TABLE IF NOT EXISTS `email_log` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `scheduled_email_id` int(11) DEFAULT NULL,
  `recipient_email` varchar(255) NOT NULL,
  `subject` varchar(255) NOT NULL,
  `date_sent` datetime NOT NULL,
  `status` enum('sent','failed') NOT NULL DEFAULT 'sent',
  `retry_count` int(11) DEFAULT 0,
  `error_message` text DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_scheduled_email_id` (`scheduled_email_id`),
  KEY `idx_date_sent` (`date_sent`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Add columns to existing email_log table if they don't exist
-- This is a safer approach for older MySQL versions

-- Check and add scheduled_email_id column
SELECT COUNT(*) INTO @col_exists 
FROM INFORMATION_SCHEMA.COLUMNS 
WHERE TABLE_SCHEMA = DATABASE() 
AND TABLE_NAME = 'email_log' 
AND COLUMN_NAME = 'scheduled_email_id';

SET @sql = IF(@col_exists = 0, 
    'ALTER TABLE `email_log` ADD COLUMN `scheduled_email_id` int(11) DEFAULT NULL AFTER `id`',
    'SELECT "Column scheduled_email_id already exists"'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Check and add status column
SELECT COUNT(*) INTO @col_exists 
FROM INFORMATION_SCHEMA.COLUMNS 
WHERE TABLE_SCHEMA = DATABASE() 
AND TABLE_NAME = 'email_log' 
AND COLUMN_NAME = 'status';

SET @sql = IF(@col_exists = 0, 
    'ALTER TABLE `email_log` ADD COLUMN `status` enum("sent","failed") NOT NULL DEFAULT "sent" AFTER `date_sent`',
    'SELECT "Column status already exists"'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Check and add retry_count column
SELECT COUNT(*) INTO @col_exists 
FROM INFORMATION_SCHEMA.COLUMNS 
WHERE TABLE_SCHEMA = DATABASE() 
AND TABLE_NAME = 'email_log' 
AND COLUMN_NAME = 'retry_count';

SET @sql = IF(@col_exists = 0, 
    'ALTER TABLE `email_log` ADD COLUMN `retry_count` int(11) DEFAULT 0 AFTER `status`',
    'SELECT "Column retry_count already exists"'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Check and add error_message column
SELECT COUNT(*) INTO @col_exists 
FROM INFORMATION_SCHEMA.COLUMNS 
WHERE TABLE_SCHEMA = DATABASE() 
AND TABLE_NAME = 'email_log' 
AND COLUMN_NAME = 'error_message';

SET @sql = IF(@col_exists = 0, 
    'ALTER TABLE `email_log` ADD COLUMN `error_message` text DEFAULT NULL AFTER `retry_count`',
    'SELECT "Column error_message already exists"'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Show success message
SELECT 'Tables created/updated successfully!' as message;
