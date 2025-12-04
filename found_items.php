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
        .hero-section {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            color: white;
            padding: 3rem 0;
            margin-bottom: 2rem;
        }
        .card {
            box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15);
            border: none;
            transition: transform 0.3s ease;
            margin-bottom: 1.5rem;
        }
        .card:hover {
            transform: translateY(-5px);
        }
        .item-card-img {
            height: 250px;
            object-fit: cover;
            width: 100%;
        }
        .nav-link {
            font-weight: 500;
            transition: color 0.3s ease;
        }
        .nav-link:hover {
            color: #ffc107 !important;
        }
        .stats-badge {
            font-size: 0.8rem;
            padding: 0.4rem 0.8rem;
        }
        .search-box {
            max-width: 500px;
            margin: 0 auto 2rem auto;
        }
        .item-meta {
            font-size: 0.85rem;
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
                <a class="nav-link mx-2 active" href="found_items.php">Found Items</a>
                <a class="nav-link mx-2" href="statistics.php">Statistics</a>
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
            <h1 class="display-4 fw-bold">Found Items</h1>
            <p class="lead">Claim your lost items that have been found by others</p>
            
            <!-- Search Bar -->
            <div class="row justify-content-center mt-4">
                <div class="col-md-8">
                    <form action="search.php" method="GET">
                        <div class="input-group input-group-lg">
                            <input type="text" class="form-control" name="q" placeholder="Search found items by title, category, or description...">
                            <input type="hidden" name="type" value="found">
                            <button class="btn btn-warning" type="submit">
                                <i class="fas fa-search"></i> Search Found Items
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
                <span class="badge bg-success fs-6">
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
                $image_src = $row['image'] ? 'uploads/' . htmlspecialchars($row['image']) : 'https://via.placeholder.com/300x200/28a745/ffffff?text=No+Image+Available';
                
                echo '
                <div class="col-lg-4 col-md-6 mb-4">
                    <div class="card h-100">
                        <img src="' . $image_src . '" 
                             class="card-img-top item-card-img" 
                             alt="' . htmlspecialchars($row['title']) . '"
                             onerror="this.src=\'https://via.placeholder.com/300x200/28a745/ffffff?text=Image+Not+Available\'">
                        <div class="card-body d-flex flex-column">
                            <h5 class="card-title text-success">' . htmlspecialchars($row['title']) . '</h5>
                            <p class="card-text flex-grow-1">' . htmlspecialchars(substr($row['description'], 0, 120)) . '...</p>
                            
                            <div class="mb-3">
                                <span class="badge bg-primary stats-badge">
                                    <i class="fas fa-tag me-1"></i>' . htmlspecialchars($row['category']) . '
                                </span>
                                <span class="badge bg-success stats-badge">
                                    <i class="fas fa-hand-holding-heart me-1"></i>Found
                                </span>
                            </div>
                            
                            <!-- Additional Details -->
                            <div class="item-meta text-muted mb-2">
                                <div class="mb-1">
                                    <i class="fas fa-map-marker-alt me-1"></i>
                                    <strong>Found at:</strong> ' . htmlspecialchars($row['location_found_lost']) . '
                                </div>
                                <div class="mb-1">
                                    <i class="fas fa-calendar me-1"></i>
                                    <strong>Found on:</strong> ' . htmlspecialchars($row['date_found_lost']) . '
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
                <div class="card border-0 bg-light">
                    <div class="card-body text-center">
                        <i class="fas fa-check-circle fa-2x text-success mb-2"></i>
                        <h6 class="text-success">' . htmlspecialchars($success_row['title']) . '</h6>
                        <p class="small text-muted mb-1">Returned to owner</p>
                        <p class="small text-muted">
                            <i class="fas fa-calendar me-1"></i>' . htmlspecialchars($success_row['date_found_lost']) . '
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
<footer class="bg-dark text-white mt-5 py-4">
    <div class="container text-center">
        <p>&copy; 2024 UEP Lost and Found Hub. All rights reserved.</p>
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
                this.src = 'https://via.placeholder.com/300x200/28a745/ffffff?text=Image+Not+Available';
            });
        });
    });
</script>
</body>
</html>