<?php
require_once 'config/session.php';
require_once 'config/error_handler.php';
require_once 'config/database.php';
require_once 'models/Product.php';

$product = new Product($pdo);
$result = $product->getProducts([], 1, 6);
$featured_products = $result["products"] ?? [];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>RentXChange - Peer-to-Peer Rental Marketplace</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    <style>
        .gradient-bg { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
        .floating { animation: floating 3s ease-in-out infinite; }
        @keyframes floating { 0%, 100% { transform: translateY(0px); } 50% { transform: translateY(-10px); } }
    </style>
</head>
<body class="scroll-smooth">
    <!-- Navigation -->
    <nav class="fixed w-full z-50 bg-white/90 backdrop-blur-md shadow-sm transition-all duration-300" id="navbar">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center py-4">
                <div class="flex items-center space-x-2">
                    <i class="fas fa-exchange-alt text-2xl text-purple-600"></i>
                    <span class="text-xl font-bold text-gray-900">RentXChange</span>
                </div>
                
                <div class="hidden md:flex items-center space-x-8">
                    <a href="#home" class="text-gray-700 hover:text-purple-600 transition-colors duration-200">Home</a>
                    <a href="#about" class="text-gray-700 hover:text-purple-600 transition-colors duration-200">About</a>
                    <a href="#marketplace" class="text-gray-700 hover:text-purple-600 transition-colors duration-200">Marketplace</a>
                    <a href="marketplace.php" class="text-gray-700 hover:text-purple-600 transition-colors duration-200">Browse All</a>
                    <?php if (SessionManager::isLoggedIn()): ?>
                        <a href="my-listings.php" class="text-gray-700 hover:text-purple-600 transition-colors duration-200">My Listings</a>
                        <a href="bookings.php" class="text-gray-700 hover:text-purple-600 transition-colors duration-200">Bookings</a>
                        <a href="auth/logout.php" class="bg-red-500 text-white px-4 py-2 rounded-lg hover:bg-red-600 transition-colors duration-200">Logout</a>
                    <?php else: ?>
                        <a href="login.php" class="text-gray-700 hover:text-purple-600 transition-colors duration-200">Login</a>
                        <a href="register.php" class="bg-purple-600 text-white px-4 py-2 rounded-lg hover:bg-purple-700 transition-colors duration-200">Sign Up</a>
                    <?php endif; ?>
                </div>
                
                <div class="md:hidden">
                    <button id="mobile-menu-btn" class="text-gray-700 hover:text-purple-600">
                        <i class="fas fa-bars text-xl"></i>
                    </button>
                </div>
            </div>
            
            <div id="mobile-menu" class="hidden md:hidden pb-4">
                <div class="flex flex-col space-y-4">
                    <a href="#home" class="text-gray-700 hover:text-purple-600 transition-colors duration-200">Home</a>
                    <a href="#about" class="text-gray-700 hover:text-purple-600 transition-colors duration-200">About</a>
                    <a href="#marketplace" class="text-gray-700 hover:text-purple-600 transition-colors duration-200">Marketplace</a>
                    <a href="marketplace.php" class="text-gray-700 hover:text-purple-600 transition-colors duration-200">Browse All</a>
                    <?php if (SessionManager::isLoggedIn()): ?>
                        <a href="my-listings.php" class="text-gray-700 hover:text-purple-600 transition-colors duration-200">My Listings</a>
                        <a href="bookings.php" class="text-gray-700 hover:text-purple-600 transition-colors duration-200">Bookings</a>
                        <a href="auth/logout.php" class="bg-red-500 text-white px-4 py-2 rounded-lg hover:bg-red-600 transition-colors duration-200">Logout</a>
                    <?php else: ?>
                        <a href="login.php" class="text-gray-700 hover:text-purple-600 transition-colors duration-200">Login</a>
                        <a href="register.php" class="bg-purple-600 text-white px-4 py-2 rounded-lg hover:bg-purple-700 transition-colors duration-200">Sign Up</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section id="home" class="gradient-bg min-h-screen flex items-center justify-center relative overflow-hidden">
        <div class="absolute inset-0 bg-black/20"></div>
        <div class="relative z-10 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
            <div data-aos="fade-up" data-aos-duration="1000">
                <h1 class="text-5xl md:text-7xl font-bold text-white mb-6 leading-tight">
                    Rent Anything,
                    <span class="text-yellow-300">Anywhere</span>
                </h1>
                <p class="text-xl md:text-2xl text-white/90 mb-8 max-w-3xl mx-auto">
                    Join the peer-to-peer rental revolution. List your items, find what you need, and earn money from your unused belongings.
                </p>
                <div class="flex flex-col sm:flex-row gap-4 justify-center items-center">
                    <a href="marketplace.php" class="bg-white text-purple-600 px-8 py-4 rounded-full text-lg font-semibold hover:bg-gray-100 transition-all duration-300 transform hover:scale-105 shadow-lg">
                        <i class="fas fa-search mr-2"></i>Browse Marketplace
                    </a>
                    <?php if (!SessionManager::isLoggedIn()): ?>
                        <a href="register.php" class="bg-yellow-400 text-gray-900 px-8 py-4 rounded-full text-lg font-semibold hover:bg-yellow-300 transition-all duration-300 transform hover:scale-105 shadow-lg">
                            <i class="fas fa-plus mr-2"></i>Start Earning
                        </a>
                    <?php else: ?>
                        <a href="list-product.php" class="bg-yellow-400 text-gray-900 px-8 py-4 rounded-full text-lg font-semibold hover:bg-yellow-300 transition-all duration-300 transform hover:scale-105 shadow-lg">
                            <i class="fas fa-plus mr-2"></i>List Your Item
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- Floating elements -->
        <div class="absolute top-20 left-10 floating">
            <i class="fas fa-couch text-4xl text-white/30"></i>
        </div>
        <div class="absolute top-40 right-20 floating" style="animation-delay: 1s;">
            <i class="fas fa-tools text-3xl text-white/30"></i>
        </div>
        <div class="absolute bottom-40 left-20 floating" style="animation-delay: 2s;">
            <i class="fas fa-bicycle text-3xl text-white/30"></i>
        </div>
    </section>

    <!-- About Section -->
    <section id="about" class="py-20 bg-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center mb-16" data-aos="fade-up">
                <h2 class="text-4xl md:text-5xl font-bold text-gray-900 mb-6">
                    Why Choose <span class="text-purple-600">RentXChange</span>?
                </h2>
                <p class="text-xl text-gray-600 max-w-3xl mx-auto">
                    We're revolutionizing the way people access and share resources. Our platform connects communities, reduces waste, and creates economic opportunities.
                </p>
            </div>
            
            <div class="grid md:grid-cols-3 gap-8">
                <div class="text-center p-6 rounded-xl bg-gradient-to-br from-purple-50 to-purple-100" data-aos="fade-up" data-aos-delay="100">
                    <div class="w-16 h-16 bg-purple-600 rounded-full flex items-center justify-center mx-auto mb-4">
                        <i class="fas fa-handshake text-2xl text-white"></i>
                    </div>
                    <h3 class="text-xl font-semibold text-gray-900 mb-3">Trust & Safety</h3>
                    <p class="text-gray-600">Verified users, secure payments, and comprehensive insurance coverage for all transactions.</p>
                </div>
                
                <div class="text-center p-6 rounded-xl bg-gradient-to-br from-green-50 to-green-100" data-aos="fade-up" data-aos-delay="200">
                    <div class="w-16 h-16 bg-green-600 rounded-full flex items-center justify-center mx-auto mb-4">
                        <i class="fas fa-leaf text-2xl text-white"></i>
                    </div>
                    <h3 class="text-xl font-semibold text-gray-900 mb-3">Sustainable Living</h3>
                    <p class="text-gray-600">Reduce waste and environmental impact by sharing resources instead of buying new.</p>
                </div>
                
                <div class="text-center p-6 rounded-xl bg-gradient-to-br from-yellow-50 to-yellow-100" data-aos="fade-up" data-aos-delay="300">
                    <div class="w-16 h-16 bg-yellow-600 rounded-full flex items-center justify-center mx-auto mb-4">
                        <i class="fas fa-dollar-sign text-2xl text-white"></i>
                    </div>
                    <h3 class="text-xl font-semibold text-gray-900 mb-3">Earn Money</h3>
                    <p class="text-gray-600">Turn your unused items into income. Set your own prices and earn from your belongings.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Featured Marketplace Section -->
    <section id="marketplace" class="py-20 bg-gray-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center mb-16" data-aos="fade-up">
                <h2 class="text-4xl md:text-5xl font-bold text-gray-900 mb-6">
                    Featured <span class="text-purple-600">Items</span>
                </h2>
                <p class="text-xl text-gray-600 max-w-3xl mx-auto">
                    Discover amazing items available for rent in your community. From tools to electronics, find what you need.
                </p>
            </div>
            
            <?php if (!empty($featured_products)): ?>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8" data-aos="fade-up" data-aos-delay="200">
                    <?php foreach ($featured_products as $product): ?>
                        <div class="bg-white rounded-xl shadow-lg overflow-hidden hover:shadow-xl transition-all duration-300 transform hover:-translate-y-2">
                            <div class="relative">
                                <?php 
                                $image_path = $product['image_url'] ?? '';
                                if (!preg_match('/^https?:\/\//', $image_path)) {
                                    $image_path = $image_path;
                                }
                                ?>
                                <img src="<?php echo htmlspecialchars($image_path); ?>" 
                                     alt="<?php echo htmlspecialchars($product['title'] ?? 'Product'); ?>" 
                                     class="w-full h-48 object-cover"
                                     onerror="this.src='data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMjAwIiBoZWlnaHQ9IjIwMCIgdmlld0JveD0iMCAwIDIwMCAyMDAiIGZpbGw9Im5vbmUiIHhtbG5zPSJodHRwOi8vd3d3LnczLm9yZy8yMDAwL3N2ZyI+CjxyZWN0IHdpZHRoPSIyMDAiIGhlaWdodD0iMjAwIiBmaWxsPSIjRjNGNEY2Ii8+CjxwYXRoIGQ9Ik04MCAxMDBDODAgODkuNTQ0NyA4OC4wMDAxIDgxIDEwMCA4MUMxMTEuOTU2IDgxIDEyMCA4OS41NDQ3IDEyMCAxMDBDMTIwIDExMC40NTUgMTExLjk1NiAxMTkgMTAwIDExOUM4OC4wMDAxIDExOSA4MCAxMTAuNDU1IDgwIDEwMFoiIGZpbGw9IiM5Q0EzQUYiLz4KPHBhdGggZD0iTTEwMCAxMzBDMTEwLjQ1NSAxMzAgMTIwIDEyMC40NTUgMTIwIDExMEMxMjAgOTkuNTQ0NyAxMTAuNDU1IDkxIDEwMCA5MUM4OS4wMDAxIDkxIDgwIDk5LjU0NDcgODAgMTEwQzgwIDEyMC40NTUgODkuMDAwMSAxMzAgMTAwIDEzMFoiIGZpbGw9IiM5Q0EzQUYiLz4KPC9zdmc+Cg=='">
                                <div class="absolute top-2 right-2">
                                    <span class="bg-green-500 text-white px-2 py-1 rounded-full text-xs font-medium">
                                        Available
                                    </span>
                                </div>
                            </div>
                            <div class="p-6">
                                <h3 class="text-xl font-semibold text-gray-900 mb-2"><?php echo htmlspecialchars($product['title'] ?? 'Untitled Product'); ?></h3>
                                <p class="text-gray-600 mb-4"><?php echo htmlspecialchars(substr($product['description'] ?? '', 0, 100)) . '...'; ?></p>
                                <div class="flex items-center justify-between">
                                    <div>
                                        <span class="text-2xl font-bold text-purple-600">$<?php echo number_format($product['price_per_day'] ?? 0, 2); ?></span>
                                        <span class="text-gray-500 text-sm">/day</span>
                                    </div>
                                    <a href="product-details.php?id=<?php echo $product['id'] ?? 0; ?>" 
                                       class="bg-purple-600 text-white px-4 py-2 rounded-lg hover:bg-purple-700 transition-colors duration-200">
                                        View Details
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                
                <div class="text-center mt-12" data-aos="fade-up" data-aos-delay="400">
                    <a href="marketplace.php" class="bg-purple-600 text-white px-8 py-4 rounded-full text-lg font-semibold hover:bg-purple-700 transition-all duration-300 transform hover:scale-105 shadow-lg">
                        <i class="fas fa-arrow-right mr-2"></i>View All Items
                    </a>
                </div>
            <?php else: ?>
                <div class="text-center py-12" data-aos="fade-up">
                    <i class="fas fa-box-open text-6xl text-gray-300 mb-4"></i>
                    <h3 class="text-xl font-semibold text-gray-600 mb-2">No Items Available</h3>
                    <p class="text-gray-500">Be the first to list an item!</p>
                    <?php if (SessionManager::isLoggedIn()): ?>
                        <a href="list-product.php" class="inline-block mt-4 bg-purple-600 text-white px-6 py-3 rounded-lg hover:bg-purple-700 transition-colors duration-200">
                            List Your First Item
                        </a>
                    <?php else: ?>
                        <a href="register.php" class="inline-block mt-4 bg-purple-600 text-white px-6 py-3 rounded-lg hover:bg-purple-700 transition-colors duration-200">
                            Sign Up to List Items
                        </a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- Footer -->
    <footer class="bg-gray-900 text-white py-12">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid md:grid-cols-4 gap-8">
                <div>
                    <div class="flex items-center space-x-2 mb-4">
                        <i class="fas fa-exchange-alt text-2xl text-purple-400"></i>
                        <span class="text-xl font-bold">RentXChange</span>
                    </div>
                    <p class="text-gray-400">Connecting communities through shared resources and sustainable living.</p>
                </div>
                
                <div>
                    <h4 class="text-lg font-semibold mb-4">Quick Links</h4>
                    <ul class="space-y-2">
                        <li><a href="#home" class="text-gray-400 hover:text-white transition-colors duration-200">Home</a></li>
                        <li><a href="#about" class="text-gray-400 hover:text-white transition-colors duration-200">About</a></li>
                        <li><a href="#marketplace" class="text-gray-400 hover:text-white transition-colors duration-200">Marketplace</a></li>
                        <li><a href="marketplace.php" class="text-gray-400 hover:text-white transition-colors duration-200">Browse All</a></li>
                    </ul>
                </div>
                
                <div>
                    <h4 class="text-lg font-semibold mb-4">Account</h4>
                    <ul class="space-y-2">
                        <?php if (SessionManager::isLoggedIn()): ?>
                            <li><a href="my-listings.php" class="text-gray-400 hover:text-white transition-colors duration-200">My Listings</a></li>
                            <li><a href="bookings.php" class="text-gray-400 hover:text-white transition-colors duration-200">Bookings</a></li>
                            <li><a href="list-product.php" class="text-gray-400 hover:text-white transition-colors duration-200">List Item</a></li>
                            <li><a href="auth/logout.php" class="text-gray-400 hover:text-white transition-colors duration-200">Logout</a></li>
                        <?php else: ?>
                            <li><a href="login.php" class="text-gray-400 hover:text-white transition-colors duration-200">Login</a></li>
                            <li><a href="register.php" class="text-gray-400 hover:text-white transition-colors duration-200">Sign Up</a></li>
                        <?php endif; ?>
                    </ul>
                </div>
                
                <div>
                    <h4 class="text-lg font-semibold mb-4">Connect</h4>
                    <div class="flex space-x-4">
                        <a href="#" class="text-gray-400 hover:text-white transition-colors duration-200">
                            <i class="fab fa-facebook text-xl"></i>
                        </a>
                        <a href="#" class="text-gray-400 hover:text-white transition-colors duration-200">
                            <i class="fab fa-twitter text-xl"></i>
                        </a>
                        <a href="#" class="text-gray-400 hover:text-white transition-colors duration-200">
                            <i class="fab fa-instagram text-xl"></i>
                        </a>
                        <a href="#" class="text-gray-400 hover:text-white transition-colors duration-200">
                            <i class="fab fa-linkedin text-xl"></i>
                        </a>
                    </div>
                </div>
            </div>
            
            <div class="border-t border-gray-800 mt-8 pt-8 text-center">
                <p class="text-gray-400">&copy; 2025 RentXChange. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <script>
        // Initialize AOS
        AOS.init({
            duration: 1000,
            once: true,
            offset: 100
        });

        // Navbar scroll effect
        window.addEventListener('scroll', function() {
            const navbar = document.getElementById('navbar');
            if (window.scrollY > 50) {
                navbar.classList.add('bg-white/95', 'shadow-lg');
            } else {
                navbar.classList.remove('bg-white/95', 'shadow-lg');
            }
        });

        // Mobile menu toggle
        document.getElementById('mobile-menu-btn').addEventListener('click', function() {
            const mobileMenu = document.getElementById('mobile-menu');
            mobileMenu.classList.toggle('hidden');
        });

        // Smooth scroll for navigation links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            });
        });

        // Close mobile menu when clicking on a link
        document.querySelectorAll('#mobile-menu a').forEach(link => {
            link.addEventListener('click', function() {
                document.getElementById('mobile-menu').classList.add('hidden');
            });
        });
    </script>
</body>
</html>
