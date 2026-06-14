<?php
// payfast_config.php - payment settings for PayFast (using sandbox mode for testing)

// These are test credentials from PayFast sandbox – no real money is processed
define('PF_MERCHANT_ID', '10049750');
define('PF_MERCHANT_KEY', 'ehkyuzrle9cui');
define('PF_PASSPHRASE', ''); // I didn't set a passphrase

// Sandbox mode is on (true). Change to false when going live with real payments.
define('PF_SANDBOX', true);

// IMPORTANT: When I host the site online, I must change 'localhost' to my actual domain name.
// Otherwise PayFast won't be able to redirect back correctly.

// Where buyer goes after successful payment
define('PF_RETURN_URL', 'http://thebridgetrade.onlinewebshop.net/payment_success.php');

// Where buyer goes if they cancel payment
define('PF_CANCEL_URL', 'http://thebridgetrade.onlinewebshop.net/payment_cancel.php');

// PayFast sends a server-to-server confirmation to this URL
define('PF_NOTIFY_URL', 'http://thebridgetrade.onlinewebshop.net/payfast_notify.php');
?>