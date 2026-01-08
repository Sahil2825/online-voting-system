<?php
session_start();

// Redirect if already logged in as admin
if (isset($_SESSION['admin_id'])) {
    header("Location: dashboard.php");
    exit();
}

// Handle login
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    require_once '../api/connection.php';
    
    $username = sanitize($_POST['username']);
    $password = $_POST['password'];
    
    if (empty($username) || empty($password)) {
        $error = "All fields are required!";
    } else {
        // Query admin
        $stmt = $conn->prepare("SELECT * FROM admin WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            $error = "Invalid username or password!";
        } else {
            $admin = $result->fetch_assoc();
            
            // Verify password
            if (password_verify($password, $admin['password'])) {
                $_SESSION['admin_id'] = $admin['id'];
                $_SESSION['admin_username'] = $admin['username'];
                header("Location: dashboard.php");
                exit();
            } else {
                $error = "Invalid username or password!";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - Online Voting System</title>
    <link rel="stylesheet" href="../styles.css">
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>👨‍💼 Admin Panel</h1>
            <p>Secure Administrative Access</p>
        </div>

        <div class="form-section">
            <?php if (isset($error)): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>

            <form action="" method="POST">
                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" 
                           placeholder="Enter admin username" 
                           required>
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" 
                           placeholder="Enter admin password" 
                           required>
                </div>

                <button type="submit" class="btn btn-primary">Login as Admin</button>
            </form>

            <div class="link-text">
                <a href="../index.php">← Back to Voter Login</a>
            </div>

            <div class="link-text" style="margin-top: 30px; padding-top: 20px; border-top: 1px solid #e5e7eb;">
                <small style="color: #6b7280;">
                    Default credentials:<br>
                    <strong>Username:</strong> admin<br>
                    <strong>Password:</strong> admin123
                </small>
            </div>
        </div>
    </div>
</body>
</html>