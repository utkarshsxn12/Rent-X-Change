<?php
// Configure session settings
ini_set('session.cookie_lifetime', 0);
ini_set('session.use_strict_mode', 1);
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
ini_set('session.cookie_samesite', 'Lax');

session_start();
require_once '../config/database.php';
require_once 'auth.php';

// Debug session information
file_put_contents('../debug.log', '[' . date('Y-m-d H:i:s') . '] Login process - Session ID: ' . session_id() . "\n", FILE_APPEND);

// Initialize Auth class with PDO connection
$auth = new Auth($pdo);

// Validate request method
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../login.php?error=' . urlencode('Invalid request method'));
    exit();
}

// Validate CSRF token
if (!isset($_POST['csrf_token']) || !validate_csrf_token($_POST['csrf_token'])) {
    header('Location: ../login.php?error=' . urlencode('Invalid request'));
    exit();
}

// Get and sanitize input
$email = sanitize_input($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';
$remember = isset($_POST['remember-me']);

// Validate input
if (empty($email) || empty($password)) {
    header('Location: ../login.php?error=' . urlencode('Please fill in all fields'));
    exit();
}

// Attempt login
$result = $auth->login($email, $password);

if ($result['success']) {
    // Set remember-me cookie if requested
    if ($remember) {
        $token = generate_token();
        setcookie('remember_token', $token, time() + (86400 * 30), '/', '', true, true); // 30 days
        
        // Store token in database (you'll need to add a remember_token column to users table)
        try {
            $stmt = $pdo->prepare("UPDATE users SET remember_token = ? WHERE email = ?");
            $stmt->execute([$token, $email]);
        } catch (PDOException $e) {
            // Log error but continue
        }
    }
    
    // Redirect to landing page after successful login
    header('Location: ../index.php?message=' . urlencode('Login successful! Welcome back.'));
    exit();
} else {
    header('Location: ../login.php?error=' . urlencode($result['message']));
    exit();
}
?>