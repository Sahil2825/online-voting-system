<?php
session_start();

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit();
}

require_once '../api/connection.php';

// Fetch all candidates with votes
$candidates_query = "SELECT name, votes FROM users WHERE role = 2 AND status = 'approved' ORDER BY votes DESC";
$candidates_result = $conn->query($candidates_query);

// Calculate total votes
$total_votes = 0;
$candidates = [];
while ($c = $candidates_result->fetch_assoc()) {
    $candidates[] = $c;
    $total_votes += $c['votes'];
}

// Set headers for CSV download
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="voting_results_' . date('Y-m-d_His') . '.csv"');

// Create output stream
$output = fopen('php://output', 'w');

// Add BOM for UTF-8 (Excel compatibility)
fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

// Write header row
fputcsv($output, ['Rank', 'Candidate Name', 'Votes', 'Percentage']);

// Write data rows
$rank = 1;
foreach ($candidates as $candidate) {
    $percentage = $total_votes > 0 ? number_format(($candidate['votes'] / $total_votes) * 100, 2) : 0;
    fputcsv($output, [
        $rank++,
        $candidate['name'],
        $candidate['votes'],
        $percentage . '%'
    ]);
}

// Write summary row
fputcsv($output, []);
fputcsv($output, ['Total Votes', $total_votes]);
fputcsv($output, ['Total Candidates', count($candidates)]);

// Find and write winner
if (!empty($candidates)) {
    $max_votes = max(array_column($candidates, 'votes'));
    foreach ($candidates as $c) {
        if ($c['votes'] == $max_votes && $max_votes > 0) {
            fputcsv($output, []);
            fputcsv($output, ['Winner', $c['name'], $c['votes']]);
            break;
        }
    }
}

fclose($output);
exit();
?>

