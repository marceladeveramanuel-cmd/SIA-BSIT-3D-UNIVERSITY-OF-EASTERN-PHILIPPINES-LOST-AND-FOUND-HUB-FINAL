<?php
session_start();
require_once 'database.php';

// Check if form is submitted
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location:report_lost.php?error=invalid_request');
    exit();
}

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php?error=not_logged_in');
    exit();
}

// Get form data
$report_type = $_POST['report_type'] ?? '';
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
    $error_string = urlencode(implode(', ', $errors));
    header('Location:report_lost.php?error=' . $error_string);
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
        $upload_dir = '../uploads/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }
        
        // Generate unique filename
        $file_extension = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
        $filename = uniqid() . '_' . time() . '.' . $file_extension;
        $image_path = 'uploads/' . $filename;
        $full_path = '../' . $image_path;
        
        // Move uploaded file
        if (!move_uploaded_file($_FILES['image']['tmp_name'], $full_path)) {
            $errors[] = "Failed to upload image";
        }
    }
}

// If there are errors with image, redirect back
if (!empty($errors)) {
    $error_string = urlencode(implode(', ', $errors));
    header('Location:report_lost.php?error=' . $error_string);
    exit();
}

try {
    // Start transaction
    $conn->begin_transaction();
    
    // Insert into Item table
    $sql_item = "INSERT INTO Item (title, description, category, status, image, location_found_lost, date_found_lost, user_id) 
                 VALUES (?, ?, ?, 'lost', ?, ?, ?, ?)";
    
    $stmt_item = $conn->prepare($sql_item);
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
    $stmt_report->bind_param("iis", $item_id, $user_id, $current_date);
    
    if (!$stmt_report->execute()) {
        throw new Exception("Failed to create report: " . $stmt_report->error);
    }
    
    $stmt_report->close();
    
    // Commit transaction
    $conn->commit();
    
    // Success - redirect to item details or success page
    header('Location: item_details.php?id=' . $item_id . '&success=item_reported');
    exit();
    
} catch (Exception $e) {
    // Rollback transaction on error
    $conn->rollback();
    
    // Delete uploaded file if it was created
    if ($image_path && file_exists('../' . $image_path)) {
        unlink('../' . $image_path);
    }
    
    error_log("Report error: " . $e->getMessage());
    header('Location:report_lost.php?error=database_error');
    exit();
}
?>