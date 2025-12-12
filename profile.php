<?php
session_start();
require_once 'database.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Check if user is admin
$is_admin = isset($_SESSION['role']) && $_SESSION['role'] === 'admin';

// FIX: Check and create missing columns
$missing_columns = [];

// Check profile_picture column
$check_profile_pic = $conn->query("SHOW COLUMNS FROM User LIKE 'profile_picture'");
if ($check_profile_pic && $check_profile_pic->num_rows == 0) {
    $missing_columns[] = "ADD COLUMN profile_picture VARCHAR(255) NULL AFTER email";
}

// Check updated_at column
$check_updated_at = $conn->query("SHOW COLUMNS FROM User LIKE 'updated_at'");
if ($check_updated_at && $check_updated_at->num_rows == 0) {
    $missing_columns[] = "ADD COLUMN updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP";
}

// Add missing columns if any
if (!empty($missing_columns)) {
    $alter_sql = "ALTER TABLE User " . implode(", ", $missing_columns);
    $alter_result = $conn->query($alter_sql);
    if (!$alter_result) {
        error_log("Failed to add missing columns: " . $conn->error);
    }
}

// Get user data
$user_id = $_SESSION['user_id'];
$sql = "SELECT * FROM User WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

// Initialize missing fields if they don't exist
if (!isset($user['profile_picture'])) {
    $user['profile_picture'] = null;
}
if (!isset($user['updated_at'])) {
    $user['updated_at'] = $user['created_at']; // Fallback to created_at
}

// Get user statistics
$sql_lost = "SELECT COUNT(*) as count FROM Item WHERE user_id = ? AND status = 'lost'";
$stmt_lost = $conn->prepare($sql_lost);
$stmt_lost->bind_param("i", $user_id);
$stmt_lost->execute();
$lost_count = $stmt_lost->get_result()->fetch_assoc()['count'];

$sql_found = "SELECT COUNT(*) as count FROM Item WHERE user_id = ? AND status = 'found'";
$stmt_found = $conn->prepare($sql_found);
$stmt_found->bind_param("i", $user_id);
$stmt_found->execute();
$found_count = $stmt_found->get_result()->fetch_assoc()['count'];

$sql_claimed = "SELECT COUNT(*) as count FROM Item WHERE user_id = ? AND status = 'claimed'";
$stmt_claimed = $conn->prepare($sql_claimed);
$stmt_claimed->bind_param("i", $user_id);
$stmt_claimed->execute();
$claimed_count = $stmt_claimed->get_result()->fetch_assoc()['count'];

$sql_total = "SELECT COUNT(*) as count FROM Item WHERE user_id = ?";
$stmt_total = $conn->prepare($sql_total);
$stmt_total->bind_param("i", $user_id);
$stmt_total->execute();
$total_items = $stmt_total->get_result()->fetch_assoc()['count'];

// Handle profile update
$update_success = false;
$update_error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['update_profile'])) {
        $username = trim($_POST['username']);
        $email = trim($_POST['email']);
        $current_password = $_POST['current_password'];
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];
        
        $errors = [];
        
        // Validate inputs
        if (empty($username)) {
            $errors[] = "Username is required";
        }
        
        if (empty($email)) {
            $errors[] = "Email is required";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = "Invalid email format";
        }
        
        // Check if username already exists (excluding current user)
        $check_username = $conn->prepare("SELECT id FROM User WHERE username = ? AND id != ?");
        $check_username->bind_param("si", $username, $user_id);
        $check_username->execute();
        if ($check_username->get_result()->num_rows > 0) {
            $errors[] = "Username already taken";
        }
        
        // Check if email already exists (excluding current user)
        $check_email = $conn->prepare("SELECT id FROM User WHERE email = ? AND id != ?");
        $check_email->bind_param("si", $email, $user_id);
        $check_email->execute();
        if ($check_email->get_result()->num_rows > 0) {
            $errors[] = "Email already registered";
        }
        
        // Handle password change if provided
        if (!empty($new_password)) {
            if (empty($current_password)) {
                $errors[] = "Current password is required to change password";
            } elseif (!password_verify($current_password, $user['password'])) {
                $errors[] = "Current password is incorrect";
            } elseif (strlen($new_password) < 6) {
                $errors[] = "New password must be at least 6 characters long";
            } elseif ($new_password !== $confirm_password) {
                $errors[] = "New passwords do not match";
            }
        }
        
        if (empty($errors)) {
            // Update user data - FIX: Handle missing updated_at column
            if (!empty($new_password)) {
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                // Check if updated_at column exists
                $check_updated = $conn->query("SHOW COLUMNS FROM User LIKE 'updated_at'");
                if ($check_updated && $check_updated->num_rows > 0) {
                    $sql = "UPDATE User SET username = ?, email = ?, password = ?, updated_at = NOW() WHERE id = ?";
                } else {
                    $sql = "UPDATE User SET username = ?, email = ?, password = ? WHERE id = ?";
                }
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("sssi", $username, $email, $hashed_password, $user_id);
            } else {
                // Check if updated_at column exists
                $check_updated = $conn->query("SHOW COLUMNS FROM User LIKE 'updated_at'");
                if ($check_updated && $check_updated->num_rows > 0) {
                    $sql = "UPDATE User SET username = ?, email = ?, updated_at = NOW() WHERE id = ?";
                } else {
                    $sql = "UPDATE User SET username = ?, email = ? WHERE id = ?";
                }
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("ssi", $username, $email, $user_id);
            }
            
            if ($stmt->execute()) {
                $update_success = true;
                // Update session data
                $_SESSION['username'] = $username;
                $_SESSION['email'] = $email;
                // Refresh user data
                $user['username'] = $username;
                $user['email'] = $email;
            } else {
                $update_error = "Failed to update profile. Please try again.";
            }
        } else {
            $update_error = implode("<br>", $errors);
        }
    }
    
    // Handle profile picture upload
    if (isset($_POST['update_avatar']) && isset($_FILES['profile_picture'])) {
        $upload_dir = 'uploads/profiles/';
        
        // Create directory if it doesn't exist
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }
        
        $file = $_FILES['profile_picture'];
        $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
        $max_size = 2 * 1024 * 1024; // 2MB
        
        // Check for upload errors
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $update_error = "File upload error: " . $file['error'];
        }
        // Check file type
        elseif (!in_array($file['type'], $allowed_types)) {
            $update_error = "Only JPG, PNG, and GIF images are allowed.";
        }
        // Check file size
        elseif ($file['size'] > $max_size) {
            $update_error = "File size must be less than 2MB.";
        }
        // Validate image
        elseif (!getimagesize($file['tmp_name'])) {
            $update_error = "Uploaded file is not a valid image.";
        }
        else {
            // Generate unique filename
            $file_extension = pathinfo($file['name'], PATHINFO_EXTENSION);
            $filename = 'profile_' . $user_id . '_' . time() . '.' . $file_extension;
            $filepath = $upload_dir . $filename;
            
            // Delete old profile picture if exists
            if (!empty($user['profile_picture'])) {
                $old_filepath = $upload_dir . $user['profile_picture'];
                if (file_exists($old_filepath)) {
                    unlink($old_filepath);
                }
            }
            
            // Move uploaded file
            if (move_uploaded_file($file['tmp_name'], $filepath)) {
                // Update database - FIX: Handle missing updated_at column
                $check_updated = $conn->query("SHOW COLUMNS FROM User LIKE 'updated_at'");
                if ($check_updated && $check_updated->num_rows > 0) {
                    $sql = "UPDATE User SET profile_picture = ?, updated_at = NOW() WHERE id = ?";
                } else {
                    $sql = "UPDATE User SET profile_picture = ? WHERE id = ?";
                }
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("si", $filename, $user_id);
                
                if ($stmt->execute()) {
                    $update_success = true;
                    $user['profile_picture'] = $filename;
                } else {
                    $update_error = "Failed to update profile picture in database.";
                    // Delete the uploaded file if database update failed
                    unlink($filepath);
                }
            } else {
                $update_error = "Failed to upload file. Please try again.";
            }
        }
    }
    
    // Handle profile picture removal
    if (isset($_POST['remove_avatar'])) {
        if (!empty($user['profile_picture'])) {
            $filepath = 'uploads/profiles/' . $user['profile_picture'];
            if (file_exists($filepath)) {
                unlink($filepath);
            }
            
            // Update database - FIX: Handle missing updated_at column
            $check_updated = $conn->query("SHOW COLUMNS FROM User LIKE 'updated_at'");
            if ($check_updated && $check_updated->num_rows > 0) {
                $sql = "UPDATE User SET profile_picture = NULL, updated_at = NOW() WHERE id = ?";
            } else {
                $sql = "UPDATE User SET profile_picture = NULL WHERE id = ?";
            }
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $user_id);
            
            if ($stmt->execute()) {
                $update_success = true;
                $user['profile_picture'] = null;
            } else {
                $update_error = "Failed to remove profile picture.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - UEP Lost and Found Hub</title>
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
            padding: 4rem 0;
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
        
        .stats-card {
            border-radius: 12px;
            transition: all 0.3s ease;
            border-left: 4px solid transparent;
            background: white;
        }
        
        .stats-card:hover {
            border-left-color: var(--accent-pink);
            background-color: var(--light-pink);
        }
        
        .admin-badge {
            background: linear-gradient(135deg, var(--accent-pink) 0%, var(--accent-purple) 100%);
            color: white;
            font-size: 0.7rem;
            padding: 0.2rem 0.5rem;
            border-radius: 15px;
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
        
        .floating-icon {
            animation: float 3s ease-in-out infinite;
        }
        
        @keyframes float {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-10px); }
        }
        
        .profile-header {
            background: linear-gradient(135deg, var(--accent-pink) 0%, var(--accent-blue) 100%);
            color: white;
            padding: 2rem;
            border-radius: 15px;
            margin-bottom: 2rem;
        }
        
        .avatar {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--accent-pink), var(--accent-purple));
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 3rem;
            color: white;
            margin: 0 auto;
            border: 4px solid white;
            box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.2);
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
        }
        
        .avatar-upload {
            position: relative;
            display: inline-block;
        }
        
        .avatar-upload-btn {
            position: absolute;
            bottom: 5px;
            right: 5px;
            width: 35px;
            height: 35px;
            border-radius: 50%;
            background: var(--accent-blue);
            color: white;
            border: 2px solid white;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .avatar-upload-btn:hover {
            background: var(--accent-pink);
            transform: scale(1.1);
        }
        
        .form-control {
            border-radius: 10px;
            padding: 12px 15px;
            border: 2px solid #e9ecef;
            transition: all 0.3s ease;
        }
        
        .form-control:focus {
            border-color: var(--accent-blue);
            box-shadow: 0 0 0 0.2rem rgba(74, 144, 226, 0.25);
        }
        
        /* Buttons */
        .btn-primary {
            background: linear-gradient(135deg, var(--accent-blue) 0%, #2980b9 100%);
            border: none;
            border-radius: 10px;
            padding: 12px 30px;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        
        .btn-primary:hover {
            background: linear-gradient(135deg, #2980b9 0%, var(--accent-blue) 100%);
            transform: translateY(-2px);
            box-shadow: 0 0.5rem 1.5rem rgba(74, 144, 226, 0.4);
        }
        
        .btn-outline-primary {
            color: var(--accent-blue);
            border-color: var(--accent-blue);
        }
        
        .btn-outline-primary:hover {
            background: var(--accent-blue);
            color: white;
        }
        
        .btn-outline-danger {
            color: var(--danger-red);
            border-color: var(--danger-red);
        }
        
        .btn-outline-danger:hover {
            background: var(--danger-red);
            color: white;
        }
        
        .btn-success {
            background: linear-gradient(135deg, var(--success-green) 0%, #27ae60 100%);
            border: none;
        }
        
        .activity-item {
            border-left: 3px solid var(--accent-blue);
            padding-left: 1rem;
            margin-bottom: 1rem;
        }
        
        .badge-custom {
            font-size: 0.75rem;
            padding: 0.4rem 0.8rem;
            border-radius: 15px;
        }
        
        .preview-image {
            max-width: 150px;
            max-height: 150px;
            border-radius: 10px;
            margin: 10px 0;
            display: none;
        }
        
        /* Card Headers */
        .card-header.bg-primary {
            background: linear-gradient(135deg, var(--accent-blue) 0%, #2980b9 100%) !important;
        }
        
        .card-header.bg-info {
            background: linear-gradient(135deg, var(--info-teal) 0%, #138496 100%) !important;
        }
        
        .card-header.bg-success {
            background: linear-gradient(135deg, var(--success-green) 0%, #27ae60 100%) !important;
        }
        
        /* Badge Colors */
        .badge.bg-primary {
            background-color: var(--accent-blue) !important;
        }
        
        .badge.bg-secondary {
            background-color: #6c757d !important;
        }
        
        .badge.bg-warning {
            background-color: var(--warning-yellow) !important;
            color: black;
        }
        
        .badge.bg-success {
            background-color: var(--success-green) !important;
        }
        
        .badge.bg-danger {
            background-color: var(--danger-red) !important;
        }
        
        /* Alert Colors */
        .alert-success {
            background: linear-gradient(135deg, var(--pastel-mint), #e9f9ee);
            border-color: var(--success-green);
            color: var(--dark-text);
        }
        
        .alert-danger {
            background: linear-gradient(135deg, #ffeaea, #ffcccc);
            border-color: var(--danger-red);
            color: var(--dark-text);
        }
        
        /* Text Colors */
        .text-primary {
            color: var(--accent-blue) !important;
        }
        
        .text-success {
            color: var(--success-green) !important;
        }
        
        .text-danger {
            color: var(--danger-red) !important;
        }
        
        .text-warning {
            color: var(--warning-yellow) !important;
        }
        
        .text-info {
            color: var(--info-teal) !important;
        }
        
        .text-muted {
            color: #6c757d !important;
        }
        
        /* Footer */
        footer {
            background: var(--dark-bg) !important;
            margin-top: 3rem;
        }
        
        /* Stats Card Border Colors */
        .border-start.border-danger {
            border-color: var(--danger-red) !important;
        }
        
        .border-start.border-success {
            border-color: var(--success-green) !important;
        }
        
        .border-start.border-primary {
            border-color: var(--accent-blue) !important;
        }
        
        .border-start.border-warning {
            border-color: var(--warning-yellow) !important;
        }
        
        /* Responsive Design */
        @media (max-width: 768px) {
            .hero-section {
                padding: 2rem 0;
            }
            
            .avatar {
                width: 100px;
                height: 100px;
                font-size: 2.5rem;
            }
            
            .card-body {
                padding: 1rem;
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
                        <a class="nav-link" href="success_stories.php">
                            <i class="fas fa-trophy me-1"></i>Success Stories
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
                        
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle text-warning active" href="#" id="userDropdown" role="button" data-bs-toggle="dropdown">
                                <i class="fas fa-user me-1"></i>
                                <?php echo htmlspecialchars($_SESSION['username']); ?>
                                <?php if ($is_admin): ?>
                                    <span class="admin-badge ms-1">ADMIN</span>
                                <?php endif; ?>
                            </a>
                            <ul class="dropdown-menu">
                                <li><a class="dropdown-item active" href="profile.php"><i class="fas fa-user-circle me-2"></i>My Profile</a></li>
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
        <div class="container text-center position-relative">
            <div class="floating-icon">
                <i class="fas fa-user-circle fa-4x mb-4 opacity-75"></i>
            </div>
            <h1 class="display-4 fw-bold mb-3">My Profile</h1>
            <p class="lead fs-4 mb-4">Manage your account and track your activity</p>
        </div>
    </div>

    <!-- Main Content -->
    <div class="container">
        <div class="row">
            <div class="col-lg-4">
                <!-- Profile Summary -->
                <div class="card mb-4">
                    <div class="card-header bg-primary text-white text-center">
                        <h5 class="mb-0"><i class="fas fa-user me-2"></i>Profile Summary</h5>
                    </div>
                    <div class="card-body text-center">
                        <div class="avatar-upload mb-3">
                            <div class="avatar" id="profileAvatar" style="<?php 
                                echo !empty($user['profile_picture']) ? 
                                'background-image: url(uploads/profiles/' . htmlspecialchars($user['profile_picture']) . ')' : 
                                ''; 
                            ?>">
                                <?php if (empty($user['profile_picture'])): ?>
                                    <i class="fas fa-user"></i>
                                <?php endif; ?>
                            </div>
                            <label for="profilePictureInput" class="avatar-upload-btn" title="Change Profile Picture">
                                <i class="fas fa-camera"></i>
                            </label>
                        </div>
                        
                        <h4 class="fw-bold"><?php echo htmlspecialchars($user['username']); ?></h4>
                        <p class="text-muted mb-2"><?php echo htmlspecialchars($user['email']); ?></p>
                        <?php if ($is_admin): ?>
                            <span class="badge bg-warning text-dark mb-3">Administrator</span>
                        <?php else: ?>
                            <span class="badge bg-secondary mb-3">Member</span>
                        <?php endif; ?>
                        
                        <div class="row mt-4">
                            <div class="col-6">
                                <div class="stats-card p-3">
                                    <h5 class="fw-bold text-primary"><?php echo $total_items; ?></h5>
                                    <small class="text-muted">Total Items</small>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="stats-card p-3">
                                    <h5 class="fw-bold text-success"><?php echo $claimed_count; ?></h5>
                                    <small class="text-muted">Success Stories</small>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mt-3">
                            <small class="text-muted">
                                <i class="fas fa-calendar me-1"></i>
                                Member since <?php echo date('M Y', strtotime($user['created_at'])); ?>
                            </small>
                        </div>
                    </div>
                </div>

                <!-- Profile Picture Upload Form -->
                <div class="card mb-4">
                    <div class="card-header bg-info text-white">
                        <h5 class="mb-0"><i class="fas fa-camera me-2"></i>Profile Picture</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="" enctype="multipart/form-data" id="avatarForm">
                            <input type="file" id="profilePictureInput" name="profile_picture" accept="image/*" class="d-none" onchange="previewImage(this)">
                            
                            <div class="mb-3">
                                <label class="form-label">Upload New Picture</label>
                                <div class="input-group">
                                    <input type="text" class="form-control" id="fileName" placeholder="Choose file..." readonly>
                                    <button class="btn btn-outline-primary" type="button" onclick="document.getElementById('profilePictureInput').click()">
                                        <i class="fas fa-folder-open"></i>
                                    </button>
                                </div>
                                <div class="form-text">
                                    Supported formats: JPG, PNG, GIF. Max size: 2MB
                                </div>
                            </div>
                            
                            <img id="imagePreview" class="preview-image" alt="Preview">
                            
                            <div class="d-grid gap-2">
                                <button type="submit" name="update_avatar" class="btn btn-primary">
                                    <i class="fas fa-upload me-2"></i>Upload Picture
                                </button>
                                <?php if (!empty($user['profile_picture'])): ?>
                                    <button type="submit" name="remove_avatar" class="btn btn-outline-danger" onclick="return confirm('Are you sure you want to remove your profile picture?')">
                                        <i class="fas fa-trash me-2"></i>Remove Picture
                                    </button>
                                <?php endif; ?>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Quick Stats -->
                <div class="card">
                    <div class="card-header bg-info text-white">
                        <h5 class="mb-0"><i class="fas fa-chart-bar me-2"></i>My Statistics</h5>
                    </div>
                    <div class="card-body">
                        <div class="stats-card p-3 mb-3 border-start border-danger">
                            <div class="d-flex justify-content-between align-items-center">
                                <span><i class="fas fa-exclamation-circle text-danger me-2"></i>Lost Items</span>
                                <span class="fw-bold text-danger"><?php echo $lost_count; ?></span>
                            </div>
                        </div>
                        
                        <div class="stats-card p-3 mb-3 border-start border-success">
                            <div class="d-flex justify-content-between align-items-center">
                                <span><i class="fas fa-hand-holding-heart text-success me-2"></i>Found Items</span>
                                <span class="fw-bold text-success"><?php echo $found_count; ?></span>
                            </div>
                        </div>
                        
                        <div class="stats-card p-3 mb-3 border-start border-primary">
                            <div class="d-flex justify-content-between align-items-center">
                                <span><i class="fas fa-check-circle text-primary me-2"></i>Claimed Items</span>
                                <span class="fw-bold text-primary"><?php echo $claimed_count; ?></span>
                            </div>
                        </div>
                        
                        <div class="stats-card p-3 border-start border-warning">
                            <div class="d-flex justify-content-between align-items-center">
                                <span><i class="fas fa-trophy text-warning me-2"></i>Success Rate</span>
                                <span class="fw-bold text-warning">
                                    <?php echo $total_items > 0 ? round(($claimed_count / $total_items) * 100, 1) : 0; ?>%
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-8">
                <!-- Profile Update Form -->
                <div class="card mb-4">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0"><i class="fas fa-edit me-2"></i>Edit Profile</h5>
                    </div>
                    <div class="card-body">
                        <?php if ($update_success): ?>
                            <div class="alert alert-success">
                                <i class="fas fa-check-circle"></i> Profile updated successfully!
                            </div>
                        <?php endif; ?>
                        
                        <?php if ($update_error): ?>
                            <div class="alert alert-danger">
                                <i class="fas fa-exclamation-triangle"></i> <?php echo $update_error; ?>
                            </div>
                        <?php endif; ?>
                        
                        <form method="POST" action="">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="username" class="form-label">Username</label>
                                        <input type="text" class="form-control" id="username" name="username" 
                                               value="<?php echo htmlspecialchars($user['username']); ?>" required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="email" class="form-label">Email Address</label>
                                        <input type="email" class="form-control" id="email" name="email" 
                                               value="<?php echo htmlspecialchars($user['email']); ?>" required>
                                    </div>
                                </div>
                            </div>
                            
                            <h6 class="mt-4 mb-3 text-muted">Change Password (optional)</h6>
                            
                            <div class="row">
                                <div class="col-md-4">
                                    <div class="mb-3">
                                        <label for="current_password" class="form-label">Current Password</label>
                                        <input type="password" class="form-control" id="current_password" name="current_password">
                                        <div class="form-text">Required only if changing password</div>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="mb-3">
                                        <label for="new_password" class="form-label">New Password</label>
                                        <input type="password" class="form-control" id="new_password" name="new_password">
                                        <div class="form-text">Min. 6 characters</div>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="mb-3">
                                        <label for="confirm_password" class="form-label">Confirm Password</label>
                                        <input type="password" class="form-control" id="confirm_password" name="confirm_password">
                                    </div>
                                </div>
                            </div>
                            
                            <div class="d-grid">
                                <button type="submit" name="update_profile" class="btn btn-primary btn-lg">
                                    <i class="fas fa-save me-2"></i> Update Profile
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Recent Activity -->
                <div class="card">
                    <div class="card-header bg-success text-white">
                        <h5 class="mb-0"><i class="fas fa-history me-2"></i>Recent Activity</h5>
                    </div>
                    <div class="card-body">
                        <?php
                        // Get recent items
                        $sql_recent = "SELECT * FROM Item WHERE user_id = ? ORDER BY created_at DESC LIMIT 5";
                        $stmt_recent = $conn->prepare($sql_recent);
                        $stmt_recent->bind_param("i", $user_id);
                        $stmt_recent->execute();
                        $recent_items = $stmt_recent->get_result();
                        
                        if ($recent_items->num_rows > 0) {
                            while($item = $recent_items->fetch_assoc()) {
                                $status_badge = '';
                                $status_icon = '';
                                switch($item['status']) {
                                    case 'lost':
                                        $status_badge = 'bg-danger';
                                        $status_icon = 'fa-exclamation-circle';
                                        break;
                                    case 'found':
                                        $status_badge = 'bg-success';
                                        $status_icon = 'fa-hand-holding-heart';
                                        break;
                                    case 'claimed':
                                        $status_badge = 'bg-primary';
                                        $status_icon = 'fa-check-circle';
                                        break;
                                }
                                
                                echo '<div class="activity-item">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div class="flex-grow-1">
                                            <h6 class="mb-1">' . htmlspecialchars($item['title']) . '</h6>
                                            <p class="small text-muted mb-1">' . htmlspecialchars(substr($item['description'], 0, 80)) . '...</p>
                                            <small class="text-muted">
                                                <i class="fas fa-calendar me-1"></i>' . date('M j, Y g:i A', strtotime($item['created_at'])) . '
                                            </small>
                                        </div>
                                        <span class="badge ' . $status_badge . ' badge-custom ms-2">
                                            <i class="fas ' . $status_icon . ' me-1"></i>' . ucfirst($item['status']) . '
                                        </span>
                                    </div>
                                </div>';
                            }
                        } else {
                            echo '<div class="text-center py-4">
                                <i class="fas fa-inbox fa-2x text-muted mb-3"></i>
                                <p class="text-muted">No recent activity found.</p>
                                <a href="report_lost.php" class="btn btn-primary btn-sm">
                                    <i class="fas fa-plus me-1"></i>Report Your First Item
                                </a>
                            </div>';
                        }
                        ?>
                        
                        <div class="text-center mt-3">
                            <a href="my_items.php" class="btn btn-outline-primary btn-sm">
                                <i class="fas fa-list me-1"></i>View All My Items
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="text-white py-5 mt-5">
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
                        <li><a href="index.php" class="text-muted text-decoration-none">Home</a></li>
                        <li><a href="lost_items.php" class="text-muted text-decoration-none">Lost Items</a></li>
                        <li><a href="found_items.php" class="text-muted text-decoration-none">Found Items</a></li>
                        <li><a href="profile.php" class="text-muted text-decoration-none">My Profile</a></li>
                    </ul>
                </div>
                <div class="col-md-3 mb-4">
                    <h6 class="fw-bold">Get Help</h6>
                    <ul class="list-unstyled">
                        <li><a href="faq.php" class="text-muted text-decoration-none">FAQ</a></li>
                        <li><a href="contact.php" class="text-muted text-decoration-none">Contact Us</a></li>
                        <li><a href="privacy.php" class="text-muted text-decoration-none">Privacy Policy</a></li>
                        <li><a href="terms.php" class="text-muted text-decoration-none">Terms of Service</a></li>
                    </ul>
                </div>
                <div class="col-md-3 mb-4">
                    <h6 class="fw-bold">Connect With Us</h6>
                    <div class="d-flex gap-3 mt-3">
                        <a href="#" class="text-muted"><i class="fab fa-facebook-f fa-lg"></i></a>
                        <a href="#" class="text-muted"><i class="fab fa-twitter fa-lg"></i></a>
                        <a href="#" class="text-muted"><i class="fab fa-instagram fa-lg"></i></a>
                        <a href="#" class="text-muted"><i class="fab fa-linkedin-in fa-lg"></i></a>
                    </div>
                </div>
            </div>
            <hr class="my-4 bg-secondary">
            <div class="row align-items-center">
                <div class="col-md-6">
                    <p class="text-muted mb-0">&copy; 2025 UEP Lost and Found Hub. All rights reserved.</p>
                </div>
                <div class="col-md-6 text-md-end">
                    <p class="text-muted mb-0">Made with <i class="fas fa-heart text-danger"></i> for the UEP Community</p>
                </div>
            </div>
        </div>
    </footer>

    <!-- JavaScript -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function previewImage(input) {
            const preview = document.getElementById('imagePreview');
            const fileName = document.getElementById('fileName');
            
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                
                reader.onload = function(e) {
                    preview.src = e.target.result;
                    preview.style.display = 'block';
                }
                
                reader.readAsDataURL(input.files[0]);
                fileName.value = input.files[0].name;
            }
        }
        
        // Update avatar preview when new image is uploaded
        document.getElementById('profilePictureInput').addEventListener('change', function() {
            if (this.files && this.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    document.getElementById('profileAvatar').style.backgroundImage = 'url(' + e.target.result + ')';
                    document.getElementById('profileAvatar').innerHTML = '';
                }
                reader.readAsDataURL(this.files[0]);
            }
        });
        
        // Auto-hide alerts after 5 seconds
        setTimeout(function() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                const bsAlert = new bootstrap.Alert(alert);
                bsAlert.close();
            });
        }, 5000);
    </script>
</body>
</html>