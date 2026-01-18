<?php
// Robust logout: clear session and redirect using absolute BASE_URL
require_once dirname(__DIR__) . '/config.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
	session_start();
}

// Clear all session data
$_SESSION = [];
if (ini_get('session.use_cookies')) {
	$params = session_get_cookie_params();
	setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
}
session_destroy();

// Absolute redirect to login
header('Location: ' . BASE_URL . '/login_create_forgot_Account/login.php');
exit;
?>
