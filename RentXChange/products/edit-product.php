<?php
session_start();
require_once '../config/database.php';
require_once '../models/Product.php';

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Check if user is logged in
if (!isLoggedIn()) {
    header('Location: ../login.php?error=' . urlencode('Please log in to edit products'));
    exit;
}

// Validate product ID
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: ../my-listings.php?error=' . urlencode('Invalid product ID'));
    exit;
}

$product_id = intval($_GET['id']);
$user_id = getCurrentUserId();

try {
    // Log the request
    error_log("Edit product request - Product ID: $product_id, User ID: $user_id");
    
    // Initialize Product class and get product details
    $product = new Product();
    $product_details = $product->getProduct($product_id);
    
    if (!$product_details) {
        error_log("Product not found - ID: $product_id");
        throw new Exception('Product not found');
    }
    
    if ($product_details['user_id'] != $user_id) {
        error_log("Unauthorized edit attempt - Product ID: $product_id, User ID: $user_id, Owner ID: {$product_details['user_id']}");
        throw new Exception('You do not have permission to edit this product');
    }
    
    if ($product_details['status'] === 'deleted') {
        error_log("Attempt to edit deleted product - ID: $product_id");
        throw new Exception('Cannot edit deleted product');
    }
    
    // Log successful authorization
    error_log("Edit authorization successful - Product ID: $product_id, User ID: $user_id");
    
} catch (PDOException $e) {
    error_log("Database error in edit-product.php: " . $e->getMessage());
    header('Location: ../my-listings.php?error=' . urlencode('A database error occurred. Please try again later.'));
    exit;
} catch (Exception $e) {
    error_log("Error in edit-product.php: " . $e->getMessage());
    header('Location: ../my-listings.php?error=' . urlencode($e->getMessage()));
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Product - RentXChange</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css">
</head>
<body class="bg-gray-100">
    <div class="min-h-screen py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                <div class="flex justify-between items-center mb-6">
                    <h2 class="text-2xl font-bold text-gray-900">Edit Product</h2>
                    <a href="../my-listings.php" class="text-blue-600 hover:text-blue-800">Back to My Listings</a>
                </div>

                <?php if (isset($_GET['error'])): ?>
                    <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
                        <?php echo htmlspecialchars($_GET['error']); ?>
                    </div>
                <?php endif; ?>

                <form action="update-product.php" method="POST" enctype="multipart/form-data" class="space-y-6">
                    <input type="hidden" name="product_id" value="<?php echo $product_id; ?>">

                    <div>
                        <label for="title" class="block text-sm font-medium text-gray-700">Product Name</label>
                        <input type="text" name="title" id="title" value="<?php echo htmlspecialchars($product_details['title']); ?>" required
                               class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                    </div>

                    <div>
                        <label for="description" class="block text-sm font-medium text-gray-700">Description</label>
                        <textarea name="description" id="description" rows="4" required
                                  class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"><?php echo htmlspecialchars($product_details['description']); ?></textarea>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label for="price_per_day" class="block text-sm font-medium text-gray-700">Price per Day ($)</label>
                            <input type="number" name="price_per_day" id="price_per_day" step="0.01" min="0" required
                                   value="<?php echo htmlspecialchars($product_details['price_per_day']); ?>"
                                   class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                        </div>

                        <div>
                            <label for="category" class="block text-sm font-medium text-gray-700">Category</label>
                            <select name="category" id="category" required
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                                <option value="electronics" <?php echo $product_details['category'] === 'electronics' ? 'selected' : ''; ?>>Electronics</option>
                                <option value="furniture" <?php echo $product_details['category'] === 'furniture' ? 'selected' : ''; ?>>Furniture</option>
                                <option value="clothing" <?php echo $product_details['category'] === 'clothing' ? 'selected' : ''; ?>>Clothing</option>
                                <option value="sports" <?php echo $product_details['category'] === 'sports' ? 'selected' : ''; ?>>Sports Equipment</option>
                                <option value="tools" <?php echo $product_details['category'] === 'tools' ? 'selected' : ''; ?>>Tools</option>
                                <option value="other" <?php echo $product_details['category'] === 'other' ? 'selected' : ''; ?>>Other</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label for="available_from" class="block text-sm font-medium text-gray-700">Available From</label>
                            <input type="date" name="available_from" id="available_from" required
                                   value="<?php echo htmlspecialchars($product_details['available_from']); ?>"
                                   class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                        </div>

                        <div>
                            <label for="available_to" class="block text-sm font-medium text-gray-700">Available To</label>
                            <input type="date" name="available_to" id="available_to" required
                                   value="<?php echo htmlspecialchars($product_details['available_to']); ?>"
                                   class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                        </div>
                    </div>

                    <div>
                        <label for="location" class="block text-sm font-medium text-gray-700">Location</label>
                        <input type="text" name="location" id="location" required
                               value="<?php echo htmlspecialchars($product_details['location']); ?>"
                               class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700">Current Image</label>
                        <img src="<?php echo htmlspecialchars($product_details['image_url']); ?>" alt="Current product image" class="mt-2 h-48 w-auto object-cover rounded-lg">
                    </div>

                    <div>
                        <label for="image" class="block text-sm font-medium text-gray-700">Update Image (optional)</label>
                        <input type="file" name="image" id="image" accept="image/*"
                               class="mt-1 block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100">
                    </div>

                    <div class="flex justify-end space-x-4">
                        <a href="../my-listings.php" class="inline-flex justify-center py-2 px-4 border border-gray-300 shadow-sm text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                            Cancel
                        </a>
                        <button type="submit" class="inline-flex justify-center py-2 px-4 border border-transparent shadow-sm text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                            Save Changes
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        // Validate date range
        document.querySelector('form').addEventListener('submit', function(e) {
            const fromDate = new Date(document.getElementById('available_from').value);
            const toDate = new Date(document.getElementById('available_to').value);
            
            if (fromDate > toDate) {
                e.preventDefault();
                alert('Available From date must be before Available To date');
            }
        });
    </script>
</body>
</html>