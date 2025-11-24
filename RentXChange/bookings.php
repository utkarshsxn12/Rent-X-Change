
<?php
session_start();
require_once 'config/database.php';
require_once 'models/Booking.php';
require_once 'config/session.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php?message=Please login to view your bookings');
    exit();
}

$user_id = $_SESSION['user_id'];
$booking = new Booking($pdo);

// Get items rented by the user
$rented_items = $booking->getBookingsByRenterId($user_id);

// Get items owned by the user that are rented out
$rented_out_items = $booking->getBookingsByOwnerId($user_id);

// Helper function for status styling
function getStatusClass($status) {
    switch ($status) {
        case 'pending':
            return 'bg-yellow-100 text-yellow-800';
        case 'accepted':
            return 'bg-green-100 text-green-800';
        case 'completed':
            return 'bg-blue-100 text-blue-800';
        case 'cancelled':
        case 'rejected':
            return 'bg-red-100 text-red-800';
        default:
            return 'bg-gray-100 text-gray-800';
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Bookings - RentXchange</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css" rel="stylesheet">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
</head>
<body class="bg-gray-100">
    <!-- Navigation Bar -->
    <nav class="bg-white shadow-lg">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16">
                <div class="flex">
                    <div class="flex-shrink-0 flex items-center">
                        <a href="index.php" class="text-2xl font-bold text-blue-600">RentXchange</a>
                    </div>
                </div>
                <div class="flex items-center space-x-4">
                    <a href="list-product.php" class="text-gray-600 hover:text-gray-900">List Item</a>
                    <a href="my-listings.php" class="text-gray-600 hover:text-gray-900">My Listings</a>
                    <a href="auth/logout.php" class="text-gray-600 hover:text-gray-900">Logout</a>
                </div>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <!-- Success/Error Messages -->
        <?php if (isset($_GET['message'])): ?>
        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4 animate__animated animate__fadeIn">
            <?php echo htmlspecialchars($_GET['message']); ?>
        </div>
        <?php endif; ?>

        <!-- Items I've Rented -->
        <div class="mb-12">
            <h2 class="text-2xl font-bold text-gray-900 mb-6">Items I've Rented</h2>
            
            <?php if (!empty($rented_items)): ?>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <?php foreach ($rented_items as $booking): ?>
                <div class="bg-white rounded-lg shadow-md overflow-hidden animate__animated animate__fadeIn" data-booking-id="<?php echo $booking['id']; ?>">
                    <?php 
                    $image_path = $booking['product_image'];
                    // If the path doesn't start with http or https, assume it's relative
                    if (!preg_match('/^https?:\/\//', $image_path)) {
                        $image_path = $image_path;
                    }
                    ?>
                    <img src="<?php echo htmlspecialchars($image_path); ?>" 
                         alt="<?php echo htmlspecialchars($booking['product_title']); ?>" 
                         class="w-full h-48 object-cover"
                         onerror="this.src='data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMjAwIiBoZWlnaHQ9IjIwMCIgdmlld0JveD0iMCAwIDIwMCAyMDAiIGZpbGw9Im5vbmUiIHhtbG5zPSJodHRwOi8vd3d3LnczLm9yZy8yMDAwL3N2ZyI+CjxyZWN0IHdpZHRoPSIyMDAiIGhlaWdodD0iMjAwIiBmaWxsPSIjRjNGNEY2Ii8+CjxwYXRoIGQ9Ik04MCAxMDBDODAgODkuNTQ0NyA4OC4wMDAxIDgxIDEwMCA4MUMxMTEuOTU2IDgxIDEyMCA4OS41NDQ3IDEyMCAxMDBDMTIwIDExMC40NTUgMTExLjk1NiAxMTkgMTAwIDExOUM4OC4wMDAxIDExOSA4MCAxMTAuNDU1IDgwIDEwMFoiIGZpbGw9IiM5Q0EzQUYiLz4KPHBhdGggZD0iTTEwMCAxMzBDMTEwLjQ1NSAxMzAgMTIwIDEyMC40NTUgMTIwIDExMEMxMjAgOTkuNTQ0NyAxMTAuNDU1IDkxIDEwMCA5MUM4OS4wMDAxIDkxIDgwIDk5LjU0NDcgODAgMTEwQzgwIDEyMC40NTUgODkuMDAwMSAxMzAgMTAwIDEzMFoiIGZpbGw9IiM5Q0EzQUYiLz4KPC9zdmc+Cg=='">
                    
                    <div class="p-6">
                        <h3 class="text-xl font-semibold text-gray-900 mb-2">
                            <?php echo htmlspecialchars($booking['product_title']); ?>
                        </h3>
                        
                        <div class="flex justify-between items-center mb-4">
                            <span class="text-lg font-bold text-blue-600">
                                ₹<?php echo number_format($booking['total_price'], 2); ?>
                            </span>
                            <span class="px-3 py-1 rounded-full text-sm
                                <?php echo getStatusClass($booking['status']); ?>">
                                <?php echo ucfirst($booking['status']); ?>
                            </span>
                        </div>

                        <div class="text-sm text-gray-600 mb-4">
                            <p>From: <?php echo date('M d, Y', strtotime($booking['start_date'])); ?></p>
                            <p>To: <?php echo date('M d, Y', strtotime($booking['end_date'])); ?></p>
                            <p class="mt-2">Owner: <?php echo htmlspecialchars($booking['owner_name']); ?></p>
                            <p>Contact: <?php echo htmlspecialchars($booking['owner_phone']); ?></p>
                        </div>

                        <button onclick="cancelBooking(<?php echo $booking['id']; ?>)" 
                                class="w-full bg-red-100 text-red-600 px-4 py-2 rounded hover:bg-red-200 transition duration-200"
                                <?php echo ($booking['status'] === 'cancelled' || $booking['status'] === 'rejected' || $booking['status'] === 'completed') ? 'disabled' : ''; ?>>
                            Cancel Booking
                        </button>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
            <p class="text-gray-600 text-center py-8">You haven't rented any items yet.</p>
            <?php endif; ?>
        </div>

        <!-- Items Rented Out -->
        <div>
            <h2 class="text-2xl font-bold text-gray-900 mb-6">Items Rented Out</h2>
            
            <?php if (!empty($rented_out_items)): ?>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <?php foreach ($rented_out_items as $booking): ?>
                <div class="bg-white rounded-lg shadow-md overflow-hidden animate__animated animate__fadeIn" data-booking-id="<?php echo $booking['id']; ?>">
                    <?php 
                    $image_path = $booking['product_image'];
                    // If the path doesn't start with http or https, assume it's relative
                    if (!preg_match('/^https?:\/\//', $image_path)) {
                        $image_path = $image_path;
                    }
                    ?>
                    <img src="<?php echo htmlspecialchars($image_path); ?>" 
                         alt="<?php echo htmlspecialchars($booking['product_title']); ?>" 
                         class="w-full h-48 object-cover"
                         onerror="this.src='data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMjAwIiBoZWlnaHQ9IjIwMCIgdmlld0JveD0iMCAwIDIwMCAyMDAiIGZpbGw9Im5vbmUiIHhtbG5zPSJodHRwOi8vd3d3LnczLm9yZy8yMDAwL3N2ZyI+CjxyZWN0IHdpZHRoPSIyMDAiIGhlaWdodD0iMjAwIiBmaWxsPSIjRjNGNEY2Ii8+CjxwYXRoIGQ9Ik04MCAxMDBDODAgODkuNTQ0NyA4OC4wMDAxIDgxIDEwMCA4MUMxMTEuOTU2IDgxIDEyMCA4OS41NDQ3IDEyMCAxMDBDMTIwIDExMC40NTUgMTExLjk1NiAxMTkgMTAwIDExOUM4OC4wMDAxIDExOSA4MCAxMTAuNDU1IDgwIDEwMFoiIGZpbGw9IiM5Q0EzQUYiLz4KPHBhdGggZD0iTTEwMCAxMzBDMTEwLjQ1NSAxMzAgMTIwIDEyMC40NTUgMTIwIDExMEMxMjAgOTkuNTQ0NyAxMTAuNDU1IDkxIDEwMCA5MUM4OS4wMDAxIDkxIDgwIDk5LjU0NDcgODAgMTEwQzgwIDEyMC40NTUgODkuMDAwMSAxMzAgMTAwIDEzMFoiIGZpbGw9IiM5Q0EzQUYiLz4KPC9zdmc+Cg=='">
                    
                    <div class="p-6">
                        <h3 class="text-xl font-semibold text-gray-900 mb-2">
                            <?php echo htmlspecialchars($booking['product_title']); ?>
                        </h3>
                        
                        <div class="flex justify-between items-center mb-4">
                            <span class="text-lg font-bold text-blue-600">
                                ₹<?php echo number_format($booking['total_price'], 2); ?>
                            </span>
                            <span class="px-3 py-1 rounded-full text-sm
                                <?php echo getStatusClass($booking['status']); ?>">
                                <?php echo ucfirst($booking['status']); ?>
                            </span>
                        </div>

                        <div class="text-sm text-gray-600 mb-4">
                            <p>From: <?php echo date('M d, Y', strtotime($booking['start_date'])); ?></p>
                            <p>To: <?php echo date('M d, Y', strtotime($booking['end_date'])); ?></p>
                            <p class="mt-2">Renter: <?php echo htmlspecialchars($booking['renter_name']); ?></p>
                            <p>Contact: <?php echo htmlspecialchars($booking['renter_phone']); ?></p>
                        </div>

                        <div class="flex space-x-2">
                            <button onclick="updateBookingStatus(<?php echo $booking['id']; ?>, 'accepted')" 
                                    class="flex-1 bg-green-100 text-green-600 px-4 py-2 rounded hover:bg-green-200 transition duration-200"
                                    <?php echo ($booking['status'] !== 'pending') ? 'disabled' : ''; ?>>
                                Accept
                            </button>
                            <button onclick="updateBookingStatus(<?php echo $booking['id']; ?>, 'rejected')" 
                                    class="flex-1 bg-red-100 text-red-600 px-4 py-2 rounded hover:bg-red-200 transition duration-200"
                                    <?php echo ($booking['status'] !== 'pending') ? 'disabled' : ''; ?>>
                                Reject
                            </button>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
            <p class="text-gray-600 text-center py-8">None of your items are currently rented out.</p>
            <?php endif; ?>
        </div>
    </div>

    <!-- Notification Modal -->
<div id="notificationModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 hidden">
    <div class="bg-white rounded-lg p-8 max-w-md w-full">
        <div class="flex justify-between items-center mb-4">
            <h3 class="text-xl font-bold" id="modalTitle">Notification</h3>
            <button onclick="closeModal()" class="text-gray-500 hover:text-gray-700">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>
        <div id="modalContent" class="mb-6"></div>
        <div class="flex justify-end space-x-2">
            <button onclick="closeModal()" class="px-4 py-2 bg-gray-200 text-gray-800 rounded hover:bg-gray-300 transition duration-200">
                Close
            </button>
            <button id="modalActionButton" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700 transition duration-200 hidden">
                Action
            </button>
        </div>
    </div>
</div>

<script>
    function getStatusClass(status) {
        switch (status) {
            case 'pending':
                return 'bg-yellow-100 text-yellow-800';
            case 'accepted':
                return 'bg-green-100 text-green-800';
            case 'completed':
                return 'bg-blue-100 text-blue-800';
            case 'cancelled':
            case 'rejected':
                return 'bg-red-100 text-red-800';
            default:
                return 'bg-gray-100 text-gray-800';
        }
    }

    function cancelBooking(bookingId) {
        showConfirmationModal('Cancel Booking', 'Are you sure you want to cancel this booking?', function() {
            $.ajax({
                url: 'bookings/cancel-booking.php',
                type: 'POST',
                data: { 
                    booking_id: bookingId,
                    csrf_token: '<?php echo SessionManager::generateCSRF(); ?>'
                },
                dataType: 'json',
                success: function(response) {
                    try {
                        // If response is already a JSON object, no need to parse
                        if (typeof response === 'string') {
                            response = JSON.parse(response);
                        }
                        
                        if (response.success) {
                            showNotificationModal('Success', 'Booking cancelled successfully');
                            setTimeout(function() {
                                location.reload();
                            }, 1500);
                        } else {
                            showNotificationModal('Error', response.message || 'Failed to cancel booking');
                        }
                    } catch (e) {
                        console.error('Error processing response:', e);
                        showNotificationModal('Error', 'Failed to process response');
                    }
                },
                error: function(xhr, status, error) {
                    console.error('AJAX error:', status, error);
                    showNotificationModal('Error', 'Failed to cancel booking. Please try again.');
                }
            });
        });
    }

    function updateBookingStatus(bookingId, status) {
        const action = status === 'accepted' ? 'accept' : 'reject';
        showConfirmationModal('Update Booking', `Are you sure you want to ${action} this booking?`, function() {
            $.ajax({
                url: 'bookings/update-booking-status.php',
                type: 'POST',
                data: { 
                    booking_id: bookingId,
                    status: status,
                    csrf_token: '<?php echo SessionManager::generateCSRF(); ?>'
                },
                dataType: 'json',
                success: function(response) {
                    try {
                        // If response is already a JSON object, no need to parse
                        if (typeof response === 'string') {
                            response = JSON.parse(response);
                        }
                        
                        if (response.success) {
                            showNotificationModal('Success', `Booking ${action}ed successfully`);
                            setTimeout(function() {
                                location.reload();
                            }, 1500);
                        } else {
                            showNotificationModal('Error', response.message || `Failed to ${action} booking`);
                        }
                    } catch (e) {
                        console.error('Error processing response:', e);
                        showNotificationModal('Error', 'Failed to process response');
                    }
                },
                error: function(xhr, status, error) {
                    console.error('AJAX error:', status, error);
                    showNotificationModal('Error', `Failed to ${action} booking. Please try again.`);
                }
            });
        });
    }

    function showNotificationModal(title, message, actionCallback) {
        document.getElementById('modalTitle').textContent = title;
        document.getElementById('modalContent').textContent = message;
        
        const actionButton = document.getElementById('modalActionButton');
        if (actionCallback) {
            actionButton.classList.remove('hidden');
            actionButton.onclick = actionCallback;
        } else {
            actionButton.classList.add('hidden');
        }
        
        document.getElementById('notificationModal').classList.remove('hidden');
    }

    function showConfirmationModal(title, message, confirmCallback) {
        document.getElementById('modalTitle').textContent = title;
        document.getElementById('modalContent').textContent = message;
        
        const actionButton = document.getElementById('modalActionButton');
        actionButton.textContent = 'Confirm';
        actionButton.classList.remove('hidden');
        actionButton.onclick = function() {
            closeModal();
            if (confirmCallback) confirmCallback();
        };
        
        document.getElementById('notificationModal').classList.remove('hidden');
    }

    function closeModal() {
        document.getElementById('notificationModal').classList.add('hidden');
    }

    // Check for new booking notifications periodically
    function checkForNewBookings() {
        $.ajax({
            url: 'notifications/check-notifications.php?action=check_pending_requests',
            type: 'GET',
            dataType: 'json',
            success: function(response) {
                if (response.success && response.new_count > 0) {
                    // Get the first new notification
                    const notification = response.new_notifications[0];
                    
                    // Show notification modal
                    showNotificationModal(
                        'New Booking Request', 
                        `You have a new booking request for ${notification.product_title} from ${notification.renter_name}`, 
                        function() {
                            // Scroll to the booking item
                            const bookingElements = document.querySelectorAll('.animate__animated');
                            if (bookingElements.length > 0) {
                                // Find the element with the matching booking ID
                                for (let i = 0; i < bookingElements.length; i++) {
                                    if (bookingElements[i].dataset.bookingId == notification.id) {
                                        bookingElements[i].scrollIntoView({ behavior: 'smooth' });
                                        bookingElements[i].classList.add('animate__pulse');
                                        break;
                                    }
                                }
                                closeModal();
                            }
                        }
                    );
                    
                    // Mark notification as seen
                    $.get(`notifications/check-notifications.php?action=mark_seen&notification_id=${notification.id}`);
                }
            },
            error: function() {
                console.error('Failed to check for new notifications');
            }
        });
        
        // Check again after 30 seconds
        setTimeout(checkForNewBookings, 30000);
    }

    // Show/hide success/error messages with animation
    $(document).ready(function() {
        setTimeout(function() {
            $('.bg-green-100, .bg-red-100').fadeOut('slow');
        }, 3000);
        
        // Check for new bookings
        checkForNewBookings();
    });
    </script>
</body>
</html>

