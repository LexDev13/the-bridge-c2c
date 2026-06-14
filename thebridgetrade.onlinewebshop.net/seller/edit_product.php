<?php
// seller/edit_product.php - let sellers edit their existing products
require_once '../config.php';

// Only sellers can access
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'seller') {
    header('Location: ../login.php');
    exit;
}

$product_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if (!$product_id) {
    header('Location: my_products.php');
    exit;
}

// Fetch the product and make sure it belongs to this seller
$stmt = $pdo->prepare("SELECT * FROM products WHERE product_id = ? AND seller_id = ?");
$stmt->execute([$product_id, $_SESSION['user_id']]);
$product = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$product) {
    die('Product not found or you do not have permission to edit it.');
}

$error = '';
$success = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $price = floatval($_POST['price']);
    $stock = intval($_POST['stock_quantity']);
    $category_id = !empty($_POST['category_id']) ? intval($_POST['category_id']) : null;

    if (empty($title) || empty($description) || $price <= 0) {
        $error = 'Please fill all required fields correctly.';
    } else {
        // Handle image upload if a new image is provided
        $image_path = $product['image_path']; // keep old by default
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = '../uploads/';
            $filename = time() . '_' . basename($_FILES['image']['name']);
            $target = $upload_dir . $filename;
            if (move_uploaded_file($_FILES['image']['tmp_name'], $target)) {
                // Delete old image if exists (optional)
                if ($image_path && file_exists('../' . $image_path)) {
                    unlink('../' . $image_path);
                }
                $image_path = 'uploads/' . $filename;
            } else {
                $error = 'Image upload failed.';
            }
        }

        if (!$error) {
            $sql = "UPDATE products SET title = ?, description = ?, price = ?, stock_quantity = ?, category_id = ?, image_path = ? WHERE product_id = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$title, $description, $price, $stock, $category_id, $image_path, $product_id]);
            $success = 'Product updated successfully!';
            // Refresh product data
            $stmt = $pdo->prepare("SELECT * FROM products WHERE product_id = ? AND seller_id = ?");
            $stmt->execute([$product_id, $_SESSION['user_id']]);
            $product = $stmt->fetch(PDO::FETCH_ASSOC);
        }
    }
}

// Fetch categories for dropdown
$categories = $pdo->query("SELECT category_id, name FROM categories")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Product - Seller</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        body { background-color: #f8f9fc; }
        .form-card { border: none; border-radius: 1rem; box-shadow: 0 0.5rem 1rem rgba(0,0,0,0.1); }
        .form-card .card-header { background: linear-gradient(135deg, #0d6efd, #0b5ed7); border-radius: 1rem 1rem 0 0; }
    </style>
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-dark shadow-sm">
    <div class="container">
        <a class="navbar-brand" href="../index.php"><i class="bi bi-bridge"></i> The Bridge - Seller</a>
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

<div class="container my-5">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card form-card">
                <div class="card-header text-white">
                    <h4 class="mb-0"><i class="bi bi-pencil-square"></i> Edit Product</h4>
                </div>
                <div class="card-body">
                    <?php if($error): ?>
                        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
                    <?php endif; ?>
                    <?php if($success): ?>
                        <div class="alert alert-success"><?= $success ?></div>
                    <?php endif; ?>
                    <form method="post" enctype="multipart/form-data">
                        <div class="mb-3">
                            <label>Product Title *</label>
                            <input type="text" name="title" class="form-control" value="<?= htmlspecialchars($product['title']) ?>" required>
                        </div>
                        <div class="mb-3">
                            <label>Description *</label>
                            <textarea name="description" class="form-control" rows="4" required><?= htmlspecialchars($product['description']) ?></textarea>
                        </div>
                        <div class="mb-3">
                            <label>Price (R) *</label>
                            <input type="number" step="0.01" name="price" class="form-control" value="<?= $product['price'] ?>" required>
                        </div>
                        <div class="mb-3">
                            <label>Stock Quantity</label>
                            <input type="number" name="stock_quantity" class="form-control" value="<?= $product['stock_quantity'] ?>">
                        </div>
                        <div class="mb-3">
                            <label>Category</label>
                            <select name="category_id" class="form-select">
                                <option value="">Select category</option>
                                <?php foreach($categories as $cat): ?>
                                    <option value="<?= $cat['category_id'] ?>" <?= ($product['category_id'] == $cat['category_id']) ? 'selected' : '' ?>><?= htmlspecialchars($cat['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label>Current Image</label><br>
                            <?php if($product['image_path']): ?>
                                <img src="../<?= htmlspecialchars($product['image_path']) ?>" style="max-width: 150px; max-height: 150px;" class="mb-2"><br>
                            <?php else: ?>
                                <span class="text-muted">No image</span><br>
                            <?php endif; ?>
                            <label>Upload New Image (optional)</label>
                            <input type="file" name="image" class="form-control" accept="image/*">
                        </div>
                        <button type="submit" class="btn btn-primary">Save Changes</button>
                        <a href="my_products.php" class="btn btn-secondary">Cancel</a>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>