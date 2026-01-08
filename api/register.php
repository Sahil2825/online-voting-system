<?php
session_start();
require_once 'connection.php';
require_once 'face_verification.php'; // Include face verification helper

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    $name = sanitize($_POST['name']);
    $mobile = sanitize($_POST['mobile']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $role = (int)$_POST['role'];
    $address = sanitize($_POST['address'] ?? '');
    
    // Validate inputs
    if (empty($name) || empty($mobile) || empty($password) || empty($role)) {
        redirect('../routes/register.php', 'All required fields must be filled!', 'error');
    }
    
    // Validate mobile number
    if (!preg_match('/^[0-9]{10}$/', $mobile)) {
        redirect('../routes/register.php', 'Mobile number must be 10 digits!', 'error');
    }
    
    // Check password match
    if ($password !== $confirm_password) {
        redirect('../routes/register.php', 'Passwords do not match!', 'error');
    }
    
    // Check password length
    if (strlen($password) < 5) {
        redirect('../routes/register.php', 'Password must be at least 5 characters!', 'error');
    }
    
    // Check if mobile already exists
    $check_stmt = $conn->prepare("SELECT id FROM users WHERE mobile = ?");
    $check_stmt->bind_param("s", $mobile);
    $check_stmt->execute();
    if ($check_stmt->get_result()->num_rows > 0) {
        redirect('../routes/register.php', 'Mobile number already registered!', 'error');
    }
    
    // Handle file upload
    $photo = null;
    $upload_path = null;
    if (isset($_FILES['photo']) && $_FILES['photo']['error'] == 0) {
        $allowed_types = ['image/jpeg', 'image/png', 'image/jpg'];
        $max_size = 2 * 1024 * 1024; // 2MB
        
        if (!in_array($_FILES['photo']['type'], $allowed_types)) {
            redirect('../routes/register.php', 'Only JPG, JPEG, PNG images are allowed!', 'error');
        }
        
        if ($_FILES['photo']['size'] > $max_size) {
            redirect('../routes/register.php', 'Image size must be less than 2MB!', 'error');
        }
        
        // Generate unique filename
        $extension = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);
        $photo = uniqid() . '_' . time() . '.' . $extension;
        $upload_path = '../uploads/' . $photo;
        
        if (!move_uploaded_file($_FILES['photo']['tmp_name'], $upload_path)) {
            redirect('../routes/register.php', 'Failed to upload photo!', 'error');
        }
    } else {
        // Photo is required for face verification
        redirect('../routes/register.php', 'Profile photo is required for face verification!', 'error');
    }
    
    // Hash password
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
    
    // Insert user
    $stmt = $conn->prepare("INSERT INTO users (name, mobile, password, address, photo, role, status) VALUES (?, ?, ?, ?, ?, ?, 'pending')");
    $stmt->bind_param("sssssi", $name, $mobile, $hashed_password, $address, $photo, $role);
    
    if ($stmt->execute()) {
        // Get the newly inserted user ID
        $user_id = $conn->insert_id;
        
        // Extract and store face encoding using Flask API
        // Convert relative path to absolute path for Flask API
        $absolute_image_path = realpath($upload_path);
        
        if ($absolute_image_path && file_exists($absolute_image_path)) {
            // Call Flask API to register face encoding
            $face_result = registerFaceEncoding($user_id, $absolute_image_path);
            
            if (!$face_result['encoding_stored']) {
                // Face encoding failed - but user is already registered
                // Log error but don't fail registration (admin can re-approve later)
                error_log("Face encoding failed for user ID $user_id: " . $face_result['message']);
                // Continue with registration - face encoding can be retried later
            }
        }
        
        $role_text = ($role == 1) ? 'voter' : 'candidate';
        redirect('../index.php', 'Registration successful! Wait for admin approval to login.', 'success');
    } else {
        // Delete uploaded photo if database insert fails
        if ($photo && file_exists($upload_path)) {
            unlink($upload_path);
        }
        redirect('../routes/register.php', 'Registration failed! Try again.', 'error');
    }
    
} else {
    redirect('../routes/register.php', 'Invalid request method!', 'error');
}
?>