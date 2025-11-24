<?php
// Configure session settings
ini_set('session.cookie_lifetime', 0);
ini_set('session.use_strict_mode', 1);
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
ini_set('session.cookie_samesite', 'Lax');

session_start();

// Debug session information before logout
file_put_contents('../debug.log', '[' . date('Y-m-d H:i:s') . '] Logout - Session ID before logout: ' . session_id() . "\n", FILE_APPEND);
file_put_contents('../debug.log', '[' . date('Y-m-d H:i:s') . '] Logout - Session data before logout: ' . print_r($_SESSION, true) . "\n", FILE_APPEND);

// Clear session data
$_SESSION = array();

// Delete session cookie
if (isset($_COOKIE[session_name()])) {
    setcookie(session_name(), '', time() - 3600, '/');
}

// Clear remember-me cookie if it exists
if (isset($_COOKIE['remember_token'])) {
    setcookie('remember_token', '', time() - 3600, '/');
}

// Destroy session
session_destroy();

// Debug session status after logout
file_put_contents('../debug.log', '[' . date('Y-m-d H:i:s') . '] Logout - Session destroyed\n', FILE_APPEND);

// Redirect to index page
header('Location: ../index.php');
exit();