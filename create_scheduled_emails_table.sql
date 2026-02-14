-- Create scheduled_emails table in sukdya database
-- Run this in phpMyAdmin in your 'sukdya' database

-- Create the scheduled_emails table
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
  `dedupe_key` varchar(64) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_dedupe_key` (`dedupe_key`)
);

-- Add indexes for better performance
ALTER TABLE `scheduled_emails` ADD INDEX `idx_status` (`status`);
ALTER TABLE `scheduled_emails` ADD INDEX `idx_scheduled_time` (`scheduled_time`);

-- Show success message
SELECT 'scheduled_emails table created successfully!' as message;
