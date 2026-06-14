<?php
// payfast_notify.php - called by PayFast after a payment attempt
// updates order status based on what PayFast tells us

require_once 'config.php';
require_once 'payfast_config.php';

// Log what PayFast sends (for debugging). Creates payfast_log.txt – remove later.
file_put_contents('payfast_log.txt', file_get_contents('php://input') . "\n", FILE_APPEND);

// PayFast sends POST data here. Check if it has our order ID.
$data = $_POST;

// Only proceed if we have a valid order ID (sent from checkout.php)
if (isset($data['m_payment_id'])) {
    $order_id = intval($data['m_payment_id']);
    $payment_status = $data['payment_status'];
    
    // If payment completed successfully, update the order
    if ($payment_status == 'COMPLETE') {
        // Mark order and payment as paid
        $pdo->prepare("UPDATE orders SET payment_status = 'paid', order_status = 'paid' WHERE order_id = ?")->execute([$order_id]);
        
        // Save payment record for tracking
        $stmt = $pdo->prepare("INSERT INTO payments (order_id, amount, transaction_id, payment_method, status) VALUES (?, ?, ?, 'PayFast', 'completed')");
        $stmt->execute([$order_id, $data['amount'], $data['pf_payment_id']]);
    }
}

// Always send 200 OK so PayFast knows we received the notification
http_response_code(200);
?>