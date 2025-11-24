<?php
require_once '../config/session.php';
require_once '../config/error_handler.php';
require_once '../config/database.php';
require_once '../models/Booking.php';

// Ensure user is logged in
SessionManager::requireLogin();

// Check if it's a POST request
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid request method'
    ]);
    exit();
}

// Validate CSRF token
if (!SessionManager::validateCSRF($_POST['csrf_token'] ?? '')) {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid request: CSRF validation failed'
    ]);
    exit();
}

$booking_id = $_POST['booking_id'] ?? '';
$new_status = $_POST['status'] ?? '';
$user_id = $_SESSION['user_id'];

// Validate inputs
if (empty($booking_id) || empty($new_status)) {
    echo json_encode([
        'success' => false,
        'message' => 'Missing required fields'
    ]);
    exit();
}

// Valid statuses
$valid_statuses = ['pending', 'accepted', 'rejected', 'completed', 'cancelled'];
if (!in_array($new_status, $valid_statuses)) {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid status'
    ]);
    exit();
}

try {
    $booking = new Booking($pdo);
    
    // Get booking details to verify ownership
    $booking_details = $booking->getBookingById($booking_id);
    
    if (!$booking_details) {
        echo json_encode([
            'success' => false,
            'message' => 'Booking not found'
        ]);
        exit();
    }
    
    // Check if user is the owner of the product (can accept/reject requests)
    // or the renter (can cancel their own requests)
    $product_owner = $booking_details['product_owner_id'];
    $renter_id = $booking_details['renter_id'];
    
    $can_update = false;
    
    if ($user_id == $product_owner) {
        // Product owner can accept, reject, or mark as completed
        if (in_array($new_status, ['accepted', 'rejected', 'completed'])) {
            $can_update = true;
        }
    } elseif ($user_id == $renter_id) {
        // Renter can cancel their own booking
        if ($new_status == 'cancelled' && $booking_details['status'] == 'pending') {
            $can_update = true;
        }
    }
    
    if (!$can_update) {
        echo json_encode([
            'success' => false,
            'message' => 'You do not have permission to update this booking'
        ]);
        exit();
    }
    
    // Update the booking status
    $result = $booking->updateBookingStatus($booking_id, $new_status, $user_id);
    
    if ($result['success']) {
        // Log the status update
        $timestamp = date('Y-m-d H:i:s');
        $log_message = "[$timestamp] Booking status updated - ID: $booking_id, New Status: $new_status, Updated by: $user_id\n";
        file_put_contents('../debug.log', $log_message, FILE_APPEND);
        
        // Log detailed information for debugging
        $debug_info = "[$timestamp] Booking details: " . json_encode($booking_details) . "\n";
        file_put_contents('../debug.log', $debug_info, FILE_APPEND);
        
        // If product is being rented out, update product availability
        if ($new_status === 'accepted') {
            require_once '../models/Product.php';
            $product = new Product($pdo);
            // Mark product as unavailable for these dates
            $product->updateAvailability(
                $booking_details['product_id'],
                $booking_details['start_date'],
                $booking_details['end_date'],
                false // Set as unavailable
            );
        }
        
        // Return JSON response instead of redirecting
        echo json_encode([
            'success' => true,
            'message' => 'Booking status updated successfully'
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => $result['message']
        ]);
    }
    
} catch (Exception $e) {
    ErrorHandler::log('Error updating booking status: ' . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'An error occurred while updating the booking'
    ]);
}
?>