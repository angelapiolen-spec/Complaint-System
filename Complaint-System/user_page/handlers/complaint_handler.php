<?php
require_once dirname(dirname(__DIR__)) . '/config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$user_id = $_SESSION['user_id'];
$complaint_type = $_POST['complaint_type'] ?? '';
$description = $_POST['description'] ?? '';

// Validation
if (empty($complaint_type)) {
    echo json_encode(['success' => false, 'message' => 'Complaint type is required']);
    exit;
}

if (empty($description) || strlen($description) < 10) {
    echo json_encode(['success' => false, 'message' => 'Description must be at least 10 characters']);
    exit;
}

// Get user's room number
$room_sql = "SELECT room_number, full_name FROM users WHERE user_id = ?";
$room_stmt = sqlsrv_query($conn, $room_sql, [$user_id]);
$user_data = sqlsrv_fetch_array($room_stmt, SQLSRV_FETCH_ASSOC);
$room_number = $user_data['room_number'] ?? 'Unknown';
$full_name = $user_data['full_name'] ?? 'User';

// Generate next complaint ID as C<number>, globally unique
// Use table lock hints to reduce race conditions when getting MAX
$next_sql = "SELECT ISNULL(MAX(TRY_CONVERT(INT, SUBSTRING(complaint_id, 2, 50))), 0) + 1 AS next_num 
             FROM complaints WITH (UPDLOCK, HOLDLOCK)";
$next_stmt = sqlsrv_query($conn, $next_sql);
$next_num = 1;
if ($next_stmt !== false) {
    $next_row = sqlsrv_fetch_array($next_stmt, SQLSRV_FETCH_ASSOC);
    if ($next_row && isset($next_row['next_num'])) {
        $next_num = (int)$next_row['next_num'];
    }
    sqlsrv_free_stmt($next_stmt);
}
// We will pick a non-existing ID by checking existence and retrying if needed
$generatedId = 'C' . $next_num;

// Begin transaction to prevent race conditions
sqlsrv_begin_transaction($conn);

// Insert complaint - use generated complaint_id (e.g., C1, C2, ...)
$insert_sql = "INSERT INTO complaints (complaint_id, user_id, room_number, tenant_name, complaint_type, description, status, created_date, last_updated) 
               VALUES (?, ?, ?, ?, ?, ?, ?, GETDATE(), GETDATE())";
$params = [
    $generatedId,
    $user_id,
    $room_number,
    $full_name,
    $complaint_type,
    $description,
    'pending'
];

// Ensure the generatedId does not exist globally; if it does, bump until free
$exists_sql = "SELECT 1 FROM complaints WITH (UPDLOCK, HOLDLOCK) WHERE complaint_id = ?";
$check_stmt = sqlsrv_query($conn, $exists_sql, [$generatedId]);
if ($check_stmt !== false && sqlsrv_fetch_array($check_stmt, SQLSRV_FETCH_ASSOC)) {
    // if exists, increment until free (limited loop to avoid infinite)
    for ($i = 0; $i < 50; $i++) {
        $next_num++;
        $generatedId = 'C' . $next_num;
        sqlsrv_free_stmt($check_stmt);
        $check_stmt = sqlsrv_query($conn, $exists_sql, [$generatedId]);
        if ($check_stmt !== false && !sqlsrv_fetch_array($check_stmt, SQLSRV_FETCH_ASSOC)) {
            break;
        }
    }
}
if ($check_stmt) { sqlsrv_free_stmt($check_stmt); }

// Update params with final generatedId
$params[0] = $generatedId;

$stmt = sqlsrv_query($conn, $insert_sql, $params);

if ($stmt !== false) {
    sqlsrv_commit($conn);
    echo json_encode(['success' => true, 'message' => 'Complaint submitted successfully', 'complaint_id' => $generatedId]);
} else {
    sqlsrv_rollback($conn);
    $errors = sqlsrv_errors();
    $error_msg = 'Failed to submit complaint';
    if (!empty($errors)) {
        $error_msg .= ': ' . $errors[0]['message'];
    }
    echo json_encode(['success' => false, 'message' => $error_msg]);
}
?>
