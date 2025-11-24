<?php
session_start();
require_once '../config/database.php';
require_once '../models/Product.php';

// Check if user is logged in and log session data
$timestamp = date('Y-m-d H:i:s');
file_put_contents('../debug.log', "[$timestamp] Processing product listing - Session data: " . print_r($_SESSION, true) . "\n", FILE_APPEND);

if (!isset($_SESSION['user_id'])) {
    file_put_contents('../debug.log', "[$timestamp] Authentication failed - User not logged in, redirecting to login page" . "\n", FILE_APPEND);
    header('Location: ../login.php?error=' . urlencode('Please login to list a product'));
    exit();
}

file_put_contents('../debug.log', "[$timestamp] Authentication successful - User logged in with ID: {$_SESSION['user_id']}, Name: {$_SESSION['user_name']}, Email: {$_SESSION['user_email']}" . "\n", FILE_APPEND);

// Validate request method
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../list-product.php?error=' . urlencode('Invalid request method'));
    exit();
}

// Validate CSRF token
if (!isset($_POST['csrf_token']) || !validate_csrf_token($_POST['csrf_token'])) {
    header('Location: ../list-product.php?error=' . urlencode('Invalid request'));
    exit();
}

// Get and sanitize input
$title = sanitize_input($_POST['title'] ?? '');
$description = sanitize_input($_POST['description'] ?? '');
$price_per_day = floatval($_POST['price_per_day'] ?? 0);
$available_from = sanitize_input($_POST['available_from'] ?? '');
$available_to = sanitize_input($_POST['available_to'] ?? '');
$location = sanitize_input($_POST['location'] ?? '');
$category = sanitize_input($_POST['category'] ?? '');

// Validate input
$errors = [];

if (empty($title)) {
    $errors[] = 'Product title is required';
}

if (empty($description)) {
    $errors[] = 'Product description is required';
}

if ($price_per_day <= 0) {
    $errors[] = 'Please enter a valid price per day';
}

if (empty($available_from) || empty($available_to)) {
    $errors[] = 'Please select availability dates';
}

if (empty($location)) {
    $errors[] = 'Location is required';
}

if (empty($category)) {
    $errors[] = 'Please select a category';
}

// Validate dates
if (!empty($available_from) && !empty($available_to)) {
    // Log the received dates for debugging
    file_put_contents('../debug.log', "[$timestamp] Date validation - Available from: $available_from, Available to: $available_to\n", FILE_APPEND);
    
    // Parse dates with proper format handling
    $from_date = DateTime::createFromFormat('Y-m-d', $available_from);
    $to_date = DateTime::createFromFormat('Y-m-d', $available_to);
    $today = new DateTime();
    $today->setTime(0, 0, 0); // Set to start of day for fair comparison
    
    // Log parsed dates for debugging
    file_put_contents('../debug.log', "[$timestamp] Parsed dates - From: " . ($from_date ? $from_date->format('Y-m-d') : 'INVALID') . 
                      ", To: " . ($to_date ? $to_date->format('Y-m-d') : 'INVALID') . 
                      ", Today: " . $today->format('Y-m-d') . "\n", FILE_APPEND);
    
    // Log the comparison results
    if ($from_date && $to_date) {
        $from_before_today = $from_date < $today;
        $to_before_from = $to_date < $from_date;
        file_put_contents('../debug.log', "[$timestamp] Date comparisons - From < Today: " . ($from_before_today ? 'TRUE' : 'FALSE') . 
                          ", To < From: " . ($to_before_from ? 'TRUE' : 'FALSE') . "\n", FILE_APPEND);
    }
    
    if (!$from_date || !$to_date) {
        $errors[] = 'Please enter valid dates in YYYY-MM-DD format';
    } else {
        // Allow same-day availability (from_date can be today)
        if ($from_date < $today) {
            $errors[] = 'Available from date cannot be in the past. Please select today or a future date.';
        }
        
        if ($to_date < $from_date) {
            $errors[] = 'Available to date must be after available from date';
        }
    }
}

// Handle image upload
$image_url = '';
if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
    $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
    $max_size = 5 * 1024 * 1024; // 5MB

    if (!in_array($_FILES['image']['type'], $allowed_types)) {
        $errors[] = 'Please upload a valid image file (JPEG, PNG, or GIF)';
    }

    if ($_FILES['image']['size'] > $max_size) {
        $errors[] = 'Image size should not exceed 5MB';
    }

    if (empty($errors)) {
        $upload_dir = '../uploads/products/';
        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }

        $file_extension = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
        $file_name = uniqid() . '.' . $file_extension;
        $upload_path = $upload_dir . $file_name;

        // Log upload attempt
        file_put_contents('../debug.log', "[$timestamp] Upload attempt - File: {$_FILES['image']['name']}, Size: {$_FILES['image']['size']}, Temp: {$_FILES['image']['tmp_name']}\n", FILE_APPEND);
        file_put_contents('../debug.log', "[$timestamp] Upload path: $upload_path, Directory exists: " . (file_exists($upload_dir) ? 'YES' : 'NO') . ", Writable: " . (is_writable($upload_dir) ? 'YES' : 'NO') . "\n", FILE_APPEND);

        if (move_uploaded_file($_FILES['image']['tmp_name'], $upload_path)) {
            $image_url = 'uploads/products/' . $file_name;
            file_put_contents('../debug.log', "[$timestamp] Upload successful - URL: $image_url\n", FILE_APPEND);
        } else {
            $upload_error = error_get_last();
            file_put_contents('../debug.log', "[$timestamp] Upload failed - Error: " . print_r($upload_error, true) . "\n", FILE_APPEND);
            $errors[] = 'Failed to upload image: ' . ($upload_error['message'] ?? 'Unknown error');
        }
    }
} else {
    $errors[] = 'Please upload a product image';
}

// If there are validation errors, redirect back with error message
if (!empty($errors)) {
    header('Location: ../list-product.php?error=' . urlencode($errors[0]));
    exit();
}

// Prepare product data
$product_data = [
    'title' => $title,
    'description' => $description,
    'price_per_day' => $price_per_day,
    'image_url' => $image_url,
    'available_from' => $available_from,
    'available_to' => $available_to,
    'location' => $location,
    'category' => $category
];

// Log the data being sent
file_put_contents('../debug.log', 'User ID: ' . $_SESSION['user_id'] . "\n", FILE_APPEND);
file_put_contents('../debug.log', 'Product Data: ' . print_r($product_data, true) . "\n", FILE_APPEND);

try {
    // Create product instance and list the product
    $product = new Product($pdo);
    $result = $product->createProduct($_SESSION['user_id'], $product_data);
    
    file_put_contents('../debug.log', 'Result: ' . print_r($result, true) . "\n", FILE_APPEND);
    
    if ($result['success']) {
        header('Location: ../my-listings.php?message=' . urlencode('Product listed successfully'));
    } else {
        header('Location: ../list-product.php?error=' . urlencode($result['message']));
    }
} catch (Exception $e) {
    file_put_contents('../debug.log', 'Error: ' . $e->getMessage() . "\n", FILE_APPEND);
    header('Location: ../list-product.php?error=' . urlencode('An error occurred while saving the product'));
}
exit();
?>