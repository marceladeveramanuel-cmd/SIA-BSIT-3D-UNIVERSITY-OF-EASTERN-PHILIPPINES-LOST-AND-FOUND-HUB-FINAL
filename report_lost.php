<?php
session_start();
require_once 'database.php';

// Check if user is logged in - this should be at the top for both GET and POST
if (!isset($_SESSION['user_id'])) {
    $_SESSION['error'] = "You must be logged in to report a lost item.";
    header('Location: login.php');
    exit();
}

// Check if form is submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get form data
    $title = trim($_POST['title'] ?? '');
    $category = $_POST['category'] ?? '';
    $description = trim($_POST['description'] ?? '');
    $location_lost = trim($_POST['location_lost'] ?? '');
    $date_lost = $_POST['date_lost'] ?? '';
    $user_id = $_SESSION['user_id'];

    // Validate required fields
    $errors = [];

    if (empty($title)) {
        $errors[] = "Item title is required";
    }

    if (empty($category)) {
        $errors[] = "Category is required";
    }

    if (empty($description)) {
        $errors[] = "Description is required";
    }

    if (empty($location_lost)) {
        $errors[] = "Location is required";
    }

    if (empty($date_lost)) {
        $errors[] = "Date lost is required";
    }

    // Validate date
    if (!empty($date_lost) && strtotime($date_lost) > time()) {
        $errors[] = "Date lost cannot be in the future";
    }

    // If there are errors, redirect back with errors
    if (!empty($errors)) {
        $_SESSION['errors'] = $errors;
        $_SESSION['form_data'] = $_POST;
        header('Location: report_lost.php');
        exit();
    }

    // Handle image upload
    $image_path = null;
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
        $max_size = 5 * 1024 * 1024; // 5MB
        
        $file_type = $_FILES['image']['type'];
        $file_size = $_FILES['image']['size'];
        
        // Validate file type
        if (!in_array($file_type, $allowed_types)) {
            $errors[] = "Only JPG, JPEG, PNG, and GIF images are allowed";
        }
        
        // Validate file size
        if ($file_size > $max_size) {
            $errors[] = "Image size must be less than 5MB";
        }
        
        if (empty($errors)) {
            // Create uploads directory if it doesn't exist
            $upload_dir = 'uploads/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }
            
            // Generate unique filename
            $file_extension = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
            $filename = uniqid() . '_' . time() . '.' . $file_extension;
            $image_path = $filename;
            $full_path = $upload_dir . $filename;
            
            // Move uploaded file
            if (!move_uploaded_file($_FILES['image']['tmp_name'], $full_path)) {
                $errors[] = "Failed to upload image";
            }
        }
    }

    // If there are errors with image, redirect back
    if (!empty($errors)) {
        $_SESSION['errors'] = $errors;
        $_SESSION['form_data'] = $_POST;
        header('Location: report_lost.php');
        exit();
    }

    try {
        // Start transaction
        $conn->begin_transaction();
        
        // Insert into Item table
        $sql_item = "INSERT INTO Item (title, description, category, status, image, location_found_lost, date_found_lost, user_id) 
                     VALUES (?, ?, ?, 'lost', ?, ?, ?, ?)";
        
        $stmt_item = $conn->prepare($sql_item);
        if (!$stmt_item) {
            throw new Exception("Prepare failed: " . $conn->error);
        }
        
        $stmt_item->bind_param("ssssssi", $title, $description, $category, $image_path, $location_lost, $date_lost, $user_id);
        
        if (!$stmt_item->execute()) {
            throw new Exception("Failed to insert item: " . $stmt_item->error);
        }
        
        $item_id = $stmt_item->insert_id;
        $stmt_item->close();
        
        // Insert into Report table
        $current_date = date('Y-m-d');
        $sql_report = "INSERT INTO Report (item_id, user_id, report_type, report_date, status) 
                       VALUES (?, ?, 'lost', ?, 'open')";
        
        $stmt_report = $conn->prepare($sql_report);
        if (!$stmt_report) {
            throw new Exception("Prepare failed: " . $conn->error);
        }
        
        $stmt_report->bind_param("iis", $item_id, $user_id, $current_date);
        
        if (!$stmt_report->execute()) {
            throw new Exception("Failed to create report: " . $stmt_report->error);
        }
        
        $stmt_report->close();
        
        // Commit transaction
        $conn->commit();
        
        // Success - redirect to item details or success page
        $_SESSION['success'] = "Item reported successfully!";
        header('Location: item_details.php?id=' . $item_id);
        exit();
        
    } catch (Exception $e) {
        // Rollback transaction on error
        $conn->rollback();
        
        // Delete uploaded file if it was created
        if ($image_path && file_exists('uploads/' . $image_path)) {
            unlink('uploads/' . $image_path);
        }
        
        error_log("Report error: " . $e->getMessage());
        $_SESSION['errors'] = ["An error occurred while reporting the item. Please try again."];
        header('Location: report_lost.php');
        exit();
    }
}

// If not POST request, show the form
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Report Lost Item - UEP Lost and Found</title>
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
            --danger-pastel: #ffb3ba;
            --success-pastel: #c1f0c1;
            --warning-pastel: #ffdfba;
        }
        
        body {
            background: linear-gradient(135deg, var(--light-pink) 0%, var(--light-blue) 100%);
            min-height: 100vh;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .hero-section {
            background: linear-gradient(135deg, var(--soft-pink) 0%, var(--soft-blue) 100%);
            color: #5a5a5a;
            padding: 3rem 0;
            margin-bottom: 2rem;
            box-shadow: 0 4px 20px rgba(255, 177, 193, 0.2);
        }
        
        .card {
            box-shadow: 0 8px 25px rgba(255, 177, 193, 0.15);
            border: 2px solid rgba(255, 255, 255, 0.5);
            border-radius: 20px;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
        }
        
        .card-header {
            background: linear-gradient(135deg, var(--soft-pink), var(--soft-blue));
            color: #5a5a5a;
            border-radius: 20px 20px 0 0 !important;
            border-bottom: 2px solid rgba(255, 255, 255, 0.5);
        }
        
        .required:after {
            content: " *";
            color: var(--deep-pink);
            font-weight: bold;
        }
        
        .nav-link {
            font-weight: 500;
            transition: all 0.3s ease;
            color: rgba(255, 255, 255, 0.9) !important;
        }
        
        .nav-link:hover {
            color: white !important;
            transform: translateY(-2px);
        }
        
        .navbar-dark.bg-dark {
            background: linear-gradient(135deg, var(--deep-blue), var(--deep-pink)) !important;
        }
        
        .footer-bg {
            background: linear-gradient(135deg, var(--deep-blue), var(--deep-pink)) !important;
        }
        
        .user-welcome {
            background: linear-gradient(135deg, var(--pastel-pink), var(--pastel-blue));
            border-radius: 15px;
            padding: 15px 20px;
            margin-bottom: 25px;
            border: 2px solid rgba(255, 255, 255, 0.5);
            color: #5a5a5a;
            box-shadow: 0 4px 15px rgba(255, 177, 193, 0.15);
        }
        
        .form-control, .form-select {
            border: 2px solid var(--pastel-blue);
            border-radius: 12px;
            padding: 0.75rem 1rem;
            transition: all 0.3s ease;
            background: rgba(255, 255, 255, 0.9);
        }
        
        .form-control:focus, .form-select:focus {
            border-color: var(--soft-pink);
            box-shadow: 0 0 0 0.25rem rgba(255, 177, 193, 0.25);
            background: white;
        }
        
        .form-text {
            color: #777;
            font-size: 0.875rem;
        }
        
        .btn-danger {
            background: linear-gradient(135deg, var(--danger-pastel), #ffa8b1);
            border: 2px solid var(--danger-pastel);
            color: #5a5a5a;
            border-radius: 15px;
            padding: 0.75rem 1.5rem;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        
        .btn-danger:hover {
            background: linear-gradient(135deg, #ffa8b1, var(--danger-pastel));
            border-color: #ffa8b1;
            color: #5a5a5a;
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(255, 168, 177, 0.4);
        }
        
        .btn-secondary {
            background: linear-gradient(135deg, #d1d1d1, #b8b8b8);
            border: 2px solid #d1d1d1;
            color: #5a5a5a;
            border-radius: 15px;
            padding: 0.75rem 1.5rem;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        
        .btn-secondary:hover {
            background: linear-gradient(135deg, #b8b8b8, #d1d1d1);
            border-color: #b8b8b8;
            color: #5a5a5a;
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(209, 209, 209, 0.4);
        }
        
        .alert-danger {
            background: linear-gradient(135deg, var(--danger-pastel), #ffa8b1);
            border: 2px solid var(--danger-pastel);
            color: #5a5a5a;
            border-radius: 15px;
        }
        
        .alert-success {
            background: linear-gradient(135deg, var(--success-pastel), #a8e6a8);
            border: 2px solid var(--success-pastel);
            color: #5a5a5a;
            border-radius: 15px;
        }
        
        .text-warning {
            color: #ffcc00 !important;
        }
        
        .display-5 {
            color: #5a5a5a;
            text-shadow: 2px 2px 4px rgba(255, 255, 255, 0.5);
        }
        
        .lead {
            color: #666;
        }
        
        .form-label {
            color: #5a5a5a;
            font-weight: 500;
        }
        
        input[type="date"]::-webkit-calendar-picker-indicator {
            filter: invert(0.5) sepia(1) saturate(5) hue-rotate(300deg);
            cursor: pointer;
        }
        
        .nav-brand {
            font-weight: 700;
            color: white !important;
        }
        
        .nav-brand:hover {
            color: #ffcc00 !important;
        }
        
        .container {
            max-width: 1200px;
        }
        
        .card-body {
            padding: 2rem;
        }
        
        .hero-section h1 i {
            color: var(--deep-blue);
        }
        
        .card-header h4 i {
            color: var(--deep-pink);
        }
        
        .btn-danger i {
            color: var(--deep-blue);
        }
        
        .btn-secondary i {
            color: #666;
        }
        
        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .card {
            animation: fadeIn 0.6s ease-out;
        }
        
        .user-welcome i {
            color: var(--deep-pink);
        }
        
        .user-welcome strong {
            color: var(--deep-blue);
        }
        
        textarea.form-control {
            min-height: 120px;
        }
        
        .card-header.bg-danger {
            background: linear-gradient(135deg, var(--soft-pink), var(--soft-blue)) !important;
            color: #5a5a5a !important;
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand fw-bold nav-brand" href="index.php">
                <i class="fas fa-search me-2"></i>UEP Lost & Found Hub
            </a>
            
            <!-- Navigation Links -->
            <div class="navbar-nav ms-auto">
                <a class="nav-link mx-2" href="index.php">Home</a>
                <a class="nav-link mx-2" href="lost_items.php">Lost Items</a>
                <a class="nav-link mx-2" href="found_items.php">Found Items</a>
                <?php if (isset($_SESSION['user_id'])): ?>
                    <span class="nav-link mx-2 text-warning">
                        <i class="fas fa-user me-1"></i>Welcome, <?php echo htmlspecialchars($_SESSION['username'] ?? 'User'); ?>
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
            <h1 class="display-5 fw-bold"><i class="fas fa-exclamation-circle"></i> Report Lost Item</h1>
            <p class="lead">Help others find your lost item by providing detailed information</p>
        </div>
    </div>

    <!-- Main Content -->
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <!-- User Welcome Message -->
                <div class="user-welcome">
                    <i class="fas fa-user-circle me-2"></i>
                    <strong>Logged in as:</strong> <?php echo htmlspecialchars($_SESSION['username'] ?? 'User'); ?> 
                    (<?php echo htmlspecialchars($_SESSION['email'] ?? ''); ?>)
                </div>

                <div class="card">
                    <div class="card-header bg-danger">
                        <h4 class="mb-0"><i class="fas fa-exclamation-circle"></i> Lost Item Details</h4>
                    </div>
                    <div class="card-body">
                        <!-- Display errors -->
                        <?php if (isset($_SESSION['errors'])): ?>
                            <div class="alert alert-danger">
                                <?php foreach ($_SESSION['errors'] as $error): ?>
                                    <p class="mb-1"><?php echo htmlspecialchars($error); ?></p>
                                <?php endforeach; ?>
                                <?php unset($_SESSION['errors']); ?>
                            </div>
                        <?php endif; ?>

                        <!-- Display success message -->
                        <?php if (isset($_SESSION['success'])): ?>
                            <div class="alert alert-success">
                                <?php echo htmlspecialchars($_SESSION['success']); ?>
                                <?php unset($_SESSION['success']); ?>
                            </div>
                        <?php endif; ?>

                        <?php
                        // Pre-fill form data if available
                        $form_data = $_SESSION['form_data'] ?? [];
                        unset($_SESSION['form_data']);
                        ?>

                        <form action="report_lost.php" method="POST" enctype="multipart/form-data">
                            <!-- Item Title -->
                            <div class="mb-3">
                                <label for="title" class="form-label required">Item Title</label>
                                <input type="text" class="form-control" id="title" name="title" 
                                       value="<?php echo htmlspecialchars($form_data['title'] ?? ''); ?>" 
                                       required placeholder="e.g., Black Samsung Galaxy S20">
                            </div>

                            <!-- Category -->
                            <div class="mb-3">
                                <label for="category" class="form-label required">Category</label>
                                <select class="form-select" id="category" name="category" required>
                                    <option value="">Select a category</option>
                                    <option value="Electronics" <?php echo (($form_data['category'] ?? '') === 'Electronics') ? 'selected' : ''; ?>>Electronics</option>
                                    <option value="Books" <?php echo (($form_data['category'] ?? '') === 'Books') ? 'selected' : ''; ?>>Books</option>
                                    <option value="Clothing" <?php echo (($form_data['category'] ?? '') === 'Clothing') ? 'selected' : ''; ?>>Clothing</option>
                                    <option value="Accessories" <?php echo (($form_data['category'] ?? '') === 'Accessories') ? 'selected' : ''; ?>>Accessories</option>
                                    <option value="Documents" <?php echo (($form_data['category'] ?? '') === 'Documents') ? 'selected' : ''; ?>>Documents</option>
                                    <option value="Keys" <?php echo (($form_data['category'] ?? '') === 'Keys') ? 'selected' : ''; ?>>Keys</option>
                                    <option value="Bags" <?php echo (($form_data['category'] ?? '') === 'Bags') ? 'selected' : ''; ?>>Bags</option>
                                    <option value="Other" <?php echo (($form_data['category'] ?? '') === 'Other') ? 'selected' : ''; ?>>Other</option>
                                </select>
                            </div>

                            <!-- Description -->
                            <div class="mb-3">
                                <label for="description" class="form-label required">Description</label>
                                <textarea class="form-control" id="description" name="description" rows="4" 
                                          required placeholder="Provide detailed description of the item, including color, size, brand, distinguishing features, etc."><?php echo htmlspecialchars($form_data['description'] ?? ''); ?></textarea>
                            </div>

                            <!-- Location Lost -->
                            <div class="mb-3">
                                <label for="location_lost" class="form-label required">Location Where Lost</label>
                                <input type="text" class="form-control" id="location_lost" name="location_lost" 
                                       value="<?php echo htmlspecialchars($form_data['location_lost'] ?? ''); ?>" 
                                       required placeholder="e.g., Library Building, Room 201">
                            </div>

                            <!-- Date Lost -->
                            <div class="mb-3">
                                <label for="date_lost" class="form-label required">Date Lost</label>
                                <input type="date" class="form-control" id="date_lost" name="date_lost" 
                                       value="<?php echo htmlspecialchars($form_data['date_lost'] ?? ''); ?>" 
                                       max="<?php echo date('Y-m-d'); ?>" required>
                            </div>

                            <!-- Image Upload -->
                            <div class="mb-3">
                                <label for="image" class="form-label">Item Image (Optional)</label>
                                <input type="file" class="form-control" id="image" name="image" 
                                       accept="image/jpeg,image/jpg,image/png,image/gif">
                                <div class="form-text">Upload a clear photo of the item. Maximum file size: 5MB. Allowed formats: JPG, JPEG, PNG, GIF</div>
                            </div>

                            <!-- Submit Buttons -->
                            <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                                <a href="index.php" class="btn btn-secondary me-md-2">
                                    <i class="fas fa-times me-1"></i> Cancel
                                </a>
                                <button type="submit" class="btn btn-danger">
                                    <i class="fas fa-paper-plane"></i> Report Lost Item
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="footer-bg text-white mt-5 py-4">
        <div class="container text-center">
            <p>&copy; 2025 UEP Lost and Found Hub. All rights reserved.</p>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Add smooth interactions
        document.addEventListener('DOMContentLoaded', function() {
            // Add hover effect to form controls
            const formControls = document.querySelectorAll('.form-control, .form-select');
            formControls.forEach(control => {
                control.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-2px)';
                    this.style.boxShadow = '0 4px 15px rgba(255, 177, 193, 0.2)';
                });
                
                control.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateY(0)';
                    this.style.boxShadow = 'none';
                });
            });
            
            // Add animation to form submission
            const form = document.querySelector('form');
            form.addEventListener('submit', function(e) {
                const submitBtn = this.querySelector('button[type="submit"]');
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i> Reporting...';
                submitBtn.disabled = true;
            });
            
            // Animate user welcome card
            const userWelcome = document.querySelector('.user-welcome');
            if (userWelcome) {
                userWelcome.style.opacity = '0';
                userWelcome.style.transform = 'translateY(-20px)';
                setTimeout(() => {
                    userWelcome.style.transition = 'all 0.6s ease';
                    userWelcome.style.opacity = '1';
                    userWelcome.style.transform = 'translateY(0)';
                }, 100);
            }
        });
    </script>
</body>
</html>