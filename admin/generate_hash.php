<?php
session_start();

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit();
}

$generated_hash = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $password = $_POST['password'];
    if (!empty($password)) {
        $generated_hash = password_hash($password, PASSWORD_DEFAULT);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Password Hash Generator - Admin Panel</title>
    <link rel="stylesheet" href="../styles.css">
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🔐 Password Hash Generator</h1>
            <p>Generate secure password hashes</p>
        </div>

        <div class="form-section">
            <form action="" method="POST">
                <div class="form-group">
                    <label for="password">Enter Password</label>
                    <input type="text" id="password" name="password" 
                           placeholder="Enter password to hash" 
                           required>
                </div>

                <button type="submit" class="btn btn-primary">Generate Hash</button>
            </form>

            <?php if (!empty($generated_hash)): ?>
                <div class="alert alert-success" style="margin-top: 20px;">
                    <strong>Generated Hash:</strong><br>
                    <textarea readonly style="width: 100%; padding: 10px; border: 1px solid #10b981; border-radius: 6px; margin-top: 10px; font-family: monospace; font-size: 12px; resize: vertical; min-height: 80px;"><?php echo $generated_hash; ?></textarea>
                    <small style="display: block; margin-top: 10px; color: #059669;">
                        Copy this hash and use it in your database for secure password storage.
                    </small>
                </div>
            <?php endif; ?>

            <div class="link-text">
                <a href="dashboard.php">← Back to Dashboard</a>
            </div>

            <div class="alert alert-info" style="margin-top: 30px;">
                <strong>ℹ️ Usage:</strong><br>
                Use this tool to generate hashed passwords for direct database insertion. 
                The generated hash is secure and can be verified using password_verify() function.
            </div>
        </div>
    </div>
</body>
</html>