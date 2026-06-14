<?php
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$receiver_id = isset($_GET['to']) ? intval($_GET['to']) : (isset($_POST['receiver_id']) ? intval($_POST['receiver_id']) : 0);
$product_id = isset($_GET['product']) ? intval($_GET['product']) : (isset($_POST['product_id']) ? intval($_POST['product_id']) : null);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $message = trim($_POST['message']);
    if (!empty($message) && $receiver_id > 0) {
        $stmt = $pdo->prepare("INSERT INTO messages (sender_id, receiver_id, product_id, message_text) VALUES (?, ?, ?, ?)");
        $stmt->execute([$_SESSION['user_id'], $receiver_id, $product_id, $message]);
        header("Location: messages.php?with=$receiver_id");
        exit;
    }
}

// If we have receiver_id, show a message form directly
if ($receiver_id > 0) {
    $stmt = $pdo->prepare("SELECT full_name FROM users WHERE user_id = ?");
    $stmt->execute([$receiver_id]);
    $receiver = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$receiver) die("User not found.");
    ?>
    <!DOCTYPE html>
    <html>
    <head><title>Send Message</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet"></head>
    <link rel="stylesheet" href="assets/css/style.css">
    <body>
        <div class="container mt-5">
            <h2>Send message to <?= htmlspecialchars($receiver['full_name']) ?></h2>
            <?php if ($product_id): ?>
                <p class="text-muted">Regarding product #<?= $product_id ?></p>
            <?php endif; ?>
            <form method="post">
                <input type="hidden" name="receiver_id" value="<?= $receiver_id ?>">
                <input type="hidden" name="product_id" value="<?= $product_id ?>">
                <div class="mb-3">
                    <label>Message</label>
                    <textarea name="message" class="form-control" rows="5" required></textarea>
                </div>
                <button type="submit" class="btn btn-primary">Send</button>
                <a href="product.php?id=<?= $product_id ?>" class="btn btn-secondary">Cancel</a>
            </form>
        </div>
    </body>
    </html>
    <?php
    exit;
} else {
    header('Location: index.php');
    exit;
}
?>