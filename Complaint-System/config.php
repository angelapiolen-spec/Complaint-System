<?php
// ========================================
// UNIFIED CONFIGURATION FILE
// File: config.php
// ========================================

// Start session
session_start();

// Include database connection
require_once __DIR__ . '/db_config.php';

// ========================================
// HELPER FUNCTIONS
// ========================================

/**
 * Sanitize/clean user input
 */
function clean($input) {
    return trim(htmlspecialchars($input, ENT_QUOTES, 'UTF-8'));
}

/**
 * Require user login - redirect to login if not authenticated
 */
function requireLogin() {
    if (!isset($_SESSION['user_id'])) {
        header('Location: ' . BASE_URL . '/login_create_forgot_Account/login.php');
        exit;
    }
}

/**
 * Require admin role
 */
function requireAdmin() {
    requireLogin();
    if (!isset($_SESSION['user_type']) || strtolower($_SESSION['user_type']) !== 'admin') {
        header('Location: ' . BASE_URL . '/user_page/pages/user_front.php');
        exit;
    }
}

/**
 * Get user by ID using SQLSRV
 */
function getUserById($user_id) {
    global $conn;
    $sql = "SELECT * FROM users WHERE user_id = ?";
    $params = array($user_id);
    $stmt = sqlsrv_query($conn, $sql, $params);
    
    if ($stmt === false) {
        return null;
    }
    
    $user = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);
    sqlsrv_free_stmt($stmt);
    return $user;
}

/**
 * Get complaint by ID using SQLSRV
 */
function getComplaintById($complaint_id) {
    global $conn;
    $sql = "SELECT * FROM complaints WHERE id = ?";
    $params = array($complaint_id);
    $stmt = sqlsrv_query($conn, $sql, $params);
    
    if ($stmt === false) {
        return null;
    }
    
    $complaint = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);
    sqlsrv_free_stmt($stmt);
    return $complaint;
}

/**
 * Format date for display
 */
function formatDate($date) {
    if ($date instanceof DateTime) {
        return $date->format('M d, Y h:i A');
    }
    if (is_string($date)) {
        $timestamp = strtotime($date);
        if ($timestamp !== false) {
            return date('M d, Y h:i A', $timestamp);
        }
    }
    return $date;
}

/**
 * Redirect with message
 */
function redirect($path, $message = null, $type = 'info') {
    if ($message) {
        $_SESSION[$type . '_message'] = $message;
    }
    header('Location: ' . $path);
    exit;
}

// ========================================
// BASE URL CONFIGURATION
// ========================================
if (!defined('BASE_URL')) {
    define('BASE_URL', '/Complaint-System');
}

?>
