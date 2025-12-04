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
        .hero-section {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 2rem 0;
            margin-bottom: 2rem;
        }
        .card {
            box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
            margin-bottom: 1rem;
        }
        .nav-link {
            font-weight: 500;
            transition: color 0.3s ease;
        }
        .nav-link:hover {
            color: #ffc107 !important;
        }
        .stats-card {
            transition: transform 0.2s ease;
        }
        .stats-card:hover {
            transform: translateY(-5px);
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand fw-bold" href="index.php">
                <i class="fas fa-search me-2"></i>UEP Lost & Found Hub
            </a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link mx-2" href="index.php">Home</a>
                <a class="nav-link mx-2" href="lost_items.php">Lost Items</a>
                <a class="nav-link mx-2" href="found_items.php">Found Items</a>
                <a class="nav-link mx-2 active" href="statistics.php">Statistics</a>
                <?php if (isset($_SESSION['user_id'])): ?>
                    <?php if ($is_admin): ?>
                        <a class="nav-link mx-2" href="admin.php">Admin Panel</a>
                    <?php endif; ?>
                    <span class="nav-link mx-2 text-warning">
                        <i class="fas fa-user me-1"></i><?php echo htmlspecialchars($_SESSION['username']); ?>
                    </span>
                    <a class="nav-link mx-2" href="logout.php">Logout</a>
                <?php else: ?>
                    <a class="nav-link mx-2" href="login.php">Login</a>
                    <a class="nav-link mx-2" href="register.php">Register</a>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <div class="hero-section">
        <div class="container text-center">
            <h1 class="display-5 fw-bold">System Statistics</h1>
            <p class="lead">Transparent overview of lost and found items in our community</p>
        </div>
    </div>

<div class="container mt-4">
    <h2 class="mb-4"><i class="fas fa-chart-bar"></i> System Overview</h2>

    <div class="row">
        <!-- Lost Items -->
        <div class="col-md-3 mb-4">
            <div class="card text-center stats-card">
                <div class="card-body">
                    <h3 class="text-danger"><?php echo $lost_count; ?></h3>
                    <p class="card-text"><i class="fas fa-exclamation-circle me-1"></i>Lost Items</p>
                </div>
            </div>
        </div>
        
        <!-- Found Items -->
        <div class="col-md-3 mb-4">
            <div class="card text-center stats-card">
                <div class="card-body">
                    <h3 class="text-success"><?php echo $found_count; ?></h3>
                    <p class="card-text"><i class="fas fa-hand-holding-heart me-1"></i>Found Items</p>
                </div>
            </div>
        </div>
        
        <!-- Claimed Items -->
        <div class="col-md-3 mb-4">
            <div class="card text-center stats-card">
                <div class="card-body">
                    <h3 class="text-primary"><?php echo $claimed_count; ?></h3>
                    <p class="card-text"><i class="fas fa-check-circle me-1"></i>Claimed Items</p>
                </div>
            </div>
        </div>
        
        <!-- Registered Users (Admin Only) -->
        <div class="col-md-3 mb-4">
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

    <div class="row">
        <!-- Items by Category -->
        <div class="col-md-6">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0"><i class="fas fa-tags"></i> Items by Category</h5>
                </div>
                <div class="card-body">
                    <?php
                    if ($result_categories && $result_categories->num_rows > 0) {
                        while($row = $result_categories->fetch_assoc()) {
                            echo '<div class="d-flex justify-content-between align-items-center mb-2 p-2 border-bottom">
                                <span><i class="fas fa-folder me-2 text-muted"></i>' . htmlspecialchars($row['category']) . '</span>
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
            <div class="card">
                <div class="card-header bg-success text-white">
                    <h5 class="mb-0"><i class="fas fa-trophy"></i> Recent Success Stories</h5>
                </div>
                <div class="card-body">
                    <?php
                    if ($result_claims && $result_claims->num_rows > 0) {
                        while($row = $result_claims->fetch_assoc()) {
                            echo '<div class="mb-3 p-3 border rounded">
                                <h6 class="mb-1"><i class="fas fa-check-circle text-success me-1"></i>' . htmlspecialchars($row['title']) . '</h6>
                                <p class="small text-muted mb-1">Returned to owner</p>
                                <p class="small text-muted mb-0"><i class="fas fa-calendar me-1"></i>' . htmlspecialchars($row['date_found_lost']) . '</p>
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
    <div class="row mt-4">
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
<footer class="bg-dark text-white mt-5 py-4">
    <div class="container text-center">
        <p>&copy; 2024 UEP Lost and Found Hub. All rights reserved.</p>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>