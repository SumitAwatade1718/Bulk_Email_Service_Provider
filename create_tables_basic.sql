-- Basic Email Scheduling Tables (Maximum Compatibility)
-- Run this in your existing 'sukdya' database

-- Table for scheduled emails
CREATE TABLE IF NOT EXISTS `scheduled_emails` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `subject` varchar(255) NOT NULL,
  `body` longtext NOT NULL,
  `attachment_path` varchar(500) DEFAULT NULL,
  `recipients` longtext NOT NULL,
  `scheduled_time` datetime NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `processing_started_at` datetime DEFAULT NULL,
  `processed_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
);

-- Table for email logs (if it doesn't exist)
CREATE TABLE IF NOT EXISTS `email_log` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `recipient_email` varchar(255) NOT NULL,
  `subject` varchar(255) NOT NULL,
  `date_sent` datetime NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'sent',
  PRIMARY KEY (`id`)
);

-- Add new columns to email_log table (one by one to avoid errors)
-- These commands will fail gracefully if columns already exist

-- Add scheduled_email_id column
ALTER TABLE `email_log` ADD COLUMN `scheduled_email_id` int(11) DEFAULT NULL;

-- Add retry_count column  
ALTER TABLE `email_log` ADD COLUMN `retry_count` int(11) DEFAULT 0;

-- Add error_message column
ALTER TABLE `email_log` ADD COLUMN `error_message` text;

-- Add indexes for better performance
ALTER TABLE `scheduled_emails` ADD INDEX `idx_status` (`status`);
ALTER TABLE `scheduled_emails` ADD INDEX `idx_scheduled_time` (`scheduled_time`);
ALTER TABLE `email_log` ADD INDEX `idx_date_sent` (`date_sent`);
ALTER TABLE `email_log` ADD INDEX `idx_status` (`status`);
