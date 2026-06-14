<?php
// register.php - let new users sign up as buyer or seller
require_once 'config.php';

$error = '';
$success = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';
    $full_name = trim($_POST['full_name'] ?? '');
    $user_type = $_POST['user_type'] ?? 'buyer'; // buyer or seller

    // Validate the inputs
    if (empty($email) || empty($password) || empty($full_name)) {
        $error = 'Please fill all required fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Invalid email format.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters.';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } else {
        // Check if email already taken
        $stmt = $pdo->prepare("SELECT user_id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $error = 'Email already registered.';
        } else {
            // Hash password and save user
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            // Sellers need admin verification, buyers are auto-verified
            $verified = ($user_type === 'seller') ? 0 : 1;
            $sql = "INSERT INTO users (email, password_hash, full_name, user_type, verified) 
                    VALUES (?, ?, ?, ?, ?)";
            $stmt = $pdo->prepare($sql);
            if ($stmt->execute([$email, $hashed, $full_name, $user_type, $verified])) {
                $success = 'Registration successful! <a href="login.php">Login here</a>';
            } else {
                $error = 'Registration failed. Please try again.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - The Bridge</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
        }
        .register-card {
            border: none;
            border-radius: 1rem;
            box-shadow: 0 0.5rem 1rem rgba(0,0,0,0.2);
            backdrop-filter: blur(2px);
        }
        .register-card .card-header {
            background: linear-gradient(135deg, #0d6efd, #0b5ed7);
            border-radius: 1rem 1rem 0 0;
            padding: 1.2rem;
            text-align: center;
        }
        .register-card .card-body {
            padding: 2rem;
            background: rgba(255,255,255,0.95);
            border-radius: 0 0 1rem 1rem;
        }
        .form-icon {
            margin-right: 0.5rem;
        }
    </style>
</head>
<body>

<!-- Navbar – shown for guests (no login needed) -->
<nav class="navbar navbar-expand-lg navbar-dark bg-dark shadow-sm">
    <div class="container">
        <a class="navbar-brand" href="index.php">
            <i class="bi bi-bridge"></i> The Bridge
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavbar">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="mainNavbar">
            <ul class="navbar-nav ms-auto">
                <li class="nav-item"><a class="nav-link" href="index.php"><i class="bi bi-house"></i> Home</a></li>
                <li class="nav-item"><a class="nav-link active" href="register.php"><i class="bi bi-person-plus"></i> Register</a></li>
                <li class="nav-item"><a class="nav-link" href="login.php"><i class="bi bi-box-arrow-in-right"></i> Login</a></li>
            </ul>
        </div>
    </div>
</nav>

<!-- Registration form -->
<div class="container mt-5">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card register-card">
                <div class="card-header text-white">
                    <h4 class="mb-0"></i> Join The Bridge</h4>
                    <small>Start buying or selling today</small>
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

                    <form method="post">
                        <!-- Full name input -->
                        <div class="mb-3">
                            <label class="form-label fw-semibold"><i class="bi bi-person-circle form-icon"></i> Full Name *</label>
                            <input type="text" name="full_name" class="form-control" placeholder="Enter your full name" required>
                        </div>

                        <!-- Email input -->
                        <div class="mb-3">
                            <label class="form-label fw-semibold"><i class="bi bi-envelope form-icon"></i> Email *</label>
                            <input type="email" name="email" class="form-control" placeholder="you@example.com" required>
                        </div>

                        <!-- Password input -->
                        <div class="mb-3">
                            <label class="form-label fw-semibold"><i class="bi bi-key form-icon"></i> Password * (min 6 characters)</label>
                            <input type="password" name="password" class="form-control" placeholder="••••••" required>
                        </div>

                        <!-- Confirm password input -->
                        <div class="mb-3">
                            <label class="form-label fw-semibold"><i class="bi bi-key-fill form-icon"></i> Confirm Password *</label>
                            <input type="password" name="confirm_password" class="form-control" placeholder="••••••" required>
                        </div>

                        <!-- User type dropdown: buyer or seller -->
                        <div class="mb-4">
                            <label class="form-label fw-semibold"><i class="bi bi-person-badge form-icon"></i> I want to:</label>
                            <select name="user_type" class="form-select">
                                <option value="buyer">Buy items (shop as a customer)</option>
                                <option value="seller">Sell items (list my products)</option>
                            </select>
                            <div class="form-text text-muted">
                                <i class="bi bi-info-circle"></i> Sellers need admin approval before listing products.
                            </div>
                        </div>

                        <!-- Submit button -->
                        <button type="submit" class="btn btn-primary w-100 py-2">
                            <i class="bi bi-check-lg"></i> Register
                        </button>
                    </form>
                    <hr>
                    <p class="text-center mb-0">Already have an account? <a href="login.php">Login here</a></p>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>