<?php
// ========================================
// ADD ADMIN - Fixed Version
// File: add_admin.php
// ========================================

require_once __DIR__ . '/../../db_config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Get form data
    $name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone_number']);
    $pass = $_POST['password'];

    // Validate required fields
    if (empty($name) || empty($email) || empty($phone) || empty($pass)) {
        header("Location: manage_users.php?error=empty_fields");
        exit();
    }

    // Validate email format
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        header("Location: manage_users.php?error=invalid_email");
        exit();
    }

    // Validate phone: must be 11 digits starting with 09
    if (!preg_match('/^09\d{9}$/', $phone)) {
        header("Location: manage_users.php?error=invalid_phone");
        exit();
    }
    
    // Validate password strength (at least 8 characters)
    if (strlen($pass) < 8) {
        header("Location: manage_users.php?error=weak_password");
        exit();
    }

    // Check if email already exists
    $checkEmailQuery = "SELECT user_id FROM users WHERE email = ?";
    $existingUser = getSingleRow($conn, $checkEmailQuery, array($email));
    
    if ($existingUser) {
        header("Location: manage_users.php?error=email_exists");
        exit();
    }

    // Hash password
    $hashedPassword = password_hash($pass, PASSWORD_DEFAULT);

    // Generate unique room_number for admin (max 20 chars)
    // Format: ADM_ + last 6 digits of timestamp + random 3 digits = ADM_123456789 (13 chars max)
    // Loop to ensure uniqueness
    $maxAttempts = 10;
    $roomNumber = '';
    for ($i = 0; $i < $maxAttempts; $i++) {
        $tempRoomNumber = 'ADM_' . substr(time(), -6) . rand(100, 999);
        
        // Check if this room number already exists
        $checkRoomQuery = "SELECT user_id FROM users WHERE room_number = ?";
        $existingRoom = getSingleRow($conn, $checkRoomQuery, array($tempRoomNumber));
        
        if (!$existingRoom) {
            $roomNumber = $tempRoomNumber;
            break;
        }
        
        // Add small delay to change timestamp
        usleep(100000); // 0.1 second
    }
    
    // If we couldn't generate a unique room number after max attempts
    if (empty($roomNumber)) {
        header("Location: manage_users.php?error=room_generation_failed");
        exit();
    }

    // Insert into users table with user_type = 'Admin' and unique room_number
    $sql = "INSERT INTO users (full_name, email, phone_number, password, user_type, room_number, created_at)
            VALUES (?, ?, ?, ?, 'Admin', ?, GETDATE())";
    
    $params = array($name, $email, $phone, $hashedPassword, $roomNumber);
    
    // Execute the query manually with error handling
    $stmt = sqlsrv_query($conn, $sql, $params);
    
    if ($stmt === false) {
        // Get detailed error for debugging
        $errors = sqlsrv_errors();
        
        // Check for specific error types
        if ($errors) {
            foreach ($errors as $error) {
                // Check for duplicate email or room constraint
                if (strpos($error['message'], 'duplicate') !== false || 
                    strpos($error['message'], 'UNIQUE KEY') !== false) {
                    header("Location: manage_users.php?error=email_exists");
                    exit();
                }
            }
        }
        
        // Log the error
        error_log("Admin insertion failed: " . print_r($errors, true));
        header("Location: manage_users.php?error=insert_failed");
        exit();
    }
    
    sqlsrv_free_stmt($stmt);
    closeConnection($conn);

    // Success - redirect
    header("Location: manage_users.php?success=admin_added");
    exit();
    
} else {
    // If not POST request, redirect back
    header("Location: manage_users.php");
    exit();
}
?>