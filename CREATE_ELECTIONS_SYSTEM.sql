-- ============================================
-- ELECTION-BASED VOTING SYSTEM
-- Run this SQL in your MySQL database (phpMyAdmin)
-- ============================================

-- 1. Create elections table
CREATE TABLE IF NOT EXISTS `elections` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL COMMENT 'Election name (e.g., Lok Sabha Election 2025)',
  `start_date` datetime NOT NULL COMMENT 'Election start date/time',
  `end_date` datetime DEFAULT NULL COMMENT 'Election end date/time (NULL if ongoing)',
  `status` enum('upcoming','active','ended') NOT NULL DEFAULT 'upcoming' COMMENT 'Election status',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_status` (`status`),
  KEY `idx_start_date` (`start_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Elections table for election-based voting system';

-- 2. Add election_id to votes_log table
ALTER TABLE `votes_log` 
ADD COLUMN IF NOT EXISTS `election_id` int(11) DEFAULT NULL COMMENT 'Foreign key to elections table';

-- Add index for faster queries
ALTER TABLE `votes_log` 
ADD INDEX IF NOT EXISTS `idx_election_id` (`election_id`);

-- Add composite index for user + election check
ALTER TABLE `votes_log` 
ADD INDEX IF NOT EXISTS `idx_user_election` (`user_id`, `election_id`);

-- 3. Create default election for existing votes (migration)
-- This assigns all existing votes to a default election
INSERT INTO `elections` (`name`, `start_date`, `end_date`, `status`) 
SELECT 
    'Default Election (Migrated)' as name,
    MIN(voted_at) as start_date,
    MAX(voted_at) as end_date,
    'ended' as status
FROM `votes_log`
WHERE EXISTS (SELECT 1 FROM `votes_log` LIMIT 1)
AND NOT EXISTS (SELECT 1 FROM `elections` LIMIT 1);

-- Update existing votes_log entries to reference the default election
UPDATE `votes_log` 
SET `election_id` = (SELECT id FROM `elections` ORDER BY id ASC LIMIT 1)
WHERE `election_id` IS NULL 
AND EXISTS (SELECT 1 FROM `elections` LIMIT 1);

-- 4. Update settings table to track current active election
ALTER TABLE `settings` 
ADD COLUMN IF NOT EXISTS `active_election_id` int(11) DEFAULT NULL COMMENT 'Currently active election ID';

-- ============================================
-- NOTES:
-- 1. Only ONE election can be active at a time (enforced by application logic)
-- 2. Users can vote ONCE per election
-- 3. Old election data remains untouched
-- 4. Results are calculated per election
-- ============================================

