<?php
// admin/users.php - let me manage all users (buyers, sellers, other admins)
require_once '../config.php';

// First, make sure only an admin can see this page
if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'admin') {
    header('Location: ../login.php');
    exit;
}

// Handle user deletion (but don't let admin delete their own account)
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    if ($id != $_SESSION['user_id']) {
        $stmt = $pdo->prepare("DELETE FROM users WHERE user_id = ?");
        $stmt->execute([$id]);
    }
    header('Location: users.php');
    exit;
}

// Handle updating a user (role, verified status, active/suspended)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_user'])) {
    $user_id = intval($_POST['user_id']);
    
    // Prevent admin from changing their own role or status
    if ($user_id == $_SESSION['user_id']) {
        header('Location: users.php?error=self_update_not_allowed');
        exit;
    }
    
    $user_type = $_POST['user_type'];
    $verified = isset($_POST['verified']) ? 1 : 0;
    $status = $_POST['status'];
    $stmt = $pdo->prepare("UPDATE users SET user_type = ?, verified = ?, status = ? WHERE user_id = ?");
    $stmt->execute([$user_type, $verified, $status, $user_id]);
    header('Location: users.php');
    exit;
}

// Handle adding a new user manually (admin can create accounts)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_user'])) {
    $email = trim($_POST['email']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $full_name = trim($_POST['full_name']);
    $user_type = $_POST['user_type'];
    $verified = isset($_POST['verified']) ? 1 : 0;
    $stmt = $pdo->prepare("INSERT INTO users (email, password_hash, full_name, user_type, verified) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$email, $password, $full_name, $user_type, $verified]);
    header('Location: users.php');
    exit;
}

// Fetch all users from the database
$users = $pdo->query("SELECT user_id, email, full_name, user_type, verified, status, created_at FROM users ORDER BY user_id")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users - The Bridge Admin</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        body {
            background-color: #f4f6f9;
        }
        .navbar-brand {
            font-weight: bold;
        }
        .table thead th {
            background-color: #0d6efd;
            color: white;
            border-bottom: none;
        }
        .table tbody tr:hover {
            background-color: #e9ecef;
            transition: 0.2s;
        }
        .btn-sm i {
            margin-right: 4px;
        }
        .card {
            border: none;
            box-shadow: 0 0.125rem 0.25rem rgba(0,0,0,0.075);
        }
        .card-header {
            background-color: #fff;
            border-bottom: 1px solid rgba(0,0,0,0.125);
            font-weight: 600;
        }
    </style>
</head>
<body>

<!-- Admin navbar (same for all admin pages) -->
<nav class="navbar navbar-expand-lg navbar-dark bg-dark shadow-sm">
    <div class="container">
        <a class="navbar-brand" href="dashboard.php">
            <i class="bi bi-shield-lock-fill"></i> The Bridge Admin
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#adminNavbar">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="adminNavbar">
            <ul class="navbar-nav ms-auto">
                <li class="nav-item"><a class="nav-link" href="dashboard.php"><i class="bi bi-speedometer2"></i> Dashboard</a></li>
                <li class="nav-item"><a class="nav-link active" href="users.php"><i class="bi bi-people"></i> Users</a></li>
                <li class="nav-item"><a class="nav-link" href="products.php"><i class="bi bi-box"></i> Products</a></li>
                <li class="nav-item"><a class="nav-link" href="orders.php"><i class="bi bi-cart"></i> Orders</a></li>
                <li class="nav-item"><a class="nav-link text-danger" href="../logout.php"><i class="bi bi-box-arrow-right"></i> Logout</a></li>
            </ul>
        </div>
    </div>
</nav>

<!-- Main content -->
<div class="container mt-4">
    <!-- Page header with back button -->
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="h3"><i class="bi bi-people-fill"></i> User Management</h1>
        <a href="dashboard.php" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left"></i> Back to Dashboard
        </a>
    </div>

    <!-- Show a warning if admin tried to update themselves -->
    <?php if (isset($_GET['error']) && $_GET['error'] == 'self_update_not_allowed'): ?>
        <div class="alert alert-warning alert-dismissible fade show" role="alert">
            <i class="bi bi-exclamation-triangle-fill"></i> You cannot change your own role or status. That would lock you out!
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Button to add a new user (opens modal) -->
    <div class="mb-4">
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addUserModal">
            <i class="bi bi-person-plus-fill"></i> Add New User
        </button>
    </div>

    <!-- Users table with responsive design -->
    <div class="card shadow-sm">
        <div class="card-header">
            <i class="bi bi-table"></i> All Registered Users
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover table-striped mb-0">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Email</th>
                            <th>Full Name</th>
                            <th>Type</th>
                            <th>Verified</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($users as $u): ?>
                        <tr>
                            <form method="post" class="d-inline">
                                <td><?= $u['user_id'] ?></td>
                                <td><?= htmlspecialchars($u['email']) ?></td>
                                <td><?= htmlspecialchars($u['full_name']) ?></td>
                                
                                <!-- Role column: admin can't change their own role -->
                                <td>
                                    <?php if ($u['user_id'] == $_SESSION['user_id']): ?>
                                        <input type="hidden" name="user_type" value="<?= $u['user_type'] ?>">
                                        <span class="badge bg-secondary"><?= $u['user_type'] ?> (self)</span>
                                    <?php else: ?>
                                        <select name="user_type" class="form-select form-select-sm">
                                            <option value="buyer" <?= $u['user_type']=='buyer'?'selected':'' ?>>Buyer</option>
                                            <option value="seller" <?= $u['user_type']=='seller'?'selected':'' ?>>Seller</option>
                                            <option value="admin" <?= $u['user_type']=='admin'?'selected':'' ?>>Admin</option>
                                        </select>
                                    <?php endif; ?>
                                </td>
                                
                                <!-- Verified column (checkbox) -->
                                <td class="text-center">
                                    <input type="checkbox" name="verified" value="1" <?= $u['verified']?'checked':'' ?> <?= ($u['user_id'] == $_SESSION['user_id']) ? 'disabled' : '' ?> style="transform: scale(1.2);">
                                    <?php if ($u['user_id'] == $_SESSION['user_id']): ?>
                                        <input type="hidden" name="verified" value="<?= $u['verified'] ?>">
                                    <?php endif; ?>
                                </td>
                                
                                <!-- Status column: admin can't suspend themselves -->
                                <td>
                                    <?php if ($u['user_id'] == $_SESSION['user_id']): ?>
                                        <span class="badge bg-success">Active (self)</span>
                                        <input type="hidden" name="status" value="active">
                                    <?php else: ?>
                                        <select name="status" class="form-select form-select-sm">
                                            <option value="active" <?= $u['status']=='active'?'selected':'' ?>>Active</option>
                                            <option value="suspended" <?= $u['status']=='suspended'?'selected':'' ?>>Suspended</option>
                                        </select>
                                    <?php endif; ?>
                                </td>
                                
                                <!-- Action buttons: update and delete (not for self) -->
                                <td>
                                    <input type="hidden" name="user_id" value="<?= $u['user_id'] ?>">
                                    <?php if ($u['user_id'] != $_SESSION['user_id']): ?>
                                        <button type="submit" name="update_user" class="btn btn-sm btn-primary me-1">
                                            <i class="bi bi-pencil-square"></i> Update
                                        </button>
                                        <a href="?delete=<?= $u['user_id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this user? This cannot be undone.')">
                                            <i class="bi bi-trash3"></i> Delete
                                        </a>
                                    <?php else: ?>
                                        <button type="button" class="btn btn-sm btn-secondary" disabled>
                                            <i class="bi bi-lock-fill"></i> Cannot modify self
                                        </button>
                                    <?php endif; ?>
                                </td>
                            </form>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Modal: Add New User -->
<div class="modal fade" id="addUserModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title"><i class="bi bi-person-plus-fill"></i> Create New User</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="post">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Full Name</label>
                        <input type="text" name="full_name" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Password</label>
                        <input type="password" name="password" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">User Type</label>
                        <select name="user_type" class="form-select">
                            <option value="buyer">Buyer</option>
                            <option value="seller">Seller</option>
                            <option value="admin">Admin</option>
                        </select>
                    </div>
                    <div class="mb-3 form-check">
                        <input type="checkbox" name="verified" class="form-check-input" id="verifiedCheck">
                        <label class="form-check-label" for="verifiedCheck">Verified (trusted seller)</label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="add_user" class="btn btn-primary">Add User</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>