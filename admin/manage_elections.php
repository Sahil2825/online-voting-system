<?php
/**
 * ============================================
 * ELECTION MANAGEMENT API
 * Handles create, start, end elections
 * ============================================
 */
session_start();

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit();
}

require_once '../api/connection.php';
require_once '../api/election_helper.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'] ?? '';
    
    switch ($action) {
        case 'create':
            $name = trim($_POST['name'] ?? '');
            $start_date = $_POST['start_date'] ?? '';
            
            if (empty($name) || empty($start_date)) {
                echo json_encode(['success' => false, 'message' => 'Election name and start date are required!']);
                exit();
            }
            
            $result = createElection($name, $start_date);
            echo json_encode($result);
            break;
            
        case 'start':
            $election_id = (int)($_POST['election_id'] ?? 0);
            
            if ($election_id <= 0) {
                echo json_encode(['success' => false, 'message' => 'Invalid election ID!']);
                exit();
            }
            
            $result = startElection($election_id);
            echo json_encode($result);
            break;
            
        case 'end':
            $election_id = (int)($_POST['election_id'] ?? 0);
            
            if ($election_id <= 0) {
                echo json_encode(['success' => false, 'message' => 'Invalid election ID!']);
                exit();
            }
            
            $result = endElection($election_id);
            echo json_encode($result);
            break;
            
        default:
            echo json_encode(['success' => false, 'message' => 'Invalid action!']);
            break;
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method!']);
}
?>

