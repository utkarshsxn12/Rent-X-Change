<?php
session_start();
require_once '../config/database.php';
require_once '../models/Product.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode([
        'success' => false,
        'message' => 'Please login to flag product'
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
$reason = sanitize_input($_POST['reason'] ?? '');

if ($product_id <= 0) {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid product ID'
    ]);
    exit();
}

if (empty($reason)) {
    echo json_encode([
        'success' => false,
        'message' => 'Please provide a reason for flagging'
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

// Prevent owner from flagging their own product
if ($product_details['user_id'] === $_SESSION['user_id']) {
    echo json_encode([
        'success' => false,
        'message' => 'You cannot flag your own product'
    ]);
    exit();
}

try {
    // Update product flag status
    $stmt = $pdo->prepare(
        "UPDATE products 
         SET is_flagged = 1,
             flag_reason = ?,
             flag_user_id = ?,
             updated_at = NOW() 
         WHERE id = ?"
    );
    $result = $stmt->execute([$reason, $_SESSION['user_id'], $product_id]);

    if ($result) {
        // TODO: Send notification to admin and product owner

        echo json_encode([
            'success' => true,
            'message' => 'Product flagged successfully'
        ]);
    } else {
        throw new Exception('Failed to flag product');
    }
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Failed to flag product: ' . $e->getMessage()
    ]);
}
exit();
?>