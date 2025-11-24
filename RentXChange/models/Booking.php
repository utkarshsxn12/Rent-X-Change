<?php
require_once __DIR__ . '/../config/database.php';

class Booking {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    // Create new booking
    public function createBooking($data) {
        try {
            // Start transaction
            $this->pdo->beginTransaction();

            // Check product availability
            $stmt = $this->pdo->prepare(
                "SELECT * FROM products 
                WHERE id = ? AND status = 'available' 
                AND available_from <= ? AND available_to >= ?"
            );
            $stmt->execute([$data['product_id'], $data['start_date'], $data['end_date']]);
            $product = $stmt->fetch();

            if (!$product) {
                throw new Exception('Product not available for selected dates');
            }

            // Check for overlapping bookings
            $stmt = $this->pdo->prepare(
                "SELECT COUNT(*) FROM bookings 
                WHERE product_id = ? 
                AND status IN ('pending', 'confirmed') 
                AND NOT (end_date < ? OR start_date > ?)"
            );
            $stmt->execute([$data['product_id'], $data['start_date'], $data['end_date']]);
            if ($stmt->fetchColumn() > 0) {
                throw new Exception('Product already booked for selected dates');
            }

            // Calculate total price
            $start = new DateTime($data['start_date']);
            $end = new DateTime($data['end_date']);
            $days = $end->diff($start)->days + 1;
            $total_price = $product['price_per_day'] * $days;

            // Calculate security deposit (if applicable)
            $security_deposit = isset($data['security_deposit']) ? $data['security_deposit'] : 0;

            // Insert booking
            $sql = "INSERT INTO bookings 
                    (product_id, renter_id, start_date, end_date, total_price, 
                    security_deposit, status, payment_status) 
                    VALUES (?, ?, ?, ?, ?, ?, 'pending', 'pending')";
            
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([
                $data['product_id'],
                $data['renter_id'],
                $data['start_date'],
                $data['end_date'],
                $total_price,
                $security_deposit
            ]);

            $booking_id = $this->pdo->lastInsertId();

            // Commit transaction
            $this->pdo->commit();

            return [
                'success' => true,
                'booking_id' => $booking_id,
                'total_price' => $total_price,
                'security_deposit' => $security_deposit,
                'message' => 'Booking created successfully'
            ];
        } catch (Exception $e) {
            // Rollback transaction on error
            $this->pdo->rollBack();
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }



    // Update payment status
    public function updatePaymentStatus($bookingId, $status, $paymentId = null) {
        try {
            $sql = "UPDATE bookings SET payment_status = ?, payment_id = ? WHERE id = ?";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([$status, $paymentId, $bookingId]);

            return [
                'success' => true,
                'message' => 'Payment status updated successfully'
            ];
        } catch (PDOException $e) {
            return [
                'success' => false,
                'message' => 'Failed to update payment status: ' . $e->getMessage()
            ];
        }
    }

    // Get booking by ID
    public function getBooking($bookingId) {
        try {
            $sql = "SELECT b.*, p.title as product_title, p.image_url, 
                           p.price_per_day, u.name as renter_name 
                    FROM bookings b 
                    JOIN products p ON b.product_id = p.id 
                    JOIN users u ON b.renter_id = u.id 
                    WHERE b.id = ?";
            
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([$bookingId]);
            
            return $stmt->fetch();
        } catch (PDOException $e) {
            return null;
        }
    }

    // Get user's bookings as renter
    public function getUserBookingsAsRenter($userId) {
        try {
            $sql = "SELECT b.*, p.title as product_title, p.image_url as product_image, 
                           u.name as owner_name, u.phone as owner_phone
                    FROM bookings b
                    JOIN products p ON b.product_id = p.id
                    JOIN users u ON p.user_id = u.id
                    WHERE b.renter_id = ?
                    ORDER BY b.created_at DESC";
            
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([$userId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('Error fetching user bookings as renter: ' . $e->getMessage());
            return [];
        }
    }

    // Get user's bookings as owner (items they've rented out)
    public function getUserBookingsAsOwner($userId) {
        try {
            $sql = "SELECT b.*, p.title as product_title, p.image_url as product_image,
                           u.name as renter_name, u.phone as renter_phone
                    FROM bookings b
                    JOIN products p ON b.product_id = p.id
                    JOIN users u ON b.renter_id = u.id
                    WHERE p.user_id = ?
                    ORDER BY b.created_at DESC";
            
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([$userId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('Error fetching user bookings as owner: ' . $e->getMessage());
            return [];
        }
    }

    // Get user's bookings (both as renter and owner)
    public function getUserBookings($userId, $status = null) {
        try {
            $sql = "SELECT b.*, p.title as product_title, p.image_url, 
                           u.name as owner_name, u.phone as owner_phone 
                    FROM bookings b 
                    JOIN products p ON b.product_id = p.id 
                    JOIN users u ON p.user_id = u.id 
                    WHERE b.renter_id = ?";
            
            $params = [$userId];

            if ($status) {
                $sql .= " AND b.status = ?";
                $params[] = $status;
            }

            $sql .= " ORDER BY b.created_at DESC";
            
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            return [];
        }
    }

    // Get bookings for user's products (as owner)
    public function getProductBookings($userId, $status = null) {
        try {
            $sql = "SELECT b.*, p.title as product_title, p.image_url, 
                           u.name as renter_name, u.phone as renter_phone 
                    FROM bookings b 
                    JOIN products p ON b.product_id = p.id 
                    JOIN users u ON b.renter_id = u.id 
                    WHERE p.user_id = ?";
            
            $params = [$userId];

            if ($status) {
                $sql .= " AND b.status = ?";
                $params[] = $status;
            }

            $sql .= " ORDER BY b.created_at DESC";
            
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            return [];
        }
    }

    // Cancel booking
    public function cancelBooking($bookingId, $userId) {
        try {
            // Check if user is authorized to cancel
            $booking = $this->getBookingById($bookingId);
            if (!$booking || $booking['renter_id'] != $userId) {
                return [
                    'success' => false,
                    'message' => 'Unauthorized to cancel this booking'
                ];
            }

            if ($booking['status'] != 'pending' && $booking['status'] != 'accepted') {
                return [
                    'success' => false,
                    'message' => 'Cannot cancel booking in current status'
                ];
            }

            $sql = "UPDATE bookings SET status = 'cancelled', updated_at = CURRENT_TIMESTAMP WHERE id = ?";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([$bookingId]);

            return [
                'success' => true,
                'message' => 'Booking cancelled successfully'
            ];
        } catch (PDOException $e) {
            return [
                'success' => false,
                'message' => 'Failed to cancel booking: ' . $e->getMessage()
            ];
        }
    }

    public function updateBookingStatus($booking_id, $new_status, $user_id) {
        try {
            // Get booking details
            $stmt = $this->pdo->prepare("
                SELECT b.*, p.user_id as product_owner_id 
                FROM bookings b 
                JOIN products p ON b.product_id = p.id 
                WHERE b.id = ?
            ");
            $stmt->execute([$booking_id]);
            $booking = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$booking) {
                return ["success" => false, "message" => "Booking not found"];
            }
            
            // Validate permissions
            $product_owner = $booking["product_owner_id"];
            $renter_id = $booking["renter_id"];
            
            $can_update = false;
            
            if ($user_id == $product_owner) {
                // Product owner can accept, reject, or mark as completed
                if (in_array($new_status, ["accepted", "rejected", "completed"])) {
                    $can_update = true;
                }
            } elseif ($user_id == $renter_id) {
                // Renter can cancel their own booking
                if ($new_status == "cancelled" && $booking["status"] == "pending") {
                    $can_update = true;
                }
            }
            
            if (!$can_update) {
                return ["success" => false, "message" => "You do not have permission to update this booking"];
            }
            
            // Update the booking status
            $stmt = $this->pdo->prepare("
                UPDATE bookings 
                SET status = ?, updated_at = CURRENT_TIMESTAMP 
                WHERE id = ?
            ");
            $stmt->execute([$new_status, $booking_id]);
            
            // Log the status update
            $timestamp = date('Y-m-d H:i:s');
            $log_message = "[$timestamp] Booking status updated - ID: $booking_id, New Status: $new_status, Updated by: $user_id\n";
            file_put_contents(__DIR__ . '/../debug.log', $log_message, FILE_APPEND);
            
            return ["success" => true, "message" => "Booking status updated successfully"];
            
        } catch (Exception $e) {
            return ["success" => false, "message" => "Error updating booking status: " . $e->getMessage()];
        }
    }

    // Get pending rent requests for product owners
    public function getPendingRequestsForOwner($owner_id) {
        try {
            $sql = "SELECT b.*, p.title as product_title, p.image_url, u.name as renter_name, u.phone as renter_phone
                    FROM bookings b 
                    JOIN products p ON b.product_id = p.id 
                    JOIN users u ON b.renter_id = u.id 
                    WHERE p.user_id = ? AND b.status = \"pending\"
                    ORDER BY b.created_at DESC";
            
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([$owner_id]);
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            return [];
        }
    }

    // Get booking by ID
    public function getBookingById($booking_id) {
        try {
            $sql = "SELECT b.*, p.title as product_title, p.image_url, p.user_id as product_owner_id, 
                           u.name as renter_name, u.phone as renter_phone
                    FROM bookings b 
                    JOIN products p ON b.product_id = p.id 
                    JOIN users u ON b.renter_id = u.id 
                    WHERE b.id = ?";
            
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([$booking_id]);
            
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            return null;
        }
    }
    
    // Get bookings where user is the renter
    public function getBookingsByRenterId($renter_id) {
        try {
            $sql = "SELECT b.*, p.title as product_title, p.image_url as product_image, 
                           u.name as owner_name, u.phone as owner_phone
                    FROM bookings b
                    JOIN products p ON b.product_id = p.id
                    JOIN users u ON p.user_id = u.id
                    WHERE b.renter_id = ?
                    ORDER BY b.created_at DESC";
            
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([$renter_id]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('Error fetching bookings by renter ID: ' . $e->getMessage());
            return [];
        }
    }
    
    // Get bookings where user is the product owner
    public function getBookingsByOwnerId($owner_id) {
        try {
            $sql = "SELECT b.*, p.title as product_title, p.image_url as product_image,
                           u.name as renter_name, u.phone as renter_phone
                    FROM bookings b
                    JOIN products p ON b.product_id = p.id
                    JOIN users u ON b.renter_id = u.id
                    WHERE p.user_id = ?
                    ORDER BY b.created_at DESC";
            
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([$owner_id]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('Error fetching bookings by owner ID: ' . $e->getMessage());
            return [];
        }
    }
}
