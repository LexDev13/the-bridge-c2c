<?php
// leave_review.php - buyers can rate products they bought after delivery
require_once 'config.php';

// Only buyers can leave reviews
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'buyer') {
    header('Location: login.php');
    exit;
}

$product_id = isset($_GET['product']) ? intval($_GET['product']) : 0;
$order_id = isset($_GET['order']) ? intval($_GET['order']) : 0;

// Check if this buyer actually bought this product in this order and it's delivered
if ($product_id && $order_id) {
    $stmt = $pdo->prepare("
        SELECT * FROM order_items oi 
        JOIN orders o ON oi.order_id = o.order_id 
        WHERE o.buyer_id = ? AND oi.product_id = ? AND o.order_id = ? AND o.order_status = 'delivered'
    ");
    $stmt->execute([$_SESSION['user_id'], $product_id, $order_id]);
    $valid = $stmt->fetch();
    if (!$valid) {
        die("You cannot review this product (not purchased or not delivered).");
    }
    // Also check if they already left a review for this product+order
    $stmt2 = $pdo->prepare("SELECT * FROM reviews WHERE reviewer_id = ? AND product_id = ? AND order_id = ?");
    $stmt2->execute([$_SESSION['user_id'], $product_id, $order_id]);
    if ($stmt2->fetch()) {
        die("You have already reviewed this product.");
    }
} else {
    die("Invalid request.");
}

// Get product title to show on the page
$stmt = $pdo->prepare("SELECT title FROM products WHERE product_id = ?");
$stmt->execute([$product_id]);
$product = $stmt->fetch(PDO::FETCH_ASSOC);

$error = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $rating = intval($_POST['rating']);
    $comment = trim($_POST['comment']);
    if ($rating >= 1 && $rating <= 5 && !empty($comment)) {
        // Insert review into database
        $stmt = $pdo->prepare("INSERT INTO reviews (reviewer_id, product_id, order_id, rating, comment) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$_SESSION['user_id'], $product_id, $order_id, $rating, $comment]);
        
        // Update product's average rating
        $avg = $pdo->prepare("SELECT AVG(rating) as avg FROM reviews WHERE product_id = ?");
        $avg->execute([$product_id]);
        $avg_val = round($avg->fetch(PDO::FETCH_ASSOC)['avg'], 1);
        $pdo->prepare("UPDATE products SET average_rating = ? WHERE product_id = ?")->execute([$avg_val, $product_id]);
        
        // Go back to product page
        header("Location: product.php?id=$product_id");
        exit;
    } else {
        $error = "Please provide a rating and a comment.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Leave a Review - The Bridge</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        body {
            background-color: #f8f9fc;
        }
        .review-card {
            border: none;
            border-radius: 1rem;
            box-shadow: 0 0.5rem 1rem rgba(0,0,0,0.1);
        }
        .review-card .card-header {
            background: linear-gradient(135deg, #ffc107, #ff9f00);
            border-radius: 1rem 1rem 0 0;
            padding: 1rem 1.5rem;
        }
        .review-card .card-body {
            padding: 2rem;
        }
        .star-rating select {
            font-size: 1.2rem;
        }
    </style>
</head>
<body>

<!-- Navbar for logged-in buyers -->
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

<!-- Review form card -->
<div class="container my-5">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card review-card">
                <div class="card-header text-white">
                    <h4 class="mb-0"><i class="bi bi-star-fill"></i> Write a Review</h4>
                    <p class="mb-0 small">For product: <?= htmlspecialchars($product['title']) ?></p>
                </div>
                <div class="card-body">
                    <?php if (isset($error)): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <i class="bi bi-exclamation-triangle-fill"></i> <?= htmlspecialchars($error) ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <form method="post">
                        <!-- Rating dropdown (1–5 stars) -->
                        <div class="mb-4">
                            <label class="form-label fw-semibold"><i class="bi bi-star"></i> Rating (1 to 5 stars)</label>
                            <select name="rating" class="form-select star-rating" required>
                                <option value="">Select rating...</option>
                                <?php for($i=1; $i<=5; $i++): ?>
                                    <option value="<?= $i ?>">
                                        <?= str_repeat('⭐', $i) ?> (<?= $i ?>/5)
                                    </option>
                                <?php endfor; ?>
                            </select>
                        </div>

                        <!-- Review comment box -->
                        <div class="mb-4">
                            <label class="form-label fw-semibold"><i class="bi bi-chat-text"></i> Your Review</label>
                            <textarea name="comment" class="form-control" rows="5" placeholder="What did you think about this product? Share your experience..." required></textarea>
                        </div>

                        <!-- Submit and cancel buttons -->
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-warning">
                                <i class="bi bi-send"></i> Submit Review
                            </button>
                            <a href="product.php?id=<?= $product_id ?>" class="btn btn-outline-secondary">
                                <i class="bi bi-arrow-left"></i> Back to Product
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>