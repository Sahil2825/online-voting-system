<?php
session_start();

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    header("Location: routes/dashboard.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Online Voting System</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🗳️ Online Voting System</h1>
            <p>Secure & Transparent Elections</p>
        </div>

        <div class="form-section">
            <?php if (isset($_SESSION['message'])): ?>
                <div class="alert alert-<?php echo $_SESSION['message_type']; ?>">
                    <?php 
                    echo $_SESSION['message']; 
                    unset($_SESSION['message']);
                    unset($_SESSION['message_type']);
                    ?>
                </div>
            <?php endif; ?>
            
            <?php if (isset($_GET['timeout'])): ?>
                <div class="alert alert-warning">
                    Your session has expired due to inactivity. Please login again.
                </div>
            <?php endif; ?>

            <form action="api/login.php" method="POST">
                <div class="form-group">
                    <label for="mobile">Mobile Number</label>
                    <input type="tel" id="mobile" name="mobile" 
                           placeholder="Enter your mobile number" 
                           pattern="[0-9]{10}" 
                           required>
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" 
                           placeholder="Enter your password" 
                           required>
                </div>

                <div class="form-group">
                    <label for="role">Login As</label>
                    <select id="role" name="role" required>
                        <option value="">Select Role</option>
                        <option value="1">Voter</option>
                        <option value="2">Candidate</option>
                    </select>
                </div>

                <button type="submit" class="btn btn-primary">Login</button>
            </form>

            <div class="link-text">
                New user? <a href="routes/register.php">Register here</a>
            </div>

            <div class="link-text">
                <a href="admin/admin_login.php">Admin Login</a>
            </div>
        </div>
    </div>
</body>
</html>