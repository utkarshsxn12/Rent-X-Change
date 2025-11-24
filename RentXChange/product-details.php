<?php
session_start();
require_once 'config/database.php';
require_once 'config/session.php';
require_once 'models/Product.php';
require_once 'models/Booking.php';

// Check if product ID is provided
if (!isset($_GET['id'])) {
    header('Location: marketplace.php?error=' . urlencode('Product not found'));
    exit();
}

$product_id = intval($_GET['id']);

// Initialize classes
$product = new Product($pdo);
$booking = new Booking($pdo);

// Get product details
$product_details = $product->getProduct($product_id);

if (!$product_details) {
    header('Location: marketplace.php?error=' . urlencode('Product not found'));
    exit();
}

// Get owner information
$owner_sql = "SELECT name, phone, email FROM users WHERE id = ?";
$owner_stmt = $pdo->prepare($owner_sql);
$owner_stmt->execute([$product_details['user_id']]);
$owner = $owner_stmt->fetch(PDO::FETCH_ASSOC);

// Check if user is logged in
$is_logged_in = isset($_SESSION['user_id']);
$is_owner = $is_logged_in && $_SESSION['user_id'] == $product_details['user_id'];

// Handle booking form submission
$booking_error = '';
$booking_success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $is_logged_in && !$is_owner) {
    $start_date = $_POST['start_date'] ?? '';
    $end_date = $_POST['end_date'] ?? '';
    
    if ($start_date && $end_date) {
        $booking_data = [
            'product_id' => $product_id,
            'renter_id' => $_SESSION['user_id'],
            'start_date' => $start_date,
            'end_date' => $end_date
        ];
        
        $result = $booking->createBooking($booking_data);
        
        if ($result['success']) {
            $booking_success = 'Rent request sent successfully! The seller will be notified.';
        } else {
            $booking_error = $result['message'];
        }
    } else {
        $booking_error = 'Please select start and end dates';
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($product_details['title']); ?> - RentXChange</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        .notification-badge {
            animation: pulse 2s infinite;
        }
        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.5; }
        }
    </style>
</head>
<body class="bg-gray-50">
    <!-- Navbar -->
    <nav class="bg-white shadow-lg">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16">
                <div class="flex">
                    <div class="flex-shrink-0 flex items-center">
                        <a href="index.php" class="text-2xl font-bold text-indigo-600">RentXChange</a>
                    </div>
                </div>
                <div class="flex items-center">
                    <a href="marketplace.php" class="ml-4 px-3 py-2 rounded-md text-sm font-medium text-gray-700 hover:text-gray-900">Marketplace</a>
                    <a href="list-product.php" class="ml-4 px-3 py-2 rounded-md text-sm font-medium text-gray-700 hover:text-gray-900">List Product</a>
                    <a href="my-listings.php" class="ml-4 px-3 py-2 rounded-md text-sm font-medium text-gray-700 hover:text-gray-900">My Listings</a>
                    <a href="bookings.php" class="ml-4 px-3 py-2 rounded-md text-sm font-medium text-gray-700 hover:text-gray-900 relative">
                        My Bookings
                        <span id="notificationBadge" class="notification-badge hidden absolute -top-1 -right-1 bg-red-500 text-white text-xs rounded-full h-5 w-5 flex items-center justify-center">0</span>
                    </a>
                    <?php if ($is_logged_in): ?>
                        <span class="ml-4 px-3 py-2 text-sm font-medium text-gray-700">Welcome, <?php echo htmlspecialchars($_SESSION['user_name']); ?></span>
                        <a href="auth/logout.php" class="ml-4 px-3 py-2 rounded-md text-sm font-medium text-red-600 hover:text-red-900">Logout</a>
                    <?php else: ?>
                        <a href="login.php" class="ml-4 px-3 py-2 rounded-md text-sm font-medium text-gray-700 hover:text-gray-900">Login</a>
                        <a href="register.php" class="ml-4 px-3 py-2 rounded-md text-sm font-medium text-gray-700 hover:text-gray-900">Register</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <!-- Breadcrumbs -->
        <nav class="flex mb-8" aria-label="Breadcrumb">
            <ol class="inline-flex items-center space-x-1 md:space-x-3">
                <li class="inline-flex items-center">
                    <a href="marketplace.php" class="inline-flex items-center text-sm font-medium text-gray-700 hover:text-indigo-600">
                        <i class="fas fa-home mr-2"></i>
                        Marketplace
                    </a>
                </li>
                <li>
                    <div class="flex items-center">
                        <i class="fas fa-chevron-right text-gray-400 mx-2"></i>
                        <span class="text-sm font-medium text-gray-500"><?php echo htmlspecialchars($product_details['title']); ?></span>
                    </div>
                </li>
            </ol>
        </nav>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
            <!-- Product Image -->
            <div class="space-y-4">
                <div class="relative">
                    <?php 
                    $image_path = $product_details['image_url'];
                    if (!preg_match('/^https?:\/\//', $image_path)) {
                        $image_path = $image_path;
                    }
                    ?>
                    <img src="<?php echo htmlspecialchars($image_path); ?>" 
                         alt="<?php echo htmlspecialchars($product_details['title']); ?>" 
                         class="w-full h-96 object-cover rounded-lg shadow-lg"
                         onerror="this.src='data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMjAwIiBoZWlnaHQ9IjIwMCIgdmlld0JveD0iMCAwIDIwMCAyMDAiIGZpbGw9Im5vbmUiIHhtbG5zPSJodHRwOi8vd3d3LnczLm9yZy8yMDAwL3N2ZyI+CjxyZWN0IHdpZHRoPSIyMDAiIGhlaWdodD0iMjAwIiBmaWxsPSIjRjNGNEY2Ii8+CjxwYXRoIGQ9Ik04MCAxMDBDODAgODkuNTQ0NyA4OC4wMDAxIDgxIDEwMCA4MUMxMTEuOTU2IDgxIDEyMCA4OS41NDQ3IDEyMCAxMDBDMTIwIDExMC40NTUgMTExLjk1NiAxMTkgMTAwIDExOUM4OC4wMDAxIDExOSA4MCAxMTAuNDU1IDgwIDEwMFoiIGZpbGw9IiM5Q0EzQUYiLz4KPHBhdGggZD0iTTEwMCAxMzBDMTEwLjQ1NSAxMzAgMTIwIDEyMC40NTUgMTIwIDExMEMxMjAgOTkuNTQ0NyAxMTAuNDU1IDkxIDEwMCA5MUM4OS4wMDAxIDkxIDgwIDk5LjU0NDcgODAgMTEwQzgwIDEyMC40NTUgODkuMDAwMSAxMzAgMTAwIDEzMFoiIGZpbGw9IiM5Q0EzQUYiLz4KPC9zdmc+Cg=='">
                    <div class="absolute top-4 right-4">
                        <span class="bg-green-500 text-white px-3 py-1 rounded-full text-sm font-medium">
                            Available
                        </span>
                    </div>
                </div>
            </div>

            <!-- Product Details -->
            <div class="space-y-6">
                <div>
                    <h1 class="text-3xl font-bold text-gray-900 mb-2"><?php echo htmlspecialchars($product_details['title']); ?></h1>
                    <div class="flex items-center space-x-4 mb-4">
                        <span class="text-3xl font-bold text-indigo-600">₹<?php echo number_format($product_details['price_per_day'], 2); ?></span>
                        <span class="text-gray-500">/day</span>
                    </div>
                </div>

                <!-- Product Information -->
                <div class="bg-white rounded-lg shadow-md p-6 space-y-4">
                    <h2 class="text-xl font-semibold text-gray-900 mb-4">Product Details</h2>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Description</label>
                            <p class="mt-1 text-gray-900"><?php echo htmlspecialchars($product_details['description']); ?></p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Category</label>
                            <p class="mt-1 text-gray-900"><?php echo htmlspecialchars($product_details['category']); ?></p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Location</label>
                            <p class="mt-1 text-gray-900"><?php echo htmlspecialchars($product_details['location']); ?></p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Available From</label>
                            <p class="mt-1 text-gray-900"><?php echo date('M d, Y', strtotime($product_details['available_from'])); ?></p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Available To</label>
                            <p class="mt-1 text-gray-900"><?php echo date('M d, Y', strtotime($product_details['available_to'])); ?></p>
                        </div>
                    </div>
                </div>

                <!-- Owner Information -->
                <div class="bg-white rounded-lg shadow-md p-6">
                    <h2 class="text-xl font-semibold text-gray-900 mb-4">Owner Information</h2>
                    <div class="space-y-2">
                        <p><strong>Name:</strong> <?php echo htmlspecialchars($owner['name']); ?></p>
                        <p><strong>Phone:</strong> <?php echo htmlspecialchars($owner['phone']); ?></p>
                    </div>
                </div>

                <!-- Rent Request Form -->
                <?php if ($is_logged_in && !$is_owner): ?>
                    <div class="bg-white rounded-lg shadow-md p-6">
                        <h2 class="text-xl font-semibold text-gray-900 mb-4">Request to Rent</h2>
                        
                        <?php if ($booking_error): ?>
                            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
                                <?php echo htmlspecialchars($booking_error); ?>
                            </div>
                        <?php endif; ?>
                        
                        <?php if ($booking_success): ?>
                            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
                                <?php echo htmlspecialchars($booking_success); ?>
                            </div>
                        <?php endif; ?>
                        
                        <form method="POST" id="rentRequestForm" class="space-y-4">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label for="start_date" class="block text-sm font-medium text-gray-700">Start Date</label>
                                    <input type="date" 
                                           id="start_date" 
                                           name="start_date" 
                                           required 
                                           min="<?php echo $product_details['available_from']; ?>"
                                           max="<?php echo $product_details['available_to']; ?>"
                                           class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500">
                                </div>
                                <div>
                                    <label for="end_date" class="block text-sm font-medium text-gray-700">End Date</label>
                                    <input type="date" 
                                           id="end_date" 
                                           name="end_date" 
                                           required 
                                           min="<?php echo $product_details['available_from']; ?>"
                                           max="<?php echo $product_details['available_to']; ?>"
                                           class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500">
                                </div>
                            </div>
                            <button type="submit" 
                                    class="w-full bg-indigo-600 text-white py-3 px-6 rounded-lg font-semibold hover:bg-indigo-700 transition-colors duration-200">
                                <i class="fas fa-paper-plane mr-2"></i>
                                Send Rent Request
                            </button>
                        </form>
                    </div>
                <?php elseif (!$is_logged_in): ?>
                    <div class="bg-blue-50 border border-blue-200 rounded-lg p-6 text-center">
                        <h3 class="text-lg font-semibold text-blue-900 mb-2">Want to rent this item?</h3>
                        <p class="text-blue-700 mb-4">Please log in to send a rent request</p>
                        <a href="login.php" class="bg-blue-600 text-white px-6 py-2 rounded-lg hover:bg-blue-700 transition-colors duration-200">
                            Login to Rent
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
        // Real-time notification checking
        function checkNotifications() {
            if (!<?php echo $is_logged_in ? 'true' : 'false'; ?>) return;
            
            // Check for pending requests (if user is a product owner)
            fetch('notifications/check-notifications.php?action=check_pending_requests')
                .then(response => response.json())
                .then(data => {
                    if (data.success && data.count > 0) {
                        showRentRequestNotification(data.notifications[0]);
                    }
                })
                .catch(error => console.error('Error checking notifications:', error));
                
            // Check for user's own requests
            fetch('notifications/check-notifications.php?action=check_my_requests')
                .then(response => response.json())
                .then(data => {
                    if (data.success && data.count > 0) {
                        updateNotificationBadge(data.count);
                    }
                })
                .catch(error => console.error('Error checking notifications:', error));
        }
        
        // Show rent request notification to seller
        function showRentRequestNotification(notification) {
            const days = Math.ceil((new Date(notification.end_date) - new Date(notification.start_date)) / (1000 * 60 * 60 * 24));
            
            Swal.fire({
                title: '🔔 New Rent Request!',
                html: `
                    <div class="text-left">
                        <p class="mb-3"><strong>${notification.renter_name}</strong> wants to rent your <strong>${notification.product_title}</strong> for <strong>${days} days</strong>.</p>
                        <p class="text-sm text-gray-600">From: ${new Date(notification.start_date).toLocaleDateString()}</p>
                        <p class="text-sm text-gray-600">To: ${new Date(notification.end_date).toLocaleDateString()}</p>
                        <p class="text-sm text-gray-600">Contact: ${notification.renter_phone}</p>
                    </div>
                `,
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#10b981',
                cancelButtonColor: '#ef4444',
                confirmButtonText: '✅ Accept',
                cancelButtonText: '❌ Reject',
                showClass: {
                    popup: 'animate__animated animate__fadeInDown'
                },
                hideClass: {
                    popup: 'animate__animated animate__fadeOutUp'
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    updateRequestStatus(notification.id, 'accepted');
                } else if (result.dismiss === Swal.DismissReason.cancel) {
                    updateRequestStatus(notification.id, 'rejected');
                }
            });
        }
        
        // Update request status
        function updateRequestStatus(bookingId, status) {
            const formData = new FormData();
            formData.append('action', 'update_status');
            formData.append('booking_id', bookingId);
            formData.append('status', status);
            formData.append('csrf_token', '<?php echo SessionManager::getCSRFToken(); ?>');
            
            fetch('notifications/process-rent-request.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    Swal.fire({
                        icon: 'success',
                        title: status === 'accepted' ? 'Request Accepted!' : 'Request Rejected',
                        text: status === 'accepted' ? 'The renter will be notified of your decision.' : 'The renter has been notified.',
                        confirmButtonColor: '#10b981'
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: data.message,
                        confirmButtonColor: '#ef4444'
                    });
                }
            })
            .catch(error => {
                console.error('Error updating status:', error);
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Failed to update request status',
                    confirmButtonColor: '#ef4444'
                });
            });
        }
        
        // Update notification badge
        function updateNotificationBadge(count) {
            const badge = document.getElementById('notificationBadge');
            if (count > 0) {
                badge.textContent = count;
                badge.classList.remove('hidden');
            } else {
                badge.classList.add('hidden');
            }
        }
        
        // Check for success message in URL
        const urlParams = new URLSearchParams(window.location.search);
        const message = urlParams.get('message');
        const error = urlParams.get('error');
        
        if (message) {
            Swal.fire({
                icon: 'success',
                title: '🎉 Request Accepted!',
                text: message,
                confirmButtonColor: '#10b981',
                confirmButtonText: 'Continue'
            });
        }
        
        if (error) {
            Swal.fire({
                icon: 'error',
                title: 'Request Failed',
                text: error,
                confirmButtonColor: '#ef4444'
            });
        }
        
        // Form submission with loading state
        document.getElementById('rentRequestForm')?.addEventListener('submit', function(e) {
            const submitBtn = this.querySelector('button[type="submit"]');
            const originalText = submitBtn.innerHTML;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Sending Request...';
            submitBtn.disabled = true;
        });
        
        // Check notifications every 30 seconds
        setInterval(checkNotifications, 30000);
        
        // Check notifications on page load
        setTimeout(checkNotifications, 2000);
    </script>
</body>
</html> 