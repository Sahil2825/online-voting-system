-- ============================================
-- ADD VOTING SLOTS FEATURE
-- Run this SQL in your MySQL database
-- ============================================

-- Add voting_slot column to votes_log table
ALTER TABLE `votes_log` 
ADD COLUMN IF NOT EXISTS `voting_slot` varchar(50) DEFAULT NULL COMMENT 'Voting session slot identifier (ending date)';

-- Add index for faster queries by slot
ALTER TABLE `votes_log` 
ADD INDEX IF NOT EXISTS `idx_voting_slot` (`voting_slot`);

-- Add current_voting_slot to settings table
ALTER TABLE `settings` 
ADD COLUMN IF NOT EXISTS `current_voting_slot` varchar(50) DEFAULT NULL COMMENT 'Current active voting slot identifier';

-- Update existing votes to have a default slot (for backward compatibility)
UPDATE `votes_log` 
SET `voting_slot` = 'initial_session' 
WHERE `voting_slot` IS NULL;

-- Set initial slot in settings if not exists
UPDATE `settings` 
SET `current_voting_slot` = 'initial_session' 
WHERE `current_voting_slot` IS NULL 
LIMIT 1;

-- ============================================
-- NOTES:
-- 1. voting_slot stores the ending date/time as identifier (e.g., '2026-01-08_17:30:00')
-- 2. When voting ends, all votes get assigned to that slot
-- 3. When voting resumes, a new slot is created for new votes
-- 4. This allows tracking votes by voting session/period
-- ============================================

