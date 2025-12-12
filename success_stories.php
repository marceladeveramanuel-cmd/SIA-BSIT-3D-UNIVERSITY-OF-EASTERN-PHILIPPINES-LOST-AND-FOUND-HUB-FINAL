<?php
session_start();
require_once 'database.php';

// Check if user is admin
$is_admin = isset($_SESSION['role']) && $_SESSION['role'] === 'admin';

// Check if Category table exists and handle gracefully
$category_table_exists = false;
$table_check = $conn->query("SHOW TABLES LIKE 'Category'");
if ($table_check && $table_check->num_rows > 0) {
    $category_table_exists = true;
}

// Get all claimed items (success stories)
$sql = "SELECT i.*, u.username, u.email 
        FROM Item i 
        JOIN User u ON i.user_id = u.id 
        WHERE i.status = 'claimed' 
        ORDER BY i.updated_at DESC";
$result = $conn->query($sql);
$success_stories = [];
if ($result) {
    $success_stories = $result->fetch_all(MYSQLI_ASSOC);
}

// Get statistics for the header
$total_claimed = count($success_stories);
$sql_total = "SELECT COUNT(*) as count FROM Item WHERE status = 'claimed'";
$result_total = $conn->query($sql_total);
$total_claimed_all = $result_total ? $result_total->fetch_assoc()['count'] : 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Success Stories - UEP Lost and Found Hub</title>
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
        }
        
        .card:hover {
            transform: translateY(-8px);
            box-shadow: 0 15px 35px rgba(255, 177, 193, 0.3);
            background: white;
        }
        
        .success-story-card {
            border-left: 4px solid var(--success-pastel);
            background: linear-gradient(135deg, #ffffff 0%, #f8fff8 100%);
        }
        
        .success-story-card:hover {
            border-left-color: var(--deep-pink);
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
        
        .stats-card {
            border-radius: 15px;
            transition: all 0.3s ease;
            background: rgba(255, 255, 255, 0.9);
            border: 1px solid rgba(255, 255, 255, 0.5);
        }
        
        .stats-card:hover {
            background: white;
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(255, 177, 193, 0.2);
        }
        
        .category-badge {
            transition: all 0.3s ease;
        }
        
        .category-badge:hover {
            transform: scale(1.05);
        }
        
        .admin-badge {
            background: linear-gradient(135deg, var(--deep-pink), var(--deep-blue));
            color: white;
            font-size: 0.7rem;
            padding: 0.2rem 0.5rem;
            border-radius: 15px;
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
        
        .success-badge {
            background: linear-gradient(135deg, var(--success-pastel), #a8e6a8);
            color: #5a5a5a;
            font-size: 0.8rem;
            padding: 0.3rem 0.8rem;
            border-radius: 20px;
            border: 2px solid rgba(255, 255, 255, 0.5);
            font-weight: 500;
        }
        
        .story-image {
            height: 200px;
            object-fit: cover;
            border-radius: 15px;
            border: 2px solid rgba(255, 255, 255, 0.5);
        }
        
        .celebration-icon {
            animation: celebrate 2s ease-in-out infinite;
        }
        
        @keyframes celebrate {
            0%, 100% { transform: scale(1) rotate(0deg); }
            25% { transform: scale(1.1) rotate(-5deg); }
            50% { transform: scale(1.2) rotate(5deg); }
            75% { transform: scale(1.1) rotate(-5deg); }
        }
        
        .text-warning {
            color: #ffcc00 !important;
        }
        
        .text-muted {
            color: #777 !important;
        }
        
        .card-header {
            background: linear-gradient(135deg, var(--soft-pink), var(--soft-blue));
            color: #5a5a5a;
            border-radius: 20px 20px 0 0 !important;
            border-bottom: 2px solid rgba(255, 255, 255, 0.5);
        }
        
        .bg-primary {
            background: linear-gradient(135deg, var(--pastel-blue), #c1dfff) !important;
            color: #5a5a5a !important;
        }
        
        .bg-success {
            background: linear-gradient(135deg, var(--success-pastel), #a8e6a8) !important;
            color: #5a5a5a !important;
        }
        
        .bg-danger {
            background: linear-gradient(135deg, var(--danger-pastel), #ffa8b1) !important;
            color: #5a5a5a !important;
        }
        
        .bg-warning {
            background: linear-gradient(135deg, var(--warning-pastel), #ffcc99) !important;
            color: #5a5a5a !important;
        }
        
        .bg-info {
            background: linear-gradient(135deg, var(--info-pastel), #99d6ff) !important;
            color: #5a5a5a !important;
        }
        
        .btn-success {
            background: linear-gradient(135deg, var(--success-pastel), #a8e6a8);
            border: 2px solid var(--success-pastel);
            color: #5a5a5a;
            border-radius: 15px;
            padding: 0.75rem 1.5rem;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        
        .btn-success:hover {
            background: linear-gradient(135deg, #a8e6a8, var(--success-pastel));
            border-color: #a8e6a8;
            color: #5a5a5a;
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(168, 230, 168, 0.4);
        }
        
        .btn-danger {
            background: linear-gradient(135deg, var(--danger-pastel), #ffa8b1);
            border: 2px solid var(--danger-pastel);
            color: #5a5a5a;
            border-radius: 15px;
            padding: 0.75rem 1.5rem;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        
        .btn-danger:hover {
            background: linear-gradient(135deg, #ffa8b1, var(--danger-pastel));
            border-color: #ffa8b1;
            color: #5a5a5a;
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(255, 168, 177, 0.4);
        }
        
        .border-start {
            border-left-width: 4px !important;
        }
        
        .border-success {
            border-left-color: var(--success-pastel) !important;
        }
        
        .border-warning {
            border-left-color: var(--warning-pastel) !important;
        }
        
        .border-danger {
            border-left-color: var(--danger-pastel) !important;
        }
        
        .border-info {
            border-left-color: var(--info-pastel) !important;
        }
        
        .progress-bar {
            background: linear-gradient(135deg, var(--success-pastel), #a8e6a8);
        }
        
        .progress {
            height: 6px;
            background-color: rgba(255, 255, 255, 0.5);
        }
        
        .rounded-circle {
            background: linear-gradient(135deg, var(--pastel-blue), var(--pastel-pink));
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
        
        .container {
            max-width: 1400px;
        }
        
        .text-success {
            color: #5a8d5a !important;
        }
        
        .text-primary {
            color: var(--deep-blue) !important;
        }
        
        .text-danger {
            color: var(--deep-pink) !important;
        }
        
        .text-warning {
            color: #cc8c33 !important;
        }
        
        .text-info {
            color: #5a8d9a !important;
        }
        
        .display-4 {
            color: #5a5a5a;
            text-shadow: 2px 2px 4px rgba(255, 255, 255, 0.5);
        }
        
        .lead {
            color: #666;
        }
        
        .fa-trophy {
            color: var(--deep-blue);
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
                        <a class="nav-link active" href="success_stories.php">
                            <i class="fas fa-trophy me-1"></i>Success Stories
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
                                    <li><hr class="dropdown-divider"></li>
                                    <li><a class="dropdown-item" href="admin_reports.php"><i class="fas fa-chart-pie me-2"></i>Reports & Analytics</a></li>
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
                <i class="fas fa-trophy fa-4x mb-4 opacity-75 celebration-icon"></i>
            </div>
            <h1 class="display-4 fw-bold mb-3">Success Stories</h1>
            <p class="lead fs-4 mb-4">Celebrating happy reunions and recovered items</p>
            
            <div class="row justify-content-center mt-4">
                <div class="col-md-3 col-6">
                    <div class="text-center">
                        <h4 class="fw-bold"><?php echo $total_claimed_all; ?></h4>
                        <small>Total Reunions</small>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="text-center">
                        <h4 class="fw-bold"><?php echo count($success_stories); ?></h4>
                        <small>Stories Displayed</small>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="text-center">
                        <h4 class="fw-bold">100%</h4>
                        <small>Success Rate</small>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="text-center">
                        <h4 class="fw-bold"><?php echo date('Y'); ?></h4>
                        <small>Current Year</small>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Content -->
    <div class="container">
        <div class="row">
            <div class="col-lg-8">
                <h2 class="section-title">Our Success Stories</h2>
                <p class="text-muted mb-4">These heartwarming stories showcase how our community comes together to reunite lost items with their rightful owners.</p>
                
                <?php if (count($success_stories) > 0): ?>
                    <div class="row">
                        <?php foreach ($success_stories as $story): ?>
                            <div class="col-md-6 mb-4">
                                <div class="card h-100 success-story-card">
                                    <div class="card-body">
                                        <div class="d-flex justify-content-between align-items-start mb-3">
                                            <span class="success-badge">
                                                <i class="fas fa-check-circle me-1"></i>Reunited
                                            </span>
                                            <small class="text-muted">
                                                <i class="fas fa-calendar me-1"></i>
                                                <?php echo date('M j, Y', strtotime($story['updated_at'])); ?>
                                            </small>
                                        </div>
                                        
                                        <?php if ($story['image']): ?>
                                            <img src="uploads/<?php echo htmlspecialchars($story['image']); ?>" 
                                                 class="story-image w-100 mb-3" 
                                                 alt="<?php echo htmlspecialchars($story['title']); ?>"
                                                 onerror="this.src='https://via.placeholder.com/400x200/f8f4ff/ffb3c6?text=Item+Reunited'">
                                        <?php else: ?>
                                            <div class="story-image w-100 mb-3 bg-light d-flex align-items-center justify-content-center rounded" 
                                                 style="background: linear-gradient(135deg, var(--pastel-pink), var(--pastel-blue));">
                                                <i class="fas fa-gift fa-3x" style="color: var(--deep-blue);"></i>
                                            </div>
                                        <?php endif; ?>
                                        
                                        <h5 class="card-title text-success"><?php echo htmlspecialchars($story['title']); ?></h5>
                                        <p class="card-text text-muted"><?php echo htmlspecialchars($story['description']); ?></p>
                                        
                                        <div class="mt-4 pt-3 border-top">
                                            <div class="row">
                                                <div class="col-6">
                                                    <small class="text-muted">
                                                        <i class="fas fa-user me-1"></i>
                                                        <?php echo htmlspecialchars($story['username']); ?>
                                                    </small>
                                                </div>
                                                <div class="col-6 text-end">
                                                    <small class="text-muted">
                                                        <i class="fas fa-map-marker-alt me-1"></i>
                                                        <?php echo htmlspecialchars($story['location'] ?? 'UEP Campus'); ?>
                                                    </small>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="text-center py-5">
                        <div class="floating-icon">
                            <i class="fas fa-star fa-4x text-muted mb-4"></i>
                        </div>
                        <h4 class="text-muted mb-3">No Success Stories Yet</h4>
                        <p class="text-muted mb-4">Be the first to create a success story by reporting and claiming items!</p>
                        <div class="d-flex justify-content-center gap-3">
                            <a href="report_lost.php" class="btn btn-danger">
                                <i class="fas fa-exclamation-circle me-2"></i>Report Lost Item
                            </a>
                            <a href="report_found.php" class="btn btn-success">
                                <i class="fas fa-hand-holding-heart me-2"></i>Report Found Item
                            </a>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
            
            <!-- Sidebar -->
            <div class="col-lg-4">
                <!-- Quick Statistics -->
                <div class="card mb-4">
                    <div class="card-header bg-success">
                        <h5 class="mb-0"><i class="fas fa-chart-pie me-2"></i>Recovery Statistics</h5>
                    </div>
                    <div class="card-body">
                        <?php
                        // Get additional statistics
                        $sql_lost = "SELECT COUNT(*) as count FROM Item WHERE status = 'lost'";
                        $result_lost = $conn->query($sql_lost);
                        $lost_count = $result_lost ? $result_lost->fetch_assoc()['count'] : 0;
                        
                        $sql_found = "SELECT COUNT(*) as count FROM Item WHERE status = 'found'";
                        $result_found = $conn->query($sql_found);
                        $found_count = $result_found ? $result_found->fetch_assoc()['count'] : 0;
                        
                        $sql_claimed = "SELECT COUNT(*) as count FROM Item WHERE status = 'claimed'";
                        $result_claimed = $conn->query($sql_claimed);
                        $claimed_count = $result_claimed ? $result_claimed->fetch_assoc()['count'] : 0;
                        
                        $total_items = $lost_count + $found_count + $claimed_count;
                        $recovery_rate = $total_items > 0 ? round(($claimed_count / $total_items) * 100, 1) : 0;
                        ?>
                        
                        <div class="stats-card p-3 mb-3 border-start border-success">
                            <div class="d-flex justify-content-between align-items-center">
                                <span><i class="fas fa-trophy text-success me-2"></i>Successful Reunions</span>
                                <span class="fw-bold text-success"><?php echo $claimed_count; ?></span>
                            </div>
                            <div class="progress mt-2">
                                <div class="progress-bar" style="width: <?php echo $recovery_rate; ?>%"></div>
                            </div>
                        </div>
                        
                        <div class="stats-card p-3 mb-3 border-start border-warning">
                            <div class="d-flex justify-content-between align-items-center">
                                <span><i class="fas fa-exclamation-circle text-warning me-2"></i>Awaiting Owners</span>
                                <span class="fw-bold text-warning"><?php echo $found_count; ?></span>
                            </div>
                        </div>
                        
                        <div class="stats-card p-3 mb-3 border-start border-danger">
                            <div class="d-flex justify-content-between align-items-center">
                                <span><i class="fas fa-search text-danger me-2"></i>Still Missing</span>
                                <span class="fw-bold text-danger"><?php echo $lost_count; ?></span>
                            </div>
                        </div>
                        
                        <div class="stats-card p-3 border-start border-info">
                            <div class="d-flex justify-content-between align-items-center">
                                <span><i class="fas fa-chart-line text-info me-2"></i>Recovery Rate</span>
                                <span class="fw-bold text-info"><?php echo $recovery_rate; ?>%</span>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- How It Works -->
                <div class="card mb-4">
                    <div class="card-header bg-primary">
                        <h5 class="mb-0"><i class="fas fa-info-circle me-2"></i>How It Works</h5>
                    </div>
                    <div class="card-body">
                        <div class="d-flex align-items-start mb-3">
                            <div class="rounded-circle p-2 me-3">
                                <i class="fas fa-1 fa-xs"></i>
                            </div>
                            <div>
                                <h6 class="mb-1">Report Item</h6>
                                <p class="small text-muted mb-0">Report lost or found items with details and photos</p>
                            </div>
                        </div>
                        
                        <div class="d-flex align-items-start mb-3">
                            <div class="rounded-circle p-2 me-3">
                                <i class="fas fa-2 fa-xs"></i>
                            </div>
                            <div>
                                <h6 class="mb-1">Community Help</h6>
                                <p class="small text-muted mb-0">Our community helps identify and match items</p>
                            </div>
                        </div>
                        
                        <div class="d-flex align-items-start mb-3">
                            <div class="rounded-circle p-2 me-3">
                                <i class="fas fa-3 fa-xs"></i>
                            </div>
                            <div>
                                <h6 class="mb-1">Verification</h6>
                                <p class="small text-muted mb-0">Owners verify item details and provide proof</p>
                            </div>
                        </div>
                        
                        <div class="d-flex align-items-start">
                            <div class="rounded-circle p-2 me-3" style="background: linear-gradient(135deg, var(--success-pastel), #a8e6a8);">
                                <i class="fas fa-4 fa-xs"></i>
                            </div>
                            <div>
                                <h6 class="mb-1">Happy Reunion</h6>
                                <p class="small text-muted mb-0">Items are returned and marked as success stories</p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Recent Success -->
                <div class="card">
                    <div class="card-header bg-success">
                        <h5 class="mb-0"><i class="fas fa-award me-2"></i>Latest Reunions</h5>
                    </div>
                    <div class="card-body">
                        <?php
                        $sql_recent = "SELECT i.*, u.username FROM Item i 
                                      JOIN User u ON i.user_id = u.id 
                                      WHERE i.status = 'claimed' 
                                      ORDER BY i.updated_at DESC 
                                      LIMIT 3";
                        $result_recent = $conn->query($sql_recent);
                        
                        if ($result_recent && $result_recent->num_rows > 0) {
                            while($row = $result_recent->fetch_assoc()) {
                                echo '<div class="d-flex align-items-start mb-3 pb-3 border-bottom">
                                    <i class="fas fa-check-circle text-success mt-1 me-3"></i>
                                    <div class="flex-grow-1">
                                        <h6 class="mb-1 fw-bold">' . htmlspecialchars($row['title']) . '</h6>
                                        <p class="small text-muted mb-1">' . htmlspecialchars(substr($row['description'], 0, 60)) . '...</p>
                                        <div class="d-flex justify-content-between align-items-center">
                                            <small class="text-muted">
                                                <i class="fas fa-user me-1"></i>' . htmlspecialchars($row['username']) . '
                                            </small>
                                            <small class="text-muted">
                                                ' . date('M j', strtotime($row['updated_at'])) . '
                                            </small>
                                        </div>
                                    </div>
                                </div>';
                            }
                        } else {
                            echo '<p class="text-muted text-center py-3"><i class="fas fa-inbox me-2"></i>No recent reunions</p>';
                        }
                        ?>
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
                        <li><a href="success_stories.php" class="text-muted text-decoration-none">Success Stories</a></li>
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
        // Enhanced animations and interactions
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
            
            // Add hover effects to success story cards
            const storyCards = document.querySelectorAll('.success-story-card');
            storyCards.forEach(card => {
                card.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-8px) scale(1.02)';
                });
                
                card.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateY(0) scale(1)';
                });
            });
            
            // Add click animation to buttons
            const buttons = document.querySelectorAll('.btn');
            buttons.forEach(button => {
                button.addEventListener('click', function(e) {
                    const btn = e.currentTarget;
                    btn.style.transform = 'scale(0.95)';
                    setTimeout(() => {
                        btn.style.transform = 'scale(1)';
                    }, 150);
                });
            });
            
            // Animate statistics numbers
            const statNumbers = document.querySelectorAll('.fw-bold');
            statNumbers.forEach(stat => {
                if (!isNaN(stat.textContent) && stat.textContent !== '100%') {
                    const target = parseInt(stat.textContent);
                    let current = 0;
                    const increment = target / 50;
                    const timer = setInterval(() => {
                        current += increment;
                        if (current >= target) {
                            stat.textContent = target;
                            clearInterval(timer);
                        } else {
                            stat.textContent = Math.floor(current);
                        }
                    }, 30);
                }
            });
            
            // Add hover effects to stats cards
            const statsCards = document.querySelectorAll('.stats-card');
            statsCards.forEach(card => {
                card.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-3px)';
                    this.style.transition = 'all 0.3s ease';
                });
                
                card.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateY(0)';
                });
            });
        });
    </script>
</body>
</html>