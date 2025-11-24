<?php
session_start();
require_once '../config/database.php';
require_once '../models/Booking.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php?error=' . urlencode('Please login to make a booking'));
    exit();
}

// Validate request method
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../index.php?error=' . urlencode('Invalid request method'));
    exit();
}

// Validate CSRF token
if (!isset($_POST['csrf_token']) || !validate_csrf_token($_POST['csrf_token'])) {
    header('Location: ../index.php?error=' . urlencode('Invalid request'));
    exit();
}

// Get and sanitize input
$product_id = intval($_POST['product_id'] ?? 0);
$start_date = sanitize_input($_POST['start_date'] ?? '');
$end_date = sanitize_input($_POST['end_date'] ?? '');
$security_deposit = floatval($_POST['security_deposit'] ?? 0);

// Validate input
$errors = [];

if ($product_id <= 0) {
    $errors[] = 'Invalid product selected';
}

if (empty($start_date) || empty($end_date)) {
    $errors[] = 'Please select rental dates';
}

// Validate dates
$start = new DateTime($start_date);
$end = new DateTime($end_date);
$today = new DateTime();

if ($start < $today) {
    $errors[] = 'Start date cannot be in the past';
}

if ($end < $start) {
    $errors[] = 'End date must be after start date';
}

// If there are validation errors, redirect back with error message
if (!empty($errors)) {
    header('Location: ../product.html?id=' . $product_id . '&error=' . urlencode($errors[0]));
    exit();
}

// Prepare booking data
$booking_data = [
    'product_id' => $product_id,
    'renter_id' => $_SESSION['user_id'],
    'start_date' => $start_date,
    'end_date' => $end_date,
    'security_deposit' => $security_deposit
];

// Create booking
$booking = new Booking($pdo);
$result = $booking->createBooking($booking_data);

if ($result['success']) {
    // If payment integration is enabled
    if (isset($_POST['payment_method']) && $_POST['payment_method'] === 'razorpay') {
        // Store booking details in session for payment processing
        $_SESSION['pending_booking'] = [
            'booking_id' => $result['booking_id'],
            'total_amount' => $result['total_price'] + $result['security_deposit']
        ];
        
        // Redirect to payment page
        header('Location: process-payment.php');
    } else {
        // For cash on delivery or other payment methods
        header('Location: ../bookings.php?message=' . urlencode('Booking created successfully'));
    }
} else {
    header('Location: ../product.html?id=' . $product_id . '&error=' . urlencode($result['message']));
}
exit();
?>