<?php
session_start();
require_once '../config/database.php';
require_once '../models/Product.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || !isset($_SESSION['is_admin']) || !$_SESSION['is_admin']) {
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

// Get and validate product ID
$product_id = intval($_POST['product_id'] ?? 0);

if ($product_id <= 0) {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid product ID'
    ]);
    exit();
}

// Get product details
$product_details = $product->getProduct($product_id);

if (!$product_details) {
    echo json_encode([
        'success' => false,
        'message' => 'Product not found'
    ]);
    exit();
}

// Check if product is actually flagged
if (!$product_details['is_flagged']) {
    echo json_encode([
        'success' => false,
        'message' => 'Product is not flagged'
    ]);
    exit();
}

try {
    // Update product flag status
    $stmt = $pdo->prepare(
        "UPDATE products 
         SET is_flagged = 0, 
             updated_at = NOW() 
         WHERE id = ?"
    );
    $result = $stmt->execute([$product_id]);

    if ($result) {
        // TODO: Send notification to product owner

        echo json_encode([
            'success' => true,
            'message' => 'Product unflagged successfully'
        ]);
    } else {
        throw new Exception('Failed to unflag product');
    }
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Failed to unflag product: ' . $e->getMessage()
    ]);
}
exit();
?>