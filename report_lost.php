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
        .hero-section {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 3rem 0;
            margin-bottom: 2rem;
        }
        .card {
            box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
            border: 1px solid rgba(0, 0, 0, 0.125);
        }
        .required:after {
            content: " *";
            color: red;
        }
        .nav-link {
            font-weight: 500;
            transition: color 0.3s ease;
        }
        .nav-link:hover {
            color: #ffc107 !important;
        }
        .user-welcome {
            background-color: #e9ecef;
            border-radius: 5px;
            padding: 10px 15px;
            margin-bottom: 20px;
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
            <h1 class="display-5 fw-bold">Report Lost Item</h1>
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
                    <div class="card-header bg-danger text-white">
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
    <footer class="bg-dark text-white mt-5 py-4">
        <div class="container text-center">
            <p>&copy; 2024 UEP Lost and Found Hub. All rights reserved.</p>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>