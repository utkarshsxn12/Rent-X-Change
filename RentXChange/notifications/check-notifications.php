<?php
require_once '../config/session.php';
require_once '../config/error_handler.php';
require_once '../config/database.php';
require_once '../models/Booking.php';

// Ensure user is logged in
SessionManager::requireLogin();

header('Content-Type: application/json');
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

// Initialize seen notifications array if it doesn't exist
if (!isset($_SESSION['seen_notifications'])) {
    $_SESSION['seen_notifications'] = [];
}

$user_id = $_SESSION['user_id'];
$action = $_GET['action'] ?? '';

try {
    $booking = new Booking($pdo);
    
    switch ($action) {
        case 'check_pending_requests':
            // Check for pending rent requests for products owned by this user
            $pending_requests = $booking->getPendingRequestsForOwner($user_id);
            
            // Filter out notifications that have been seen in this session
            $new_notifications = array_filter($pending_requests, function($request) {
                return !in_array($request['id'], $_SESSION['seen_notifications']);
            });
            
            // Mark new notifications as seen
            foreach ($new_notifications as $notification) {
                $_SESSION['seen_notifications'][] = $notification['id'];
            }
            
            echo json_encode([
                'success' => true,
                'notifications' => $pending_requests,
                'new_notifications' => $new_notifications,
                'count' => count($pending_requests),
                'new_count' => count($new_notifications)
            ]);
            break;
            
        case 'check_my_requests':
            // Check for user's own rent requests
            $my_requests = $booking->getUserBookingsAsRenter($user_id);
            $pending_my_requests = array_filter($my_requests, function($request) {
                return $request['status'] === 'pending';
            });
            
            echo json_encode([
                'success' => true,
                'notifications' => array_values($pending_my_requests),
                'count' => count($pending_my_requests)
            ]);
            break;
            
        case 'mark_seen':
            // Mark a notification as seen
            $notification_id = intval($_GET['notification_id'] ?? 0);
            if ($notification_id > 0 && !in_array($notification_id, $_SESSION['seen_notifications'])) {
                $_SESSION['seen_notifications'][] = $notification_id;
            }
            
            echo json_encode([
                'success' => true,
                'message' => 'Notification marked as seen'
            ]);
            break;
            
        default:
            echo json_encode([
                'success' => false,
                'message' => 'Invalid action'
            ]);
    }
    
} catch (Exception $e) {
    ErrorHandler::log('Error checking notifications: ' . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Error checking notifications'
    ]);
}
?>