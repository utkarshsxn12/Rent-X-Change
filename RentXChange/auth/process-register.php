<?php
session_start();
require_once '../config/database.php';
require_once '../config/session.php';
require_once 'auth.php';

// Debug logging
file_put_contents('../debug.log', '[' . date('Y-m-d H:i:s') . '] Registration attempt started' . "\n", FILE_APPEND);
file_put_contents('../debug.log', '[' . date('Y-m-d H:i:s') . '] POST data: ' . print_r($_POST, true) . "\n", FILE_APPEND);
file_put_contents('../debug.log', '[' . date('Y-m-d H:i:s') . '] Session data: ' . print_r($_SESSION, true) . "\n", FILE_APPEND);

// Validate request method
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../register.php?error=' . urlencode('Invalid request method'));
    exit();
}

// Validate CSRF token
if (!isset($_POST['csrf_token']) || !SessionManager::validateCSRF($_POST['csrf_token'])) {
    file_put_contents('../debug.log', '[' . date('Y-m-d H:i:s') . '] CSRF validation failed' . "\n", FILE_APPEND);
    header('Location: ../register.php?error=' . urlencode('Invalid request'));
    exit();
}

// Get and sanitize input
$name = sanitize_input($_POST['name'] ?? '');
$email = sanitize_input($_POST['email'] ?? '');
$phone = sanitize_input($_POST['phone'] ?? '');
$password = $_POST['password'] ?? '';
$confirm_password = $_POST['confirm-password'] ?? '';
$terms = isset($_POST['terms']);

// Validate input
$errors = [];

if (empty($name) || empty($email) || empty($phone) || empty($password) || empty($confirm_password)) {
    $errors[] = 'Please fill in all fields';
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = 'Please enter a valid email address';
}

if (!preg_match('/^[0-9]{10}$/', $phone)) {
    $errors[] = 'Please enter a valid 10-digit phone number';
}

if (strlen($password) < 8) {
    $errors[] = 'Password must be at least 8 characters long';
}

if ($password !== $confirm_password) {
    $errors[] = 'Passwords do not match';
}

if (!$terms) {
    $errors[] = 'Please accept the Terms and Conditions';
}

// If there are validation errors, redirect back with error message
if (!empty($errors)) {
    file_put_contents('../debug.log', '[' . date('Y-m-d H:i:s') . '] Validation errors: ' . print_r($errors, true) . "\n", FILE_APPEND);
    header('Location: ../register.php?error=' . urlencode($errors[0]));
    exit();
}

// Attempt registration
$auth = new Auth($pdo);
$result = $auth->register($name, $email, $password, $phone);

file_put_contents('../debug.log', '[' . date('Y-m-d H:i:s') . '] Registration result: ' . print_r($result, true) . "\n", FILE_APPEND);

if ($result['success']) {
    // Auto-login after registration
    $login_result = $auth->login($email, $password);
    if ($login_result['success']) {
        header('Location: ../index.php?message=' . urlencode('Account created successfully! Welcome to RentXChange.'));
    } else {
        header('Location: ../login.php?success=' . urlencode('Registration successful. Please login.'));
    }
} else {
    header('Location: ../register.php?error=' . urlencode($result['message']));
}
exit();
?>