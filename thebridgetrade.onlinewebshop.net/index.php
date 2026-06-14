<?php
// index.php - homepage showing all approved products
require_once 'config.php';

// Get approved products, newest ones first
$stmt = $pdo->prepare("
    SELECT p.*, u.full_name as seller_name 
    FROM products p 
    JOIN users u ON p.seller_id = u.user_id 
    WHERE p.status = 'approved' 
    ORDER BY p.created_at DESC
");
$stmt->execute();
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>The Bridge - C2C Marketplace for South Africa</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        body {
            background-color: #f8f9fc;
        }
        .hero-section {
            background: linear-gradient(135deg, #0d6efd 0%, #0b5ed7 100%);
            color: white;
            padding: 4rem 0;
            margin-bottom: 2rem;
            border-radius: 0 0 2rem 2rem;
        }
        .product-card {
            transition: transform 0.2s, box-shadow 0.2s;
            border: none;
            border-radius: 1rem;
            overflow: hidden;
        }
        .product-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 0.5rem 1rem rgba(0,0,0,0.15);
        }
        .product-card img {
            height: 200px;
            object-fit: cover;
        }
        .product-card .card-body {
            padding: 1.25rem;
        }
        .btn-outline-light:hover {
            background-color: rgba(255,255,255,0.2);
        }
        footer {
            margin-top: 3rem;
            padding: 1.5rem 0;
            background-color: #212529;
            color: #adb5bd;
            text-align: center;
        }
    </style>
</head>
<body>

<!-- Navbar – shows different links based on login status -->
<nav class="navbar navbar-expand-lg navbar-dark bg-dark shadow-sm">
    <div class="container">
        <a class="navbar-brand" href="index.php">
            <i class="bi bi-bridge"></i> The Bridge
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav ms-auto">
                <?php if(isset($_SESSION['user_id'])): ?>
                    <li class="nav-item">
                        <a class="nav-link" href="#">
                            <i class="bi bi-person-circle"></i> <?= htmlspecialchars($_SESSION['full_name']) ?>
                        </a>
                    </li>
                    <?php if($_SESSION['user_type'] == 'seller'): ?>
                        <li class="nav-item"><a class="nav-link" href="seller/add_product.php"><i class="bi bi-plus-circle"></i> Sell</a></li>
                        <li class="nav-item"><a class="nav-link" href="seller/my_products.php"><i class="bi bi-box"></i> My Products</a></li>
                    <?php endif; ?>
                    <?php if($_SESSION['user_type'] == 'admin'): ?>
                        <li class="nav-item"><a class="nav-link" href="admin/dashboard.php"><i class="bi bi-shield-lock"></i> Admin</a></li>
                    <?php endif; ?>
                    <li class="nav-item"><a class="nav-link" href="logout.php"><i class="bi bi-box-arrow-right"></i> Logout</a></li>
                <?php else: ?>
                    <li class="nav-item"><a class="nav-link" href="login.php"><i class="bi bi-box-arrow-in-right"></i> Login</a></li>
                    <li class="nav-item"><a class="nav-link" href="register.php"><i class="bi bi-person-plus"></i> Register</a></li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>

<!-- Hero section with call to action -->
<div class="hero-section">
    <div class="container text-center">
        <h1 class="display-4 fw-bold">Welcome to The Bridge</h1>
        <p class="lead">South Africa's trusted C2C marketplace for township entrepreneurs and everyday buyers</p>
        <?php if(!isset($_SESSION['user_id'])): ?>
            <a href="register.php" class="btn btn-outline-light btn-lg mt-2">
                <i class="bi bi-person-plus-fill"></i> Get Started
            </a>
        <?php else: ?>
            <a href="index.php" class="btn btn-outline-light btn-lg mt-2">
                <i class="bi bi-shop"></i> Start Shopping
            </a>
        <?php endif; ?>
    </div>
</div>

<!-- Product listing grid -->
<div class="container">
    <div class="row">
        <div class="col-12">
            <h2 class="mb-4"><i class="bi bi-grid-3x3-gap-fill"></i> Latest Listings</h2>
        </div>
    </div>

    <?php if (count($products) > 0): ?>
        <div class="row g-4">
            <?php foreach($products as $product): ?>
                <div class="col-md-6 col-lg-4">
                    <div class="card product-card h-100 shadow-sm">
                        <?php if($product['image_path']): ?>
                            <img src="<?= htmlspecialchars($product['image_path']) ?>" class="card-img-top" alt="<?= htmlspecialchars($product['title']) ?>">
                        <?php else: ?>
                            <div class="card-img-top bg-secondary d-flex align-items-center justify-content-center" style="height: 200px;">
                                <i class="bi bi-image text-white" style="font-size: 3rem;"></i>
                            </div>
                        <?php endif; ?>
                        <div class="card-body d-flex flex-column">
                            <h5 class="card-title"><?= htmlspecialchars($product['title']) ?></h5>
                            <p class="card-text text-muted small">
                                <?= htmlspecialchars(substr($product['description'], 0, 80)) ?>...
                            </p>
                            <p class="fw-bold text-primary fs-4">R <?= number_format($product['price'], 2) ?></p>
                            <p class="small text-muted">
                                <i class="bi bi-person"></i> <?= htmlspecialchars($product['seller_name']) ?>
                            </p>
                            <a href="product.php?id=<?= $product['product_id'] ?>" class="btn btn-primary mt-auto">
                                <i class="bi bi-eye"></i> View Details
                            </a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <!-- Show this when no products are available -->
        <div class="alert alert-info text-center py-5">
            <i class="bi bi-inbox fs-1 d-block mb-3"></i>
            <h4>No products yet</h4>
            <p>Check back soon or <a href="register.php">register as a seller</a> to be the first to list items.</p>
        </div>
    <?php endif; ?>
</div>

<!-- Footer -->
<footer>
    <div class="container">
        <p class="mb-0">&copy; <?= date('Y') ?> The Bridge. Empowering South Africa's informal economy.</p>
    </div>
</footer>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>