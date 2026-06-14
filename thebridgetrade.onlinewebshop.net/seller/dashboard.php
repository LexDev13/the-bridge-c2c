<?php
// seller/dashboard.php - shows seller stats and quick links
require_once '../config.php';

// Only sellers can see this page
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'seller') {
    header('Location: ../login.php');
    exit;
}

// Get number of products the seller has listed
$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM products WHERE seller_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$total_products = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Get how many products are still waiting for admin approval
$stmt = $pdo->prepare("SELECT COUNT(*) as pending FROM products WHERE seller_id = ? AND status = 'pending'");
$stmt->execute([$_SESSION['user_id']]);
$pending_products = $stmt->fetch(PDO::FETCH_ASSOC)['pending'];

// Count how many items have been sold (from delivered orders)
$stmt = $pdo->prepare("
    SELECT COUNT(*) as sold 
    FROM orders o 
    JOIN order_items oi ON o.order_id = oi.order_id 
    JOIN products p ON oi.product_id = p.product_id 
    WHERE p.seller_id = ? AND o.order_status = 'delivered'
");
$stmt->execute([$_SESSION['user_id']]);
$sold_items = $stmt->fetch(PDO::FETCH_ASSOC)['sold'];

// Get total remaining stock (sum of stock_quantity for all seller's products)
$stmt = $pdo->prepare("SELECT SUM(stock_quantity) as total_stock FROM products WHERE seller_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$total_stock = $stmt->fetch(PDO::FETCH_ASSOC)['total_stock'] ?? 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Seller Dashboard - The Bridge</title>
    <!-- Bootstrap 5 CSS and icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        body {
            background-color: #f8f9fc;
        }
        .stat-card {
            transition: transform 0.2s, box-shadow 0.2s;
            border: none;
            border-radius: 1rem;
        }
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 0.5rem 1rem rgba(0,0,0,0.15);
        }
        .stat-card .card-body {
            padding: 1.5rem;
        }
        .stat-icon {
            font-size: 2.5rem;
            opacity: 0.7;
        }
        .welcome-badge {
            background-color: #e9ecef;
            color: #0d6efd;
            padding: 0.5rem 1rem;
            border-radius: 2rem;
        }
    </style>
</head>
<body>

<!-- Seller navbar (same as add_product page) -->
<nav class="navbar navbar-expand-lg navbar-dark bg-dark shadow-sm">
    <div class="container">
        <a class="navbar-brand" href="../index.php">
            <i class="bi bi-bridge"></i> The Bridge - Seller
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#sellerNavbar">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="sellerNavbar">
            <ul class="navbar-nav ms-auto">
                <li class="nav-item"><a class="nav-link active" href="dashboard.php"><i class="bi bi-speedometer2"></i> Dashboard</a></li>
                <li class="nav-item"><a class="nav-link" href="my_products.php"><i class="bi bi-box"></i> My Products</a></li>
                <li class="nav-item"><a class="nav-link" href="add_product.php"><i class="bi bi-plus-circle"></i> Add Product</a></li>
                <li class="nav-item"><a class="nav-link text-danger" href="../logout.php"><i class="bi bi-box-arrow-right"></i> Logout</a></li>
            </ul>
        </div>
    </div>
</nav>

<!-- Main dashboard content -->
<div class="container mt-4">
    <!-- Welcome header with seller name -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h2"><i class="bi bi-house-door-fill"></i> Seller Dashboard</h1>
        <span class="welcome-badge"><i class="bi bi-person-circle"></i> <?= htmlspecialchars($_SESSION['full_name']) ?></span>
    </div>

    <!-- Stats cards row – now 4 cards (col-md-3) -->
    <div class="row g-4 mb-5">
        <div class="col-md-3">
            <div class="card stat-card bg-primary text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="card-title mb-0">Total Products</h6>
                            <h2 class="display-6 fw-bold mb-0"><?= $total_products ?></h2>
                        </div>
                        <i class="bi bi-box-seam-fill stat-icon"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card stat-card bg-warning text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="card-title mb-0">Pending Approval</h6>
                            <h2 class="display-6 fw-bold mb-0"><?= $pending_products ?></h2>
                        </div>
                        <i class="bi bi-hourglass-split stat-icon"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card stat-card bg-success text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="card-title mb-0">Items Sold</h6>
                            <h2 class="display-6 fw-bold mb-0"><?= $sold_items ?></h2>
                        </div>
                        <i class="bi bi-trophy-fill stat-icon"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card stat-card bg-info text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="card-title mb-0">Remaining Stock</h6>
                            <h2 class="display-6 fw-bold mb-0"><?= (int)$total_stock ?></h2>
                        </div>
                        <i class="bi bi-boxes stat-icon"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Action buttons -->
    <div class="mt-3">
        <a href="add_product.php" class="btn btn-primary me-2">
            <i class="bi bi-plus-circle"></i> List New Product
        </a>
        <a href="my_products.php" class="btn btn-secondary">
            <i class="bi bi-pencil-square"></i> Manage Products
        </a>
    </div>

    <!-- A helpful tip for sellers -->
    <div class="alert alert-info mt-5" role="alert">
        <i class="bi bi-lightbulb-fill"></i> <strong>Tip:</strong> Products you list will be reviewed by an admin before they appear on the site. Once approved, buyers can purchase them.
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>