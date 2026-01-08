<?php
/**
 * ============================================
 * FACE VERIFICATION API HELPER
 * PHP wrapper to call Flask face verification service
 * ============================================
 */

// Flask API base URL (adjust if running on different port/host)
define('FLASK_API_URL', 'http://localhost:5000');

/**
 * Call Flask API to register face encoding
 * 
 * @param int $user_id User ID from database
 * @param string $image_path Full path to uploaded image file
 * @return array Response array with success, message, encoding_stored
 */
function registerFaceEncoding($user_id, $image_path) {
    // Prepare request data
    $data = [
        'user_id' => $user_id,
        'image_path' => $image_path
    ];
    
    // Initialize cURL
    $ch = curl_init(FLASK_API_URL . '/register-face');
    
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($data),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'Content-Length: ' . strlen(json_encode($data))
        ],
        CURLOPT_TIMEOUT => 30, // 30 second timeout
        CURLOPT_CONNECTTIMEOUT => 10
    ]);
    
    // Execute request
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);
    
    // Handle errors
    if ($error) {
        return [
            'success' => false,
            'message' => 'Failed to connect to face verification service: ' . $error,
            'encoding_stored' => false
        ];
    }
    
    // Decode JSON response
    $result = json_decode($response, true);
    
    if ($http_code !== 200) {
        return [
            'success' => false,
            'message' => $result['message'] ?? 'Face registration failed',
            'encoding_stored' => false
        ];
    }
    
    return $result;
}

/**
 * Call Flask API to verify face in voting video
 * 
 * @param int $user_id User ID from database
 * @param string $video_path Full path to uploaded video file
 * @return array Response array with verified, confidence, distance, message
 */
function verifyFaceInVideo($user_id, $video_path) {
    // Prepare request data
    $data = [
        'user_id' => $user_id,
        'video_path' => $video_path
    ];
    
    // Initialize cURL
    $ch = curl_init(FLASK_API_URL . '/verify-face');
    
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($data),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'Content-Length: ' . strlen(json_encode($data))
        ],
        CURLOPT_TIMEOUT => 60, // 60 second timeout (video processing takes longer)
        CURLOPT_CONNECTTIMEOUT => 10
    ]);
    
    // Execute request
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);
    
    // Handle errors
    if ($error) {
        return [
            'verified' => false,
            'confidence' => 0.0,
            'distance' => 1.0,
            'message' => 'Failed to connect to face verification service: ' . $error,
            'frames_analyzed' => 0,
            'frames_with_face' => 0
        ];
    }
    
    // Decode JSON response
    $result = json_decode($response, true);
    
    if ($http_code !== 200) {
        return [
            'verified' => false,
            'confidence' => 0.0,
            'distance' => 1.0,
            'message' => $result['message'] ?? 'Face verification failed',
            'frames_analyzed' => 0,
            'frames_with_face' => 0
        ];
    }
    
    return $result;
}

/**
 * Real-time face verification from a single frame (base64 image)
 * Used for live confidence display during video recording
 * 
 * @param int $user_id User ID from database
 * @param string $image_base64 Base64-encoded image data
 * @return array Response array with verified, confidence, distance, message, face_detected
 */
function verifyFaceFrame($user_id, $image_base64) {
    // Prepare request data
    $data = [
        'user_id' => $user_id,
        'image_base64' => $image_base64
    ];
    
    // Initialize cURL
    $ch = curl_init(FLASK_API_URL . '/verify-face-frame');
    
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($data),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'Content-Length: ' . strlen(json_encode($data))
        ],
        CURLOPT_TIMEOUT => 10, // 10 second timeout for real-time
        CURLOPT_CONNECTTIMEOUT => 5
    ]);
    
    // Execute request
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);
    
    // Handle errors
    if ($error) {
        return [
            'verified' => false,
            'confidence' => 0.0,
            'distance' => 1.0,
            'message' => 'Failed to connect to face verification service: ' . $error,
            'face_detected' => false
        ];
    }
    
    // Decode JSON response
    $result = json_decode($response, true);
    
    if ($http_code !== 200) {
        return [
            'verified' => false,
            'confidence' => 0.0,
            'distance' => 1.0,
            'message' => $result['message'] ?? 'Face verification failed',
            'face_detected' => false
        ];
    }
    
    return $result;
}

/**
 * Check if Flask API is running and accessible
 * 
 * @return bool True if API is accessible, false otherwise
 */
function checkFlaskAPIHealth() {
    $ch = curl_init(FLASK_API_URL . '/health');
    
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 5,
        CURLOPT_CONNECTTIMEOUT => 3
    ]);
    
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    return ($http_code === 200);
}

?>

