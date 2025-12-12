<?php
session_start();
require_once 'database.php';
require_once 'notification_functions.php';

// Check if user is admin
$is_admin = isset($_SESSION['role']) && $_SESSION['role'] === 'admin';

// Check if Category table exists and handle gracefully
$category_table_exists = false;
$table_check = $conn->query("SHOW TABLES LIKE 'Category'");
if ($table_check && $table_check->num_rows > 0) {
    $category_table_exists = true;
}

// Get unread notification count for logged-in users
$unread_count = 0;
if (isset($_SESSION['user_id'])) {
    $user_id = $_SESSION['user_id'];
    $unread_count = getUnreadNotificationCount($user_id);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>UEP Lost and Found Hub</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --pastel-pink: #ffd6e7;
            --pastel-blue: #d6eaff;
            --pastel-lavender: #e6d6ff;
            --pastel-mint: #d6ffe7;
            --pastel-peach: #ffe8d6;
            --soft-pink: #ffcce6;
            --soft-blue: #b3d9ff;
            --light-pink: #fff0f5;
            --light-blue: #f0f8ff;
            --dark-text: #5a5a5a;
            --accent-pink: #ff6b9d;
            --accent-blue: #4a90e2;
            --accent-purple: #9d6bff;
            --success-green: #51cf66;
            --warning-yellow: #ffc107;
            --danger-red: #ff6b6b;
            --info-teal: #17a2b8;
            --dark-bg: #2c3e50;
        }
        
        body {
            background: var(--light-pink);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .hero-section {
            background: linear-gradient(135deg, var(--accent-pink) 0%, var(--accent-blue) 100%);
            color: white;
            padding: 5rem 0;
            margin-bottom: 3rem;
            position: relative;
            overflow: hidden;
        }
        
        .hero-section::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1000 100" fill="%23ffffff" opacity="0.1"><polygon points="1000,100 1000,0 0,100"/></svg>');
            background-size: cover;
        }
        
        .uep-logo-background {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            opacity: 0.08;
            z-index: 0;
            pointer-events: none;
            max-width: 500px;
            width: 60%;
            height: auto;
            filter: brightness(1) invert(0);
            animation: gentlePulse 8s ease-in-out infinite;
        }
        
        .hero-content {
            position: relative;
            z-index: 1;
        }
        
        .card {
            box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.1);
            border: none;
            border-radius: 12px;
            transition: all 0.3s ease;
            margin-bottom: 1.5rem;
            background: white;
        }
        
        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 1rem 2rem rgba(0, 0, 0, 0.15);
        }
        
        .item-card-img {
            height: 200px;
            object-fit: cover;
            border-radius: 12px 12px 0 0;
        }
        
        .stats-card {
            border-radius: 12px;
            transition: all 0.3s ease;
            border-left: 4px solid transparent;
            background: white;
        }
        
        .stats-card:hover {
            border-left-color: var(--accent-pink);
            background-color: var(--light-pink);
        }
        
        .nav-link {
            font-weight: 500;
            transition: all 0.3s ease;
            border-radius: 6px;
            margin: 0 0.2rem;
        }
        
        .nav-link:hover {
            color: var(--accent-pink) !important;
            background-color: rgba(255, 255, 255, 0.1);
        }
        
        .navbar {
            background: var(--dark-bg) !important;
        }
        
        .navbar-dark .navbar-brand {
            color: white !important;
            font-weight: 700;
        }
        
        .navbar-dark .nav-link {
            color: rgba(255, 255, 255, 0.9) !important;
        }
        
        .navbar-dark .nav-link:hover {
            color: var(--accent-pink) !important;
        }
        
        .quick-action-card {
            border-top: 4px solid;
            transition: all 0.3s ease;
            background: white;
        }
        
        .quick-action-card.lost {
            border-top-color: var(--danger-red);
        }
        
        .quick-action-card.found {
            border-top-color: var(--success-green);
        }
        
        .quick-action-card.stats {
            border-top-color: var(--accent-blue);
        }
        
        /* Target only the Report Lost button */
        .quick-action-card.lost .btn {
            background: linear-gradient(135deg, var(--danger-red) 0%, #e74c3c 100%);
            border: none;
            color: white;
        }

        .quick-action-card.lost .btn:hover {
            background: linear-gradient(135deg, #d8175bff 0%, #e55c90ff 100%);
            color: white;
        }
        
        .quick-action-card.found .btn {
            background: linear-gradient(135deg, var(--success-green) 0%, #27ae60 100%);
            border: none;
            color: white;
        }
        
        .quick-action-card.stats .btn {
            background: linear-gradient(135deg, var(--accent-blue) 0%, #2980b9 100%);
            border: none;
            color: white;
        }
        
        .category-badge {
            transition: all 0.3s ease;
        }
        
        .category-badge:hover {
            transform: scale(1.05);
        }
        
        .success-story-card {
            background: linear-gradient(135deg, var(--pastel-mint) 0%, #e9f9ee 100%);
            border-left: 4px solid var(--success-green);
        }
        
        .admin-badge {
            background: linear-gradient(135deg, var(--accent-pink) 0%, var(--accent-purple) 100%);
            color: white;
            font-size: 0.7rem;
            padding: 0.2rem 0.5rem;
            border-radius: 15px;
        }
        
        .notification-badge {
            font-size: 0.6rem;
            padding: 0.25rem 0.4rem;
        }
        
        .search-box {
            border-radius: 50px;
            border: none;
            padding: 1rem 1.5rem;
            box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.1);
            border: 2px solid rgba(255, 255, 255, 0.3);
        }
        
        .search-btn {
            border-radius: 50px;
            padding: 1rem 2rem;
            margin-left: -50px;
            box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.1);
            background: linear-gradient(135deg, var(--accent-pink) 0%, var(--accent-blue) 100%);
            border: 2px solid rgba(255, 255, 255, 0.3);
            color: white;
            font-weight: 600;
            transition: all 0.3s ease;
            position: relative;
            z-index: 1;
        }
        
        .search-btn:hover {
            background: linear-gradient(135deg, var(--accent-blue) 0%, var(--accent-pink) 100%);
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 0.75rem 1.5rem rgba(0, 0, 0, 0.2);
            border-color: rgba(255, 255, 255, 0.5);
        }
        
        .search-btn:active {
            transform: translateY(0);
        }
        
        .section-title {
            position: relative;
            padding-bottom: 1rem;
            margin-bottom: 2rem;
            color: var(--dark-text);
        }
        
        .section-title::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 60px;
            height: 3px;
            background: linear-gradient(135deg, var(--accent-pink), var(--accent-blue));
            border-radius: 2px;
        }
        
        .floating-icon {
            animation: float 3s ease-in-out infinite;
        }
        
        @keyframes float {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-10px); }
        }
        
        @keyframes gentlePulse {
            0%, 100% { 
                transform: translate(-50%, -50%) scale(1);
                opacity: 0.08;
            }
            50% { 
                transform: translate(-50%, -50%) scale(1.05);
                opacity: 0.12;
            }
        }
        
        .gradient-bg {
            background: linear-gradient(135deg, var(--accent-pink) 0%, var(--accent-blue) 100%);
        }
        
        .pulse-animation {
            animation: pulse 2s infinite;
        }
        
        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.05); }
            100% { transform: scale(1); }
        }
        
        .item-card-lost {
            border-left: 4px solid var(--danger-red);
        }
        
        .item-card-found {
            border-left: 4px solid var(--success-green);
        }
        
        .item-card-claimed {
            border-left: 4px solid var(--accent-blue);
        }
        
        .notification-dropdown-item {
            position: relative;
        }
        
        .notification-badge-dropdown {
            font-size: 0.6rem;
            position: absolute;
            right: 1rem;
            top: 50%;
            transform: translateY(-50%);
        }
        
        .card-header.bg-danger {
            background: linear-gradient(135deg, var(--danger-red) 0%, #e74c3c 100%) !important;
        }
        
        .card-header.bg-success {
            background: linear-gradient(135deg, var(--success-green) 0%, #27ae60 100%) !important;
        }
        
        .card-header.bg-primary {
            background: linear-gradient(135deg, var(--accent-blue) 0%, #2980b9 100%) !important;
        }
        
        .btn-danger {
            background: linear-gradient(135deg, var(--danger-red) 0%, #e74c3c 100%);
            border: none;
        }
        
        .btn-success {
            background: linear-gradient(135deg, var(--success-green) 0%, #27ae60 100%);
            border: none;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, var(--accent-blue) 0%, #2980b9 100%);
            border: none;
        }
        
        .btn-outline-danger {
            color: var(--danger-red);
            border-color: var(--danger-red);
        }
        
        .btn-outline-success {
            color: var(--success-green);
            border-color: var(--success-green);
        }
        
        .btn-outline-primary {
            color: var(--accent-blue);
            border-color: var(--accent-blue);
        }
        
        .progress-bar.bg-danger {
            background-color: var(--danger-red) !important;
        }
        
        .progress-bar.bg-success {
            background-color: var(--success-green) !important;
        }
        
        .progress-bar.bg-primary {
            background-color: var(--accent-blue) !important;
        }
        
        .progress-bar.bg-info {
            background-color: var(--info-teal) !important;
        }
        
        .progress-bar.bg-warning {
            background-color: var(--warning-yellow) !important;
        }
        
        .text-danger {
            color: var(--danger-red) !important;
        }
        
        .text-success {
            color: var(--success-green) !important;
        }
        
        .text-primary {
            color: var(--accent-blue) !important;
        }
        
        .text-info {
            color: var(--info-teal) !important;
        }
        
        .text-warning {
            color: var(--warning-yellow) !important;
        }
        
        .border-danger {
            border-color: var(--danger-red) !important;
        }
        
        .border-success {
            border-color: var(--success-green) !important;
        }
        
        .border-primary {
            border-color: var(--accent-blue) !important;
        }
        
        .border-info {
            border-color: var(--info-teal) !important;
        }
        
        .border-warning {
            border-color: var(--warning-yellow) !important;
        }
        
        .bg-danger {
            background-color: var(--danger-red) !important;
        }
        
        .bg-success {
            background-color: var(--success-green) !important;
        }
        
        .bg-primary {
            background-color: var(--accent-blue) !important;
        }
        
        .bg-info {
            background-color: var(--info-teal) !important;
        }
        
        .bg-warning {
            background-color: var(--warning-yellow) !important;
        }
        
        .badge.bg-danger {
            background-color: var(--danger-red) !important;
        }
        
        .badge.bg-success {
            background-color: var(--success-green) !important;
        }
        
        .badge.bg-primary {
            background-color: var(--accent-blue) !important;
        }
        
        .badge.bg-info {
            background-color: var(--info-teal) !important;
        }
        
        .badge.bg-warning {
            background-color: var(--warning-yellow) !important;
        }
        
        @media (max-width: 768px) {
            .uep-logo-background {
                max-width: 300px;
                width: 70%;
                top: 50%;
                transform: translate(-50%, -50%);
            }
        }

        @media (max-width: 576px) {
            .uep-logo-background {
                max-width: 200px;
                width: 80%;
                top: 50%;
                transform: translate(-50%, -50%);
            }
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark sticky-top">
        <div class="container">
            <a class="navbar-brand fw-bold d-flex align-items-center" href="index.php">
                <i class="fas fa-search-location me-2 fa-beat" style="--fa-beat-scale: 1.1;"></i>
                <span>UEP Lost & Found Hub</span>
            </a>
            
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link active" href="index.php">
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
                        
                        <!-- User Dropdown with Notifications -->
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle text-warning position-relative" href="#" id="userDropdown" role="button" data-bs-toggle="dropdown">
                                <i class="fas fa-user me-1"></i>
                                <?php echo htmlspecialchars($_SESSION['username']); ?>
                                
                                <!-- Notification Badge -->
                                <?php if ($unread_count > 0): ?>
                                    <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger notification-badge">
                                        <?php echo $unread_count; ?>
                                        <span class="visually-hidden">unread notifications</span>
                                    </span>
                                <?php endif; ?>
                                
                                <?php if ($is_admin): ?>
                                    <span class="admin-badge ms-1">ADMIN</span>
                                <?php endif; ?>
                            </a>
                            <ul class="dropdown-menu">
                                <!-- Notifications Menu Item -->
                                <li>
                                    <a class="dropdown-item notification-dropdown-item" href="notifications.php">
                                        <i class="fas fa-bell me-2"></i>Notifications
                                        <?php if ($unread_count > 0): ?>
                                            <span class="badge bg-danger rounded-pill notification-badge-dropdown">
                                                <?php echo $unread_count; ?>
                                            </span>
                                        <?php endif; ?>
                                    </a>
                                </li>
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
        <!-- UEP Logo in Background - Top Center -->
        <img src="ueplogo5.png" alt="UEP Logo" class="uep-logo-background">
        
        <div class="container text-center position-relative hero-content">
            <div class="floating-icon">
                <i class="fas fa-search-location fa-4x mb-4 opacity-100"></i>
            </div>
            <h1 class="display-4 fw-bold mb-3">UEP Lost and Found Hub</h1>
            <p class="lead fs-4 mb-4">Reuniting lost items with their owners, one search at a time</p>
            
            <!-- Search Bar -->
            <div class="row justify-content-center mt-4">
                <div class="col-lg-8 col-md-10">
                    <form action="search.php" method="GET" class="position-relative">
                        <div class="input-group">
                            <input type="text" class="form-control search-box" name="q" placeholder="Search for items, categories, or descriptions...">
                            <button class="btn search-btn" type="submit">
                                <i class="fas fa-search me-2"></i> Search
                            </button>
                        </div>
                    </form>
                </div>
            </div>
            
            <div class="row mt-4">
                <div class="col-md-3 col-6">
                    <div class="text-center">
                        <h4 class="fw-bold"><?php
                            $sql = "SELECT COUNT(*) as count FROM Item WHERE status = 'lost'";
                            $result = $conn->query($sql);
                            echo $result ? $result->fetch_assoc()['count'] : 0;
                        ?></h4>
                        <small>Items Lost</small>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="text-center">
                        <h4 class="fw-bold"><?php
                            $sql = "SELECT COUNT(*) as count FROM Item WHERE status = 'found'";
                            $result = $conn->query($sql);
                            echo $result ? $result->fetch_assoc()['count'] : 0;
                        ?></h4>
                        <small>Items Found</small>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="text-center">
                        <h4 class="fw-bold"><?php
                            $sql = "SELECT COUNT(*) as count FROM Item WHERE status = 'claimed'";
                            $result = $conn->query($sql);
                            echo $result ? $result->fetch_assoc()['count'] : 0;
                        ?></h4>
                        <small>Success Stories</small>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="text-center">
                        <h4 class="fw-bold"><?php
                            $sql = "SELECT COUNT(*) as count FROM User";
                            $result = $conn->query($sql);
                            echo $result ? $result->fetch_assoc()['count'] : 0;
                        ?></h4>
                        <small>Community Members</small>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Content -->
    <div class="container">
        <!-- Quick Actions -->
        <div class="row mb-5">
            <div class="col-md-4 mb-4">
                <div class="card h-100 text-center quick-action-card lost pulse-animation">
                    <div class="card-body p-4">
                        <div class="floating-icon">
                            <i class="fas fa-exclamation-circle fa-3x text-danger mb-3"></i>
                        </div>
                        <h5 class="card-title fw-bold">Report Lost Item</h5>
                        <p class="card-text text-muted">Can't find something valuable? Report it here so our community can help you find it.</p>
                        <?php if (isset($_SESSION['user_id'])): ?>
                            <a href="report_lost.php" class="btn btn-danger btn-lg w-100">
                                <i class="fas fa-plus-circle me-2"></i>Report Lost Item
                            </a>
                        <?php else: ?>
                            <a href="login.php" class="btn btn-danger btn-lg w-100">
                                <i class="fas fa-sign-in-alt me-2"></i>Login to Report
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <div class="col-md-4 mb-4">
                <div class="card h-100 text-center quick-action-card found pulse-animation">
                    <div class="card-body p-4">
                        <div class="floating-icon">
                            <i class="fas fa-hand-holding-heart fa-3x text-success mb-3"></i>
                        </div>
                        <h5 class="card-title fw-bold">Report Found Item</h5>
                        <p class="card-text text-muted">Found something that doesn't belong to you? Help reunite it with its owner.</p>
                        <?php if (isset($_SESSION['user_id'])): ?>
                            <a href="report_found.php" class="btn btn-success btn-lg w-100">
                                <i class="fas fa-hand-holding me-2"></i>Report Found Item
                            </a>
                        <?php else: ?>
                            <a href="login.php" class="btn btn-success btn-lg w-100">
                                <i class="fas fa-sign-in-alt me-2"></i>Login to Report
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <div class="col-md-4 mb-4">
                <div class="card h-100 text-center quick-action-card stats pulse-animation">
                    <div class="card-body p-4">
                        <div class="floating-icon">
                            <i class="fas fa-chart-bar fa-3x text-primary mb-3"></i>
                        </div>
                        <h5 class="card-title fw-bold">View Statistics</h5>
                        <p class="card-text text-muted">Track recovery rates, popular categories, and community impact.</p>
                        <a href="statistics.php" class="btn btn-primary btn-lg w-100">
                            <i class="fas fa-chart-line me-2"></i>View Statistics
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Items Section -->
        <div class="row">
            <div class="col-lg-8">
                <h2 class="section-title">Recently Reported Items</h2>
                
                <!-- Lost Items -->
                <div class="card mb-5 item-card-lost">
                    <div class="card-header bg-danger text-white d-flex justify-content-between align-items-center">
                        <h4 class="mb-0"><i class="fas fa-exclamation-circle me-2"></i>Recently Lost Items</h4>
                        <span class="badge bg-light text-danger"><?php
                            $sql = "SELECT COUNT(*) as count FROM Item WHERE status = 'lost'";
                            $result = $conn->query($sql);
                            echo $result ? $result->fetch_assoc()['count'] : 0;
                        ?> items</span>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <?php
                            // Build query based on whether Category table exists
                            if ($category_table_exists) {
                                $sql = "SELECT i.*, u.username, COALESCE(c.name, 'Uncategorized') as category_name 
                                        FROM Item i 
                                        JOIN User u ON i.user_id = u.id 
                                        LEFT JOIN Category c ON i.category_id = c.id
                                        WHERE i.status = 'lost' 
                                        ORDER BY i.created_at DESC 
                                        LIMIT 3";
                            } else {
                                $sql = "SELECT i.*, u.username, 'Uncategorized' as category_name 
                                        FROM Item i 
                                        JOIN User u ON i.user_id = u.id 
                                        WHERE i.status = 'lost' 
                                        ORDER BY i.created_at DESC 
                                        LIMIT 3";
                            }
                            
                            $result = $conn->query($sql);
                            
                            if ($result && $result->num_rows > 0) {
                                while($row = $result->fetch_assoc()) {
                                    echo '
                                    <div class="col-md-4 mb-3">
                                        <div class="card h-100 item-card-lost">
                                            <img src="' . ($row['image'] ? 'uploads/' . $row['image'] : 'https://via.placeholder.com/300x200/ff6b6b/ffffff?text=Lost+Item') . '" 
                                                 class="card-img-top item-card-img" alt="' . htmlspecialchars($row['title']) . '">
                                            <div class="card-body d-flex flex-column">
                                                <div class="d-flex justify-content-between align-items-start mb-2">
                                                    <h6 class="card-title text-danger">' . htmlspecialchars($row['title']) . '</h6>
                                                    <span class="badge bg-danger category-badge">' . htmlspecialchars($row['category_name']) . '</span>
                                                </div>
                                                <p class="card-text flex-grow-1 small text-muted">' . htmlspecialchars(substr($row['description'], 0, 80)) . '...</p>
                                                <div class="mt-auto">
                                                    <div class="d-flex justify-content-between align-items-center">
                                                        <small class="text-muted">
                                                            <i class="fas fa-user me-1"></i>' . htmlspecialchars($row['username']) . '
                                                        </small>
                                                        <a href="item_details.php?id=' . $row['id'] . '" class="btn btn-sm btn-outline-danger">View Details</a>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>';
                                }
                            } else {
                                echo '<div class="col-12 text-center py-4">
                                    <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                                    <p class="text-muted">No lost items reported yet.</p>
                                </div>';
                            }
                            ?>
                        </div>
                        <div class="text-center mt-3">
                            <a href="lost_items.php" class="btn btn-outline-danger">
                                <i class="fas fa-list me-1"></i>View All Lost Items
                            </a>
                        </div>
                    </div>
                </div>
                
                <!-- Found Items -->
                <div class="card mb-5 item-card-found">
                    <div class="card-header bg-success text-white d-flex justify-content-between align-items-center">
                        <h4 class="mb-0"><i class="fas fa-hand-holding-heart me-2"></i>Recently Found Items</h4>
                        <span class="badge bg-light text-success"><?php
                            $sql = "SELECT COUNT(*) as count FROM Item WHERE status = 'found'";
                            $result = $conn->query($sql);
                            echo $result ? $result->fetch_assoc()['count'] : 0;
                        ?> items</span>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <?php
                            // Build query based on whether Category table exists
                            if ($category_table_exists) {
                                $sql = "SELECT i.*, u.username, COALESCE(c.name, 'Uncategorized') as category_name 
                                        FROM Item i 
                                        JOIN User u ON i.user_id = u.id 
                                        LEFT JOIN Category c ON i.category_id = c.id
                                        WHERE i.status = 'found' 
                                        ORDER BY i.created_at DESC 
                                        LIMIT 3";
                            } else {
                                $sql = "SELECT i.*, u.username, 'Uncategorized' as category_name 
                                        FROM Item i 
                                        JOIN User u ON i.user_id = u.id 
                                        WHERE i.status = 'found' 
                                        ORDER BY i.created_at DESC 
                                        LIMIT 3";
                            }
                            
                            $result = $conn->query($sql);
                            
                            if ($result && $result->num_rows > 0) {
                                while($row = $result->fetch_assoc()) {
                                    echo '
                                    <div class="col-md-4 mb-3">
                                        <div class="card h-100 item-card-found">
                                            <img src="' . ($row['image'] ? 'uploads/' . $row['image'] : 'https://via.placeholder.com/300x200/51cf66/ffffff?text=Found+Item') . '" 
                                                 class="card-img-top item-card-img" alt="' . htmlspecialchars($row['title']) . '">
                                            <div class="card-body d-flex flex-column">
                                                <div class="d-flex justify-content-between align-items-start mb-2">
                                                    <h6 class="card-title text-success">' . htmlspecialchars($row['title']) . '</h6>
                                                    <span class="badge bg-success category-badge">' . htmlspecialchars($row['category_name']) . '</span>
                                                </div>
                                                <p class="card-text flex-grow-1 small text-muted">' . htmlspecialchars(substr($row['description'], 0, 80)) . '...</p>
                                                <div class="mt-auto">
                                                    <div class="d-flex justify-content-between align-items-center">
                                                        <small class="text-muted">
                                                            <i class="fas fa-user me-1"></i>' . htmlspecialchars($row['username']) . '
                                                        </small>
                                                        <a href="item_details.php?id=' . $row['id'] . '" class="btn btn-sm btn-outline-success">View Details</a>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>';
                                }
                            } else {
                                echo '<div class="col-12 text-center py-4">
                                    <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                                    <p class="text-muted">No found items reported yet.</p>
                                </div>';
                            }
                            ?>
                        </div>
                        <div class="text-center mt-3">
                            <a href="found_items.php" class="btn btn-outline-success">
                                <i class="fas fa-list me-1"></i>View All Found Items
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Sidebar -->
            <div class="col-lg-4">
                <!-- Statistics Card -->
                <div class="card mb-4">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0"><i class="fas fa-chart-pie me-2"></i>Quick Statistics</h5>
                    </div>
                    <div class="card-body">
                        <?php
                        // Enhanced statistics with percentages
                        $totalItems = 0;
                        $lostCount = 0;
                        $foundCount = 0;
                        $claimedCount = 0;
                        
                        $sql = "SELECT COUNT(*) as count FROM Item";
                        $result = $conn->query($sql);
                        $totalItems = $result ? $result->fetch_assoc()['count'] : 1; // Avoid division by zero
                        
                        $sql = "SELECT COUNT(*) as count FROM Item WHERE status = 'lost'";
                        $result = $conn->query($sql);
                        $lostCount = $result ? $result->fetch_assoc()['count'] : 0;
                        
                        $sql = "SELECT COUNT(*) as count FROM Item WHERE status = 'found'";
                        $result = $conn->query($sql);
                        $foundCount = $result ? $result->fetch_assoc()['count'] : 0;
                        
                        $sql = "SELECT COUNT(*) as count FROM Item WHERE status = 'claimed'";
                        $result = $conn->query($sql);
                        $claimedCount = $result ? $result->fetch_assoc()['count'] : 0;
                        
                        $sql = "SELECT COUNT(*) as count FROM User";
                        $result = $conn->query($sql);
                        $userCount = $result ? $result->fetch_assoc()['count'] : 0;
                        
                        $recoveryRate = $totalItems > 0 ? round(($claimedCount / $totalItems) * 100, 1) : 0;
                        ?>
                        
                        <div class="stats-card p-3 mb-3 border-start border-danger">
                            <div class="d-flex justify-content-between align-items-center">
                                <span><i class="fas fa-exclamation-circle text-danger me-2"></i>Lost Items</span>
                                <span class="fw-bold text-danger"><?php echo $lostCount; ?></span>
                            </div>
                            <div class="progress mt-2" style="height: 6px;">
                                <div class="progress-bar bg-danger" style="width: <?php echo $totalItems > 0 ? ($lostCount/$totalItems)*100 : 0; ?>%"></div>
                            </div>
                        </div>
                        
                        <div class="stats-card p-3 mb-3 border-start border-success">
                            <div class="d-flex justify-content-between align-items-center">
                                <span><i class="fas fa-hand-holding-heart text-success me-2"></i>Found Items</span>
                                <span class="fw-bold text-success"><?php echo $foundCount; ?></span>
                            </div>
                            <div class="progress mt-2" style="height: 6px;">
                                <div class="progress-bar bg-success" style="width: <?php echo $totalItems > 0 ? ($foundCount/$totalItems)*100 : 0; ?>%"></div>
                            </div>
                        </div>
                        
                        <div class="stats-card p-3 mb-3 border-start border-primary">
                            <div class="d-flex justify-content-between align-items-center">
                                <span><i class="fas fa-check-circle text-primary me-2"></i>Claimed Items</span>
                                <span class="fw-bold text-primary"><?php echo $claimedCount; ?></span>
                            </div>
                            <div class="progress mt-2" style="height: 6px;">
                                <div class="progress-bar bg-primary" style="width: <?php echo $totalItems > 0 ? ($claimedCount/$totalItems)*100 : 0; ?>%"></div>
                            </div>
                        </div>
                        
                        <div class="stats-card p-3 mb-3 border-start border-info">
                            <div class="d-flex justify-content-between align-items-center">
                                <span><i class="fas fa-users text-info me-2"></i>
                                    <?php echo $is_admin ? 'Registered Users' : 'Community Members'; ?>
                                </span>
                                <span class="fw-bold text-info">
                                    <?php echo $userCount; ?>
                                </span>
                            </div>
                        </div>
                        
                        <div class="stats-card p-3 border-start border-warning">
                            <div class="d-flex justify-content-between align-items-center">
                                <span><i class="fas fa-trophy text-warning me-2"></i>Recovery Rate</span>
                                <span class="fw-bold text-warning"><?php echo $recoveryRate; ?>%</span>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Success Stories -->
                <div class="card">
                    <div class="card-header bg-success text-white">
                        <h5 class="mb-0"><i class="fas fa-trophy me-2"></i>Recent Success Stories</h5>
                    </div>
                    <div class="card-body">
                        <?php
                        $sql = "SELECT i.*, u.username FROM Item i 
                                JOIN User u ON i.user_id = u.id 
                                WHERE i.status = 'claimed' 
                                ORDER BY i.updated_at DESC 
                                LIMIT 3";
                        $result = $conn->query($sql);
                        
                        if ($result && $result->num_rows > 0) {
                            while($row = $result->fetch_assoc()) {
                                echo '<div class="success-story-card p-3 mb-3 rounded">
                                    <div class="d-flex align-items-start">
                                        <i class="fas fa-check-circle text-success mt-1 me-3"></i>
                                        <div class="flex-grow-1">
                                            <h6 class="mb-1 fw-bold">' . htmlspecialchars($row['title']) . '</h6>
                                            <p class="small text-muted mb-1">Successfully returned to owner</p>
                                            <div class="d-flex justify-content-between align-items-center">
                                                <small class="text-muted">
                                                    <i class="fas fa-user me-1"></i>' . htmlspecialchars($row['username']) . '
                                                </small>
                                                <small class="text-muted">
                                                    <i class="fas fa-calendar me-1"></i>' . date('M j, Y', strtotime($row['updated_at'])) . '
                                                </small>
                                            </div>
                                        </div>
                                    </div>
                                </div>';
                            }
                        } else {
                            echo '<div class="text-center py-4">
                                <i class="fas fa-star fa-2x text-muted mb-3"></i>
                                <p class="text-muted">Be the first success story!</p>
                            </div>';
                        }
                        ?>
                        <div class="text-center mt-3">
                            <a href="success_stories.php" class="btn btn-outline-success btn-sm">
                                <i class="fas fa-book-open me-1"></i>Read More Stories
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="bg-dark text-white mt-5 py-5">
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
                        <li><a href="statistics.php" class="text-muted text-decoration-none">Statistics</a></li>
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
            <hr class="my-4 bg-secondary">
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
            
            // Add hover effects to category badges
            const categoryBadges = document.querySelectorAll('.category-badge');
            categoryBadges.forEach(badge => {
                badge.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateX(5px)';
                    this.style.boxShadow = '0 2px 8px rgba(0,0,0,0.1)';
                });
                
                badge.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateX(0)';
                    this.style.boxShadow = 'none';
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
                if (!isNaN(stat.textContent)) {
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
            
            // Real-time notification check (every 30 seconds)
            function checkNewNotifications() {
                fetch('check_notifications.php')
                    .then(response => response.json())
                    .then(data => {
                        if (data.unread_count > 0) {
                            // Update notification badges
                            const badges = document.querySelectorAll('.notification-badge, .notification-badge-dropdown');
                            badges.forEach(badge => {
                                badge.textContent = data.unread_count;
                                badge.style.display = 'inline-block';
                            });
                            
                            // If no badge exists, create one
                            if (document.querySelectorAll('.notification-badge').length === 0) {
                                const userDropdown = document.querySelector('#userDropdown');
                                if (userDropdown) {
                                    const newBadge = document.createElement('span');
                                    newBadge.className = 'position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger notification-badge';
                                    newBadge.textContent = data.unread_count;
                                    userDropdown.appendChild(newBadge);
                                }
                            }
                        } else {
                            // Hide badges if no notifications
                            const badges = document.querySelectorAll('.notification-badge, .notification-badge-dropdown');
                            badges.forEach(badge => {
                                badge.style.display = 'none';
                            });
                        }
                    })
                    .catch(error => console.error('Error checking notifications:', error));
            }
            
            // Check notifications every 30 seconds if user is logged in
            <?php if (isset($_SESSION['user_id'])): ?>
            setInterval(checkNewNotifications, 30000);
            
            // Request notification permission for desktop notifications
            if ('Notification' in window && Notification.permission === 'default') {
                Notification.requestPermission();
            }
            <?php endif; ?>
        });
    </script>
</body>
</html>