<?php
session_start();

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit();
}

require_once '../api/connection.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    $user_id = (int)$_POST['user_id'];
    
    if (empty($user_id)) {
        $_SESSION['message'] = 'Invalid user ID!';
        $_SESSION['message_type'] = 'error';
        header("Location: dashboard.php");
        exit();
    }
    
    // Update user status to approved
    $stmt = $conn->prepare("UPDATE users SET status = 'approved' WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    
    if ($stmt->execute()) {
        $_SESSION['message'] = 'User approved successfully!';
        $_SESSION['message_type'] = 'success';
    } else {
        $_SESSION['message'] = 'Failed to approve user!';
        $_SESSION['message_type'] = 'error';
    }
    
    header("Location: dashboard.php");
    exit();
    
} else {
    header("Location: dashboard.php");
    exit();
}
?>