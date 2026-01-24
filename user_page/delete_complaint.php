<?php
require_once dirname(__DIR__) . '/config.php';

// Set JSON response header
header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

// Get complaint ID from multiple sources
$complaint_id = null;

// Try GET parameter first (for backward compatibility)
if (isset($_GET['id'])) {
    $complaint_id = $_GET['id'];
    error_log("Got complaint_id from GET id: $complaint_id");
}
elseif (isset($_GET['complaint_id'])) {
    $complaint_id = $_GET['complaint_id'];
    error_log("Got complaint_id from GET complaint_id: $complaint_id");
}
// Try POST JSON
elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $raw_input = file_get_contents('php://input');
    error_log("Raw POST data: " . $raw_input);
    
    if ($raw_input) {
        $input = json_decode($raw_input, true);
        error_log("Decoded input: " . json_encode($input));
        $complaint_id = $input['complaint_id'] ?? null;
        error_log("Got complaint_id from POST: " . ($complaint_id ?? 'NULL'));
    }
}

if (!$complaint_id) {
    error_log("No complaint ID found in any parameter");
    echo json_encode(['success' => false, 'message' => 'No complaint ID provided']);
    exit;
}

$user_id = $_SESSION['user_id'];

// Log for debugging
error_log("Delete attempt: complaint_id=$complaint_id, user_id=$user_id");

// Verify that the complaint belongs to the current user before allowing deletion
$sql = "SELECT [complaint_id] 
        FROM [complaint_db].[dbo].[complaints] 
        WHERE [complaint_id] = ? AND [user_id] = ?";
$stmt = sqlsrv_query($conn, $sql, [$complaint_id, $user_id]);

if ($stmt === false) {
    $errors = sqlsrv_errors();
    error_log("Select error: " . json_encode($errors));
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $errors[0]['message']]);
    exit;
}

$complaint = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);
sqlsrv_free_stmt($stmt);

if (!$complaint) {
    error_log("Complaint not found: $complaint_id");
    echo json_encode(['success' => false, 'message' => 'Complaint not found or permission denied']);
    exit;
}

// Remove the complaint from the database with proper user ownership verification
$delete_sql = "DELETE FROM [complaint_db].[dbo].[complaints] 
               WHERE [complaint_id] = ? AND [user_id] = ?";
$delete_stmt = sqlsrv_query($conn, $delete_sql, [$complaint_id, $user_id]);

if ($delete_stmt !== false) {
    error_log("Complaint deleted successfully: $complaint_id");
    echo json_encode(['success' => true, 'message' => 'Complaint deleted successfully']);
} else {
    $errors = sqlsrv_errors();
    error_log("Delete error: " . json_encode($errors));
    $error_msg = 'Error deleting complaint';
    if (!empty($errors)) {
        $error_msg .= ': ' . $errors[0]['message'];
    }
    echo json_encode(['success' => false, 'message' => $error_msg]);
}
?>