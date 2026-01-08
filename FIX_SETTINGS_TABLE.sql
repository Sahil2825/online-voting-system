-- ============================================
-- QUICK FIX: Create settings table
-- Run this in phpMyAdmin if you get voting_status error
-- ============================================

-- Create settings table if it doesn't exist
CREATE TABLE IF NOT EXISTS `settings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `voting_status` enum('active','ended') NOT NULL DEFAULT 'active',
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Insert default entry if table is empty
INSERT INTO `settings` (`voting_status`) 
SELECT 'active' 
WHERE NOT EXISTS (SELECT 1 FROM `settings`);

-- ============================================
-- After running this, try toggling voting again
-- ============================================

