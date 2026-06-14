<?php
// seller/my_products.php - see all the products I've listed, with edit/delete options
require_once '../config.php';

// Only sellers are allowed here
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'seller') {
    header('Location: ../login.php');
    exit;
}

// Delete a product if the user clicked the delete link (confirmation via JS)
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    // Make sure the product actually belongs to this seller – security check
    $stmt = $pdo->prepare("DELETE FROM products WHERE product_id = ? AND seller_id = ?");
    $stmt->execute([$id, $_SESSION['user_id']]);
    header('Location: my_products.php');
    exit;
}

// Get all products for this seller, newest ones first
$stmt = $pdo->prepare("SELECT * FROM products WHERE seller_id = ? ORDER BY created_at DESC");
$stmt->execute([$_SESSION['user_id']]);
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Products - Seller Dashboard</title>
    <!-- Bootstrap 5 CSS and icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        body {
            background-color: #f8f9fc;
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
        .product-table {
            border-radius: 0.5rem;
            overflow: hidden;
        }
    </style>
</head>
<body>

<!-- Seller navbar (same as dashboard and add product) -->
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
                <li class="nav-item"><a class="nav-link" href="dashboard.php"><i class="bi bi-speedometer2"></i> Dashboard</a></li>
                <li class="nav-item"><a class="nav-link active" href="my_products.php"><i class="bi bi-box"></i> My Products</a></li>
                <li class="nav-item"><a class="nav-link" href="add_product.php"><i class="bi bi-plus-circle"></i> Add Product</a></li>
                <li class="nav-item"><a class="nav-link text-danger" href="../logout.php"><i class="bi bi-box-arrow-right"></i> Logout</a></li>
            </ul>
        </div>
    </div>
</nav>

<!-- Main content: list of products -->
<div class="container mt-4">
    <!-- Page header with back button to dashboard -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h2"><i class="bi bi-box-seam"></i> My Products</h1>
        <a href="dashboard.php" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left"></i> Back to Dashboard
        </a>
    </div>

    <!-- Button to add a new product -->
    <div class="mb-4">
        <a href="add_product.php" class="btn btn-primary">
            <i class="bi bi-plus-circle"></i> Add New Product
        </a>
    </div>

    <!-- Products table inside a card -->
    <div class="card shadow-sm product-table">
        <div class="card-header bg-white">
            <h5 class="mb-0"><i class="bi bi-list-ul"></i> Your Listings</h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Title</th>
                            <th>Price</th>
                            <th>Stock</th>         <!-- NEW COLUMN -->
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($products) > 0): ?>
                            <?php foreach($products as $p): ?>
                            <tr>
                                <td><?= $p['product_id'] ?></td>
                                <td><?= htmlspecialchars($p['title']) ?></td>
                                <td>R <?= number_format($p['price'], 2) ?></td>
                                <td><?= (int)$p['stock_quantity'] ?>   <!-- show remaining stock -->
                                <td>
                                    <?php
                                    // Choose a badge colour based on product status
                                    $status_class = 'secondary';
                                    if ($p['status'] == 'pending') $status_class = 'warning';
                                    elseif ($p['status'] == 'approved') $status_class = 'success';
                                    elseif ($p['status'] == 'rejected') $status_class = 'danger';
                                    elseif ($p['status'] == 'sold') $status_class = 'info';
                                    ?>
                                    <span class="badge bg-<?= $status_class ?>"><?= strtoupper($p['status']) ?></span>
                                </td>
                                <td>
                                    <a href="edit_product.php?id=<?= $p['product_id'] ?>" class="btn btn-sm btn-outline-warning me-1">
                                        <i class="bi bi-pencil-square"></i> Edit
                                    </a>
                                    <a href="?delete=<?= $p['product_id'] ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete this product? This action cannot be undone.')">
                                        <i class="bi bi-trash3"></i> Delete
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <!-- Empty state message – colspan updated to 6 -->
                            <tr>
                                <td colspan="6" class="text-center text-muted py-5">
                                    <i class="bi bi-inbox fs-1 d-block mb-2"></i>
                                    You haven't listed any products yet.<br>
                                    <a href="add_product.php" class="btn btn-primary btn-sm mt-2">Add Your First Product</a>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <div class="card-footer text-end bg-white">
            <small class="text-muted">Showing <?= count($products) ?> products</small>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>