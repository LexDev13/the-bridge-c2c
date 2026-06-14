<?php
require_once 'config.php';

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if (!$id) {
    header('Location: index.php');
    exit;
}

$stmt = $pdo->prepare("
    SELECT p.*, u.full_name as seller_name, u.user_id as seller_id 
    FROM products p 
    JOIN users u ON p.seller_id = u.user_id 
    WHERE p.product_id = ? AND p.status = 'approved'
");
$stmt->execute([$id]);
$product = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$product) {
    die('Product not found or not approved.');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($product['title']) ?> - The Bridge</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <div class="container mt-4">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                <li class="breadcrumb-item active"><?= htmlspecialchars($product['title']) ?></li>
            </ol>
        </nav>
        <div class="row">
            <div class="col-md-6">
                <?php if($product['image_path']): ?>
                    <img src="<?= htmlspecialchars($product['image_path']) ?>" class="img-fluid" alt="<?= htmlspecialchars($product['title']) ?>">
                <?php else: ?>
                    <div class="bg-secondary text-white p-5 text-center">No image</div>
                <?php endif; ?>
            </div>
            <div class="col-md-6">
                <h1><?= htmlspecialchars($product['title']) ?></h1>
                <p class="lead">R <?= number_format($product['price'], 2) ?></p>
                <p><strong>Seller:</strong> <?= htmlspecialchars($product['seller_name']) ?></p>
                <?php if (isset($_SESSION['user_id']) && $_SESSION['user_id'] != $product['seller_id']): ?>
                    <a href="send_message.php?to=<?= $product['seller_id'] ?>&product=<?= $product['product_id'] ?>" class="btn btn-outline-info btn-sm">Contact Seller</a>
                <?php endif; ?>
                <p><?= nl2br(htmlspecialchars($product['description'])) ?></p>
                <?php if($product['stock_quantity'] > 0): ?>
                    <form action="add_to_cart.php" method="post">
                        <input type="hidden" name="product_id" value="<?= $product['product_id'] ?>">
                        <div class="mb-3">
                            <label>Quantity:</label>
                            <input type="number" name="quantity" value="1" min="1" max="<?= $product['stock_quantity'] ?>" class="form-control w-25">
                        </div>
                        <button type="submit" class="btn btn-primary">Add to Cart</button>
                    </form>
                <?php else: ?>
                    <button class="btn btn-secondary" disabled>Out of Stock</button>
                <?php endif; ?>
            </div>
        </div>

        <div class="row mt-5">
            <div class="col-12">
                <h3>Customer Reviews</h3>
                <?php
                $stmt_reviews = $pdo->prepare("SELECT r.*, u.full_name FROM reviews r JOIN users u ON r.reviewer_id = u.user_id WHERE r.product_id = ? ORDER BY r.created_at DESC");
                $stmt_reviews->execute([$product['product_id']]);
                $reviews = $stmt_reviews->fetchAll(PDO::FETCH_ASSOC);
                foreach ($reviews as $rev): ?>
                    <div class="border p-2 mb-2">
                        <strong><?= htmlspecialchars($rev['full_name']) ?></strong>
                        <span>⭐ <?= str_repeat('⭐', $rev['rating']) ?> (<?= $rev['rating'] ?>/5)</span>
                        <p><?= nl2br(htmlspecialchars($rev['comment'])) ?></p>
                        <small><?= $rev['created_at'] ?></small>
                    </div>
                <?php endforeach; ?>
                <?php if (empty($reviews)): ?>
                    <p>No reviews yet. Be the first to review after purchase.</p>
                <?php endif; ?>
            </div>
        </div>

    </div>
</body>
</html>