<?php
/**
 * Real-time Face Verification API Endpoint
 * Accepts base64 image and returns confidence score
 */
session_start();
header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Please login first!']);
    exit();
}

// Check session timeout
if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > 900)) {
    session_unset();
    session_destroy();
    echo json_encode(['success' => false, 'message' => 'Session expired. Please login again.']);
    exit();
}
$_SESSION['last_activity'] = time();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $user_id = $_SESSION['user_id'];
    
    // Get base64 image from POST data
    $input = json_decode(file_get_contents('php://input'), true);
    $image_base64 = $input['image_base64'] ?? null;
    
    if (!$image_base64) {
        echo json_encode([
            'success' => false,
            'message' => 'No image data provided',
            'confidence' => 0.0,
            'verified' => false
        ]);
        exit();
    }
    
    // Include face verification helper
    require_once 'face_verification.php';
    
    // Verify face in frame
    $result = verifyFaceFrame($user_id, $image_base64);
    
    // Check if result is valid
    if (!is_array($result)) {
        echo json_encode([
            'success' => false,
            'verified' => false,
            'confidence' => 0.0,
            'distance' => 1.0,
            'message' => 'Face verification service returned invalid response',
            'face_detected' => false
        ]);
        exit();
    }
    
    // Check for connection errors
    if (isset($result['message']) && strpos($result['message'], 'Failed to connect') !== false) {
        echo json_encode([
            'success' => false,
            'verified' => false,
            'confidence' => 0.0,
            'distance' => 1.0,
            'message' => 'Face verification service is not available. Please ensure the Flask API is running on port 5000.',
            'face_detected' => false
        ]);
        exit();
    }
    
    echo json_encode([
        'success' => true,
        'verified' => $result['verified'] ?? false,
        'confidence' => $result['confidence'] ?? 0.0,
        'distance' => $result['distance'] ?? 1.0,
        'message' => $result['message'] ?? 'Face verification completed',
        'face_detected' => $result['face_detected'] ?? false
    ]);
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method!']);
}
?>

