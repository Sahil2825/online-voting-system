<?php
session_start();
require_once 'connection.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    $mobile = sanitize($_POST['mobile']);
    $password = $_POST['password'];
    $role = (int)$_POST['role'];
    
    // Validate inputs
    if (empty($mobile) || empty($password) || empty($role)) {
        redirect('../index.php', 'All fields are required!', 'error');
    }
    
    // Validate mobile number format
    if (!preg_match('/^[0-9]{10}$/', $mobile)) {
        redirect('../index.php', 'Invalid mobile number format!', 'error');
    }
    
    // Query user
    $stmt = $conn->prepare("SELECT * FROM users WHERE mobile = ? AND role = ?");
    $stmt->bind_param("si", $mobile, $role);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        redirect('../index.php', 'Invalid credentials or role!', 'error');
    }
    
    $user = $result->fetch_assoc();
    
    // Verify password
    if (!password_verify($password, $user['password'])) {
        redirect('../index.php', 'Invalid password!', 'error');
    }
    
    // Check approval status
    if ($user['status'] !== 'approved') {
        if ($user['status'] === 'pending') {
            redirect('../index.php', 'Your account is pending admin approval. Please wait.', 'warning');
        } else {
            redirect('../index.php', 'Your account has been rejected. Contact admin.', 'error');
        }
    }
    
    // Regenerate session ID for security (prevent session fixation)
    session_regenerate_id(true);
    
    // Set session variables
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['user_name'] = $user['name'];
    $_SESSION['user_mobile'] = $user['mobile'];
    $_SESSION['user_role'] = $user['role'];
    $_SESSION['has_voted'] = $user['has_voted'];
    $_SESSION['last_activity'] = time(); // Track last activity for timeout
    
    // Redirect to dashboard
    redirect('../routes/dashboard.php', 'Welcome, ' . $user['name'] . '!', 'success');
    
} else {
    redirect('../index.php', 'Invalid request method!', 'error');
}
?>