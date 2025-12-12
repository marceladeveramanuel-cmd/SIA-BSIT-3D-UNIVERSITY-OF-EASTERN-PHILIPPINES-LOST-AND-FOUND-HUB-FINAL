<?php
session_start();
require_once 'database.php';

// Admin authentication
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: index.php');
    exit();
}

// Handle category actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_category'])) {
        $name = trim($_POST['name']);
        $description = trim($_POST['description']);
        
        if (!empty($name)) {
            try {
                $sql = "INSERT INTO Category (name, description) VALUES (?, ?)";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("ss", $name, $description);
                $stmt->execute();
                $_SESSION['success'] = "✅ Category added successfully!";
            } catch (Exception $e) {
                if (strpos($e->getMessage(), 'Duplicate entry') !== false) {
                    $_SESSION['error'] = "❌ Category '$name' already exists!";
                } else {
                    $_SESSION['error'] = "❌ Failed to add category: " . $e->getMessage();
                }
            }
        } else {
            $_SESSION['error'] = "❌ Category name is required!";
        }
    }
    
    elseif (isset($_POST['edit_category'])) {
        $id = intval($_POST['category_id']);
        $name = trim($_POST['name']);
        $description = trim($_POST['description']);
        
        if (!empty($name) && $id > 0) {
            try {
                $sql = "UPDATE Category SET name = ?, description = ? WHERE id = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("ssi", $name, $description, $id);
                $stmt->execute();
                $_SESSION['success'] = "✅ Category updated successfully!";
            } catch (Exception $e) {
                $_SESSION['error'] = "❌ Failed to update category: " . $e->getMessage();
            }
        }
    }
    
    header('Location: admin_categories.php');
    exit();
}

// Handle delete action
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['action']) && $_GET['action'] === 'delete_category') {
    $id = isset($_GET['id']) ? intval($_GET['id']) : 0;
    
    if ($id > 0) {
        try {
            // Check if category is being used
            $check_sql = "SELECT COUNT(*) as count FROM Item WHERE category_id = ?";
            $check_stmt = $conn->prepare($check_sql);
            $check_stmt->bind_param("i", $id);
            $check_stmt->execute();
            $check_result = $check_stmt->get_result();
            $item_count = $check_result->fetch_assoc()['count'];
            
            if ($item_count > 0) {
                $_SESSION['error'] = "❌ Cannot delete category! It is being used by $item_count item(s).";
            } else {
                $sql = "DELETE FROM Category WHERE id = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("i", $id);
                $stmt->execute();
                $_SESSION['success'] = "🗑️ Category deleted successfully!";
            }
        } catch (Exception $e) {
            $_SESSION['error'] = "❌ Failed to delete category: " . $e->getMessage();
        }
        
        header('Location: admin_categories.php');
        exit();
    }
}

// Get all categories with item counts
$categories = [];
$sql = "SELECT c.*, COUNT(i.id) as item_count 
        FROM Category c 
        LEFT JOIN Item i ON c.id = i.category_id 
        GROUP BY c.id 
        ORDER BY c.name ASC";
$result = $conn->query($sql);
if ($result && $result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $categories[] = $row;
    }
}

// Get edit category data if requested
$edit_category = null;
if (isset($_GET['edit'])) {
    $edit_id = intval($_GET['edit']);
    $sql = "SELECT * FROM Category WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $edit_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows > 0) {
        $edit_category = $result->fetch_assoc();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Categories - Admin Panel</title>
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
        
        .category-card {
            border: none;
            border-radius: 10px;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.05);
            transition: all 0.3s ease;
            background: linear-gradient(135deg, #ffffff, #f8f9fa);
            border-left: 4px solid var(--medium-blue);
        }
        
        .category-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }
        
        .badge {
            font-weight: 500;
            padding: 0.4rem 0.6rem;
            border-radius: 6px;
        }
        
        .bg-primary {
            background-color: var(--medium-blue) !important;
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
        
        .btn-primary {
            background-color: var(--medium-blue);
            border-color: var(--medium-blue);
        }
        
        .btn-primary:hover {
            background-color: var(--dark-blue);
            border-color: var(--dark-blue);
        }
        
        .btn-warning {
            background-color: var(--medium-pink);
            border-color: var(--medium-pink);
            color: white;
        }
        
        .btn-warning:hover {
            background-color: var(--dark-pink);
            border-color: var(--dark-pink);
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
        
        .form-card {
            background: linear-gradient(135deg, var(--pastel-pink), var(--pastel-blue));
            border-radius: 10px;
            padding: 1.5rem;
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
        
        .card-title {
            color: var(--dark-blue);
        }
        
        .form-control:focus {
            border-color: var(--medium-blue);
            box-shadow: 0 0 0 0.25rem rgba(93, 173, 226, 0.25);
        }
        
        .fa-tags, .fa-boxes, .fa-chart-line, .fa-star {
            color: var(--medium-blue);
        }
        
        .fa-edit, .fa-plus, .fa-save {
            color: var(--medium-pink);
        }
        
        .fa-tachometer-alt, .fa-users, .fa-crown, .fa-sign-out-alt {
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
                <a class="nav-link mx-2" href="admin_items.php">
                    <i class="fas fa-boxes me-1"></i>Items
                </a>
                <a class="nav-link mx-2 active" href="admin_categories.php">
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
                            <i class="fas fa-tags me-2"></i>Category Management
                        </h2>
                        <p class="text-muted mb-0">Manage item categories and organization</p>
                    </div>
                    <div class="text-end">
                        <span class="badge bg-primary fs-6"><?php echo count($categories); ?> Categories</span>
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

                <!-- Category Statistics -->
                <?php
                $total_items = 0;
                $most_used_category = ['name' => 'None', 'count' => 0];
                $least_used_category = ['name' => 'None', 'count' => PHP_INT_MAX];
                
                foreach ($categories as $category) {
                    $total_items += $category['item_count'];
                    if ($category['item_count'] > $most_used_category['count']) {
                        $most_used_category = ['name' => $category['name'], 'count' => $category['item_count']];
                    }
                    if ($category['item_count'] < $least_used_category['count']) {
                        $least_used_category = ['name' => $category['name'], 'count' => $category['item_count']];
                    }
                }
                $avg_items = count($categories) > 0 ? round($total_items / count($categories), 1) : 0;
                ?>
                
                <div class="row mb-4">
                    <div class="col-md-3 col-6 mb-3">
                        <div class="card stats-card h-100">
                            <div class="card-body text-center p-3">
                                <i class="fas fa-tags fa-lg mb-2"></i>
                                <div class="stats-number"><?php echo count($categories); ?></div>
                                <p class="text-muted small mb-0">Total Categories</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 col-6 mb-3">
                        <div class="card stats-card h-100">
                            <div class="card-body text-center p-3">
                                <i class="fas fa-boxes fa-lg mb-2"></i>
                                <div class="stats-number"><?php echo $total_items; ?></div>
                                <p class="text-muted small mb-0">Total Items</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 col-6 mb-3">
                        <div class="card stats-card h-100">
                            <div class="card-body text-center p-3">
                                <i class="fas fa-chart-line fa-lg mb-2"></i>
                                <div class="stats-number"><?php echo $avg_items; ?></div>
                                <p class="text-muted small mb-0">Avg per Category</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 col-6 mb-3">
                        <div class="card stats-card h-100">
                            <div class="card-body text-center p-3">
                                <i class="fas fa-star fa-lg mb-2"></i>
                                <div class="stats-number"><?php echo $most_used_category['count']; ?></div>
                                <p class="text-muted small mb-0">Most Used</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Add/Edit Category Form -->
                <div class="card form-card mb-4">
                    <div class="card-body">
                        <h5 class="card-title">
                            <i class="fas fa-<?php echo $edit_category ? 'edit' : 'plus'; ?> me-2"></i>
                            <?php echo $edit_category ? 'Edit Category' : 'Add New Category'; ?>
                        </h5>
                        <form method="POST">
                            <div class="row g-3">
                                <div class="col-md-5">
                                    <label class="form-label">Category Name *</label>
                                    <input type="text" class="form-control" name="name" 
                                           value="<?php echo $edit_category ? htmlspecialchars($edit_category['name']) : ''; ?>" 
                                           placeholder="Enter category name" required>
                                </div>
                                <div class="col-md-5">
                                    <label class="form-label">Description</label>
                                    <input type="text" class="form-control" name="description" 
                                           value="<?php echo $edit_category ? htmlspecialchars($edit_category['description'] ?? '') : ''; ?>" 
                                           placeholder="Enter category description">
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label">&nbsp;</label>
                                    <div>
                                        <?php if ($edit_category): ?>
                                            <input type="hidden" name="category_id" value="<?php echo $edit_category['id']; ?>">
                                            <button type="submit" name="edit_category" class="btn btn-warning w-100">
                                                <i class="fas fa-save me-1"></i> Update
                                            </button>
                                            <a href="admin_categories.php" class="btn btn-outline-secondary w-100 mt-2">
                                                <i class="fas fa-times me-1"></i> Cancel
                                            </a>
                                        <?php else: ?>
                                            <button type="submit" name="add_category" class="btn btn-primary w-100">
                                                <i class="fas fa-plus me-1"></i> Add Category
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Categories Grid -->
                <div class="row">
                    <?php if (!empty($categories)): ?>
                        <?php foreach ($categories as $category): ?>
                        <div class="col-md-4 mb-3">
                            <div class="card category-card h-100">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                        <h5 class="card-title"><?php echo htmlspecialchars($category['name']); ?></h5>
                                        <span class="badge bg-primary"><?php echo $category['item_count']; ?> items</span>
                                    </div>
                                    <?php if (!empty($category['description'])): ?>
                                        <p class="card-text text-muted small"><?php echo htmlspecialchars($category['description']); ?></p>
                                    <?php else: ?>
                                        <p class="card-text text-muted small"><em>No description</em></p>
                                    <?php endif; ?>
                                    <div class="mt-3">
                                        <small class="text-muted">
                                            Created: <?php echo date('M j, Y', strtotime($category['created_at'])); ?>
                                        </small>
                                    </div>
                                    <div class="mt-3">
                                        <a href="admin_categories.php?edit=<?php echo $category['id']; ?>" 
                                           class="btn btn-warning btn-sm">
                                            <i class="fas fa-edit me-1"></i> Edit
                                        </a>
                                        <a href="admin_categories.php?action=delete_category&id=<?php echo $category['id']; ?>" 
                                           class="btn btn-outline-danger btn-sm"
                                           onclick="return confirm('Delete this category? This action cannot be undone.')">
                                            <i class="fas fa-trash me-1"></i> Delete
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="col-12">
                            <div class="text-center py-5">
                                <i class="fas fa-tags fa-4x text-muted mb-3"></i>
                                <h5 class="text-muted">No Categories Found</h5>
                                <p class="text-muted">Start by adding your first category using the form above.</p>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <footer class="text-center py-3 mt-3">
        <p class="mb-0 small">&copy; 2025 UEP Lost and Found Hub - Category Management</p>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>