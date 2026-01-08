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

// Get active election
$active_election = getActiveElection();

// Fetch candidates with votes for the active election
$candidates = [];
$total_votes = 0;
$winner = null;

if ($active_election) {
    // Get election-specific results
    $election_results = getElectionResults($active_election['id']);
    
    // Build candidates array with election-specific vote counts
    foreach ($election_results as $result) {
        $candidates[] = [
            'id' => $result['candidate_id'],
            'name' => $result['candidate_name'],
            'photo' => null, // Will fetch separately
            'votes' => (int)$result['vote_count']
        ];
        $total_votes += (int)$result['vote_count'];
    }
    
    // Fetch photos for candidates
    if (!empty($candidates)) {
        $candidate_ids = array_column($candidates, 'id');
        $placeholders = implode(',', array_fill(0, count($candidate_ids), '?'));
        $stmt = $conn->prepare("SELECT id, photo FROM users WHERE id IN ($placeholders)");
        $stmt->bind_param(str_repeat('i', count($candidate_ids)), ...$candidate_ids);
        $stmt->execute();
        $photo_result = $stmt->get_result();
        
        $photos = [];
        while ($row = $photo_result->fetch_assoc()) {
            $photos[$row['id']] = $row['photo'];
        }
        
        // Add photos to candidates
        foreach ($candidates as &$candidate) {
            $candidate['photo'] = $photos[$candidate['id']] ?? null;
        }
        unset($candidate);
    }
    
    // Find winner
    if (!empty($candidates)) {
        $max_votes = max(array_column($candidates, 'votes'));
        foreach ($candidates as $c) {
            if ($c['votes'] == $max_votes && $max_votes > 0) {
                $winner = $c;
                break;
            }
        }
    }
} else {
    // No active election - show all candidates with 0 votes
    $candidates_result = $conn->query("
        SELECT id, name, photo 
        FROM users 
        WHERE role = 2 AND status = 'approved' 
        ORDER BY name ASC
    ");
    
    while ($candidate = $candidates_result->fetch_assoc()) {
        $candidates[] = [
            'id' => $candidate['id'],
            'name' => $candidate['name'],
            'photo' => $candidate['photo'],
            'votes' => 0
        ];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Voting Results - Online Voting System</title>
    <link rel="stylesheet" href="../styles.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>

<div class="dashboard-container">

    <div class="dashboard-header">
        <div>
            <h1>📊 Voting Results</h1>
            <p class="welcome-text">
                <?php if ($active_election): ?>
                    <?= htmlspecialchars($active_election['name']) ?> - Live election statistics
                <?php else: ?>
                    No active election
                <?php endif; ?>
            </p>
        </div>
        <a href="dashboard.php" class="btn btn-secondary" style="width: auto; padding: 10px 20px; margin: 0;">← Back to Dashboard</a>
    </div>

    <?php if (!$active_election): ?>
        <div style="background: #fef3c7; padding: 20px; border-radius: 12px; margin-bottom: 30px; border-left: 4px solid #f59e0b;">
            <h3 style="margin: 0 0 10px 0; color: #92400e;">⚠️ No Active Election</h3>
            <p style="margin: 0; color: #6b7280;">There is currently no active election. Results will be displayed here once an election is active.</p>
        </div>
    <?php else: ?>
    <!-- Summary Stats -->
    <div class="stats-grid" style="margin-bottom: 30px;">
        <div class="stat-card">
            <h3><?= $total_votes ?></h3>
            <p>Total Votes Cast</p>
        </div>
        <div class="stat-card">
            <h3><?= count($candidates) ?></h3>
            <p>Total Candidates</p>
        </div>
    </div>

    <?php if ($total_votes == 0 && !empty($candidates)): ?>
        <div style="background: #e0e7ff; padding: 20px; border-radius: 12px; margin-bottom: 30px; border-left: 4px solid #6366f1;">
            <h3 style="margin: 0 0 10px 0; color: #4338ca;">📊 No Votes Yet</h3>
            <p style="margin: 0; color: #6b7280;">No votes have been cast in this election yet. Results will appear here once voting begins.</p>
        </div>
    <?php endif; ?>

    <!-- Winner Highlight -->
    <?php if ($winner): ?>
    <div class="winner-card">
        <h2>🏆 Winner</h2>
        <div class="winner-info">
            <div class="winner-photo">
                <?php if (!empty($winner['photo'])): ?>
                    <img src="../uploads/<?= htmlspecialchars($winner['photo']) ?>" alt="<?= htmlspecialchars($winner['name']) ?>">
                <?php else: ?>
                    <div class="winner-initial"><?= strtoupper(substr($winner['name'], 0, 1)) ?></div>
                <?php endif; ?>
            </div>
            <div class="winner-details">
                <h3><?= htmlspecialchars($winner['name']) ?></h3>
                <p class="winner-votes"><?= $winner['votes'] ?> votes</p>
                <?php if ($total_votes > 0): ?>
                    <p class="winner-percentage"><?= number_format(($winner['votes'] / $total_votes) * 100, 2) ?>% of total votes</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Charts Section -->
    <div class="charts-container">
        <div class="chart-card">
            <h3>Vote Distribution (Pie Chart)</h3>
            <canvas id="pieChart"></canvas>
        </div>

        <div class="chart-card">
            <h3>Candidate Comparison (Bar Chart)</h3>
            <canvas id="barChart"></canvas>
        </div>
    </div>

    <!-- Candidates List -->
    <h2 style="margin: 40px 0 20px 0; color: #1f2937;">📋 All Candidates</h2>
    <div class="candidates-grid">
        <?php foreach ($candidates as $candidate): ?>
        <div class="candidate-card <?= ($winner && $candidate['id'] == $winner['id']) ? 'candidate-winner' : '' ?>">
            <div class="candidate-photo">
                <?php if (!empty($candidate['photo'])): ?>
                    <img src="../uploads/<?= htmlspecialchars($candidate['photo']) ?>" alt="<?= htmlspecialchars($candidate['name']) ?>">
                <?php else: ?>
                    <?= strtoupper(substr($candidate['name'], 0, 1)) ?>
                <?php endif; ?>
            </div>
            <h3><?= htmlspecialchars($candidate['name']) ?></h3>
            <p><strong><?= $candidate['votes'] ?></strong> votes</p>
            <?php if ($total_votes > 0): ?>
                <p style="color: #6b7280; font-size: 14px;"><?= number_format(($candidate['votes'] / $total_votes) * 100, 2) ?>%</p>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; // End of active election check ?>

</div>

<?php if ($active_election && !empty($candidates)): ?>
<script>
// Prepare chart data
const candidates = <?= json_encode(array_column($candidates, 'name')) ?>;
const votes = <?= json_encode(array_column($candidates, 'votes')) ?>;
const colors = [
    '#667eea', '#764ba2', '#f093fb', '#4facfe', 
    '#43e97b', '#fa709a', '#fee140', '#30cfd0'
];

// Only create charts if we have data
if (candidates.length > 0 && votes.length > 0) {
    // Pie Chart
    const pieCtx = document.getElementById('pieChart');
    if (pieCtx) {
        new Chart(pieCtx.getContext('2d'), {
            type: 'pie',
            data: {
                labels: candidates,
                datasets: [{
                    data: votes,
                    backgroundColor: colors.slice(0, candidates.length),
                    borderWidth: 2,
                    borderColor: '#fff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                plugins: {
                    legend: {
                        position: 'bottom'
                    }
                }
            }
        });
    }

    // Bar Chart
    const barCtx = document.getElementById('barChart');
    if (barCtx) {
        new Chart(barCtx.getContext('2d'), {
            type: 'bar',
            data: {
                labels: candidates,
                datasets: [{
                    label: 'Votes',
                    data: votes,
                    backgroundColor: colors.slice(0, candidates.length),
                    borderColor: colors.slice(0, candidates.length),
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            stepSize: 1
                        }
                    }
                },
                plugins: {
                    legend: {
                        display: false
                    }
                }
            }
        });
    }
}
</script>
<?php endif; ?>

</body>
</html>

