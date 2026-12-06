ALTER TABLE `meeting_ai_logs`
  MODIFY COLUMN `original_xml` LONGTEXT NULL,
  ADD COLUMN `original_file` LONGBLOB NULL AFTER `original_xml`,
  ADD COLUMN `source_format` VARCHAR(10) NOT NULL DEFAULT 'xml' AFTER `source_filename`;
