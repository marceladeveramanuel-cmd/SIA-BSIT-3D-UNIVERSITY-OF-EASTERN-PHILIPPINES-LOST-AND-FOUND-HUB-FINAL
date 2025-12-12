<?php
session_start();
require_once 'database.php';

// Simple login check function
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// Check if user is admin
$is_admin = isset($_SESSION['role']) && $_SESSION['role'] === 'admin';

// Get item ID from URL
$item_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$item = null;

if ($item_id > 0) {
    // Fetch item details
    $sql = "SELECT i.*, u.username, u.email FROM Item i
            JOIN User u ON i.user_id = u.id
            WHERE i.id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $item_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $item = $result->fetch_assoc();
    $stmt->close();
}

if (!$item) {
    echo '<div class="container mt-5"><div class="alert alert-danger">Item not found.</div></div>';
    exit();
}

// Check if user has already claimed this item
$user_claimed = false;
$claim_status = '';
if (isLoggedIn()) {
    $sql = "SELECT id, status FROM Claim WHERE item_id = ? AND user_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $item_id, $_SESSION['user_id']);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows > 0) {
        $user_claimed = true;
        $claim_data = $result->fetch_assoc();
        $claim_status = $claim_data['status'];
    }
    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($item['title']); ?> - UEP Lost and Found</title>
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
            box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15);
            border: none;
            margin-bottom: 1.5rem;
        }
        .item-image {
            height: 400px;
            object-fit: cover;
            border-radius: 10px;
        }
        .detail-item {
            padding: 0.75rem 0;
            border-bottom: 1px solid #eee;
        }
        .detail-item:last-child {
            border-bottom: none;
        }
        .status-badge {
            font-size: 0.9rem;
            padding: 0.5rem 1rem;
        }
        .action-btn {
            transition: all 0.3s ease;
        }
        .action-btn:hover {
            transform: translateY(-2px);
        }
        .contact-card {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
        }
        .nav-link {
            font-weight: 500;
            transition: color 0.3s ease;
        }
        .nav-link:hover {
            color: #ffc107 !important;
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
            <h1 class="display-5 fw-bold">Item Details</h1>
            <p class="lead">Complete information about the reported item</p>
        </div>
    </div>

<div class="container mt-4">
    <!-- Success/Error Messages -->
    <?php if (isset($_GET['success'])): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <i class="fas fa-check-circle me-2"></i><?php echo htmlspecialchars($_GET['success']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    
    <?php if (isset($_GET['error'])): ?>
        <div class="alert alert-danger alert-dismissible fade show">
            <i class="fas fa-exclamation-triangle me-2"></i><?php echo htmlspecialchars($_GET['error']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="row">
        <!-- Main Item Content -->
        <div class="col-lg-8">
            <div class="card">
                <div class="card-body">
                    <!-- Item Image -->
                    <div class="text-center mb-4">
                        <img src="<?php echo $item['image'] ? 'uploads/' . htmlspecialchars($item['image']) : 'https://via.placeholder.com/600x400/6c757d/ffffff?text=No+Image+Available'; ?>" 
                             class="item-image img-fluid" 
                             alt="<?php echo htmlspecialchars($item['title']); ?>">
                    </div>

                    <!-- Item Title and Status -->
                    <div class="d-flex justify-content-between align-items-start mb-4">
                        <div>
                            <h2 class="card-title mb-2"><?php echo htmlspecialchars($item['title']); ?></h2>
                            <div class="d-flex gap-2">
                                <span class="badge status-badge bg-<?php 
                                    echo $item['status'] == 'lost' ? 'danger' : 
                                         ($item['status'] == 'found' ? 'success' : 'primary'); 
                                ?>">
                                    <i class="fas fa-<?php 
                                        echo $item['status'] == 'lost' ? 'exclamation-circle' : 
                                             ($item['status'] == 'found' ? 'hand-holding-heart' : 'check-circle'); 
                                    ?> me-1"></i>
                                    <?php echo ucfirst($item['status']); ?>
                                </span>
                                <span class="badge status-badge bg-secondary">
                                    <i class="fas fa-tag me-1"></i>
                                    <?php echo htmlspecialchars($item['category']); ?>
                                </span>
                            </div>
                        </div>
                        <a href="<?php echo $item['status'] == 'lost' ? 'lost_items.php' : 'found_items.php'; ?>" 
                           class="btn btn-outline-secondary">
                            <i class="fas fa-arrow-left me-1"></i>Back to List
                        </a>
                    </div>

                    <!-- Item Description -->
                    <div class="mb-4">
                        <h5 class="text-primary"><i class="fas fa-align-left me-2"></i>Description</h5>
                        <p class="card-text lead"><?php echo nl2br(htmlspecialchars($item['description'])); ?></p>
                    </div>

                    <!-- Item Details -->
                    <div class="row">
                        <div class="col-md-6">
                            <div class="card bg-light">
                                <div class="card-body">
                                    <h5 class="card-title text-primary mb-3">
                                        <i class="fas fa-info-circle me-2"></i>Item Details
                                    </h5>
                                    <div class="detail-item">
                                        <strong><i class="fas fa-map-marker-alt text-danger me-2"></i>Location:</strong>
                                        <span class="float-end"><?php echo htmlspecialchars($item['location_found_lost']); ?></span>
                                    </div>
                                    <div class="detail-item">
                                        <strong><i class="fas fa-calendar text-info me-2"></i>Date:</strong>
                                        <span class="float-end"><?php echo htmlspecialchars($item['date_found_lost']); ?></span>
                                    </div>
                                    <div class="detail-item">
                                        <strong><i class="fas fa-user text-success me-2"></i>Reported by:</strong>
                                        <span class="float-end"><?php echo htmlspecialchars($item['username']); ?></span>
                                    </div>
                                    <div class="detail-item">
                                        <strong><i class="fas fa-flag text-warning me-2"></i>Status:</strong>
                                        <span class="float-end badge bg-<?php 
                                            echo $item['status'] == 'lost' ? 'danger' : 
                                                 ($item['status'] == 'found' ? 'success' : 'primary'); 
                                        ?>">
                                            <?php echo ucfirst($item['status']); ?>
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Sidebar Actions -->
        <div class="col-lg-4">
            <!-- Contact Information -->
            <div class="card contact-card">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0"><i class="fas fa-envelope me-2"></i>Contact Reporter</h5>
                </div>
                <div class="card-body">
                    <?php if (isLoggedIn()): ?>
                        <div class="text-center mb-3">
                            <i class="fas fa-user-circle fa-3x text-primary mb-2"></i>
                            <h6><?php echo htmlspecialchars($item['username']); ?></h6>
                        </div>
                        <p><strong><i class="fas fa-envelope me-2"></i>Email:</strong></p>
                        <div class="alert alert-info">
                            <i class="fas fa-at me-2"></i><?php echo htmlspecialchars($item['email']); ?>
                        </div>
                        <p class="small text-muted">
                            <i class="fas fa-info-circle me-1"></i>
                            Please contact the reporter directly to inquire about this item.
                        </p>
                    <?php else: ?>
                        <div class="alert alert-warning text-center">
                            <i class="fas fa-lock fa-2x mb-3"></i>
                            <h6>Login Required</h6>
                            <p class="mb-2">Please login to view contact information.</p>
                            <a href="login.php" class="btn btn-warning btn-sm">
                                <i class="fas fa-sign-in-alt me-1"></i>Login Now
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Claim Section -->
            <?php if (isLoggedIn() && $_SESSION['user_id'] != $item['user_id'] && $item['status'] != 'claimed'): ?>
                <div class="card mt-4">
                    <div class="card-header bg-success text-white">
                        <h5 class="mb-0"><i class="fas fa-hand-holding-heart me-2"></i>Claim This Item</h5>
                    </div>
                    <div class="card-body">
                        <?php if (!$user_claimed): ?>
                            <p>If this is your item, you can file a claim to get it back.</p>
                            <form method="POST" action="handle_claim.php">
                                <input type="hidden" name="item_id" value="<?php echo $item_id; ?>">
                                <div class="mb-3">
                                    <label for="claim_description" class="form-label">
                                        <strong>Why do you think this is your item?</strong>
                                    </label>
                                    <textarea class="form-control" id="claim_description" name="claim_description" 
                                              rows="4" required 
                                              placeholder="Please provide details to prove this item belongs to you (e.g., specific marks, contents, purchase details, etc.)"></textarea>
                                    <div class="form-text">
                                        <i class="fas fa-lightbulb me-1"></i>
                                        Be as detailed as possible to help verify your claim.
                                    </div>
                                </div>
                                <button type="submit" class="btn btn-success w-100 action-btn">
                                    <i class="fas fa-paper-plane me-1"></i> Submit Claim Request
                                </button>
                            </form>
                        <?php else: ?>
                            <div class="alert alert-info text-center">
                                <i class="fas fa-clock fa-2x mb-3"></i>
                                <h6>Claim Status</h6>
                                <p class="mb-2">You have already submitted a claim for this item.</p>
                                <span class="badge bg-<?php 
                                    echo $claim_status == 'approved' ? 'success' : 
                                         ($claim_status == 'rejected' ? 'danger' : 'warning'); 
                                ?>">
                                    Status: <?php echo ucfirst($claim_status); ?>
                                </span>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php elseif ($item['status'] == 'claimed'): ?>
                <div class="card mt-4">
                    <div class="card-header bg-success text-white">
                        <h5 class="mb-0"><i class="fas fa-check-circle me-2"></i>Item Status</h5>
                    </div>
                    <div class="card-body text-center">
                        <i class="fas fa-trophy fa-3x text-success mb-3"></i>
                        <h6 class="text-success">Successfully Claimed!</h6>
                        <p class="text-muted">This item has been returned to its rightful owner.</p>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Quick Actions -->
            <div class="card mt-4">
                <div class="card-header bg-secondary text-white">
                    <h5 class="mb-0"><i class="fas fa-bolt me-2"></i>Quick Actions</h5>
                </div>
                <div class="card-body">
                    <div class="d-grid gap-2">
                        <a href="index.php" class="btn btn-outline-primary">
                            <i class="fas fa-home me-1"></i> Back to Home
                        </a>
                        <?php if ($item['status'] == 'lost'): ?>
                            <a href="lost_items.php" class="btn btn-outline-danger">
                                <i class="fas fa-list me-1"></i> View All Lost Items
                            </a>
                        <?php else: ?>
                            <a href="found_items.php" class="btn btn-outline-success">
                                <i class="fas fa-list me-1"></i> View All Found Items
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Footer -->
<footer class="bg-dark text-white mt-5 py-4">
    <div class="container text-center">
        <p>&copy; 2025 UEP Lost and Found Hub. All rights reserved.</p>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>