<?php
// Session management utility
class SessionManager {
    
    private static $initialized = false;
    
    public static function init() {
        if (self::$initialized) {
            return;
        }
        
        // Only configure session settings if session hasn't started
        if (session_status() === PHP_SESSION_NONE) {
            // Configure session settings for security
            ini_set('session.cookie_lifetime', 0);
            ini_set('session.use_strict_mode', 1);
            ini_set('session.cookie_httponly', 1);
            ini_set('session.use_only_cookies', 1);
            ini_set('session.cookie_samesite', 'Lax');
            ini_set('session.gc_maxlifetime', 3600); // 1 hour
            
            // Start session
            session_start();
        }
        
        // Regenerate session ID periodically for security
        if (!isset($_SESSION['last_regeneration'])) {
            $_SESSION['last_regeneration'] = time();
        } elseif (time() - $_SESSION['last_regeneration'] > 300) { // 5 minutes
            session_regenerate_id(true);
            $_SESSION['last_regeneration'] = time();
        }
        
        // Generate CSRF token if not exists
        if (!isset($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        
        self::$initialized = true;
    }
    
    public static function isLoggedIn() {
        return isset($_SESSION['user_id']);
    }
    
    public static function isAdmin() {
        return isset($_SESSION['is_admin']) && $_SESSION['is_admin'] === true;
    }
    
    public static function getUserId() {
        return $_SESSION['user_id'] ?? null;
    }
    
    public static function getUserName() {
        return $_SESSION['user_name'] ?? '';
    }
    
    public static function getUserEmail() {
        return $_SESSION['user_email'] ?? '';
    }
    
    public static function requireLogin() {
        if (!self::isLoggedIn()) {
            header('Location: login.php?error=' . urlencode('Please login to access this page'));
            exit();
        }
    }
    
    public static function requireAdmin() {
        self::requireLogin();
        if (!self::isAdmin()) {
            header('Location: index.php?error=' . urlencode('Access denied. Admin privileges required.'));
            exit();
        }
    }
    
    public static function setMessage($message, $type = 'success') {
        $_SESSION['message'] = $message;
        $_SESSION['message_type'] = $type;
    }
    
    public static function getMessage() {
        $message = $_SESSION['message'] ?? '';
        $type = $_SESSION['message_type'] ?? 'success';
        
        // Clear the message after retrieving
        unset($_SESSION['message'], $_SESSION['message_type']);
        
        return ['message' => $message, 'type' => $type];
    }
    
    public static function logout() {
        session_unset();
        session_destroy();
        
        // Clear remember-me cookie if exists
        if (isset($_COOKIE['remember_token'])) {
            setcookie('remember_token', '', time() - 3600, '/');
        }
    }
    
    public static function validateCSRF($token) {
        return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
    }
    
    public static function getCSRFToken() {
        return $_SESSION['csrf_token'] ?? '';
    }
}

// Initialize session management
SessionManager::init();
?> 