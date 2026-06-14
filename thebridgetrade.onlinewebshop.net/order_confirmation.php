<?php
// order_confirmation.php - shows order details after checkout
require_once 'config.php';

// Redirect if no order ID is provided
if (!isset($_GET['id'])) {
    header('Location: index.php');
    exit;
}

$order_id = intval($_GET['id']);

// Get order details (only if it belongs to the logged-in user)
$stmt = $pdo->prepare("
    SELECT o.*, u.full_name as buyer_name 
    FROM orders o 
    JOIN users u ON o.buyer_id = u.user_id 
    WHERE o.order_id = ? AND o.buyer_id = ?
");
$stmt->execute([$order_id, $_SESSION['user_id']]);
$order = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$order) {
    die('Order not found or you do not have permission to view it.');
}

// Get items in this order
$stmt_items = $pdo->prepare("
    SELECT oi.*, p.title 
    FROM order_items oi 
    JOIN products p ON oi.product_id = p.product_id 
    WHERE oi.order_id = ?
");
$stmt_items->execute([$order_id]);
$items = $stmt_items->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Confirmation - The Bridge</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        body {
            background-color: #f8f9fc;
        }
        .confirmation-card {
            border: none;
            border-radius: 1rem;
            box-shadow: 0 0.5rem 1rem rgba(0,0,0,0.1);
            overflow: hidden;
        }
        .alert-success {
            background: linear-gradient(135deg, #198754, #157347);
            border: none;
            color: white;
            border-radius: 0.5rem;
            padding: 1.5rem;
        }
        .alert-success h4, .alert-success p {
            color: white;
        }
        .table thead th {
            background-color: #0d6efd;
            color: white;
            border-bottom: none;
        }
        .table tbody tr:hover {
            background-color: #e9ecef;
        }
    </style>
</head>
<body>

<!-- Navbar for buyers (consistent across site) -->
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
                <li class="nav-item"><a class="nav-link" href="messages.php"><i class="bi bi-chat-dots"></i> Messages</a></li>
                <li class="nav-item"><a class="nav-link text-danger" href="logout.php"><i class="bi bi-box-arrow-right"></i> Logout</a></li>
            </ul>
        </div>
    </div>
</nav>

<!-- Main content -->
<div class="container mt-4 mb-5">
    <!-- Success message header -->
    <div class="alert alert-success shadow-sm">
        <div class="d-flex align-items-center">
            <i class="bi bi-check-circle-fill fs-1 me-3"></i>
            <div>
                <h4 class="mb-1">Thank you for your order!</h4>
                <p class="mb-0">Your order has been placed successfully. Order ID: <strong>#<?= $order_id ?></strong></p>
            </div>
        </div>
    </div>

    <!-- Order details card -->
    <div class="card confirmation-card">
        <div class="card-header bg-white">
            <h5 class="mb-0"><i class="bi bi-receipt"></i> Order Details</h5>
        </div>
        <div class="card-body">
            <!-- Order info rows (date, address, statuses) -->
            <div class="row mb-4">
                <div class="col-md-6">
                    <p><strong><i class="bi bi-calendar3"></i> Date:</strong> <?= date('d M Y H:i', strtotime($order['order_date'])) ?></p>
                    <p><strong><i class="bi bi-geo-alt"></i> Delivery Address:</strong> <?= nl2br(htmlspecialchars($order['delivery_address'])) ?></p>
                </div>
                <div class="col-md-6">
                    <p>
                        <strong><i class="bi bi-truck"></i> Order Status:</strong>
                        <?php
                        $status_class = 'secondary';
                        if ($order['order_status'] == 'pending') $status_class = 'warning';
                        elseif ($order['order_status'] == 'paid') $status_class = 'info';
                        elseif ($order['order_status'] == 'shipped') $status_class = 'primary';
                        elseif ($order['order_status'] == 'delivered') $status_class = 'success';
                        elseif ($order['order_status'] == 'cancelled') $status_class = 'danger';
                        ?>
                        <span class="badge bg-<?= $status_class ?>"><?= strtoupper($order['order_status']) ?></span>
                    </p>
                    <p>
                        <strong><i class="bi bi-credit-card"></i> Payment Status:</strong>
                        <?php
                        $pay_class = $order['payment_status'] == 'paid' ? 'success' : 'danger';
                        ?>
                        <span class="badge bg-<?= $pay_class ?>"><?= strtoupper($order['payment_status']) ?></span>
                    </p>
                </div>
            </div>

            <!-- Items table -->
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>Quantity</th>
                            <th>Price</th>
                            <th>Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($items as $item): ?>
                            <tr>
                                <td><?= htmlspecialchars($item['title']) ?></td>
                                <td><?= $item['quantity'] ?></td>
                                <td>R <?= number_format($item['price_at_time'], 2) ?></td>
                                <td>R <?= number_format($item['price_at_time'] * $item['quantity'], 2) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr>
                            <th colspan="3" class="text-end">Total:</th>
                            <th>R <?= number_format($order['total_amount'], 2) ?></th>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <!-- Action buttons (continue shopping, optional review link) -->
            <div class="mt-4">
                <a href="index.php" class="btn btn-primary">
                    <i class="bi bi-arrow-left"></i> Continue Shopping
                </a>
                <?php if ($order['order_status'] == 'delivered'): ?>
                    <a href="leave_review.php?product=<?= $items[0]['product_id'] ?? '' ?>&order=<?= $order_id ?>" class="btn btn-outline-warning">
                        <i class="bi bi-star"></i> Leave a Review
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>