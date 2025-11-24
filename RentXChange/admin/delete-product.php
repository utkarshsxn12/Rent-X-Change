<?php
session_start();
require_once '../config/database.php';
require_once '../models/Product.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || !is_admin()) {
    echo json_encode([
        'success' => false,
        'message' => 'Unauthorized access'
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

// Validate CSRF token
if (!isset($_POST['csrf_token']) || !validate_csrf_token($_POST['csrf_token'])) {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid request'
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

try {
    // Get product details
    $product = new Product($pdo);
    $product_details = $product->getProduct($product_id);

    if (!$product_details) {
        echo json_encode([
            'success' => false,
            'message' => 'Product not found'
        ]);
        exit();
    }

    // Start transaction
    $pdo->beginTransaction();

    // Cancel active bookings for this product
    $stmt = $pdo->prepare(
        "UPDATE bookings 
         SET status = 'cancelled' 
         WHERE product_id = ? 
         AND status IN ('pending', 'confirmed')"
    );
    $stmt->execute([$product_id]);

    // Soft delete the product
    $result = $product->deleteProduct($product_id, $_SESSION['user_id']);

    if ($result['success']) {
        // Delete product image if exists
        if (!empty($product_details['image_url'])) {
            $image_path = '../' . $product_details['image_url'];
            if (file_exists($image_path)) {
                unlink($image_path);
            }
        }

        // Commit transaction
        $pdo->commit();

        echo json_encode([
            'success' => true,
            'message' => 'Product deleted successfully'
        ]);
    } else {
        throw new Exception($result['message']);
    }
} catch (Exception $e) {
    // Rollback transaction
    $pdo->rollBack();

    echo json_encode([
        'success' => false,
        'message' => 'Failed to delete product: ' . $e->getMessage()
    ]);
}
exit();
?>