<?php
require "../config.php";

// ---------------- RESPONSE HELPER ----------------
$accept = $_SERVER['HTTP_ACCEPT'] ?? '';
$xhr = isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
$wantsJson = $xhr || stripos($accept, 'application/json') !== false || isset($_POST['ajax']);

function sendResponse($status, $message, $redirect = null) {
    global $wantsJson;
    if ($wantsJson) {
        header('Content-Type: application/json');
        echo json_encode([
            'status' => $status,
            'message' => $message,
            'redirect' => $redirect
        ]);
    } else {
        $script = "<script>alert('" . addslashes($message) . "');";
        if ($redirect) {
            $script .= "window.location.href='" . $redirect . "';";
        }
        $script .= "</script>";
        echo $script;
    }
    exit;
}

// ---------------- CHECK REQUEST METHOD ----------------
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    $username = trim($_POST["username"]);
    $email = trim($_POST["email"]);
    $password = trim($_POST["password"]);
    $phone_number = trim($_POST["phone_number"]);
    $room_number = trim($_POST["room_number"]);

    // ---------------- VALIDATION ----------------
    if (empty($username) || empty($email) || empty($password) || empty($phone_number) || empty($room_number)) {
        sendResponse('error', 'Please fill in all fields', 'login.php');
    }

    // Validate email format
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        sendResponse('error', 'Invalid email format', 'login.php');
    }

    // Check if phone number is 11 digits
    if (!preg_match('/^\d{11}$/', $phone_number)) {
        sendResponse('error', 'Phone number must be exactly 11 digits', 'login.php');
    }

    // Validate room number: only 101-106 and 201-206 allowed
    if (!preg_match('/^(10[1-6]|20[1-6])$/', $room_number)) {
        sendResponse('error', 'Allowed rooms: 101–106 or 201–206', null);
    }

    // ---------------- HASH PASSWORD ----------------
    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

    // ---------------- CHECK IF EMAIL EXISTS ----------------
    $checkSql = "SELECT user_id FROM users WHERE email = ?";
    $checkParams = array($email);
    $checkStmt = sqlsrv_query($conn, $checkSql, $checkParams);

    if ($checkStmt === false) {
        sendResponse('error', 'Database error (email check): ' . print_r(sqlsrv_errors(), true));
    }

    if (sqlsrv_fetch_array($checkStmt, SQLSRV_FETCH_ASSOC)) {
        sqlsrv_free_stmt($checkStmt);
        sqlsrv_close($conn);
        sendResponse('error', 'Email already registered', 'login.php');
    }
    sqlsrv_free_stmt($checkStmt);

    // ---------------- CHECK IF ROOM NUMBER EXISTS ----------------
    $checkRoomSql = "SELECT user_id FROM users WHERE room_number = ?";
    $checkRoomParams = array($room_number);
    $checkRoomStmt = sqlsrv_query($conn, $checkRoomSql, $checkRoomParams);

    if ($checkRoomStmt === false) {
        sendResponse('error', 'Database error (room check): ' . print_r(sqlsrv_errors(), true));
    }

    if (sqlsrv_fetch_array($checkRoomStmt, SQLSRV_FETCH_ASSOC)) {
        sqlsrv_free_stmt($checkRoomStmt);
        sqlsrv_close($conn);
        sendResponse('error', 'Room number already registered', 'login.php');
    }
    sqlsrv_free_stmt($checkRoomStmt);

    // ---------------- INSERT NEW USER ----------------
    $insertSql = "INSERT INTO users (full_name, email, password, phone_number, room_number, user_type) 
                  VALUES (?, ?, ?, ?, ?, 'user')";
    $insertParams = array($username, $email, $hashedPassword, $phone_number, $room_number);
    
    $insertStmt = sqlsrv_query($conn, $insertSql, $insertParams);

    if ($insertStmt === false) {
        sendResponse('error', 'Signup failed: ' . print_r(sqlsrv_errors(), true));
    }

    // Fetch the newly created user to get user_id
    $getUserSql = "SELECT user_id FROM users WHERE email = ?";
    $getUserParams = array($email);
    $getUserStmt = sqlsrv_query($conn, $getUserSql, $getUserParams);
    
    if ($getUserStmt === false) {
        sendResponse('error', 'Account created but session error: ' . print_r(sqlsrv_errors(), true));
    }
    
    $newUser = sqlsrv_fetch_array($getUserStmt, SQLSRV_FETCH_ASSOC);
    sqlsrv_free_stmt($getUserStmt);
    
    if (!$newUser) {
        sendResponse('error', 'Account created but user not found');
    }

    // Create session for new user to auto-login
    $_SESSION['user_id'] = $newUser['user_id'];
    $_SESSION['email'] = $email;
    $_SESSION['user_type'] = 'user';

    // ---------------- SUCCESS - REDIRECT TO USER FRONT ----------------
    sqlsrv_free_stmt($insertStmt);
    sqlsrv_close($conn);
    sendResponse('success', 'Account created successfully!', '../user_page/?page=home');
}

// ---------------- CLOSE CONNECTION ----------------
sqlsrv_close($conn);
?>