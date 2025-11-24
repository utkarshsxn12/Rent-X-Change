<?php
require_once __DIR__ . '/../config/database.php';

class Product {
    private $pdo;

    public function __construct($pdo = null) {
        try {
            file_put_contents(__DIR__ . '/../debug.log', '[' . date('Y-m-d H:i:s') . '] Initializing Product class\n', FILE_APPEND);
            
            if ($pdo === null) {
                file_put_contents(__DIR__ . '/../debug.log', '[' . date('Y-m-d H:i:s') . '] No PDO provided, requiring database.php\n', FILE_APPEND);
                require_once __DIR__ . '/../config/database.php';
                global $pdo;
            }
            
            $this->pdo = $pdo;
            
            if (!$this->pdo) {
                file_put_contents(__DIR__ . '/../debug.log', '[' . date('Y-m-d H:i:s') . '] Database connection failed: PDO is null\n', FILE_APPEND);
                throw new Exception('Database connection failed: PDO is null');
            }
            
            // Test the connection
            $this->pdo->query('SELECT 1');
            file_put_contents(__DIR__ . '/../debug.log', '[' . date('Y-m-d H:i:s') . '] Database connection successful\n', FILE_APPEND);
        } catch (Exception $e) {
            file_put_contents(__DIR__ . '/../debug.log', '[' . date('Y-m-d H:i:s') . '] Error in constructor: ' . $e->getMessage() . '\n', FILE_APPEND);
            throw $e;
        }
    }

    // Create new product listing
    public function createProduct($userId, $data) {
        try {
            // Validate required fields
            $required_fields = ['title', 'description', 'price_per_day', 'image_url', 'available_from', 'available_to', 'location', 'category'];
            foreach ($required_fields as $field) {
                if (!isset($data[$field]) || empty($data[$field])) {
                    throw new Exception("Missing required field: {$field}");
                }
            }

            // Log connection status and input data
            file_put_contents(__DIR__ . '/../debug.log', '[' . date('Y-m-d H:i:s') . '] Creating product - User ID: ' . $userId . "\n", FILE_APPEND);
            file_put_contents(__DIR__ . '/../debug.log', '[' . date('Y-m-d H:i:s') . '] Input data: ' . print_r($data, true) . "\n", FILE_APPEND);
            
            // Validate database connection
            if (!$this->pdo) {
                throw new Exception('Database connection is not available');
            }
            
            $sql = "INSERT INTO products (user_id, title, description, price_per_day, image_url, 
                    available_from, available_to, location, category, status, created_at) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'available', NOW())";
            
            // Log SQL query
            file_put_contents(__DIR__ . '/../debug.log', '[' . date('Y-m-d H:i:s') . '] SQL Query: ' . $sql . "\n", FILE_APPEND);
            file_put_contents(__DIR__ . '/../debug.log', '[' . date('Y-m-d H:i:s') . '] Parameters: ' . print_r([
                $userId,
                $data['title'],
                $data['description'],
                $data['price_per_day'],
                $data['image_url'],
                $data['available_from'],
                $data['available_to'],
                $data['location'],
                $data['category']
            ], true) . "\n", FILE_APPEND);
            
            $stmt = $this->pdo->prepare($sql);
            $success = $stmt->execute([
                $userId,
                $data['title'],
                $data['description'],
                $data['price_per_day'],
                $data['image_url'],
                $data['available_from'],
                $data['available_to'],
                $data['location'],
                $data['category']
            ]);

            if (!$success) {
                $error = $stmt->errorInfo();
                throw new Exception('Database error: ' . $error[2]);
            }

            // Log success
            $lastId = $this->pdo->lastInsertId();
            file_put_contents(__DIR__ . '/../debug.log', '[' . date('Y-m-d H:i:s') . '] Insert successful. Last ID: ' . $lastId . "\n", FILE_APPEND);

            return [
                'success' => true,
                'product_id' => $lastId,
                'message' => 'Product listed successfully'
            ];
        } catch (PDOException $e) {
            file_put_contents(__DIR__ . '/../debug.log', '[' . date('Y-m-d H:i:s') . '] PDO Error: ' . $e->getMessage() . "\n", FILE_APPEND);
            return [
                'success' => false,
                'message' => 'Database error occurred while creating product'
            ];
        } catch (Exception $e) {
            file_put_contents(__DIR__ . '/../debug.log', '[' . date('Y-m-d H:i:s') . '] Error: ' . $e->getMessage() . "\n", FILE_APPEND);
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    // Get all unique categories
    public function getCategories() {
        try {
            $sql = "SELECT DISTINCT category FROM products WHERE category IS NOT NULL AND category != '' ORDER BY category";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_COLUMN);
        } catch (PDOException $e) {
            error_log('Error fetching categories: ' . $e->getMessage());
            return [];
        }
    }

    // Get product by ID
    public function getProduct($productId) {
        try {
            $sql = "SELECT p.*, u.name as owner_name, u.phone as owner_phone 
                    FROM products p 
                    JOIN users u ON p.user_id = u.id 
                    WHERE p.id = ? AND p.status != 'deleted'";
            
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([$productId]);
            
            return $stmt->fetch();
        } catch (PDOException $e) {
            return null;
        }
    }

    // Clear product availability for a date range (used when cancelling bookings)
    public function clearAvailability($productId, $startDate, $endDate) {
        try {
            // For now, we'll just log that this method was called
            // In a real implementation, this would update the product's availability
            file_put_contents(__DIR__ . '/../debug.log', '[' . date('Y-m-d H:i:s') . '] Clearing availability for product ' . $productId . ' from ' . $startDate . ' to ' . $endDate . "\n", FILE_APPEND);
            
            return true;
        } catch (Exception $e) {
            file_put_contents(__DIR__ . '/../debug.log', '[' . date('Y-m-d H:i:s') . '] Error in clearAvailability: ' . $e->getMessage() . "\n", FILE_APPEND);
            return false;
        }
    }
    
    // Update product availability for a date range
    public function updateAvailability($productId, $startDate, $endDate, $isAvailable = true) {
        try {
            // Log the availability update
            $status = $isAvailable ? 'available' : 'unavailable';
            file_put_contents(__DIR__ . '/../debug.log', '[' . date('Y-m-d H:i:s') . '] Setting product ' . $productId . ' as ' . $status . ' from ' . $startDate . ' to ' . $endDate . "\n", FILE_APPEND);
            
            // In a real implementation, this would update a product_availability table
            // For now, we'll just update the product status if it's being marked as unavailable
            if (!$isAvailable) {
                $stmt = $this->pdo->prepare("UPDATE products SET status = 'rented' WHERE id = ?");
                $stmt->execute([$productId]);
            }
            
            return true;
        } catch (Exception $e) {
            file_put_contents(__DIR__ . '/../debug.log', '[' . date('Y-m-d H:i:s') . '] Error in updateAvailability: ' . $e->getMessage() . "\n", FILE_APPEND);
            return false;
        }
    }
    
    // Update product
    public function updateProduct($productId, $userId, $data) {
        try {
            file_put_contents(__DIR__ . '/../debug.log', '[' . date('Y-m-d H:i:s') . '] Attempting to update product ' . $productId . ' by user ' . $userId . "\n", FILE_APPEND);
            file_put_contents(__DIR__ . '/../debug.log', '[' . date('Y-m-d H:i:s') . '] Update data: ' . json_encode($data) . "\n", FILE_APPEND);
            
            // Check if user owns the product
            $stmt = $this->pdo->prepare("SELECT user_id, status FROM products WHERE id = ?");
            $stmt->execute([$productId]);
            $product = $stmt->fetch();

            if (!$product) {
                throw new Exception('Product not found');
            }

            if ($product['user_id'] != $userId) {
                throw new Exception('Unauthorized to update this product');
            }

            if ($product['status'] === 'deleted') {
                throw new Exception('Cannot update deleted product');
            }

            $sql = "UPDATE products 
                    SET title = ?, description = ?, price_per_day = ?, 
                        available_from = ?, available_to = ?, location = ?, 
                        category = ?, status = ?, updated_at = NOW() 
                    WHERE id = ?";
            
            file_put_contents(__DIR__ . '/../debug.log', '[' . date('Y-m-d H:i:s') . '] Update SQL: ' . $sql . "\n", FILE_APPEND);
            
            $stmt = $this->pdo->prepare($sql);
            $result = $stmt->execute([
                $data['title'],
                $data['description'],
                $data['price_per_day'],
                $data['available_from'],
                $data['available_to'],
                $data['location'],
                $data['category'],
                $data['status'],
                $productId
            ]);

            if (!$result) {
                throw new Exception('Failed to update product');
            }

            file_put_contents(__DIR__ . '/../debug.log', '[' . date('Y-m-d H:i:s') . '] Successfully updated product ' . $productId . "\n", FILE_APPEND);

            return [
                'success' => true,
                'message' => 'Product updated successfully'
            ];
        } catch (Exception $e) {
            file_put_contents(__DIR__ . '/../debug.log', '[' . date('Y-m-d H:i:s') . '] Error in updateProduct: ' . $e->getMessage() . "\n", FILE_APPEND);
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    // Delete product (soft delete)
    public function deleteProduct($productId, $userId) {
        try {
            file_put_contents(__DIR__ . '/../debug.log', '[' . date('Y-m-d H:i:s') . '] Attempting to delete product ' . $productId . ' by user ' . $userId . "\n", FILE_APPEND);
            
            // Check if product exists and user owns it
            $stmt = $this->pdo->prepare("SELECT user_id, status FROM products WHERE id = ?");
            $stmt->execute([$productId]);
            $product = $stmt->fetch();

            if (!$product) {
                throw new Exception('Product not found');
            }

            if ($product['user_id'] != $userId) {
                throw new Exception('Unauthorized to delete this product');
            }

            if ($product['status'] === 'deleted') {
                throw new Exception('Product is already deleted');
            }

            $sql = "UPDATE products SET status = 'deleted', updated_at = NOW() WHERE id = ?";
            $stmt = $this->pdo->prepare($sql);
            $result = $stmt->execute([$productId]);

            if (!$result) {
                throw new Exception('Failed to delete product');
            }

            file_put_contents(__DIR__ . '/../debug.log', '[' . date('Y-m-d H:i:s') . '] Successfully deleted product ' . $productId . "\n", FILE_APPEND);

            return [
                'success' => true,
                'message' => 'Product deleted successfully'
            ];
        } catch (Exception $e) {
            file_put_contents(__DIR__ . '/../debug.log', '[' . date('Y-m-d H:i:s') . '] Error in deleteProduct: ' . $e->getMessage() . "\n", FILE_APPEND);
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    // Get products by user ID
    public function getUserProducts($userId) {
        try {
            file_put_contents(__DIR__ . '/../debug.log', '[' . date('Y-m-d H:i:s') . '] Fetching products for user ID: ' . $userId . "\n", FILE_APPEND);
            
            $sql = "SELECT * FROM products WHERE user_id = ? AND status != 'deleted' ORDER BY created_at DESC";
            file_put_contents(__DIR__ . '/../debug.log', '[' . date('Y-m-d H:i:s') . '] SQL Query: ' . $sql . "\n", FILE_APPEND);
            
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([$userId]);
            $results = $stmt->fetchAll();
            
            file_put_contents(__DIR__ . '/../debug.log', '[' . date('Y-m-d H:i:s') . '] Number of products found: ' . count($results) . "\n", FILE_APPEND);
            return $results;
        } catch (PDOException $e) {
            file_put_contents(__DIR__ . '/../debug.log', '[' . date('Y-m-d H:i:s') . '] Error fetching products: ' . $e->getMessage() . "\n", FILE_APPEND);
            return [];
        }
    }

    // Get all products with filters
    public function getProducts($filters = [], $page = 1, $limit = 10) {
        try {
            $conditions = ["status != 'deleted'"];
            $params = [];

            if (!empty($filters['category'])) {
                $conditions[] = "category = ?";
                $params[] = $filters['category'];
            }

            if (!empty($filters['location'])) {
                $conditions[] = "location LIKE ?";
                $params[] = '%' . $filters['location'] . '%';
            }

            if (!empty($filters['min_price'])) {
                $conditions[] = "price_per_day >= ?";
                $params[] = $filters['min_price'];
            }

            if (!empty($filters['max_price'])) {
                $conditions[] = "price_per_day <= ?";
                $params[] = $filters['max_price'];
            }

            if (!empty($filters['available_from'])) {
                $conditions[] = "available_from <= ? AND available_to >= ?";
                $params[] = $filters['available_from'];
                $params[] = $filters['available_from'];
            }

            $where = !empty($conditions) ? 'WHERE ' . implode(' AND ', $conditions) : '';
            $offset = ($page - 1) * $limit;

            $sql = "SELECT p.*, u.name as owner_name 
                    FROM products p 
                    JOIN users u ON p.user_id = u.id 
                    $where 
                    ORDER BY p.created_at DESC 
                    LIMIT ? OFFSET ?";
            
            $params[] = $limit;
            $params[] = $offset;

            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            
            return [
                'products' => $stmt->fetchAll(),
                'page' => $page,
                'limit' => $limit
            ];
        } catch (PDOException $e) {
            return [
                'products' => [],
                'page' => $page,
                'limit' => $limit,
                'error' => $e->getMessage()
            ];
        }
    }



    // Check product availability for given dates
    public function checkAvailability($productId, $startDate, $endDate) {
        try {
            // Check if product exists and is available
            $stmt = $this->pdo->prepare(
                "SELECT * FROM products 
                WHERE id = ? 
                AND status = 'available' 
                AND available_from <= ? 
                AND available_to >= ?"
            );
            $stmt->execute([$productId, $startDate, $endDate]);
            $product = $stmt->fetch();

            if (!$product) {
                return [
                    'available' => false,
                    'message' => 'Product not available for selected dates'
                ];
            }

            // Check if there are any overlapping bookings
            $stmt = $this->pdo->prepare(
                "SELECT COUNT(*) FROM bookings 
                WHERE product_id = ? 
                AND status IN ('pending', 'confirmed') 
                AND NOT (end_date < ? OR start_date > ?)"
            );
            $stmt->execute([$productId, $startDate, $endDate]);
            $overlapping = $stmt->fetchColumn();

            return [
                'available' => $overlapping === 0,
                'message' => $overlapping === 0 ? 'Available' : 'Already booked for selected dates'
            ];
        } catch (PDOException $e) {
            return [
                'available' => false,
                'message' => 'Error checking availability'
            ];
        }
    }
}

// Create Product instance
$product = new Product($pdo);
?>