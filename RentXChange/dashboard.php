<?php
session_start();
require_once 'config/database.php';
require_once 'models/Product.php';
require_once 'models/Booking.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || !isset($_SESSION['is_admin']) || !$_SESSION['is_admin']) {
    header('Location: login.php?error=' . urlencode('Unauthorized access'));
    exit();
}

// Get statistics
$stats = [
    'total_users' => $pdo->query("SELECT COUNT(*) FROM users WHERE deleted_at IS NULL")->fetchColumn(),
    'total_products' => $pdo->query("SELECT COUNT(*) FROM products WHERE deleted_at IS NULL")->fetchColumn(),
    'total_bookings' => $pdo->query("SELECT COUNT(*) FROM bookings")->fetchColumn(),
    'active_rentals' => $pdo->query("SELECT COUNT(*) FROM bookings WHERE status = 'confirmed' AND end_date >= CURDATE()")->fetchColumn()
];

// Get recent users
$recent_users = $pdo->query(
    "SELECT id, name, email, phone, created_at 
     FROM users 
     WHERE deleted_at IS NULL 
     ORDER BY created_at DESC 
     LIMIT 5"
)->fetchAll();

// Get flagged products
$flagged_products = $pdo->query(
    "SELECT p.*, u.name as owner_name 
     FROM products p 
     JOIN users u ON p.user_id = u.id 
     WHERE p.is_flagged = 1 
     AND p.deleted_at IS NULL"
)->fetchAll();

// Get recent bookings
$recent_bookings = $pdo->query(
    "SELECT b.*, p.title as product_title, 
            u1.name as renter_name, u2.name as owner_name 
     FROM bookings b 
     JOIN products p ON b.product_id = p.id 
     JOIN users u1 ON b.renter_id = u1.id 
     JOIN users u2 ON p.user_id = u2.id 
     ORDER BY b.created_at DESC 
     LIMIT 10"
)->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - RentXchange</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css" rel="stylesheet">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
                    <span class="text-gray-600">Admin Dashboard</span>
                    <a href="auth/logout.php" class="text-gray-600 hover:text-gray-900">Logout</a>
                </div>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <!-- Statistics Cards -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
            <div class="bg-white rounded-lg shadow-md p-6 animate__animated animate__fadeIn">
                <h3 class="text-lg font-semibold text-gray-600 mb-2">Total Users</h3>
                <p class="text-3xl font-bold text-blue-600"><?php echo $stats['total_users']; ?></p>
            </div>
            <div class="bg-white rounded-lg shadow-md p-6 animate__animated animate__fadeIn">
                <h3 class="text-lg font-semibold text-gray-600 mb-2">Total Products</h3>
                <p class="text-3xl font-bold text-green-600"><?php echo $stats['total_products']; ?></p>
            </div>
            <div class="bg-white rounded-lg shadow-md p-6 animate__animated animate__fadeIn">
                <h3 class="text-lg font-semibold text-gray-600 mb-2">Total Bookings</h3>
                <p class="text-3xl font-bold text-purple-600"><?php echo $stats['total_bookings']; ?></p>
            </div>
            <div class="bg-white rounded-lg shadow-md p-6 animate__animated animate__fadeIn">
                <h3 class="text-lg font-semibold text-gray-600 mb-2">Active Rentals</h3>
                <p class="text-3xl font-bold text-yellow-600"><?php echo $stats['active_rentals']; ?></p>
            </div>
        </div>

        <!-- Recent Users -->
        <div class="bg-white rounded-lg shadow-md p-6 mb-8 animate__animated animate__fadeIn">
            <h2 class="text-xl font-bold text-gray-900 mb-4">Recent Users</h2>
            <div class="overflow-x-auto">
                <table class="min-w-full table-auto">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Name</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Email</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Phone</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Joined</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php foreach ($recent_users as $user): ?>
                        <tr>
                            <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars($user['name']); ?></td>
                            <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars($user['email']); ?></td>
                            <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars($user['phone']); ?></td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <?php echo date('M d, Y', strtotime($user['created_at'])); ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <button onclick="deleteUser(<?php echo $user['id']; ?>)" 
                                        class="text-red-600 hover:text-red-900">Delete</button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Flagged Products -->
        <div class="bg-white rounded-lg shadow-md p-6 mb-8 animate__animated animate__fadeIn">
            <h2 class="text-xl font-bold text-gray-900 mb-4">Flagged Products</h2>
            <?php if (!empty($flagged_products)): ?>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <?php foreach ($flagged_products as $product): ?>
                <div class="border rounded-lg p-4">
                    <img src="<?php echo htmlspecialchars($product['image_url']); ?>" 
                         alt="<?php echo htmlspecialchars($product['title']); ?>" 
                         class="w-full h-48 object-cover rounded mb-4">
                    <h3 class="text-lg font-semibold mb-2"><?php echo htmlspecialchars($product['title']); ?></h3>
                    <p class="text-gray-600 mb-2">Owner: <?php echo htmlspecialchars($product['owner_name']); ?></p>
                    <p class="text-gray-600 mb-4">Price: ₹<?php echo number_format($product['price_per_day'], 2); ?>/day</p>
                    <div class="flex space-x-2">
                        <button onclick="unflagProduct(<?php echo $product['id']; ?>)" 
                                class="flex-1 bg-green-100 text-green-600 px-4 py-2 rounded hover:bg-green-200">
                            Unflag
                        </button>
                        <button onclick="deleteProduct(<?php echo $product['id']; ?>)" 
                                class="flex-1 bg-red-100 text-red-600 px-4 py-2 rounded hover:bg-red-200">
                            Delete
                        </button>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
            <p class="text-gray-600 text-center py-4">No flagged products found.</p>
            <?php endif; ?>
        </div>

        <!-- Recent Bookings -->
        <div class="bg-white rounded-lg shadow-md p-6 animate__animated animate__fadeIn">
            <h2 class="text-xl font-bold text-gray-900 mb-4">Recent Bookings</h2>
            <div class="overflow-x-auto">
                <table class="min-w-full table-auto">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Product</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Renter</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Owner</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Dates</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Amount</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php foreach ($recent_bookings as $booking): ?>
                        <tr>
                            <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars($booking['product_title']); ?></td>
                            <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars($booking['renter_name']); ?></td>
                            <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars($booking['owner_name']); ?></td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <?php 
                                echo date('M d', strtotime($booking['start_date'])) . ' - ' . 
                                     date('M d, Y', strtotime($booking['end_date']));
                                ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">₹<?php echo number_format($booking['total_price'], 2); ?></td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full 
                                    <?php echo getStatusClass($booking['status']); ?>">
                                    <?php echo ucfirst($booking['status']); ?>
                                </span>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
    function deleteUser(userId) {
        if (confirm('Are you sure you want to delete this user?')) {
            $.ajax({
                url: 'admin/delete-user.php',
                type: 'POST',
                data: { user_id: userId },
                success: function(response) {
                    response = JSON.parse(response);
                    if (response.success) {
                        location.reload();
                    } else {
                        alert(response.message);
                    }
                },
                error: function() {
                    alert('Failed to delete user. Please try again.');
                }
            });
        }
    }

    function unflagProduct(productId) {
        if (confirm('Are you sure you want to unflag this product?')) {
            $.ajax({
                url: 'admin/unflag-product.php',
                type: 'POST',
                data: { product_id: productId },
                success: function(response) {
                    response = JSON.parse(response);
                    if (response.success) {
                        location.reload();
                    } else {
                        alert(response.message);
                    }
                },
                error: function() {
                    alert('Failed to unflag product. Please try again.');
                }
            });
        }
    }

    function deleteProduct(productId) {
        if (confirm('Are you sure you want to delete this product?')) {
            $.ajax({
                url: 'admin/delete-product.php',
                type: 'POST',
                data: { product_id: productId },
                success: function(response) {
                    response = JSON.parse(response);
                    if (response.success) {
                        location.reload();
                    } else {
                        alert(response.message);
                    }
                },
                error: function() {
                    alert('Failed to delete product. Please try again.');
                }
            });
        }
    }
    </script>
</body>
</html>

<?php
function getStatusClass($status) {
    switch ($status) {
        case 'pending':
            return 'bg-yellow-100 text-yellow-800';
        case 'confirmed':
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