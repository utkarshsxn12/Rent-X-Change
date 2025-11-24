<?php
// Error handling utility
class ErrorHandler {
    
    private static $log_file = '../debug.log';
    
    public static function init() {
        // Set error reporting
        error_reporting(E_ALL);
        ini_set('display_errors', 1); // Show errors in development
        ini_set('log_errors', 1);
        
        // Set custom error handler
        set_error_handler([self::class, 'handleError']);
        set_exception_handler([self::class, 'handleException']);
        register_shutdown_function([self::class, 'handleFatalError']);
    }
    
    public static function handleError($errno, $errstr, $errfile, $errline) {
        $timestamp = date('Y-m-d H:i:s');
        $error_message = "[$timestamp] Error [$errno]: $errstr in $errfile on line $errline\n";
        
        // Log error
        file_put_contents(self::$log_file, $error_message, FILE_APPEND);
        
        // Don't display errors, let PHP handle them normally
        return false; // Let PHP handle the error
    }
    
    public static function handleException($exception) {
        $timestamp = date('Y-m-d H:i:s');
        $error_message = "[$timestamp] Exception: " . $exception->getMessage() . 
                        " in " . $exception->getFile() . 
                        " on line " . $exception->getLine() . "\n";
        
        // Log exception
        file_put_contents(self::$log_file, $error_message, FILE_APPEND);
        
        // Re-throw the exception to let PHP handle it
        throw $exception;
    }
    
    public static function handleFatalError() {
        $error = error_get_last();
        if ($error !== null && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR])) {
            $timestamp = date('Y-m-d H:i:s');
            $error_message = "[$timestamp] Fatal Error: " . $error['message'] . 
                            " in " . $error['file'] . 
                            " on line " . $error['line'] . "\n";
            
            // Log fatal error
            file_put_contents(self::$log_file, $error_message, FILE_APPEND);
        }
    }
    
    public static function log($message, $level = 'INFO') {
        $timestamp = date('Y-m-d H:i:s');
        $log_entry = "[$timestamp] [$level] $message\n";
        
        // Try to write to debug.log, but don't fail if we can't
        $log_file = __DIR__ . '/../debug.log';
        if (is_writable(dirname($log_file)) || is_writable($log_file)) {
            file_put_contents($log_file, $log_entry, FILE_APPEND);
        }
    }
    
    public static function redirectWithError($url, $message) {
        header('Location: ' . $url . '?error=' . urlencode($message));
        exit();
    }
    
    public static function redirectWithSuccess($url, $message) {
        header('Location: ' . $url . '?success=' . urlencode($message));
        exit();
    }
    
    public static function jsonError($message, $code = 400) {
        http_response_code($code);
        echo json_encode([
            'success' => false,
            'message' => $message
        ]);
        exit();
    }
    
    public static function jsonSuccess($data = [], $message = 'Success') {
        echo json_encode([
            'success' => true,
            'message' => $message,
            'data' => $data
        ]);
        exit();
    }
}

// Initialize error handling
ErrorHandler::init();
?> 