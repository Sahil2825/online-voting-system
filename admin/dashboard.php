<?php
session_start();

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit();
}

require_once '../api/connection.php';
require_once '../api/election_helper.php';

// Get statistics
$pending_query = "SELECT COUNT(*) as count FROM users WHERE status = 'pending'";
$approved_query = "SELECT COUNT(*) as count FROM users WHERE status = 'approved'";
$rejected_query = "SELECT COUNT(*) as count FROM users WHERE status = 'rejected'";
$total_votes_query = "SELECT SUM(votes) as total FROM users WHERE role = 2";

$pending_count = $conn->query($pending_query)->fetch_assoc()['count'];
$approved_count = $conn->query($approved_query)->fetch_assoc()['count'];
$rejected_count = $conn->query($rejected_query)->fetch_assoc()['count'];
$total_votes = $conn->query($total_votes_query)->fetch_assoc()['total'] ?? 0;

// Get active election
$active_election = getActiveElection();
$all_elections = getAllElections();

// Get selected election (from URL parameter or active election)
$selected_election_id = isset($_GET['election_id']) ? (int)$_GET['election_id'] : null;
$selected_election = null;

if ($selected_election_id) {
    $selected_election = getElectionById($selected_election_id);
}

// If no election selected, use active election
if (!$selected_election && $active_election) {
    $selected_election = $active_election;
    $selected_election_id = $active_election['id'];
}

// Get election results for selected election
$election_results = [];
$winner = null;
if ($selected_election) {
    $election_results = getElectionResults($selected_election_id);
    if (!empty($election_results)) {
        $max_votes = max(array_column($election_results, 'vote_count'));
        foreach ($election_results as $result) {
            if ($result['vote_count'] == $max_votes && $max_votes > 0) {
                $winner = $result;
                break;
            }
        }
    }
}

// For backward compatibility - get all candidates
$candidates_query = "SELECT id, name, votes FROM users WHERE role = 2 AND status = 'approved' ORDER BY votes DESC";
$candidates_result = $conn->query($candidates_query);
$candidates = [];
while ($c = $candidates_result->fetch_assoc()) {
    $candidates[] = $c;
}

// Get all voting slots
$voting_slots = [];
try {
    $slots_query = "SELECT DISTINCT voting_slot, COUNT(*) as vote_count, 
                    MIN(voted_at) as session_start, MAX(voted_at) as session_end
                    FROM votes_log 
                    WHERE voting_slot IS NOT NULL 
                    GROUP BY voting_slot 
                    ORDER BY session_end DESC";
    $slots_result = $conn->query($slots_query);
    if ($slots_result) {
        while ($slot = $slots_result->fetch_assoc()) {
            $voting_slots[] = $slot;
        }
    }
} catch (Exception $e) {
    // Column doesn't exist yet
}

// Get selected slot from GET parameter
$selected_slot = $_GET['slot'] ?? null;

// Get audit log - with error handling if table doesn't exist
$audit_result = null;
$all_audit_data = [];
try {
    $audit_query = "SELECT vl.*, u.name as voter_name, c.name as candidate_name 
                    FROM votes_log vl 
                    LEFT JOIN users u ON vl.user_id = u.id 
                    LEFT JOIN users c ON vl.candidate_id = c.id";
    
    // Filter by slot if selected
    if ($selected_slot) {
        $audit_query .= " WHERE vl.voting_slot = '" . $conn->real_escape_string($selected_slot) . "'";
    }
    
    $audit_query .= " ORDER BY vl.voted_at DESC";
    
    // If no slot selected, limit to 50. If slot selected, show all in that slot
    if (!$selected_slot) {
        $audit_query .= " LIMIT 50";
    }
    
    $audit_result = $conn->query($audit_query);
    if ($audit_result) {
        while ($row = $audit_result->fetch_assoc()) {
            $all_audit_data[] = $row;
        }
    } else {
        $audit_result = null; // Table doesn't exist
    }
} catch (Exception $e) {
    // Table doesn't exist yet
    $audit_result = null;
}

// Get face verification statistics
$verified_count = 0;
$failed_count = 0;
try {
    $verified_query = "SELECT COUNT(*) as count FROM votes_log WHERE face_verified = 1";
    $failed_query = "SELECT COUNT(*) as count FROM votes_log WHERE face_verified = 0";
    $verified_result = $conn->query($verified_query);
    $failed_result = $conn->query($failed_query);
    if ($verified_result) {
        $verified_count = $verified_result->fetch_assoc()['count'] ?? 0;
    }
    if ($failed_result) {
        $failed_count = $failed_result->fetch_assoc()['count'] ?? 0;
    }
} catch (Exception $e) {
    // Columns don't exist yet
}

// Get all users with pending status
$users_query = "SELECT * FROM users WHERE status = 'pending' ORDER BY created_at DESC";
$users_result = $conn->query($users_query);

// Get all users for full list
$all_users_query = "SELECT * FROM users ORDER BY created_at DESC";
$all_users_result = $conn->query($all_users_query);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Online Voting System</title>
    <link rel="stylesheet" href="../styles.css">
</head>
<body>
    <div class="dashboard-container">
        <div class="dashboard-header">
            <div>
                <h1>👨‍💼 Admin Dashboard</h1>
                <p class="welcome-text">Welcome, <strong><?php echo htmlspecialchars($_SESSION['admin_username']); ?></strong></p>
            </div>
            <a href="logout.php" class="logout-btn">Logout</a>
        </div>

        <?php if (isset($_SESSION['message'])): ?>
            <div class="alert alert-<?php echo $_SESSION['message_type']; ?>">
                <?php 
                echo $_SESSION['message']; 
                unset($_SESSION['message']);
                unset($_SESSION['message_type']);
                ?>
            </div>
        <?php endif; ?>

        <!-- Election Management -->
        <div style="background: white; padding: 20px; border-radius: 12px; margin-bottom: 30px; box-shadow: 0 2px 8px rgba(0,0,0,0.1);">
            <h2 style="margin: 0 0 20px 0; color: #1f2937;">🗳️ Election Management</h2>
            
            <!-- Active Election Display -->
            <?php if ($active_election): ?>
                <div style="background: #d1fae5; padding: 15px; border-radius: 8px; margin-bottom: 15px; border-left: 4px solid #10b981;">
                    <div style="display: flex; justify-content: space-between; align-items: center;">
                        <div>
                            <strong style="color: #059669;">✅ Active Election:</strong>
                            <span style="color: #1f2937; font-size: 18px; margin-left: 10px;"><?= htmlspecialchars($active_election['name']) ?></span>
                            <br>
                            <small style="color: #6b7280;">
                                Started: <?= date('M d, Y H:i', strtotime($active_election['start_date'])) ?>
                            </small>
                        </div>
                        <button onclick="endElection(<?= $active_election['id'] ?>)" class="btn-sm btn-reject">
                            End Election
                        </button>
                    </div>
                </div>
            <?php else: ?>
                <div style="background: #fef3c7; padding: 15px; border-radius: 8px; margin-bottom: 15px; border-left: 4px solid #f59e0b;">
                    <strong style="color: #92400e;">⚠️ No Active Election</strong>
                    <p style="color: #6b7280; margin: 5px 0 0 0;">Create and start an election to enable voting.</p>
                </div>
            <?php endif; ?>
            
            <!-- Create New Election -->
            <div style="margin-top: 20px;">
                <h3 style="margin: 0 0 15px 0; color: #1f2937; font-size: 16px;">Create New Election</h3>
                <form id="createElectionForm" style="display: grid; grid-template-columns: 2fr 1fr auto; gap: 10px;">
                    <input type="text" id="electionName" placeholder="Election Name (e.g., Lok Sabha Election 2025)" required 
                           style="padding: 10px; border: 1px solid #d1d5db; border-radius: 8px;">
                    <input type="datetime-local" id="electionStartDate" required 
                           style="padding: 10px; border: 1px solid #d1d5db; border-radius: 8px;">
                    <button type="submit" class="btn-sm btn-approve">Create Election</button>
                </form>
            </div>
            
            <!-- All Elections List -->
            <?php if (!empty($all_elections)): ?>
                <div style="margin-top: 25px;">
                    <h3 style="margin: 0 0 15px 0; color: #1f2937; font-size: 16px;">All Elections</h3>
                    <div style="max-height: 300px; overflow-y: auto;">
                        <table style="width: 100%; border-collapse: collapse;">
                            <thead>
                                <tr style="background: #f3f4f6;">
                                    <th style="padding: 10px; text-align: left; border-bottom: 2px solid #e5e7eb;">Name</th>
                                    <th style="padding: 10px; text-align: left; border-bottom: 2px solid #e5e7eb;">Status</th>
                                    <th style="padding: 10px; text-align: left; border-bottom: 2px solid #e5e7eb;">Start Date</th>
                                    <th style="padding: 10px; text-align: left; border-bottom: 2px solid #e5e7eb;">End Date</th>
                                    <th style="padding: 10px; text-align: center; border-bottom: 2px solid #e5e7eb;">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($all_elections as $election): ?>
                                    <tr style="border-bottom: 1px solid #e5e7eb;">
                                        <td style="padding: 10px;"><?= htmlspecialchars($election['name']) ?></td>
                                        <td style="padding: 10px;">
                                            <?php
                                            $status_colors = [
                                                'upcoming' => '#f59e0b',
                                                'active' => '#10b981',
                                                'ended' => '#6b7280'
                                            ];
                                            $status_color = $status_colors[$election['status']] ?? '#6b7280';
                                            ?>
                                            <span style="color: <?= $status_color ?>; font-weight: 600;">
                                                <?= ucfirst($election['status']) ?>
                                            </span>
                                        </td>
                                        <td style="padding: 10px; color: #6b7280;">
                                            <?= date('M d, Y H:i', strtotime($election['start_date'])) ?>
                                        </td>
                                        <td style="padding: 10px; color: #6b7280;">
                                            <?= $election['end_date'] ? date('M d, Y H:i', strtotime($election['end_date'])) : '-' ?>
                                        </td>
                                        <td style="padding: 10px; text-align: center;">
                                            <?php if ($election['status'] == 'upcoming'): ?>
                                                <button onclick="startElection(<?= $election['id'] ?>)" class="btn-sm btn-approve" style="margin-right: 5px;">
                                                    Start
                                                </button>
                                            <?php elseif ($election['status'] == 'active'): ?>
                                                <button onclick="endElection(<?= $election['id'] ?>)" class="btn-sm btn-reject">
                                                    End
                                                </button>
                                            <?php else: ?>
                                                <a href="dashboard.php?election_id=<?= $election['id'] ?>" class="btn-sm" style="background: #667eea; color: white; text-decoration: none; padding: 5px 15px; border-radius: 5px;">
                                                    View Results
                                                </a>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php endif; ?>
        </div>
        
        <script>
        function createElection() {
            const name = document.getElementById('electionName').value;
            const startDate = document.getElementById('electionStartDate').value;
            
            if (!name || !startDate) {
                alert('Please fill in all fields!');
                return;
            }
            
            const formData = new FormData();
            formData.append('action', 'create');
            formData.append('name', name);
            formData.append('start_date', startDate.replace('T', ' ') + ':00');
            
            fetch('manage_elections.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Election created successfully!');
                    location.reload();
                } else {
                    alert('Error: ' + data.message);
                }
            })
            .catch(error => {
                alert('Error creating election: ' + error);
            });
        }
        
        function startElection(electionId) {
            if (!confirm('Start this election? This will end any currently active election.')) {
                return;
            }
            
            const formData = new FormData();
            formData.append('action', 'start');
            formData.append('election_id', electionId);
            
            fetch('manage_elections.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Election started successfully!');
                    location.reload();
                } else {
                    alert('Error: ' + data.message);
                }
            })
            .catch(error => {
                alert('Error starting election: ' + error);
            });
        }
        
        function endElection(electionId) {
            if (!confirm('End this election? Users will no longer be able to vote.')) {
                return;
            }
            
            const formData = new FormData();
            formData.append('action', 'end');
            formData.append('election_id', electionId);
            
            fetch('manage_elections.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Election ended successfully!');
                    location.reload();
                } else {
                    alert('Error: ' + data.message);
                }
            })
            .catch(error => {
                alert('Error ending election: ' + error);
            });
        }
        
        document.getElementById('createElectionForm').addEventListener('submit', function(e) {
            e.preventDefault();
            createElection();
        });
        </script>

        <!-- Statistics Cards -->
        <div class="stats-grid">
            <div class="stat-card">
                <h3><?php echo $pending_count; ?></h3>
                <p>Pending Approvals</p>
            </div>
            <div class="stat-card">
                <h3><?php echo $approved_count; ?></h3>
                <p>Approved Users</p>
            </div>
            <div class="stat-card">
                <h3><?php echo $rejected_count; ?></h3>
                <p>Rejected Users</p>
            </div>
            <div class="stat-card">
                <h3><?php echo $total_votes; ?></h3>
                <p>Total Votes Cast</p>
            </div>
        </div>

        <!-- Face Verification Statistics -->
        <?php if ($verified_count > 0 || $failed_count > 0): ?>
        <div style="background: white; padding: 20px; border-radius: 12px; margin-bottom: 30px; box-shadow: 0 2px 8px rgba(0,0,0,0.1);">
            <h2 style="margin: 0 0 15px 0; color: #1f2937;">🔐 Face Verification Statistics</h2>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px;">
                <div style="background: #d1fae5; padding: 15px; border-radius: 8px; border-left: 4px solid #10b981;">
                    <div style="font-size: 24px; font-weight: 700; color: #059669;"><?= $verified_count ?></div>
                    <div style="color: #065f46; font-size: 14px;">Verified Votes</div>
                </div>
                <div style="background: #fee2e2; padding: 15px; border-radius: 8px; border-left: 4px solid #ef4444;">
                    <div style="font-size: 24px; font-weight: 700; color: #dc2626;"><?= $failed_count ?></div>
                    <div style="color: #991b1b; font-size: 14px;">Rejected (Face Mismatch)</div>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Voting Results Section -->
        <h2 style="margin: 40px 0 20px 0; color: #1f2937;">📊 Election Results</h2>
        
        <!-- Election Selector -->
        <?php if (!empty($all_elections)): ?>
            <div style="background: white; padding: 15px; border-radius: 8px; margin-bottom: 20px; box-shadow: 0 2px 8px rgba(0,0,0,0.1);">
                <label style="font-weight: 600; margin-right: 10px;">View Results for:</label>
                <select id="electionSelector" onchange="window.location.href='dashboard.php?election_id=' + this.value" style="padding: 8px 15px; border: 1px solid #d1d5db; border-radius: 5px; font-size: 14px;">
                    <option value="">-- Select Election --</option>
                    <?php foreach ($all_elections as $election): ?>
                        <option value="<?= $election['id'] ?>" <?= ($selected_election_id == $election['id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($election['name']) ?> (<?= ucfirst($election['status']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        <?php endif; ?>
        
        <?php if ($selected_election): ?>
            <div style="background: #f3f4f6; padding: 15px; border-radius: 8px; margin-bottom: 20px;">
                <strong>Election:</strong> <?= htmlspecialchars($selected_election['name']) ?>
                <br>
                <small style="color: #6b7280;">
                    Status: <?= ucfirst($selected_election['status']) ?> | 
                    Start: <?= date('M d, Y H:i', strtotime($selected_election['start_date'])) ?>
                    <?php if ($selected_election['end_date']): ?>
                        | End: <?= date('M d, Y H:i', strtotime($selected_election['end_date'])) ?>
                    <?php endif; ?>
                </small>
            </div>
            
            <?php if ($winner): ?>
                <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 30px; border-radius: 12px; margin-bottom: 20px; text-align: center;">
                    <h3 style="margin: 0 0 15px 0;">🏆 Winner: <?= htmlspecialchars($winner['candidate_name']) ?></h3>
                    <p style="margin: 0; font-size: 18px;"><strong><?= $winner['vote_count'] ?></strong> votes</p>
                </div>
            <?php endif; ?>
            
            <?php if (!empty($election_results)): ?>
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>Rank</th>
                                <th>Candidate</th>
                                <th>Votes</th>
                                <th>Percentage</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $total_votes = array_sum(array_column($election_results, 'vote_count'));
                            $rank = 1;
                            foreach ($election_results as $result): 
                                $percentage = $total_votes > 0 ? ($result['vote_count'] / $total_votes) * 100 : 0;
                            ?>
                                <tr>
                                    <td><?= $rank++ ?></td>
                                    <td><?= htmlspecialchars($result['candidate_name']) ?></td>
                                    <td><strong><?= $result['vote_count'] ?></strong></td>
                                    <td><?= number_format($percentage, 2) ?>%</td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="alert alert-info">No votes recorded for this election yet.</div>
            <?php endif; ?>
        <?php else: ?>
            <div class="alert alert-info">Please select an election to view results.</div>
        <?php endif; ?>

        <!-- Audit Log -->
        <h2 style="margin: 40px 0 20px 0; color: #1f2937;">📋 Vote Audit Log</h2>
        
        <!-- Voting Slots Filter -->
        <?php if (!empty($voting_slots)): ?>
            <div style="background: white; padding: 20px; border-radius: 12px; margin-bottom: 20px; box-shadow: 0 2px 8px rgba(0,0,0,0.1);">
                <h3 style="margin: 0 0 15px 0; color: #1f2937; font-size: 18px;">🗂️ Voting Sessions</h3>
                <div style="display: flex; flex-wrap: wrap; gap: 10px;">
                    <a href="dashboard.php" 
                       style="padding: 8px 16px; background: <?= !$selected_slot ? '#667eea' : '#e5e7eb' ?>; color: <?= !$selected_slot ? 'white' : '#374151' ?>; border-radius: 8px; text-decoration: none; font-weight: 600; font-size: 14px;">
                        All Votes
                    </a>
                    <?php foreach ($voting_slots as $slot): 
                        // Format slot display nicely
                        $slot_parts = explode('_', $slot['voting_slot']);
                        if (count($slot_parts) >= 2) {
                            $date_part = $slot_parts[0];
                            $time_part = str_replace('-', ':', $slot_parts[1]);
                            $timestamp = strtotime($date_part . ' ' . $time_part);
                            $slot_display = $timestamp ? date('M d, Y H:i', $timestamp) : $slot['voting_slot'];
                        } else {
                            $slot_display = str_replace('_', ' ', $slot['voting_slot']);
                        }
                        $is_selected = $selected_slot === $slot['voting_slot'];
                    ?>
                        <a href="dashboard.php?slot=<?= urlencode($slot['voting_slot']) ?>" 
                           style="padding: 8px 16px; background: <?= $is_selected ? '#667eea' : '#e5e7eb' ?>; color: <?= $is_selected ? 'white' : '#374151' ?>; border-radius: 8px; text-decoration: none; font-weight: 600; font-size: 14px;"
                           title="Session ended: <?= htmlspecialchars($slot_display) ?>, Total votes: <?= $slot['vote_count'] ?>">
                            <?= htmlspecialchars($slot_display) ?> (<?= $slot['vote_count'] ?> votes)
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($all_audit_data)): ?>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Voter</th>
                            <th>Candidate</th>
                            <th>Voted At</th>
                            <th>Face Verification</th>
                            <th>Confidence</th>
                            <th>IP Address</th>
                            <th>Video Proof</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $current_slot_group = null;
                        foreach ($all_audit_data as $log): 
                            $face_verified = isset($log['face_verified']) ? (bool)$log['face_verified'] : null;
                            $confidence = isset($log['verification_confidence']) ? floatval($log['verification_confidence']) : null;
                            $verification_message = $log['verification_message'] ?? null;
                            
                            // Group by slot if showing all votes
                            if (!$selected_slot && isset($log['voting_slot']) && $log['voting_slot'] !== $current_slot_group):
                                $current_slot_group = $log['voting_slot'];
                                // Format slot display: Convert "2026-01-08_17-30-00" to "Jan 08, 2026 17:30:00"
                                $slot_parts = explode('_', $current_slot_group);
                                if (count($slot_parts) >= 2) {
                                    $date_part = $slot_parts[0];
                                    $time_part = str_replace('-', ':', $slot_parts[1]);
                                    $timestamp = strtotime($date_part . ' ' . $time_part);
                                    $slot_display = $timestamp ? date('M d, Y H:i:s', $timestamp) : $current_slot_group;
                                } else {
                                    $slot_display = str_replace('_', ' ', $current_slot_group);
                                }
                        ?>
                            <tr style="background: #f3f4f6;">
                                <td colspan="8" style="padding: 15px; font-weight: 700; color: #667eea; font-size: 16px; border-top: 3px solid #667eea;">
                                    📅 Voting Session Ended: <?= htmlspecialchars($slot_display) ?>
                                </td>
                            </tr>
                        <?php endif; ?>
                            <tr>
                                <td><?= $log['id'] ?></td>
                                <td><?= htmlspecialchars($log['voter_name'] ?? 'Unknown') ?></td>
                                <td><?= htmlspecialchars($log['candidate_name'] ?? 'Unknown') ?></td>
                                <td><?= date('M d, Y H:i:s', strtotime($log['voted_at'])) ?></td>
                                <td>
                                    <?php if ($face_verified !== null): ?>
                                        <?php if ($face_verified): ?>
                                            <span class="badge badge-approved" style="background: #d1fae5; color: #059669; padding: 5px 12px; border-radius: 12px; font-size: 12px; font-weight: 600;">
                                                ✓ Verified
                                            </span>
                                        <?php else: ?>
                                            <span class="badge badge-rejected" style="background: #fee2e2; color: #dc2626; padding: 5px 12px; border-radius: 12px; font-size: 12px; font-weight: 600;">
                                                ✗ Failed
                                            </span>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span style="color: #9ca3af;">N/A</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($confidence !== null): ?>
                                        <span style="font-weight: 600; color: <?= $face_verified ? '#059669' : '#dc2626' ?>">
                                            <?= number_format($confidence, 2) ?>%
                                        </span>
                                        <?php if ($verification_message): ?>
                                            <br><small style="color: #6b7280; font-size: 11px;" title="<?= htmlspecialchars($verification_message) ?>">
                                                <?= htmlspecialchars(substr($verification_message, 0, 30)) ?>...
                                            </small>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span style="color: #9ca3af;">N/A</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= htmlspecialchars($log['ip_address']) ?></td>
                                <td>
                                    <?php if ($log['video_proof']): ?>
                                        <a href="../uploads/videos/<?= htmlspecialchars($log['video_proof']) ?>" target="_blank" style="color: #667eea;">View Video</a>
                                    <?php else: ?>
                                        <span style="color: #9ca3af;">N/A</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php elseif ($audit_result === null): ?>
            <div class="alert alert-warning">
                ⚠️ Audit log table not found. Please run <code>database_updates.sql</code> to create the <code>votes_log</code> table.
            </div>
        <?php else: ?>
            <div class="alert alert-info">
                No votes recorded yet.
            </div>
        <?php endif; ?>

        <!-- Pending Approvals -->
        <h2 style="margin: 30px 0 20px 0; color: #1f2937;">⏳ Pending Approvals</h2>
        
        <?php if ($users_result->num_rows > 0): ?>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Mobile</th>
                            <th>Role</th>
                            <th>Registered</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($user = $users_result->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo $user['id']; ?></td>
                                <td><strong><?php echo htmlspecialchars($user['name']); ?></strong></td>
                                <td><?php echo htmlspecialchars($user['mobile']); ?></td>
                                <td>
                                    <span class="badge <?php echo $user['role'] == 1 ? 'badge-approved' : 'badge-pending'; ?>">
                                        <?php echo $user['role'] == 1 ? 'Voter' : 'Candidate'; ?>
                                    </span>
                                </td>
                                <td><?php echo date('M d, Y', strtotime($user['created_at'])); ?></td>
                                <td>
                                    <div class="action-buttons">
                                        <form action="approve.php" method="POST" style="display: inline;">
                                            <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                            <button type="submit" class="btn-sm btn-approve" 
                                                    onclick="return confirm('Approve this user?')">
                                                Approve
                                            </button>
                                        </form>
                                        <form action="reject.php" method="POST" style="display: inline;">
                                            <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                            <button type="submit" class="btn-sm btn-reject" 
                                                    onclick="return confirm('Reject this user?')">
                                                Reject
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="alert alert-info">
                ✓ No pending approvals at the moment.
            </div>
        <?php endif; ?>

        <!-- All Users -->
        <h2 style="margin: 40px 0 20px 0; color: #1f2937;">👥 All Users</h2>
        
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Mobile</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th>Voted</th>
                        <th>Votes</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($user = $all_users_result->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo $user['id']; ?></td>
                            <td><strong><?php echo htmlspecialchars($user['name']); ?></strong></td>
                            <td><?php echo htmlspecialchars($user['mobile']); ?></td>
                            <td>
                                <span class="badge <?php echo $user['role'] == 1 ? 'badge-approved' : 'badge-pending'; ?>">
                                    <?php echo $user['role'] == 1 ? 'Voter' : 'Candidate'; ?>
                                </span>
                            </td>
                            <td>
                                <span class="badge badge-<?php echo $user['status']; ?>">
                                    <?php echo ucfirst($user['status']); ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($user['role'] == 1): ?>
                                    <span class="badge <?php echo $user['has_voted'] ? 'badge-voted' : 'badge-pending'; ?>">
                                        <?php echo $user['has_voted'] ? 'Yes' : 'No'; ?>
                                    </span>
                                <?php else: ?>
                                    <span style="color: #9ca3af;">N/A</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($user['role'] == 2): ?>
                                    <strong style="color: #667eea;"><?php echo $user['votes']; ?></strong>
                                <?php else: ?>
                                    <span style="color: #9ca3af;">N/A</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>

        <div class="footer">
            Admin Panel &copy; 2025 | <a href="generate_hash.php">Password Hash Generator</a>
        </div>
    </div>
</body>
</html>