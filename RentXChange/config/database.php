<?php
// Database configuration
$host = '127.0.0.1:3306';
$dbname = 'rentxchange';
$username = 'root';
$password = '';

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

try {
    // Log connection attempt with timestamp
    $timestamp = date('Y-m-d H:i:s');
    file_put_contents(__DIR__ . '/../debug.log', "[$timestamp] Attempting database connection..." . "\n", FILE_APPEND);
    file_put_contents(__DIR__ . '/../debug.log', "[$timestamp] Connection params - Host: $host, Database: $dbname, Username: $username" . "\n", FILE_APPEND);
    
    // Create PDO instance with explicit port and better options
    $dsn = "mysql:host=$host;dbname=$dbname;charset=utf8mb4";
    file_put_contents(__DIR__ . '/../debug.log', "[$timestamp] DSN: $dsn" . "\n", FILE_APPEND);
    
    $pdo = new PDO($dsn, $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::ATTR_PERSISTENT => true, // Enable persistent connections
        PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4"
    ]);
    
    // Test the connection
    $stmt = $pdo->query('SELECT 1');
    if ($stmt->fetchColumn() == 1) {
        file_put_contents(__DIR__ . '/../debug.log', "[$timestamp] Database connection test successful" . "\n", FILE_APPEND);
    }
    
    // Log successful connection
    file_put_contents(__DIR__ . '/../debug.log', "[$timestamp] Database connection established successfully" . "\n", FILE_APPEND);
    
} catch(PDOException $e) {
    // Log connection error
    file_put_contents(__DIR__ . '/../debug.log', 'Database connection failed: ' . $e->getMessage() . "\n", FILE_APPEND);
    
    // Handle connection error
    die("Connection failed: " . $e->getMessage());
}

// Function to sanitize input data
function sanitize_input($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

// Function to generate secure random token
function generate_token($length = 32) {
    return bin2hex(random_bytes($length));
}

// Function to validate date format
function validate_date($date) {
    $d = DateTime::createFromFormat('Y-m-d', $date);
    return $d && $d->format('Y-m-d') === $date;
}

// Function to check if user is logged in
function is_logged_in() {
    return isset($_SESSION['user_id']);
}

// Function to get current user ID
function get_current_user_id() {
    return $_SESSION['user_id'] ?? null;
}

// Function to check if user is admin
function is_admin() {
    return isset($_SESSION['is_admin']) && $_SESSION['is_admin'] === true;
}

// Function to redirect with message
function redirect_with_message($url, $message, $type = 'success') {
    $_SESSION['message'] = $message;
    $_SESSION['message_type'] = $type;
    header("Location: $url");
    exit();
}

// Function to get user by ID
function get_user_by_id($user_id) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("SELECT id, name, email, phone, is_admin FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        return $stmt->fetch();
    } catch (PDOException $e) {
        return null;
    }
}

// Function to validate CSRF token
function validate_csrf_token($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

// Function to generate CSRF token
function generate_csrf_token() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}
?>