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
require_once '../api/election_helper.php';

$user_id   = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'];
$user_role = $_SESSION['user_role'];

// Get active election
$active_election = getActiveElection();
$has_voted_in_election = false;
$voting_enabled = false;

if ($active_election) {
    $voting_enabled = true;
    $has_voted_in_election = hasUserVotedInElection($user_id, $active_election['id']);
    // Update session
    $_SESSION['has_voted'] = $has_voted_in_election ? 1 : 0;
    $_SESSION['active_election_id'] = $active_election['id'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Online Voting System</title>
    <link rel="stylesheet" href="../styles.css">
</head>
<body>

<div class="dashboard-container">

    <div class="dashboard-header">
        <div>
            <h1>🗳️ Voting Dashboard</h1>
            <p class="welcome-text">
                Welcome, <strong><?= htmlspecialchars($user_name) ?></strong> (Voter)
            </p>
        </div>
        <a href="../logout.php" class="logout-btn">Logout</a>
    </div>

    <?php if (isset($_SESSION['message'])): ?>
        <div class="alert alert-<?= $_SESSION['message_type'] ?>">
            <?php 
            echo $_SESSION['message']; 
            unset($_SESSION['message']);
            unset($_SESSION['message_type']);
            ?>
        </div>
    <?php endif; ?>

    <!-- Welcome Banner -->
    <div class="welcome-banner">
        Welcome, <?= htmlspecialchars($user_name) ?>!
    </div>

    <!-- Active Election Info -->
    <?php if ($active_election): ?>
        <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 20px; border-radius: 12px; margin-bottom: 30px; box-shadow: 0 4px 12px rgba(102, 126, 234, 0.3);">
            <h2 style="margin: 0 0 10px 0; font-size: 24px;">🗳️ <?= htmlspecialchars($active_election['name']) ?></h2>
            <p style="margin: 0; opacity: 0.9;">
                <?php if ($has_voted_in_election): ?>
                    ✅ You have voted in this election
                <?php else: ?>
                    ⏳ Voting is active - Cast your vote now!
                <?php endif; ?>
            </p>
            <small style="opacity: 0.8;">
                Started: <?= date('M d, Y H:i', strtotime($active_election['start_date'])) ?>
            </small>
        </div>
    <?php else: ?>
        <div style="background: #fef3c7; padding: 20px; border-radius: 12px; margin-bottom: 30px; border-left: 4px solid #f59e0b;">
            <h3 style="margin: 0 0 10px 0; color: #92400e;">⚠️ No Active Election</h3>
            <p style="margin: 0; color: #6b7280;">There is currently no active election. Please wait for an election to start.</p>
        </div>
    <?php endif; ?>

    <!-- Overview Cards -->
    <div class="overview-cards">
        <a href="vote.php" class="overview-card <?= (!$voting_enabled || $has_voted_in_election) ? 'card-disabled' : '' ?>">
            <div class="card-icon">🗳️</div>
            <h3>Vote</h3>
            <p><?= $has_voted_in_election ? 'You have already voted in this election' : ($voting_enabled ? 'Cast your vote now' : 'No active election') ?></p>
        </a>

        <a href="profile.php" class="overview-card">
            <div class="card-icon">👤</div>
            <h3>My Profile</h3>
            <p>View your profile details and voting status</p>
        </a>

        <a href="results.php" class="overview-card">
            <div class="card-icon">📊</div>
            <h3>Voting Results</h3>
            <p>See live election results and statistics</p>
        </a>
    </div>

</div>

</body>
</html>
