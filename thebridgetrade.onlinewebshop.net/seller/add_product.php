<?php
// seller/add_product.php - Let sellers list new items for sale
require_once '../config.php';

// Only sellers can access this page
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'seller') {
    header('Location: ../login.php');
    exit;
}

$error = '';
$success = '';

// When the form is submitted, process the product data
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $price = floatval($_POST['price'] ?? 0);
    $stock = intval($_POST['stock_quantity'] ?? 0);
    $category_id = !empty($_POST['category_id']) ? intval($_POST['category_id']) : null;

    // Check that required fields are not empty
    if (empty($title) || empty($description) || $price <= 0) {
        $error = 'Please fill all required fields correctly.';
    } else {
        // Upload product image if the user selected one
        $image_path = null;
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = '../uploads/';
            // Use timestamp to make the filename unique
            $filename = time() . '_' . basename($_FILES['image']['name']);
            $target = $upload_dir . $filename;
            if (move_uploaded_file($_FILES['image']['tmp_name'], $target)) {
                $image_path = 'uploads/' . $filename;
            } else {
                $error = 'Image upload failed.';
            }
        }

        // If no errors so far, save the product to the database
        if (!$error) {
            // Status is set to 'pending' – admin must approve it before it becomes visible
            $sql = "INSERT INTO products (seller_id, category_id, title, description, price, stock_quantity, image_path, status) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, 'pending')";
            $stmt = $pdo->prepare($sql);
            if ($stmt->execute([$_SESSION['user_id'], $category_id, $title, $description, $price, $stock, $image_path])) {
                $success = 'Product listed successfully! Awaiting admin approval.';
            } else {
                $error = 'Failed to save product.';
            }
        }
    }
}

// Get all categories from the database for the dropdown list
$categories = $pdo->query("SELECT category_id, name FROM categories")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Product - Seller Dashboard</title>
    <!-- Bootstrap 5 CSS + Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        body {
            background-color: #f8f9fc;
        }
        .form-card {
            border: none;
            border-radius: 1rem;
            box-shadow: 0 0.5rem 1rem rgba(0,0,0,0.1);
        }
        .form-card .card-header {
            background: linear-gradient(135deg, #0d6efd, #0b5ed7);
            border-radius: 1rem 1rem 0 0;
            padding: 1rem 1.5rem;
        }
        .form-card .card-body {
            padding: 2rem;
        }
        .btn-cancel {
            background-color: #6c757d;
            color: white;
        }
        .btn-cancel:hover {
            background-color: #5a6268;
        }
    </style>
</head>
<body>

<!-- Seller navbar (matches other seller pages) -->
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
                <li class="nav-item"><a class="nav-link active" href="add_product.php"><i class="bi bi-plus-circle"></i> Add Product</a></li>
                <li class="nav-item"><a class="nav-link" href="my_products.php"><i class="bi bi-box"></i> My Products</a></li>
                <li class="nav-item"><a class="nav-link text-danger" href="../logout.php"><i class="bi bi-box-arrow-right"></i> Logout</a></li>
            </ul>
        </div>
    </div>
</nav>

<!-- Main form for adding a product -->
<div class="container my-5">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card form-card">
                <div class="card-header text-white">
                    <h4 class="mb-0"><i class="bi bi-plus-circle-fill"></i> List a New Product</h4>
                    <p class="mb-0 small">Fill in the details below. Your listing will be reviewed by admin before going live.</p>
                </div>
                <div class="card-body">
                    <!-- Show error or success messages -->
                    <?php if($error): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <i class="bi bi-exclamation-triangle-fill"></i> <?= htmlspecialchars($error) ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>
                    <?php if($success): ?>
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <i class="bi bi-check-circle-fill"></i> <?= $success ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <form method="post" enctype="multipart/form-data">
                        <!-- Product Title -->
                        <div class="mb-3">
                            <label class="form-label fw-semibold"><i class="bi bi-tag"></i> Product Title *</label>
                            <input type="text" name="title" class="form-control" placeholder="e.g., Handmade Beaded Earrings" required>
                        </div>

                        <!-- Description -->
                        <div class="mb-3">
                            <label class="form-label fw-semibold"><i class="bi bi-textarea"></i> Description *</label>
                            <textarea name="description" class="form-control" rows="4" placeholder="Describe your item in detail..." required></textarea>
                        </div>

                        <!-- Price -->
                        <div class="mb-3">
                            <label class="form-label fw-semibold"><i class="bi bi-currency-rand"></i> Price (R) *</label>
                            <input type="number" step="0.01" name="price" class="form-control" placeholder="0.00" required>
                        </div>

                        <!-- Stock Quantity -->
                        <div class="mb-3">
                            <label class="form-label fw-semibold"><i class="bi bi-boxes"></i> Stock Quantity</label>
                            <input type="number" name="stock_quantity" class="form-control" value="1">
                        </div>

                        <!-- Category Dropdown -->
                        <div class="mb-3">
                            <label class="form-label fw-semibold"><i class="bi bi-folder"></i> Category</label>
                            <select name="category_id" class="form-select">
                                <option value="">Select category</option>
                                <?php foreach($categories as $cat): ?>
                                    <option value="<?= $cat['category_id'] ?>"><?= htmlspecialchars($cat['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <!-- Image Upload -->
                        <div class="mb-4">
                            <label class="form-label fw-semibold"><i class="bi bi-image"></i> Product Image</label>
                            <input type="file" name="image" class="form-control" accept="image/*">
                            <div class="form-text">Optional. JPG, PNG or GIF. Max size 5MB.</div>
                        </div>

                        <!-- Submit and Cancel Buttons -->
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary"><i class="bi bi-save"></i> List Product</button>
                            <a href="my_products.php" class="btn btn-cancel"><i class="bi bi-x-circle"></i> Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>