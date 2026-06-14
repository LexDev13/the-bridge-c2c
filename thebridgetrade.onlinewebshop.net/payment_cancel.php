<?php
// payment_cancel.php - shown when buyer cancels payment on PayFast
// They can go back to cart or keep shopping

session_start(); // start session to check if user is logged in (optional)
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Cancelled - The Bridge</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        body {
            background-color: #f8f9fc;
        }
        .cancel-card {
            border: none;
            border-radius: 1rem;
            box-shadow: 0 0.5rem 1rem rgba(0,0,0,0.1);
            max-width: 500px;
            margin: 2rem auto;
        }
        .cancel-card .card-header {
            background: linear-gradient(135deg, #dc3545, #b02a37);
            border-radius: 1rem 1rem 0 0;
            padding: 1rem 1.5rem;
        }
        .btn-custom {
            margin: 0.5rem;
        }
    </style>
</head>
<body>

<!-- Navbar for buyers (consistent look) -->
<nav class="navbar navbar-expand-lg navbar-dark bg-dark shadow-sm">
    <div class="container">
        <a class="navbar-brand" href="index.php">
            <i class="bi bi-shop"></i> The Bridge
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav ms-auto">
                <li class="nav-item"><a class="nav-link" href="index.php"><i class="bi bi-house"></i> Home</a></li>
                <li class="nav-item"><a class="nav-link" href="cart.php"><i class="bi bi-cart"></i> Cart</a></li>
                <?php if(isset($_SESSION['user_id'])): ?>
                    <li class="nav-item"><a class="nav-link" href="logout.php"><i class="bi bi-box-arrow-right"></i> Logout</a></li>
                <?php else: ?>
                    <li class="nav-item"><a class="nav-link" href="login.php"><i class="bi bi-box-arrow-in-right"></i> Login</a></li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>

<!-- Main content – cancellation message and buttons -->
<div class="container mt-5">
    <div class="card cancel-card">
        <div class="card-header text-white text-center">
            <h4 class="mb-0"><i class="bi bi-x-circle-fill"></i> Payment Cancelled</h4>
        </div>
        <div class="card-body text-center p-4">
            <i class="bi bi-emoji-frown" style="font-size: 4rem; color: #dc3545;"></i>
            <p class="mt-3">You have cancelled the payment. No charges were made to your account.</p>
            <p>You can return to your cart and try again, or continue shopping.</p>
            <div class="mt-4">
                <a href="cart.php" class="btn btn-primary btn-custom">
                    <i class="bi bi-cart"></i> Return to Cart
                </a>
                <a href="index.php" class="btn btn-outline-secondary btn-custom">
                    <i class="bi bi-shop"></i> Continue Shopping
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>