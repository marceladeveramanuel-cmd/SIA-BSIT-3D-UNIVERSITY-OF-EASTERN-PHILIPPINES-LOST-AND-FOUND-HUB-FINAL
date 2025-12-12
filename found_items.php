<?php
session_start();
require_once 'database.php';

// Check if user is admin
$is_admin = isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Found Items - UEP Lost and Found</title>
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
            padding: 3rem 0;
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
            height: 250px;
            object-fit: cover;
            width: 100%;
            border-radius: 12px 12px 0 0;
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
        
        .stats-badge {
            font-size: 0.8rem;
            padding: 0.4rem 0.8rem;
            border-radius: 6px;
        }
        
        .search-box {
            max-width: 500px;
            margin: 0 auto 2rem auto;
        }
        
        .item-meta {
            font-size: 0.85rem;
        }
        
        /* Card Badges */
        .badge.bg-success {
            background-color: var(--success-green) !important;
        }
        
        .badge.bg-primary {
            background-color: var(--accent-blue) !important;
        }
        
        .badge.bg-danger {
            background-color: var(--danger-red) !important;
        }
        
        /* Buttons */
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
        
        .btn-warning {
            background: linear-gradient(135deg, var(--warning-yellow) 0%, #e67e22 100%);
            border: none;
            color: white;
        }
        
        .btn-outline-secondary {
            color: #6c757d;
            border-color: #6c757d;
        }
        
        .btn-outline-secondary:hover {
            background: #6c757d;
            color: white;
        }
        
        /* Text Colors */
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
        
        /* Background Colors */
        .bg-light {
            background-color: var(--pastel-blue) !important;
        }
        
        .bg-success {
            background: linear-gradient(135deg, var(--success-green) 0%, #27ae60 100%) !important;
        }
        
        .border-success {
            border-color: var(--success-green) !important;
        }
        
        /* Hero Content */
        .hero-content {
            position: relative;
            z-index: 1;
        }
        
        /* Search Bar */
        .input-group-lg .form-control {
            border: 2px solid rgba(255, 255, 255, 0.3);
            background: rgba(255, 255, 255, 0.9);
            border-radius: 50px 0 0 50px;
            padding-left: 1.5rem;
        }
        
        .input-group-lg .btn {
            border-radius: 0 50px 50px 0;
            background: linear-gradient(135deg, var(--accent-pink) 0%, var(--accent-blue) 100%);
            border: 2px solid rgba(255, 255, 255, 0.3);
            color: white;
            font-weight: 600;
        }
        
        .input-group-lg .btn:hover {
            background: linear-gradient(135deg, var(--accent-blue) 0%, var(--accent-pink) 100%);
        }
        
        /* Footer */
        footer {
            background: var(--dark-bg) !important;
            margin-top: 3rem;
        }
        
        /* Card Header Styles */
        .card.bg-light {
            border-left: 4px solid var(--accent-blue);
        }
        
        /* Success Stories Card */
        .card.border-success {
            border-color: var(--success-green) !important;
        }
        
        .card-header.bg-success {
            background: linear-gradient(135deg, var(--success-green) 0%, #27ae60 100%) !important;
        }
        
        /* Empty State Styling */
        .card.bg-light .card-body {
            background-color: var(--pastel-blue);
            border-radius: 12px;
        }
        
        /* Smooth Scroll Button */
        #backToTop {
            transition: all 0.3s ease;
        }
        
        #backToTop:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }
        
        /* Responsive Adjustments */
        @media (max-width: 768px) {
            .hero-section {
                padding: 2rem 0;
            }
            
            .input-group-lg .form-control {
                font-size: 0.9rem;
            }
            
            .card {
                margin-bottom: 1rem;
            }
            
            .stats-badge {
                font-size: 0.7rem;
                padding: 0.3rem 0.6rem;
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
            
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="index.php">
                    <i class="fas fa-home me-1"></i>Home
                </a>
                <a class="nav-link" href="lost_items.php">
                    <i class="fas fa-exclamation-circle me-1"></i>Lost Items
                </a>
                <a class="nav-link active" href="found_items.php">
                    <i class="fas fa-hand-holding-heart me-1"></i>Found Items
                </a>
                <a class="nav-link" href="statistics.php">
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
            <h1 class="display-4 fw-bold mb-3">Found Items</h1>
            <p class="lead fs-4 mb-4">Claim your lost items that have been found by others</p>
            
            <!-- Search Bar -->
            <div class="row justify-content-center mt-4">
                <div class="col-md-8">
                    <form action="search.php" method="GET">
                        <div class="input-group input-group-lg">
                            <input type="text" class="form-control" name="q" placeholder="Search found items by title, category, or description...">
                            <input type="hidden" name="type" value="found">
                            <button class="btn" type="submit">
                                <i class="fas fa-search me-1"></i> Search Found Items
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

<div class="container mt-4">
    <!-- Page Header with Stats -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <h2 class="mb-0">
                    <i class="fas fa-hand-holding-heart text-success me-2"></i>All Found Items
                </h2>
                <?php
                // Count total found items
                $count_sql = "SELECT COUNT(*) as total FROM Item WHERE status = 'found'";
                $count_result = $conn->query($count_sql);
                $total_found = $count_result ? $count_result->fetch_assoc()['total'] : 0;
                ?>
                <span class="badge bg-success fs-6 stats-badge">
                    <i class="fas fa-list me-1"></i><?php echo $total_found; ?> Items
                </span>
            </div>
            <p class="text-muted mt-2">
                Browse through items that have been found. If you see your lost item, click "View Details" to claim it.
            </p>
        </div>
    </div>

    <!-- Quick Actions -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card bg-light">
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <h5><i class="fas fa-info-circle text-primary me-2"></i>Lost Something?</h5>
                            <p class="mb-2">If you lost an item, check if it's been found or report it as lost.</p>
                            <?php if (isset($_SESSION['user_id'])): ?>
                                <a href="report_lost.php" class="btn btn-danger">
                                    <i class="fas fa-exclamation-circle me-1"></i>Report Lost Item
                                </a>
                            <?php else: ?>
                                <a href="login.php" class="btn btn-danger">
                                    <i class="fas fa-sign-in-alt me-1"></i>Login to Report
                                </a>
                            <?php endif; ?>
                        </div>
                        <div class="col-md-6">
                            <h5><i class="fas fa-search text-info me-2"></i>Found an Item?</h5>
                            <p class="mb-2">Help reunite lost items with their owners by reporting found items.</p>
                            <?php if (isset($_SESSION['user_id'])): ?>
                                <a href="report_found.php" class="btn btn-success">
                                    <i class="fas fa-hand-holding-heart me-1"></i>Report Found Item
                                </a>
                            <?php else: ?>
                                <a href="login.php" class="btn btn-success">
                                    <i class="fas fa-sign-in-alt me-1"></i>Login to Report
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Found Items Grid -->
    <div class="row">
        <?php
        // Fetch all found items
        $sql = "SELECT i.*, u.username FROM Item i 
                JOIN User u ON i.user_id = u.id 
                WHERE i.status = 'found' 
                ORDER BY i.created_at DESC";
        $result = $conn->query($sql);
        
        if ($result && $result->num_rows > 0) {
            while($row = $result->fetch_assoc()) {
                // Determine image source
                $image_src = $row['image'] ? 'uploads/' . htmlspecialchars($row['image']) : 'https://via.placeholder.com/300x200/51cf66/ffffff?text=No+Image+Available';
                
                echo '
                <div class="col-lg-4 col-md-6 mb-4">
                    <div class="card h-100">
                        <img src="' . $image_src . '" 
                             class="card-img-top item-card-img" 
                             alt="' . htmlspecialchars($row['title']) . '"
                             onerror="this.src=\'https://via.placeholder.com/300x200/51cf66/ffffff?text=Image+Not+Available\'">
                        <div class="card-body d-flex flex-column">
                            <h5 class="card-title text-success">' . htmlspecialchars($row['title']) . '</h5>
                            <p class="card-text flex-grow-1">' . htmlspecialchars(substr($row['description'], 0, 120)) . '...</p>
                            
                            <div class="mb-3">
                                <span class="badge bg-primary stats-badge">
                                    <i class="fas fa-tag me-1"></i>' . (isset($row['category']) ? htmlspecialchars($row['category']) : 'General') . '
                                </span>
                                <span class="badge bg-success stats-badge">
                                    <i class="fas fa-hand-holding-heart me-1"></i>Found
                                </span>
                            </div>
                            
                            <!-- Additional Details -->
                            <div class="item-meta text-muted mb-2">
                                <div class="mb-1">
                                    <i class="fas fa-map-marker-alt me-1"></i>
                                    <strong>Found at:</strong> ' . htmlspecialchars(isset($row['location_found_lost']) ? $row['location_found_lost'] : 'Unknown location') . '
                                </div>
                                <div class="mb-1">
                                    <i class="fas fa-calendar me-1"></i>
                                    <strong>Found on:</strong> ' . htmlspecialchars(isset($row['date_found_lost']) ? $row['date_found_lost'] : date('M d, Y', strtotime($row['created_at']))) . '
                                </div>
                                <div>
                                    <i class="fas fa-user me-1"></i>
                                    <strong>Found by:</strong> ' . htmlspecialchars($row['username']) . '
                                </div>
                            </div>
                            
                            <div class="mt-auto">
                                <div class="d-grid">
                                    <a href="item_details.php?id=' . $row['id'] . '" class="btn btn-success">
                                        <i class="fas fa-eye me-1"></i>View Details & Claim
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>';
            }
        } else {
            echo '
            <div class="col-12">
                <div class="card text-center py-5">
                    <div class="card-body">
                        <i class="fas fa-inbox fa-4x text-muted mb-3"></i>
                        <h4 class="text-muted">No Found Items Available</h4>
                        <p class="text-muted mb-4">There are currently no found items waiting to be claimed.</p>
                        <p class="text-muted small mb-3">Be the first to help someone by reporting a found item!</p>
                        ';
            if (isset($_SESSION['user_id'])) {
                echo '<a href="report_found.php" class="btn btn-success btn-lg">
                        <i class="fas fa-hand-holding-heart me-1"></i>Report First Found Item
                      </a>';
            } else {
                echo '<a href="login.php" class="btn btn-success btn-lg">
                        <i class="fas fa-sign-in-alt me-1"></i>Login to Report Items
                      </a>';
            }
            echo '
                    </div>
                </div>
            </div>';
        }
        ?>
    </div>

    <!-- Success Stories Section -->
    <?php
    // Fetch some claimed items for inspiration
    $success_sql = "SELECT i.*, u.username FROM Item i 
                    JOIN User u ON i.user_id = u.id 
                    WHERE i.status = 'claimed' 
                    ORDER BY i.created_at DESC 
                    LIMIT 3";
    $success_result = $conn->query($success_sql);
    
    if ($success_result && $success_result->num_rows > 0) {
        echo '
        <div class="row mt-5">
            <div class="col-12">
                <div class="card border-success">
                    <div class="card-header bg-success text-white">
                        <h5 class="mb-0"><i class="fas fa-trophy me-2"></i>Recent Success Stories</h5>
                    </div>
                    <div class="card-body">
                        <p class="text-muted mb-3">These items have been successfully returned to their owners:</p>
                        <div class="row">';
        
        while($success_row = $success_result->fetch_assoc()) {
            echo '
            <div class="col-md-4">
                <div class="card border-0" style="background: var(--pastel-mint);">
                    <div class="card-body text-center">
                        <i class="fas fa-check-circle fa-2x text-success mb-2"></i>
                        <h6 class="text-success">' . htmlspecialchars($success_row['title']) . '</h6>
                        <p class="small text-muted mb-1">Returned to owner</p>
                        <p class="small text-muted">
                            <i class="fas fa-calendar me-1"></i>' . htmlspecialchars(isset($success_row['date_found_lost']) ? $success_row['date_found_lost'] : date('M d, Y', strtotime($success_row['created_at']))) . '
                        </p>
                    </div>
                </div>
            </div>';
        }
        
        echo '
                        </div>
                    </div>
                </div>
            </div>
        </div>';
    }
    ?>

    <!-- Back to Top Button -->
    <div class="text-center mt-4">
        <a href="#" class="btn btn-outline-secondary" id="backToTop">
            <i class="fas fa-arrow-up me-1"></i>Back to Top
        </a>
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
    // Back to top functionality
    document.getElementById('backToTop').addEventListener('click', function(e) {
        e.preventDefault();
        window.scrollTo({ top: 0, behavior: 'smooth' });
    });

    // Image error handling
    document.addEventListener('DOMContentLoaded', function() {
        const images = document.querySelectorAll('.item-card-img');
        images.forEach(img => {
            img.addEventListener('error', function() {
                this.src = 'https://via.placeholder.com/300x200/51cf66/ffffff?text=Image+Not+Available';
            });
        });
        
        // Add animation to cards on load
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
    });
</script>
</body>
</html>