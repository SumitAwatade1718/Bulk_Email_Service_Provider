-- Create email_opens table for tracking email opens
-- Run this in phpMyAdmin in your 'sukdya' database

-- Create the email_opens table
CREATE TABLE IF NOT EXISTS `email_opens` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `email_log_id` int(11) NOT NULL,
  `recipient_email` varchar(255) NOT NULL,
  `opened_at` datetime NOT NULL,
  `last_opened_at` datetime DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `open_count` int(11) DEFAULT 1,
  `time_spent` decimal(10,2) DEFAULT 0.00,
  `device_type` varchar(50) DEFAULT NULL,
  `location` varchar(100) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_email_log_id` (`email_log_id`),
  KEY `idx_recipient_email` (`recipient_email`),
  KEY `idx_opened_at` (`opened_at`),
  KEY `idx_open_count` (`open_count`),
  CONSTRAINT `fk_email_opens_email_log` FOREIGN KEY (`email_log_id`) REFERENCES `email_log` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Add indexes for better performance
ALTER TABLE `email_opens` ADD INDEX `idx_last_opened_at` (`last_opened_at`);
ALTER TABLE `email_opens` ADD INDEX `idx_ip_address` (`ip_address`);

-- Show success message
SELECT 'email_opens table created successfully!' as message;
