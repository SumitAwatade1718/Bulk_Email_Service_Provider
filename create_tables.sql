-- Create the required tables for email scheduling system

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
  `dedupe_key` varchar(64) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_dedupe_key` (`dedupe_key`),
  KEY `idx_status_scheduled_time` (`status`, `scheduled_time`),
  KEY `idx_scheduled_time` (`scheduled_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Table for email logs
CREATE TABLE IF NOT EXISTS `email_log` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `scheduled_email_id` int(11) DEFAULT NULL,
  `email` varchar(255) NOT NULL,
  `date_sent` datetime NOT NULL,
  `status` enum('sent','failed') NOT NULL DEFAULT 'sent',
  `retry_count` int(11) DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_scheduled_email_id` (`scheduled_email_id`),
  KEY `idx_email` (`email`),
  KEY `idx_date_sent` (`date_sent`),
  CONSTRAINT `fk_email_log_scheduled_email` FOREIGN KEY (`scheduled_email_id`) REFERENCES `scheduled_emails` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Update existing email_log table if it exists (compatible with older MySQL versions)
-- First check if columns exist, then add them if they don't
SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
     WHERE TABLE_SCHEMA = DATABASE() 
     AND TABLE_NAME = 'email_log' 
     AND COLUMN_NAME = 'scheduled_email_id') = 0,
    'ALTER TABLE `email_log` ADD COLUMN `scheduled_email_id` int(11) DEFAULT NULL AFTER `id`',
    'SELECT "Column scheduled_email_id already exists"'
));
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
     WHERE TABLE_SCHEMA = DATABASE() 
     AND TABLE_NAME = 'email_log' 
     AND COLUMN_NAME = 'status') = 0,
    'ALTER TABLE `email_log` ADD COLUMN `status` enum("sent","failed") NOT NULL DEFAULT "sent" AFTER `date_sent`',
    'SELECT "Column status already exists"'
));
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
     WHERE TABLE_SCHEMA = DATABASE() 
     AND TABLE_NAME = 'email_log' 
     AND COLUMN_NAME = 'retry_count') = 0,
    'ALTER TABLE `email_log` ADD COLUMN `retry_count` int(11) DEFAULT 0 AFTER `status`',
    'SELECT "Column retry_count already exists"'
));
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
