<?php
// checkout.php - lets buyers confirm order and redirect to PayFast for payment
require_once 'config.php';
require_once 'payfast_config.php';

// Only buyers can access checkout
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'buyer') {
    header('Location: login.php');
    exit;
}

// Cart must not be empty
if (empty($_SESSION['cart'])) {
    header('Location: cart.php');
    exit;
}

// Get cart items and calculate total
$cart_total = 0;
$cart_data = [];
$ids = array_keys($_SESSION['cart']);
$placeholders = implode(',', array_fill(0, count($ids), '?'));
$stmt = $pdo->prepare("SELECT product_id, title, price, stock_quantity FROM products WHERE product_id IN ($placeholders)");
$stmt->execute($ids);
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);
foreach ($products as $p) {
    $qty = $_SESSION['cart'][$p['product_id']];
    $sub = $p['price'] * $qty;
    $cart_total += $sub;
    $cart_data[] = ['product' => $p, 'quantity' => $qty];
}

$error = '';

// Handle form submission (place order and redirect to PayFast)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $delivery_address = trim($_POST['delivery_address']);
    if (empty($delivery_address)) {
        $error = 'Please provide a delivery address.';
    } else {
        // Start database transaction
        $pdo->beginTransaction();
        try {
            // Insert order
            $stmt = $pdo->prepare("INSERT INTO orders (buyer_id, total_amount, delivery_address, delivery_method, order_status, payment_status) VALUES (?, ?, ?, 'PUDO', 'pending', 'unpaid')");
            $stmt->execute([$_SESSION['user_id'], $cart_total, $delivery_address]);
            $order_id = $pdo->lastInsertId();

            // Insert order items
            foreach ($cart_data as $item) {
                $stmt = $pdo->prepare("INSERT INTO order_items (order_id, product_id, quantity, price_at_time) VALUES (?, ?, ?, ?)");
                $stmt->execute([$order_id, $item['product']['product_id'], $item['quantity'], $item['product']['price']]);
            }

            $pdo->commit();

            // Prepare data to send to PayFast – include all required fields in correct order
            // PayFast expects: merchant_id, merchant_key, return_url, cancel_url, notify_url,
            // name_first, name_last, email_address, m_payment_id, amount, item_name
            $data = [
                'merchant_id' => PF_MERCHANT_ID,
                'merchant_key' => PF_MERCHANT_KEY,
                'return_url' => PF_RETURN_URL,
                'cancel_url' => PF_CANCEL_URL,
                'notify_url' => PF_NOTIFY_URL,
                'name_first' => $_SESSION['full_name'],
                'name_last' => '',   // PayFast requires this field, can be empty
                'email_address' => $_SESSION['email'] ?? '',
                'm_payment_id' => $order_id,
                'amount' => number_format($cart_total, 2, '.', ''),
                'item_name' => 'Order #' . $order_id,
            ];

            // If email not in session (e.g., old login), fetch from DB
            if (empty($data['email_address'])) {
                $stmt = $pdo->prepare("SELECT email FROM users WHERE user_id = ?");
                $stmt->execute([$_SESSION['user_id']]);
                $user = $stmt->fetch(PDO::FETCH_ASSOC);
                $data['email_address'] = $user['email'];
                $_SESSION['email'] = $user['email'];
            }

            // Generate PayFast signature (only include non-empty values, in the order they appear in $data)
            $signature_string = '';
            foreach ($data as $key => $val) {
                if ($val !== '') {
                    $signature_string .= $key . '=' . urlencode(trim($val)) . '&';
                }
            }
            $signature_string = rtrim($signature_string, '&');
            if (PF_PASSPHRASE) {
                $signature = md5($signature_string . '&passphrase=' . urlencode(PF_PASSPHRASE));
            } else {
                $signature = md5($signature_string);
            }
            $data['signature'] = $signature;

            // Save order ID in session for potential use after payment
            $_SESSION['current_order_id'] = $order_id;

            // Build and submit PayFast form
            $action = PF_SANDBOX ? 'https://sandbox.payfast.co.za/eng/process' : 'https://www.payfast.co.za/eng/process';
            echo '<form id="payfast_form" action="' . $action . '" method="post">';
            foreach ($data as $name => $value) {
                echo '<input type="hidden" name="' . $name . '" value="' . htmlspecialchars($value) . '">';
            }
            echo '</form>';
            echo '<script>document.getElementById("payfast_form").submit();</script>';
            exit;
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = 'Checkout failed: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - The Bridge</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        body {
            background-color: #f8f9fc;
        }
        .checkout-card {
            border: none;
            border-radius: 1rem;
            box-shadow: 0 0.5rem 1rem rgba(0,0,0,0.1);
        }
        .checkout-card .card-header {
            background: linear-gradient(135deg, #0d6efd, #0b5ed7);
            border-radius: 1rem 1rem 0 0;
            padding: 1rem 1.5rem;
        }
        .summary-item {
            border-bottom: 1px solid #e9ecef;
            padding: 0.5rem 0;
        }
    </style>
</head>
<body>

<!-- Navbar for buyers (consistent with other pages) -->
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
                <li class="nav-item"><a class="nav-link active" href="cart.php"><i class="bi bi-cart"></i> Cart</a></li>
                <li class="nav-item"><a class="nav-link" href="messages.php"><i class="bi bi-chat-dots"></i> Messages</a></li>
                <li class="nav-item"><a class="nav-link text-danger" href="logout.php"><i class="bi bi-box-arrow-right"></i> Logout</a></li>
            </ul>
        </div>
    </div>
</nav>

<div class="container my-4">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card checkout-card">
                <div class="card-header text-white">
                    <h4 class="mb-0"><i class="bi bi-credit-card"></i> Checkout</h4>
                    <small>Confirm your order and proceed to payment</small>
                </div>
                <div class="card-body">
                    <?php if (isset($error)): ?>
                        <div class="alert alert-danger alert-dismissible fade show">
                            <i class="bi bi-exclamation-triangle-fill"></i> <?= htmlspecialchars($error) ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <div class="row">
                        <!-- Left column: Order summary -->
                        <div class="col-md-6">
                            <h5><i class="bi bi-receipt"></i> Order Summary</h5>
                            <div class="mb-3">
                                <?php foreach ($cart_data as $item): ?>
                                    <div class="summary-item">
                                        <strong><?= htmlspecialchars($item['product']['title']) ?></strong><br>
                                        R <?= number_format($item['product']['price'], 2) ?> x <?= $item['quantity'] ?>
                                        <span class="float-end">R <?= number_format($item['product']['price'] * $item['quantity'], 2) ?></span>
                                    </div>
                                <?php endforeach; ?>
                                <div class="mt-2 fw-bold">
                                    Total: R <?= number_format($cart_total, 2) ?>
                                </div>
                            </div>
                        </div>

                        <!-- Right column: Delivery form -->
                        <div class="col-md-6">
                            <form method="post">
                                <div class="mb-3">
                                    <label class="form-label fw-semibold"><i class="bi bi-geo-alt"></i> Delivery Address / PUDO Pickup Point</label>
                                    <textarea name="delivery_address" class="form-control" rows="3" placeholder="Enter street address or PUDO point details..." required></textarea>
                                </div>
                                <button type="submit" class="btn btn-success w-100">
                                    <i class="bi bi-lock"></i> Proceed to Payment
                                </button>
                                <a href="cart.php" class="btn btn-outline-secondary w-100 mt-2">
                                    <i class="bi bi-arrow-left"></i> Back to Cart
                                </a>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>