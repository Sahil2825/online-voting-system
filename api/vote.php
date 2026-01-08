<?php
session_start();
require_once 'connection.php';

// Set JSON response header
header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Please login first!']);
    exit();
}

// Check session timeout
if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > 900)) {
    session_unset();
    session_destroy();
    echo json_encode(['success' => false, 'message' => 'Session expired. Please login again.']);
    exit();
}
$_SESSION['last_activity'] = time();

// Check if user is a voter
if ($_SESSION['user_role'] != 1) {
    echo json_encode(['success' => false, 'message' => 'Only voters can cast votes!']);
    exit();
}

// Check if there's an active election
require_once 'election_helper.php';
$active_election = getActiveElection();

if (!$active_election) {
    echo json_encode(['success' => false, 'message' => 'No active election. Please wait for an election to start.']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    $candidate_id = (int)$_POST['candidate_id'];
    $voter_id = $_SESSION['user_id'];
    
    // Get IP address and user agent for audit
    $ip_address = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';
    
    // Validate candidate ID
    if (empty($candidate_id)) {
        echo json_encode(['success' => false, 'message' => 'Invalid candidate selection!']);
        exit();
    }
    
    // Verify candidate exists and is approved
    $check_stmt = $conn->prepare("SELECT id FROM users WHERE id = ? AND role = 2 AND status = 'approved'");
    $check_stmt->bind_param("i", $candidate_id);
    $check_stmt->execute();
    
    if ($check_stmt->get_result()->num_rows === 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid candidate!']);
        exit();
    }
    
    // ELECTION-BASED VOTING CHECK
    // Check if user has already voted in this election
    $election_id = $active_election['id'];
    
    if (hasUserVotedInElection($voter_id, $election_id)) {
        echo json_encode(['success' => false, 'message' => 'You have already voted in this election (' . htmlspecialchars($active_election['name']) . ')!']);
        exit();
    }
    
    // Handle video upload
    $videoFilename = NULL;
    $videoPath = NULL;
    
    if (isset($_FILES['video']) && $_FILES['video']['error'] == 0) {
        $uploadDir = '../uploads/videos/';
        
        // Create videos directory if it doesn't exist
        if (!file_exists($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
        
        // Validate file type (video/webm, video/mp4, etc.)
        $allowedTypes = ['video/webm', 'video/mp4', 'video/quicktime', 'video/x-msvideo'];
        $fileType = $_FILES['video']['type'];
        $maxSize = 10 * 1024 * 1024; // 10MB max
        
        // Check file size
        if ($_FILES['video']['size'] > $maxSize) {
            echo json_encode(['success' => false, 'message' => 'Video file too large! Maximum 10MB allowed.']);
            exit();
        }
        
        // Determine extension based on mime type
        $extension = 'webm';
        if (strpos($fileType, 'mp4') !== false) $extension = 'mp4';
        elseif (strpos($fileType, 'quicktime') !== false) $extension = 'mov';
        elseif (strpos($fileType, 'x-msvideo') !== false) $extension = 'avi';
        
        // Create unique filename
        $filename = 'vote_' . $voter_id . '_' . time() . '.' . $extension;
        $targetPath = $uploadDir . $filename;
        
        // Move uploaded file
        if (move_uploaded_file($_FILES['video']['tmp_name'], $targetPath)) {
            $videoFilename = $filename;
            $videoPath = realpath($targetPath); // Get absolute path for Flask API
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to upload video!']);
            exit();
        }
    } else {
        // Video is required
        echo json_encode(['success' => false, 'message' => 'Video recording is required for voting!']);
        exit();
    }
    
    // ============================================
    // AUTOMATIC FACE VERIFICATION
    // ============================================
    require_once 'face_verification.php';
    
    // Verify face in video against registered face encoding
    $face_verified = false;
    $verification_confidence = 0.0;
    $verification_distance = 1.0;
    $verification_message = 'Face verification not performed';
    
    if ($videoPath && file_exists($videoPath)) {
        $verification_result = verifyFaceInVideo($voter_id, $videoPath);
        
        $face_verified = $verification_result['verified'] ?? false;
        $verification_confidence = $verification_result['confidence'] ?? 0.0;
        $verification_distance = $verification_result['distance'] ?? 1.0;
        $verification_message = $verification_result['message'] ?? 'Face verification failed';
        
        // REJECT VOTE IF FACE DOES NOT MATCH OR CONFIDENCE IS BELOW 60%
        // Require at least 60% confidence - balanced for security and appearance changes
        // This allows for natural changes (hairstyle, facial hair, weight, etc.) while still rejecting different faces
        $min_confidence_required = 60.0;
        if (!$face_verified || $verification_confidence < $min_confidence_required) {
            // Delete uploaded video
            if (file_exists($targetPath)) {
                unlink($targetPath);
            }
            
            $rejection_reason = !$face_verified 
                ? 'Face verification failed! ' . $verification_message 
                : 'Face verification confidence too low (' . number_format($verification_confidence, 2) . '%). Minimum 60% required.';
            
            echo json_encode([
                'success' => false, 
                'message' => $rejection_reason . ' Your vote has been rejected for security reasons.',
                'verification_failed' => true,
                'confidence' => $verification_confidence
            ]);
            exit();
        }
    } else {
        // If Flask API is not available, reject vote for security
        echo json_encode([
            'success' => false, 
            'message' => 'Face verification service unavailable. Vote rejected for security.',
            'verification_failed' => true
        ]);
        exit();
    }
    
    // If no slot exists yet (shouldn't happen if toggle_voting.php worked, but handle it)
    if (!$current_voting_slot) {
        $current_voting_slot = date('Y-m-d_H-i-s');
        try {
            // Try to update settings with current slot
            $update_slot_stmt = $conn->prepare("UPDATE settings SET current_voting_slot = ?");
            $update_slot_stmt->bind_param("s", $current_voting_slot);
            $update_slot_stmt->execute();
        } catch (Exception $e) {
            // Column might not exist yet, continue without updating
        }
    }
    
    // Start transaction for data consistency
    $conn->begin_transaction();
    
    try {
        // Increment candidate votes (for backward compatibility with existing UI)
        $vote_stmt = $conn->prepare("UPDATE users SET votes = votes + 1 WHERE id = ?");
        $vote_stmt->bind_param("i", $candidate_id);
        $vote_stmt->execute();
        
        // Note: We don't update has_voted anymore - election-based checks handle this
        // has_voted is kept for backward compatibility but not used for blocking
        
        // Insert into audit log with face verification results and election_id
        $log_stmt = $conn->prepare("
            INSERT INTO votes_log (user_id, candidate_id, voted_at, ip_address, user_agent, video_proof, face_verified, verification_confidence, verification_distance, verification_message, election_id) 
            VALUES (?, ?, NOW(), ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        // Convert boolean to integer for database
        $face_verified_int = $face_verified ? 1 : 0;
        $log_stmt->bind_param("iisssidssi", $voter_id, $candidate_id, $ip_address, $user_agent, $videoFilename, $face_verified_int, $verification_confidence, $verification_distance, $verification_message, $election_id);
        $log_stmt->execute();
        
        // Commit transaction
        $conn->commit();
        
        // Update session (for UI display)
        $_SESSION['has_voted'] = 1;
        $_SESSION['last_activity'] = time();
        $_SESSION['voted_election_id'] = $election_id; // Track which election user voted in
        
        echo json_encode(['success' => true, 'message' => 'Your vote has been recorded successfully in ' . htmlspecialchars($active_election['name']) . '! Thank you for voting.']);
        
    } catch (Exception $e) {
        // Rollback on error
        $conn->rollback();
        
        // Delete uploaded video if transaction failed
        if ($videoFilename && file_exists('../uploads/videos/' . $videoFilename)) {
            unlink('../uploads/videos/' . $videoFilename);
        }
        
        echo json_encode(['success' => false, 'message' => 'Failed to record vote: ' . $e->getMessage()]);
    }
    
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method!']);
}
?>