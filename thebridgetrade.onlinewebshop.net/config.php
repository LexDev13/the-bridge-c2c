<?php
// config.php - database connection and session setup

$host = 'fdb32.awardspace.net';
$dbname = '4765180_thebridge';
$username = '4765180_thebridge';
$password = 'spkypwr13'; 

// Connect to database using PDO (it's safer than old mysql functions)
try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    // Make PDO show errors when something goes wrong – helps with debugging
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    // Make results come as associative arrays by default – easier to use
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    // If connection fails, stop everything and show the error message
    die("Connection failed: " . $e->getMessage());
}

// Start a session so we can remember users after they log in
if (session_status() === PHP_SESSION_NONE) {
    // Give the session a custom name to avoid problems with other apps on the same server
    session_name('the_bridge_session');
    session_start();
}

// Set South African timezone so order timestamps look correct
date_default_timezone_set('Africa/Johannesburg');
?>