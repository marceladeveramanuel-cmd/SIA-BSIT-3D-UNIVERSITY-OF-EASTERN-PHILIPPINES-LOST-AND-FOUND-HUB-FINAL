<?php
session_start();
require_once 'database.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Check if user is admin
$is_admin = ($_SESSION['role'] === 'admin');

// Fetch statistics
$sql_lost = "SELECT COUNT(*) as count FROM Item WHERE status = 'lost'";
$result_lost = $conn->query($sql_lost);
$lost_count = $result_lost ? $result_lost->fetch_assoc()['count'] : 0;

$sql_found = "SELECT COUNT(*) as count FROM Item WHERE status = 'found'";
$result_found = $conn->query($sql_found);
$found_count = $result_found ? $result_found->fetch_assoc()['count'] : 0;

$sql_claimed = "SELECT COUNT(*) as count FROM Item WHERE status = 'claimed'";
$result_claimed = $conn->query($sql_claimed);
$claimed_count = $result_claimed ? $result_claimed->fetch_assoc()['count'] : 0;

// Only fetch user count if admin
if ($is_admin) {
    $sql_users = "SELECT COUNT(*) as count FROM User";
    $result_users = $conn->query($sql_users);
    $users_count = $result_users ? $result_users->fetch_assoc()['count'] : 0;
}

// Category counts
$sql_categories = "SELECT category, COUNT(*) as count FROM Item GROUP BY category";
$result_categories = $conn->query($sql_categories);

// Recent claims (success stories)
$sql_claims = "SELECT i.*, u.username FROM Item i 
               JOIN User u ON i.user_id = u.id 
               WHERE i.status = 'claimed' 
               ORDER BY i.created_at DESC 
               LIMIT 5";
$result_claims = $conn->query($sql_claims);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Statistics - UEP Lost and Found</title>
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
            padding: 2rem 0;
            margin-bottom: 2rem;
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
        
        .hero-content {
            position: relative;
            z-index: 1;
        }
        
        .card {
            box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
            margin-bottom: 1rem;
            border: none;
            border-radius: 12px;
            background: white;
            transition: all 0.3s ease;
        }
        
        .card:hover {
            box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.1);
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
        
        .stats-card {
            transition: all 0.3s ease;
            border-radius: 12px;
            border: none;
            background: white;
        }
        
        .stats-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15);
        }
        
        /* Card Header Backgrounds */
        .card-header.bg-primary {
            background: linear-gradient(135deg, var(--accent-blue) 0%, #2980b9 100%) !important;
        }
        
        .card-header.bg-success {
            background: linear-gradient(135deg, var(--success-green) 0%, #27ae60 100%) !important;
        }
        
        .card-header.bg-info {
            background: linear-gradient(135deg, var(--info-teal) 0%, #138496 100%) !important;
        }
        
        /* Text Colors */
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
        
        .text-muted {
            color: #6c757d !important;
        }
        
        .text-warning {
            color: var(--warning-yellow) !important;
        }
        
        /* Badge Colors */
        .badge.bg-primary {
            background-color: var(--accent-blue) !important;
        }
        
        .badge.bg-success {
            background-color: var(--success-green) !important;
        }
        
        .badge.bg-danger {
            background-color: var(--danger-red) !important;
        }
        
        .badge.bg-info {
            background-color: var(--info-teal) !important;
        }
        
        /* Stats Card Specific */
        .stats-card .card-body h3 {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
        }
        
        .stats-card .card-body p {
            font-size: 0.9rem;
            color: var(--dark-text);
        }
        
        /* Items by Category Styling */
        .border-bottom {
            border-bottom: 1px solid rgba(0, 0, 0, 0.1) !important;
        }
        
        /* Success Stories Cards */
        .border.rounded {
            border-color: rgba(0, 0, 0, 0.1) !important;
            background: var(--light-pink);
        }
        
        /* Footer */
        footer {
            background: var(--dark-bg) !important;
            margin-top: 3rem;
        }
        
        /* Animations */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .fade-in-up {
            animation: fadeInUp 0.6s ease-out;
        }
        
        /* Responsive Adjustments */
        @media (max-width: 768px) {
            .hero-section {
                padding: 1.5rem 0;
            }
            
            .stats-card .card-body h3 {
                font-size: 2rem;
            }
            
            .display-5 {
                font-size: 2rem;
            }
        }
        
        /* Stats Grid Layout */
        .row > .col-md-3 {
            animation-delay: calc(var(--i, 0) * 0.1s);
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
            
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="index.php">
                    <i class="fas fa-home me-1"></i>Home
                </a>
                <a class="nav-link" href="lost_items.php">
                    <i class="fas fa-exclamation-circle me-1"></i>Lost Items
                </a>
                <a class="nav-link" href="found_items.php">
                    <i class="fas fa-hand-holding-heart me-1"></i>Found Items
                </a>
                <a class="nav-link active" href="statistics.php">
                    <i class="fas fa-chart-bar me-1"></i>Statistics
                </a>
                <?php if (isset($_SESSION['user_id'])): ?>
                    <?php if ($is_admin): ?>
                        <a class="nav-link" href="admin.php">
                            <i class="fas fa-crown me-1"></i>Admin Panel
                        </a>
                    <?php endif; ?>
                    <span class="nav-link text-warning">
                        <i class="fas fa-user me-1"></i><?php echo htmlspecialchars($_SESSION['username']); ?>
                    </span>
                    <a class="nav-link" href="logout.php">
                        <i class="fas fa-sign-out-alt me-1"></i>Logout
                    </a>
                <?php else: ?>
                    <a class="nav-link" href="login.php">
                        <i class="fas fa-sign-in-alt me-1"></i>Login
                    </a>
                    <a class="nav-link" href="register.php">
                        <i class="fas fa-user-plus me-1"></i>Register
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <div class="hero-section">
        <div class="container text-center position-relative hero-content">
            <h1 class="display-5 fw-bold mb-3">System Statistics</h1>
            <p class="lead">Transparent overview of lost and found items in our community</p>
        </div>
    </div>

<div class="container mt-4">
    <h2 class="mb-4"><i class="fas fa-chart-bar"></i> System Overview</h2>

    <div class="row fade-in-up">
        <!-- Lost Items -->
        <div class="col-md-3 mb-4" style="--i: 0;">
            <div class="card text-center stats-card">
                <div class="card-body">
                    <h3 class="text-danger"><?php echo $lost_count; ?></h3>
                    <p class="card-text"><i class="fas fa-exclamation-circle me-1"></i>Lost Items</p>
                </div>
            </div>
        </div>
        
        <!-- Found Items -->
        <div class="col-md-3 mb-4" style="--i: 1;">
            <div class="card text-center stats-card">
                <div class="card-body">
                    <h3 class="text-success"><?php echo $found_count; ?></h3>
                    <p class="card-text"><i class="fas fa-hand-holding-heart me-1"></i>Found Items</p>
                </div>
            </div>
        </div>
        
        <!-- Claimed Items -->
        <div class="col-md-3 mb-4" style="--i: 2;">
            <div class="card text-center stats-card">
                <div class="card-body">
                    <h3 class="text-primary"><?php echo $claimed_count; ?></h3>
                    <p class="card-text"><i class="fas fa-check-circle me-1"></i>Claimed Items</p>
                </div>
            </div>
        </div>
        
        <!-- Registered Users (Admin Only) -->
        <div class="col-md-3 mb-4" style="--i: 3;">
            <div class="card text-center stats-card">
                <div class="card-body">
                    <?php if ($is_admin): ?>
                        <h3 class="text-info"><?php echo $users_count; ?></h3>
                        <p class="card-text"><i class="fas fa-users me-1"></i>Registered Users</p>
                    <?php else: ?>
                        <h3 class="text-info"><i class="fas fa-user-shield"></i></h3>
                        <p class="card-text"><i class="fas fa-users me-1"></i>Community Members</p>
                        <small class="text-muted">Admin only</small>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="row mt-4 fade-in-up" style="animation-delay: 0.2s">
        <!-- Items by Category -->
        <div class="col-md-6">
            <div class="card h-100">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0"><i class="fas fa-tags"></i> Items by Category</h5>
                </div>
                <div class="card-body">
                    <?php
                    if ($result_categories && $result_categories->num_rows > 0) {
                        while($row = $result_categories->fetch_assoc()) {
                            echo '<div class="d-flex justify-content-between align-items-center mb-2 p-2 border-bottom">
                                <span><i class="fas fa-folder me-2 text-primary"></i>' . htmlspecialchars($row['category']) . '</span>
                                <span class="badge bg-primary rounded-pill">' . $row['count'] . '</span>
                            </div>';
                        }
                    } else {
                        echo '<p class="text-muted text-center"><i class="fas fa-inbox"></i> No categories found.</p>';
                    }
                    ?>
                </div>
            </div>
        </div>
        
        <!-- Recent Success Stories -->
        <div class="col-md-6">
            <div class="card h-100">
                <div class="card-header bg-success text-white">
                    <h5 class="mb-0"><i class="fas fa-trophy"></i> Recent Success Stories</h5>
                </div>
                <div class="card-body">
                    <?php
                    if ($result_claims && $result_claims->num_rows > 0) {
                        while($row = $result_claims->fetch_assoc()) {
                            echo '<div class="mb-3 p-3 border rounded" style="background: var(--pastel-mint);">
                                <h6 class="mb-1"><i class="fas fa-check-circle text-success me-1"></i>' . htmlspecialchars($row['title']) . '</h6>
                                <p class="small text-muted mb-1">Returned to owner</p>
                                <p class="small text-muted mb-0"><i class="fas fa-calendar me-1"></i>' . htmlspecialchars(isset($row['date_found_lost']) ? $row['date_found_lost'] : date('M d, Y', strtotime($row['created_at']))) . '</p>
                            </div>';
                        }
                    } else {
                        echo '<p class="text-muted text-center"><i class="fas fa-star"></i> No success stories yet. Be the first!</p>';
                    }
                    ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Additional Statistics -->
    <div class="row mt-4 fade-in-up" style="animation-delay: 0.4s">
        <div class="col-12">
            <div class="card">
                <div class="card-header bg-info text-white">
                    <h5 class="mb-0"><i class="fas fa-chart-pie"></i> Quick Insights</h5>
                </div>
                <div class="card-body">
                    <div class="row text-center">
                        <div class="col-md-4">
                            <h4 class="text-danger"><?php echo $lost_count; ?></h4>
                            <p class="text-muted">Items Currently Lost</p>
                        </div>
                        <div class="col-md-4">
                            <h4 class="text-success"><?php echo $found_count; ?></h4>
                            <p class="text-muted">Items Waiting to be Claimed</p>
                        </div>
                        <div class="col-md-4">
                            <h4 class="text-primary"><?php echo $claimed_count; ?></h4>
                            <p class="text-muted">Successful Returns</p>
                        </div>
                    </div>
                    <?php if ($is_admin): ?>
                    <div class="row text-center mt-3 pt-3 border-top">
                        <div class="col-12">
                            <h5 class="text-info">Admin Overview</h5>
                            <p class="text-muted mb-0">Total Community Members: <strong><?php echo $users_count; ?></strong></p>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Footer -->
<footer class="text-white py-4">
    <div class="container text-center">
        <p>&copy; 2025 UEP Lost and Found Hub. All rights reserved.</p>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Add animations on scroll
    document.addEventListener('DOMContentLoaded', function() {
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.style.opacity = '1';
                    entry.target.style.transform = 'translateY(0)';
                }
            });
        }, {
            threshold: 0.1
        });

        // Observe all fade-in-up elements
        document.querySelectorAll('.fade-in-up').forEach(el => {
            el.style.opacity = '0';
            el.style.transform = 'translateY(20px)';
            el.style.transition = 'all 0.6s ease-out';
            observer.observe(el);
        });
        
        // Add hover effects to stats cards
        const statsCards = document.querySelectorAll('.stats-card');
        statsCards.forEach(card => {
            card.addEventListener('mouseenter', function() {
                this.style.transform = 'translateY(-5px) scale(1.02)';
            });
            
            card.addEventListener('mouseleave', function() {
                this.style.transform = 'translateY(0) scale(1)';
            });
        });
    });
</script>
</body>
</html>