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
            --primary: #2c3e50;
            --secondary: #34495e;
            --accent: #3498db;
            --success: #27ae60;
            --warning: #f39c12;
            --danger: #e74c3c;
            --info: #17a2b8;
        }
        
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .admin-container {
            background: rgba(255, 255, 255, 0.98);
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
            margin-top: 2rem;
            margin-bottom: 2rem;
        }
        
        .stats-card {
            border: none;
            border-radius: 12px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
            border-left: 4px solid var(--accent);
        }
        
        .stats-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.15);
        }
        
        .table th {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            border: none;
            font-weight: 600;
            padding: 1rem;
        }
        
        .badge {
            font-weight: 500;
            padding: 0.4rem 0.6rem;
            border-radius: 6px;
        }
        
        .btn {
            border-radius: 6px;
            font-weight: 500;
            font-size: 0.8rem;
        }
        
        .stats-number {
            font-size: 1.8rem;
            font-weight: 700;
            background: linear-gradient(135deg, var(--primary), var(--accent));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        
        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--accent), var(--primary));
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            font-size: 1rem;
        }
        
        .db-upgrade-card {
            border-left: 4px solid var(--warning);
            background: #fff9e6;
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark" style="background: linear-gradient(135deg, var(--primary), var(--secondary));">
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
                        <h2 class="fw-bold" style="color: var(--primary);">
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
                                <i class="fas fa-database fa-2x text-warning"></i>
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
                                <i class="fas fa-users fa-lg text-primary mb-2"></i>
                                <div class="stats-number"><?php echo $stats['total_users']; ?></div>
                                <p class="text-muted small mb-0">Total Users</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="card stats-card h-100">
                            <div class="card-body text-center p-3">
                                <i class="fas fa-user-check fa-lg text-success mb-2"></i>
                                <div class="stats-number"><?php echo $stats['active_users']; ?></div>
                                <p class="text-muted small mb-0">Active</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="card stats-card h-100">
                            <div class="card-body text-center p-3">
                                <i class="fas fa-crown fa-lg text-warning mb-2"></i>
                                <div class="stats-number"><?php echo $stats['admin_users']; ?></div>
                                <p class="text-muted small mb-0">Admins</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="card stats-card h-100">
                            <div class="card-body text-center p-3">
                                <i class="fas fa-user-graduate fa-lg text-info mb-2"></i>
                                <div class="stats-number"><?php echo $stats['student_users']; ?></div>
                                <p class="text-muted small mb-0">Students</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Users Table -->
                <div class="card">
                    <div class="card-header text-white" style="background: linear-gradient(135deg, var(--info), #138496);">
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

    <footer class="text-center text-white py-3 mt-3">
        <p class="mb-0 small">&copy; 2024 UEP Lost and Found Hub - User Management</p>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>