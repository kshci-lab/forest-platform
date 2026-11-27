-- Adds optional Gibbs reflection emotion data to journal reflection records.
-- Run once against the Kagiya system database before using the emotion field.
ALTER TABLE `object_journal_reflections`
  ADD COLUMN `emotion` LONGTEXT NULL;

ALTER TABLE `object_reflection_records`
  ADD COLUMN `emotion` LONGTEXT NULL;

ALTER TABLE `object_reflection_records`
  ADD COLUMN `ai_evaluation` LONGTEXT NULL;
