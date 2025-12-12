<?php
// UEP Lost and Found Hub - Guidelines Page
// File: guidelines.php
session_start();
require_once 'database.php';

// Check if user is admin
$is_admin = isset($_SESSION['role']) && $_SESSION['role'] === 'admin';

// Get unread notification count for logged-in users
$unread_count = 0;
if (isset($_SESSION['user_id']) && file_exists('notification_functions.php')) {
    require_once 'notification_functions.php';
    $user_id = $_SESSION['user_id'];
    $unread_count = getUnreadNotificationCount($user_id);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Guidelines - UEP Lost and Found Hub</title>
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
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }
        
        .main-content {
            flex: 1;
        }
        
        .hero-section {
            background: linear-gradient(135deg, var(--accent-pink) 0%, var(--accent-blue) 100%);
            color: white;
            padding: 5rem 0 4rem;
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
        
        .floating-icon {
            animation: float 3s ease-in-out infinite;
        }
        
        @keyframes float {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-10px); }
        }
        
        .footer-link {
            color: rgba(255, 255, 255, 0.7) !important;
            text-decoration: none;
            transition: all 0.3s ease;
        }
        
        .footer-link:hover {
            color: var(--accent-pink) !important;
            padding-left: 5px;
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
        
        .text-primary {
            color: var(--accent-blue) !important;
        }
        
        .text-danger {
            color: var(--danger-red) !important;
        }
        
        .text-success {
            color: var(--success-green) !important;
        }
        
        .text-info {
            color: var(--accent-blue) !important;
        }
        
        .text-warning {
            color: var(--warning-yellow) !important;
        }
        
        .guideline-card {
            border-left: 4px solid;
            transition: all 0.3s ease;
        }
        
        .guideline-card:hover {
            transform: translateX(5px);
        }
        
        .guideline-card.pink {
            border-left-color: var(--accent-pink);
            background: linear-gradient(135deg, var(--pastel-pink) 0%, #fff0f5 100%);
        }
        
        .guideline-card.blue {
            border-left-color: var(--accent-blue);
            background: linear-gradient(135deg, var(--pastel-blue) 0%, #f0f8ff 100%);
        }
        
        .guideline-card.purple {
            border-left-color: var(--accent-purple);
            background: linear-gradient(135deg, var(--pastel-lavender) 0%, #f5f0ff 100%);
        }
        
        .guideline-card.green {
            border-left-color: var(--success-green);
            background: linear-gradient(135deg, var(--pastel-mint) 0%, #f0fff5 100%);
        }
        
        .section-number {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 40px;
            height: 40px;
            background: linear-gradient(135deg, var(--accent-blue) 0%, var(--accent-purple) 100%);
            color: white;
            border-radius: 50%;
            font-weight: bold;
            margin-right: 10px;
        }
        
        .timeline {
            position: relative;
            padding-left: 30px;
        }
        
        .timeline-step {
            position: relative;
            margin-bottom: 30px;
        }
        
        .timeline-step-circle {
            position: absolute;
            left: -40px;
            width: 30px;
            height: 30px;
            border-radius: 50%;
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            background: linear-gradient(135deg, var(--accent-blue) 0%, var(--accent-purple) 100%);
        }
        
        .timeline-step-content {
            padding: 15px;
            background: white;
            border-radius: 10px;
            border-left: 3px solid var(--accent-blue);
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
        }
        
        .nav-tabs .nav-link {
            color: var(--dark-text);
            border: none;
            border-bottom: 3px solid transparent;
            margin: 0 5px;
        }
        
        .nav-tabs .nav-link.active {
            color: var(--accent-blue);
            border-bottom: 3px solid var(--accent-blue);
            background: transparent;
        }
        
        .sticky-sidebar {
            position: sticky;
            top: 20px;
        }
        
        @media (max-width: 768px) {
            .uep-logo-background {
                max-width: 300px;
                width: 70%;
                top: 50%;
                transform: translate(-50%, -50%);
            }
            
            .hero-section {
                padding: 4rem 0 3rem;
            }
            
            .sticky-sidebar {
                position: static;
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
        
        @media print {
            .navbar, .hero-section, .sticky-sidebar, button, .alert, .accordion-button {
                display: none !important;
            }
            .card {
                border: 1px solid #000 !important;
                box-shadow: none !important;
                margin-bottom: 20px !important;
            }
            .card-header {
                background: #f8f9fa !important;
                color: #000 !important;
                border-bottom: 2px solid #000 !important;
            }
            .section-number {
                background: #000 !important;
                color: white !important;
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
                        <a class="nav-link" href="index.php">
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
                    <!-- FAQ, Guidelines, and Contact links removed from top navigation as requested -->
                    <li class="nav-item">
                        <a class="nav-link active" href="guidelines.php">
                            <i class="fas fa-book me-1"></i>Guidelines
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
                                    <li><a class="dropdown-item" href="admin_contact.php"><i class="fas fa-comments me-2"></i>Manage Contact Messages</a></li>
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
                                <li><a class="dropdown-item" href="contact.php?view=all"><i class="fas fa-comments me-2"></i>My Messages</a></li>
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
        <!-- UEP Logo in Background -->
        <img src="ueplogo5.png" alt="UEP Logo" class="uep-logo-background">
        
        <div class="container text-center position-relative hero-content">
            <div class="floating-icon">
                <i class="fas fa-book fa-4x mb-4 opacity-100"></i>
            </div>
            <h1 class="display-4 fw-bold mb-3">Guidelines</h1>
            <p class="lead fs-4 mb-4">Official rules and procedures for using the Lost and Found System</p>
            <div class="alert alert-light bg-white bg-opacity-25 d-inline-block px-4 py-2">
                <i class="fas fa-info-circle me-2"></i>
                All users must read and agree to these guidelines before using the system
            </div>
        </div>
    </div>

    <!-- Main Content -->
    <div class="container main-content">
        <div class="row">
            <!-- Sidebar Navigation -->
            <div class="col-lg-3 mb-4">
                <div class="card sticky-sidebar">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0"><i class="fas fa-list me-2"></i>Quick Navigation</h5>
                    </div>
                    <div class="card-body p-0">
                        <div class="list-group list-group-flush">
                            <a href="#overview" class="list-group-item list-group-item-action">
                                <i class="fas fa-eye me-2 text-primary"></i>Overview
                            </a>
                            <a href="#roles" class="list-group-item list-group-item-action">
                                <i class="fas fa-users me-2 text-info"></i>User Roles
                            </a>
                            <a href="#reporting" class="list-group-item list-group-item-action">
                                <i class="fas fa-flag me-2 text-warning"></i>Reporting Items
                            </a>
                            <a href="#matching" class="list-group-item list-group-item-action">
                                <i class="fas fa-exchange-alt me-2 text-success"></i>Matching Process
                            </a>
                            <a href="#claiming" class="list-group-item list-group-item-action">
                                <i class="fas fa-handshake me-2 text-purple"></i>Claiming Process
                            </a>
                            <a href="#privacy" class="list-group-item list-group-item-action">
                                <i class="fas fa-shield-alt me-2 text-danger"></i>Data Privacy
                            </a>
                            <a href="#storage" class="list-group-item list-group-item-action">
                                <i class="fas fa-box me-2 text-secondary"></i>Storage Policy
                            </a>
                            <a href="#terms" class="list-group-item list-group-item-action">
                                <i class="fas fa-file-contract me-2 text-dark"></i>Terms of Use
                            </a>
                        </div>
                    </div>
                    <div class="card-footer text-center">
                        <button onclick="window.print()" class="btn btn-outline-primary btn-sm w-100">
                            <i class="fas fa-print me-2"></i>Print Guidelines
                        </button>
                    </div>
                </div>
            </div>

            <!-- Main Content -->
            <div class="col-lg-9">
                <!-- Section 1: Overview -->
                <section id="overview" class="mb-5">
                    <div class="card">
                        <div class="card-header bg-primary text-white">
                            <h3 class="mb-0"><span class="section-number">1</span> Overview</h3>
                        </div>
                        <div class="card-body">
                            <p>The <strong class="text-primary">UEP Lost and Found Hub</strong> is a centralized digital platform designed to facilitate the reporting, tracking, matching, and claiming of lost and found items within the University of the East (UEP) community.</p>
                            
                            <div class="row mt-4">
                                <div class="col-md-4 mb-3">
                                    <div class="card h-100 guideline-card pink">
                                        <div class="card-body text-center">
                                            <i class="fas fa-bullseye fa-3x mb-3 text-pink"></i>
                                            <h5 class="text-dark">Mission</h5>
                                            <p class="text-muted">Improve item recovery rates through digital automation</p>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <div class="card h-100 guideline-card blue">
                                        <div class="card-body text-center">
                                            <i class="fas fa-stream fa-3x mb-3 text-primary"></i>
                                            <h5 class="text-dark">Process</h5>
                                            <p class="text-muted">Streamline administrative workflows for efficiency</p>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <div class="card h-100 guideline-card purple">
                                        <div class="card-body text-center">
                                            <i class="fas fa-user-check fa-3x mb-3 text-purple"></i>
                                            <h5 class="text-dark">Experience</h5>
                                            <p class="text-muted">Enhance user experience with structured processes</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- Section 2: User Roles -->
                <section id="roles" class="mb-5">
                    <div class="card">
                        <div class="card-header bg-info text-white">
                            <h3 class="mb-0"><span class="section-number">2</span> User Roles and Responsibilities</h3>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6 mb-4">
                                    <div class="card h-100">
                                        <div class="card-header bg-pink text-white">
                                            <h5 class="mb-0"><i class="fas fa-user-graduate me-2"></i>General Users</h5>
                                        </div>
                                        <div class="card-body">
                                            <ul class="list-group list-group-flush">
                                                <li class="list-group-item">
                                                    <i class="fas fa-check-circle me-2 text-success"></i>
                                                    Register using valid UEP ID
                                                </li>
                                                <li class="list-group-item">
                                                    <i class="fas fa-check-circle me-2 text-success"></i>
                                                    Report lost or found items accurately
                                                </li>
                                                <li class="list-group-item">
                                                    <i class="fas fa-check-circle me-2 text-success"></i>
                                                    Search for items using filters
                                                </li>
                                                <li class="list-group-item">
                                                    <i class="fas fa-check-circle me-2 text-success"></i>
                                                    Submit claims with proof of ownership
                                                </li>
                                                <li class="list-group-item">
                                                    <i class="fas fa-check-circle me-2 text-success"></i>
                                                    Keep contact information updated
                                                </li>
                                            </ul>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="col-md-6 mb-4">
                                    <div class="card h-100">
                                        <div class="card-header bg-primary text-white">
                                            <h5 class="mb-0"><i class="fas fa-user-shield me-2"></i>Administrators</h5>
                                        </div>
                                        <div class="card-body">
                                            <ul class="list-group list-group-flush">
                                                <li class="list-group-item">
                                                    <i class="fas fa-tasks me-2 text-primary"></i>
                                                    Manage user accounts and verification
                                                </li>
                                                <li class="list-group-item">
                                                    <i class="fas fa-tasks me-2 text-primary"></i>
                                                    Review and approve reports
                                                </li>
                                                <li class="list-group-item">
                                                    <i class="fas fa-tasks me-2 text-primary"></i>
                                                    Perform matching between reports
                                                </li>
                                                <li class="list-group-item">
                                                    <i class="fas fa-tasks me-2 text-primary"></i>
                                                    Verify and process claims
                                                </li>
                                                <li class="list-group-item">
                                                    <i class="fas fa-tasks me-2 text-primary"></i>
                                                    Generate audit reports
                                                </li>
                                            </ul>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- Section 3: Reporting -->
                <section id="reporting" class="mb-5">
                    <div class="card">
                        <div class="card-header bg-warning text-dark">
                            <h3 class="mb-0"><span class="section-number">3</span> Reporting Guidelines</h3>
                        </div>
                        <div class="card-body">
                            <div class="accordion" id="reportingAccordion">
                                <!-- Lost Item Reporting -->
                                <div class="accordion-item">
                                    <h2 class="accordion-header" id="headingLost">
                                        <button class="accordion-button collapsed" type="button" 
                                                data-bs-toggle="collapse" data-bs-target="#collapseLost">
                                            <i class="fas fa-search me-2 text-danger"></i>
                                            <strong>Reporting a Lost Item</strong>
                                        </button>
                                    </h2>
                                    <div id="collapseLost" class="accordion-collapse collapse" 
                                         data-bs-parent="#reportingAccordion">
                                        <div class="accordion-body">
                                            <ol>
                                                <li>Log in to the system</li>
                                                <li>Navigate to <strong>"Report Lost Item"</strong></li>
                                                <li>Fill in all mandatory fields:
                                                    <ul class="mt-2">
                                                        <li>Item Title</li>
                                                        <li>Category</li>
                                                        <li>Description</li>
                                                        <li>Location where item was lost</li>
                                                        <li>Date lost</li>
                                                        <li>Color, brand, and identifying details</li>
                                                    </ul>
                                                </li>
                                                <li>Upload clear photos if available</li>
                                                <li>Submit the report – a <strong>Report ID</strong> will be generated</li>
                                            </ol>
                                            <div class="alert alert-warning mt-3">
                                                <i class="fas fa-exclamation-triangle me-2"></i>
                                                <strong>Tip:</strong> Provide as much detail as possible to increase chances of recovery.
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- Found Item Reporting -->
                                <div class="accordion-item">
                                    <h2 class="accordion-header" id="headingFound">
                                        <button class="accordion-button collapsed" type="button" 
                                                data-bs-toggle="collapse" data-bs-target="#collapseFound">
                                            <i class="fas fa-search-location me-2 text-success"></i>
                                            <strong>Reporting a Found Item</strong>
                                        </button>
                                    </h2>
                                    <div id="collapseFound" class="accordion-collapse collapse" 
                                         data-bs-parent="#reportingAccordion">
                                        <div class="accordion-body">
                                            <ol>
                                                <li>Log in to the system</li>
                                                <li>Navigate to <strong>"Report Found Item"</strong></li>
                                                <li>Provide:
                                                    <ul class="mt-2">
                                                        <li>Where and when the item was found</li>
                                                        <li>Item description and condition</li>
                                                        <li>Current storage location</li>
                                                    </ul>
                                                </li>
                                                <li>Submit the report – item will be logged securely</li>
                                            </ol>
                                            <div class="alert alert-info mt-3">
                                                <i class="fas fa-lightbulb me-2"></i>
                                                <strong>Note:</strong> Found items should be turned over to designated storage areas immediately after reporting.
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- Section 4: Matching -->
                <section id="matching" class="mb-5">
                    <div class="card">
                        <div class="card-header bg-success text-white">
                            <h3 class="mb-0"><span class="section-number">4</span> Matching Process</h3>
                        </div>
                        <div class="card-body">
                            <div class="row align-items-center">
                                <div class="col-md-8">
                                    <h5><i class="fas fa-cogs me-2 text-success"></i>How Matching Works</h5>
                                    <ul class="mt-3">
                                        <li>System automatically suggests matches based on:
                                            <ul>
                                                <li>Category similarity</li>
                                                <li>Description keywords</li>
                                                <li>Location proximity</li>
                                                <li>Date/time correlation</li>
                                            </ul>
                                        </li>
                                        <li class="mt-2">Administrators review and confirm matches</li>
                                        <li>Each match receives a <strong>Match Score</strong> (0–100% confidence)</li>
                                        <li>Users are notified via email/SMS when potential matches are found</li>
                                    </ul>
                                </div>
                                <div class="col-md-4 text-center">
                                    <i class="fas fa-project-diagram fa-5x text-success"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- Section 5: Claiming -->
                <section id="claiming" class="mb-5">
                    <div class="card">
                        <div class="card-header bg-purple text-white">
                            <h3 class="mb-0"><span class="section-number">5</span> Claiming Process</h3>
                        </div>
                        <div class="card-body">
                            <!-- Claiming Steps Timeline -->
                            <div class="timeline">
                                <div class="timeline-step">
                                    <div class="timeline-step-circle">1</div>
                                    <div class="timeline-step-content">
                                        <h5 class="text-primary">Submit Claim</h5>
                                        <p class="text-muted">User submits claim with proof of ownership</p>
                                    </div>
                                </div>
                                <div class="timeline-step">
                                    <div class="timeline-step-circle">2</div>
                                    <div class="timeline-step-content">
                                        <h5 class="text-warning">Admin Review</h5>
                                        <p class="text-muted">Administrator verifies identity and ownership</p>
                                    </div>
                                </div>
                                <div class="timeline-step">
                                    <div class="timeline-step-circle">3</div>
                                    <div class="timeline-step-content">
                                        <h5 class="text-success">Item Retrieval</h5>
                                        <p class="text-muted">Claimant retrieves item with valid ID</p>
                                    </div>
                                </div>
                            </div>

                            <!-- Required Documents -->
                            <div class="card mt-4">
                                <div class="card-header bg-warning text-dark">
                                    <h5 class="mb-0"><i class="fas fa-file-alt me-2"></i>Required for Claim Verification</h5>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <h6><i class="fas fa-id-card me-2 text-primary"></i>Identification</h6>
                                            <ul>
                                                <li>Valid UEP ID Card</li>
                                                <li>Government-issued ID</li>
                                            </ul>
                                        </div>
                                        <div class="col-md-6">
                                            <h6><i class="fas fa-receipt me-2 text-success"></i>Proof of Ownership</h6>
                                            <ul>
                                                <li>Photos of the item</li>
                                                <li>Purchase receipts</li>
                                                <li>Serial numbers</li>
                                                <li>Distinctive markings</li>
                                            </ul>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- Section 6: Privacy -->
                <section id="privacy" class="mb-5">
                    <div class="card">
                        <div class="card-header bg-danger text-white">
                            <h3 class="mb-0"><span class="section-number">6</span> Data Privacy and Security</h3>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <h5><i class="fas fa-user-secret me-2 text-primary"></i>Privacy Protection</h5>
                                    <ul>
                                        <li>Personal data visible only to administrators</li>
                                        <li>Item details are publicly searchable but anonymized</li>
                                        <li>Email and phone numbers are never displayed publicly</li>
                                    </ul>
                                </div>
                                <div class="col-md-6">
                                    <h5><i class="fas fa-shield-alt me-2 text-primary"></i>Security Measures</h5>
                                    <ul>
                                        <li>Encrypted password storage</li>
                                        <li>Secure database connections</li>
                                        <li>Regular security audits</li>
                                        <li>Compliance with Data Privacy Act of 2012</li>
                                    </ul>
                                </div>
                            </div>
                            <div class="alert alert-danger mt-3">
                                <i class="fas fa-ban me-2"></i>
                                <strong>Prohibition:</strong> Users must not misuse others' information. Violations may result in account suspension.
                            </div>
                        </div>
                    </div>
                </section>

                <!-- Section 7: Storage -->
                <section id="storage" class="mb-5">
                    <div class="card">
                        <div class="card-header bg-secondary text-white">
                            <h3 class="mb-0"><span class="section-number">7</span> Storage and Disposal Policy</h3>
                        </div>
                        <div class="card-body">
                            <p>Found items are stored securely for a <strong>minimum of 30 days</strong> from the date of reporting.</p>
                            
                            <h6 class="mt-4">After 30 Days (Unclaimed Items):</h6>
                            <div class="row mt-2">
                                <div class="col-md-3 mb-3">
                                    <div class="card h-100 text-center guideline-card green">
                                        <div class="card-body">
                                            <i class="fas fa-hands-helping fa-2x mb-2 text-success"></i>
                                            <h6>Donation</h6>
                                            <small class="text-muted">To charity organizations</small>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-3 mb-3">
                                    <div class="card h-100 text-center guideline-card blue">
                                        <div class="card-body">
                                            <i class="fas fa-gavel fa-2x mb-2 text-primary"></i>
                                            <h6>Auction</h6>
                                            <small class="text-muted">For university funds</small>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-3 mb-3">
                                    <div class="card h-100 text-center guideline-card pink">
                                        <div class="card-body">
                                            <i class="fas fa-trash-alt fa-2x mb-2 text-danger"></i>
                                            <h6>Disposal</h6>
                                            <small class="text-muted">If perishable or low value</small>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-3 mb-3">
                                    <div class="card h-100 text-center guideline-card purple">
                                        <div class="card-body">
                                            <i class="fas fa-clipboard-list fa-2x mb-2 text-purple"></i>
                                            <h6>Documentation</h6>
                                            <small class="text-muted">All actions logged</small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- Section 8: Terms -->
                <section id="terms" class="mb-5">
                    <div class="card">
                        <div class="card-header bg-dark text-white">
                            <h3 class="mb-0"><span class="section-number">8</span> Terms of Use</h3>
                        </div>
                        <div class="card-body">
                            <p>By using the UEP Lost and Found Hub, users agree to the following terms:</p>
                            <ul>
                                <li>Provide truthful and accurate information</li>
                                <li>Not submit fraudulent claims</li>
                                <li>Respect the privacy of other users</li>
                                <li>The university is not liable for:
                                    <ul>
                                        <li>Lost or damaged items</li>
                                        <li>Unclaimed items</li>
                                        <li>Incorrect matches</li>
                                    </ul>
                                </li>
                                <li>Administrators reserve the right to suspend accounts for violations</li>
                                <li>These terms may be updated without prior notice</li>
                            </ul>
                            
                            <div class="form-check mt-4">
                                <input class="form-check-input" type="checkbox" id="agreeTerms">
                                <label class="form-check-label" for="agreeTerms">
                                    <strong>I have read and agree to the UEP Lost and Found Hub Terms of Use</strong>
                                </label>
                            </div>
                            
                            <button class="btn btn-success mt-3" id="continueBtn" disabled>
                                <i class="fas fa-check-circle me-2"></i>Continue to System
                            </button>
                        </div>
                    </div>
                </section>

                <!-- Footer -->
                <div class="card">
                    <div class="card-footer text-center text-muted">
                        <small>
                            <i class="fas fa-sync-alt me-1"></i>
                            Last Updated: <?php echo date('F d, Y'); ?> | 
                            <i class="fas fa-code me-1"></i>
                            Version: 2.1.0
                        </small>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="bg-dark text-white py-5 mt-5">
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
                        <li class="mb-2"><a href="index.php" class="footer-link"><i class="fas fa-home me-1"></i>Home</a></li>
                        <li class="mb-2"><a href="lost_items.php" class="footer-link"><i class="fas fa-exclamation-circle me-1"></i>Lost Items</a></li>
                        <li class="mb-2"><a href="found_items.php" class="footer-link"><i class="fas fa-hand-holding-heart me-1"></i>Found Items</a></li>
                        <li class="mb-2"><a href="statistics.php" class="footer-link"><i class="fas fa-chart-bar me-1"></i>Statistics</a></li>
                    </ul>
                </div>
                <div class="col-md-3 mb-4">
                    <h6 class="fw-bold">Get Help</h6>
                    <ul class="list-unstyled">
                        <li class="mb-2"><a href="faq.php" class="footer-link"><i class="fas fa-question-circle me-1"></i>FAQ</a></li>
                        <li class="mb-2"><a href="guidelines.php" class="footer-link"><i class="fas fa-book me-1"></i>Guidelines</a></li>
                        <li class="mb-2"><a href="contact.php" class="footer-link"><i class="fas fa-envelope me-1"></i>Contact Us</a></li>
                        <li class="mb-2"><a href="privacy.php" class="footer-link"><i class="fas fa-shield-alt me-1"></i>Privacy Policy</a></li>
                    </ul>
                </div>
                <div class="col-md-3 mb-4">
                    <h6 class="fw-bold">Connect With Us</h6>
                    <div class="d-flex gap-3 mt-3">
                        <a href="#" class="text-white footer-link"><i class="fab fa-facebook fa-lg"></i></a>
                        <a href="#" class="text-white footer-link"><i class="fab fa-twitter fa-lg"></i></a>
                        <a href="#" class="text-white footer-link"><i class="fab fa-instagram fa-lg"></i></a>
                        <a href="#" class="text-white footer-link"><i class="fab fa-linkedin fa-lg"></i></a>
                    </div>
                    <div class="mt-4">
                        <h6 class="fw-bold">Need Immediate Help?</h6>
                        <p class="text-muted small mb-1">Campus Security: (123) 456-7890</p>
                        <p class="text-muted small">Student Affairs: (123) 456-7891</p>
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
        // Terms agreement functionality
        document.getElementById('agreeTerms').addEventListener('change', function() {
            document.getElementById('continueBtn').disabled = !this.checked;
        });
        
        document.getElementById('continueBtn').addEventListener('click', function() {
            localStorage.setItem('uep_lostfound_agreed', 'true');
            window.location.href = 'index.php';
        });
        
        // Smooth scrolling for anchor links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            });
        });
    </script>
</body>
</html>