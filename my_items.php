<?php
session_start();
require_once 'database.php';
require_once 'notification_functions.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$is_admin = isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
$unread_count = getUnreadNotificationCount($user_id);

// Check if Category table exists
$category_table_exists = false;
$table_check = $conn->query("SHOW TABLES LIKE 'Category'");
if ($table_check && $table_check->num_rows > 0) {
    $category_table_exists = true;
}

// Helper function to safely get item field
function getItemField($item, $field, $default = '') {
    return isset($item[$field]) && !empty(trim($item[$field])) ? $item[$field] : $default;
}

// Get user's items with pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$items_per_page = 12;
$offset = ($page - 1) * $items_per_page;

// Build query based on category table existence
if ($category_table_exists) {
    $sql = "SELECT i.*, COALESCE(c.name, 'Uncategorized') as category_name 
            FROM Item i 
            LEFT JOIN Category c ON i.category_id = c.id 
            WHERE i.user_id = ? 
            ORDER BY i.created_at DESC 
            LIMIT ? OFFSET ?";
} else {
    $sql = "SELECT i.*, 'Uncategorized' as category_name 
            FROM Item i 
            WHERE i.user_id = ? 
            ORDER BY i.created_at DESC 
            LIMIT ? OFFSET ?";
}

$stmt = $conn->prepare($sql);
$stmt->bind_param("iii", $user_id, $items_per_page, $offset);
$stmt->execute();
$items_result = $stmt->get_result();

// Get total count for pagination
$count_sql = "SELECT COUNT(*) as total FROM Item WHERE user_id = ?";
$count_stmt = $conn->prepare($count_sql);
$count_stmt->bind_param("i", $user_id);
$count_stmt->execute();
$count_result = $count_stmt->get_result();
$total_items = $count_result->fetch_assoc()['total'];
$total_pages = ceil($total_items / $items_per_page);

// Get item counts by status
$status_counts = [
    'lost' => 0,
    'found' => 0,
    'claimed' => 0
];

$status_sql = "SELECT status, COUNT(*) as count FROM Item WHERE user_id = ? GROUP BY status";
$status_stmt = $conn->prepare($status_sql);
$status_stmt->bind_param("i", $user_id);
$status_stmt->execute();
$status_result = $status_stmt->get_result();

while ($row = $status_result->fetch_assoc()) {
    $status_counts[$row['status']] = $row['count'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Items - UEP Lost and Found Hub</title>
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
            --light-bg: #fff9fb;
            --card-shadow: 0 8px 25px rgba(255, 177, 193, 0.15);
            --hover-shadow: 0 12px 35px rgba(255, 177, 193, 0.25);
        }
        
        body {
            background: linear-gradient(135deg, var(--light-pink) 0%, var(--light-blue) 100%);
            min-height: 100vh;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .main-container {
            max-width: 1400px;
            margin: 0 auto;
        }
        
        .stats-card {
            background: linear-gradient(135deg, var(--soft-pink), var(--soft-blue));
            color: #5a5a5a;
            border-radius: 20px;
            padding: 2rem;
            margin-bottom: 2rem;
            position: relative;
            overflow: hidden;
            box-shadow: var(--card-shadow);
            border: 2px solid rgba(255, 255, 255, 0.5);
        }
        
        .stats-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1000 100" fill="%23ffffff" opacity="0.3"><polygon points="1000,100 1000,0 0,100"/></svg>');
            background-size: cover;
        }
        
        .item-card {
            border: none;
            border-radius: 20px;
            box-shadow: var(--card-shadow);
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            overflow: hidden;
            background: rgba(255, 255, 255, 0.9);
            margin-bottom: 1.5rem;
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.5);
        }
        
        .item-card:hover {
            transform: translateY(-8px);
            box-shadow: var(--hover-shadow);
            background: white;
        }
        
        .item-card-img {
            height: 200px;
            object-fit: cover;
            border-radius: 20px 20px 0 0;
            transition: transform 0.3s ease;
        }
        
        .item-card:hover .item-card-img {
            transform: scale(1.05);
        }
        
        .item-card-lost {
            border-top: 4px solid var(--danger-pastel);
        }
        
        .item-card-found {
            border-top: 4px solid var(--success-pastel);
        }
        
        .item-card-claimed {
            border-top: 4px solid var(--pastel-blue);
        }
        
        .status-badge {
            font-size: 0.75rem;
            padding: 0.4rem 0.8rem;
            border-radius: 20px;
            font-weight: 600;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            color: #5a5a5a;
        }
        
        .category-badge {
            background: linear-gradient(135deg, var(--soft-pink), var(--soft-blue));
            color: #5a5a5a;
            font-size: 0.7rem;
            padding: 0.3rem 0.6rem;
            border-radius: 15px;
            font-weight: 500;
        }
        
        .stats-number {
            font-size: 2.5rem;
            font-weight: 700;
            line-height: 1;
            color: #5a5a5a;
        }
        
        .stats-label {
            font-size: 0.9rem;
            opacity: 0.9;
            color: #5a5a5a;
        }
        
        .nav-brand {
            font-weight: 700;
            font-size: 1.3rem;
        }
        
        .admin-badge {
            background: linear-gradient(135deg, var(--deep-pink), var(--deep-blue));
            color: white;
            font-size: 0.7rem;
            padding: 0.2rem 0.5rem;
            border-radius: 15px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .notification-badge {
            font-size: 0.65rem;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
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
        
        .empty-state {
            padding: 4rem 2rem;
            text-align: center;
        }
        
        .floating-action {
            position: fixed;
            bottom: 30px;
            right: 30px;
            z-index: 1000;
        }
        
        .floating-btn {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--soft-pink), var(--soft-blue));
            color: #5a5a5a;
            border: 2px solid white;
            box-shadow: 0 6px 20px rgba(255, 177, 193, 0.4);
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
        }
        
        .floating-btn:hover {
            transform: translateY(-3px) scale(1.1);
            box-shadow: 0 8px 25px rgba(255, 177, 193, 0.6);
            color: #5a5a5a;
        }
        
        .filter-badge {
            cursor: pointer;
            transition: all 0.3s ease;
            border: 2px solid transparent;
        }
        
        .filter-badge:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.2);
        }
        
        .filter-badge.active {
            border-color: var(--soft-pink);
            transform: scale(1.05);
        }
        
        .pagination .page-link {
            border-radius: 15px;
            margin: 0 3px;
            border: 1px solid var(--pastel-pink);
            color: var(--deep-pink);
            font-weight: 500;
            background: white;
        }
        
        .pagination .page-item.active .page-link {
            background: linear-gradient(135deg, var(--soft-pink), var(--soft-blue));
            border: none;
            color: #5a5a5a;
        }
        
        .pagination .page-link:hover {
            background-color: var(--pastel-pink);
        }
        
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .item-card {
            animation: fadeInUp 0.6s ease forwards;
        }
        
        .pulse {
            animation: pulse 2s infinite;
        }
        
        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.05); }
            100% { transform: scale(1); }
        }
        
        .action-btn {
            border-radius: 25px;
            font-weight: 500;
            transition: all 0.3s ease;
            padding: 0.5rem 1.2rem;
            border: 2px solid transparent;
        }
        
        .action-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.15);
        }
        
        .btn-danger {
            background: linear-gradient(135deg, var(--danger-pastel), #ffa8b1);
            border-color: var(--danger-pastel);
            color: #5a5a5a;
        }
        
        .btn-success {
            background: linear-gradient(135deg, var(--success-pastel), #a8e6a8);
            border-color: var(--success-pastel);
            color: #5a5a5a;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, var(--pastel-blue), #c1dfff);
            border-color: var(--pastel-blue);
            color: #5a5a5a;
        }
        
        .btn-outline-primary {
            border-color: var(--pastel-blue);
            color: var(--deep-blue);
        }
        
        .btn-outline-primary:hover {
            background: var(--pastel-blue);
            color: #5a5a5a;
        }
        
        .item-meta {
            font-size: 0.85rem;
            color: #777;
        }
        
        .item-description {
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
            color: #666;
            line-height: 1.5;
        }
        
        .meta-item {
            margin-bottom: 0.4rem;
        }
        
        .navbar-dark.bg-dark {
            background: linear-gradient(135deg, var(--deep-blue), var(--deep-pink)) !important;
        }
        
        .footer-bg {
            background: linear-gradient(135deg, var(--deep-blue), var(--deep-pink)) !important;
        }
        
        .bg-white.bg-opacity-20 {
            background: rgba(255, 255, 255, 0.4) !important;
            backdrop-filter: blur(10px);
        }
        
        .dropdown-menu {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.5);
            box-shadow: var(--card-shadow);
        }
        
        .dropdown-item.active {
            background: linear-gradient(135deg, var(--pastel-pink), var(--pastel-blue));
            color: #5a5a5a;
        }
        
        .text-muted {
            color: #888 !important;
        }
        
        .bg-danger {
            background: linear-gradient(135deg, var(--danger-pastel), #ffa8b1) !important;
        }
        
        .bg-success {
            background: linear-gradient(135deg, var(--success-pastel), #a8e6a8) !important;
        }
        
        .bg-primary {
            background: linear-gradient(135deg, var(--pastel-blue), #c1dfff) !important;
        }
        
        .text-warning {
            color: #ffcc00 !important;
        }
        
        .dropdown-item {
            color: #666;
        }
        
        .dropdown-item:hover {
            background: var(--pastel-pink);
            color: #5a5a5a;
        }
        
        .nav-link {
            color: rgba(255, 255, 255, 0.9) !important;
        }
        
        .nav-link:hover {
            color: white !important;
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark sticky-top shadow">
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
                    <li class="nav-item"><a class="nav-link" href="index.php"><i class="fas fa-home me-1"></i>Home</a></li>
                    <li class="nav-item"><a class="nav-link" href="lost_items.php"><i class="fas fa-exclamation-circle me-1"></i>Lost Items</a></li>
                    <li class="nav-item"><a class="nav-link" href="found_items.php"><i class="fas fa-hand-holding-heart me-1"></i>Found Items</a></li>
                    <li class="nav-item"><a class="nav-link" href="statistics.php"><i class="fas fa-chart-bar me-1"></i>Statistics</a></li>
                </ul>
                
                <ul class="navbar-nav">
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <?php if ($is_admin): ?>
                            <li class="nav-item dropdown">
                                <a class="nav-link dropdown-toggle" href="#" id="adminDropdown" role="button" data-bs-toggle="dropdown">
                                    <i class="fas fa-crown me-1"></i>Admin Panel
                                </a>
                                <ul class="dropdown-menu shadow">
                                    <li><a class="dropdown-item" href="admin.php"><i class="fas fa-tachometer-alt me-2"></i>Dashboard</a></li>
                                    <li><a class="dropdown-item" href="admin_users.php"><i class="fas fa-users me-2"></i>Manage Users</a></li>
                                    <li><a class="dropdown-item" href="admin_items.php"><i class="fas fa-boxes me-2"></i>Manage Items</a></li>
                                </ul>
                            </li>
                        <?php endif; ?>
                        
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle text-warning position-relative" href="#" id="userDropdown" role="button" data-bs-toggle="dropdown">
                                <i class="fas fa-user me-1"></i>
                                <?php echo htmlspecialchars($_SESSION['username']); ?>
                                <?php if ($unread_count > 0): ?>
                                    <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger notification-badge pulse">
                                        <?php echo $unread_count; ?>
                                    </span>
                                <?php endif; ?>
                                <?php if ($is_admin): ?>
                                    <span class="admin-badge ms-1">ADMIN</span>
                                <?php endif; ?>
                            </a>
                            <ul class="dropdown-menu shadow">
                                <li>
                                    <a class="dropdown-item position-relative" href="notifications.php">
                                        <i class="fas fa-bell me-2"></i>Notifications
                                        <?php if ($unread_count > 0): ?>
                                            <span class="position-absolute end-0 me-2 badge bg-danger rounded-pill notification-badge">
                                                <?php echo $unread_count; ?>
                                            </span>
                                        <?php endif; ?>
                                    </a>
                                </li>
                                <li><a class="dropdown-item active" href="my_items.php"><i class="fas fa-list me-2"></i>My Items</a></li>
                                <li><a class="dropdown-item" href="profile.php"><i class="fas fa-user-circle me-2"></i>My Profile</a></li>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item" href="logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
                            </ul>
                        </li>
                    <?php else: ?>
                        <li class="nav-item"><a class="nav-link" href="login.php"><i class="fas fa-sign-in-alt me-1"></i>Login</a></li>
                        <li class="nav-item"><a class="nav-link" href="register.php"><i class="fas fa-user-plus me-1"></i>Register</a></li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container mt-4 mb-5">
        <div class="main-container">
            <!-- Stats Header -->
            <div class="stats-card text-center">
                <div class="row align-items-center">
                    <div class="col-md-8 text-start">
                        <h1 class="mb-2"><i class="fas fa-box-open me-2"></i>My Items</h1>
                        <p class="mb-0 opacity-75">Manage and track all your reported lost and found items</p>
                    </div>
                    <div class="col-md-4">
                        <div class="row text-center">
                            <div class="col-4">
                                <div class="bg-white bg-opacity-20 p-2 rounded">
                                    <div class="stats-number"><?php echo $status_counts['lost']; ?></div>
                                    <div class="stats-label">Lost Items</div>
                                </div>
                            </div>
                            <div class="col-4">
                                <div class="bg-white bg-opacity-20 p-2 rounded">
                                    <div class="stats-number"><?php echo $status_counts['found']; ?></div>
                                    <div class="stats-label">Found Items</div>
                                </div>
                            </div>
                            <div class="col-4">
                                <div class="bg-white bg-opacity-20 p-2 rounded">
                                    <div class="stats-number"><?php echo $status_counts['claimed']; ?></div>
                                    <div class="stats-label">Claimed</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h2 class="h4 mb-1 section-title">Your Reported Items</h2>
                    <small class="text-muted">
                        <?php if ($total_items > 0): ?>
                            Showing <?php echo min($items_per_page, $items_result->num_rows); ?> of <?php echo $total_items; ?> items
                        <?php else: ?>
                            No items reported yet
                        <?php endif; ?>
                    </small>
                </div>
                <div class="action-buttons">
                    <a href="report_lost.php" class="btn btn-danger action-btn">
                        <i class="fas fa-exclamation-circle me-1"></i>Report Lost
                    </a>
                    <a href="report_found.php" class="btn btn-success action-btn ms-2">
                        <i class="fas fa-hand-holding-heart me-1"></i>Report Found
                    </a>
                </div>
            </div>

            <!-- Items Grid -->
            <?php if ($items_result && $items_result->num_rows > 0): ?>
                <div class="row">
                    <?php while($item = $items_result->fetch_assoc()): ?>
                        <?php
                        $status_class = '';
                        $status_badge_class = '';
                        $status_icon = '';
                        
                        switch($item['status']) {
                            case 'lost':
                                $status_class = 'item-card-lost';
                                $status_badge_class = 'bg-danger';
                                $status_icon = 'fa-exclamation-circle';
                                break;
                            case 'found':
                                $status_class = 'item-card-found';
                                $status_badge_class = 'bg-success';
                                $status_icon = 'fa-hand-holding-heart';
                                break;
                            case 'claimed':
                                $status_class = 'item-card-claimed';
                                $status_badge_class = 'bg-primary';
                                $status_icon = 'fa-check-circle';
                                break;
                        }
                        
                        // Safely get fields
                        $location = getItemField($item, 'location');
                        $dateLost = getItemField($item, 'date_lost');
                        $dateFound = getItemField($item, 'date_found');
                        ?>
                        
                        <div class="col-xl-3 col-lg-4 col-md-6 mb-4">
                            <div class="card h-100 item-card <?php echo $status_class; ?>">
                                <div class="position-relative overflow-hidden">
                                    <img src="<?php echo $item['image'] ? 'uploads/' . htmlspecialchars($item['image']) : 'https://via.placeholder.com/300x200/f8f4ff/ffb3c6?text=No+Image'; ?>" 
                                         class="card-img-top item-card-img" 
                                         alt="<?php echo htmlspecialchars($item['title']); ?>"
                                         onerror="this.src='https://via.placeholder.com/300x200/f8f4ff/ffb3c6?text=Image+Error'">
                                    <div class="position-absolute top-0 end-0 m-3">
                                        <span class="status-badge <?php echo $status_badge_class; ?>">
                                            <i class="fas <?php echo $status_icon; ?> me-1"></i>
                                            <?php echo ucfirst($item['status']); ?>
                                        </span>
                                    </div>
                                </div>
                                
                                <div class="card-body d-flex flex-column">
                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                        <h5 class="card-title mb-0"><?php echo htmlspecialchars($item['title']); ?></h5>
                                        <span class="category-badge"><?php echo htmlspecialchars($item['category_name']); ?></span>
                                    </div>
                                    
                                    <p class="card-text item-description flex-grow-1">
                                        <?php echo htmlspecialchars($item['description']); ?>
                                    </p>
                                    
                                    <div class="item-meta mb-3">
                                        <div class="meta-item">
                                            <i class="fas fa-calendar me-1"></i>
                                            Reported: <?php echo date('M j, Y', strtotime($item['created_at'])); ?>
                                        </div>
                                        
                                        <?php if ($location): ?>
                                            <div class="meta-item">
                                                <i class="fas fa-map-marker-alt me-1"></i>
                                                <?php echo htmlspecialchars($location); ?>
                                            </div>
                                        <?php endif; ?>
                                        
                                        <?php if ($dateLost && $dateLost != '0000-00-00'): ?>
                                            <div class="meta-item">
                                                <i class="fas fa-calendar-times me-1"></i>
                                                Lost: <?php echo date('M j, Y', strtotime($dateLost)); ?>
                                            </div>
                                        <?php endif; ?>
                                        
                                        <?php if ($dateFound && $dateFound != '0000-00-00'): ?>
                                            <div class="meta-item">
                                                <i class="fas fa-calendar-check me-1"></i>
                                                Found: <?php echo date('M j, Y', strtotime($dateFound)); ?>
                                            </div>
                                        <?php endif; ?>
                                        
                                        <?php if (isset($item['updated_at']) && $item['updated_at'] != $item['created_at']): ?>
                                            <div class="meta-item">
                                                <i class="fas fa-sync me-1"></i>
                                                Updated: <?php echo date('M j, Y', strtotime($item['updated_at'])); ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <div class="mt-auto">
                                        <div class="d-grid gap-2">
                                            <a href="item_details.php?id=<?php echo $item['id']; ?>" class="btn btn-outline-primary btn-sm">
                                                <i class="fas fa-eye me-1"></i>View Details
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>

                <!-- Pagination -->
                <?php if ($total_pages > 1): ?>
                    <nav aria-label="Items pagination" class="mt-5">
                        <ul class="pagination justify-content-center">
                            <?php if ($page > 1): ?>
                                <li class="page-item">
                                    <a class="page-link" href="?page=<?php echo $page - 1; ?>" aria-label="Previous">
                                        <i class="fas fa-chevron-left"></i>
                                    </a>
                                </li>
                            <?php endif; ?>
                            
                            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                    <a class="page-link" href="?page=<?php echo $i; ?>"><?php echo $i; ?></a>
                                </li>
                            <?php endfor; ?>
                            
                            <?php if ($page < $total_pages): ?>
                                <li class="page-item">
                                    <a class="page-link" href="?page=<?php echo $page + 1; ?>" aria-label="Next">
                                        <i class="fas fa-chevron-right"></i>
                                    </a>
                                </li>
                            <?php endif; ?>
                        </ul>
                    </nav>
                <?php endif; ?>
                
            <?php else: ?>
                <div class="text-center empty-state">
                    <div class="mb-4">
                        <i class="fas fa-box-open fa-4x text-muted mb-3 opacity-50"></i>
                    </div>
                    <h3 class="text-muted mb-3">No Items Reported Yet</h3>
                    <p class="text-muted mb-4">Start by reporting your first lost or found item to help others in the community.</p>
                    <div class="d-flex justify-content-center gap-3">
                        <a href="report_lost.php" class="btn btn-danger btn-lg px-4">
                            <i class="fas fa-exclamation-circle me-2"></i>Report Lost Item
                        </a>
                        <a href="report_found.php" class="btn btn-success btn-lg px-4">
                            <i class="fas fa-hand-holding-heart me-2"></i>Report Found Item
                        </a>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Floating Action Button -->
    <div class="floating-action">
        <a href="report_lost.php" class="floating-btn" title="Report Lost Item">
            <i class="fas fa-plus"></i>
        </a>
    </div>

    <footer class="footer-bg text-white py-4 mt-5">
        <div class="container text-center">
            <p class="mb-0">
                <i class="fas fa-search-location me-2"></i>
                UEP Lost and Found Hub &copy; 2025. All rights reserved.
            </p>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Add smooth animations
        document.addEventListener('DOMContentLoaded', function() {
            // Animate cards on load
            const cards = document.querySelectorAll('.item-card');
            cards.forEach((card, index) => {
                card.style.opacity = '0';
                card.style.transform = 'translateY(30px)';
                
                setTimeout(() => {
                    card.style.transition = 'all 0.6s ease';
                    card.style.opacity = '1';
                    card.style.transform = 'translateY(0)';
                }, index * 100);
            });
            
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
        
        // Real-time notification count update
        function updateNotificationCount() {
            fetch('check_notifications.php')
                .then(response => response.json())
                .then(data => {
                    const badges = document.querySelectorAll('.notification-badge');
                    badges.forEach(badge => {
                        if (data.unread_count > 0) {
                            badge.textContent = data.unread_count;
                            badge.style.display = 'inline-block';
                            if (!badge.classList.contains('pulse')) {
                                badge.classList.add('pulse');
                            }
                        } else {
                            badge.style.display = 'none';
                            badge.classList.remove('pulse');
                        }
                    });
                })
                .catch(error => console.error('Error updating notification count:', error));
        }
        
        // Update notification count every 30 seconds
        setInterval(updateNotificationCount, 30000);
    </script>
</body>
</html>