<?php
session_start();
require_once '../config/database.php';
require_once '../models/Booking.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode([
        'success' => false,
        'message' => 'Please login to cancel booking'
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
require_once '../config/session.php';
if (!isset($_POST['csrf_token']) || !SessionManager::validateCSRF($_POST['csrf_token'])) {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid security token'
    ]);
    exit();
}

// Get and validate booking ID
$booking_id = intval($_POST['booking_id'] ?? 0);

if ($booking_id <= 0) {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid booking ID'
    ]);
    exit();
}

// Initialize booking object
$booking = new Booking($pdo);

// Initialize product object
require_once '../models/Product.php';
$product = new Product($pdo);

// Get booking details
$booking_details = $booking->getBookingById($booking_id);

if (!$booking_details) {
    echo json_encode([
        'success' => false,
        'message' => 'Booking not found'
    ]);
    exit();
}

// Verify ownership (only renter can cancel)
if ($booking_details['renter_id'] !== $_SESSION['user_id']) {
    echo json_encode([
        'success' => false,
        'message' => 'You do not have permission to cancel this booking'
    ]);
    exit();
}

// Check if booking can be cancelled
if ($booking_details['status'] !== 'accepted' && $booking_details['status'] !== 'pending') {
    echo json_encode([
        'success' => false,
        'message' => 'Only pending or accepted bookings can be cancelled'
    ]);
    exit();
}

// Check cancellation deadline (24 hours before start date)
// Temporarily disable this check to allow cancellations at any time
/*
$start_date = new DateTime($booking_details['start_date']);
$now = new DateTime();
$time_diff = $start_date->getTimestamp() - $now->getTimestamp();

if ($time_diff < 86400) { // 24 hours in seconds
    echo json_encode([
        'success' => false,
        'message' => 'Bookings can only be cancelled at least 24 hours before start date'
    ]);
    exit();
}
*/

try {
    // Start transaction
    $pdo->beginTransaction();

    // Cancel booking
    $result = $booking->cancelBooking($booking_id, $_SESSION['user_id']);

    if ($result['success']) {
        // Update product availability
        $product->clearAvailability(
            $booking_details['product_id'],
            $booking_details['start_date'],
            $booking_details['end_date']
        );

        // Process refund if payment was made
        if ($booking_details['payment_status'] === 'paid') {
            // TODO: Implement refund logic through payment gateway
            // For now, just mark as refund pending
            $booking->updatePaymentStatus($booking_id, 'refund_pending');
        }

        // Commit transaction
        $pdo->commit();

        // TODO: Send notification to owner about cancellation

        echo json_encode([
            'success' => true,
            'message' => 'Booking cancelled successfully'
        ]);
    } else {
        throw new Exception(isset($result['message']) && !empty($result['message']) ? $result['message'] : 'Failed to cancel booking');
    }
} catch (Exception $e) {
    // Rollback transaction
    $pdo->rollBack();

    echo json_encode([
        'success' => false,
        'message' => 'Failed to cancel booking: ' . $e->getMessage()
    ]);
}
exit();
?>