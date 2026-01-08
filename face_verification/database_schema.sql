-- ============================================
-- DATABASE SCHEMA FOR FACE VERIFICATION
-- Run this SQL in your MySQL database
-- ============================================

-- Table to store face encodings for each user
CREATE TABLE IF NOT EXISTS `face_encodings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `encoding` text NOT NULL COMMENT 'JSON string of 128-dimensional face encoding',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `user_id` (`user_id`),
  KEY `idx_user_id` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Stores face encodings for automatic verification';

-- Add verification columns to votes_log table
ALTER TABLE `votes_log` 
ADD COLUMN IF NOT EXISTS `face_verified` tinyint(1) DEFAULT 0 COMMENT '1 if face verified, 0 if not',
ADD COLUMN IF NOT EXISTS `verification_confidence` decimal(5,2) DEFAULT 0.00 COMMENT 'Face similarity percentage (0-100)',
ADD COLUMN IF NOT EXISTS `verification_distance` decimal(6,4) DEFAULT 1.0000 COMMENT 'Face distance (lower = more similar)',
ADD COLUMN IF NOT EXISTS `verification_message` text DEFAULT NULL COMMENT 'Verification result message';

-- Add index for faster queries
ALTER TABLE `votes_log` ADD INDEX IF NOT EXISTS `idx_face_verified` (`face_verified`);

-- ============================================
-- NOTES:
-- 1. face_encodings table stores 128-dimensional face vectors as JSON
-- 2. Each user has one encoding (updated if re-registered)
-- 3. votes_log now tracks verification status for each vote
-- 4. verification_confidence: Higher = more similar (0-100%)
-- 5. verification_distance: Lower = more similar (0.0-1.0)
-- ============================================

