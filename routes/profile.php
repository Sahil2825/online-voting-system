<?php
session_start();

// Check session timeout (15 minutes)
if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > 900)) {
    session_unset();
    session_destroy();
    header("Location: ../index.php?timeout=1");
    exit();
}
$_SESSION['last_activity'] = time();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../index.php");
    exit();
}

require_once '../api/connection.php';

$user_id = $_SESSION['user_id'];

// Fetch user profile data
$stmt = $conn->prepare("
    SELECT name, mobile, address, photo, has_voted, created_at 
    FROM users 
    WHERE id = ?
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$userData = $stmt->get_result()->fetch_assoc();

if (!$userData) {
    die("User data not found.");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - Online Voting System</title>
    <link rel="stylesheet" href="../styles.css">
</head>
<body>

<div class="dashboard-container">

    <div class="dashboard-header">
        <div>
            <h1>👤 My Profile</h1>
            <p class="welcome-text">Your account information</p>
        </div>
        <a href="dashboard.php" class="btn btn-secondary" style="width: auto; padding: 10px 20px; margin: 0;">← Back to Dashboard</a>
    </div>

    <div class="profile-container">
        <div class="profile-card">
            <div class="profile-photo-section">
                <?php 
                $photoValue = trim($userData['photo'] ?? '');
                if (!empty($photoValue)):
                    $photoPath = '../uploads/' . htmlspecialchars($photoValue);
                ?>
                    <img src="<?= $photoPath ?>" class="profile-photo" alt="Profile Photo" onerror="this.onerror=null; this.parentElement.innerHTML='<div class=\'no-photo\'><span style=\'font-size: 48px; display: block; margin-bottom: 10px;\'>📷</span>Profile Photo</div>';">
                <?php else: ?>
                    <div class="no-photo">
                        <span style="font-size: 48px; display: block; margin-bottom: 10px;">📷</span>
                        Profile Photo
                    </div>
                <?php endif; ?>
            </div>

            <div class="profile-info">
                <div class="info-row">
                    <span class="info-label">Name:</span>
                    <span class="info-value"><?= htmlspecialchars($userData['name']) ?></span>
                </div>

                <div class="info-row">
                    <span class="info-label">Mobile:</span>
                    <span class="info-value"><?= htmlspecialchars($userData['mobile']) ?></span>
                </div>

                <div class="info-row">
                    <span class="info-label">Address:</span>
                    <span class="info-value"><?= htmlspecialchars($userData['address'] ?? 'Not provided') ?></span>
                </div>

                <div class="info-row">
                    <span class="info-label">Voting Status:</span>
                    <span class="info-value status-<?= $userData['has_voted'] ? 'voted' : 'not-voted' ?>">
                        <?= $userData['has_voted'] ? '✓ Voted' : '○ Not Voted' ?>
                    </span>
                </div>

                <div class="info-row">
                    <span class="info-label">Registered:</span>
                    <span class="info-value"><?= date('F d, Y', strtotime($userData['created_at'])) ?></span>
                </div>
            </div>
        </div>
    </div>

</div>

</body>
</html>

