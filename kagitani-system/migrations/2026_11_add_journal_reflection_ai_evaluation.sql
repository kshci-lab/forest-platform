-- Stores the AI evaluation alongside each SRL Journal reflection snapshot.
ALTER TABLE `object_journal_reflections`
  ADD COLUMN `ai_evaluation` LONGTEXT NULL;
