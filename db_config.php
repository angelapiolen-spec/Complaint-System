<?php
// ========================================
// UNIFIED DATABASE CONNECTION FILE
// File: db_config.php
// ========================================

// Configure sqlsrv to NOT treat warnings as errors
sqlsrv_configure("WarningsReturnAsErrors", 0);

$serverName = isset($GLOBALS['SQL_SERVER']) && $GLOBALS['SQL_SERVER'] ? $GLOBALS['SQL_SERVER'] : "localhost\\SQLEXPRESS";
$databaseName = isset($GLOBALS['SQL_DATABASE']) && $GLOBALS['SQL_DATABASE'] ? $GLOBALS['SQL_DATABASE'] : "complaint_db";

function tryWindowsAuth($serverName, $databaseName) {
    $opts = array(
        "Database" => $databaseName
    );
    $conn = sqlsrv_connect($serverName, $opts);
    
    // Even if there are warnings, check if connection is valid
    if ($conn !== false) {
        return $conn;
    }
    
    return false;
}

function trySqlAuth($serverName, $databaseName) {
    $opts = array(
        "Database" => $databaseName,
        "UID" => "complaint_user",
        "PWD" => "ComplaintApp@2026"
    );
    $conn = sqlsrv_connect($serverName, $opts);
    
    if ($conn !== false) {
        return $conn;
    }
    
    return false;
}

// Try Windows Authentication first
$conn = tryWindowsAuth($serverName, $databaseName);

if ($conn === false) {
    // Try SQL Authentication as fallback
    $conn = trySqlAuth($serverName, $databaseName);
    
    if ($conn === false) {
        // Both failed, show error
        $winErrors = sqlsrv_errors(SQLSRV_ERR_ERRORS); // Only errors, not warnings
        $sqlErrors = sqlsrv_errors(SQLSRV_ERR_ERRORS);
        
        echo "<!DOCTYPE html>
        <html>
        <head>
            <title>Database Connection Error</title>
            <style>
                body { font-family: Arial, sans-serif; padding: 20px; background: #f5f5f5; }
                .error-box { background: white; padding: 20px; border-left: 4px solid #d32f2f; margin: 20px 0; }
                .error-title { color: #d32f2f; font-size: 20px; margin-bottom: 10px; }
            </style>
        </head>
        <body>
            <div class='error-box'>
                <div class='error-title'>⚠️ Database Connection Failed</div>
                <p>Unable to connect to SQL Server.</p>
                <p>Server: <code>{$serverName}</code> | Database: <code>{$databaseName}</code></p>
                <p><strong>Please check:</strong></p>
                <ul>
                    <li>SQL Server is running</li>
                    <li>Database '{$databaseName}' exists</li>
                    <li>Windows user has access rights</li>
                </ul>
            </div>
        </body>
        </html>";
        die();
    }
}

// Connection successful!
$GLOBALS['DEMO_MODE'] = false;

// ========================================
// HELPER FUNCTIONS
// ========================================

if (!function_exists('closeConnection')) {
    function closeConnection($conn) {
        if ($conn) {
            sqlsrv_close($conn);
        }
    }
}

if (!function_exists('executeQuery')) {
    function executeQuery($conn, $query, $params = array()) {
        if (!$conn) {
            die("<div style='color: red; padding: 10px;'>Error: No database connection available</div>");
        }
        
        $stmt = sqlsrv_query($conn, $query, $params);
        
        if ($stmt === false) {
            die("<div style='color: red; padding: 10px; background: #ffe6e6; border: 1px solid red; margin: 10px;'>
                <strong>Query Error:</strong><br>" . print_r(sqlsrv_errors(), true) . "
            </div>");
        }
        
        return $stmt;
    }
}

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

if (!function_exists('getSingleRow')) {
    function getSingleRow($conn, $query, $params = array()) {
        $stmt = executeQuery($conn, $query, $params);
        $row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);
        sqlsrv_free_stmt($stmt);
        return $row;
    }
}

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