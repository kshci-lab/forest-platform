CREATE TABLE IF NOT EXISTS `map_research_overviews` (
  `map_id` INT NOT NULL,
  `research_goal` TEXT NOT NULL,
  `research_background` TEXT NOT NULL,
  `research_content` TEXT NOT NULL,
  `created_at` DATETIME NOT NULL,
  `updated_at` DATETIME NOT NULL,
  PRIMARY KEY (`map_id`),
  KEY `idx_map_research_overviews_updated_at` (`updated_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
