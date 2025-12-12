<?php
session_start();
require_once 'database.php';

// Admin authentication
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: index.php');
    exit();
}

// Check if status column exists
$status_column_exists = false;
$column_check = $conn->query("SHOW COLUMNS FROM User LIKE 'status'");
if ($column_check && $column_check->num_rows > 0) {
    $status_column_exists = true;
}

// Handle user actions
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['action'])) {
    $action = $_GET['action'];
    $id = isset($_GET['id']) ? intval($_GET['id']) : 0;
    
    if ($id > 0) {
        try {
            switch($action) {
                case 'block_user':
                    if ($status_column_exists) {
                        $sql = "UPDATE User SET status = 'blocked' WHERE id = ?";
                        $stmt = $conn->prepare($sql);
                        $stmt->bind_param("i", $id);
                        $stmt->execute();
                        $_SESSION['success'] = "🚫 User blocked successfully!";
                    } else {
                        $_SESSION['error'] = "User blocking feature requires database update. Run: ALTER TABLE User ADD COLUMN status ENUM('active', 'blocked') DEFAULT 'active';";
                    }
                    break;
                    
                case 'unblock_user':
                    if ($status_column_exists) {
                        $sql = "UPDATE User SET status = 'active' WHERE id = ?";
                        $stmt = $conn->prepare($sql);
                        $stmt->bind_param("i", $id);
                        $stmt->execute();
                        $_SESSION['success'] = "✅ User unblocked successfully!";
                    } else {
                        $_SESSION['error'] = "User unblocking feature requires database update.";
                    }
                    break;
                    
                case 'make_admin':
                    $sql = "UPDATE User SET role = 'admin' WHERE id = ?";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("i", $id);
                    $stmt->execute();
                    $_SESSION['success'] = "👑 User promoted to admin successfully!";
                    break;
                    
                case 'remove_admin':
                    $sql = "UPDATE User SET role = 'student' WHERE id = ?";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("i", $id);
                    $stmt->execute();
                    $_SESSION['success'] = "👤 Admin privileges removed successfully!";
                    break;
                    
                case 'delete_user':
                    // Delete user's items and claims first
                    $delete_items_sql = "DELETE FROM Item WHERE user_id = ?";
                    $delete_items_stmt = $conn->prepare($delete_items_sql);
                    $delete_items_stmt->bind_param("i", $id);
                    $delete_items_stmt->execute();
                    
                    $delete_claims_sql = "DELETE FROM Claim WHERE user_id = ?";
                    $delete_claims_stmt = $conn->prepare($delete_claims_sql);
                    $delete_claims_stmt->bind_param("i", $id);
                    $delete_claims_stmt->execute();
                    
                    // Then delete the user
                    $sql = "DELETE FROM User WHERE id = ?";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("i", $id);
                    $stmt->execute();
                    $_SESSION['success'] = "🗑️ User deleted successfully!";
                    break;
            }
            
            header('Location: admin_users.php');
            exit();
            
        } catch (Exception $e) {
            $_SESSION['error'] = "❌ Action failed: " . $e->getMessage();
            header('Location: admin_users.php');
            exit();
        }
    }
}

// Get all users
$users = [];
$sql = "SELECT * FROM User ORDER BY id DESC";
$result = $conn->query($sql);
if ($result && $result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $users[] = $row;
    }
}

// Get user statistics
$stats = [
    'total_users' => 0,
    'active_users' => 0,
    'blocked_users' => 0,
    'admin_users' => 0,
    'student_users' => 0
];

$sql = "SELECT COUNT(*) as count FROM User";
$result = $conn->query($sql);
if ($result) $stats['total_users'] = $result->fetch_assoc()['count'];

if ($status_column_exists) {
    $sql = "SELECT COUNT(*) as count FROM User WHERE status = 'active'";
    $result = $conn->query($sql);
    if ($result) $stats['active_users'] = $result->fetch_assoc()['count'];

    $sql = "SELECT COUNT(*) as count FROM User WHERE status = 'blocked'";
    $result = $conn->query($sql);
    if ($result) $stats['blocked_users'] = $result->fetch_assoc()['count'];
} else {
    // If status column doesn't exist, all users are considered active
    $stats['active_users'] = $stats['total_users'];
    $stats['blocked_users'] = 0;
}

$sql = "SELECT COUNT(*) as count FROM User WHERE role = 'admin'";
$result = $conn->query($sql);
if ($result) $stats['admin_users'] = $result->fetch_assoc()['count'];

$sql = "SELECT COUNT(*) as count FROM User WHERE role = 'student'";
$result = $conn->query($sql);
if ($result) $stats['student_users'] = $result->fetch_assoc()['count'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users - Admin Panel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --pastel-pink: #ffd6e7;
            --pastel-blue: #d6f0ff;
            --soft-pink: #ffb6d9;
            --soft-blue: #a8d8ff;
            --medium-pink: #ff85b3;
            --medium-blue: #5dade2;
            --dark-pink: #d81b60;
            --dark-blue: #1565c0;
            --light-gray: #f8f9fa;
        }
        
        body {
            background: linear-gradient(135deg, var(--pastel-pink) 0%, var(--pastel-blue) 100%);
            min-height: 100vh;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            color: #555;
        }
        
        .admin-container {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            margin-top: 2rem;
            margin-bottom: 2rem;
            border: 1px solid rgba(255, 182, 217, 0.3);
        }
        
        .stats-card {
            border: none;
            border-radius: 12px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
            transition: all 0.3s ease;
            background: linear-gradient(135deg, #ffffff, #f8f9fa);
            border-left: 4px solid var(--medium-pink);
        }
        
        .stats-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.1);
        }
        
        .table th {
            background: linear-gradient(135deg, var(--soft-pink), var(--soft-blue));
            color: var(--dark-blue);
            border: none;
            font-weight: 600;
            padding: 1rem;
            border-bottom: 2px solid var(--medium-pink);
        }
        
        .badge {
            font-weight: 500;
            padding: 0.4rem 0.6rem;
            border-radius: 6px;
        }
        
        .bg-primary {
            background-color: var(--medium-blue) !important;
        }
        
        .bg-secondary {
            background-color: #b0bec5 !important;
        }
        
        .bg-warning {
            background-color: #ffcc80 !important;
        }
        
        .bg-success {
            background-color: #a5d6a7 !important;
        }
        
        .bg-info {
            background-color: #80deea !important;
        }
        
        .bg-danger {
            background-color: #ef9a9a !important;
        }
        
        .btn {
            border-radius: 6px;
            font-weight: 500;
            font-size: 0.8rem;
        }
        
        .btn-primary {
            background-color: var(--medium-blue);
            border-color: var(--medium-blue);
        }
        
        .btn-primary:hover {
            background-color: var(--dark-blue);
            border-color: var(--dark-blue);
        }
        
        .btn-success {
            background-color: #81c784;
            border-color: #66bb6a;
        }
        
        .btn-success:hover {
            background-color: #66bb6a;
            border-color: #4caf50;
        }
        
        .btn-danger {
            background-color: var(--medium-pink);
            border-color: var(--medium-pink);
        }
        
        .btn-danger:hover {
            background-color: var(--dark-pink);
            border-color: var(--dark-pink);
        }
        
        .btn-warning {
            background-color: #ffb74d;
            border-color: #ffa726;
        }
        
        .btn-warning:hover {
            background-color: #ffa726;
            border-color: #ff9800;
        }
        
        .btn-outline-secondary {
            color: #757575;
            border-color: #bdbdbd;
        }
        
        .btn-outline-secondary:hover {
            background-color: #bdbdbd;
            border-color: #bdbdbd;
        }
        
        .btn-outline-danger {
            color: var(--dark-pink);
            border-color: var(--medium-pink);
        }
        
        .btn-outline-danger:hover {
            background-color: var(--medium-pink);
            border-color: var(--medium-pink);
            color: white;
        }
        
        .stats-number {
            font-size: 1.8rem;
            font-weight: 700;
            background: linear-gradient(135deg, var(--medium-pink), var(--medium-blue));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        
        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--medium-pink), var(--medium-blue));
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            font-size: 1rem;
        }
        
        .db-upgrade-card {
            border-left: 4px solid #ffcc80;
            background: linear-gradient(135deg, rgba(255, 255, 230, 0.9), rgba(255, 249, 196, 0.9));
            border: 1px solid rgba(255, 204, 128, 0.5);
        }
        
        .navbar {
            background: linear-gradient(135deg, var(--soft-pink), var(--soft-blue)) !important;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        }
        
        .navbar-brand {
            color: var(--dark-blue) !important;
            font-weight: 700;
        }
        
        .nav-link {
            color: var(--dark-blue) !important;
            font-weight: 500;
        }
        
        .nav-link.active {
            color: var(--dark-pink) !important;
            font-weight: 600;
        }
        
        .nav-link:hover {
            color: var(--medium-pink) !important;
        }
        
        .text-warning {
            color: var(--dark-pink) !important;
        }
        
        .alert-success {
            background-color: rgba(165, 214, 167, 0.9);
            border-color: #81c784;
            color: #2e7d32;
        }
        
        .alert-danger {
            background-color: rgba(239, 154, 154, 0.9);
            border-color: #e57373;
            color: #c62828;
        }
        
        .alert-info {
            background-color: rgba(128, 222, 234, 0.9);
            border-color: #4dd0e1;
            color: #006064;
        }
        
        h2 {
            color: var(--dark-blue);
        }
        
        .text-muted {
            color: #777 !important;
        }
        
        footer {
            background: linear-gradient(135deg, var(--soft-pink), var(--soft-blue));
            color: var(--dark-blue);
            font-weight: 500;
        }
        
        .card-header {
            background: linear-gradient(135deg, var(--soft-pink), var(--soft-blue)) !important;
            color: var(--dark-blue) !important;
            font-weight: 600;
        }
        
        .fa-users, .fa-user-check, .fa-crown, .fa-user-graduate, .fa-users-cog {
            color: var(--medium-blue);
        }
        
        .fa-tachometer-alt, .fa-boxes, .fa-tags, .fa-crown, .fa-sign-out-alt {
            color: var(--dark-blue);
        }
        
        .table-hover tbody tr:hover {
            background-color: rgba(255, 182, 217, 0.1);
        }
        
        .modal-header {
            background: linear-gradient(135deg, var(--pastel-pink), var(--pastel-blue));
            color: var(--dark-blue);
        }
        
        code {
            background: linear-gradient(135deg, #f8f9fa, #e9ecef);
            border: 1px solid var(--soft-pink);
        }
        
        .fa-database, .fa-wrench, .fa-sync, .fa-info-circle, .fa-external-link-alt {
            color: var(--medium-blue);
        }
        
        .fa-ban, .fa-check, .fa-trash, .fa-star, .fa-user, .fa-check-circle {
            color: inherit;
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container">
            <a class="navbar-brand fw-bold" href="index.php">
                <i class="fas fa-search me-2"></i>UEP Lost & Found
            </a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link mx-2" href="admin.php">
                    <i class="fas fa-tachometer-alt me-1"></i>Dashboard
                </a>
                <a class="nav-link mx-2 active" href="admin_users.php">
                    <i class="fas fa-users me-1"></i>Users
                </a>
                <a class="nav-link mx-2" href="admin_items.php">
                    <i class="fas fa-boxes me-1"></i>Items
                </a>
                <a class="nav-link mx-2" href="admin_categories.php">
                    <i class="fas fa-tags me-1"></i>Categories
                </a>
                <span class="nav-link mx-2 text-warning">
                    <i class="fas fa-crown me-1"></i><?php echo htmlspecialchars($_SESSION['username']); ?>
                </span>
                <a class="nav-link mx-2" href="logout.php">
                    <i class="fas fa-sign-out-alt me-1"></i>Logout
                </a>
            </div>
        </div>
    </nav>

    <div class="container">
        <div class="admin-container">
            <div class="p-4">
                <!-- Header -->
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h2 class="fw-bold">
                            <i class="fas fa-users-cog me-2"></i>User Management
                        </h2>
                        <p class="text-muted mb-0">Manage user accounts and permissions</p>
                    </div>
                    <div class="text-end">
                        <span class="badge bg-primary fs-6"><?php echo $stats['total_users']; ?> Users</span>
                    </div>
                </div>

                <!-- Success/Error Messages -->
                <?php if (isset($_SESSION['success'])): ?>
                    <div class="alert alert-success alert-dismissible fade show">
                        <i class="fas fa-check-circle me-2"></i><?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <?php if (isset($_SESSION['error'])): ?>
                    <div class="alert alert-danger alert-dismissible fade show">
                        <i class="fas fa-exclamation-triangle me-2"></i><?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <!-- Database Upgrade Notice -->
                <?php if (!$status_column_exists): ?>
                <div class="card db-upgrade-card mb-4">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <div class="flex-shrink-0">
                                <i class="fas fa-database fa-2x"></i>
                            </div>
                            <div class="flex-grow-1 ms-3">
                                <h6 class="card-title mb-1"><i class="fas fa-info-circle me-2"></i>Database Enhancement Available</h6>
                                <p class="card-text mb-2 small">Enable user blocking features by adding a status column to your database.</p>
                                <div class="d-flex gap-2">
                                    <button type="button" class="btn btn-warning btn-sm" data-bs-toggle="modal" data-bs-target="#dbModal">
                                        <i class="fas fa-wrench me-1"></i> Upgrade Database
                                    </button>
                                    <a href="admin_users.php?refresh=1" class="btn btn-outline-secondary btn-sm">
                                        <i class="fas fa-sync me-1"></i> Refresh
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <!-- User Statistics -->
                <div class="row mb-4">
                    <div class="col-md-3 mb-3">
                        <div class="card stats-card h-100">
                            <div class="card-body text-center p-3">
                                <i class="fas fa-users fa-lg mb-2"></i>
                                <div class="stats-number"><?php echo $stats['total_users']; ?></div>
                                <p class="text-muted small mb-0">Total Users</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="card stats-card h-100">
                            <div class="card-body text-center p-3">
                                <i class="fas fa-user-check fa-lg mb-2"></i>
                                <div class="stats-number"><?php echo $stats['active_users']; ?></div>
                                <p class="text-muted small mb-0">Active</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="card stats-card h-100">
                            <div class="card-body text-center p-3">
                                <i class="fas fa-crown fa-lg mb-2"></i>
                                <div class="stats-number"><?php echo $stats['admin_users']; ?></div>
                                <p class="text-muted small mb-0">Admins</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="card stats-card h-100">
                            <div class="card-body text-center p-3">
                                <i class="fas fa-user-graduate fa-lg mb-2"></i>
                                <div class="stats-number"><?php echo $stats['student_users']; ?></div>
                                <p class="text-muted small mb-0">Students</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Users Table -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-list me-2"></i>All Users</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>User</th>
                                        <th>Contact</th>
                                        <th>Role</th>
                                        <th>Status</th>
                                        <th>Registered</th>
                                        <th class="text-center">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (!empty($users)): ?>
                                        <?php foreach ($users as $user): 
                                            $role_badge = $user['role'] === 'admin' ? 'warning' : 'primary';
                                            $initial = strtoupper(substr($user['username'], 0, 1));
                                            
                                            // Handle status display
                                            if ($status_column_exists) {
                                                $status = $user['status'] ?? 'active';
                                                $status_badge = $status === 'blocked' ? 'danger' : 'success';
                                                $status_text = ucfirst($status);
                                                $status_icon = $status === 'active' ? 'fa-check-circle' : 'fa-ban';
                                            } else {
                                                $status_badge = 'success';
                                                $status_text = 'Active';
                                                $status_icon = 'fa-check-circle';
                                            }
                                        ?>
                                        <tr>
                                            <td>
                                                <div class="d-flex align-items-center">
                                                    <div class="user-avatar me-3">
                                                        <?php echo $initial; ?>
                                                    </div>
                                                    <div>
                                                        <strong><?php echo htmlspecialchars($user['username']); ?></strong>
                                                        <br><small class="text-muted">ID: #<?php echo $user['id']; ?></small>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <small class="text-muted"><?php echo htmlspecialchars($user['email']); ?></small>
                                            </td>
                                            <td>
                                                <span class="badge bg-<?php echo $role_badge; ?>">
                                                    <i class="fas fa-<?php echo $user['role'] === 'admin' ? 'crown' : 'user'; ?> me-1"></i>
                                                    <?php echo ucfirst($user['role']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <span class="badge bg-<?php echo $status_badge; ?>">
                                                    <i class="fas <?php echo $status_icon; ?> me-1"></i>
                                                    <?php echo $status_text; ?>
                                                </span>
                                            </td>
                                            <td>
                                                <small class="text-muted">
                                                    <?php echo date('M j, Y', strtotime($user['created_at'])); ?>
                                                </small>
                                            </td>
                                            <td>
                                                <div class="btn-group-vertical btn-group-sm">
                                                    <?php if ($user['role'] !== 'admin'): ?>
                                                        <?php if ($status_column_exists): ?>
                                                            <?php if ($status === 'active'): ?>
                                                                <a href="admin_users.php?action=block_user&id=<?php echo $user['id']; ?>" 
                                                                   class="btn btn-danger btn-sm mb-1"
                                                                   onclick="return confirm('Block this user? They will not be able to login.')">
                                                                    <i class="fas fa-ban me-1"></i>Block
                                                                </a>
                                                            <?php else: ?>
                                                                <a href="admin_users.php?action=unblock_user&id=<?php echo $user['id']; ?>" 
                                                                   class="btn btn-success btn-sm mb-1"
                                                                   onclick="return confirm('Unblock this user? They will be able to login again.')">
                                                                    <i class="fas fa-check me-1"></i>Unblock
                                                                </a>
                                                            <?php endif; ?>
                                                        <?php endif; ?>
                                                        
                                                        <a href="admin_users.php?action=make_admin&id=<?php echo $user['id']; ?>" 
                                                           class="btn btn-warning btn-sm <?php echo $status_column_exists ? 'mb-1' : ''; ?>"
                                                           onclick="return confirm('Make this user an admin? They will have full system access.')">
                                                            <i class="fas fa-crown me-1"></i>Make Admin
                                                        </a>
                                                    <?php else: ?>
                                                        <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                                            <a href="admin_users.php?action=remove_admin&id=<?php echo $user['id']; ?>" 
                                                               class="btn btn-secondary btn-sm mb-1"
                                                               onclick="return confirm('Remove admin privileges from this user?')">
                                                                <i class="fas fa-user me-1"></i>Remove Admin
                                                            </a>
                                                        <?php else: ?>
                                                            <span class="text-muted small"><i class="fas fa-star me-1"></i>Current User</span>
                                                        <?php endif; ?>
                                                    <?php endif; ?>
                                                    
                                                    <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                                        <a href="admin_users.php?action=delete_user&id=<?php echo $user['id']; ?>" 
                                                           class="btn btn-outline-danger btn-sm mt-1"
                                                           onclick="return confirm('⚠️ WARNING: This will permanently delete the user and all their items and claims! Continue?')">
                                                            <i class="fas fa-trash me-1"></i>Delete
                                                        </a>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="6" class="text-center py-4">
                                                <i class="fas fa-users fa-3x text-muted mb-3"></i>
                                                <p class="text-muted">No users found in the system.</p>
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Database Upgrade Modal -->
    <div class="modal fade" id="dbModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-database me-2"></i>Database Upgrade</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>To enable user blocking features, you need to add a <code>status</code> column to your User table.</p>
                    <div class="alert alert-info">
                        <h6><i class="fas fa-code me-2"></i>SQL Command:</h6>
                        <code class="d-block p-2 bg-light rounded">
                            ALTER TABLE User ADD COLUMN status ENUM('active', 'blocked') DEFAULT 'active';
                        </code>
                    </div>
                    <p class="small text-muted">
                        <i class="fas fa-info-circle me-1"></i>
                        Run this command in your MySQL database (phpMyAdmin or MySQL command line).
                    </p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <a href="https://localhost/phpmyadmin" target="_blank" class="btn btn-primary">
                        <i class="fas fa-external-link-alt me-1"></i>Open phpMyAdmin
                    </a>
                </div>
            </div>
        </div>
    </div>

    <footer class="text-center py-3 mt-3">
        <p class="mb-0 small">&copy; 2025 UEP Lost and Found Hub - User Management</p>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>