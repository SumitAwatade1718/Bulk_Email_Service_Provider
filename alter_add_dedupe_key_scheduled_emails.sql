-- Add dedupe_key to scheduled_emails if not present (safe to run multiple times)
SET @col_exists = (
  SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'scheduled_emails'
    AND COLUMN_NAME = 'dedupe_key'
);

SET @ddl = IF(@col_exists = 0,
  'ALTER TABLE `scheduled_emails` ADD COLUMN `dedupe_key` varchar(64) DEFAULT NULL, ADD UNIQUE KEY `uniq_dedupe_key` (`dedupe_key`)',
  'SELECT "dedupe_key already exists"');

PREPARE stmt FROM @ddl;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Optional: backfill dedupe_key for existing rows to enable merge behavior
-- WARNING: This computes a hash from subject|body|recipients|scheduled_time; adjust if needed
UPDATE `scheduled_emails`
SET `dedupe_key` = SHA2(CONCAT_WS('|', `subject`, `body`, `recipients`, DATE_FORMAT(`scheduled_time`, '%Y-%m-%d %H:%i:%s')), 256)
WHERE `dedupe_key` IS NULL;


