<?php
session_start();
require_once 'database.php';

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
    // Check if notification_functions.php exists and contains the function
    if (file_exists('notification_functions.php')) {
        require_once 'notification_functions.php';
        $unread_count = getUnreadNotificationCount($user_id);
    }
}

// Initialize variables
$name = $email = $subject = $message = $category = '';
$success = $error = '';

// Load contact categories
$contact_categories = [];
try {
    $stmt = $conn->prepare("SELECT id, name FROM contact_categories WHERE status = 'active' ORDER BY sort_order");
    $stmt->execute();
    $contact_categories = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
} catch (Exception $e) {
    $contact_categories = [
        ['id' => 1, 'name' => 'General Inquiry'],
        ['id' => 2, 'name' => 'Lost Item Report'],
        ['id' => 3, 'name' => 'Found Item Report'],
        ['id' => 4, 'name' => 'Technical Support'],
        ['id' => 5, 'name' => 'Account Issues'],
        ['id' => 6, 'name' => 'Suggestions/Feedback'],
        ['id' => 7, 'name' => 'Complaint'],
        ['id' => 8, 'name' => 'Other']
    ];
}

// Get user's contact messages and conversations if logged in
$user_conversations = [];
if (isset($_SESSION['user_id'])) {
    $user_id = $_SESSION['user_id'];
    
    // Get all conversations for this user
    $stmt = $conn->prepare("SELECT cm.*, cc.name as category_name,
                           (SELECT COUNT(*) FROM contact_replies cr WHERE cr.contact_message_id = cm.id AND cr.is_admin_reply = 1) as admin_replies_count
                           FROM contact_messages cm 
                           LEFT JOIN contact_categories cc ON cm.category_id = cc.id 
                           WHERE cm.user_id = ? 
                           ORDER BY cm.created_at DESC");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $user_conversations = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

// Handle new message submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['submit_new_message'])) {
        $name = trim($_POST['name']);
        $email = trim($_POST['email']);
        $subject = trim($_POST['subject']);
        $message = trim($_POST['message']);
        $category = isset($_POST['category']) ? intval($_POST['category']) : 1;
        $urgent = isset($_POST['urgent']) ? 1 : 0;
        $user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null;
        
        // If user is logged in, use their stored info
        if ($user_id) {
            // FIXED: Changed 'users' to 'user'
            $user_stmt = $conn->prepare("SELECT username, email FROM user WHERE id = ?");
            $user_stmt->bind_param("i", $user_id);
            $user_stmt->execute();
            $user_result = $user_stmt->get_result();
            if ($user_row = $user_result->fetch_assoc()) {
                $name = $user_row['username'];
                $email = $user_row['email'];
            }
        }
        
        $errors = [];
        
        // Validate inputs
        if (empty($name)) {
            $errors[] = "Name is required";
        } elseif (strlen($name) < 2) {
            $errors[] = "Name must be at least 2 characters";
        }
        
        if (empty($email)) {
            $errors[] = "Email is required";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = "Invalid email format";
        }
        
        if (empty($subject)) {
            $errors[] = "Subject is required";
        } elseif (strlen($subject) < 5) {
            $errors[] = "Subject must be at least 5 characters";
        }
        
        if (empty($message)) {
            $errors[] = "Message is required";
        } elseif (strlen($message) < 10) {
            $errors[] = "Message must be at least 10 characters";
        }
        
        // If no validation errors, save the message
        if (empty($errors)) {
            try {
                // Save to database
                $stmt = $conn->prepare("INSERT INTO contact_messages (name, email, subject, message, category_id, user_id, urgent, status) 
                                       VALUES (?, ?, ?, ?, ?, ?, ?, 'pending')");
                $stmt->bind_param("ssssiii", $name, $email, $subject, $message, $category, $user_id, $urgent);
                $stmt->execute();
                $message_id = $stmt->insert_id;
                
                // Send notification to all admins - FIXED: Changed 'users' to 'user'
                $admin_stmt = $conn->prepare("SELECT id FROM user WHERE role = 'admin'");
                $admin_stmt->execute();
                $admins = $admin_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
                
                foreach ($admins as $admin) {
                    $notification_sql = "INSERT INTO Notification (user_id, title, message, type, related_id) 
                                       VALUES (?, 'New Contact Message', ?, 'info', ?)";
                    $notification_stmt = $conn->prepare($notification_sql);
                    $notification_message = "New contact message from " . htmlspecialchars($name) . ": " . htmlspecialchars(substr($subject, 0, 50));
                    $notification_stmt->bind_param("isi", $admin['id'], $notification_message, $message_id);
                    $notification_stmt->execute();
                }
                
                // CHANGED: Removed the ticket ID from the success message
                $success = "Your message has been sent successfully! Our team will respond within 24-48 hours.";
                
                // Clear form fields
                $name = $email = $subject = $message = '';
                $category = 1;
                
            } catch (Exception $e) {
                $error = "Sorry, there was an error sending your message. Please try again later.";
                error_log("Contact form error: " . $e->getMessage());
            }
        } else {
            $error = implode("<br>", $errors);
        }
    }
    
    // Handle reply to existing conversation
    if (isset($_POST['submit_reply']) && isset($_POST['contact_id'])) {
        $contact_id = intval($_POST['contact_id']);
        $reply_message = trim($_POST['reply_message']);
        $user_id = $_SESSION['user_id'];
        
        if (!empty($reply_message) && $contact_id > 0) {
            try {
                // Check if user owns this conversation
                $check_stmt = $conn->prepare("SELECT id FROM contact_messages WHERE id = ? AND user_id = ?");
                $check_stmt->bind_param("ii", $contact_id, $user_id);
                $check_stmt->execute();
                $check_result = $check_stmt->get_result();
                
                if ($check_result->num_rows > 0) {
                    // Save user's reply
                    $stmt = $conn->prepare("INSERT INTO contact_replies (contact_message_id, user_id, message, is_admin_reply) 
                                           VALUES (?, ?, ?, 0)");
                    $stmt->bind_param("iis", $contact_id, $user_id, $reply_message);
                    $stmt->execute();
                    
                    // Update message status
                    $update_stmt = $conn->prepare("UPDATE contact_messages SET status = 'processing', responded_at = NOW() WHERE id = ?");
                    $update_stmt->bind_param("i", $contact_id);
                    $update_stmt->execute();
                    
                    // Send notification to all admins - FIXED: Changed 'users' to 'user'
                    $admin_stmt = $conn->prepare("SELECT id FROM user WHERE role = 'admin'");
                    $admin_stmt->execute();
                    $admins = $admin_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
                    
                    foreach ($admins as $admin) {
                        $notification_sql = "INSERT INTO Notification (user_id, title, message, type, related_id) 
                                           VALUES (?, 'User Replied to Contact', ?, 'info', ?)";
                        $notification_stmt = $conn->prepare($notification_sql);
                        $notification_message = "User replied to contact message #" . $contact_id;
                        $notification_stmt->bind_param("isi", $admin['id'], $notification_message, $contact_id);
                        $notification_stmt->execute();
                    }
                    
                    $_SESSION['success'] = "Your reply has been sent successfully!";
                    header("Location: contact.php?view=" . $contact_id);
                    exit();
                } else {
                    $error = "You don't have permission to reply to this conversation.";
                }
            } catch (Exception $e) {
                $error = "Error sending reply: " . $e->getMessage();
            }
        }
    }
}

// Get specific conversation if viewing
$current_conversation = null;
$conversation_replies = [];
if (isset($_GET['view']) && isset($_SESSION['user_id'])) {
    $conversation_id = intval($_GET['view']);
    $user_id = $_SESSION['user_id'];
    
    // Get conversation details
    $stmt = $conn->prepare("SELECT cm.*, cc.name as category_name 
                           FROM contact_messages cm 
                           LEFT JOIN contact_categories cc ON cm.category_id = cc.id 
                           WHERE cm.id = ? AND cm.user_id = ?");
    $stmt->bind_param("ii", $conversation_id, $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $current_conversation = $result->fetch_assoc();
        
        // Get all replies for this conversation - FIXED: Changed 'users' to 'user'
        $reply_stmt = $conn->prepare("SELECT cr.*, u.username, u.role 
                                     FROM contact_replies cr 
                                     LEFT JOIN user u ON cr.user_id = u.id 
                                     WHERE cr.contact_message_id = ? 
                                     ORDER BY cr.created_at ASC");
        $reply_stmt->bind_param("i", $conversation_id);
        $reply_stmt->execute();
        $conversation_replies = $reply_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Us - UEP Lost and Found Hub</title>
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
        
        .contact-info-card {
            background: white;
            border-radius: 12px;
            padding: 2rem;
            height: 100%;
            transition: all 0.3s ease;
            border-top: 4px solid;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
        }
        
        .contact-info-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.12);
        }
        
        .contact-info-card.support {
            border-top-color: var(--accent-blue);
        }
        
        .contact-info-card.emergency {
            border-top-color: var(--danger-red);
        }
        
        .contact-info-card.location {
            border-top-color: var(--success-green);
        }
        
        .contact-icon {
            width: 70px;
            height: 70px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 1.5rem;
            font-size: 1.8rem;
        }
        
        .contact-icon.support {
            background: linear-gradient(135deg, var(--pastel-blue) 0%, var(--soft-blue) 100%);
            color: var(--accent-blue);
        }
        
        .contact-icon.emergency {
            background: linear-gradient(135deg, #ffcccc 0%, #ffb3b3 100%);
            color: var(--danger-red);
        }
        
        .contact-icon.location {
            background: linear-gradient(135deg, var(--pastel-mint) 0%, #c1ffd7 100%);
            color: var(--success-green);
        }
        
        .form-control {
            border: 2px solid var(--pastel-pink);
            border-radius: 10px;
            padding: 12px 15px;
            transition: all 0.3s ease;
            background: white;
        }
        
        .form-control:focus {
            border-color: var(--accent-purple);
            box-shadow: 0 0 0 0.3rem rgba(157, 107, 255, 0.15);
        }
        
        .form-label {
            font-weight: 600;
            color: var(--dark-text);
            margin-bottom: 0.5rem;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, var(--accent-blue) 0%, #2980b9 100%);
            border: none;
            padding: 12px 30px;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        
        .btn-primary:hover {
            background: linear-gradient(135deg, #3a7bc8 0%, #1c6ea4 100%);
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(74, 144, 226, 0.3);
        }
        
        .alert {
            border-radius: 10px;
            border: none;
            padding: 1.25rem 1.5rem;
            transition: opacity 0.5s ease;
        }
        
        .alert.fade-out {
            opacity: 0;
            height: 0;
            padding: 0;
            margin: 0;
            overflow: hidden;
            border: none;
            transition: all 0.5s ease;
        }
        
        .alert-success {
            background: linear-gradient(135deg, var(--pastel-mint) 0%, #c1ffd7 100%);
            border-left: 5px solid var(--success-green);
            color: #27ae60;
        }
        
        .alert-danger {
            background: linear-gradient(135deg, #ffcccc 0%, #ffb3b3 100%);
            border-left: 5px solid var(--danger-red);
            color: #c0392b;
        }
        
        .contact-hours {
            background: linear-gradient(135deg, var(--pastel-peach) 0%, #fff5eb 100%);
            border-radius: 10px;
            padding: 1.5rem;
            border-left: 4px solid var(--warning-yellow);
        }
        
        .map-container {
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
            height: 300px;
            background: linear-gradient(135deg, var(--pastel-lavender) 0%, #e6d6ff 100%);
            display: flex;
            align-items: center;
            justify-content: center;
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
        
        .form-check-input:checked {
            background-color: var(--accent-blue);
            border-color: var(--accent-blue);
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
        
        .floating-icon {
            animation: float 3s ease-in-out infinite;
        }
        
        @keyframes float {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-10px); }
        }
        
        /* Conversation Styles */
        .message-bubble {
            max-width: 80%;
            padding: 12px 16px;
            border-radius: 18px;
            margin-bottom: 10px;
            position: relative;
            word-wrap: break-word;
        }
        
        .user-message {
            background: var(--pastel-blue);
            color: var(--dark-text);
            margin-left: auto;
            border-bottom-right-radius: 4px;
        }
        
        .admin-message {
            background: var(--pastel-mint);
            color: var(--dark-text);
            border-bottom-left-radius: 4px;
        }
        
        .message-time {
            font-size: 0.75rem;
            color: var(--dark-text);
            opacity: 0.7;
            margin-top: 4px;
        }
        
        .conversation-container {
            max-height: 400px;
            overflow-y: auto;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 10px;
            margin-bottom: 20px;
        }
        
        .status-badge {
            font-size: 0.75rem;
            padding: 0.25rem 0.5rem;
            border-radius: 20px;
        }
        
        .status-pending {
            background: var(--warning-yellow);
            color: #000;
        }
        
        .status-processing {
            background: var(--accent-blue);
            color: white;
        }
        
        .status-resolved {
            background: var(--success-green);
            color: white;
        }
        
        .status-closed {
            background: #6c757d;
            color: white;
        }
        
        .conversation-card {
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .conversation-card:hover {
            background: var(--light-pink);
            transform: translateX(5px);
        }
        
        .conversation-card.active {
            background: var(--pastel-blue);
            border-left: 4px solid var(--accent-blue);
        }
        
        .urgent-badge {
            background: var(--danger-red);
            color: white;
            font-size: 0.7rem;
            padding: 0.2rem 0.5rem;
            border-radius: 10px;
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
                        <a class="nav-link" href="faq.php">
                            <i class="fas fa-question-circle me-1"></i>FAQ
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="contact.php">
                            <i class="fas fa-envelope me-1"></i>Contact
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
        <!-- UEP Logo in Background - Top Center -->
        <img src="ueplogo5.png" alt="UEP Logo" class="uep-logo-background">
        
        <div class="container text-center position-relative hero-content">
            <div class="floating-icon">
                <i class="fas fa-headset fa-4x mb-4 opacity-100"></i>
            </div>
            <h1 class="display-4 fw-bold mb-3">Contact Us</h1>
            <p class="lead fs-4 mb-4">We're here to help! Reach out with any questions or concerns</p>
        </div>
    </div>

    <!-- Main Content -->
    <div class="container main-content">
        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success alert-dismissible fade show auto-dismiss">
                <i class="fas fa-check-circle me-2"></i><?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-danger alert-dismissible fade show auto-dismiss">
                <i class="fas fa-exclamation-triangle me-2"></i><?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <!-- If user is viewing a conversation -->
        <?php if ($current_conversation): ?>
            <div class="row">
                <div class="col-lg-4 mb-4">
                    <!-- Conversation List -->
                    <div class="card">
                        <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                            <h5 class="mb-0"><i class="fas fa-comments me-2"></i>My Conversations</h5>
                            <a href="contact.php" class="btn btn-sm btn-light">
                                <i class="fas fa-plus"></i> New
                            </a>
                        </div>
                        <div class="card-body p-0">
                            <div class="list-group list-group-flush">
                                <?php foreach ($user_conversations as $conv): ?>
                                    <a href="contact.php?view=<?php echo $conv['id']; ?>" 
                                       class="list-group-item list-group-item-action conversation-card <?php echo $conv['id'] == $current_conversation['id'] ? 'active' : ''; ?>">
                                        <div class="d-flex w-100 justify-content-between">
                                            <h6 class="mb-1"><?php echo htmlspecialchars($conv['subject']); ?></h6>
                                            <small class="text-muted">#<?php echo $conv['id']; ?></small>
                                        </div>
                                        <p class="mb-1 text-muted small"><?php echo htmlspecialchars(substr($conv['message'], 0, 60)); ?>...</p>
                                        <div class="d-flex justify-content-between align-items-center">
                                            <small>
                                                <span class="status-badge status-<?php echo $conv['status']; ?>">
                                                    <?php echo ucfirst($conv['status']); ?>
                                                </span>
                                                <?php if ($conv['urgent']): ?>
                                                    <span class="urgent-badge ms-1">URGENT</span>
                                                <?php endif; ?>
                                            </small>
                                            <small class="text-muted">
                                                <?php echo date('M j', strtotime($conv['created_at'])); ?>
                                            </small>
                                        </div>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-8 mb-4">
                    <!-- Conversation View -->
                    <div class="card">
                        <div class="card-header bg-info text-white d-flex justify-content-between align-items-center">
                            <div>
                                <h5 class="mb-0"><?php echo htmlspecialchars($current_conversation['subject']); ?></h5>
                                <small class="opacity-75">Ticket #<?php echo $current_conversation['id']; ?> • 
                                    <?php echo $current_conversation['category_name']; ?> • 
                                    <span class="status-badge status-<?php echo $current_conversation['status']; ?>">
                                        <?php echo ucfirst($current_conversation['status']); ?>
                                    </span>
                                    <?php if ($current_conversation['urgent']): ?>
                                        <span class="urgent-badge ms-1">URGENT</span>
                                    <?php endif; ?>
                                </small>
                            </div>
                            <a href="contact.php" class="btn btn-sm btn-light">
                                <i class="fas fa-times"></i>
                            </a>
                        </div>
                        
                        <!-- Conversation Messages -->
                        <div class="conversation-container">
                            <!-- Original message -->
                            <div class="message-bubble user-message">
                                <div class="d-flex justify-content-between align-items-start">
                                    <strong><?php echo htmlspecialchars($current_conversation['name']); ?> (You)</strong>
                                    <small class="message-time"><?php echo date('M j, g:i A', strtotime($current_conversation['created_at'])); ?></small>
                                </div>
                                <p class="mb-0 mt-2"><?php echo nl2br(htmlspecialchars($current_conversation['message'])); ?></p>
                            </div>
                            
                            <!-- Replies -->
                            <?php foreach ($conversation_replies as $reply): ?>
                                <div class="message-bubble <?php echo $reply['is_admin_reply'] ? 'admin-message' : 'user-message'; ?>">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <strong>
                                            <?php if ($reply['is_admin_reply']): ?>
                                                <i class="fas fa-crown text-warning me-1"></i>Admin
                                            <?php else: ?>
                                                <?php echo htmlspecialchars($reply['username']); ?> (You)
                                            <?php endif; ?>
                                        </strong>
                                        <small class="message-time"><?php echo date('M j, g:i A', strtotime($reply['created_at'])); ?></small>
                                    </div>
                                    <p class="mb-0 mt-2"><?php echo nl2br(htmlspecialchars($reply['message'])); ?></p>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        
                        <!-- Reply Form -->
                        <?php if ($current_conversation['status'] !== 'closed' && $current_conversation['status'] !== 'resolved'): ?>
                            <div class="card-footer">
                                <form method="POST">
                                    <input type="hidden" name="contact_id" value="<?php echo $current_conversation['id']; ?>">
                                    <div class="input-group">
                                        <textarea class="form-control" name="reply_message" rows="2" 
                                                  placeholder="Type your reply here..." required></textarea>
                                        <button type="submit" name="submit_reply" class="btn btn-primary">
                                            <i class="fas fa-paper-plane"></i>
                                        </button>
                                    </div>
                                    <small class="text-muted">Your reply will be sent to the admin team</small>
                                </form>
                            </div>
                        <?php else: ?>
                            <div class="card-footer text-center text-muted">
                                <i class="fas fa-lock me-1"></i> This conversation is closed. Please create a new message for further assistance.
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
        <?php else: ?>
            <!-- Regular Contact Page (when not viewing a conversation) -->
            <div class="row mb-5">
                <!-- User's Conversations (if logged in) -->
                <?php if (isset($_SESSION['user_id']) && !empty($user_conversations)): ?>
                    <div class="col-12 mb-4">
                        <div class="card">
                            <div class="card-header bg-info text-white">
                                <h5 class="mb-0"><i class="fas fa-comments me-2"></i>My Recent Conversations</h5>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <?php 
                                    $recent_conversations = array_slice($user_conversations, 0, 3);
                                    foreach ($recent_conversations as $conv): 
                                    ?>
                                        <div class="col-md-4 mb-3">
                                            <a href="contact.php?view=<?php echo $conv['id']; ?>" class="text-decoration-none">
                                                <div class="card conversation-card h-100">
                                                    <div class="card-body">
                                                        <div class="d-flex justify-content-between align-items-start mb-2">
                                                            <h6 class="mb-0"><?php echo htmlspecialchars(substr($conv['subject'], 0, 30)); ?>...</h6>
                                                            <span class="status-badge status-<?php echo $conv['status']; ?>">
                                                                <?php echo ucfirst($conv['status']); ?>
                                                            </span>
                                                        </div>
                                                        <p class="text-muted small mb-2"><?php echo htmlspecialchars(substr($conv['message'], 0, 80)); ?>...</p>
                                                        <div class="d-flex justify-content-between align-items-center">
                                                            <small class="text-muted">
                                                                <?php echo date('M j', strtotime($conv['created_at'])); ?>
                                                            </small>
                                                            <?php if ($conv['admin_replies_count'] > 0): ?>
                                                                <span class="badge bg-primary">
                                                                    <i class="fas fa-reply"></i> <?php echo $conv['admin_replies_count']; ?>
                                                                </span>
                                                            <?php endif; ?>
                                                        </div>
                                                    </div>
                                                </div>
                                            </a>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                                <?php if (count($user_conversations) > 3): ?>
                                    <div class="text-center mt-3">
                                        <a href="contact.php?view=all" class="btn btn-outline-primary btn-sm">
                                            View All Conversations
                                        </a>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
                
                <!-- Contact Information Cards -->
                <div class="col-lg-4 col-md-6 mb-4">
                    <div class="contact-info-card support text-center">
                        <div class="contact-icon support mx-auto">
                            <i class="fas fa-headset"></i>
                        </div>
                        <h5 class="fw-bold mb-2">Support Hours</h5>
                        <p class="text-muted small mb-3">Our team is available during these hours</p>
                        <ul class="list-unstyled text-start">
                            <li class="mb-2">
                                <i class="fas fa-clock text-primary me-2"></i>
                                <strong>Monday - Friday:</strong> 8:00 AM - 5:00 PM
                            </li>
                            <li class="mb-2">
                                <i class="fas fa-clock text-primary me-2"></i>
                                <strong>Saturday:</strong> 9:00 AM - 12:00 PM
                            </li>
                            <li>
                                <i class="fas fa-clock text-primary me-2"></i>
                                <strong>Sunday:</strong> Closed
                            </li>
                        </ul>
                    </div>
                </div>
                
                <div class="col-lg-4 col-md-6 mb-4">
                    <div class="contact-info-card emergency text-center">
                        <div class="contact-icon emergency mx-auto">
                            <i class="fas fa-phone-alt"></i>
                        </div>
                        <h5 class="fw-bold mb-2">Emergency Contacts</h5>
                        <p class="text-muted small mb-3">For urgent matters outside office hours</p>
                        <ul class="list-unstyled text-start">
                            <li class="mb-2">
                                <i class="fas fa-shield-alt text-danger me-2"></i>
                                <strong>Campus Security:</strong><br>
                                <a href="tel:1234567890" class="text-decoration-none">(123) 456-7890</a>
                            </li>
                            <li class="mb-2">
                                <i class="fas fa-user-graduate text-danger me-2"></i>
                                <strong>Student Affairs:</strong><br>
                                <a href="tel:1234567891" class="text-decoration-none">(123) 456-7891</a>
                            </li>
                            <li>
                                <i class="fas fa-first-aid text-danger me-2"></i>
                                <strong>Campus Health:</strong><br>
                                <a href="tel:1234567892" class="text-decoration-none">(123) 456-7892</a>
                            </li>
                        </ul>
                    </div>
                </div>
                
                <div class="col-lg-4 col-md-6 mb-4">
                    <div class="contact-info-card location text-center">
                        <div class="contact-icon location mx-auto">
                            <i class="fas fa-map-marker-alt"></i>
                        </div>
                        <h5 class="fw-bold mb-2">Visit Our Office</h5>
                        <p class="text-muted small mb-3">Drop by during office hours</p>
                        <div class="text-start">
                            <p class="mb-1">
                                <i class="fas fa-building text-success me-2"></i>
                                <strong>UEP Lost & Found Hub</strong>
                            </p>
                            <p class="mb-1">
                                <i class="fas fa-map-pin text-success me-2"></i>
                                Student Services Building
                            </p>
                            <p class="mb-1">
                                <i class="fas fa-door-open text-success me-2"></i>
                                Room 205
                            </p>
                            <p class="mb-0">
                                <i class="fas fa-university text-success me-2"></i>
                                University of Example Campus
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Contact Form and Map -->
            <div class="row mb-5">
                <div class="col-lg-8 mb-4">
                    <div class="card">
                        <div class="card-header bg-primary text-white">
                            <h4 class="mb-0"><i class="fas fa-paper-plane me-2"></i>Send us a Message</h4>
                        </div>
                        <div class="card-body p-4">
                            <?php if ($success): ?>
                                <div class="alert alert-success auto-dismiss">
                                    <div class="d-flex align-items-center">
                                        <i class="fas fa-check-circle fa-2x me-3"></i>
                                        <div>
                                            <h6 class="mb-1">Message Sent Successfully!</h6>
                                            <p class="mb-0"><?php echo $success; ?></p>
                                        </div>
                                    </div>
                                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                                </div>
                            <?php endif; ?>
                            
                            <?php if ($error): ?>
                                <div class="alert alert-danger auto-dismiss">
                                    <div class="d-flex align-items-center">
                                        <i class="fas fa-exclamation-triangle fa-2x me-3"></i>
                                        <div>
                                            <h6 class="mb-1">Error Sending Message</h6>
                                            <p class="mb-0"><?php echo $error; ?></p>
                                        </div>
                                    </div>
                                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                                </div>
                            <?php endif; ?>
                            
                            <form method="POST" action="contact.php" id="contactForm">
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="name" class="form-label">Full Name <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" id="name" name="name" 
                                               value="<?php echo htmlspecialchars($name); ?>" 
                                               required placeholder="Enter your full name">
                                        <div class="form-text">Your registered name is used</div>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="email" class="form-label">Email Address <span class="text-danger">*</span></label>
                                        <input type="email" class="form-control" id="email" name="email" 
                                               value="<?php echo htmlspecialchars($email); ?>" 
                                               required placeholder="your.email@uep.edu.ph">
                                        <div class="form-text">We'll send our response to this email</div>
                                    </div>
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-8 mb-3">
                                        <label for="subject" class="form-label">Subject <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" id="subject" name="subject" 
                                               value="<?php echo htmlspecialchars($subject); ?>" 
                                               required placeholder="What is this regarding?">
                                        <div class="form-text">Briefly describe the purpose of your message</div>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label for="category" class="form-label">Category</label>
                                        <select class="form-control" id="category" name="category">
                                            <?php foreach ($contact_categories as $cat): ?>
                                                <option value="<?php echo $cat['id']; ?>" <?php echo $category == $cat['id'] ? 'selected' : ''; ?>>
                                                    <?php echo htmlspecialchars($cat['name']); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="message" class="form-label">Message <span class="text-danger">*</span></label>
                                    <textarea class="form-control" id="message" name="message" rows="6" 
                                              required placeholder="Please provide details about your inquiry..."><?php echo htmlspecialchars($message); ?></textarea>
                                    <div class="form-text">Be as detailed as possible so we can help you better</div>
                                </div>
                                
                                <div class="row mb-4">
                                    <div class="col-md-6">
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" id="urgent" name="urgent" value="1">
                                            <label class="form-check-label text-danger" for="urgent">
                                                <i class="fas fa-exclamation-triangle me-1"></i> Mark as Urgent
                                            </label>
                                        </div>
                                        <div class="form-text small text-danger mt-1">
                                            Only check this for time-sensitive matters requiring immediate attention
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="d-grid">
                                    <button type="submit" name="submit_new_message" class="btn btn-primary btn-lg py-3">
                                        <i class="fas fa-paper-plane me-2"></i> Send Message
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-4 mb-4">
                    <!-- Campus Map -->
                    <div class="card mb-4">
                        <div class="card-header bg-success text-white">
                            <h5 class="mb-0"><i class="fas fa-map-marked-alt me-2"></i>Our Location</h5>
                        </div>
                        <div class="card-body p-0">
                            <div class="map-container">
                                <div class="text-center p-4">
                                    <i class="fas fa-map fa-4x mb-3" style="color: var(--accent-purple);"></i>
                                    <h5>Student Services Building</h5>
                                    <p class="mb-2">Room 205</p>
                                    <p class="mb-0">123 Campus Drive</p>
                                    <p>City, State 12345</p>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Response Time Info -->
                    <div class="contact-hours">
                        <div class="d-flex align-items-start">
                            <i class="fas fa-clock fa-2x me-3" style="color: var(--warning-yellow);"></i>
                            <div>
                                <h5 class="fw-bold mb-2">Response Time</h5>
                                <p class="mb-2">We strive to respond to all inquiries within:</p>
                                <ul class="mb-0">
                                    <li><strong>24 hours</strong> during weekdays</li>
                                    <li><strong>48 hours</strong> on weekends</li>
                                    <li><strong>Immediate response</strong> for emergency contacts</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <!-- FAQ Quick Links -->
        <?php if (!$current_conversation): ?>
            <div class="row mb-5">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header bg-info text-white">
                            <h5 class="mb-0"><i class="fas fa-question-circle me-2"></i>Quick Help</h5>
                        </div>
                        <div class="card-body">
                            <p class="mb-3">Before contacting us, you might find answers in our FAQ section:</p>
                            <div class="row">
                                <div class="col-md-3 mb-3">
                                    <div class="d-flex align-items-center p-3 rounded" style="background: var(--pastel-blue);">
                                        <i class="fas fa-exclamation-circle fa-2x me-3 text-primary"></i>
                                        <div>
                                            <h6 class="mb-1">Lost Items</h6>
                                            <a href="faq.php#lost1" class="small text-decoration-none">View FAQ →</a>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-3 mb-3">
                                    <div class="d-flex align-items-center p-3 rounded" style="background: var(--pastel-mint);">
                                        <i class="fas fa-hand-holding-heart fa-2x me-3 text-success"></i>
                                        <div>
                                            <h6 class="mb-1">Found Items</h6>
                                            <a href="faq.php#found1" class="small text-decoration-none">View FAQ →</a>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-3 mb-3">
                                    <div class="d-flex align-items-center p-3 rounded" style="background: var(--pastel-lavender);">
                                        <i class="fas fa-user-circle fa-2x me-3" style="color: var(--accent-purple);"></i>
                                        <div>
                                            <h6 class="mb-1">Account Help</h6>
                                            <a href="faq.php#account1" class="small text-decoration-none">View FAQ →</a>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-3 mb-3">
                                    <div class="d-flex align-items-center p-3 rounded" style="background: var(--pastel-peach);">
                                        <i class="fas fa-shield-alt fa-2x me-3" style="color: var(--warning-yellow);"></i>
                                        <div>
                                            <h6 class="mb-1">Security</h6>
                                            <a href="faq.php#account2" class="small text-decoration-none">View FAQ →</a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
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
            // Auto-dismiss alerts after 3 seconds
            const autoDismissAlerts = document.querySelectorAll('.auto-dismiss');
            autoDismissAlerts.forEach(alert => {
                setTimeout(() => {
                    alert.classList.add('fade-out');
                    setTimeout(() => {
                        if (alert.parentNode) {
                            alert.parentNode.removeChild(alert);
                        }
                    }, 500);
                }, 3000); // 3 seconds
            });
            
            // Auto-scroll conversation to bottom
            const conversationContainer = document.querySelector('.conversation-container');
            if (conversationContainer) {
                conversationContainer.scrollTop = conversationContainer.scrollHeight;
            }
            
            // Form validation for new messages
            const contactForm = document.getElementById('contactForm');
            if (contactForm) {
                const nameInput = document.getElementById('name');
                const emailInput = document.getElementById('email');
                const subjectInput = document.getElementById('subject');
                const messageInput = document.getElementById('message');
                
                // Real-time validation
                if (nameInput) {
                    nameInput.addEventListener('input', validateName);
                }
                
                if (emailInput) {
                    emailInput.addEventListener('input', validateEmail);
                }
                
                if (subjectInput) {
                    subjectInput.addEventListener('input', validateSubject);
                }
                
                if (messageInput) {
                    messageInput.addEventListener('input', validateMessage);
                }
                
                function validateName() {
                    if (this.value.length < 2) {
                        this.classList.add('is-invalid');
                        this.classList.remove('is-valid');
                    } else {
                        this.classList.remove('is-invalid');
                        this.classList.add('is-valid');
                    }
                }
                
                function validateEmail() {
                    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                    if (this.value.length > 0) {
                        if (emailRegex.test(this.value)) {
                            this.classList.remove('is-invalid');
                            this.classList.add('is-valid');
                        } else {
                            this.classList.add('is-invalid');
                            this.classList.remove('is-valid');
                        }
                    } else {
                        this.classList.remove('is-invalid', 'is-valid');
                    }
                }
                
                function validateSubject() {
                    if (this.value.length < 5) {
                        this.classList.add('is-invalid');
                        this.classList.remove('is-valid');
                    } else {
                        this.classList.remove('is-invalid');
                        this.classList.add('is-valid');
                    }
                }
                
                function validateMessage() {
                    if (this.value.length < 10) {
                        this.classList.add('is-invalid');
                        this.classList.remove('is-valid');
                    } else {
                        this.classList.remove('is-invalid');
                        this.classList.add('is-valid');
                    }
                }
                
                // Form submission validation
                contactForm.addEventListener('submit', function(e) {
                    let valid = true;
                    const inputs = [nameInput, emailInput, subjectInput, messageInput].filter(input => input);
                    
                    // Check each required field
                    inputs.forEach(input => {
                        if (input.value.trim() === '') {
                            valid = false;
                            input.classList.add('is-invalid');
                            input.classList.remove('is-valid');
                        } else if (input.classList.contains('is-invalid')) {
                            valid = false;
                        }
                    });
                    
                    // Special checks
                    if (nameInput && nameInput.value.length < 2) {
                        valid = false;
                        nameInput.classList.add('is-invalid');
                    }
                    
                    if (subjectInput && subjectInput.value.length < 5) {
                        valid = false;
                        subjectInput.classList.add('is-invalid');
                    }
                    
                    if (messageInput && messageInput.value.length < 10) {
                        valid = false;
                        messageInput.classList.add('is-invalid');
                    }
                    
                    // Email validation
                    if (emailInput) {
                        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                        if (!emailRegex.test(emailInput.value)) {
                            valid = false;
                            emailInput.classList.add('is-invalid');
                        }
                    }
                    
                    if (!valid) {
                        e.preventDefault();
                        // Scroll to first error
                        const firstError = document.querySelector('.is-invalid');
                        if (firstError) {
                            firstError.scrollIntoView({ behavior: 'smooth', block: 'center' });
                            firstError.focus();
                        }
                    }
                });
            }
            
            // Auto-expand textarea in conversation reply
            const replyTextarea = document.querySelector('textarea[name="reply_message"]');
            if (replyTextarea) {
                replyTextarea.addEventListener('input', function() {
                    this.style.height = 'auto';
                    this.style.height = (this.scrollHeight) + 'px';
                });
            }
            
            // Urgent checkbox warning
            const urgentCheckbox = document.getElementById('urgent');
            if (urgentCheckbox) {
                urgentCheckbox.addEventListener('change', function() {
                    if (this.checked) {
                        if (!confirm('Are you sure this is an urgent matter? Urgent requests are for time-sensitive issues only.')) {
                            this.checked = false;
                        }
                    }
                });
            }
            
            // Real-time notification check
            function checkNewNotifications() {
                fetch('check_notifications.php')
                    .then(response => response.json())
                    .then(data => {
                        if (data.unread_count > 0) {
                            const badges = document.querySelectorAll('.notification-badge, .notification-badge-dropdown');
                            badges.forEach(badge => {
                                badge.textContent = data.unread_count;
                                badge.style.display = 'inline-block';
                            });
                            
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
                            const badges = document.querySelectorAll('.notification-badge, .notification-badge-dropdown');
                            badges.forEach(badge => {
                                badge.style.display = 'none';
                            });
                        }
                    })
                    .catch(error => console.error('Error checking notifications:', error));
            }
            
            <?php if (isset($_SESSION['user_id'])): ?>
            // Check for new messages in conversation
            const currentConversationId = <?php echo $current_conversation ? $current_conversation['id'] : 'null'; ?>;
            if (currentConversationId) {
                setInterval(function() {
                    fetch('check_conversation.php?conversation_id=' + currentConversationId)
                        .then(response => response.json())
                        .then(data => {
                            if (data.new_messages) {
                                location.reload();
                            }
                        })
                        .catch(error => console.error('Error checking conversation:', error));
                }, 10000); // Check every 10 seconds
            }
            
            setInterval(checkNewNotifications, 30000);
            <?php endif; ?>
        });
    </script>
</body>
</html>