CREATE TABLE IF NOT EXISTS `meeting_ai_logs` (
  `log_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `log_uuid` CHAR(36) NOT NULL,
  `user_id` VARCHAR(64) NOT NULL,
  `map_id` BIGINT NOT NULL,
  `meeting_name` VARCHAR(255) NOT NULL,
  `source_filename` VARCHAR(255) NOT NULL,
  `original_xml` LONGTEXT NOT NULL,
  `transcripts_json` LONGTEXT NOT NULL,
  `transcript_count` INT UNSIGNED NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL,
  PRIMARY KEY (`log_id`),
  UNIQUE KEY `uq_meeting_ai_logs_uuid` (`log_uuid`),
  KEY `idx_meeting_ai_logs_owner_map` (`user_id`, `map_id`, `created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
