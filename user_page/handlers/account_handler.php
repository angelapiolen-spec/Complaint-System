<?php
/**
 * account_handler.php - Handle account settings form submissions
 */

require_once dirname(dirname(__DIR__)) . '/config.php';

header('Content-Type: application/json');

$response = ['success' => false, 'message' => 'Invalid request'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'update_profile') {
        $response = handleUpdateProfile();
    } elseif ($action === 'change_password') {
        $response = handleChangePassword();
    } elseif ($action === 'get_complaint_count') {
        $response = handleGetComplaintCount();
    }
}

echo json_encode($response);

// ========================================
// HANDLERS
// ========================================

function handleUpdateProfile() {
    global $conn;
    
    $user_id = $_POST['user_id'] ?? '';
    $full_name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone_number = trim($_POST['phone_number'] ?? '');
    $room_number = trim($_POST['room_number'] ?? '');
    
    // Basic validation
    if (!$user_id) {
        return ['success' => false, 'message' => 'Session expired. Please log in again.'];
    }
    if (!$full_name || !$email || !$phone_number || !$room_number) {
        return ['success' => false, 'message' => 'Missing required fields'];
    }
    
    if (!$conn || $GLOBALS['DEMO_MODE']) {
        return ['success' => false, 'message' => 'Database connection failed'];
    }

    // Validate phone: must be 11 digits starting with 09
    if (!preg_match('/^09\d{9}$/', $phone_number)) {
        return ['success' => false, 'message' => 'Phone number must be 11 digits and start with 09'];
    }

    // Validate room number: only 101-110, 201-210, 301-310, 401-410, 501-510 allowed
    if (!preg_match('/^[1-5]0[0-9]$/', $room_number)) {
        return ['success' => false, 'message' => 'Invalid room number. Allowed: 101–110, 201–210, 301–310, 401–410, or 501–510'];
    }
    
    // Update user profile information in the database with proper column references
    $sql = "UPDATE [complaint_db].[dbo].[users]
            SET [full_name] = ?, [email] = ?, [phone_number] = ?, [room_number] = ?
            WHERE [user_id] = ?";
    $params = array($full_name, $email, $phone_number, $room_number, $user_id);
    
    $stmt = sqlsrv_query($conn, $sql, $params);
    
    if ($stmt === false) {
        $errors = sqlsrv_errors();
        return ['success' => false, 'message' => 'Failed to update profile: ' . ($errors[0]['message'] ?? 'Unknown error')];
    }
    
    return ['success' => true, 'message' => 'Profile updated successfully'];
}

function handleChangePassword() {
    global $conn;
    
    $user_id = $_POST['user_id'] ?? '';
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    
    if (!$user_id) {
        return ['success' => false, 'message' => 'Session expired. Please log in again.'];
    }
    if (!$current_password || !$new_password) {
        return ['success' => false, 'message' => 'Missing required fields'];
    }
    
    if (!$conn || $GLOBALS['DEMO_MODE']) {
        return ['success' => false, 'message' => 'Database connection failed'];
    }
    
    // Retrieve the user's current password hash for verification
    $sql = "SELECT [password] 
            FROM [complaint_db].[dbo].[users] 
            WHERE [user_id] = ?";
    $params = array($user_id);
    $stmt = sqlsrv_query($conn, $sql, $params);
    
    if ($stmt === false) {
        return ['success' => false, 'message' => 'Database error'];
    }
    
    $user = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);
    sqlsrv_free_stmt($stmt);
    
    if (!$user) {
        return ['success' => false, 'message' => 'User not found'];
    }
    
    // Verify current password
    if (!password_verify($current_password, $user['password'])) {
        return ['success' => false, 'message' => 'Current password is incorrect'];
    }
    
    // Hash new password
    $hashed_password = password_hash($new_password, PASSWORD_BCRYPT);
    
    // Update the user's password with the new hashed value
    $sql = "UPDATE [complaint_db].[dbo].[users]
            SET [password] = ?
            WHERE [user_id] = ?";
    $params = array($hashed_password, $user_id);
    
    $stmt = sqlsrv_query($conn, $sql, $params);
    
    if ($stmt === false) {
        $errors = sqlsrv_errors();
        return ['success' => false, 'message' => 'Failed to change password: ' . ($errors[0]['message'] ?? 'Unknown error')];
    }
    
    return ['success' => true, 'message' => 'Password changed successfully'];
}

function handleGetComplaintCount() {
    global $conn;
    
    $user_id = $_POST['user_id'] ?? '';
    
    if (!$user_id) {
        return ['success' => false, 'message' => 'Session expired'];
    }
    
    if (!$conn) {
        return ['success' => true, 'count' => 0];
    }
    
    // Get the total count of complaints for the user
    $sql = "SELECT COUNT(*) as count 
            FROM [complaint_db].[dbo].[complaints] 
            WHERE [user_id] = ?";
    $params = array($user_id);
    $stmt = sqlsrv_query($conn, $sql, $params);
    
    if ($stmt === false) {
        return ['success' => true, 'count' => 0];
    }
    
    $row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);
    sqlsrv_free_stmt($stmt);
    
    return ['success' => true, 'count' => $row['count'] ?? 0];
}