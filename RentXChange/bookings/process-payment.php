<?php
session_start();
require_once '../config/database.php';
require_once '../models/Booking.php';

// Check if there's a pending booking
if (!isset($_SESSION['pending_booking'])) {
    header('Location: ../index.php?error=' . urlencode('No pending booking found'));
    exit();
}

// Razorpay API configuration
$razorpay_key_id = 'YOUR_RAZORPAY_KEY_ID'; // Replace with actual key
$razorpay_key_secret = 'YOUR_RAZORPAY_KEY_SECRET'; // Replace with actual secret

// Get booking details from session
$booking_id = $_SESSION['pending_booking']['booking_id'];
$amount = $_SESSION['pending_booking']['total_amount'];

// Initialize booking object
$booking = new Booking($pdo);

// Get booking details from database
$booking_details = $booking->getBooking($booking_id);
if (!$booking_details) {
    header('Location: ../index.php?error=' . urlencode('Invalid booking'));
    exit();
}

// Handle payment verification
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['razorpay_payment_id'])) {
    $payment_id = $_POST['razorpay_payment_id'];
    $signature = $_POST['razorpay_signature'];
    $order_id = $_POST['razorpay_order_id'];

    // Verify payment signature
    $generated_signature = hash_hmac('sha256', $order_id . '|' . $payment_id, $razorpay_key_secret);

    if ($generated_signature === $signature) {
        // Payment successful
        try {
            // Start transaction
            $pdo->beginTransaction();

            // Update booking status
            $booking->updateBookingStatus($booking_id, 'confirmed', $payment_id);
            $booking->updatePaymentStatus($booking_id, 'paid', $payment_id);

            // Commit transaction
            $pdo->commit();

            // Clear pending booking from session
            unset($_SESSION['pending_booking']);

            // Return success response for AJAX request
            echo json_encode([
                'success' => true,
                'message' => 'Payment successful',
                'redirect' => '../bookings.php?message=' . urlencode('Booking confirmed successfully')
            ]);
        } catch (Exception $e) {
            $pdo->rollBack();
            echo json_encode([
                'success' => false,
                'message' => 'Payment verification failed: ' . $e->getMessage()
            ]);
        }
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Payment signature verification failed'
        ]);
    }
    exit();
}

// Create Razorpay order
try {
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, 'https://api.razorpay.com/v1/orders');
    curl_setopt($ch, CURLOPT_USERPWD, $razorpay_key_id . ':' . $razorpay_key_secret);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode([
        'amount' => $amount * 100, // Convert to paise
        'currency' => 'INR',
        'receipt' => 'booking_' . $booking_id,
        'payment_capture' => 1
    ]));

    $response = curl_exec($ch);
    $http_status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($http_status === 200) {
        $order = json_decode($response, true);
        $order_id = $order['id'];
    } else {
        throw new Exception('Failed to create Razorpay order');
    }
} catch (Exception $e) {
    header('Location: ../product.html?id=' . $booking_details['product_id'] . 
           '&error=' . urlencode('Payment initialization failed: ' . $e->getMessage()));
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Process Payment - RentXchange</title>
    <script src="https://checkout.razorpay.com/v1/checkout.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
</head>
<body class="bg-gray-100">
    <div class="min-h-screen flex items-center justify-center">
        <div class="bg-white p-8 rounded-lg shadow-md w-full max-w-md">
            <h2 class="text-2xl font-bold mb-6 text-center">Complete Payment</h2>
            
            <div class="mb-6">
                <p class="text-gray-600 mb-2">Booking Details:</p>
                <p class="font-semibold"><?php echo htmlspecialchars($booking_details['product_title']); ?></p>
                <p class="text-sm text-gray-500">
                    <?php echo date('M d, Y', strtotime($booking_details['start_date'])); ?> - 
                    <?php echo date('M d, Y', strtotime($booking_details['end_date'])); ?>
                </p>
                <p class="mt-4 text-lg font-bold">Total Amount: ₹<?php echo number_format($amount, 2); ?></p>
            </div>

            <button id="pay-button" 
                    class="w-full bg-blue-600 text-white py-3 px-4 rounded-lg hover:bg-blue-700 transition duration-200">
                Pay Now
            </button>

            <div id="payment-status" class="mt-4 text-center hidden"></div>
        </div>
    </div>

    <script>
    var options = {
        key: '<?php echo $razorpay_key_id; ?>',
        amount: <?php echo $amount * 100; ?>,
        currency: 'INR',
        name: 'RentXchange',
        description: 'Booking Payment',
        order_id: '<?php echo $order_id; ?>',
        handler: function (response) {
            // Show loading state
            $('#payment-status')
                .removeClass('hidden text-red-600')
                .addClass('text-gray-600')
                .html('Processing payment...');

            // Send payment details to server for verification
            $.ajax({
                url: 'process-payment.php',
                type: 'POST',
                data: {
                    razorpay_payment_id: response.razorpay_payment_id,
                    razorpay_order_id: response.razorpay_order_id,
                    razorpay_signature: response.razorpay_signature
                },
                success: function(result) {
                    result = JSON.parse(result);
                    if (result.success) {
                        $('#payment-status')
                            .removeClass('text-gray-600 text-red-600')
                            .addClass('text-green-600')
                            .html('Payment successful! Redirecting...');
                        window.location.href = result.redirect;
                    } else {
                        $('#payment-status')
                            .removeClass('text-gray-600')
                            .addClass('text-red-600')
                            .html(result.message);
                    }
                },
                error: function() {
                    $('#payment-status')
                        .removeClass('text-gray-600')
                        .addClass('text-red-600')
                        .html('Payment verification failed. Please contact support.');
                }
            });
        },
        prefill: {
            name: '<?php echo htmlspecialchars($_SESSION['user_name'] ?? ''); ?>',
            email: '<?php echo htmlspecialchars($_SESSION['user_email'] ?? ''); ?>'
        },
        theme: {
            color: '#2563EB'
        }
    };

    var rzp = new Razorpay(options);
    document.getElementById('pay-button').onclick = function(e) {
        rzp.open();
        e.preventDefault();
    }
    </script>
</body>
</html>