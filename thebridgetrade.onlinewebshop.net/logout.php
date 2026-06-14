<?php
// logout.php - signs out the current user (works for buyers, sellers, admins)

// Use the same custom session name from config.php
session_name('the_bridge_session');

// Start the session so we can destroy it
session_start();

// Clear all session variables (user_id, user_type, full_name, etc.)
$_SESSION = array();

// If there's a session cookie, delete it too (just to be thorough)
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Destroy the session on the server
session_destroy();

// Send user back to login page
header('Location: login.php');
exit;
?>