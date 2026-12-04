-- Stores the AI hint suggestions the learner marked as used, separately from
-- the editable reflection text and journal lesson content.
ALTER TABLE `object_reflection_records`
  ADD COLUMN `used_suggestions` LONGTEXT NULL;

ALTER TABLE `object_journal_reflections`
  ADD COLUMN `used_suggestions` LONGTEXT NULL;
