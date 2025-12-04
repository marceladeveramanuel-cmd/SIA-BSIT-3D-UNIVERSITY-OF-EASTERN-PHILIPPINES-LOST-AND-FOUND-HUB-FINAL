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
        .hero-section {
            background: linear-gradient(135deg, #dc3545 0%, #c82333 100%);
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
                <a class="nav-link mx-2 active" href="lost_items.php">Lost Items</a>
                <a class="nav-link mx-2" href="found_items.php">Found Items</a>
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
            <h1 class="display-4 fw-bold">Lost Items</h1>
            <p class="lead">Help reunite lost items with their owners</p>
            
            <!-- Search Bar -->
            <div class="row justify-content-center mt-4">
                <div class="col-md-8">
                    <form action="search.php" method="GET">
                        <div class="input-group input-group-lg">
                            <input type="text" class="form-control" name="q" placeholder="Search lost items by title, category, or description...">
                            <input type="hidden" name="type" value="lost">
                            <button class="btn btn-warning" type="submit">
                                <i class="fas fa-search"></i> Search Lost Items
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
                <span class="badge bg-danger fs-6">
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
                                    <i class="fas fa-tag me-1"></i>' . htmlspecialchars($row['category']) . '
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
                                        <i class="fas fa-calendar me-1"></i>' . htmlspecialchars($row['date_found_lost']) . '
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
</script>
</body>
</html>