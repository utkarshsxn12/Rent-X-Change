<?php
require_once '../config/session.php';
require_once '../config/error_handler.php';
require_once '../config/database.php';
require_once '../models/Booking.php';

// Ensure user is logged in
SessionManager::requireLogin();

// Check if it's a POST request
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../bookings.php');
    exit();
}

// Validate CSRF token
if (!SessionManager::validateCSRF($_POST['csrf_token'] ?? '')) {
    header('Location: ../bookings.php?error=' . urlencode('Invalid request'));
    exit();
}

$booking_id = $_POST['booking_id'] ?? '';
$new_status = $_POST['status'] ?? '';
$user_id = $_SESSION['user_id'];

// Validate inputs
if (empty($booking_id) || empty($new_status)) {
    header('Location: ../bookings.php?error=' . urlencode('Missing required fields'));
    exit();
}

// Valid statuses
$valid_statuses = ['pending', 'accepted', 'rejected', 'completed', 'cancelled'];
if (!in_array($new_status, $valid_statuses)) {
    header('Location: ../bookings.php?error=' . urlencode('Invalid status'));
    exit();
}

try {
    $booking = new Booking($pdo);
    
    // Update the booking status
    $result = $booking->updateBookingStatus($booking_id, $new_status, $user_id);
    
    if ($result['success']) {
        // Log the status update
        $timestamp = date('Y-m-d H:i:s');
        $log_message = "[$timestamp] Booking status updated - ID: $booking_id, New Status: $new_status, Updated by: $user_id\n";
        file_put_contents('../debug.log', $log_message, FILE_APPEND);
        
        header('Location: ../bookings.php?message=' . urlencode('Booking status updated successfully'));
    } else {
        header('Location: ../bookings.php?error=' . urlencode($result['message']));
    }
    
} catch (Exception $e) {
    ErrorHandler::log('Error updating booking status: ' . $e->getMessage());
    header('Location: ../bookings.php?error=' . urlencode('An error occurred while updating the booking'));
}
?>
