<?php
session_start();
// Set page title
$page_title = "Privacy Policy - UEP Lost and Found Hub";

// Get user info from session
$is_admin = false;
$unread_count = 0;
if (isset($_SESSION['user_id'])) {
    $is_admin = isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
    
    // Get unread notification count for logged-in users
    if (file_exists('notification_functions.php')) {
        require_once 'notification_functions.php';
        $user_id = $_SESSION['user_id'];
        $unread_count = getUnreadNotificationCount($user_id);
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?></title>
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
        
        .privacy-section-card {
            background: white;
            border-left: 4px solid;
            transition: all 0.3s ease;
        }
        
        .privacy-section-card:hover {
            transform: translateX(5px);
        }
        
        .privacy-section-card.pink {
            border-left-color: var(--accent-pink);
            background: linear-gradient(135deg, var(--pastel-pink) 0%, #fff0f5 100%);
        }
        
        .privacy-section-card.blue {
            border-left-color: var(--accent-blue);
            background: linear-gradient(135deg, var(--pastel-blue) 0%, #f0f8ff 100%);
        }
        
        .privacy-section-card.purple {
            border-left-color: var(--accent-purple);
            background: linear-gradient(135deg, var(--pastel-lavender) 0%, #f5f0ff 100%);
        }
        
        .privacy-section-card.green {
            border-left-color: var(--success-green);
            background: linear-gradient(135deg, var(--pastel-mint) 0%, #f0fff5 100%);
        }
        
        .privacy-icon {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1.5rem;
            font-size: 2rem;
            background: linear-gradient(135deg, var(--accent-blue) 0%, var(--accent-purple) 100%);
            color: white;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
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
        
        /* Privacy Content Styles */
        .privacy-content h3 {
            color: var(--accent-blue);
            margin-top: 2rem;
            margin-bottom: 1rem;
            padding-bottom: 0.5rem;
            border-bottom: 2px solid var(--accent-pink);
        }
        
        .privacy-content h4 {
            color: var(--accent-purple);
            margin-top: 1.5rem;
            margin-bottom: 0.75rem;
        }
        
        .privacy-content ul {
            padding-left: 1.5rem;
            margin-bottom: 1.5rem;
        }
        
        .privacy-content li {
            margin-bottom: 0.5rem;
            line-height: 1.6;
            padding-left: 0.5rem;
        }
        
        .privacy-content p {
            line-height: 1.8;
            margin-bottom: 1rem;
            color: var(--dark-text);
        }
        
        .highlight-box {
            background: linear-gradient(135deg, var(--pastel-pink) 0%, var(--pastel-blue) 100%);
            border-left: 4px solid var(--accent-blue);
            padding: 1.5rem;
            border-radius: 10px;
            margin: 1.5rem 0;
            color: var(--dark-text);
        }
        
        .table-of-contents {
            position: sticky;
            top: 20px;
            border-left: 4px solid var(--accent-blue);
        }
        
        .section-link {
            display: block;
            padding: 0.5rem 1rem;
            margin-bottom: 0.5rem;
            color: var(--dark-text);
            text-decoration: none;
            border-radius: 8px;
            transition: all 0.3s ease;
            border-left: 3px solid transparent;
        }
        
        .section-link:hover {
            background: linear-gradient(135deg, var(--pastel-pink) 0%, var(--pastel-blue) 100%);
            color: var(--accent-blue);
            border-left-color: var(--accent-blue);
            padding-left: 1.25rem;
            transform: translateX(5px);
        }
        
        .section-link.active {
            background: linear-gradient(135deg, var(--pastel-pink) 0%, var(--pastel-blue) 100%);
            color: var(--accent-blue);
            border-left-color: var(--accent-blue);
            font-weight: 600;
        }
        
        .last-updated {
            background: linear-gradient(135deg, var(--pastel-peach) 0%, var(--pastel-mint) 100%);
            border-radius: 15px;
            padding: 1.5rem;
            text-align: center;
            margin-bottom: 2rem;
            border-left: 4px solid var(--accent-pink);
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
            
            .table-of-contents {
                position: static;
                margin-bottom: 2rem;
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
                    <!-- FAQ, Contact, and Privacy links removed from top navigation as requested -->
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
                <i class="fas fa-shield-alt fa-4x mb-4 opacity-100"></i>
            </div>
            <h1 class="display-4 fw-bold mb-3">Privacy Policy</h1>
            <p class="lead fs-4 mb-4">Your privacy and data security are our top priorities</p>
        </div>
    </div>

    <!-- Main Content -->
    <div class="container main-content">
        <div class="row">
            <!-- Table of Contents -->
            <div class="col-lg-3 mb-4">
                <div class="card table-of-contents sticky-sidebar">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0"><i class="fas fa-list me-2"></i>Quick Navigation</h5>
                    </div>
                    <div class="card-body">
                        <nav id="privacy-toc">
                            <a href="#introduction" class="section-link">
                                <i class="fas fa-info-circle me-2"></i>1. Introduction
                            </a>
                            <a href="#collection" class="section-link">
                                <i class="fas fa-database me-2"></i>2. Data Collection
                            </a>
                            <a href="#usage" class="section-link">
                                <i class="fas fa-cogs me-2"></i>3. Data Usage
                            </a>
                            <a href="#security" class="section-link">
                                <i class="fas fa-lock me-2"></i>4. Data Security
                            </a>
                            <a href="#rights" class="section-link">
                                <i class="fas fa-user-shield me-2"></i>5. Your Rights
                            </a>
                            <a href="#contact" class="section-link">
                                <i class="fas fa-envelope me-2"></i>6. Contact Us
                            </a>
                        </nav>
                        
                        <div class="mt-4 text-center">
                            <button onclick="window.print()" class="btn btn-outline-primary btn-sm w-100">
                                <i class="fas fa-print me-2"></i>Print Policy
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Privacy Policy Content -->
            <div class="col-lg-9">
                <!-- Last Updated -->
                <div class="card last-updated">
                    <div class="card-body">
                        <h5 class="fw-bold mb-2"><i class="fas fa-history me-2"></i>Last Updated</h5>
                        <p class="mb-2">This Privacy Policy was last updated on: <strong>January 15, 2025</strong></p>
                        <p class="mb-0 small text-muted">We may update this policy from time to time. Please check this page regularly for updates.</p>
                    </div>
                </div>

                <!-- Introduction Section -->
                <section id="introduction" class="card privacy-section-card pink">
                    <div class="card-body">
                        <div class="text-center mb-4">
                            <div class="privacy-icon">
                                <i class="fas fa-info-circle"></i>
                            </div>
                            <h2 class="fw-bold mb-0"><span class="section-number">1</span> Introduction</h2>
                        </div>
                        
                        <div class="privacy-content">
                            <p>Welcome to the <strong class="text-primary">UEP Lost and Found Hub</strong> ("we", "our", "us"). We are committed to protecting your privacy and ensuring the security of your personal information. This Privacy Policy explains how we collect, use, disclose, and safeguard your information when you use our website and services.</p>
                            
                            <p>By accessing or using the UEP Lost and Found Hub, you agree to the collection and use of information in accordance with this Privacy Policy. If you do not agree with the terms of this Privacy Policy, please do not access the site.</p>
                            
                            <div class="highlight-box">
                                <h5><i class="fas fa-lightbulb me-2"></i>Key Points</h5>
                                <ul class="mb-0">
                                    <li>We only collect necessary information to provide our services</li>
                                    <li>Your data is protected with industry-standard security measures</li>
                                    <li>We never sell your personal information to third parties</li>
                                    <li>You have control over your personal data</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- Data Collection Section -->
                <section id="collection" class="card privacy-section-card blue">
                    <div class="card-body">
                        <div class="text-center mb-4">
                            <div class="privacy-icon">
                                <i class="fas fa-database"></i>
                            </div>
                            <h2 class="fw-bold mb-0"><span class="section-number">2</span> Information We Collect</h2>
                        </div>
                        
                        <div class="privacy-content">
                            <h4>2.1 Personal Information</h4>
                            <p>When you register for an account or use our services, we may collect the following personal information:</p>
                            <ul>
                                <li><strong>Identification Data:</strong> Full name, UEP ID number, email address, phone number</li>
                                <li><strong>Account Information:</strong> Username, password (encrypted), account preferences</li>
                                <li><strong>Contact Information:</strong> Email address, phone number for notifications</li>
                                <li><strong>Role Information:</strong> Student, faculty, staff, or administrator status</li>
                            </ul>
                            
                            <h4>2.2 Item Information</h4>
                            <p>When you report lost or found items, we collect:</p>
                            <ul>
                                <li><strong>Item Details:</strong> Description, category, color, brand, photos</li>
                                <li><strong>Location Information:</strong> Where the item was lost/found, building codes</li>
                                <li><strong>Timestamps:</strong> Date and time of loss/finding, reporting time</li>
                                <li><strong>Status Information:</strong> Item status, claim information, resolution details</li>
                            </ul>
                            
                            <h4>2.3 Technical Information</h4>
                            <p>We automatically collect certain information when you visit our website:</p>
                            <ul>
                                <li><strong>Device Information:</strong> IP address, browser type, operating system</li>
                                <li><strong>Usage Data:</strong> Pages visited, time spent, click patterns</li>
                                <li><strong>Location Data:</strong> General location based on IP address (not precise)</li>
                            </ul>
                        </div>
                    </div>
                </section>

                <!-- Data Usage Section -->
                <section id="usage" class="card privacy-section-card purple">
                    <div class="card-body">
                        <div class="text-center mb-4">
                            <div class="privacy-icon">
                                <i class="fas fa-cogs"></i>
                            </div>
                            <h2 class="fw-bold mb-0"><span class="section-number">3</span> How We Use Your Information</h2>
                        </div>
                        
                        <div class="privacy-content">
                            <p>We use the collected information for the following purposes:</p>
                            
                            <h4>3.1 Service Provision</h4>
                            <ul>
                                <li>To create and manage your user account</li>
                                <li>To facilitate the reporting and tracking of lost and found items</li>
                                <li>To match lost items with found items</li>
                                <li>To process claims and verify ownership</li>
                                <li>To send important notifications about your items</li>
                            </ul>
                            
                            <h4>3.2 Communication</h4>
                            <ul>
                                <li>To respond to your inquiries and provide customer support</li>
                                <li>To send service-related announcements and updates</li>
                                <li>To notify you about matches between lost and found items</li>
                                <li>To send security alerts and account notifications</li>
                            </ul>
                            
                            <h4>3.3 Improvement and Analysis</h4>
                            <ul>
                                <li>To analyze usage patterns and improve our services</li>
                                <li>To develop new features and functionality</li>
                                <li>To monitor system performance and security</li>
                                <li>To generate anonymized statistics and reports</li>
                            </ul>
                        </div>
                    </div>
                </section>

                <!-- Data Security Section -->
                <section id="security" class="card privacy-section-card green">
                    <div class="card-body">
                        <div class="text-center mb-4">
                            <div class="privacy-icon">
                                <i class="fas fa-lock"></i>
                            </div>
                            <h2 class="fw-bold mb-0"><span class="section-number">4</span> Data Security</h2>
                        </div>
                        
                        <div class="privacy-content">
                            <p>We implement appropriate technical and organizational security measures to protect your personal information against unauthorized access, alteration, disclosure, or destruction.</p>
                            
                            <h4>4.1 Security Measures</h4>
                            <ul>
                                <li><strong>Encryption:</strong> All sensitive data is encrypted both in transit (SSL/TLS) and at rest</li>
                                <li><strong>Access Controls:</strong> Strict role-based access controls limit who can view your information</li>
                                <li><strong>Secure Storage:</strong> Data is stored on secure servers with regular backups</li>
                                <li><strong>Regular Audits:</strong> Security audits and vulnerability assessments are conducted regularly</li>
                                <li><strong>Password Protection:</strong> Passwords are hashed using industry-standard algorithms</li>
                            </ul>
                            
                            <h4>4.2 User Responsibilities</h4>
                            <p>While we strive to protect your information, you also play a role in keeping your data secure:</p>
                            <ul>
                                <li>Choose strong, unique passwords for your account</li>
                                <li>Do not share your login credentials with others</li>
                                <li>Log out of your account when using shared devices</li>
                                <li>Keep your contact information up to date</li>
                                <li>Report any suspicious activity immediately</li>
                            </ul>
                        </div>
                    </div>
                </section>

                <!-- Your Rights Section -->
                <section id="rights" class="card privacy-section-card pink">
                    <div class="card-body">
                        <div class="text-center mb-4">
                            <div class="privacy-icon">
                                <i class="fas fa-user-shield"></i>
                            </div>
                            <h2 class="fw-bold mb-0"><span class="section-number">5</span> Your Data Protection Rights</h2>
                        </div>
                        
                        <div class="privacy-content">
                            <p>Depending on your location, you may have certain rights regarding your personal information:</p>
                            
                            <h4>5.1 Access and Portability</h4>
                            <ul>
                                <li><strong>Right to Access:</strong> You can request copies of your personal data</li>
                                <li><strong>Right to Portability:</strong> You can request transfer of your data to another organization</li>
                            </ul>
                            
                            <h4>5.2 Correction and Deletion</h4>
                            <ul>
                                <li><strong>Right to Rectification:</strong> You can request correction of inaccurate data</li>
                                <li><strong>Right to Erasure:</strong> You can request deletion of your personal data under certain conditions</li>
                            </ul>
                            
                            <h4>5.3 Restriction and Objection</h4>
                            <ul>
                                <li><strong>Right to Restrict Processing:</strong> You can request restriction of processing under certain conditions</li>
                                <li><strong>Right to Object:</strong> You can object to our processing of your personal data</li>
                            </ul>
                            
                            <div class="highlight-box">
                                <h5><i class="fas fa-user-check me-2"></i>How to Exercise Your Rights</h5>
                                <p class="mb-0">To exercise any of these rights, please contact us using the information provided in the "Contact Us" section below. We will respond to your request within 30 days.</p>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- Contact Us Section -->
                <section id="contact" class="card privacy-section-card blue">
                    <div class="card-body">
                        <div class="text-center mb-4">
                            <div class="privacy-icon">
                                <i class="fas fa-envelope"></i>
                            </div>
                            <h2 class="fw-bold mb-0"><span class="section-number">6</span> Contact Us</h2>
                        </div>
                        
                        <div class="privacy-content">
                            <p>If you have any questions, concerns, or requests regarding this Privacy Policy or our privacy practices, please contact us:</p>
                            
                            <h4>6.1 Data Protection Officer</h4>
                            <ul>
                                <li><strong>Email:</strong> privacy@ueplostandfound.edu.ph</li>
                                <li><strong>Phone:</strong> (02) 1234-5678 ext. 890</li>
                                <li><strong>Address:</strong> Student Services Building, Room 205, UEP Campus</li>
                                <li><strong>Hours:</strong> Monday-Friday, 8:00 AM - 5:00 PM</li>
                            </ul>
                            
                            <h4>6.2 Response Time</h4>
                            <p>We strive to respond to all privacy-related inquiries within 48 hours. For data subject requests (access, correction, deletion), we will respond within 30 days as required by applicable laws.</p>
                            
                            <p class="mt-4 text-center">
                                <a href="contact.php" class="btn btn-primary btn-lg">
                                    <i class="fas fa-envelope me-2"></i>Contact Our Privacy Team
                                </a>
                            </p>
                        </div>
                    </div>
                </section>

                <!-- Acknowledgement -->
                <div class="card last-updated">
                    <div class="card-body">
                        <h5 class="fw-bold mb-3"><i class="fas fa-check-circle me-2"></i>Acknowledgement</h5>
                        <p class="mb-2">By using the UEP Lost and Found Hub, you acknowledge that you have read and understood this Privacy Policy.</p>
                        <p class="mb-0 small text-muted">This Privacy Policy is compliant with the Data Privacy Act of 2012 (Republic Act No. 10173) and other applicable data protection laws.</p>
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
        document.addEventListener('DOMContentLoaded', function() {
            // Smooth scrolling for table of contents links
            document.querySelectorAll('.section-link').forEach(link => {
                link.addEventListener('click', function(e) {
                    e.preventDefault();
                    const targetId = this.getAttribute('href');
                    const targetElement = document.querySelector(targetId);
                    
                    if (targetElement) {
                        // Update active state
                        document.querySelectorAll('.section-link').forEach(item => {
                            item.classList.remove('active');
                        });
                        this.classList.add('active');
                        
                        // Smooth scroll to target
                        window.scrollTo({
                            top: targetElement.offsetTop - 100,
                            behavior: 'smooth'
                        });
                    }
                });
            });
            
            // Update active section based on scroll position
            function updateActiveSection() {
                const sections = document.querySelectorAll('section[id]');
                const scrollPosition = window.scrollY + 150;
                
                sections.forEach(section => {
                    const sectionTop = section.offsetTop;
                    const sectionHeight = section.clientHeight;
                    const sectionId = section.getAttribute('id');
                    
                    if (scrollPosition >= sectionTop && scrollPosition < sectionTop + sectionHeight) {
                        document.querySelectorAll('.section-link').forEach(link => {
                            link.classList.remove('active');
                            if (link.getAttribute('href') === `#${sectionId}`) {
                                link.classList.add('active');
                            }
                        });
                    }
                });
            }
            
            // Update active section on scroll
            window.addEventListener('scroll', updateActiveSection);
            updateActiveSection(); // Initial call
            
            // Print functionality
            const printButton = document.querySelector('button[onclick="window.print()"]');
            if (printButton) {
                printButton.addEventListener('click', function() {
                    window.print();
                });
            }
        });
    </script>
</body>
</html>