-- ============================================
-- DATABASE UPDATES FOR SECURE VOTING SYSTEM
-- Run this SQL in your MySQL database
-- ============================================

-- Create votes_log table for audit trail
-- Note: Foreign keys removed for compatibility. Referential integrity maintained by application logic.
CREATE TABLE IF NOT EXISTS `votes_log` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `candidate_id` int(11) NOT NULL,
  `voted_at` datetime NOT NULL,
  `ip_address` varchar(45) NOT NULL,
  `user_agent` text NOT NULL,
  `video_proof` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `candidate_id` (`candidate_id`),
  KEY `voted_at` (`voted_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Create settings table for voting lock
CREATE TABLE IF NOT EXISTS `settings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `voting_status` enum('active','ended') NOT NULL DEFAULT 'active',
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Insert default settings (voting active)
INSERT INTO `settings` (`voting_status`) VALUES ('active')
ON DUPLICATE KEY UPDATE `voting_status` = 'active';

-- ============================================
-- NOTES:
-- 1. Make sure 'users' table exists before running this
-- 2. The votes_log table tracks all votes with IP, user-agent, and video proof
-- 3. The settings table controls voting lock/unlock
-- ============================================

