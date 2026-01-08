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

$user_id   = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'];

// Check if there's an active election
require_once '../api/election_helper.php';
$active_election = getActiveElection();

if (!$active_election) {
    header("Location: dashboard.php?error=no_election");
    exit();
}

// Check if user has already voted in this election
if (hasUserVotedInElection($user_id, $active_election['id'])) {
    header("Location: dashboard.php?error=already_voted");
    exit();
}

// Election check is already done above - if we reach here, election is active and user hasn't voted

// Fetch candidates
$candidates_result = $conn->query("
    SELECT * FROM users 
    WHERE role = 2 AND status = 'approved' 
    ORDER BY name ASC
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cast Your Vote - Online Voting System</title>
    <link rel="stylesheet" href="../styles.css">
</head>
<body>

<div class="dashboard-container">

    <div class="dashboard-header">
        <div>
            <h1>🗳️ Cast Your Vote</h1>
            <p class="welcome-text">Select your candidate</p>
        </div>
        <a href="dashboard.php" class="btn btn-secondary" style="width: auto; padding: 10px 20px; margin: 0;">← Back</a>
    </div>

    <!-- Camera Section -->
    <div id="cameraContainer" class="camera-container">
        <h3>📹 Video Verification</h3>
        <div id="cameraStatus" class="camera-status camera-initializing">
            Initializing Camera...
        </div>

        <div class="camera-preview-wrapper">
            <video id="cameraPreview" autoplay playsinline class="camera-preview"></video>
        </div>

        <!-- Real-time Confidence Display -->
        <div id="confidenceDisplay" class="confidence-display" style="display: none;">
            <div class="confidence-header">
                <span>🔍 Face Verification Status</span>
            </div>
            <div class="confidence-content">
                <div class="confidence-percentage">
                    <span id="confidenceValue">0</span>%
                </div>
                <div class="confidence-bar-wrapper">
                    <div class="confidence-bar">
                        <div id="confidenceBarFill" class="confidence-bar-fill"></div>
                    </div>
                </div>
                <div id="confidenceMessage" class="confidence-message">
                    Analyzing face...
                </div>
                <div id="thresholdIndicator" class="threshold-indicator" style="display: none;">
                    ✅ Confidence above 60% - You can cast your vote!
                </div>
            </div>
        </div>

        <p class="camera-note">
            📹 Camera must be enabled to vote. A 5-10 second video will be recorded during voting.
        </p>
    </div>

    <!-- Candidates -->
    <h2>Select Your Candidate</h2>

    <div class="candidates-grid">
        <?php while ($candidate = $candidates_result->fetch_assoc()): ?>
        <div class="candidate-card">
            <div class="candidate-photo">
                <?php if (!empty($candidate['photo'])): ?>
                    <img src="../uploads/<?= htmlspecialchars($candidate['photo']) ?>" alt="<?= htmlspecialchars($candidate['name']) ?>">
                <?php else: ?>
                    <?= strtoupper(substr($candidate['name'], 0, 1)) ?>
                <?php endif; ?>
            </div>

            <h3><?= htmlspecialchars($candidate['name']) ?></h3>
            <!-- Don't show vote counts during voting to prevent bias -->

            <form onsubmit="return recordAndVote(<?= $candidate['id'] ?>); return false;">
                <button type="submit" class="btn vote-btn" id="vote-btn-<?= $candidate['id'] ?>" disabled>Vote</button>
            </form>
        </div>
        <?php endwhile; ?>
    </div>

</div>

<script>
let videoStream;
let mediaRecorder;
let recordedChunks = [];
const video = document.getElementById("cameraPreview");
const cameraStatus = document.getElementById("cameraStatus");
const confidenceDisplay = document.getElementById("confidenceDisplay");
const confidenceValue = document.getElementById("confidenceValue");
const confidenceBarFill = document.getElementById("confidenceBarFill");
const confidenceMessage = document.getElementById("confidenceMessage");
const thresholdIndicator = document.getElementById("thresholdIndicator");

let verificationInterval = null;
let currentConfidence = 0;
let isVerifying = false;
const MIN_CONFIDENCE_THRESHOLD = 60.0;
const VERIFICATION_INTERVAL = 1000; // Check every 1 second

document.addEventListener("DOMContentLoaded", () => {
    if (video) startCamera();
});

function startCamera() {
    navigator.mediaDevices.getUserMedia({ 
        video: { 
            width: { ideal: 640 },
            height: { ideal: 480 }
        }, 
        audio: false 
    })
    .then(stream => {
        videoStream = stream;
        video.srcObject = stream;
        cameraStatus.innerText = "✓ Camera Active - Analyzing Face...";
        cameraStatus.className = "camera-status camera-active";
        
        // Start real-time face verification
        startRealTimeVerification();
    })
    .catch(err => {
        console.error("Camera error:", err);
        cameraStatus.innerText = "❌ Camera Required! Please enable camera access.";
        cameraStatus.className = "camera-status camera-error";
    });
}

function startRealTimeVerification() {
    // Show confidence display
    confidenceDisplay.style.display = "block";
    
    // Wait for video to be ready before starting verification
    const checkVideoReady = setInterval(() => {
        if (video && video.readyState === video.HAVE_ENOUGH_DATA && video.videoWidth > 0 && video.videoHeight > 0) {
            clearInterval(checkVideoReady);
            
            // Start periodic verification
            verificationInterval = setInterval(() => {
                if (!isVerifying && video.readyState === video.HAVE_ENOUGH_DATA) {
                    verifyCurrentFrame();
                }
            }, VERIFICATION_INTERVAL);
            
            // Do initial verification
            setTimeout(() => verifyCurrentFrame(), 500);
        }
    }, 100);
    
    // Timeout after 5 seconds if video doesn't become ready
    setTimeout(() => {
        clearInterval(checkVideoReady);
        if (!verificationInterval) {
            confidenceMessage.textContent = 'Camera not ready. Please refresh the page.';
        }
    }, 5000);
}

function verifyCurrentFrame() {
    if (isVerifying) return;
    
    // Check if video is ready
    if (!video || video.readyState !== video.HAVE_ENOUGH_DATA || video.videoWidth === 0 || video.videoHeight === 0) {
        return;
    }
    
    isVerifying = true;
    
    // Capture frame from video
    const canvas = document.createElement('canvas');
    canvas.width = video.videoWidth;
    canvas.height = video.videoHeight;
    const ctx = canvas.getContext('2d');
    ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
    
    // Convert to base64 (just the base64 string, not the data URL)
    const imageBase64 = canvas.toDataURL('image/jpeg', 0.8);
    
    // Send to verification API
    fetch('../api/verify_frame.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify({
            image_base64: imageBase64
        })
    })
    .then(response => {
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        return response.json();
    })
    .then(data => {
        isVerifying = false;
        
        if (data.success !== false) {
            if (data.face_detected) {
                currentConfidence = parseFloat(data.confidence) || 0;
                updateConfidenceDisplay(currentConfidence, data.verified || false, data.message || 'Face verified');
                updateVoteButtons(currentConfidence >= MIN_CONFIDENCE_THRESHOLD);
            } else {
                currentConfidence = 0;
                updateConfidenceDisplay(0, false, data.message || 'No face detected. Please position your face in front of the camera.');
                updateVoteButtons(false);
            }
        } else {
            currentConfidence = 0;
            updateConfidenceDisplay(0, false, data.message || 'Verification failed. Please try again.');
            updateVoteButtons(false);
        }
    })
    .catch(error => {
        console.error('Verification error:', error);
        isVerifying = false;
        currentConfidence = 0;
        confidenceMessage.textContent = 'Verification service unavailable. Please check if the face verification service is running.';
        updateConfidenceDisplay(0, false, 'Verification service unavailable');
        updateVoteButtons(false);
    });
}

function updateConfidenceDisplay(confidence, verified, message) {
    // Update percentage
    confidenceValue.textContent = confidence.toFixed(1);
    
    // Update progress bar
    const percentage = Math.min(100, Math.max(0, confidence));
    confidenceBarFill.style.width = percentage + '%';
    
    // Update bar color based on confidence
    if (confidence >= MIN_CONFIDENCE_THRESHOLD) {
        confidenceBarFill.style.backgroundColor = '#10b981'; // Green
    } else if (confidence >= 40) {
        confidenceBarFill.style.backgroundColor = '#f59e0b'; // Orange
    } else {
        confidenceBarFill.style.backgroundColor = '#ef4444'; // Red
    }
    
    // Update message
    confidenceMessage.textContent = message || 'Analyzing face...';
    
    // Show/hide threshold indicator
    if (confidence >= MIN_CONFIDENCE_THRESHOLD) {
        thresholdIndicator.style.display = 'block';
        thresholdIndicator.style.color = '#10b981';
    } else {
        thresholdIndicator.style.display = 'none';
    }
}

function updateVoteButtons(enabled) {
    document.querySelectorAll(".vote-btn").forEach(btn => {
        btn.disabled = !enabled;
        if (enabled) {
            btn.style.opacity = '1';
            btn.style.cursor = 'pointer';
        } else {
            btn.style.opacity = '0.6';
            btn.style.cursor = 'not-allowed';
        }
    });
}

function stopRealTimeVerification() {
    if (verificationInterval) {
        clearInterval(verificationInterval);
        verificationInterval = null;
    }
}

function recordAndVote(candidateId) {
    if (!videoStream) {
        alert("Camera is not available. Please enable camera access.");
        return false;
    }

    // Check confidence before allowing vote
    if (currentConfidence < MIN_CONFIDENCE_THRESHOLD) {
        alert(`Face verification confidence is too low (${currentConfidence.toFixed(1)}%). Please ensure your face is clearly visible and matches your registered photo. Minimum ${MIN_CONFIDENCE_THRESHOLD}% required.`);
        return false;
    }

    // Stop real-time verification during recording
    stopRealTimeVerification();

    // Disable all vote buttons
    document.querySelectorAll(".vote-btn").forEach(btn => {
        btn.disabled = true;
        btn.textContent = "Recording...";
    });

    // Start recording
    recordedChunks = [];
    const options = { mimeType: 'video/webm;codecs=vp8' };
    
    try {
        mediaRecorder = new MediaRecorder(videoStream, options);
    } catch (e) {
        // Fallback for browsers that don't support webm
        mediaRecorder = new MediaRecorder(videoStream);
    }

    mediaRecorder.ondataavailable = (event) => {
        if (event.data.size > 0) {
            recordedChunks.push(event.data);
        }
    };

    mediaRecorder.onstop = () => {
        const blob = new Blob(recordedChunks, { type: 'video/webm' });
        submitVote(candidateId, blob);
    };

    // Record for 5-10 seconds (we'll use 7 seconds)
    mediaRecorder.start();
    
    setTimeout(() => {
        if (mediaRecorder.state === 'recording') {
            mediaRecorder.stop();
        }
    }, 7000); // 7 seconds

    return false;
}

function submitVote(candidateId, videoBlob) {
    const formData = new FormData();
    formData.append("candidate_id", candidateId);
    formData.append("user_id", "<?= $user_id ?>");
    formData.append("video", videoBlob, "vote_video.webm");

    // Update button text
    document.querySelectorAll(".vote-btn").forEach(btn => {
        btn.textContent = "Submitting...";
    });

    fetch("../api/vote.php", {
        method: "POST",
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        stopCamera();
        if (data.success) {
            window.location.href = "dashboard.php?success=1";
        } else {
            alert(data.message || "Failed to submit vote. Please try again.");
            location.reload();
        }
    })
    .catch(error => {
        console.error("Error:", error);
        alert("An error occurred. Please try again.");
        location.reload();
    });
}

function stopCamera() {
    stopRealTimeVerification();
    if (videoStream) {
        videoStream.getTracks().forEach(track => track.stop());
    }
    if (mediaRecorder && mediaRecorder.state !== 'inactive') {
        mediaRecorder.stop();
    }
}

// Cleanup on page unload
window.addEventListener('beforeunload', stopCamera);
</script>

</body>
</html>

