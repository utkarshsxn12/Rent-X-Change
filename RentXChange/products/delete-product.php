<?php
session_start();
require_once '../config/database.php';
require_once '../models/Product.php';

// Set header to return JSON response
header('Content-Type: application/json');

// Log the request
file_put_contents('../debug.log', '[' . date('Y-m-d H:i:s') . '] Delete product request received\n', FILE_APPEND);

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode([
        'success' => false,
        'message' => 'Please login to delete a product'
    ]);
    exit();
}

// Validate request method
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid request method'
    ]);
    exit();
}

// Get and validate product ID
$product_id = intval($_POST['product_id'] ?? 0);

if ($product_id <= 0) {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid product ID'
    ]);
    exit();
}

// Initialize Product class
$product = new Product();

// Get product details to verify ownership
$product_details = $product->getProduct($product_id);

if (!$product_details) {
    echo json_encode([
        'success' => false,
        'message' => 'Product not found'
    ]);
    exit();
}

// Verify product ownership
if ($product_details['user_id'] !== $_SESSION['user_id']) {
    echo json_encode([
        'success' => false,
        'message' => 'You do not have permission to delete this product'
    ]);
    exit();
}

// Check if product has active bookings
$has_active_bookings = $product->hasActiveBookings($product_id);

if ($has_active_bookings) {
    echo json_encode([
        'success' => false,
        'message' => 'Cannot delete product with active bookings'
    ]);
    exit();
}

// Delete product
try {
    // Start transaction
    $pdo->beginTransaction();

    // Soft delete the product
    $result = $product->deleteProduct($product_id, $_SESSION['user_id']);

    if ($result) {
        // Delete product image if exists
        if (!empty($product_details['image_url'])) {
            $image_path = '../' . $product_details['image_url'];
            if (file_exists($image_path)) {
                unlink($image_path);
            }
        }

        // Commit transaction
        $pdo->commit();
        
        // Log successful deletion
        file_put_contents('../debug.log', '[' . date('Y-m-d H:i:s') . '] Product ' . $product_id . ' deleted successfully\n', FILE_APPEND);

        echo json_encode([
            'success' => true,
            'message' => 'Product deleted successfully'
        ]);
    } else {
        throw new Exception('Failed to delete product');
    }
} catch (PDOException $e) {
    // Rollback transaction
    $pdo->rollBack();
    
    // Log database error
    file_put_contents('../debug.log', '[' . date('Y-m-d H:i:s') . '] Database error in delete-product.php: ' . $e->getMessage() . '\n', FILE_APPEND);

    echo json_encode([
        'success' => false,
        'message' => 'A database error occurred'
    ]);
} catch (Exception $e) {
    // Rollback transaction
    $pdo->rollBack();
    
    // Log general error
    file_put_contents('../debug.log', '[' . date('Y-m-d H:i:s') . '] Error in delete-product.php: ' . $e->getMessage() . '\n', FILE_APPEND);

    echo json_encode([
        'success' => false,
        'message' => 'Failed to delete product: ' . $e->getMessage()
    ]);
}
exit();
?>