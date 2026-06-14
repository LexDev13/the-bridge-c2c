<?php
// add_to_cart.php - add a product to the shopping cart
require_once 'config.php'; // this starts the session with the correct name

// Check if we got product_id and quantity from the product page
if (!isset($_POST['product_id']) || !isset($_POST['quantity'])) {
    header('Location: index.php');
    exit;
}

$product_id = intval($_POST['product_id']);
$quantity = max(1, intval($_POST['quantity']));

// Create the cart array in session if it doesn't exist
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Add or update the quantity for this product
if (isset($_SESSION['cart'][$product_id])) {
    $_SESSION['cart'][$product_id] += $quantity;
} else {
    $_SESSION['cart'][$product_id] = $quantity;
}

// Redirect to the cart page so user can see their items
header('Location: cart.php');
exit;
?>