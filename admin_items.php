<?php
session_start();
require_once 'database.php';

// Admin authentication
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: index.php');
    exit();
}

// Handle item actions
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['action'])) {
    $action = $_GET['action'];
    $id = isset($_GET['id']) ? intval($_GET['id']) : 0;
    
    if ($id > 0) {
        try {
            switch($action) {
                case 'approve_item':
                    $get_sql = "SELECT * FROM Item WHERE id = ?";
                    $get_stmt = $conn->prepare($get_sql);
                    $get_stmt->bind_param("i", $id);
                    $get_stmt->execute();
                    $item_result = $get_stmt->get_result();
                    
                    if ($item_row = $item_result->fetch_assoc()) {
                        $description = strtolower($item_row['description']);
                        $title = strtolower($item_row['title']);
                        $new_status = (strpos($description, 'lost') !== false || strpos($title, 'lost') !== false) ? 'lost' : 'found';
                        
                        $sql = "UPDATE Item SET status = ? WHERE id = ?";
                        $stmt = $conn->prepare($sql);
                        $stmt->bind_param("si", $new_status, $id);
                        $stmt->execute();
                        $_SESSION['success'] = "✅ Item approved as '$new_status'!";
                    }
                    break;
                    
                case 'reject_item':
                    $sql = "UPDATE Item SET status = 'rejected' WHERE id = ?";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("i", $id);
                    $stmt->execute();
                    $_SESSION['success'] = "❌ Item rejected!";
                    break;
                    
                case 'delete_item':
                    // Delete claims first
                    $delete_claims_sql = "DELETE FROM Claim WHERE item_id = ?";
                    $delete_claims_stmt = $conn->prepare($delete_claims_sql);
                    $delete_claims_stmt->bind_param("i", $id);
                    $delete_claims_stmt->execute();
                    
                    // Then delete the item
                    $sql = "DELETE FROM Item WHERE id = ?";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("i", $id);
                    $stmt->execute();
                    $_SESSION['success'] = "🗑️ Item deleted!";
                    break;
                    
                case 'mark_claimed':
                    $sql = "UPDATE Item SET status = 'claimed' WHERE id = ?";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("i", $id);
                    $stmt->execute();
                    $_SESSION['success'] = "🎉 Item marked as claimed!";
                    break;
            }
            
            header('Location: admin_items.php');
            exit();
            
        } catch (Exception $e) {
            $_SESSION['error'] = "❌ Action failed: " . $e->getMessage();
            header('Location: admin_items.php');
            exit();
        }
    }
}

// Get filter parameters
$status_filter = $_GET['status'] ?? 'all';
$category_filter = $_GET['category'] ?? 'all';

// Build query with filters
$sql = "SELECT i.*, u.username, c.name as category_name 
        FROM Item i 
        JOIN User u ON i.user_id = u.id 
        LEFT JOIN Category c ON i.category_id = c.id 
        WHERE 1=1";

$params = [];
$types = '';

if ($status_filter !== 'all') {
    $sql .= " AND i.status = ?";
    $params[] = $status_filter;
    $types .= 's';
}

if ($category_filter !== 'all') {
    $sql .= " AND c.name = ?";
    $params[] = $category_filter;
    $types .= 's';
}

$sql .= " ORDER BY i.created_at DESC";

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

$items = [];
if ($result && $result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $items[] = $row;
    }
}

// Get statistics
$stats = [
    'total' => 0,
    'pending' => 0,
    'lost' => 0,
    'found' => 0,
    'claimed' => 0,
    'rejected' => 0
];

$sql = "SELECT COUNT(*) as count FROM Item";
$result = $conn->query($sql);
if ($result) $stats['total'] = $result->fetch_assoc()['count'];

$sql = "SELECT COUNT(*) as count FROM Item WHERE status = 'pending'";
$result = $conn->query($sql);
if ($result) $stats['pending'] = $result->fetch_assoc()['count'];

$sql = "SELECT COUNT(*) as count FROM Item WHERE status = 'lost'";
$result = $conn->query($sql);
if ($result) $stats['lost'] = $result->fetch_assoc()['count'];

$sql = "SELECT COUNT(*) as count FROM Item WHERE status = 'found'";
$result = $conn->query($sql);
if ($result) $stats['found'] = $result->fetch_assoc()['count'];

$sql = "SELECT COUNT(*) as count FROM Item WHERE status = 'claimed'";
$result = $conn->query($sql);
if ($result) $stats['claimed'] = $result->fetch_assoc()['count'];

$sql = "SELECT COUNT(*) as count FROM Item WHERE status = 'rejected'";
$result = $conn->query($sql);
if ($result) $stats['rejected'] = $result->fetch_assoc()['count'];

// Get categories for filter
$categories = [];
$cat_sql = "SELECT DISTINCT name FROM Category ORDER BY name";
$cat_result = $conn->query($cat_sql);
if ($cat_result && $cat_result->num_rows > 0) {
    while($row = $cat_result->fetch_assoc()) {
        $categories[] = $row['name'];
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Items - Admin Panel</title>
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
        
        .item-image {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: 8px;
            border: 2px solid #e9ecef;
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
        
        .btn-info {
            background-color: var(--medium-blue);
            border-color: var(--medium-blue);
        }
        
        .btn-info:hover {
            background-color: var(--dark-blue);
            border-color: var(--dark-blue);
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
        
        .filter-card {
            background: linear-gradient(135deg, var(--pastel-pink), var(--pastel-blue));
            border-radius: 10px;
            padding: 1rem;
            border: 1px solid rgba(168, 216, 255, 0.5);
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
        
        .card-title {
            color: var(--dark-blue);
        }
        
        .form-control:focus, .form-select:focus {
            border-color: var(--medium-blue);
            box-shadow: 0 0 0 0.25rem rgba(93, 173, 226, 0.25);
        }
        
        .fa-boxes, .fa-clock, .fa-exclamation-circle, .fa-hand-holding-heart, .fa-trophy, .fa-times-circle {
            color: var(--medium-blue);
        }
        
        .fa-tachometer-alt, .fa-users, .fa-crown, .fa-sign-out-alt, .fa-tags {
            color: var(--dark-blue);
        }
        
        .status-pending { 
            background: #ffcc80; 
            color: #e65100;
        }
        .status-lost { 
            background: #ef9a9a; 
            color: #c62828;
        }
        .status-found { 
            background: #a5d6a7; 
            color: #2e7d32;
        }
        .status-claimed { 
            background: #80deea; 
            color: #006064;
        }
        .status-rejected { 
            background: #b0bec5; 
            color: #37474f;
        }
        
        .table-hover tbody tr:hover {
            background-color: rgba(255, 182, 217, 0.1);
        }
        
        .table th {
            color: var(--dark-blue);
            border-bottom: 2px solid var(--soft-pink);
        }
        
        .fa-filter, .fa-times, .fa-eye, .fa-check, .fa-trash {
            color: var(--dark-blue);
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
                <a class="nav-link mx-2" href="admin_users.php">
                    <i class="fas fa-users me-1"></i>Users
                </a>
                <a class="nav-link mx-2 active" href="admin_items.php">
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
                            <i class="fas fa-boxes me-2"></i>Item Management
                        </h2>
                        <p class="text-muted mb-0">Manage all lost and found items</p>
                    </div>
                    <div class="text-end">
                        <span class="badge bg-primary fs-6"><?php echo $stats['total']; ?> Items</span>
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

                <!-- Item Statistics -->
                <div class="row mb-4">
                    <div class="col-md-2 col-6 mb-3">
                        <div class="card stats-card h-100">
                            <div class="card-body text-center p-3">
                                <i class="fas fa-boxes fa-lg mb-2"></i>
                                <div class="stats-number"><?php echo $stats['total']; ?></div>
                                <p class="text-muted small mb-0">Total</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-2 col-6 mb-3">
                        <div class="card stats-card h-100">
                            <div class="card-body text-center p-3">
                                <i class="fas fa-clock fa-lg mb-2"></i>
                                <div class="stats-number"><?php echo $stats['pending']; ?></div>
                                <p class="text-muted small mb-0">Pending</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-2 col-6 mb-3">
                        <div class="card stats-card h-100">
                            <div class="card-body text-center p-3">
                                <i class="fas fa-exclamation-circle fa-lg mb-2"></i>
                                <div class="stats-number"><?php echo $stats['lost']; ?></div>
                                <p class="text-muted small mb-0">Lost</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-2 col-6 mb-3">
                        <div class="card stats-card h-100">
                            <div class="card-body text-center p-3">
                                <i class="fas fa-hand-holding-heart fa-lg mb-2"></i>
                                <div class="stats-number"><?php echo $stats['found']; ?></div>
                                <p class="text-muted small mb-0">Found</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-2 col-6 mb-3">
                        <div class="card stats-card h-100">
                            <div class="card-body text-center p-3">
                                <i class="fas fa-trophy fa-lg mb-2"></i>
                                <div class="stats-number"><?php echo $stats['claimed']; ?></div>
                                <p class="text-muted small mb-0">Claimed</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-2 col-6 mb-3">
                        <div class="card stats-card h-100">
                            <div class="card-body text-center p-3">
                                <i class="fas fa-times-circle fa-lg mb-2"></i>
                                <div class="stats-number"><?php echo $stats['rejected']; ?></div>
                                <p class="text-muted small mb-0">Rejected</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Filters -->
                <div class="card filter-card mb-4">
                    <div class="card-body">
                        <form method="GET" class="row g-3 align-items-center">
                            <div class="col-md-4">
                                <label class="form-label">Status:</label>
                                <select name="status" class="form-select">
                                    <option value="all" <?php echo $status_filter === 'all' ? 'selected' : ''; ?>>All Status</option>
                                    <option value="pending" <?php echo $status_filter === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                    <option value="lost" <?php echo $status_filter === 'lost' ? 'selected' : ''; ?>>Lost</option>
                                    <option value="found" <?php echo $status_filter === 'found' ? 'selected' : ''; ?>>Found</option>
                                    <option value="claimed" <?php echo $status_filter === 'claimed' ? 'selected' : ''; ?>>Claimed</option>
                                    <option value="rejected" <?php echo $status_filter === 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Category:</label>
                                <select name="category" class="form-select">
                                    <option value="all" <?php echo $category_filter === 'all' ? 'selected' : ''; ?>>All Categories</option>
                                    <?php foreach ($categories as $category): ?>
                                        <option value="<?php echo htmlspecialchars($category); ?>" <?php echo $category_filter === $category ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($category); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">&nbsp;</label>
                                <div>
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-filter me-1"></i> Apply Filters
                                    </button>
                                    <a href="admin_items.php" class="btn btn-outline-secondary">
                                        <i class="fas fa-times me-1"></i> Clear
                                    </a>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Items Table -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-list me-2"></i>Items List</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Item</th>
                                        <th>Category</th>
                                        <th>Reporter</th>
                                        <th>Status</th>
                                        <th>Date</th>
                                        <th class="text-center">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (!empty($items)): ?>
                                        <?php foreach ($items as $item): 
                                            $status_class = "status-{$item['status']}";
                                        ?>
                                        <tr>
                                            <td>
                                                <div class="d-flex align-items-center">
                                                    <img src="<?php echo $item['image'] ? 'uploads/' . htmlspecialchars($item['image']) : 'https://via.placeholder.com/60x60/ffb6d9/a8d8ff?text=📷'; ?>" 
                                                         class="item-image me-3" 
                                                         alt="<?php echo htmlspecialchars($item['title']); ?>">
                                                    <div>
                                                        <strong class="d-block"><?php echo htmlspecialchars($item['title']); ?></strong>
                                                        <small class="text-muted"><?php echo htmlspecialchars(substr($item['description'], 0, 50)); ?>...</small>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="badge bg-secondary"><?php echo htmlspecialchars($item['category_name'] ?? 'Uncategorized'); ?></span>
                                            </td>
                                            <td><?php echo htmlspecialchars($item['username']); ?></td>
                                            <td>
                                                <span class="badge <?php echo $status_class; ?>">
                                                    <?php echo ucfirst($item['status']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <small class="text-muted">
                                                    <?php echo date('M j, Y', strtotime($item['created_at'])); ?>
                                                </small>
                                            </td>
                                            <td>
                                                <div class="btn-group-vertical btn-group-sm">
                                                    <a href="item_details.php?id=<?php echo $item['id']; ?>" 
                                                       class="btn btn-info btn-sm mb-1" target="_blank">
                                                        <i class="fas fa-eye me-1"></i>View
                                                    </a>
                                                    <?php if ($item['status'] === 'pending'): ?>
                                                        <a href="admin_items.php?action=approve_item&id=<?php echo $item['id']; ?>" 
                                                           class="btn btn-success btn-sm mb-1"
                                                           onclick="return confirm('Approve this item?')">
                                                            <i class="fas fa-check me-1"></i>Approve
                                                        </a>
                                                        <a href="admin_items.php?action=reject_item&id=<?php echo $item['id']; ?>" 
                                                           class="btn btn-danger btn-sm"
                                                           onclick="return confirm('Reject this item?')">
                                                            <i class="fas fa-times me-1"></i>Reject
                                                        </a>
                                                    <?php elseif ($item['status'] === 'lost' || $item['status'] === 'found'): ?>
                                                        <a href="admin_items.php?action=mark_claimed&id=<?php echo $item['id']; ?>" 
                                                           class="btn btn-info btn-sm mb-1"
                                                           onclick="return confirm('Mark this item as claimed?')">
                                                            <i class="fas fa-trophy me-1"></i>Mark Claimed
                                                        </a>
                                                    <?php endif; ?>
                                                    <a href="admin_items.php?action=delete_item&id=<?php echo $item['id']; ?>" 
                                                       class="btn btn-outline-danger btn-sm mt-1"
                                                       onclick="return confirm('Delete this item permanently?')">
                                                        <i class="fas fa-trash me-1"></i>Delete
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="6" class="text-center py-4">
                                                <i class="fas fa-box-open fa-3x text-muted mb-3"></i>
                                                <p class="text-muted">No items found matching your criteria.</p>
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

    <footer class="text-center py-3 mt-3">
        <p class="mb-0 small">&copy; 2025 UEP Lost and Found Hub - Item Management</p>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>