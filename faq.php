<?php
session_start();
require_once 'database.php';
require_once 'notification_functions.php';

// Check if user is admin
$is_admin = isset($_SESSION['role']) && $_SESSION['role'] === 'admin';

// Check if Category table exists
$category_table_exists = false;
$table_check = $conn->query("SHOW TABLES LIKE 'Category'");
if ($table_check && $table_check->num_rows > 0) {
    $category_table_exists = true;
}

// Get unread notification count for logged-in users
$unread_count = 0;
if (isset($_SESSION['user_id'])) {
    $user_id = $_SESSION['user_id'];
    $unread_count = getUnreadNotificationCount($user_id);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FAQ - UEP Lost and Found Hub</title>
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
        
        .section-title {
            position: relative;
            padding-bottom: 1rem;
            margin-bottom: 2rem;
            color: var(--dark-text);
        }
        
        .section-title::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 60px;
            height: 3px;
            background: linear-gradient(135deg, var(--accent-pink), var(--accent-blue));
            border-radius: 2px;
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
        
        .accordion-button {
            background: linear-gradient(135deg, var(--light-pink) 0%, var(--light-blue) 100%);
            color: var(--dark-text);
            font-weight: 600;
            border: none;
            border-radius: 10px !important;
            padding: 1.25rem 1.5rem;
            transition: all 0.3s ease;
        }
        
        .accordion-button:not(.collapsed) {
            background: linear-gradient(135deg, var(--pastel-mint) 0%, var(--pastel-blue) 100%);
            color: var(--dark-text);
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
            border-bottom-left-radius: 0 !important;
            border-bottom-right-radius: 0 !important;
        }
        
        .accordion-button:focus {
            border-color: var(--accent-pink);
            box-shadow: 0 0 0 0.25rem rgba(255, 107, 157, 0.25);
        }
        
        .accordion-button::after {
            background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16' fill='%23ff6b9d'%3e%3cpath fill-rule='evenodd' d='M1.646 4.646a.5.5 0 0 1 .708 0L8 10.293l5.646-5.647a.5.5 0 0 1 .708.708l-6 6a.5.5 0 0 1-.708 0l-6-6a.5.5 0 0 1 0-.708z'/%3e%3c/svg%3e");
        }
        
        .accordion-button:not(.collapsed)::after {
            background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16' fill='%234a90e2'%3e%3cpath fill-rule='evenodd' d='M1.646 4.646a.5.5 0 0 1 .708 0L8 10.293l5.646-5.647a.5.5 0 0 1 .708.708l-6 6a.5.5 0 0 1-.708 0l-6-6a.5.5 0 0 1 0-.708z'/%3e%3c/svg%3e");
        }
        
        .accordion-body {
            background: white;
            border-radius: 0 0 10px 10px;
            padding: 1.5rem;
            border-left: 4px solid var(--accent-blue);
            margin-top: -1px;
        }
        
        .accordion-item {
            border: none;
            margin-bottom: 1rem;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
        }
        
        .faq-category-card {
            background: white;
            border-radius: 12px;
            padding: 2rem;
            height: 100%;
            transition: all 0.3s ease;
            border-top: 4px solid;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
        }
        
        .faq-category-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.12);
        }
        
        .faq-category-card.general {
            border-top-color: var(--accent-blue);
        }
        
        .faq-category-card.lost {
            border-top-color: var(--danger-red);
        }
        
        .faq-category-card.found {
            border-top-color: var(--success-green);
        }
        
        .faq-category-card.account {
            border-top-color: var(--accent-purple);
        }
        
        .faq-icon {
            width: 70px;
            height: 70px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 1.5rem;
            font-size: 1.8rem;
        }
        
        .faq-icon.general {
            background: linear-gradient(135deg, var(--pastel-blue) 0%, var(--soft-blue) 100%);
            color: var(--accent-blue);
        }
        
        .faq-icon.lost {
            background: linear-gradient(135deg, #ffcccc 0%, #ffb3b3 100%);
            color: var(--danger-red);
        }
        
        .faq-icon.found {
            background: linear-gradient(135deg, var(--pastel-mint) 0%, #c1ffd7 100%);
            color: var(--success-green);
        }
        
        .faq-icon.account {
            background: linear-gradient(135deg, var(--pastel-lavender) 0%, #e6d6ff 100%);
            color: var(--accent-purple);
        }
        
        .helpful-tip {
            background: linear-gradient(135deg, var(--pastel-peach) 0%, #fff5eb 100%);
            border-left: 4px solid var(--warning-yellow);
            border-radius: 8px;
            padding: 1.5rem;
            margin: 2rem 0;
        }
        
        .contact-card {
            background: linear-gradient(135deg, var(--pastel-mint) 0%, #e9f9ee 100%);
            border-radius: 12px;
            padding: 2rem;
            border-left: 4px solid var(--success-green);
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
        
        .btn-primary {
            background: linear-gradient(135deg, var(--accent-blue) 0%, #2980b9 100%);
            border: none;
        }
        
        .btn-outline-primary {
            color: var(--accent-blue);
            border-color: var(--accent-blue);
        }
        
        .btn-outline-primary:hover {
            background: linear-gradient(135deg, var(--accent-blue) 0%, #2980b9 100%);
            border-color: var(--accent-blue);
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
                    <li class="nav-item">
                        <a class="nav-link active" href="faq.php">
                            <i class="fas fa-question-circle me-1"></i>FAQ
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
        <!-- UEP Logo in Background - Top Center -->
        <img src="ueplogo5.png" alt="UEP Logo" class="uep-logo-background">
        
        <div class="container text-center position-relative hero-content">
            <h1 class="display-4 fw-bold mb-3">Frequently Asked Questions</h1>
            <p class="lead fs-4 mb-4">Find answers to common questions about our Lost & Found system</p>
        </div>
    </div>

    <!-- Main Content -->
    <div class="container main-content">
        <!-- FAQ Categories -->
        <div class="row mb-5">
            <div class="col-lg-3 col-md-6 mb-4">
                <div class="faq-category-card general text-center">
                    <div class="faq-icon general mx-auto">
                        <i class="fas fa-info-circle"></i>
                    </div>
                    <h5 class="fw-bold mb-2">General Questions</h5>
                    <p class="text-muted small">Learn about the basics of our system</p>
                    <span class="badge bg-primary">5 Questions</span>
                </div>
            </div>
            <div class="col-lg-3 col-md-6 mb-4">
                <div class="faq-category-card lost text-center">
                    <div class="faq-icon lost mx-auto">
                        <i class="fas fa-exclamation-circle"></i>
                    </div>
                    <h5 class="fw-bold mb-2">Lost Items</h5>
                    <p class="text-muted small">Reporting and finding lost items</p>
                    <span class="badge bg-danger">6 Questions</span>
                </div>
            </div>
            <div class="col-lg-3 col-md-6 mb-4">
                <div class="faq-category-card found text-center">
                    <div class="faq-icon found mx-auto">
                        <i class="fas fa-hand-holding-heart"></i>
                    </div>
                    <h5 class="fw-bold mb-2">Found Items</h5>
                    <p class="text-muted small">What to do when you find something</p>
                    <span class="badge bg-success">5 Questions</span>
                </div>
            </div>
            <div class="col-lg-3 col-md-6 mb-4">
                <div class="faq-category-card account text-center">
                    <div class="faq-icon account mx-auto">
                        <i class="fas fa-user-circle"></i>
                    </div>
                    <h5 class="fw-bold mb-2">Account & Security</h5>
                    <p class="text-muted small">Managing your account and privacy</p>
                    <span class="badge bg-purple">4 Questions</span>
                </div>
            </div>
        </div>

        <!-- FAQ Accordion -->
        <div class="row">
            <div class="col-lg-8 mx-auto">
                <h2 class="section-title text-center">Common Questions</h2>
                
                <!-- General Questions -->
                <div class="mb-4">
                    <h4 class="mb-3 text-primary"><i class="fas fa-info-circle me-2"></i>General Questions</h4>
                    <div class="accordion" id="generalAccordion">
                        <!-- Question 1 -->
                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#general1">
                                    What is the UEP Lost and Found Hub?
                                </button>
                            </h2>
                            <div id="general1" class="accordion-collapse collapse show" data-bs-parent="#generalAccordion">
                                <div class="accordion-body">
                                    The UEP Lost and Found Hub is a dedicated online platform for the University community to report, search for, and claim lost items on campus. It connects people who have lost items with those who have found them, making it easier to reunite items with their owners.
                                </div>
                            </div>
                        </div>
                        
                        <!-- Question 2 -->
                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#general2">
                                    Who can use the Lost and Found Hub?
                                </button>
                            </h2>
                            <div id="general2" class="accordion-collapse collapse" data-bs-parent="#generalAccordion">
                                <div class="accordion-body">
                                    The system is available to all UEP students, faculty, and staff members. You need to register with your UEP email and student/staff ID number to create an account and access all features.
                                </div>
                            </div>
                        </div>
                        
                        <!-- Question 3 -->
                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#general3">
                                    Is there a cost to use this service?
                                </button>
                            </h2>
                            <div id="general3" class="accordion-collapse collapse" data-bs-parent="#generalAccordion">
                                <div class="accordion-body">
                                    No, the UEP Lost and Found Hub is completely free to use for all university members. It's a service provided by the university to help our community.
                                </div>
                            </div>
                        </div>
                        
                        <!-- Question 4 -->
                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#general4">
                                    How does the matching system work?
                                </button>
                            </h2>
                            <div id="general4" class="accordion-collapse collapse" data-bs-parent="#generalAccordion">
                                <div class="accordion-body">
                                    Our system uses an intelligent matching algorithm that compares lost and found items based on category, location, date, and description. When a potential match is found, both parties receive notifications to review the match.
                                </div>
                            </div>
                        </div>
                        
                        <!-- Question 5 -->
                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#general5">
                                    What types of items can be reported?
                                </button>
                            </h2>
                            <div id="general5" class="accordion-collapse collapse" data-bs-parent="#generalAccordion">
                                <div class="accordion-body">
                                    You can report any item lost or found on campus, including: textbooks, electronics (phones, laptops, tablets), IDs and cards, keys, clothing, accessories, water bottles, and personal belongings. For valuable items or sensitive documents, additional security measures are in place.
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Lost Items Questions -->
                <div class="mb-4">
                    <h4 class="mb-3 text-danger"><i class="fas fa-exclamation-circle me-2"></i>Lost Items</h4>
                    <div class="accordion" id="lostAccordion">
                        <!-- Question 1 -->
                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#lost1">
                                    How do I report a lost item?
                                </button>
                            </h2>
                            <div id="lost1" class="accordion-collapse collapse show" data-bs-parent="#lostAccordion">
                                <div class="accordion-body">
                                    <ol>
                                        <li>Log into your account</li>
                                        <li>Click "Report Lost Item" on the homepage or navigation</li>
                                        <li>Fill out the form with details:
                                            <ul>
                                                <li>Item title and description</li>
                                                <li>Select the appropriate category</li>
                                                <li>Specify where and when you lost it</li>
                                                <li>Upload photos if available</li>
                                            </ul>
                                        </li>
                                        <li>Submit the form</li>
                                    </ol>
                                    You'll receive email notifications about potential matches.
                                </div>
                            </div>
                        </div>
                        
                        <!-- Question 2 -->
                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#lost2">
                                    What information should I provide when reporting a lost item?
                                </button>
                            </h2>
                            <div id="lost2" class="accordion-collapse collapse" data-bs-parent="#lostAccordion">
                                <div class="accordion-body">
                                    Provide as much detail as possible:
                                    <ul>
                                        <li><strong>Clear title:</strong> "Blue Samsung Galaxy S21" instead of just "Phone"</li>
                                        <li><strong>Detailed description:</strong> Color, size, brand, model, unique features</li>
                                        <li><strong>Specific location:</strong> Building name, room number, or area</li>
                                        <li><strong>Exact date and time:</strong> When you last had the item</li>
                                        <li><strong>Photos:</strong> Clear images from different angles</li>
                                        <li><strong>Identifying marks:</strong> Scratches, stickers, engravings</li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Question 3 -->
                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#lost3">
                                    How long does it take to find lost items?
                                </button>
                            </h2>
                            <div id="lost3" class="accordion-collapse collapse" data-bs-parent="#lostAccordion">
                                <div class="accordion-body">
                                    The time varies depending on:
                                    <ul>
                                        <li><strong>Item type:</strong> Common items like water bottles are found quickly, while electronics may take longer</li>
                                        <li><strong>Location:</strong> Items lost in high-traffic areas are usually found faster</li>
                                        <li><strong>Description quality:</strong> Detailed reports increase matching chances</li>
                                        <li><strong>Campus activity:</strong> More activity means more people might find your item</li>
                                    </ul>
                                    On average, 60% of reported items are found within 7 days.
                                </div>
                            </div>
                        </div>
                        
                        <!-- Question 4 -->
                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#lost4">
                                    What should I do if I find my item elsewhere?
                                </button>
                            </h2>
                            <div id="lost4" class="accordion-collapse collapse" data-bs-parent="#lostAccordion">
                                <div class="accordion-body">
                                    If you find your lost item through other means:
                                    <ol>
                                        <li>Log into your account</li>
                                        <li>Go to "My Items" in your profile</li>
                                        <li>Find your lost item report</li>
                                        <li>Click "Mark as Found"</li>
                                        <li>Update the status to "Recovered"</li>
                                    </ol>
                                    This helps keep our database accurate and prevents unnecessary notifications.
                                </div>
                            </div>
                        </div>
                        
                        <!-- Question 5 -->
                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#lost5">
                                    How long are lost items kept in the system?
                                </button>
                            </h2>
                            <div id="lost5" class="accordion-collapse collapse" data-bs-parent="#lostAccordion">
                                <div class="accordion-body">
                                    Lost items remain active in the system for <strong>90 days</strong>. After this period:
                                    <ul>
                                        <li>The item is automatically archived</li>
                                        <li>You'll receive a notification before archiving</li>
                                        <li>You can manually reactivate if still missing</li>
                                        <li>Archived items can still be viewed but won't appear in active searches</li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Question 6 -->
                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#lost6">
                                    What if I lost a valuable item like a laptop or wallet?
                                </button>
                            </h2>
                            <div id="lost6" class="accordion-collapse collapse" data-bs-parent="#lostAccordion">
                                <div class="accordion-body">
                                    For valuable or sensitive items:
                                    <ol>
                                        <li><strong>Report immediately:</strong> Use our system right away</li>
                                        <li><strong>Contact Campus Security:</strong> Visit or call the security office</li>
                                        <li><strong>Provide serial numbers:</strong> For electronics, include serial numbers in your report</li>
                                        <li><strong>Check with departmental offices:</strong> Items are often turned in there</li>
                                        <li><strong>Monitor your report:</strong> Check for updates regularly</li>
                                    </ol>
                                    Valuable items receive priority attention from administrators.
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Found Items Questions -->
                <div class="mb-4">
                    <h4 class="mb-3 text-success"><i class="fas fa-hand-holding-heart me-2"></i>Found Items</h4>
                    <div class="accordion" id="foundAccordion">
                        <!-- Question 1 -->
                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#found1">
                                    What should I do when I find an item?
                                </button>
                            </h2>
                            <div id="found1" class="accordion-collapse collapse show" data-bs-parent="#foundAccordion">
                                <div class="accordion-body">
                                    <ol>
                                        <li><strong>Keep it safe:</strong> Don't leave the item unattended</li>
                                        <li><strong>Report immediately:</strong> Log into the system and click "Report Found Item"</li>
                                        <li><strong>Provide details:</strong> Fill out the form with description, location, and photos</li>
                                        <li><strong>Store securely:</strong> Keep the item in a safe place until claimed</li>
                                        <li><strong>Wait for contact:</strong> The system will notify potential owners</li>
                                        <li><strong>Verify ownership:</strong> When contacted, ask for proof of ownership</li>
                                    </ol>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Question 2 -->
                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#found2">
                                    Where should I keep found items?
                                </button>
                            </h2>
                            <div id="found2" class="accordion-collapse collapse" data-bs-parent="#foundAccordion">
                                <div class="accordion-body">
                                    <ul>
                                        <li><strong>General items:</strong> Keep in a secure, dry place</li>
                                        <li><strong>Valuable items:</strong> Consider turning them into Campus Security or Student Affairs</li>
                                        <li><strong>Perishable items:</strong> Report but don't store food items</li>
                                        <li><strong>ID Cards/Passports:</strong> Immediately turn into the ID office or security</li>
                                        <li><strong>Cash/wallets:</strong> Best to turn into security immediately</li>
                                    </ul>
                                    Update your report with the current storage location.
                                </div>
                            </div>
                        </div>
                        
                        <!-- Question 3 -->
                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#found3">
                                    How do I handle sensitive items like IDs or credit cards?
                                </button>
                            </h2>
                            <div id="found3" class="accordion-collapse collapse" data-bs-parent="#foundAccordion">
                                <div class="accordion-body">
                                    For sensitive items:
                                    <ol>
                                        <li><strong>Do not post photos</strong> of full card numbers or personal information</li>
                                        <li><strong>Report immediately</strong> without revealing sensitive details</li>
                                        <li><strong>Turn into security</strong> or appropriate office as soon as possible</li>
                                        <li><strong>Mention in report</strong> where the item was turned in</li>
                                        <li><strong>Update status</strong> when transferred to authorities</li>
                                    </ol>
                                    These items receive special handling by administrators.
                                </div>
                            </div>
                        </div>
                        
                        <!-- Question 4 -->
                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#found4">
                                    What if multiple people claim the same item?
                                </button>
                            </h2>
                            <div id="found4" class="accordion-collapse collapse" data-bs-parent="#foundAccordion">
                                <div class="accordion-body">
                                    If multiple claims are made:
                                    <ol>
                                        <li><strong>Ask for proof:</strong> Request specific details about the item</li>
                                        <li><strong>Compare descriptions:</strong> Match claims with item characteristics</li>
                                        <li><strong>Check timeliness:</strong> Consider who reported the loss first</li>
                                        <li><strong>Contact administrators:</strong> If unsure, request admin assistance</li>
                                        <li><strong>Document everything:</strong> Keep records of all communications</li>
                                    </ol>
                                    Administrators can help mediate disputes if needed.
                                </div>
                            </div>
                        </div>
                        
                        <!-- Question 5 -->
                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#found5">
                                    How long should I keep unclaimed items?
                                </button>
                            </h2>
                            <div id="found5" class="accordion-collapse collapse" data-bs-parent="#foundAccordion">
                                <div class="accordion-body">
                                    <ul>
                                        <li><strong>30 days:</strong> Keep items for at least 30 days after reporting</li>
                                        <li><strong>After 30 days:</strong> You may turn items into campus lost and found</li>
                                        <li><strong>Valuable items:</strong> Consider turning into security sooner</li>
                                        <li><strong>Update status:</strong> Always update the item status when transferring</li>
                                        <li><strong>Disposal:</strong> For low-value unclaimed items, use your discretion after 60 days</li>
                                    </ul>
                                    Always update the system when an item's status changes.
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Account & Security Questions -->
                <div class="mb-5">
                    <h4 class="mb-3" style="color: var(--accent-purple);"><i class="fas fa-user-circle me-2"></i>Account & Security</h4>
                    <div class="accordion" id="accountAccordion">
                        <!-- Question 1 -->
                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#account1">
                                    How do I create an account?
                                </button>
                            </h2>
                            <div id="account1" class="accordion-collapse collapse show" data-bs-parent="#accountAccordion">
                                <div class="accordion-body">
                                    To create an account:
                                    <ol>
                                        <li>Click "Register" on the homepage</li>
                                        <li>Fill in your details:
                                            <ul>
                                                <li>Username (minimum 3 characters)</li>
                                                <li>UEP email address</li>
                                                <li>Student/Staff ID number (numbers only)</li>
                                                <li>Secure password (minimum 6 characters)</li>
                                            </ul>
                                        </li>
                                        <li>Agree to terms and conditions</li>
                                        <li>Click "Create My Account"</li>
                                        <li>Check your email for confirmation</li>
                                    </ol>
                                    The first user to register becomes the system administrator.
                                </div>
                            </div>
                        </div>
                        
                        <!-- Question 2 -->
                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#account2">
                                    Is my personal information secure?
                                </button>
                            </h2>
                            <div id="account2" class="accordion-collapse collapse" data-bs-parent="#accountAccordion">
                                <div class="accordion-body">
                                    Yes, we take security seriously:
                                    <ul>
                                        <li><strong>Encrypted passwords:</strong> All passwords are securely hashed</li>
                                        <li><strong>Limited information sharing:</strong> Only necessary information is shared between users</li>
                                        <li><strong>Secure connections:</strong> All data is transmitted over encrypted connections</li>
                                        <li><strong>No public contact info:</strong> Email addresses are never shown publicly</li>
                                        <li><strong>Admin oversight:</strong> Administrators monitor for suspicious activity</li>
                                        <li><strong>Regular security updates:</strong> System is regularly updated for security</li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Question 3 -->
                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#account3">
                                    What should I do if I forget my password?
                                </button>
                            </h2>
                            <div id="account3" class="accordion-collapse collapse" data-bs-parent="#accountAccordion">
                                <div class="accordion-body">
                                    If you forget your password:
                                    <ol>
                                        <li>Go to the login page</li>
                                        <li>Click "Forgot Password" link</li>
                                        <li>Enter your registered email address</li>
                                        <li>Check your email for password reset instructions</li>
                                        <li>Follow the link in the email to create a new password</li>
                                        <li>If problems persist, contact system administrators</li>
                                    </ol>
                                    Password reset links expire after 24 hours for security.
                                </div>
                            </div>
                        </div>
                        
                        <!-- Question 4 -->
                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#account4">
                                    Can I delete my account?
                                </button>
                            </h2>
                            <div id="account4" class="accordion-collapse collapse" data-bs-parent="#accountAccordion">
                                <div class="accordion-body">
                                    Yes, you can request account deletion:
                                    <ol>
                                        <li>Contact system administrators through the contact form</li>
                                        <li>Provide your username and registered email</li>
                                        <li>State your reason for deletion</li>
                                        <li>Wait for confirmation from administrators</li>
                                    </ol>
                                    Note: Active item reports will be handled according to your preference (transfer to admin, archive, or delete).
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Helpful Tip -->
                <div class="helpful-tip">
                    <div class="d-flex align-items-start">
                        <i class="fas fa-lightbulb fa-2x me-3" style="color: var(--warning-yellow);"></i>
                        <div>
                            <h5 class="fw-bold mb-2">Quick Tip</h5>
                            <p class="mb-0">Take clear photos of your valuable items BEFORE you lose them. This makes identification much easier if they go missing. Store these photos in a secure folder on your phone or cloud storage.</p>
                        </div>
                    </div>
                </div>

                <!-- Still Have Questions -->
                <div class="contact-card">
                    <div class="text-center">
                        <i class="fas fa-headset fa-3x mb-3" style="color: var(--success-green);"></i>
                        <h3 class="mb-3">Still Have Questions?</h3>
                        <p class="mb-4">Can't find the answer you're looking for? Our support team is here to help.</p>
                        <div class="d-flex justify-content-center gap-3">
                            <a href="contact.php" class="btn btn-primary">
                                <i class="fas fa-envelope me-2"></i>Contact Us
                            </a>
                            <a href="index.php" class="btn btn-outline-primary">
                                <i class="fas fa-home me-2"></i>Back to Home
                            </a>
                        </div>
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
                        <li class="mb-2"><a href="contact.php" class="footer-link"><i class="fas fa-envelope me-1"></i>Contact Us</a></li>
                        <li class="mb-2"><a href="guidelines.php" class="footer-link"><i class="fas fa-book me-1"></i>Guidelines</a></li>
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
            // Add smooth scrolling for anchor links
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

            // Add animation to accordion items
            const accordionButtons = document.querySelectorAll('.accordion-button');
            accordionButtons.forEach(button => {
                button.addEventListener('click', function() {
                    // Add a slight delay for smooth animation
                    setTimeout(() => {
                        const icon = this.querySelector('i');
                        if (icon) {
                            icon.classList.add('fa-beat');
                            setTimeout(() => {
                                icon.classList.remove('fa-beat');
                            }, 500);
                        }
                    }, 150);
                });
            });

            // Highlight current category when scrolling
            const sections = document.querySelectorAll('.mb-4');
            const navLinks = document.querySelectorAll('.nav-link');
            
            window.addEventListener('scroll', function() {
                let current = '';
                sections.forEach(section => {
                    const sectionTop = section.offsetTop;
                    const sectionHeight = section.clientHeight;
                    if (scrollY >= (sectionTop - 100)) {
                        current = section.getAttribute('id');
                    }
                });

                navLinks.forEach(link => {
                    link.classList.remove('active');
                    if (link.getAttribute('href') === `#${current}`) {
                        link.classList.add('active');
                    }
                });
            });

            // Real-time notification check (every 30 seconds)
            function checkNewNotifications() {
                fetch('check_notifications.php')
                    .then(response => response.json())
                    .then(data => {
                        if (data.unread_count > 0) {
                            // Update notification badges
                            const badges = document.querySelectorAll('.notification-badge, .notification-badge-dropdown');
                            badges.forEach(badge => {
                                badge.textContent = data.unread_count;
                                badge.style.display = 'inline-block';
                            });
                            
                            // If no badge exists, create one
                            if (document.querySelectorAll('.notification-badge').length === 0) {
                                const userDropdown = document.querySelector('#userDropdown');
                                if (userDropdown) {
                                    const newBadge = document.createElement('span');
                                    newBadge.className = 'position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger notification-badge';
                                    newBadge.textContent = data.unread_count;
                                    userDropdown.appendChild(newBadge);
                                }
                            }
                        } else {
                            // Hide badges if no notifications
                            const badges = document.querySelectorAll('.notification-badge, .notification-badge-dropdown');
                            badges.forEach(badge => {
                                badge.style.display = 'none';
                            });
                        }
                    })
                    .catch(error => console.error('Error checking notifications:', error));
            }
            
            // Check notifications every 30 seconds if user is logged in
            <?php if (isset($_SESSION['user_id'])): ?>
            setInterval(checkNewNotifications, 30000);
            <?php endif; ?>
        });
    </script>
</body>
</html>