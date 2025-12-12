<?php
session_start();
require_once 'database.php';

// Check if user is admin
$is_admin = isset($_SESSION['role']) && $_SESSION['role'] === 'admin';

// Check database structure
$category_table_exists = false;
try {
    $table_check = $conn->query("SHOW TABLES LIKE 'Category'");
    if ($table_check && $table_check->num_rows > 0) {
        $category_table_exists = true;
    }
} catch (Exception $e) {
    error_log("Database check error: " . $e->getMessage());
}

// Get all categories with item counts
$categories = [];
if ($category_table_exists) {
    $sql = "SELECT c.*, COUNT(i.id) as item_count 
            FROM Category c 
            LEFT JOIN Item i ON c.id = i.category_id AND (i.status = 'approved' OR i.status = 'lost' OR i.status = 'found')
            GROUP BY c.id, c.name 
            ORDER BY item_count DESC, c.name ASC";
    $result = $conn->query($sql);
    if ($result && $result->num_rows > 0) {
        while($row = $result->fetch_assoc()) {
            $categories[] = $row;
        }
    }
}

// Get popular categories (top 6 by item count)
$popular_categories = [];
if ($category_table_exists) {
    $sql = "SELECT c.*, COUNT(i.id) as item_count 
            FROM Category c 
            LEFT JOIN Item i ON c.id = i.category_id AND (i.status = 'approved' OR i.status = 'lost' OR i.status = 'found')
            GROUP BY c.id, c.name 
            ORDER BY item_count DESC 
            LIMIT 6";
    $result = $conn->query($sql);
    if ($result && $result->num_rows > 0) {
        while($row = $result->fetch_assoc()) {
            $popular_categories[] = $row;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Categories - UEP Lost and Found Hub</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --pastel-pink: #ffd1dc;
            --pastel-blue: #a7c7e7;
            --soft-pink: #ffb3c6;
            --soft-blue: #89c2d9;
            --deep-pink: #ff8fab;
            --deep-blue: #5a7d9a;
            --light-pink: #ffe5ec;
            --light-blue: #e2f0ff;
            --success-pastel: #c1f0c1;
            --danger-pastel: #ffb3ba;
            --warning-pastel: #ffdfba;
            --info-pastel: #bae1ff;
            --secondary-pastel: #d1d1d1;
        }
        
        body {
            background: linear-gradient(135deg, var(--light-pink) 0%, var(--light-blue) 100%);
            min-height: 100vh;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .hero-section {
            background: linear-gradient(135deg, var(--soft-pink) 0%, var(--soft-blue) 100%);
            color: #5a5a5a;
            padding: 4rem 0;
            margin-bottom: 3rem;
            position: relative;
            overflow: hidden;
            box-shadow: 0 4px 30px rgba(255, 177, 193, 0.25);
        }
        
        .hero-section::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1000 100" fill="%23ffffff" opacity="0.3"><polygon points="1000,100 1000,0 0,100"/></svg>');
            background-size: cover;
        }
        
        .card {
            box-shadow: 0 8px 25px rgba(255, 177, 193, 0.15);
            border: 2px solid rgba(255, 255, 255, 0.5);
            border-radius: 20px;
            transition: all 0.3s ease;
            margin-bottom: 1.5rem;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-left: 4px solid transparent;
        }
        
        .card:hover {
            transform: translateY(-8px);
            box-shadow: 0 15px 35px rgba(255, 177, 193, 0.3);
            background: white;
        }
        
        .category-card {
            border-left-color: var(--pastel-blue);
            transition: all 0.4s ease;
        }
        
        .category-card:hover {
            border-left-color: var(--soft-pink);
            background: linear-gradient(135deg, #ffffff 0%, #fcf7ff 100%);
        }
        
        .popular-category-card {
            border-left-color: var(--warning-pastel);
            background: linear-gradient(135deg, #ffffff 0%, #fff9f5 100%);
        }
        
        .popular-category-card:hover {
            border-left-color: var(--deep-pink);
            transform: scale(1.02);
        }
        
        .category-icon {
            width: 60px;
            height: 60px;
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            margin-bottom: 1rem;
            transition: all 0.3s ease;
        }
        
        .category-card:hover .category-icon {
            transform: scale(1.1) rotate(5deg);
        }
        
        .category-badge {
            font-size: 0.8rem;
            padding: 0.4rem 0.8rem;
            border-radius: 20px;
            transition: all 0.3s ease;
            color: #5a5a5a;
            font-weight: 500;
        }
        
        .category-badge:hover {
            transform: scale(1.05);
        }
        
        .stats-card {
            border-radius: 15px;
            transition: all 0.3s ease;
            border-left: 4px solid transparent;
            background: rgba(255, 255, 255, 0.95);
            border: 2px solid rgba(255, 255, 255, 0.5);
        }
        
        .stats-card:hover {
            border-left-color: var(--soft-pink);
            background: white;
        }
        
        .nav-link {
            font-weight: 500;
            transition: all 0.3s ease;
            border-radius: 6px;
            margin: 0 0.2rem;
            color: rgba(255, 255, 255, 0.9) !important;
        }
        
        .nav-link:hover {
            color: white !important;
            background-color: rgba(255, 255, 255, 0.15);
            transform: translateY(-2px);
        }
        
        .navbar-dark.bg-dark {
            background: linear-gradient(135deg, var(--deep-blue), var(--deep-pink)) !important;
        }
        
        .footer-bg {
            background: linear-gradient(135deg, var(--deep-blue), var(--deep-pink)) !important;
        }
        
        .section-title {
            position: relative;
            padding-bottom: 1rem;
            margin-bottom: 2rem;
            color: #5a5a5a;
        }
        
        .section-title::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 60px;
            height: 3px;
            background: linear-gradient(135deg, var(--soft-pink), var(--soft-blue));
            border-radius: 2px;
        }
        
        .floating-icon {
            animation: float 3s ease-in-out infinite;
        }
        
        @keyframes float {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-10px); }
        }
        
        .category-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 1.5rem;
        }
        
        .search-box {
            border-radius: 50px;
            border: 2px solid var(--pastel-blue);
            padding: 1rem 1.5rem;
            transition: all 0.3s ease;
            background: rgba(255, 255, 255, 0.9);
        }
        
        .search-box:focus {
            border-color: var(--soft-pink);
            box-shadow: 0 0 0 0.2rem rgba(255, 177, 193, 0.25);
            background: white;
        }
        
        .btn-warning {
            background: linear-gradient(135deg, var(--warning-pastel), #ffcc99);
            border: 2px solid var(--warning-pastel);
            color: #5a5a5a;
            border-radius: 25px;
            padding: 0.75rem 1.5rem;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        
        .btn-warning:hover {
            background: linear-gradient(135deg, #ffcc99, var(--warning-pastel));
            border-color: #ffcc99;
            color: #5a5a5a;
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(255, 204, 153, 0.4);
        }
        
        .btn-primary {
            background: linear-gradient(135deg, var(--pastel-blue), #c1dfff);
            border: 2px solid var(--pastel-blue);
            color: #5a5a5a;
            border-radius: 15px;
            padding: 0.5rem 1.25rem;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        
        .btn-primary:hover {
            background: linear-gradient(135deg, #c1dfff, var(--pastel-blue));
            border-color: #c1dfff;
            color: #5a5a5a;
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(193, 223, 255, 0.4);
        }
        
        .btn-outline-primary {
            border: 2px solid var(--pastel-blue);
            color: var(--deep-blue);
            border-radius: 15px;
            padding: 0.4rem 1rem;
            transition: all 0.3s ease;
        }
        
        .btn-outline-primary:hover {
            background: var(--pastel-blue);
            border-color: var(--pastel-blue);
            color: #5a5a5a;
            transform: translateY(-2px);
        }
        
        .btn-outline-danger {
            border: 2px solid var(--danger-pastel);
            color: var(--deep-pink);
            border-radius: 15px;
            padding: 0.4rem 1rem;
            transition: all 0.3s ease;
        }
        
        .btn-outline-danger:hover {
            background: var(--danger-pastel);
            border-color: var(--danger-pastel);
            color: #5a5a5a;
            transform: translateY(-2px);
        }
        
        .btn-outline-success {
            border: 2px solid var(--success-pastel);
            color: #5a8d5a;
            border-radius: 15px;
            padding: 0.4rem 1rem;
            transition: all 0.3s ease;
        }
        
        .btn-outline-success:hover {
            background: var(--success-pastel);
            border-color: var(--success-pastel);
            color: #5a5a5a;
            transform: translateY(-2px);
        }
        
        .btn-outline-warning {
            border: 2px solid var(--warning-pastel);
            color: #cc8c33;
            border-radius: 15px;
            padding: 0.4rem 1rem;
            transition: all 0.3s ease;
        }
        
        .btn-outline-warning:hover {
            background: var(--warning-pastel);
            border-color: var(--warning-pastel);
            color: #5a5a5a;
            transform: translateY(-2px);
        }
        
        .admin-badge {
            background: linear-gradient(135deg, var(--deep-pink), var(--deep-blue));
            color: white;
            font-size: 0.7rem;
            padding: 0.2rem 0.5rem;
            border-radius: 15px;
        }
        
        .empty-state {
            padding: 4rem 2rem;
            text-align: center;
            background: linear-gradient(135deg, #ffffff 0%, #fcf7ff 100%);
            border-radius: 20px;
            border: 2px dashed var(--pastel-blue);
        }
        
        .gradient-text {
            background: linear-gradient(135deg, var(--soft-pink), var(--soft-blue));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        .pulse-animation {
            animation: pulse 2s infinite;
        }
        
        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.02); }
            100% { transform: scale(1); }
        }
        
        .text-warning {
            color: #ffcc00 !important;
        }
        
        .text-muted {
            color: #777 !important;
        }
        
        .bg-light {
            background: linear-gradient(135deg, var(--pastel-pink), var(--pastel-blue)) !important;
            border: 2px solid rgba(255, 255, 255, 0.5);
        }
        
        .bg-primary {
            background: linear-gradient(135deg, var(--pastel-blue), #c1dfff) !important;
            color: #5a5a5a !important;
        }
        
        .bg-success {
            background: linear-gradient(135deg, var(--success-pastel), #a8e6a8) !important;
            color: #5a5a5a !important;
        }
        
        .bg-warning {
            background: linear-gradient(135deg, var(--warning-pastel), #ffcc99) !important;
            color: #5a5a5a !important;
        }
        
        .bg-danger {
            background: linear-gradient(135deg, var(--danger-pastel), #ffa8b1) !important;
            color: #5a5a5a !important;
        }
        
        .bg-info {
            background: linear-gradient(135deg, var(--info-pastel), #99d6ff) !important;
            color: #5a5a5a !important;
        }
        
        .bg-secondary {
            background: linear-gradient(135deg, var(--secondary-pastel), #e0e0e0) !important;
            color: #5a5a5a !important;
        }
        
        .container {
            max-width: 1400px;
        }
        
        .nav-brand {
            font-weight: 700;
            color: white !important;
        }
        
        .nav-brand:hover {
            color: #ffcc00 !important;
        }
        
        .dropdown-menu {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.5);
            box-shadow: 0 8px 25px rgba(255, 177, 193, 0.15);
        }
        
        .dropdown-item:hover {
            background: var(--pastel-pink);
            color: #5a5a5a;
        }
        
        .dropdown-item.active {
            background: linear-gradient(135deg, var(--pastel-pink), var(--pastel-blue));
            color: #5a5a5a;
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark sticky-top">
        <div class="container">
            <a class="navbar-brand fw-bold d-flex align-items-center nav-brand" href="index.php">
                <i class="fas fa-search-location me-2 fa-beat" style="--fa-beat-scale: 1.1;"></i>
                <span>UEP Lost & Found Hub</span>
            </a>
            
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="index.php">
                            <i class="fas fa-home me-1"></i>Home
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="lost_items.php">
                            <i class="fas fa-exclamation-circle me-1"></i>Lost Items
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="found_items.php">
                            <i class="fas fa-hand-holding-heart me-1"></i>Found Items
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="statistics.php">
                            <i class="fas fa-chart-bar me-1"></i>Statistics
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="categories.php">
                            <i class="fas fa-tags me-1"></i>Categories
                        </a>
                    </li>
                </ul>
                
                <ul class="navbar-nav">
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <?php if ($is_admin): ?>
                            <li class="nav-item dropdown">
                                <a class="nav-link dropdown-toggle" href="#" id="adminDropdown" role="button" data-bs-toggle="dropdown">
                                    <i class="fas fa-crown me-1"></i>Admin Panel
                                </a>
                                <ul class="dropdown-menu">
                                    <li><a class="dropdown-item" href="admin.php"><i class="fas fa-tachometer-alt me-2"></i>Dashboard</a></li>
                                    <li><a class="dropdown-item" href="admin_users.php"><i class="fas fa-users me-2"></i>Manage Users</a></li>
                                    <li><a class="dropdown-item" href="admin_items.php"><i class="fas fa-boxes me-2"></i>Manage Items</a></li>
                                    <li><a class="dropdown-item" href="admin_categories.php"><i class="fas fa-tags me-2"></i>Manage Categories</a></li>
                                </ul>
                            </li>
                        <?php endif; ?>
                        
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle text-warning" href="#" id="userDropdown" role="button" data-bs-toggle="dropdown">
                                <i class="fas fa-user me-1"></i>
                                <?php echo htmlspecialchars($_SESSION['username']); ?>
                                <?php if ($is_admin): ?>
                                    <span class="admin-badge ms-1">ADMIN</span>
                                <?php endif; ?>
                            </a>
                            <ul class="dropdown-menu">
                                <li><a class="dropdown-item" href="profile.php"><i class="fas fa-user-circle me-2"></i>My Profile</a></li>
                                <li><a class="dropdown-item" href="my_items.php"><i class="fas fa-list me-2"></i>My Items</a></li>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item" href="logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
                            </ul>
                        </li>
                    <?php else: ?>
                        <li class="nav-item">
                            <a class="nav-link" href="login.php">
                                <i class="fas fa-sign-in-alt me-1"></i>Login
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="register.php">
                                <i class="fas fa-user-plus me-1"></i>Register
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <div class="hero-section">
        <div class="container text-center position-relative">
            <div class="floating-icon">
                <i class="fas fa-tags fa-4x mb-4 opacity-75" style="color: var(--deep-blue);"></i>
            </div>
            <h1 class="display-4 fw-bold mb-3">Item Categories</h1>
            <p class="lead fs-4 mb-4">Browse items by category to find what you're looking for</p>
            
            <!-- Search Bar -->
            <div class="row justify-content-center mt-4">
                <div class="col-lg-8 col-md-10">
                    <form action="search.php" method="GET" class="position-relative">
                        <div class="input-group">
                            <input type="text" class="form-control search-box" name="q" placeholder="Search for categories or items...">
                            <button class="btn btn-warning search-btn" type="submit">
                                <i class="fas fa-search me-2"></i> Search
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Content -->
    <div class="container">
        <!-- Quick Stats -->
        <div class="row mb-5">
            <div class="col-md-3 col-6 mb-3">
                <div class="card text-center stats-card">
                    <div class="card-body">
                        <h3 class="fw-bold gradient-text"><?php echo count($categories); ?></h3>
                        <p class="text-muted mb-0">Total Categories</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3 col-6 mb-3">
                <div class="card text-center stats-card">
                    <div class="card-body">
                        <h3 class="fw-bold gradient-text"><?php
                            $sql = "SELECT COUNT(DISTINCT i.id) as count FROM Item i WHERE i.status = 'approved' OR i.status = 'lost' OR i.status = 'found'";
                            $result = $conn->query($sql);
                            echo $result ? $result->fetch_assoc()['count'] : 0;
                        ?></h3>
                        <p class="text-muted mb-0">Total Items</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3 col-6 mb-3">
                <div class="card text-center stats-card">
                    <div class="card-body">
                        <h3 class="fw-bold gradient-text"><?php
                            $sql = "SELECT COUNT(*) as count FROM Item WHERE status = 'claimed'";
                            $result = $conn->query($sql);
                            echo $result ? $result->fetch_assoc()['count'] : 0;
                        ?></h3>
                        <p class="text-muted mb-0">Items Returned</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3 col-6 mb-3">
                <div class="card text-center stats-card">
                    <div class="card-body">
                        <h3 class="fw-bold gradient-text"><?php
                            $sql = "SELECT COUNT(*) as count FROM User";
                            $result = $conn->query($sql);
                            echo $result ? $result->fetch_assoc()['count'] : 0;
                        ?></h3>
                        <p class="text-muted mb-0">Community Members</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Popular Categories -->
        <?php if (!empty($popular_categories)): ?>
        <div class="row mb-5">
            <div class="col-12">
                <h2 class="section-title">🔥 Popular Categories</h2>
                <p class="text-muted mb-4">Most active categories with the highest number of items</p>
                
                <div class="category-grid">
                    <?php foreach ($popular_categories as $index => $category): 
                        $colors = ['primary', 'success', 'warning', 'danger', 'info', 'secondary'];
                        $color = $colors[$index % count($colors)];
                    ?>
                    <div class="card popular-category-card pulse-animation">
                        <div class="card-body text-center p-4">
                            <div class="category-icon bg-<?php echo $color; ?>">
                                <i class="fas fa-<?php echo getCategoryIcon($category['name']); ?>"></i>
                            </div>
                            <h5 class="card-title fw-bold mb-2"><?php echo htmlspecialchars($category['name']); ?></h5>
                            <p class="text-muted mb-3"><?php echo htmlspecialchars($category['description'] ?? 'Various items in this category'); ?></p>
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="badge bg-<?php echo $color; ?> category-badge">
                                    <i class="fas fa-box me-1"></i><?php echo $category['item_count']; ?> items
                                </span>
                                <a href="category.php?cat=<?php echo urlencode($category['name']); ?>" class="btn btn-sm btn-outline-<?php echo $color; ?>">
                                    Browse <i class="fas fa-arrow-right ms-1"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- All Categories -->
        <div class="row">
            <div class="col-12">
                <h2 class="section-title">📁 All Categories</h2>
                <p class="text-muted mb-4">Browse through all available categories</p>
                
                <?php if (!empty($categories)): ?>
                    <div class="category-grid">
                        <?php foreach ($categories as $category): ?>
                        <div class="card category-card">
                            <div class="card-body p-4">
                                <div class="d-flex align-items-start mb-3">
                                    <div class="category-icon bg-primary me-3">
                                        <i class="fas fa-<?php echo getCategoryIcon($category['name']); ?>"></i>
                                    </div>
                                    <div class="flex-grow-1">
                                        <h5 class="card-title fw-bold mb-1"><?php echo htmlspecialchars($category['name']); ?></h5>
                                        <p class="text-muted small mb-2"><?php echo htmlspecialchars($category['description'] ?? 'Various items in this category'); ?></p>
                                    </div>
                                </div>
                                <div class="d-flex justify-content-between align-items-center">
                                    <span class="badge bg-primary category-badge">
                                        <i class="fas fa-box me-1"></i><?php echo $category['item_count']; ?> items
                                    </span>
                                    <div>
                                        <a href="category.php?cat=<?php echo urlencode($category['name']); ?>" class="btn btn-sm btn-outline-primary me-2">
                                            <i class="fas fa-eye me-1"></i>View
                                        </a>
                                        <?php if ($is_admin): ?>
                                            <a href="admin_categories.php?edit=<?php echo $category['id']; ?>" class="btn btn-sm btn-outline-warning">
                                                <i class="fas fa-edit me-1"></i>Edit
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-tags fa-4x text-muted mb-3"></i>
                        <h4 class="text-muted">No Categories Available</h4>
                        <p class="text-muted mb-4">There are no categories in the system yet.</p>
                        <?php if ($is_admin): ?>
                            <a href="admin_categories.php" class="btn btn-primary">
                                <i class="fas fa-plus me-2"></i>Add First Category
                            </a>
                        <?php else: ?>
                            <p class="text-muted">Please check back later or contact an administrator.</p>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Category Tips -->
        <div class="row mt-5">
            <div class="col-12">
                <div class="card bg-light border-0">
                    <div class="card-body p-4">
                        <div class="row align-items-center">
                            <div class="col-md-8">
                                <h5 class="fw-bold mb-2">💡 Can't Find What You're Looking For?</h5>
                                <p class="text-muted mb-0">Try browsing through all items or use the search function to find specific items.</p>
                            </div>
                            <div class="col-md-4 text-md-end">
                                <a href="lost_items.php" class="btn btn-outline-danger me-2">
                                    <i class="fas fa-exclamation-circle me-1"></i>Lost Items
                                </a>
                                <a href="found_items.php" class="btn btn-outline-success">
                                    <i class="fas fa-hand-holding-heart me-1"></i>Found Items
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="footer-bg text-white mt-5 py-5">
        <div class="container">
            <div class="row">
                <div class="col-md-4 mb-4">
                    <h5 class="fw-bold mb-3">
                        <i class="fas fa-search-location me-2"></i>UEP Lost & Found Hub
                    </h5>
                    <p class="text-muted">Helping reunite lost items with their owners since 2024. Together, we make our campus community stronger.</p>
                </div>
                <div class="col-md-2 mb-4">
                    <h6 class="fw-bold">Quick Links</h6>
                    <ul class="list-unstyled">
                        <li><a href="index.php" class="text-muted text-decoration-none">Home</a></li>
                        <li><a href="lost_items.php" class="text-muted text-decoration-none">Lost Items</a></li>
                        <li><a href="found_items.php" class="text-muted text-decoration-none">Found Items</a></li>
                        <li><a href="categories.php" class="text-muted text-decoration-none">Categories</a></li>
                    </ul>
                </div>
                <div class="col-md-3 mb-4">
                    <h6 class="fw-bold">Get Help</h6>
                    <ul class="list-unstyled">
                        <li><a href="faq.php" class="text-muted text-decoration-none">FAQ</a></li>
                        <li><a href="contact.php" class="text-muted text-decoration-none">Contact Us</a></li>
                        <li><a href="guidelines.php" class="text-muted text-decoration-none">Guidelines</a></li>
                        <li><a href="privacy.php" class="text-muted text-decoration-none">Privacy Policy</a></li>
                    </ul>
                </div>
                <div class="col-md-3 mb-4">
                    <h6 class="fw-bold">Connect With Us</h6>
                    <div class="d-flex gap-3 mt-3">
                        <a href="#" class="text-white"><i class="fab fa-facebook fa-lg"></i></a>
                        <a href="#" class="text-white"><i class="fab fa-twitter fa-lg"></i></a>
                        <a href="#" class="text-white"><i class="fab fa-instagram fa-lg"></i></a>
                        <a href="#" class="text-white"><i class="fab fa-linkedin fa-lg"></i></a>
                    </div>
                </div>
            </div>
            <hr class="my-4" style="background-color: rgba(255,255,255,0.2);">
            <div class="text-center">
                <p class="text-muted mb-0">&copy; 2025 UEP Lost and Found Hub. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Enhanced animations
        document.addEventListener('DOMContentLoaded', function() {
            // Add loading animation to cards
            const cards = document.querySelectorAll('.card');
            cards.forEach((card, index) => {
                card.style.opacity = '0';
                card.style.transform = 'translateY(20px)';
                
                setTimeout(() => {
                    card.style.transition = 'all 0.5s ease';
                    card.style.opacity = '1';
                    card.style.transform = 'translateY(0)';
                }, index * 100);
            });
            
            // Add search functionality
            const searchBox = document.querySelector('.search-box');
            if (searchBox) {
                searchBox.addEventListener('input', function(e) {
                    const searchTerm = e.target.value.toLowerCase();
                    const categoryCards = document.querySelectorAll('.category-card');
                    
                    categoryCards.forEach(card => {
                        const categoryName = card.querySelector('.card-title').textContent.toLowerCase();
                        if (categoryName.includes(searchTerm)) {
                            card.style.display = 'block';
                        } else {
                            card.style.display = 'none';
                        }
                    });
                });
            }
            
            // Add hover effects to buttons
            document.querySelectorAll('.btn').forEach(button => {
                button.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-2px)';
                    this.style.transition = 'all 0.3s ease';
                });
                
                button.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateY(0)';
                });
            });
        });
    </script>
</body>
</html>

<?php
// Helper function to get appropriate icons for categories
function getCategoryIcon($categoryName) {
    $icons = [
        'electronics' => 'laptop',
        'books' => 'book',
        'clothing' => 'tshirt',
        'accessories' => 'glasses',
        'bags' => 'briefcase',
        'keys' => 'key',
        'id cards' => 'id-card',
        'documents' => 'file-alt',
        'jewelry' => 'gem',
        'wallets' => 'wallet',
        'umbrellas' => 'umbrella',
        'water bottles' => 'wine-bottle',
        'sports equipment' => 'basketball-ball',
        'musical instruments' => 'music',
        'other' => 'box'
    ];
    
    $lowerName = strtolower($categoryName);
    foreach ($icons as $key => $icon) {
        if (strpos($lowerName, $key) !== false) {
            return $icon;
        }
    }
    
    return 'box'; // Default icon
}
?>