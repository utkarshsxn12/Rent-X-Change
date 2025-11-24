<?php
session_start();
require_once '../config/database.php';
require_once '../models/Product.php';

// Check if user is logged in
if (!isLoggedIn()) {
    header('Location: ../login.php?error=' . urlencode('Please log in to update products'));
    exit;
}

// Validate request method
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../my-listings.php?error=' . urlencode('Invalid request method'));
    exit;
}

// Validate product ID
if (!isset($_POST['product_id']) || !is_numeric($_POST['product_id'])) {
    header('Location: ../my-listings.php?error=' . urlencode('Invalid product ID'));
    exit;
}

$product_id = intval($_POST['product_id']);
$user_id = getCurrentUserId();

try {
    // Initialize Product class
    $product = new Product();
    
    // Verify product ownership
    $product_details = $product->getProduct($product_id);
    if (!$product_details) {
        throw new Exception('Product not found');
    }
    
    if ($product_details['user_id'] != $user_id) {
        throw new Exception('You do not have permission to update this product');
    }
    
    // Validate required fields
    $required_fields = ['title', 'description', 'price_per_day', 'available_from', 'available_to', 'location', 'category'];
    foreach ($required_fields as $field) {
        if (!isset($_POST[$field]) || empty($_POST[$field])) {
            throw new Exception($field . ' is required');
        }
    }
    
    // Sanitize and validate input
    $title = filter_var($_POST['title'], FILTER_SANITIZE_STRING);
    $description = filter_var($_POST['description'], FILTER_SANITIZE_STRING);
    $price_per_day = filter_var($_POST['price_per_day'], FILTER_VALIDATE_FLOAT);
    $location = filter_var($_POST['location'], FILTER_SANITIZE_STRING);
    $category = filter_var($_POST['category'], FILTER_SANITIZE_STRING);
    
    // Validate dates
    $available_from = $_POST['available_from'];
    $available_to = $_POST['available_to'];
    
    if (!validateDate($available_from) || !validateDate($available_to)) {
        throw new Exception('Invalid date format');
    }
    
    if (strtotime($available_from) > strtotime($available_to)) {
        throw new Exception('Available From date must be before Available To date');
    }
    
    // Handle image upload if provided
    $image_url = $product_details['image_url']; // Keep existing image by default
    
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
        $max_size = 5 * 1024 * 1024; // 5MB
        
        if (!in_array($_FILES['image']['type'], $allowed_types)) {
            throw new Exception('Invalid image type. Allowed types: JPG, PNG, GIF');
        }
        
        if ($_FILES['image']['size'] > $max_size) {
            throw new Exception('Image size too large. Maximum size: 5MB');
        }
        
        $upload_dir = '../uploads/';
        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        
        $file_extension = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
        $new_filename = uniqid('product_') . '.' . $file_extension;
        $upload_path = $upload_dir . $new_filename;
        
        if (move_uploaded_file($_FILES['image']['tmp_name'], $upload_path)) {
            $image_url = 'uploads/' . $new_filename;
        } else {
            throw new Exception('Failed to upload image');
        }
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
    
    // Update the product
    if ($product->updateProduct($product_id, $product_data)) {
        header('Location: ../my-listings.php?success=' . urlencode('Product updated successfully'));
    } else {
        throw new Exception('Failed to update product');
    }
    
} catch (Exception $e) {
    header('Location: edit-product.php?id=' . $product_id . '&error=' . urlencode($e->getMessage()));
}