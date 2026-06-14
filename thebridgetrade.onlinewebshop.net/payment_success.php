<?php
// payment_success.php - called by PayFast after a successful payment
// Clears the cart and shows the order confirmation page
require_once 'config.php';

// If we have an order ID stored in session, use it
if (isset($_SESSION['current_order_id'])) {
    $order_id = $_SESSION['current_order_id'];
    // Clear the cart now that payment is done
    unset($_SESSION['cart']);
    unset($_SESSION['current_order_id']);
    header("Location: order_confirmation.php?id=$order_id");
    exit;
} else {
    // Fallback – no order ID in session, just go home
    header('Location: index.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Successful - The Bridge</title>
    <!-- Bootstrap 5 CSS and icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Segoe UI', Roboto, sans-serif;
        }
        .success-card {
            background-color: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(4px);
            border: none;
            border-radius: 1.5rem;
            box-shadow: 0 1rem 2rem rgba(0,0,0,0.2);
            text-align: center;
            padding: 2rem;
            max-width: 500px;
            width: 90%;
        }
        .success-icon {
            font-size: 4rem;
            color: #198754;
        }
        .btn-custom {
            background-color: #0d6efd;
            color: white;
            border-radius: 2rem;
            padding: 0.6rem 1.5rem;
        }
    </style>
</head>
<body>
    <div class="success-card">
        <div class="success-icon">
            <i class="bi bi-check-circle-fill"></i>
        </div>
        <h2 class="mt-3">Payment Successful!</h2>
        <p class="mt-2">Your order has been placed. Redirecting to confirmation page...</p>
        <div class="spinner-border text-primary mt-3" role="status">
            <span class="visually-hidden">Loading...</span>
        </div>
        <div class="mt-4">
            <a href="index.php" class="btn btn-custom">Back to Home</a>
        </div>
    </div>
    <!-- The page will redirect automatically after a short delay -->
    <script>
        // Fallback redirect in case header() didn't work (should not happen, but just in case)
        setTimeout(function() {
            // If not redirected after 3 seconds, manually go to index
            if (window.location.href.indexOf('payment_success') !== -1) {
                window.location.href = 'index.php';
            }
        }, 5000);
    </script>
</body>
</html>