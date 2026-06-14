<?php
// login.php - user login (buyers, sellers, admins all use this)
require_once 'config.php';

$error = '';

// Process the login form when submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $error = 'Please enter email and password.';
    } else {
        // Get user from database by email
        $stmt = $pdo->prepare("SELECT user_id, email, password_hash, full_name, user_type, verified, status FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        // Check password
        if ($user && password_verify($password, $user['password_hash'])) {
            // Make sure account isn't suspended
            if ($user['status'] === 'suspended') {
                $error = 'Your account has been suspended. Contact admin.';
            } else {
                // Save user info in session so we know who's logged in
                $_SESSION['user_id'] = $user['user_id'];
                $_SESSION['user_type'] = $user['user_type'];
                $_SESSION['full_name'] = $user['full_name'];
                $_SESSION['verified'] = $user['verified'];

                // Send each user type to their own dashboard or homepage
                if ($user['user_type'] === 'admin') {
                    header('Location: admin/dashboard.php');
                } elseif ($user['user_type'] === 'seller') {
                    header('Location: seller/dashboard.php');
                } else {
                    header('Location: index.php');
                }
                exit;
            }
        } else {
            $error = 'Invalid email or password.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - The Bridge</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
        }
        .login-card {
            border: none;
            border-radius: 1rem;
            box-shadow: 0 0.5rem 1rem rgba(0,0,0,0.2);
            backdrop-filter: blur(2px);
        }
        .login-card .card-header {
            background: linear-gradient(135deg, #198754, #157347);
            border-radius: 1rem 1rem 0 0;
            padding: 1.2rem;
            text-align: center;
        }
        .login-card .card-body {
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

<!-- Navbar for guests (not logged in) -->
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
                <li class="nav-item"><a class="nav-link" href="register.php"><i class="bi bi-person-plus"></i> Register</a></li>
                <li class="nav-item"><a class="nav-link active" href="login.php"><i class="bi bi-box-arrow-in-right"></i> Login</a></li>
            </ul>
        </div>
    </div>
</nav>

<!-- Login form card -->
<div class="container mt-5">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card login-card">
                <div class="card-header text-white">
                    <h4 class="mb-0"><i class="bi bi-box-arrow-in-right"></i> Welcome Back</h4>
                    <small>Sign in to continue</small>
                </div>
                <div class="card-body">
                    <!-- Show error message if login fails -->
                    <?php if($error): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <i class="bi bi-exclamation-triangle-fill"></i> <?= htmlspecialchars($error) ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <form method="post">
                        <!-- Email field -->
                        <div class="mb-3">
                            <label class="form-label fw-semibold"><i class="bi bi-envelope form-icon"></i> Email</label>
                            <input type="email" name="email" class="form-control" placeholder="you@example.com" required>
                        </div>

                        <!-- Password field -->
                        <div class="mb-4">
                            <label class="form-label fw-semibold"><i class="bi bi-key form-icon"></i> Password</label>
                            <input type="password" name="password" class="form-control" placeholder="••••••" required>
                        </div>

                        <!-- Login button -->
                        <button type="submit" class="btn btn-success w-100 py-2">
                            <i class="bi bi-box-arrow-in-right"></i> Login
                        </button>
                    </form>
                    <hr>
                    <p class="text-center mb-0">Don't have an account? <a href="register.php">Register here</a></p>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Bootstrap JS Bundle -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>