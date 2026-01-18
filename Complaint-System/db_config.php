<?php
// ========================================
// UNIFIED DATABASE CONNECTION FILE
// File: db_config.php
// ========================================

$serverName = isset($GLOBALS['SQL_SERVER']) && $GLOBALS['SQL_SERVER'] ? $GLOBALS['SQL_SERVER'] : "localhost\\SQLEXPRESS";
$databaseName = isset($GLOBALS['SQL_DATABASE']) && $GLOBALS['SQL_DATABASE'] ? $GLOBALS['SQL_DATABASE'] : "complaint_db";

function trySqlAuth($serverName, $databaseName) {
    $opts = array(
        "Database" => $databaseName,
        "UID" => "complaint_user",
        "PWD" => "ComplaintApp@2026",
        "TrustServerCertificate" => true,
        "Encrypt" => false,
        "CharacterSet" => "UTF-8",
        "MultipleActiveResultSets" => true,
    );
    return sqlsrv_connect($serverName, $opts);
}

function tryWindowsAuth($serverName, $databaseName) {
    $opts = array(
        "Database" => $databaseName,
        "TrustServerCertificate" => true,
        "Encrypt" => false,
        "CharacterSet" => "UTF-8",
        "MultipleActiveResultSets" => true,
    );
    return sqlsrv_connect($serverName, $opts);
}

$conn = trySqlAuth($serverName, $databaseName);
if (!$conn) {
    $GLOBALS['DB_ERROR_SQLAUTH'] = sqlsrv_errors();
    $conn = tryWindowsAuth($serverName, $databaseName);
    if (!$conn) {
        $GLOBALS['DB_ERROR_WINAUTH'] = sqlsrv_errors();
    }
}

// Mode flag
$GLOBALS['DEMO_MODE'] = $conn ? false : true;

// ========================================
// HELPER FUNCTIONS
// ========================================

// Function to safely close connection
if (!function_exists('closeConnection')) {
    function closeConnection($conn) {
        if ($conn) {
            sqlsrv_close($conn);
        }
    }
}

// Function to execute query and return statement
if (!function_exists('executeQuery')) {
    function executeQuery($conn, $query, $params = array()) {
        $stmt = sqlsrv_query($conn, $query, $params);
        
        if ($stmt === false) {
            die("<div style='color: red; padding: 10px; background: #ffe6e6; border: 1px solid red; margin: 10px;'>
                <strong>Query Error:</strong><br>" . print_r(sqlsrv_errors(), true) . "
            </div>");
        }
        
        return $stmt;
    }
}

// Function to get all rows from query
if (!function_exists('getAllRows')) {
    function getAllRows($conn, $query, $params = array()) {
        $stmt = executeQuery($conn, $query, $params);
        $results = array();
        
        while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
            $results[] = $row;
        }
        
        sqlsrv_free_stmt($stmt);
        return $results;
    }
}

// Function to get single row
if (!function_exists('getSingleRow')) {
    function getSingleRow($conn, $query, $params = array()) {
        $stmt = executeQuery($conn, $query, $params);
        $row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);
        sqlsrv_free_stmt($stmt);
        return $row;
    }
}

// Function to format datetime for display
if (!function_exists('formatDate')) {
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
}

?>