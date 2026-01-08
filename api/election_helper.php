<?php
/**
 * ============================================
 * ELECTION HELPER FUNCTIONS
 * Election-based voting system helper
 * ============================================
 */

require_once 'connection.php';

/**
 * Get the currently active election
 * 
 * @return array|null Active election data or null if no active election
 */
function getActiveElection() {
    global $conn;
    
    try {
        $query = "SELECT * FROM elections WHERE status = 'active' ORDER BY start_date DESC LIMIT 1";
        $result = $conn->query($query);
        
        if ($result && $result->num_rows > 0) {
            return $result->fetch_assoc();
        }
    } catch (Exception $e) {
        // Table might not exist yet
        return null;
    }
    
    return null;
}

/**
 * Check if user has voted in a specific election
 * 
 * @param int $user_id User ID
 * @param int $election_id Election ID
 * @return bool True if user has voted, false otherwise
 */
function hasUserVotedInElection($user_id, $election_id) {
    global $conn;
    
    try {
        $stmt = $conn->prepare("SELECT id FROM votes_log WHERE user_id = ? AND election_id = ? LIMIT 1");
        $stmt->bind_param("ii", $user_id, $election_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        return $result->num_rows > 0;
    } catch (Exception $e) {
        // Table might not exist yet
        return false;
    }
}

/**
 * Get election by ID
 * 
 * @param int $election_id Election ID
 * @return array|null Election data or null
 */
function getElectionById($election_id) {
    global $conn;
    
    try {
        $stmt = $conn->prepare("SELECT * FROM elections WHERE id = ?");
        $stmt->bind_param("i", $election_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result && $result->num_rows > 0) {
            return $result->fetch_assoc();
        }
    } catch (Exception $e) {
        return null;
    }
    
    return null;
}

/**
 * Get all elections
 * 
 * @param string $status Optional: filter by status (upcoming, active, ended)
 * @return array List of elections
 */
function getAllElections($status = null) {
    global $conn;
    
    $elections = [];
    
    try {
        if ($status) {
            $stmt = $conn->prepare("SELECT * FROM elections WHERE status = ? ORDER BY start_date DESC");
            $stmt->bind_param("s", $status);
            $stmt->execute();
            $result = $stmt->get_result();
        } else {
            $result = $conn->query("SELECT * FROM elections ORDER BY start_date DESC");
        }
        
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $elections[] = $row;
            }
        }
    } catch (Exception $e) {
        // Table might not exist yet
    }
    
    return $elections;
}

/**
 * Create a new election
 * 
 * @param string $name Election name
 * @param string $start_date Start date (Y-m-d H:i:s format)
 * @return array Result with success status and election_id
 */
function createElection($name, $start_date) {
    global $conn;
    
    try {
        $stmt = $conn->prepare("INSERT INTO elections (name, start_date, status) VALUES (?, ?, 'upcoming')");
        $stmt->bind_param("ss", $name, $start_date);
        
        if ($stmt->execute()) {
            return [
                'success' => true,
                'election_id' => $conn->insert_id,
                'message' => 'Election created successfully'
            ];
        } else {
            return [
                'success' => false,
                'message' => 'Failed to create election: ' . $conn->error
            ];
        }
    } catch (Exception $e) {
        return [
            'success' => false,
            'message' => 'Error creating election: ' . $e->getMessage()
        ];
    }
}

/**
 * Start an election (set status to active)
 * Only one election can be active at a time
 * 
 * @param int $election_id Election ID
 * @return array Result with success status
 */
function startElection($election_id) {
    global $conn;
    
    try {
        // Begin transaction
        $conn->begin_transaction();
        
        // First, end all other active elections
        $end_stmt = $conn->prepare("UPDATE elections SET status = 'ended', end_date = NOW() WHERE status = 'active'");
        $end_stmt->execute();
        
        // Start the selected election
        $start_stmt = $conn->prepare("UPDATE elections SET status = 'active', start_date = NOW() WHERE id = ?");
        $start_stmt->bind_param("i", $election_id);
        $start_stmt->execute();
        
        // Update settings to track active election
        try {
            $settings_stmt = $conn->prepare("UPDATE settings SET active_election_id = ?");
            $settings_stmt->bind_param("i", $election_id);
            $settings_stmt->execute();
        } catch (Exception $e) {
            // Column might not exist, continue
        }
        
        // Commit transaction
        $conn->commit();
        
        return [
            'success' => true,
            'message' => 'Election started successfully'
        ];
    } catch (Exception $e) {
        $conn->rollback();
        return [
            'success' => false,
            'message' => 'Error starting election: ' . $e->getMessage()
        ];
    }
}

/**
 * End an election (set status to ended)
 * 
 * @param int $election_id Election ID
 * @return array Result with success status
 */
function endElection($election_id) {
    global $conn;
    
    try {
        $stmt = $conn->prepare("UPDATE elections SET status = 'ended', end_date = NOW() WHERE id = ?");
        $stmt->bind_param("i", $election_id);
        
        if ($stmt->execute()) {
            // Clear active election from settings
            try {
                $settings_stmt = $conn->prepare("UPDATE settings SET active_election_id = NULL");
                $settings_stmt->execute();
            } catch (Exception $e) {
                // Column might not exist, continue
            }
            
            return [
                'success' => true,
                'message' => 'Election ended successfully'
            ];
        } else {
            return [
                'success' => false,
                'message' => 'Failed to end election: ' . $conn->error
            ];
        }
    } catch (Exception $e) {
        return [
            'success' => false,
            'message' => 'Error ending election: ' . $e->getMessage()
        ];
    }
}

/**
 * Get election results (vote counts per candidate)
 * 
 * @param int $election_id Election ID
 * @return array Results with candidate vote counts
 */
function getElectionResults($election_id) {
    global $conn;
    
    $results = [];
    
    try {
        $query = "
            SELECT 
                c.id as candidate_id,
                c.name as candidate_name,
                COUNT(vl.id) as vote_count
            FROM users c
            LEFT JOIN votes_log vl ON c.id = vl.candidate_id AND vl.election_id = ?
            WHERE c.role = 2 AND c.status = 'approved'
            GROUP BY c.id, c.name
            ORDER BY vote_count DESC, c.name ASC
        ";
        
        $stmt = $conn->prepare($query);
        $stmt->bind_param("i", $election_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        while ($row = $result->fetch_assoc()) {
            $results[] = $row;
        }
    } catch (Exception $e) {
        // Error getting results
    }
    
    return $results;
}

?>

