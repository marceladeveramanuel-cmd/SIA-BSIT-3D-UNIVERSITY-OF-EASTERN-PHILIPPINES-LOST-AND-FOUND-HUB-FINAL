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
    <title>Lost Items - UEP Lost and Found</title>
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
        
        /* Card Badges */
        .badge.bg-danger {
            background-color: var(--danger-red) !important;
        }
        
        .badge.bg-primary {
            background-color: var(--accent-blue) !important;
        }
        
        .badge.bg-success {
            background-color: var(--success-green) !important;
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
        
        .btn-outline-primary {
            color: var(--accent-blue);
            border-color: var(--accent-blue);
        }
        
        .btn-outline-primary:hover {
            background: var(--accent-blue);
            color: white;
        }
        
        .btn-outline-secondary {
            color: #6c757d;
            border-color: #6c757d;
        }
        
        .text-primary {
            color: var(--accent-blue) !important;
        }
        
        .text-danger {
            color: var(--danger-red) !important;
        }
        
        .text-info {
            color: var(--info-teal) !important;
        }
        
        .bg-light {
            background-color: var(--pastel-blue) !important;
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
        
        /* Smooth Scroll Button */
        #backToTop {
            transition: all 0.3s ease;
        }
        
        #backToTop:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }
        
        /* Empty State Styling */
        .text-muted {
            color: #6c757d !important;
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
                <a class="nav-link active" href="lost_items.php">
                    <i class="fas fa-exclamation-circle me-1"></i>Lost Items
                </a>
                <a class="nav-link" href="found_items.php">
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
            <h1 class="display-4 fw-bold mb-3">Lost Items</h1>
            <p class="lead fs-4 mb-4">Help reunite lost items with their owners</p>
            
            <!-- Search Bar -->
            <div class="row justify-content-center mt-4">
                <div class="col-md-8">
                    <form action="search.php" method="GET">
                        <div class="input-group input-group-lg">
                            <input type="text" class="form-control" name="q" placeholder="Search lost items by title, category, or description...">
                            <input type="hidden" name="type" value="lost">
                            <button class="btn" type="submit">
                                <i class="fas fa-search me-1"></i> Search Lost Items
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
                    <i class="fas fa-exclamation-circle text-danger me-2"></i>All Lost Items
                </h2>
                <?php
                // Count total lost items
                $count_sql = "SELECT COUNT(*) as total FROM Item WHERE status = 'lost'";
                $count_result = $conn->query($count_sql);
                $total_lost = $count_result ? $count_result->fetch_assoc()['total'] : 0;
                ?>
                <span class="badge bg-danger fs-6 stats-badge">
                    <i class="fas fa-list me-1"></i><?php echo $total_lost; ?> Items
                </span>
            </div>
            <p class="text-muted mt-2">
                Browse through all reported lost items. If you find your item, click "View Details" to claim it.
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
                            <h5><i class="fas fa-info-circle text-primary me-2"></i>Found a Lost Item?</h5>
                            <p class="mb-2">If you found someone's lost item, please report it to help the owner.</p>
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
                        <div class="col-md-6">
                            <h5><i class="fas fa-search text-info me-2"></i>Can't Find Your Item?</h5>
                            <p class="mb-2">If you don't see your lost item here, report it so others can help.</p>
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
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Lost Items Grid -->
    <div class="row">
        <?php
        // Fetch all lost items
        $sql = "SELECT i.*, u.username FROM Item i 
                JOIN User u ON i.user_id = u.id 
                WHERE i.status = 'lost' 
                ORDER BY i.created_at DESC";
        $result = $conn->query($sql);
        
        if ($result && $result->num_rows > 0) {
            while($row = $result->fetch_assoc()) {
                echo '
                <div class="col-lg-4 col-md-6 mb-4">
                    <div class="card h-100">
                        <img src="' . ($row['image'] ? 'uploads/' . htmlspecialchars($row['image']) : 'https://via.placeholder.com/300x200/6c757d/ffffff?text=No+Image') . '" 
                             class="card-img-top item-card-img" 
                             alt="' . htmlspecialchars($row['title']) . '">
                        <div class="card-body d-flex flex-column">
                            <h5 class="card-title text-primary">' . htmlspecialchars($row['title']) . '</h5>
                            <p class="card-text flex-grow-1">' . htmlspecialchars(substr($row['description'], 0, 120)) . '...</p>
                            
                            <div class="mb-3">
                                <span class="badge bg-primary stats-badge">
                                    <i class="fas fa-tag me-1"></i>' . (isset($row['category']) ? htmlspecialchars($row['category']) : 'General') . '
                                </span>
                                <span class="badge bg-danger stats-badge">
                                    <i class="fas fa-exclamation-circle me-1"></i>Lost
                                </span>
                            </div>
                            
                            <div class="mt-auto">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <small class="text-muted">
                                        <i class="fas fa-user me-1"></i>' . htmlspecialchars($row['username']) . '
                                    </small>
                                    <small class="text-muted">
                                        <i class="fas fa-calendar me-1"></i>' . htmlspecialchars(isset($row['date_found_lost']) ? $row['date_found_lost'] : date('M d, Y', strtotime($row['created_at']))) . '
                                    </small>
                                </div>
                                <div class="d-grid">
                                    <a href="item_details.php?id=' . $row['id'] . '" class="btn btn-outline-primary">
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
                        <h4 class="text-muted">No Lost Items Found</h4>
                        <p class="text-muted mb-4">There are currently no lost items reported in the system.</p>
                        ';
            if (isset($_SESSION['user_id'])) {
                echo '<a href="report_lost.php" class="btn btn-primary btn-lg">
                        <i class="fas fa-plus me-1"></i>Report First Lost Item
                      </a>';
            } else {
                echo '<a href="login.php" class="btn btn-primary btn-lg">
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
    
    // Add animation to cards on load
    document.addEventListener('DOMContentLoaded', function() {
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