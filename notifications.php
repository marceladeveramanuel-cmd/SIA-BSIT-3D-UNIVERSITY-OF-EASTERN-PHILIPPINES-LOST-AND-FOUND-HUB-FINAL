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
$total_count = getTotalNotificationCount($user_id);

// Handle mark as read for single notification
if (isset($_GET['mark_as_read']) && isset($_GET['id'])) {
    $notification_id = $_GET['id'];
    if (markNotificationAsRead($notification_id)) {
        header('Location: notifications.php');
        exit();
    }
}

// Mark all as read if requested
if (isset($_GET['mark_all_read'])) {
    if (markAllNotificationsAsRead($user_id)) {
        header('Location: notifications.php?success=all_read');
        exit();
    }
}

// Get all notifications (both read and unread)
$notifications = getUserNotifications($user_id, 50);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifications - UEP Lost and Found Hub</title>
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
            min-height: 100vh;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .notification-container {
            max-width: 900px;
            margin: 0 auto;
        }
        
        .notification-header {
            background: linear-gradient(135deg, var(--accent-pink) 0%, var(--accent-blue) 100%);
            color: white;
            border-radius: 15px 15px 0 0;
            padding: 2rem;
            position: relative;
            overflow: hidden;
        }
        
        .notification-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1000 100" fill="%23ffffff" opacity="0.1"><polygon points="1000,100 1000,0 0,100"/></svg>');
            background-size: cover;
        }
        
        .notification-item {
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            border: none;
            border-left: 5px solid var(--accent-pink);
            margin-bottom: 1px;
            border-radius: 0;
            position: relative;
            overflow: hidden;
            cursor: pointer;
        }
        
        .notification-item::before {
            content: '';
            position: absolute;
            left: 0;
            top: 0;
            bottom: 0;
            width: 0;
            background: linear-gradient(90deg, transparent, rgba(255, 107, 157, 0.1));
            transition: width 0.3s ease;
        }
        
        .notification-item:hover::before {
            width: 100%;
        }
        
        .notification-item:hover {
            transform: translateX(8px);
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            background-color: white;
        }
        
        .notification-unread {
            background: linear-gradient(135deg, #ffffff 0%, var(--light-pink) 100%);
            border-left-color: var(--accent-pink);
            font-weight: 600;
        }
        
        .notification-read {
            background: #ffffff;
            border-left-color: var(--pastel-blue);
            opacity: 0.9;
        }
        
        .notification-type-claim_approved {
            border-left-color: var(--success-green) !important;
        }
        
        .notification-type-claim_rejected {
            border-left-color: var(--danger-red) !important;
        }
        
        .notification-type-new_message {
            border-left-color: var(--info-teal) !important;
        }
        
        .notification-type-system {
            border-left-color: var(--warning-yellow) !important;
        }
        
        .notification-badge {
            font-size: 0.65rem;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .admin-badge {
            background: linear-gradient(135deg, var(--accent-pink) 0%, var(--accent-purple) 100%);
            color: white;
            font-size: 0.7rem;
            padding: 0.2rem 0.5rem;
            border-radius: 15px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .notification-time {
            font-size: 0.75rem;
            color: #6c757d !important;
        }
        
        .empty-state {
            padding: 4rem 2rem;
            text-align: center;
        }
        
        .stats-badge {
            font-size: 0.8rem;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .notification-card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
            overflow: hidden;
            background: white;
        }
        
        .notification-icon {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }
        
        .icon-claim_approved {
            background: linear-gradient(135deg, var(--success-green), #20c997);
            color: white;
        }
        
        .icon-claim_rejected {
            background: linear-gradient(135deg, var(--danger-red), #e83e8c);
            color: white;
        }
        
        .icon-new_message {
            background: linear-gradient(135deg, var(--info-teal), #6f42c1);
            color: white;
        }
        
        .icon-system {
            background: linear-gradient(135deg, var(--warning-yellow), #fd7e14);
            color: white;
        }
        
        .notification-content {
            flex: 1;
        }
        
        .action-buttons .btn {
            border-radius: 20px;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        
        .action-buttons .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.2);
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
            background: linear-gradient(135deg, var(--accent-pink), var(--accent-blue));
            color: white;
            border: none;
            box-shadow: 0 6px 20px rgba(255, 107, 157, 0.4);
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
        }
        
        .floating-btn:hover {
            transform: translateY(-3px) scale(1.1);
            box-shadow: 0 8px 25px rgba(255, 107, 157, 0.6);
            color: white;
        }
        
        .notification-title {
            font-size: 1.1rem;
            font-weight: 600;
            color: var(--dark-text);
            margin-bottom: 0.5rem;
        }
        
        .notification-message {
            color: var(--dark-text);
            line-height: 1.5;
            margin-bottom: 0.75rem;
        }
        
        .nav-brand {
            font-weight: 700;
            font-size: 1.3rem;
        }
        
        .stats-card {
            background: linear-gradient(135deg, var(--accent-pink), var(--accent-blue));
            color: white;
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        
        /* Expandable notification styles */
        .notification-expandable {
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        }
        
        .notification-preview {
            padding: 1.5rem;
        }
        
        .notification-details {
            max-height: 0;
            overflow: hidden;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            background: linear-gradient(135deg, var(--light-pink), var(--pastel-blue));
        }
        
        .notification-details.expanded {
            max-height: 500px;
            padding: 1.5rem;
            border-top: 1px solid rgba(0,0,0,0.1);
        }
        
        .notification-actions {
            display: flex;
            gap: 0.5rem;
            margin-top: 1rem;
        }
        
        .notification-actions .btn {
            border-radius: 20px;
            font-size: 0.8rem;
            padding: 0.4rem 1rem;
        }
        
        .expand-icon {
            transition: transform 0.3s ease;
        }
        
        .notification-item.expanded .expand-icon {
            transform: rotate(180deg);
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
        
        .notification-item {
            animation: fadeInUp 0.5s ease forwards;
        }
        
        .pulse {
            animation: pulse 2s infinite;
        }
        
        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.05); }
            100% { transform: scale(1); }
        }
        
        .chevron-btn {
            background: none;
            border: none;
            color: #6c757d;
            transition: all 0.3s ease;
            padding: 0.5rem;
        }
        
        .chevron-btn:hover {
            color: var(--accent-pink);
            transform: scale(1.1);
        }
        
        /* Button Colors */
        .btn-success {
            background: linear-gradient(135deg, var(--success-green) 0%, #27ae60 100%);
            border: none;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, var(--accent-blue) 0%, #2980b9 100%);
            border: none;
        }
        
        .btn-outline-secondary {
            color: #6c757d;
            border-color: #6c757d;
        }
        
        .btn-outline-secondary:hover {
            background: #6c757d;
            color: white;
        }
        
        /* Badge Colors */
        .badge.bg-primary {
            background-color: var(--accent-blue) !important;
        }
        
        .badge.bg-secondary {
            background-color: #6c757d !important;
        }
        
        .badge.bg-danger {
            background-color: var(--danger-red) !important;
        }
        
        .badge.bg-success {
            background-color: var(--success-green) !important;
        }
        
        /* Alert Colors */
        .alert-success {
            background: linear-gradient(135deg, var(--pastel-mint), #e9f9ee);
            border-color: var(--success-green);
            color: var(--dark-text);
        }
        
        /* Text Colors */
        .text-muted {
            color: #6c757d !important;
        }
        
        .text-warning {
            color: var(--warning-yellow) !important;
        }
        
        .text-success {
            color: var(--success-green) !important;
        }
        
        /* Navbar */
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
            background-color: rgba(255, 255, 255, 0.1);
        }
        
        /* Footer */
        footer {
            background: var(--dark-bg) !important;
            margin-top: 3rem;
        }
        
        /* Responsive Design */
        @media (max-width: 768px) {
            .notification-preview {
                padding: 1rem;
            }
            
            .stats-card {
                padding: 1rem;
            }
            
            .notification-icon {
                width: 40px;
                height: 40px;
                font-size: 1rem;
            }
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark sticky-top shadow">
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
                                    <a class="dropdown-item position-relative active" href="notifications.php">
                                        <i class="fas fa-bell me-2"></i>Notifications
                                        <?php if ($unread_count > 0): ?>
                                            <span class="position-absolute end-0 me-2 badge bg-danger rounded-pill notification-badge">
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
                        <li class="nav-item"><a class="nav-link" href="login.php"><i class="fas fa-sign-in-alt me-1"></i>Login</a></li>
                        <li class="nav-item"><a class="nav-link" href="register.php"><i class="fas fa-user-plus me-1"></i>Register</a></li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container mt-4 mb-5">
        <div class="notification-container">
            <!-- Stats Card -->
            <div class="stats-card text-center shadow">
                <div class="row align-items-center">
                    <div class="col-md-8 text-start">
                        <h3 class="mb-2"><i class="fas fa-bell me-2"></i>Notification Center</h3>
                        <p class="mb-0 opacity-75">Click on any notification to expand and view details</p>
                    </div>
                    <div class="col-md-4 text-end">
                        <div class="d-inline-block" style="background: rgba(255, 255, 255, 0.2); padding: 1rem; border-radius: 10px;">
                            <h4 class="mb-0 fw-bold"><?php echo $total_count; ?></h4>
                            <small>Total Notifications</small>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Header Actions -->
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h2 class="h4 mb-1 text-dark">Your Notifications</h2>
                    <small class="text-muted">
                        <?php if ($total_count > 0): ?>
                            <span class="badge bg-primary stats-badge me-2"><?php echo $unread_count; ?> unread</span>
                            <span class="badge bg-light text-dark stats-badge"><?php echo $total_count; ?> total</span>
                        <?php else: ?>
                            <span class="text-muted">No notifications yet</span>
                        <?php endif; ?>
                    </small>
                </div>
                <div class="action-buttons">
                    <?php if ($unread_count > 0): ?>
                        <a href="notifications.php?mark_all_read=1" class="btn btn-success btn-sm">
                            <i class="fas fa-check-double me-1"></i>Mark All as Read
                        </a>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Success Message -->
            <?php if (isset($_GET['success']) && $_GET['success'] == 'all_read'): ?>
                <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert">
                    <i class="fas fa-check-circle me-2"></i>
                    <strong>Success!</strong> All notifications have been marked as read.
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <!-- Notifications List -->
            <div class="notification-card">
                <?php if ($notifications && $notifications->num_rows > 0): ?>
                    <div class="list-group list-group-flush">
                        <?php 
                        $counter = 0;
                        while($notification = $notifications->fetch_assoc()): 
                            $counter++;
                        ?>
                            <?php
                            $notification_class = $notification['is_read'] ? 'notification-read' : 'notification-unread';
                            $type_class = 'notification-type-' . $notification['type'];
                            $icon_class = 'icon-' . $notification['type'];
                            
                            // Determine action URL
                            $action_url = !empty($notification['action_url']) ? $notification['action_url'] : null;
                            ?>
                            
                            <div class="notification-expandable <?php echo $notification_class . ' ' . $type_class; ?>"
                                 style="animation-delay: <?php echo $counter * 0.1; ?>s;"
                                 data-notification-id="<?php echo $notification['id']; ?>">
                                
                                <!-- Notification Preview -->
                                <div class="notification-preview d-flex align-items-start" onclick="toggleNotification(this)">
                                    <div class="flex-shrink-0 me-3">
                                        <div class="notification-icon <?php echo $icon_class; ?>">
                                            <?php
                                            switch($notification['type']) {
                                                case 'claim_approved':
                                                    echo '<i class="fas fa-check"></i>';
                                                    break;
                                                case 'claim_rejected':
                                                    echo '<i class="fas fa-times"></i>';
                                                    break;
                                                case 'new_message':
                                                    echo '<i class="fas fa-envelope"></i>';
                                                    break;
                                                default:
                                                    echo '<i class="fas fa-info"></i>';
                                            }
                                            ?>
                                        </div>
                                    </div>
                                    <div class="flex-grow-1 notification-content">
                                        <div class="d-flex justify-content-between align-items-start mb-2">
                                            <h6 class="notification-title mb-0"><?php echo htmlspecialchars($notification['title']); ?></h6>
                                            <div class="d-flex align-items-center">
                                                <?php if (!$notification['is_read']): ?>
                                                    <span class="badge bg-primary me-2 notification-badge">New</span>
                                                <?php else: ?>
                                                    <span class="badge bg-secondary me-2 notification-badge">Read</span>
                                                <?php endif; ?>
                                                <small class="text-muted notification-time me-2">
                                                    <i class="fas fa-clock me-1"></i>
                                                    <?php echo date('M j, Y g:i A', strtotime($notification['created_at'])); ?>
                                                </small>
                                                <button class="chevron-btn">
                                                    <i class="fas fa-chevron-down expand-icon"></i>
                                                </button>
                                            </div>
                                        </div>
                                        <p class="notification-message mb-0 text-truncate"><?php echo htmlspecialchars($notification['message']); ?></p>
                                    </div>
                                </div>
                                
                                <!-- Expanded Details -->
                                <div class="notification-details">
                                    <div class="mb-3">
                                        <h6 class="text-dark mb-2">Full Message:</h6>
                                        <p class="mb-0"><?php echo htmlspecialchars($notification['message']); ?></p>
                                    </div>
                                    
                                    <div class="row mb-3">
                                        <div class="col-md-6">
                                            <small class="text-muted">
                                                <i class="fas fa-tag me-1"></i>
                                                <strong>Type:</strong> 
                                                <?php 
                                                switch($notification['type']) {
                                                    case 'claim_approved': echo 'Claim Approved'; break;
                                                    case 'claim_rejected': echo 'Claim Rejected'; break;
                                                    case 'new_message': echo 'New Message'; break;
                                                    default: echo 'System Notification';
                                                }
                                                ?>
                                            </small>
                                        </div>
                                        <div class="col-md-6">
                                            <small class="text-muted">
                                                <i class="fas fa-calendar me-1"></i>
                                                <strong>Received:</strong> 
                                                <?php echo date('F j, Y \a\t g:i A', strtotime($notification['created_at'])); ?>
                                            </small>
                                        </div>
                                    </div>
                                    
                                    <?php if ($action_url): ?>
                                        <div class="notification-actions">
                                            <a href="<?php echo $action_url; ?>" class="btn btn-primary btn-sm" onclick="markAsRead(<?php echo $notification['id']; ?>)">
                                                <i class="fas fa-external-link-alt me-1"></i>View Details
                                            </a>
                                            <button class="btn btn-outline-secondary btn-sm" onclick="markAsRead(<?php echo $notification['id']; ?>)">
                                                <i class="fas fa-check me-1"></i>Mark as Read
                                            </button>
                                        </div>
                                    <?php else: ?>
                                        <div class="notification-actions">
                                            <button class="btn btn-outline-secondary btn-sm" onclick="markAsRead(<?php echo $notification['id']; ?>)">
                                                <i class="fas fa-check me-1"></i>Mark as Read
                                            </button>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    </div>
                <?php else: ?>
                    <div class="text-center empty-state">
                        <div class="mb-4">
                            <i class="fas fa-bell-slash fa-4x text-muted mb-3 opacity-50"></i>
                        </div>
                        <h4 class="text-muted mb-3">No notifications yet</h4>
                        <p class="text-muted mb-4">When you receive notifications, they will appear here.<br>Stay tuned for updates on your claims and items.</p>
                        <a href="index.php" class="btn btn-primary px-4">
                            <i class="fas fa-home me-2"></i>Back to Home
                        </a>
                    </div>
                <?php endif; ?>
            </div>
            
            <?php if ($notifications && $notifications->num_rows > 0): ?>
                <div class="text-center mt-4">
                    <small class="text-muted">
                        <i class="fas fa-info-circle me-1"></i>
                        Click on any notification to expand and view details • 
                        <?php echo $unread_count; ?> unread • <?php echo $total_count; ?> total
                    </small>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Floating Action Button -->
    <div class="floating-action">
        <a href="index.php" class="floating-btn" title="Back to Home">
            <i class="fas fa-home"></i>
        </a>
    </div>

    <footer class="text-white py-4 mt-5">
        <div class="container text-center">
            <p class="mb-0">
                <i class="fas fa-search-location me-2"></i>
                UEP Lost and Found Hub &copy; 2025. All rights reserved.
            </p>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Toggle notification expansion
        function toggleNotification(element) {
            const notificationItem = element.closest('.notification-expandable');
            const detailsSection = notificationItem.querySelector('.notification-details');
            const isExpanded = notificationItem.classList.contains('expanded');
            
            // Close all other notifications
            document.querySelectorAll('.notification-expandable.expanded').forEach(item => {
                if (item !== notificationItem) {
                    item.classList.remove('expanded');
                    item.querySelector('.notification-details').classList.remove('expanded');
                }
            });
            
            // Toggle current notification
            if (!isExpanded) {
                notificationItem.classList.add('expanded');
                detailsSection.classList.add('expanded');
                
                // Mark as read when expanded (if unread)
                if (notificationItem.classList.contains('notification-unread')) {
                    markAsRead(notificationItem.dataset.notificationId);
                }
            } else {
                notificationItem.classList.remove('expanded');
                detailsSection.classList.remove('expanded');
            }
        }
        
        // Mark notification as read
        function markAsRead(notificationId) {
            fetch(`mark_notification_read.php?id=${notificationId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const notificationItem = document.querySelector(`[data-notification-id="${notificationId}"]`);
                        if (notificationItem) {
                            // Update visual state
                            notificationItem.classList.remove('notification-unread');
                            notificationItem.classList.add('notification-read');
                            
                            // Update badge
                            const badge = notificationItem.querySelector('.badge.bg-primary');
                            if (badge) {
                                badge.textContent = 'Read';
                                badge.className = 'badge bg-secondary me-2 notification-badge';
                            }
                            
                            // Update notification count
                            updateNotificationCount();
                        }
                    }
                })
                .catch(error => console.error('Error:', error));
        }
        
        // Update notification count in navbar
        function updateNotificationCount() {
            fetch('check_notifications.php')
                .then(response => response.json())
                .then(data => {
                    const badges = document.querySelectorAll('.notification-badge:not(.stats-badge)');
                    badges.forEach(badge => {
                        if (data.unread_count > 0) {
                            badge.textContent = data.unread_count;
                            badge.style.display = 'inline-block';
                            if (badge.classList.contains('pulse')) {
                                badge.classList.add('pulse');
                            }
                        } else {
                            badge.style.display = 'none';
                            badge.classList.remove('pulse');
                        }
                    });
                    
                    // Update stats badge
                    const statsBadge = document.querySelector('.stats-badge.bg-primary');
                    if (statsBadge) {
                        statsBadge.textContent = data.unread_count + ' unread';
                    }
                })
                .catch(error => console.error('Error updating notification count:', error));
        }
        
        // Add smooth animations
        document.addEventListener('DOMContentLoaded', function() {
            const cards = document.querySelectorAll('.notification-card');
            cards.forEach(card => {
                card.style.opacity = '0';
                card.style.transform = 'translateY(20px)';
                
                setTimeout(() => {
                    card.style.transition = 'all 0.6s ease';
                    card.style.opacity = '1';
                    card.style.transform = 'translateY(0)';
                }, 300);
            });
            
            // Real-time notification count update
            setInterval(updateNotificationCount, 30000);
            
            // Add click animation to buttons
            const buttons = document.querySelectorAll('.btn');
            buttons.forEach(button => {
                button.addEventListener('click', function(e) {
                    const btn = e.currentTarget;
                    btn.style.transform = 'scale(0.98)';
                    setTimeout(() => {
                        btn.style.transform = 'scale(1)';
                    }, 150);
                });
            });
        });
    </script>
</body>
</html>