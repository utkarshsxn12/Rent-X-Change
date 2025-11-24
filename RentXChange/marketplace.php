<?php
session_start();
require_once 'config/database.php';
require_once 'models/Product.php';

// Initialize Product class
$product = new Product($pdo);

// Get filter parameters
$category = $_GET['category'] ?? '';
$location = $_GET['location'] ?? '';
$min_price = $_GET['min_price'] ?? '';
$max_price = $_GET['max_price'] ?? '';
$sort_by = $_GET['sort_by'] ?? 'created_at';
$sort_order = $_GET['sort_order'] ?? 'DESC';

// Get all available products with filters
$filters = [];
$params = [];

if ($category) {
    $filters[] = "p.category = ?";
    $params[] = $category;
}

if ($location) {
    $filters[] = "p.location LIKE ?";
    $params[] = "%$location%";
}

if ($min_price) {
    $filters[] = "p.price_per_day >= ?";
    $params[] = $min_price;
}

if ($max_price) {
    $filters[] = "p.price_per_day <= ?";
    $params[] = $max_price;
}

$where_clause = !empty($filters) ? "WHERE " . implode(" AND ", $filters) : "";

$sql = "SELECT p.*, u.name as owner_name, u.phone as owner_phone, u.email as owner_email
        FROM products p
        JOIN users u ON p.user_id = u.id
        $where_clause
        AND p.status = 'available'
        AND p.available_from <= CURDATE()
        AND p.available_to >= CURDATE()
        ORDER BY p.$sort_by $sort_order";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get unique categories for filter
$categories = $product->getCategories();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Marketplace - RentXChange</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.2/gsap.min.js"></script>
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
                    <a href="marketplace.php" class="ml-4 px-3 py-2 rounded-md text-sm font-medium text-indigo-600 hover:text-indigo-900">Marketplace</a>
                    <a href="list-product.php" class="ml-4 px-3 py-2 rounded-md text-sm font-medium text-gray-700 hover:text-gray-900">List Product</a>
                    <a href="my-listings.php" class="ml-4 px-3 py-2 rounded-md text-sm font-medium text-gray-700 hover:text-gray-900">My Listings</a>
                    <a href="bookings.php" class="ml-4 px-3 py-2 rounded-md text-sm font-medium text-gray-700 hover:text-gray-900">My Bookings</a>
                    <?php if (isset($_SESSION['user_id'])): ?>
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

    <!-- Filters Section -->
    <div class="bg-white shadow-sm border-b">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-4">
            <form method="GET" class="grid grid-cols-1 md:grid-cols-5 gap-4">
                <div>
                    <label for="category" class="block text-sm font-medium text-gray-700">Category</label>
                    <select name="category" id="category" class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-indigo-500 focus:border-indigo-500">
                        <option value="">All Categories</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo htmlspecialchars($cat); ?>" <?php echo $category === $cat ? 'selected' : ''; ?>>
                                <?php echo ucfirst(htmlspecialchars($cat)); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div>
                    <label for="location" class="block text-sm font-medium text-gray-700">Location</label>
                    <input type="text" name="location" id="location" value="<?php echo htmlspecialchars($location); ?>" placeholder="Enter location"
                        class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-indigo-500 focus:border-indigo-500">
                </div>
                
                <div>
                    <label for="min_price" class="block text-sm font-medium text-gray-700">Min Price</label>
                    <input type="number" name="min_price" id="min_price" value="<?php echo htmlspecialchars($min_price); ?>" placeholder="Min ₹"
                        class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-indigo-500 focus:border-indigo-500">
                </div>
                
                <div>
                    <label for="max_price" class="block text-sm font-medium text-gray-700">Max Price</label>
                    <input type="number" name="max_price" id="max_price" value="<?php echo htmlspecialchars($max_price); ?>" placeholder="Max ₹"
                        class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-indigo-500 focus:border-indigo-500">
                </div>
                
                <div class="flex items-end">
                    <button type="submit" class="w-full bg-indigo-600 text-white px-4 py-2 rounded-md hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                        Filter
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Main Content -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <!-- Header -->
        <div class="mb-8">
            <h1 class="text-3xl font-bold text-gray-900 mb-2">Marketplace</h1>
            <p class="text-gray-600">Discover and rent items from our community</p>
        </div>

        <!-- Results Count -->
        <div class="mb-6">
            <p class="text-gray-600">Found <?php echo count($products); ?> items</p>
        </div>

        <!-- Products Grid -->
        <?php if (!empty($products)): ?>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
                <?php foreach ($products as $product): ?>
                    <div class="bg-white rounded-lg shadow-md overflow-hidden hover:shadow-lg transition-shadow duration-300 animate__animated animate__fadeIn">
                        <div class="relative">
                            <?php 
                            $image_path = $product['image_url'];
                            // If the path doesn't start with http or https, assume it's relative
                            if (!preg_match('/^https?:\/\//', $image_path)) {
                                $image_path = $image_path;
                            }
                            ?>
                            <img src="<?php echo htmlspecialchars($image_path); ?>" 
                                 alt="<?php echo htmlspecialchars($product['title']); ?>" 
                                 class="w-full h-48 object-cover"
                                 onerror="this.src='data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMjAwIiBoZWlnaHQ9IjIwMCIgdmlld0JveD0iMCAwIDIwMCAyMDAiIGZpbGw9Im5vbmUiIHhtbG5zPSJodHRwOi8vd3d3LnczLm9yZy8yMDAwL3N2ZyI+CjxyZWN0IHdpZHRoPSIyMDAiIGhlaWdodD0iMjAwIiBmaWxsPSIjRjNGNEY2Ii8+CjxwYXRoIGQ9Ik04MCAxMDBDODAgODkuNTQ0NyA4OC4wMDAxIDgxIDEwMCA4MUMxMTEuOTU2IDgxIDEyMCA4OS41NDQ3IDEyMCAxMDBDMTIwIDExMC40NTUgMTExLjk1NiAxMTkgMTAwIDExOUM4OC4wMDAxIDExOSA4MCAxMTAuNDU1IDgwIDEwMFoiIGZpbGw9IiM5Q0EzQUYiLz4KPHBhdGggZD0iTTEwMCAxMzBDMTEwLjQ1NSAxMzAgMTIwIDEyMC40NTUgMTIwIDExMEMxMjAgOTkuNTQ0NyAxMTAuNDU1IDkxIDEwMCA5MUM4OS4wMDAxIDkxIDgwIDk5LjU0NDcgODAgMTEwQzgwIDEyMC40NTUgODkuMDAwMSAxMzAgMTAwIDEzMFoiIGZpbGw9IiM5Q0EzQUYiLz4KPC9zdmc+Cg=='">
                            <div class="absolute top-2 right-2">
                                <span class="bg-green-500 text-white px-2 py-1 rounded-full text-xs font-medium">
                                    Available
                                </span>
                            </div>
                        </div>
                        
                        <div class="p-4">
                            <h3 class="text-lg font-semibold text-gray-900 mb-2">
                                <?php echo htmlspecialchars($product['title']); ?>
                            </h3>
                            
                            <p class="text-gray-600 text-sm mb-3 line-clamp-2">
                                <?php echo htmlspecialchars(substr($product['description'], 0, 100)); ?>...
                            </p>
                            
                            <div class="flex items-center justify-between mb-3">
                                <span class="text-xl font-bold text-indigo-600">
                                    ₹<?php echo number_format($product['price_per_day'], 2); ?>/day
                                </span>
                                <span class="text-sm text-gray-500 capitalize">
                                    <?php echo htmlspecialchars($product['category']); ?>
                                </span>
                            </div>
                            
                            <div class="text-sm text-gray-600 mb-4">
                                <p><strong>Location:</strong> <?php echo htmlspecialchars($product['location']); ?></p>
                                <p><strong>Owner:</strong> <?php echo htmlspecialchars($product['owner_name']); ?></p>
                                <p><strong>Available:</strong> <?php echo date('M d', strtotime($product['available_from'])); ?> - <?php echo date('M d, Y', strtotime($product['available_to'])); ?></p>
                            </div>
                            
                            <div class="flex space-x-2">
                                <a href="product-details.php?id=<?php echo $product['id']; ?>" 
                                   class="flex-1 bg-indigo-600 text-white text-center py-2 px-4 rounded-md hover:bg-indigo-700 transition duration-200">
                                    View Details
                                </a>
                                <?php if (isset($_SESSION['user_id']) && $_SESSION['user_id'] != $product['user_id']): ?>
                                    <button onclick="rentNow(<?php echo $product['id']; ?>)" 
                                            class="flex-1 bg-green-600 text-white py-2 px-4 rounded-md hover:bg-green-700 transition duration-200">
                                        Rent Now
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="text-center py-12">
                <div class="text-gray-400 mb-4">
                    <svg class="mx-auto h-12 w-12" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4" />
                    </svg>
                </div>
                <h3 class="text-lg font-medium text-gray-900 mb-2">No items found</h3>
                <p class="text-gray-500">Try adjusting your filters or check back later for new listings.</p>
            </div>
        <?php endif; ?>
    </div>

    <script>
        function rentNow(productId) {
            if (confirm('Would you like to rent this item?')) {
                window.location.href = `product-details.php?id=${productId}&action=rent`;
            }
        }
    </script>
</body>
</html> 