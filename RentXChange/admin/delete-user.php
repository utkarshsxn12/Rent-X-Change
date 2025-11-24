<?php
session_start();
require_once '../config/database.php';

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

// Get and validate user ID
$user_id = intval($_POST['user_id'] ?? 0);

if ($user_id <= 0) {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid user ID'
    ]);
    exit();
}

// Prevent deleting admin user
if ($user_id === $_SESSION['user_id']) {
    echo json_encode([
        'success' => false,
        'message' => 'Cannot delete admin user'
    ]);
    exit();
}

try {
    // Start transaction
    $pdo->beginTransaction();

    // Soft delete user's products
    $stmt = $pdo->prepare(
        "UPDATE products 
         SET deleted_at = NOW() 
         WHERE user_id = ? 
         AND deleted_at IS NULL"
    );
    $stmt->execute([$user_id]);

    // Cancel user's active bookings
    $stmt = $pdo->prepare(
        "UPDATE bookings 
         SET status = 'cancelled' 
         WHERE (renter_id = ? OR product_id IN (SELECT id FROM products WHERE user_id = ?)) 
         AND status = 'confirmed'"
    );
    $stmt->execute([$user_id, $user_id]);

    // Soft delete user
    $stmt = $pdo->prepare(
        "UPDATE users 
         SET deleted_at = NOW() 
         WHERE id = ? 
         AND deleted_at IS NULL"
    );
    $result = $stmt->execute([$user_id]);

    if ($result) {
        // Commit transaction
        $pdo->commit();

        echo json_encode([
            'success' => true,
            'message' => 'User deleted successfully'
        ]);
    } else {
        throw new Exception('Failed to delete user');
    }
} catch (Exception $e) {
    // Rollback transaction
    $pdo->rollBack();

    echo json_encode([
        'success' => false,
        'message' => 'Failed to delete user: ' . $e->getMessage()
    ]);
}
exit();
?>