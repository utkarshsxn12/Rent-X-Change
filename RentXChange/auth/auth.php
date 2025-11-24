<?php
// Remove duplicate session configuration since it's handled by SessionManager
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';

// Debug session information
file_put_contents(__DIR__ . '/../debug.log', '[' . date('Y-m-d H:i:s') . '] Auth class - Session ID: ' . session_id() . "\n", FILE_APPEND);

class Auth {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    // Register new user
    public function register($name, $email, $password, $phone) {
        try {
            // Check if email already exists
            $stmt = $this->pdo->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                return ['success' => false, 'message' => 'Email already registered'];
            }

            // Hash password
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);

            // Insert new user
            $stmt = $this->pdo->prepare("INSERT INTO users (name, email, password, phone) VALUES (?, ?, ?, ?)");
            $stmt->execute([$name, $email, $hashed_password, $phone]);

            return ['success' => true, 'message' => 'Registration successful'];
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Registration failed: ' . $e->getMessage()];
        }
    }

    // Login user
    public function login($email, $password) {
        try {
            // Get user by email
            $stmt = $this->pdo->prepare("SELECT * FROM users WHERE email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password'])) {
                // Set session variables
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['name'];
                $_SESSION['user_email'] = $user['email'];
                $_SESSION['is_admin'] = (bool)$user['is_admin'];

                // Generate CSRF token
                generate_csrf_token();

                return ['success' => true, 'message' => 'Login successful'];
            }

            return ['success' => false, 'message' => 'Invalid email or password'];
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Login failed: ' . $e->getMessage()];
        }
    }

    // Logout user
    public function logout() {
        session_unset();
        session_destroy();
        return ['success' => true, 'message' => 'Logout successful'];
    }

    // Reset password
    public function resetPassword($email) {
        try {
            // Check if email exists
            $stmt = $this->pdo->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if (!$user) {
                return ['success' => false, 'message' => 'Email not found'];
            }

            // Generate reset token
            $token = generate_token();
            $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));

            // Save reset token
            $stmt = $this->pdo->prepare("UPDATE users SET reset_token = ?, reset_expires = ? WHERE id = ?");
            $stmt->execute([$token, $expires, $user['id']]);

            // TODO: Send reset email
            // For now, just return the token
            return ['success' => true, 'message' => 'Password reset link sent', 'token' => $token];
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Password reset failed: ' . $e->getMessage()];
        }
    }

    // Update password
    public function updatePassword($user_id, $new_password) {
        try {
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            $stmt = $this->pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
            $stmt->execute([$hashed_password, $user_id]);

            return ['success' => true, 'message' => 'Password updated successfully'];
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Password update failed: ' . $e->getMessage()];
        }
    }

    // Get user profile
    public function getUserProfile($user_id) {
        try {
            $stmt = $this->pdo->prepare("SELECT id, name, email, phone, is_admin FROM users WHERE id = ?");
            $stmt->execute([$user_id]);
            return $stmt->fetch();
        } catch (PDOException $e) {
            return null;
        }
    }

    // Update user profile
    public function updateProfile($user_id, $name, $phone) {
        try {
            $stmt = $this->pdo->prepare("UPDATE users SET name = ?, phone = ? WHERE id = ?");
            $stmt->execute([$name, $phone, $user_id]);

            return ['success' => true, 'message' => 'Profile updated successfully'];
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Profile update failed: ' . $e->getMessage()];
        }
    }

    // Check if user is admin
    public function isAdmin($user_id) {
        try {
            $stmt = $this->pdo->prepare("SELECT is_admin FROM users WHERE id = ?");
            $stmt->execute([$user_id]);
            $user = $stmt->fetch();
            return $user && $user['is_admin'];
        } catch (PDOException $e) {
            return false;
        }
    }

    // Get all users (admin only)
    public function getAllUsers() {
        try {
            $stmt = $this->pdo->prepare("SELECT id, name, email, phone, is_admin, created_at FROM users ORDER BY created_at DESC");
            $stmt->execute();
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            return [];
        }
    }

    // Update user admin status
    public function updateAdminStatus($user_id, $is_admin) {
        try {
            $stmt = $this->pdo->prepare("UPDATE users SET is_admin = ? WHERE id = ?");
            $stmt->execute([$is_admin ? 1 : 0, $user_id]);

            return ['success' => true, 'message' => 'Admin status updated successfully'];
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Failed to update admin status: ' . $e->getMessage()];
        }
    }
}

// Create Auth instance
$auth = new Auth($pdo);
?>