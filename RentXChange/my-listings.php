<?php
session_start();
require_once 'config/database.php';
require_once 'models/Product.php';

// Debug session status
file_put_contents('debug.log', '[' . date('Y-m-d H:i:s') . '] Session status: ' . session_status() . "\n", FILE_APPEND);
file_put_contents('debug.log', '[' . date('Y-m-d H:i:s') . '] Session ID: ' . session_id() . "\n", FILE_APPEND);

// Debug session information
file_put_contents('debug.log', '[' . date('Y-m-d H:i:s') . '] Session data: ' . print_r($_SESSION, true) . "\n", FILE_APPEND);

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    file_put_contents('debug.log', '[' . date('Y-m-d H:i:s') . '] User not logged in, redirecting to login page\n', FILE_APPEND);
    header('Location: login.php?error=' . urlencode('Please login to view your listings'));
    exit();
}

file_put_contents('debug.log', '[' . date('Y-m-d H:i:s') . '] User ID: ' . $_SESSION['user_id'] . "\n", FILE_APPEND);

// Initialize Product class and fetch user's products
try {
    $timestamp = date('Y-m-d H:i:s');
    file_put_contents('debug.log', "[$timestamp] Initializing Product class for user {$_SESSION['user_id']}\n", FILE_APPEND);
    
    $product = new Product();
    $user_products = $product->getUserProducts($_SESSION['user_id']);
    
    file_put_contents('debug.log', "[$timestamp] Successfully retrieved " . count($user_products) . " products for user {$_SESSION['user_id']}\n", FILE_APPEND);
    
    if (empty($user_products)) {
        file_put_contents('debug.log', "[$timestamp] No products found for user {$_SESSION['user_id']}\n", FILE_APPEND);
    } else {
        file_put_contents('debug.log', "[$timestamp] Product IDs: " . implode(', ', array_column($user_products, 'id')) . "\n", FILE_APPEND);
    }
} catch (PDOException $e) {
    file_put_contents('debug.log', "[$timestamp] Database error in my-listings.php: {$e->getMessage()}\n", FILE_APPEND);
    $error_message = 'A database error occurred while fetching your listings. Please try again later.';
} catch (Exception $e) {
    file_put_contents('debug.log', "[$timestamp] General error in my-listings.php: {$e->getMessage()}\n", FILE_APPEND);
    $error_message = 'An error occurred while fetching your listings. Please try again later.';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Listings - RentXchange</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css" rel="stylesheet">
</head>
<body class="bg-gray-100">
    <!-- Navigation Bar -->
    <nav class="bg-white shadow-lg">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16">
                <div class="flex">
                    <div class="flex-shrink-0 flex items-center">
                        <a href="index.php" class="text-2xl font-bold text-indigo-600">RentXChange</a>
                    </div>
                </div>
                <div class="flex items-center">
                    <a href="list-product.php" class="ml-4 px-3 py-2 rounded-md text-sm font-medium text-indigo-600 hover:text-indigo-900">List Product</a>
                    <a href="bookings.php" class="ml-4 px-3 py-2 rounded-md text-sm font-medium text-gray-700 hover:text-gray-900">My Bookings</a>
                    <span class="ml-4 text-sm text-gray-700">Welcome, <?php echo htmlspecialchars($_SESSION['user_name']); ?></span>
                    <a href="auth/logout.php" class="ml-4 px-3 py-2 rounded-md text-sm font-medium text-red-600 hover:text-red-900">Logout</a>
                </div>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="max-w-7xl mx-auto py-6 sm:px-6 lg:px-8">
        <!-- Header -->
        <div class="px-4 py-6 sm:px-0">
            <div class="flex justify-between items-center">
                <h1 class="text-3xl font-bold text-gray-900">My Listings</h1>
                <a href="list-product.php" class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md shadow-sm text-white bg-indigo-600 hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                    <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/>
                    </svg>
                    Add New Listing
                </a>
            </div>
        </div>

        <!-- Success/Error Messages -->
        <?php if (isset($_GET['success'])): ?>
            <div class="mb-4 bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded animate__animated animate__fadeIn">
                <?php echo htmlspecialchars($_GET['success']); ?>
            </div>
        <?php endif; ?>

        <?php if (isset($_GET['error'])): ?>
            <div class="mb-4 bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded animate__animated animate__fadeIn">
                <?php echo htmlspecialchars($_GET['error']); ?>
            </div>
        <?php endif; ?>

        <!-- Products Grid -->
        <div class="px-4 py-6 sm:px-0">
            <?php if (!empty($user_products)): ?>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    <?php foreach ($user_products as $product): ?>
                        <div class="bg-white overflow-hidden shadow-lg rounded-lg animate__animated animate__fadeIn" data-product-id="<?php echo $product['id']; ?>">
                            <div class="relative">
                                <?php if ($product['image_url']): ?>
                                    <img src="<?php echo htmlspecialchars($product['image_url']); ?>" alt="<?php echo htmlspecialchars($product['title']); ?>" class="w-full h-48 object-cover">
                                <?php else: ?>
                                    <div class="w-full h-48 bg-gray-200 flex items-center justify-center">
                                        <svg class="w-12 h-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                        </svg>
                                    </div>
                                <?php endif; ?>
                                
                                <!-- Status Badge -->
                                <div class="absolute top-2 right-2">
                                    <?php if ($product['status'] === 'available'): ?>
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">
                                            Available
                                        </span>
                                    <?php elseif ($product['status'] === 'rented'): ?>
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-yellow-100 text-yellow-800">
                                            Rented
                                        </span>
                                    <?php else: ?>
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-800">
                                            <?php echo ucfirst($product['status']); ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <div class="p-6">
                                <h3 class="text-lg font-semibold text-gray-900 mb-2"><?php echo htmlspecialchars($product['title']); ?></h3>
                                <p class="text-gray-600 text-sm mb-4"><?php echo htmlspecialchars(substr($product['description'], 0, 100)) . (strlen($product['description']) > 100 ? '...' : ''); ?></p>
                                
                                <div class="flex items-center justify-between mb-4">
                                    <span class="text-2xl font-bold text-indigo-600">₹<?php echo number_format($product['price_per_day']); ?></span>
                                    <span class="text-sm text-gray-500">per day</span>
                                </div>
                                
                                <div class="flex items-center text-sm text-gray-500 mb-4">
                                    <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                                    </svg>
                                    <?php echo htmlspecialchars($product['location']); ?>
                                </div>
                                
                                <div class="flex space-x-2">
                                    <a href="products/edit-product.php?id=<?php echo $product['id']; ?>" class="flex-1 bg-blue-600 hover:bg-blue-700 text-white text-center py-2 px-4 rounded-md text-sm font-medium transition duration-300">
                                        Edit
                                    </a>
                                    <button onclick="deleteProduct(<?php echo $product['id']; ?>)" class="flex-1 bg-red-600 hover:bg-red-700 text-white py-2 px-4 rounded-md text-sm font-medium transition duration-300">
                                        Delete
                                    </button>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <!-- Empty State -->
                <div class="text-center py-12">
                    <svg class="mx-auto h-24 w-24 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"/>
                    </svg>
                    <h3 class="mt-4 text-lg font-medium text-gray-900">No listings yet</h3>
                    <p class="mt-2 text-gray-500">Get started by creating your first listing!</p>
                    <div class="mt-6">
                        <a href="list-product.php" class="inline-flex items-center px-6 py-3 border border-transparent text-base font-medium rounded-md shadow-sm text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 transition duration-300">
                            List Your First Item
                        </a>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        function deleteProduct(productId) {
            if (confirm('Are you sure you want to delete this product? This action cannot be undone.')) {
                const productCard = document.querySelector(`[data-product-id="${productId}"]`);
                if (productCard) {
                    // Add loading state
                    productCard.style.opacity = '0.5';
                    const buttons = productCard.querySelectorAll('button, a');
                    buttons.forEach(button => button.disabled = true);
                }

                fetch('products/delete-product.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({ product_id: productId })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        if (productCard) {
                            productCard.classList.add('animate__animated', 'animate__fadeOutRight');
                            setTimeout(() => {
                                productCard.remove();
                                // Check if there are no more products
                                const remainingProducts = document.querySelectorAll('[data-product-id]');
                                if (remainingProducts.length === 0) {
                                    location.reload(); // Reload to show the empty state
                                }
                            }, 500);
                        }
                        showAlert('success', data.message);
                    } else {
                        if (productCard) {
                            // Remove loading state if failed
                            productCard.style.opacity = '1';
                            buttons.forEach(button => button.disabled = false);
                        }
                        showAlert('error', data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    if (productCard) {
                        // Remove loading state if error
                        productCard.style.opacity = '1';
                        buttons.forEach(button => button.disabled = false);
                    }
                    showAlert('error', 'An error occurred while deleting the product');
                });
            }
        }

        function showAlert(type, message) {
            const alertDiv = document.createElement('div');
            alertDiv.className = `fixed top-4 right-4 p-4 rounded-lg shadow-lg ${type === 'success' ? 'bg-green-100 text-green-700 border border-green-400' : 'bg-red-100 text-red-700 border border-red-400'} animate__animated animate__fadeInRight`;
            alertDiv.innerHTML = `
                <div class="flex items-center">
                    <svg class="w-5 h-5 mr-2" fill="currentColor" viewBox="0 0 20 20">
                        ${type === 'success' 
                            ? '<path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>'
                            : '<path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/>'
                        }
                    </svg>
                    ${message}
                </div>
            `;
            document.body.appendChild(alertDiv);
            setTimeout(() => {
                alertDiv.classList.replace('animate__fadeInRight', 'animate__fadeOutRight');
                setTimeout(() => alertDiv.remove(), 500);
            }, 3000);
        }

        // Auto-hide success/error messages after 5 seconds
        document.addEventListener('DOMContentLoaded', function() {
            const messages = document.querySelectorAll('.bg-green-100, .bg-red-100');
            messages.forEach(message => {
                setTimeout(() => {
                    message.classList.add('animate__animated', 'animate__fadeOut');
                    setTimeout(() => message.remove(), 500);
                }, 5000);
            });
        });
    </script>
</body>
</html>