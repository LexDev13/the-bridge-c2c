<?php
// admin/products.php - let admin approve or reject product listings
require_once '../config.php';

// Only admin can access this page
if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'admin') {
    header('Location: ../login.php');
    exit;
}

// Approve a product – change status to 'approved'
if (isset($_GET['approve'])) {
    $id = intval($_GET['approve']);
    $stmt = $pdo->prepare("UPDATE products SET status = 'approved' WHERE product_id = ?");
    $stmt->execute([$id]);
    header('Location: products.php');
    exit;
}

// Reject a product – change status to 'rejected'
if (isset($_GET['reject'])) {
    $id = intval($_GET['reject']);
    $stmt = $pdo->prepare("UPDATE products SET status = 'rejected' WHERE product_id = ?");
    $stmt->execute([$id]);
    header('Location: products.php');
    exit;
}

// Get all products that are pending approval (newest first)
$pending = $pdo->query("
    SELECT p.*, u.full_name as seller_name 
    FROM products p 
    JOIN users u ON p.seller_id = u.user_id 
    WHERE p.status = 'pending' 
    ORDER BY p.created_at DESC
")->fetchAll(PDO::FETCH_ASSOC);

// Get every product (for the full list, newest first)
$all = $pdo->query("
    SELECT p.*, u.full_name as seller_name 
    FROM products p 
    JOIN users u ON p.seller_id = u.user_id 
    ORDER BY p.created_at DESC
")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Product Moderation - The Bridge Admin</title>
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
        .section-card {
            border-radius: 0.5rem;
            overflow: hidden;
            margin-bottom: 2rem;
        }
        .badge-pending {
            background-color: #ffc107;
            color: #000;
        }
        .badge-approved {
            background-color: #198754;
        }
        .badge-rejected {
            background-color: #dc3545;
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
                <li class="nav-item"><a class="nav-link active" href="products.php"><i class="bi bi-box"></i> Products</a></li>
                <li class="nav-item"><a class="nav-link" href="orders.php"><i class="bi bi-cart"></i> Orders</a></li>
                <li class="nav-item"><a class="nav-link text-danger" href="../logout.php"><i class="bi bi-box-arrow-right"></i> Logout</a></li>
            </ul>
        </div>
    </div>
</nav>

<!-- Main content -->
<div class="container mt-4">
    <!-- Page header with back button -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h2"><i class="bi bi-box-seam"></i> Product Moderation</h1>
        <a href="dashboard.php" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left"></i> Back to Dashboard
        </a>
    </div>

    <!-- Section: Products pending approval -->
    <div class="card shadow-sm section-card">
        <div class="card-header bg-white">
            <h5 class="mb-0"><i class="bi bi-hourglass-split text-warning"></i> Pending Approval</h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Product Title</th>
                            <th>Seller</th>
                            <th>Price</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($pending) > 0): ?>
                            <?php foreach($pending as $p): ?>
                            <tr>
                                <td><?= $p['product_id'] ?></td>
                                <td><?= htmlspecialchars($p['title']) ?></td>
                                <td><?= htmlspecialchars($p['seller_name']) ?></td>
                                <td>R <?= number_format($p['price'], 2) ?></td>
                                <td>
                                    <a href="?approve=<?= $p['product_id'] ?>" class="btn btn-sm btn-success me-1" onclick="return confirm('Approve this product? It will appear on the site.')">
                                        <i class="bi bi-check-circle"></i> Approve
                                    </a>
                                    <a href="?reject=<?= $p['product_id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Reject this product? The seller will be notified.')">
                                        <i class="bi bi-x-circle"></i> Reject
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">
                                    <i class="bi bi-check2-circle"></i> No products waiting for approval. Good job!
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Section: All products (full list) -->
    <div class="card shadow-sm section-card">
        <div class="card-header bg-white">
            <h5 class="mb-0"><i class="bi bi-list-ul"></i> All Products</h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Title</th>
                            <th>Seller</th>
                            <th>Price</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($all) > 0): ?>
                            <?php foreach($all as $p): ?>
                            <tr>
                                <td><?= $p['product_id'] ?></td>
                                <td><?= htmlspecialchars($p['title']) ?></td>
                                <td><?= htmlspecialchars($p['seller_name']) ?></td>
                                <td>R <?= number_format($p['price'], 2) ?></td>
                                <td>
                                    <?php
                                    // Choose badge colour based on product status
                                    $status_class = 'secondary';
                                    $status_text = $p['status'];
                                    if ($p['status'] == 'pending') $status_class = 'warning';
                                    elseif ($p['status'] == 'approved') $status_class = 'success';
                                    elseif ($p['status'] == 'rejected') $status_class = 'danger';
                                    elseif ($p['status'] == 'sold') $status_class = 'info';
                                    ?>
                                    <span class="badge bg-<?= $status_class ?>"><?= strtoupper($status_text) ?></span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">
                                    <i class="bi bi-box"></i> No products listed yet.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <div class="card-footer text-end bg-white">
            <small class="text-muted">Total products: <?= count($all) ?></small>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>