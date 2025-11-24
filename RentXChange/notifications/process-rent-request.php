<?php
require_once '../config/session.php';
require_once '../config/error_handler.php';
require_once '../config/database.php';
require_once '../models/Booking.php';

// Ensure user is logged in
SessionManager::requireLogin();

header('Content-Type: application/json');

$user_id = $_SESSION['user_id'];
$action = $_POST['action'] ?? '';
$booking_id = $_POST['booking_id'] ?? '';
$new_status = $_POST['status'] ?? '';

try {
    $booking = new Booking($pdo);
    
    switch ($action) {
        case 'update_status':
            // Update booking status
            $result = $booking->updateBookingStatus($booking_id, $new_status, $user_id);
            
            if ($result['success']) {
                // Get booking details for notification
                $booking_details = $booking->getBookingById($booking_id);
                
                if ($booking_details) {
                    $product_owner = $booking_details['product_owner_id'];
                    $renter_id = $booking_details['renter_id'];
                    
                    // Log the action
                    $timestamp = date('Y-m-d H:i:s');
                    $log_message = "[$timestamp] Booking status updated - ID: $booking_id, Status: $new_status, Updated by: $user_id\n";
                    file_put_contents('../debug.log', $log_message, FILE_APPEND);
                    
                    echo json_encode([
                        'success' => true,
                        'message' => 'Request status updated successfully',
                        'booking' => $booking_details,
                        'is_owner' => ($user_id == $product_owner),
                        'is_renter' => ($user_id == $renter_id)
                    ]);
                } else {
                    echo json_encode([
                        'success' => false,
                        'message' => 'Booking not found'
                    ]);
                }
            } else {
                echo json_encode([
                    'success' => false,
                    'message' => $result['message']
                ]);
            }
            break;
            
        default:
            echo json_encode([
                'success' => false,
                'message' => 'Invalid action'
            ]);
    }
    
} catch (Exception $e) {
    ErrorHandler::log('Error processing rent request: ' . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Error processing request'
    ]);
}
?> 