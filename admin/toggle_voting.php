<?php
session_start();

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit();
}

require_once '../api/connection.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Get current status (with error handling if table doesn't exist)
    $current_status = 'active';
    
    try {
        $settings_query = $conn->query("SELECT voting_status FROM settings LIMIT 1");
        if ($settings_query && $settings_query->num_rows > 0) {
            $settings = $settings_query->fetch_assoc();
            $current_status = $settings['voting_status'];
        } else {
            // Table exists but is empty, create default entry
            $conn->query("INSERT INTO settings (voting_status) VALUES ('active')");
        }
    } catch (Exception $e) {
        // Table doesn't exist - create it first
        $create_table = "CREATE TABLE IF NOT EXISTS `settings` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `voting_status` enum('active','ended') NOT NULL DEFAULT 'active',
            `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
        
        if ($conn->query($create_table)) {
            // Check if entry already exists before inserting
            $check_query = $conn->query("SELECT COUNT(*) as count FROM settings");
            $check_result = $check_query->fetch_assoc();
            
            if ($check_result['count'] == 0) {
                $conn->query("INSERT INTO settings (voting_status) VALUES ('active')");
            }
            $current_status = 'active';
        } else {
            $_SESSION['message'] = 'Error creating settings table: ' . $conn->error . '. Please run database_updates.sql manually!';
            $_SESSION['message_type'] = 'error';
            header("Location: dashboard.php");
            exit();
        }
    }
    
    // Toggle status
    $new_status = ($current_status == 'active') ? 'ended' : 'active';
    
    // Handle voting slots
    if ($new_status == 'ended') {
        // Ending voting: Create slot for current session and assign all votes without slot
        $slot_identifier = date('Y-m-d_H-i-s'); // Format: 2026-01-08_17-30-00
        
        // Get current slot from settings
        $current_slot_query = $conn->query("SELECT current_voting_slot FROM settings LIMIT 1");
        $current_slot = null;
        if ($current_slot_query && $current_slot_query->num_rows > 0) {
            $slot_data = $current_slot_query->fetch_assoc();
            $current_slot = $slot_data['current_voting_slot'];
        }
        
        // Assign all votes without a slot (or with current slot) to the ending slot
        if ($current_slot) {
            // Update votes with current slot to the ending slot
            $update_votes = $conn->prepare("UPDATE votes_log SET voting_slot = ? WHERE voting_slot = ? OR voting_slot IS NULL");
            $update_votes->bind_param("ss", $slot_identifier, $current_slot);
        } else {
            // Update all votes without slot to the ending slot
            $update_votes = $conn->prepare("UPDATE votes_log SET voting_slot = ? WHERE voting_slot IS NULL");
            $update_votes->bind_param("s", $slot_identifier);
        }
        $update_votes->execute();
        
        // Update settings with voting status and clear current slot (voting is ended)
        $update_stmt = $conn->prepare("UPDATE settings SET voting_status = ?, current_voting_slot = NULL");
        $update_stmt->bind_param("s", $new_status);
        
        if ($update_stmt->execute()) {
            $_SESSION['message'] = 'Voting ended successfully! All votes have been assigned to slot: ' . $slot_identifier;
            $_SESSION['message_type'] = 'success';
        } else {
            $_SESSION['message'] = 'Failed to update voting status!';
            $_SESSION['message_type'] = 'error';
        }
    } else {
        // Resuming voting: Create new slot for new voting session
        $new_slot_identifier = date('Y-m-d_H-i-s'); // Format: 2026-01-08_17-30-00
        
        // Reset has_voted for all voters so they can vote in the new session
        // This allows users to vote again in the new voting session
        $reset_votes = $conn->prepare("UPDATE users SET has_voted = 0 WHERE role = 1");
        $reset_votes->execute();
        
        // Also reset candidate vote counts for the new session (optional - comment out if you want cumulative votes)
        // $reset_candidate_votes = $conn->prepare("UPDATE users SET votes = 0 WHERE role = 2");
        // $reset_candidate_votes->execute();
        
        // Update settings with voting status and new slot
        $update_stmt = $conn->prepare("UPDATE settings SET voting_status = ?, current_voting_slot = ?");
        $update_stmt->bind_param("ss", $new_status, $new_slot_identifier);
        
        if ($update_stmt->execute()) {
            $_SESSION['message'] = 'Voting resumed successfully! New voting session started: ' . $new_slot_identifier . '. All voters can now vote again.';
            $_SESSION['message_type'] = 'success';
        } else {
            $_SESSION['message'] = 'Failed to update voting status!';
            $_SESSION['message_type'] = 'error';
        }
    }
    
    header("Location: dashboard.php");
    exit();
} else {
    header("Location: dashboard.php");
    exit();
}
?>

