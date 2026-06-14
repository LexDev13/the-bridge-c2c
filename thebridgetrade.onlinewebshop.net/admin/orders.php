<?php
// admin/orders.php - view all customer orders (admin can see everything)
require_once '../config.php';

// Only admin can access this page
if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'admin') {
    header('Location: ../login.php');
    exit;
}

// Get all orders, most recent first, including the buyer's name
$orders = $pdo->query("
    SELECT o.*, u.full_name as buyer_name 
    FROM orders o 
    JOIN users u ON o.buyer_id = u.user_id 
    ORDER BY o.order_date DESC
")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>All Orders - The Bridge Admin</title>
    <!-- Bootstrap 5 CSS and icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        body {
            background-color: #f4f6f9;
        }
        .table thead th {
            background-color: #0d6efd;
            color: white;
            border-bottom: none;
        }
        .table tbody tr:hover {
            background-color: #e9ecef;
            transition: 0.2s;
        }
        .order-table {
            border-radius: 0.5rem;
            overflow: hidden;
        }
    </style>
</head>
<body>

<!-- Admin navbar (same as other admin pages) -->
<nav class="navbar navbar-expand-lg navbar-dark bg-dark shadow-sm">
    <div class="container">
        <a class="navbar-brand" href="dashboard.php">
            <i class="bi bi-shield-lock-fill"></i> The Bridge Admin
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#adminNavbar">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="adminNavbar">
            <ul class="navbar-nav ms-auto">
                <li class="nav-item"><a class="nav-link" href="dashboard.php"><i class="bi bi-speedometer2"></i> Dashboard</a></li>
                <li class="nav-item"><a class="nav-link" href="users.php"><i class="bi bi-people"></i> Users</a></li>
                <li class="nav-item"><a class="nav-link" href="products.php"><i class="bi bi-box"></i> Products</a></li>
                <li class="nav-item"><a class="nav-link active" href="orders.php"><i class="bi bi-cart"></i> Orders</a></li>
                <li class="nav-item"><a class="nav-link text-danger" href="../logout.php"><i class="bi bi-box-arrow-right"></i> Logout</a></li>
            </ul>
        </div>
    </div>
</nav>

<!-- Main content -->
<div class="container mt-4">
    <!-- Page header with back button -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h2"><i class="bi bi-cart-check-fill"></i> All Orders</h1>
        <a href="dashboard.php" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left"></i> Back to Dashboard
        </a>
    </div>

    <!-- Orders table card -->
    <div class="card shadow-sm order-table">
        <div class="card-header bg-white">
            <h5 class="mb-0"><i class="bi bi-table"></i> Orders List</h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>Order ID</th>
                            <th>Buyer Name</th>
                            <th>Order Date</th>
                            <th>Total Amount</th>
                            <th>Order Status</th>
                            <th>Payment Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($orders) > 0): ?>
                            <?php foreach($orders as $o): ?>
                            <tr>
                                <td>#<?= $o['order_id'] ?></td>
                                <td><?= htmlspecialchars($o['buyer_name']) ?></td>
                                <td><?= date('d M Y H:i', strtotime($o['order_date'])) ?></td>
                                <td>R <?= number_format($o['total_amount'], 2) ?></td>
                                <td>
                                    <?php
                                    // Colour-coded badge for order status
                                    $order_status_class = 'secondary';
                                    if ($o['order_status'] == 'pending') $order_status_class = 'warning';
                                    elseif ($o['order_status'] == 'paid') $order_status_class = 'info';
                                    elseif ($o['order_status'] == 'shipped') $order_status_class = 'primary';
                                    elseif ($o['order_status'] == 'delivered') $order_status_class = 'success';
                                    elseif ($o['order_status'] == 'cancelled') $order_status_class = 'danger';
                                    ?>
                                    <span class="badge bg-<?= $order_status_class ?>"><?= strtoupper($o['order_status']) ?></span>
                                </td>
                                <td>
                                    <?php
                                    // Colour-coded badge for payment status
                                    $payment_status_class = 'secondary';
                                    if ($o['payment_status'] == 'unpaid') $payment_status_class = 'danger';
                                    elseif ($o['payment_status'] == 'paid') $payment_status_class = 'success';
                                    elseif ($o['payment_status'] == 'refunded') $payment_status_class = 'warning';
                                    ?>
                                    <span class="badge bg-<?= $payment_status_class ?>"><?= strtoupper($o['payment_status']) ?></span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" class="text-center text-muted py-4">
                                    <i class="bi bi-inbox"></i> No orders found yet.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <div class="card-footer text-end bg-white">
            <small class="text-muted">Showing <?= count($orders) ?> total orders</small>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>