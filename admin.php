<?php
session_start();
require_once 'database.php';

// Admin authentication function
function requireAdmin() {
    if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
        header('Location: index.php');
        exit();
    }
}

// Check if user is admin
requireAdmin();

// Create contact tables if they don't exist
$conn->query("CREATE TABLE IF NOT EXISTS contact_messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL,
    subject VARCHAR(200) NOT NULL,
    message TEXT NOT NULL,
    category_id INT DEFAULT 1,
    user_id INT NULL,
    urgent TINYINT(1) DEFAULT 0,
    status ENUM('pending', 'processing', 'resolved', 'closed') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    responded_at TIMESTAMP NULL,
    INDEX idx_user_id (user_id),
    INDEX idx_status (status),
    INDEX idx_created_at (created_at)
)");

$conn->query("CREATE TABLE IF NOT EXISTS contact_replies (
    id INT AUTO_INCREMENT PRIMARY KEY,
    contact_message_id INT NOT NULL,
    user_id INT NULL,
    message TEXT NOT NULL,
    is_admin_reply BOOLEAN DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (contact_message_id) REFERENCES contact_messages(id) ON DELETE CASCADE,
    INDEX idx_contact_message (contact_message_id),
    INDEX idx_created_at (created_at)
)");

// Handle actions (approve/reject items, block users, manage claims, contact messages)
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['action'])) {
    $action = $_GET['action'];
    $id = isset($_GET['id']) ? intval($_GET['id']) : 0;
    
    if ($id > 0) {
        try {
            switch($action) {
                case 'approve_item':
                    $sql = "UPDATE Item SET status = 'lost' WHERE id = ?";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("i", $id);
                    $stmt->execute();
                    $_SESSION['success'] = "✅ Item approved!";
                    break;
                    
                case 'reject_item':
                    $sql = "DELETE FROM Item WHERE id = ?";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("i", $id);
                    $stmt->execute();
                    $_SESSION['success'] = "🗑️ Item rejected and deleted!";
                    break;
                    
                case 'delete_item':
                    $sql = "DELETE FROM Item WHERE id = ?";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("i", $id);
                    $stmt->execute();
                    $_SESSION['success'] = "🗑️ Item deleted!";
                    break;
                    
                case 'block_user':
                    $sql = "UPDATE User SET status = 'blocked' WHERE id = ?";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("i", $id);
                    $stmt->execute();
                    $_SESSION['success'] = "🚫 User blocked!";
                    break;
                    
                case 'unblock_user':
                    $sql = "UPDATE User SET status = 'active' WHERE id = ?";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("i", $id);
                    $stmt->execute();
                    $_SESSION['success'] = "✅ User unblocked!";
                    break;
                    
                case 'make_admin':
                    $sql = "UPDATE User SET role = 'admin' WHERE id = ?";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("i", $id);
                    $stmt->execute();
                    $_SESSION['success'] = "👑 User promoted to admin!";
                    break;
                    
                case 'remove_admin':
                    $sql = "UPDATE User SET role = 'user' WHERE id = ?";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("i", $id);
                    $stmt->execute();
                    $_SESSION['success'] = "👤 Admin role removed!";
                    break;
                    
                case 'approve_claim':
                    $sql = "UPDATE Claim SET status = 'approved' WHERE id = ?";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("i", $id);
                    $stmt->execute();
                    
                    // Get item_id from claim to mark it as claimed
                    $item_sql = "SELECT item_id FROM Claim WHERE id = ?";
                    $item_stmt = $conn->prepare($item_sql);
                    $item_stmt->bind_param("i", $id);
                    $item_stmt->execute();
                    $item_result = $item_stmt->get_result();
                    if ($item_row = $item_result->fetch_assoc()) {
                        $update_item = $conn->prepare("UPDATE Item SET status = 'claimed' WHERE id = ?");
                        $update_item->bind_param("i", $item_row['item_id']);
                        $update_item->execute();
                    }
                    
                    $_SESSION['success'] = "✅ Claim approved!";
                    break;
                    
                case 'reject_claim':
                    $sql = "UPDATE Claim SET status = 'rejected' WHERE id = ?";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("i", $id);
                    $stmt->execute();
                    $_SESSION['success'] = "❌ Claim rejected!";
                    break;
                    
                case 'delete_claim':
                    $sql = "DELETE FROM Claim WHERE id = ?";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("i", $id);
                    $stmt->execute();
                    $_SESSION['success'] = "🗑️ Claim deleted!";
                    break;
                    
                // Contact Message Actions
                case 'mark_processing_contact':
                    $sql = "UPDATE contact_messages SET status = 'processing', responded_at = NOW() WHERE id = ?";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("i", $id);
                    $stmt->execute();
                    $_SESSION['success'] = "🔄 Contact message marked as processing!";
                    break;
                    
                case 'mark_resolved_contact':
                    $sql = "UPDATE contact_messages SET status = 'resolved' WHERE id = ?";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("i", $id);
                    $stmt->execute();
                    $_SESSION['success'] = "✅ Contact message marked as resolved!";
                    break;
                    
                case 'mark_closed_contact':
                    $sql = "UPDATE contact_messages SET status = 'closed' WHERE id = ?";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("i", $id);
                    $stmt->execute();
                    $_SESSION['success'] = "🔒 Contact message closed!";
                    break;
                    
                case 'delete_contact':
                    // Delete replies first
                    $delete_replies = $conn->prepare("DELETE FROM contact_replies WHERE contact_message_id = ?");
                    $delete_replies->bind_param("i", $id);
                    $delete_replies->execute();
                    
                    // Delete the message
                    $sql = "DELETE FROM contact_messages WHERE id = ?";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("i", $id);
                    $stmt->execute();
                    $_SESSION['success'] = "🗑️ Contact message deleted!";
                    break;
            }
            
            header('Location: admin.php#contact-messages');
            exit();
            
        } catch (Exception $e) {
            $_SESSION['error'] = "❌ Action failed: " . $e->getMessage();
            header('Location: admin.php#contact-messages');
            exit();
        }
    }
}

// Handle POST requests for custom messages and contact replies
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['send_custom_message'])) {
        $claim_id = intval($_POST['claim_id']);
        $custom_message = trim($_POST['custom_message']);
        
        if ($claim_id > 0 && !empty($custom_message)) {
            // Get claim details
            $sql = "SELECT c.*, u.email, u.username FROM Claim c JOIN User u ON c.user_id = u.id WHERE c.id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $claim_id);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($row = $result->fetch_assoc()) {
                // Here you would typically send an email to the claimant
                // For now, we'll just log it
                error_log("Admin message to claimant {$row['username']} ({$row['email']}): $custom_message");
                $_SESSION['success'] = "💬 Message sent to claimant!";
            }
        }
        
        header("Location: admin.php#claims");
        exit();
        
    } elseif (isset($_POST['admin_contact_reply'])) {
        $contact_id = intval($_POST['contact_id']);
        $reply_message = trim($_POST['reply_message']);
        $admin_id = $_SESSION['user_id'];
        
        if ($contact_id > 0 && !empty($reply_message)) {
            try {
                // Save admin reply
                $stmt = $conn->prepare("INSERT INTO contact_replies (contact_message_id, user_id, message, is_admin_reply) 
                                       VALUES (?, ?, ?, 1)");
                $stmt->bind_param("iis", $contact_id, $admin_id, $reply_message);
                $stmt->execute();
                
                // Update message status
                $update_stmt = $conn->prepare("UPDATE contact_messages SET status = 'processing', responded_at = NOW() WHERE id = ?");
                $update_stmt->bind_param("i", $contact_id);
                $update_stmt->execute();
                
                $_SESSION['success'] = "💬 Your reply has been sent!";
                header("Location: admin.php#contact-messages");
                exit();
                
            } catch (Exception $e) {
                $_SESSION['error'] = "Error sending reply: " . $e->getMessage();
                header("Location: admin.php#contact-messages");
                exit();
            }
        }
    }
}

// Get statistics
$stats = [
    'pending_items' => 0,
    'approved_items' => 0,
    'pending_claims' => 0,
    'total_users' => 0,
    'pending_contacts' => 0,
    'urgent_contacts' => 0,
    'total_contacts' => 0
];

try {
    // Get pending items count
    $result = $conn->query("SELECT COUNT(*) as count FROM Item WHERE status = 'pending'");
    if ($result) $stats['pending_items'] = $result->fetch_assoc()['count'];
    
    // Get approved items count
    $result = $conn->query("SELECT COUNT(*) as count FROM Item WHERE status IN ('lost', 'found')");
    if ($result) $stats['approved_items'] = $result->fetch_assoc()['count'];
    
    // Get pending claims count
    $result = $conn->query("SELECT COUNT(*) as count FROM Claim WHERE status = 'pending'");
    if ($result) $stats['pending_claims'] = $result->fetch_assoc()['count'];
    
    // Get total users count
    $result = $conn->query("SELECT COUNT(*) as count FROM User WHERE role != 'admin'");
    if ($result) $stats['total_users'] = $result->fetch_assoc()['count'];
    
    // Get pending contact messages count
    $result = $conn->query("SELECT COUNT(*) as count FROM contact_messages WHERE status = 'pending'");
    if ($result) $stats['pending_contacts'] = $result->fetch_assoc()['count'];
    
    // Get urgent contact messages count
    $result = $conn->query("SELECT COUNT(*) as count FROM contact_messages WHERE urgent = 1 AND status != 'closed'");
    if ($result) $stats['urgent_contacts'] = $result->fetch_assoc()['count'];
    
    // Get total contact messages count
    $result = $conn->query("SELECT COUNT(*) as count FROM contact_messages");
    if ($result) $stats['total_contacts'] = $result->fetch_assoc()['count'];
    
} catch (Exception $e) {
    error_log("Error fetching stats: " . $e->getMessage());
}

// Get recent contact messages - FIXED: Changed 'users' to 'User'
$recent_contacts = [];
try {
    $sql = "SELECT cm.*, u.username 
            FROM contact_messages cm 
            LEFT JOIN User u ON cm.user_id = u.id 
            ORDER BY cm.urgent DESC, cm.created_at DESC 
            LIMIT 5";
    $result = $conn->query($sql);
    if ($result) {
        $recent_contacts = $result->fetch_all(MYSQLI_ASSOC);
    }
} catch (Exception $e) {
    error_log("Error fetching recent contacts: " . $e->getMessage());
    // Fallback to simple query without join
    $debug_result = $conn->query("SELECT * FROM contact_messages ORDER BY created_at DESC LIMIT 5");
    if ($debug_result) {
        $recent_contacts = $debug_result->fetch_all(MYSQLI_ASSOC);
    }
}

// Get all contact messages for the contact section - FIXED: Changed 'users' to 'User'
$all_contacts = [];
try {
    $sql = "SELECT cm.*, u.username 
            FROM contact_messages cm 
            LEFT JOIN User u ON cm.user_id = u.id 
            ORDER BY cm.urgent DESC, cm.created_at DESC";
    $result = $conn->query($sql);
    if ($result) {
        $all_contacts = $result->fetch_all(MYSQLI_ASSOC);
    }
} catch (Exception $e) {
    error_log("Error fetching all contacts: " . $e->getMessage());
    // Fallback to simple query without join
    $debug_result = $conn->query("SELECT * FROM contact_messages ORDER BY created_at DESC");
    if ($debug_result) {
        $all_contacts = $debug_result->fetch_all(MYSQLI_ASSOC);
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel - UEP Lost and Found</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --pastel-pink: #ffd6e7;
            --pastel-blue: #d6f0ff;
            --soft-pink: #ffb6d9;
            --soft-blue: #a8d8ff;
            --medium-pink: #ff85b3;
            --medium-blue: #5dade2;
            --dark-pink: #d81b60;
            --dark-blue: #1565c0;
            --light-gray: #f8f9fa;
            --danger-red: #ef9a9a;
            --warning-yellow: #ffcc80;
            --success-green: #a5d6a7;
        }
        
        body {
            background: linear-gradient(135deg, var(--pastel-pink) 0%, var(--pastel-blue) 100%);
            min-height: 100vh;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            color: #555;
        }
        
        .admin-container {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            margin-top: 2rem;
            margin-bottom: 2rem;
            overflow: hidden;
            border: 1px solid rgba(255, 182, 217, 0.3);
        }
        
        .stats-card {
            border: none;
            border-radius: 12px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
            transition: all 0.3s ease;
            background: linear-gradient(135deg, #ffffff, #f8f9fa);
            border-left: 4px solid var(--medium-pink);
        }
        
        .stats-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.1);
        }
        
        .card {
            border: none;
            border-radius: 12px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
            transition: all 0.3s ease;
            margin-bottom: 1.5rem;
            background: linear-gradient(135deg, #ffffff, #f8f9fa);
        }
        
        .card:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.1);
        }
        
        .table th {
            background: linear-gradient(135deg, var(--soft-pink), var(--soft-blue));
            color: var(--dark-blue);
            border: none;
            font-weight: 600;
            padding: 1rem;
            font-size: 0.9rem;
            border-bottom: 2px solid var(--medium-pink);
        }
        
        .table td {
            padding: 0.8rem;
            vertical-align: middle;
            border-color: #f8f9fa;
            font-size: 0.85rem;
        }
        
        .badge {
            font-weight: 500;
            padding: 0.4rem 0.6rem;
            border-radius: 6px;
            font-size: 0.75rem;
        }
        
        .bg-primary {
            background-color: var(--medium-blue) !important;
        }
        
        .bg-secondary {
            background-color: #b0bec5 !important;
        }
        
        .bg-warning {
            background-color: var(--warning-yellow) !important;
        }
        
        .bg-success {
            background-color: var(--success-green) !important;
        }
        
        .bg-info {
            background-color: #80deea !important;
        }
        
        .bg-danger {
            background-color: var(--danger-red) !important;
        }
        
        .btn {
            border-radius: 6px;
            font-weight: 500;
            font-size: 0.8rem;
            padding: 0.4rem 0.8rem;
        }
        
        .btn-primary {
            background-color: var(--medium-blue);
            border-color: var(--medium-blue);
        }
        
        .btn-primary:hover {
            background-color: var(--dark-blue);
            border-color: var(--dark-blue);
        }
        
        .btn-success {
            background-color: var(--success-green);
            border-color: #66bb6a;
        }
        
        .btn-success:hover {
            background-color: #66bb6a;
            border-color: #4caf50;
        }
        
        .btn-danger {
            background-color: var(--medium-pink);
            border-color: var(--medium-pink);
        }
        
        .btn-danger:hover {
            background-color: var(--dark-pink);
            border-color: var(--dark-pink);
        }
        
        .btn-info {
            background-color: var(--medium-blue);
            border-color: var(--medium-blue);
        }
        
        .btn-info:hover {
            background-color: var(--dark-blue);
            border-color: var(--dark-blue);
        }
        
        .btn-warning {
            background-color: var(--warning-yellow);
            border-color: #ffa726;
        }
        
        .btn-warning:hover {
            background-color: #ffa726;
            border-color: #ff9800;
        }
        
        .btn-outline-light {
            color: var(--dark-blue);
            border-color: var(--medium-blue);
        }
        
        .btn-outline-light:hover {
            background-color: var(--medium-blue);
            border-color: var(--medium-blue);
            color: white;
        }
        
        .claim-image {
            width: 50px;
            height: 50px;
            object-fit: cover;
            border-radius: 6px;
            border: 2px solid #e9ecef;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .claim-image:hover {
            transform: scale(1.1);
            border-color: var(--medium-blue);
        }
        
        .claim-message {
            background: #f8f9fa;
            border-left: 3px solid var(--medium-blue);
            padding: 0.8rem;
            border-radius: 6px;
            margin: 0.3rem 0;
            font-size: 0.8rem;
            max-height: 80px;
            overflow-y: auto;
        }
        
        .item-preview-img {
            width: 50px;
            height: 50px;
            object-fit: cover;
            border-radius: 6px;
            border: 2px solid #e9ecef;
        }
        
        .stats-number {
            font-size: 1.8rem;
            font-weight: 700;
            background: linear-gradient(135deg, var(--medium-pink), var(--medium-blue));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        
        .section-title {
            font-size: 1.1rem;
            font-weight: 600;
            color: var(--dark-blue);
        }
        
        .admin-header {
            background: linear-gradient(135deg, var(--soft-pink), var(--soft-blue));
            color: var(--dark-blue);
            padding: 2rem;
            border-radius: 15px 15px 0 0;
            margin: -1.5rem -1.5rem 2rem -1.5rem;
            border-bottom: 2px solid var(--medium-pink);
        }
        
        .navbar {
            background: linear-gradient(135deg, var(--soft-pink), var(--soft-blue)) !important;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        }
        
        .navbar-brand {
            color: var(--dark-blue) !important;
            font-weight: 700;
        }
        
        .nav-link {
            color: var(--dark-blue) !important;
            font-weight: 500;
        }
        
        .nav-link.active {
            color: var(--dark-pink) !important;
            font-weight: 600;
        }
        
        .nav-link:hover {
            color: var(--medium-pink) !important;
        }
        
        .text-warning {
            color: var(--dark-pink) !important;
        }
        
        .alert-success {
            background-color: rgba(165, 214, 167, 0.9);
            border-color: #81c784;
            color: #2e7d32;
        }
        
        .alert-danger {
            background-color: rgba(239, 154, 154, 0.9);
            border-color: #e57373;
            color: #c62828;
        }
        
        .text-muted {
            color: #777 !important;
        }
        
        footer {
            background: linear-gradient(135deg, var(--soft-pink), var(--soft-blue));
            color: var(--dark-blue);
            font-weight: 500;
        }
        
        .card-header {
            background: linear-gradient(135deg, var(--soft-pink), var(--soft-blue)) !important;
            color: var(--dark-blue) !important;
            font-weight: 600;
        }
        
        .fa-users, .fa-clock, .fa-check-circle, .fa-hand-holding-heart, .fa-envelope {
            color: var(--medium-blue);
        }
        
        .fa-search, .fa-home, .fa-user-shield, .fa-chart-bar, .fa-crown, .fa-sign-out-alt {
            color: var(--dark-blue);
        }
        
        .fa-eye, .fa-check, .fa-times, .fa-trash, .fa-ban, .fa-crown, .fa-user, .fa-envelope, .fa-paper-plane {
            color: inherit;
        }
        
        .table-hover tbody tr:hover {
            background-color: rgba(255, 182, 217, 0.1);
        }
        
        .modal-header {
            background: linear-gradient(135deg, var(--pastel-pink), var(--pastel-blue));
            color: var(--dark-blue);
        }
        
        /* Contact Message Styles */
        .contact-message {
            background: #f8f9fa;
            border-left: 4px solid var(--medium-blue);
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 0.5rem;
        }
        
        .contact-message.urgent {
            border-left-color: var(--danger-red);
            background: #fff5f5;
        }
        
        .status-badge {
            font-size: 0.7rem;
            padding: 0.2rem 0.5rem;
            border-radius: 15px;
        }
        
        .status-pending {
            background: var(--warning-yellow);
            color: #000;
        }
        
        .status-processing {
            background: var(--medium-blue);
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
        
        .urgent-badge {
            background: var(--danger-red);
            color: white;
            font-size: 0.65rem;
            padding: 0.15rem 0.4rem;
            border-radius: 10px;
        }
        
        .contact-email {
            font-size: 0.8rem;
            color: #666;
        }
        
        .contact-subject {
            font-weight: 600;
            margin-bottom: 0.3rem;
        }
        
        .contact-message-text {
            font-size: 0.85rem;
            color: #555;
            margin-bottom: 0.5rem;
        }
        
        .contact-time {
            font-size: 0.75rem;
            color: #888;
        }
        
        .nav-tabs .nav-link {
            color: var(--dark-blue);
            font-weight: 500;
            border: none;
        }
        
        .nav-tabs .nav-link.active {
            background: linear-gradient(135deg, var(--soft-pink), var(--soft-blue));
            color: var(--dark-blue);
            font-weight: 600;
            border-radius: 8px 8px 0 0;
        }
        
        .tab-content {
            border: 1px solid rgba(255, 182, 217, 0.3);
            border-top: none;
            border-radius: 0 0 12px 12px;
            padding: 1.5rem;
            background: white;
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container">
            <a class="navbar-brand fw-bold" href="index.php">
                <i class="fas fa-search me-2"></i>UEP Lost & Found
            </a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link mx-2" href="index.php">
                    <i class="fas fa-home me-1"></i>Home
                </a>
                <a class="nav-link mx-2 active" href="admin.php">
                    <i class="fas fa-user-shield me-1"></i>Admin
                </a>
                <a class="nav-link mx-2" href="admin_reports.php">
                    <i class="fas fa-chart-bar me-1"></i>Analytics
                </a>
                <span class="nav-link mx-2 text-warning">
                    <i class="fas fa-crown me-1"></i><?php echo htmlspecialchars($_SESSION['username']); ?>
                </span>
                <a class="nav-link mx-2" href="logout.php">
                    <i class="fas fa-sign-out-alt me-1"></i>Logout
                </a>
            </div>
        </div>
    </nav>

<div class="container">
    <div class="admin-container">
        <div class="p-4">
            <!-- Header -->
            <div class="admin-header">
                <div class="row align-items-center">
                    <div class="col-md-8">
                        <h1 class="display-5 fw-bold mb-2">
                            <i class="fas fa-user-shield me-3"></i>Admin Dashboard
                        </h1>
                        <p class="lead mb-0">Manage Lost and Found system efficiently</p>
                    </div>
                    <div class="col-md-4 text-md-end">
                        <div class="btn-group">
                            <a href="admin_reports.php" class="btn btn-outline-light">
                                <i class="fas fa-chart-bar me-1"></i>View Analytics
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Success/Error Messages -->
            <?php if (isset($_SESSION['success'])): ?>
                <div class="alert alert-success alert-dismissible fade show">
                    <i class="fas fa-check-circle me-2"></i><?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <?php if (isset($_SESSION['error'])): ?>
                <div class="alert alert-danger alert-dismissible fade show">
                    <i class="fas fa-exclamation-triangle me-2"></i><?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <!-- Quick Stats -->
            <div class="row mb-4">
                <div class="col-md-2 col-6 mb-3">
                    <div class="card stats-card h-100">
                        <div class="card-body text-center p-3">
                            <i class="fas fa-users fa-lg mb-2"></i>
                            <div class="stats-number"><?php echo $stats['total_users']; ?></div>
                            <p class="card-text text-muted small mb-0">Users</p>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-2 col-6 mb-3">
                    <div class="card stats-card h-100">
                        <div class="card-body text-center p-3">
                            <i class="fas fa-clock fa-lg mb-2"></i>
                            <div class="stats-number"><?php echo $stats['pending_items']; ?></div>
                            <p class="card-text text-muted small mb-0">Pending Items</p>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-2 col-6 mb-3">
                    <div class="card stats-card h-100">
                        <div class="card-body text-center p-3">
                            <i class="fas fa-check-circle fa-lg mb-2"></i>
                            <div class="stats-number"><?php echo $stats['approved_items']; ?></div>
                            <p class="card-text text-muted small mb-0">Approved</p>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-2 col-6 mb-3">
                    <div class="card stats-card h-100">
                        <div class="card-body text-center p-3">
                            <i class="fas fa-hand-holding-heart fa-lg mb-2"></i>
                            <div class="stats-number"><?php echo $stats['pending_claims']; ?></div>
                            <p class="card-text text-muted small mb-0">Claims</p>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-2 col-6 mb-3">
                    <div class="card stats-card h-100">
                        <div class="card-body text-center p-3">
                            <i class="fas fa-envelope fa-lg mb-2"></i>
                            <div class="stats-number"><?php echo $stats['pending_contacts']; ?></div>
                            <p class="card-text text-muted small mb-0">Messages</p>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-2 col-6 mb-3">
                    <div class="card stats-card h-100">
                        <div class="card-body text-center p-3">
                            <i class="fas fa-exclamation-triangle fa-lg mb-2 text-danger"></i>
                            <div class="stats-number"><?php echo $stats['urgent_contacts']; ?></div>
                            <p class="card-text text-muted small mb-0">Urgent</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tab Navigation -->
            <ul class="nav nav-tabs mb-4" id="adminTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="items-tab" data-bs-toggle="tab" data-bs-target="#items" type="button" role="tab">
                        <i class="fas fa-boxes me-1"></i>Items
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="claims-tab" data-bs-toggle="tab" data-bs-target="#claims" type="button" role="tab">
                        <i class="fas fa-handshake me-1"></i>Claims
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="users-tab" data-bs-toggle="tab" data-bs-target="#users" type="button" role="tab">
                        <i class="fas fa-users-cog me-1"></i>Users
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="contact-tab" data-bs-toggle="tab" data-bs-target="#contact" type="button" role="tab">
                        <i class="fas fa-envelope me-1"></i>Contact Messages
                        <?php if ($stats['pending_contacts'] > 0): ?>
                            <span class="badge bg-danger ms-1"><?php echo $stats['pending_contacts']; ?></span>
                        <?php endif; ?>
                    </button>
                </li>
            </ul>

            <!-- Tab Content -->
            <div class="tab-content" id="adminTabsContent">
                <!-- Items Tab -->
                <div class="tab-pane fade show active" id="items" role="tabpanel">
                    <div class="card mb-4">
                        <div class="card-header">
                            <h6 class="mb-0 section-title"><i class="fas fa-clock me-2"></i>Pending Items</h6>
                        </div>
                        <div class="card-body p-3">
                            <?php
                            $sql = "SELECT i.*, u.username FROM Item i 
                                    JOIN User u ON i.user_id = u.id 
                                    WHERE i.status = 'pending' 
                                    ORDER BY i.created_at DESC";
                            $result = $conn->query($sql);
                            
                            if ($result && $result->num_rows > 0): ?>
                            <div class="table-responsive">
                                <table class="table table-sm table-hover">
                                    <thead>
                                        <tr>
                                            <th>Item</th>
                                            <th>Reporter</th>
                                            <th>Date</th>
                                            <th class="text-center">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php while($row = $result->fetch_assoc()): ?>
                                        <tr>
                                            <td>
                                                <div class="d-flex align-items-center">
                                                    <img src="<?php echo $row['image'] ? 'uploads/' . htmlspecialchars($row['image']) : 'https://via.placeholder.com/50x50/ffb6d9/a8d8ff?text=📷'; ?>" 
                                                         class="item-preview-img me-2" 
                                                         alt="<?php echo htmlspecialchars($row['title']); ?>">
                                                    <div>
                                                        <strong class="d-block"><?php echo htmlspecialchars($row['title']); ?></strong>
                                                        <small class="text-muted"><?php echo htmlspecialchars(substr($row['description'], 0, 50)); ?>...</small>
                                                    </div>
                                                </div>
                                            </td>
                                            <td><?php echo htmlspecialchars($row['username']); ?></td>
                                            <td><small class="text-muted"><?php echo date('M j', strtotime($row['created_at'])); ?></small></td>
                                            <td>
                                                <div class="btn-group btn-group-sm">
                                                    <a href="item_details.php?id=<?php echo $row['id']; ?>" class="btn btn-info" target="_blank">
                                                        <i class="fas fa-eye"></i>
                                                    </a>
                                                    <a href="admin.php?action=approve_item&id=<?php echo $row['id']; ?>" class="btn btn-success" 
                                                       onclick="return confirm('Approve this item?')">
                                                        <i class="fas fa-check"></i>
                                                    </a>
                                                    <a href="admin.php?action=reject_item&id=<?php echo $row['id']; ?>" class="btn btn-danger"
                                                       onclick="return confirm('Reject this item?')">
                                                        <i class="fas fa-times"></i>
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                        <?php endwhile; ?>
                                    </tbody>
                                </table>
                            </div>
                            <?php else: ?>
                                <div class="text-center py-3">
                                    <i class="fas fa-check-circle fa-2x text-success mb-2 opacity-50"></i>
                                    <p class="text-muted small mb-0">No pending items</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Claims Tab -->
                <div class="tab-pane fade" id="claims" role="tabpanel">
                    <div class="card mb-4">
                        <div class="card-header">
                            <h6 class="mb-0 section-title"><i class="fas fa-handshake me-2"></i>Claim Management</h6>
                        </div>
                        <div class="card-body p-3">
                            <div class="table-responsive">
                                <table class="table table-sm table-hover">
                                    <thead>
                                        <tr>
                                            <th>Claimant & Item</th>
                                            <th>Description</th>
                                            <th>Evidence</th>
                                            <th>Status</th>
                                            <th class="text-center">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php
                                        $sql = "SELECT c.*, i.title, i.status as item_status, u.username, u.email
                                                FROM Claim c 
                                                JOIN Item i ON c.item_id = i.id 
                                                JOIN User u ON c.user_id = u.id 
                                                ORDER BY c.claim_date DESC";
                                        $result = $conn->query($sql);
                                        
                                        if ($result && $result->num_rows > 0) {
                                            while($row = $result->fetch_assoc()) {
                                                $status_class = $row['status'] == 'pending' ? 'warning' : ($row['status'] == 'approved' ? 'success' : 'danger');
                                                
                                                echo '<tr>
                                                    <td>
                                                        <strong class="d-block">'.htmlspecialchars($row['title']).'</strong>
                                                        <small class="text-muted">by '.htmlspecialchars($row['username']).'</small>
                                                        <br><small class="text-muted">'.htmlspecialchars($row['email']).'</small>
                                                    </td>
                                                    <td>
                                                        <div class="claim-message">
                                                            '.htmlspecialchars(substr($row['claim_description'], 0, 80)).'
                                                            '.(strlen($row['claim_description']) > 80 ? '...' : '').'
                                                        </div>
                                                    </td>
                                                    <td>';
                                                
                                                if (!empty($row['proof_images'])) {
                                                    $proof_images = explode(',', $row['proof_images']);
                                                    foreach ($proof_images as $proof_image) {
                                                        if (!empty(trim($proof_image))) {
                                                            echo '<img src="uploads/'.htmlspecialchars(trim($proof_image)).'" 
                                                                  class="claim-image me-1 mb-1" 
                                                                  data-bs-toggle="modal" 
                                                                  data-bs-target="#imageModal"
                                                                  data-image="uploads/'.htmlspecialchars(trim($proof_image)).'"
                                                                  alt="Evidence">';
                                                        }
                                                    }
                                                } else {
                                                    echo '<span class="text-muted small">No images</span>';
                                                }
                                                
                                                echo '</td>
                                                    <td><span class="badge bg-'.$status_class.'">'.$row['status'].'</span></td>
                                                    <td>
                                                        <div class="btn-group-vertical btn-group-sm">';
                                                
                                                if ($row['status'] == 'pending') {
                                                    echo '<a href="admin.php?action=approve_claim&id='.$row['id'].'" class="btn btn-success btn-sm mb-1"
                                                           onclick="return confirm(\'Approve this claim?\')">
                                                            <i class="fas fa-check"></i>
                                                          </a>
                                                          <a href="admin.php?action=reject_claim&id='.$row['id'].'" class="btn btn-danger btn-sm"
                                                           onclick="return confirm(\'Reject this claim?\')">
                                                            <i class="fas fa-times"></i>
                                                          </a>';
                                                } else {
                                                    echo '<a href="admin.php?action=delete_claim&id='.$row['id'].'" class="btn btn-outline-danger btn-sm"
                                                           onclick="return confirm(\'Delete this claim?\')">
                                                            <i class="fas fa-trash"></i>
                                                          </a>';
                                                }
                                                
                                                echo '<button type="button" class="btn btn-info btn-sm mt-1" 
                                                        data-bs-toggle="modal" 
                                                        data-bs-target="#messageModal"
                                                        data-claim-id="'.$row['id'].'"
                                                        data-claimant="'.htmlspecialchars($row['username']).'">
                                                        <i class="fas fa-envelope"></i>
                                                      </button>';
                                                
                                                echo '</div>
                                                    </td>
                                                </tr>';
                                            }
                                        } else {
                                            echo '<tr><td colspan="5" class="text-center py-3"><i class="fas fa-hand-holding-heart fa-2x text-muted mb-2"></i><br><small class="text-muted">No claims found</small></td></tr>';
                                        }
                                        ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Users Tab -->
                <div class="tab-pane fade" id="users" role="tabpanel">
                    <div class="card">
                        <div class="card-header">
                            <h6 class="mb-0 section-title"><i class="fas fa-users-cog me-2"></i>User Management</h6>
                        </div>
                        <div class="card-body p-3">
                            <div class="table-responsive">
                                <table class="table table-sm table-hover">
                                    <thead>
                                        <tr>
                                            <th>User</th>
                                            <th>Role</th>
                                            <th>Status</th>
                                            <th class="text-center">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php
                                        $sql = "SELECT * FROM User ORDER BY id DESC";
                                        $result = $conn->query($sql);
                                        
                                        if ($result && $result->num_rows > 0) {
                                            while($row = $result->fetch_assoc()) {
                                                $status = $row['status'] ?? 'active';
                                                $status_badge = $status === 'blocked' ? 'danger' : 'success';
                                                $role_badge = $row['role'] === 'admin' ? 'warning' : 'primary';
                                                
                                                echo '<tr>
                                                    <td>
                                                        <strong>'.htmlspecialchars($row['username']).'</strong>
                                                        <br><small class="text-muted">'.htmlspecialchars($row['email']).'</small>
                                                    </td>
                                                    <td><span class="badge bg-'.$role_badge.'">'.ucfirst($row['role']).'</span></td>
                                                    <td><span class="badge bg-'.$status_badge.'">'.ucfirst($status).'</span></td>
                                                    <td>
                                                        <div class="btn-group-vertical btn-group-sm">';
                                                
                                                if ($row['role'] !== 'admin') {
                                                    if ($status === 'active') {
                                                        echo '<a href="admin.php?action=block_user&id='.$row['id'].'" class="btn btn-danger btn-sm mb-1"
                                                               onclick="return confirm(\'Block this user?\')">
                                                                <i class="fas fa-ban"></i>
                                                              </a>';
                                                        echo '<a href="admin.php?action=make_admin&id='.$row['id'].'" class="btn btn-warning btn-sm"
                                                               onclick="return confirm(\'Make admin?\')">
                                                                <i class="fas fa-crown"></i>
                                                              </a>';
                                                    } else {
                                                        echo '<a href="admin.php?action=unblock_user&id='.$row['id'].'" class="btn btn-success btn-sm"
                                                               onclick="return confirm(\'Unblock user?\')">
                                                                <i class="fas fa-check"></i>
                                                              </a>';
                                                    }
                                                } else {
                                                    if ($row['id'] != $_SESSION['user_id']) {
                                                        echo '<a href="admin.php?action=remove_admin&id='.$row['id'].'" class="btn btn-secondary btn-sm"
                                                               onclick="return confirm(\'Remove admin?\')">
                                                                <i class="fas fa-user"></i>
                                                              </a>';
                                                    } else {
                                                        echo '<span class="text-muted small">Current</span>';
                                                    }
                                                }
                                                
                                                echo '</div>
                                                    </td>
                                                </tr>';
                                            }
                                        } else {
                                            echo '<tr><td colspan="4" class="text-center py-3"><i class="fas fa-users fa-2x text-muted mb-2"></i><br><small class="text-muted">No users found</small></td></tr>';
                                        }
                                        ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Contact Messages Tab -->
                <div class="tab-pane fade" id="contact" role="tabpanel">
                    <div class="row mb-4">
                        <div class="col-md-8">
                            <h5 class="fw-bold mb-0"><i class="fas fa-envelope me-2"></i>Contact Messages Management</h5>
                            <p class="text-muted small mb-0">Respond to user inquiries and manage contact messages</p>
                        </div>
                        <div class="col-md-4 text-end">
                            <div class="badge bg-info mb-2">Total: <?php echo $stats['total_contacts']; ?> messages</div>
                            <?php if ($stats['urgent_contacts'] > 0): ?>
                                <div class="badge bg-danger"><?php echo $stats['urgent_contacts']; ?> urgent</div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Recent Contact Messages -->
                    <div class="card mb-4">
                        <div class="card-header">
                            <h6 class="mb-0 section-title"><i class="fas fa-clock me-2"></i>Recent Contact Messages</h6>
                        </div>
                        <div class="card-body">
                            <?php if (!empty($recent_contacts)): ?>
                                <div class="row">
                                    <?php foreach ($recent_contacts as $contact): ?>
                                        <div class="col-md-6 mb-3">
                                            <div class="contact-message <?php echo $contact['urgent'] ? 'urgent' : ''; ?>">
                                                <div class="d-flex justify-content-between align-items-start mb-2">
                                                    <div>
                                                        <strong class="contact-subject"><?php echo htmlspecialchars($contact['subject']); ?></strong>
                                                        <div class="contact-email">
                                                            From: <?php echo htmlspecialchars($contact['name']); ?> 
                                                            (<?php echo htmlspecialchars($contact['email']); ?>)
                                                            <?php if (isset($contact['username']) && !empty($contact['username'])): ?>
                                                                - User: <?php echo htmlspecialchars($contact['username']); ?>
                                                            <?php endif; ?>
                                                        </div>
                                                    </div>
                                                    <div class="text-end">
                                                        <span class="status-badge status-<?php echo $contact['status']; ?>">
                                                            <?php echo ucfirst($contact['status']); ?>
                                                        </span>
                                                        <?php if ($contact['urgent']): ?>
                                                            <span class="urgent-badge ms-1">
                                                                <i class="fas fa-exclamation-triangle me-1"></i>URGENT
                                                            </span>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                                <p class="contact-message-text">
                                                    <?php echo htmlspecialchars(substr($contact['message'], 0, 150)); ?>
                                                    <?php if (strlen($contact['message']) > 150): ?>...<?php endif; ?>
                                                </p>
                                                <div class="d-flex justify-content-between align-items-center">
                                                    <small class="contact-time">
                                                        <?php echo date('M j, g:i A', strtotime($contact['created_at'])); ?>
                                                    </small>
                                                    <div class="btn-group btn-group-sm">
                                                        <button type="button" class="btn btn-info btn-sm" 
                                                                data-bs-toggle="modal" 
                                                                data-bs-target="#replyModal"
                                                                data-contact-id="<?php echo $contact['id']; ?>"
                                                                data-contact-name="<?php echo htmlspecialchars($contact['name']); ?>"
                                                                data-contact-email="<?php echo htmlspecialchars($contact['email']); ?>"
                                                                data-contact-subject="<?php echo htmlspecialchars($contact['subject']); ?>">
                                                            <i class="fas fa-reply"></i> Reply
                                                        </button>
                                                        <?php if ($contact['status'] == 'pending'): ?>
                                                            <a href="admin.php?action=mark_processing_contact&id=<?php echo $contact['id']; ?>" 
                                                               class="btn btn-warning btn-sm"
                                                               onclick="return confirm('Mark as processing?')">
                                                                <i class="fas fa-cog"></i>
                                                            </a>
                                                        <?php endif; ?>
                                                        <a href="admin.php?action=delete_contact&id=<?php echo $contact['id']; ?>" 
                                                           class="btn btn-danger btn-sm"
                                                           onclick="return confirm('Delete this message?')">
                                                            <i class="fas fa-trash"></i>
                                                        </a>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <div class="text-center py-4">
                                    <i class="fas fa-envelope fa-3x text-muted mb-3 opacity-50"></i>
                                    <p class="text-muted mb-0">No contact messages found</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- All Contact Messages -->
                    <div class="card">
                        <div class="card-header">
                            <h6 class="mb-0 section-title"><i class="fas fa-list me-2"></i>All Contact Messages</h6>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-hover mb-0">
                                    <thead>
                                        <tr>
                                            <th>From</th>
                                            <th>Subject</th>
                                            <th>Date</th>
                                            <th>Status</th>
                                            <th class="text-center">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($all_contacts)): ?>
                                            <tr>
                                                <td colspan="5" class="text-center py-4">
                                                    <i class="fas fa-envelope fa-2x text-muted mb-2 opacity-50"></i>
                                                    <p class="text-muted mb-0">No contact messages</p>
                                                </td>
                                            </tr>
                                        <?php else: ?>
                                            <?php foreach ($all_contacts as $contact): ?>
                                                <tr>
                                                    <td>
                                                        <div>
                                                            <strong><?php echo htmlspecialchars($contact['name']); ?></strong>
                                                            <div class="small text-muted"><?php echo htmlspecialchars($contact['email']); ?></div>
                                                            <?php if (isset($contact['username']) && !empty($contact['username'])): ?>
                                                                <small class="text-primary">User: <?php echo htmlspecialchars($contact['username']); ?></small>
                                                            <?php endif; ?>
                                                        </div>
                                                    </td>
                                                    <td>
                                                        <div>
                                                            <strong><?php echo htmlspecialchars($contact['subject']); ?></strong>
                                                            <div class="small text-muted"><?php echo htmlspecialchars(substr($contact['message'], 0, 60)); ?>...</div>
                                                            <?php if ($contact['urgent']): ?>
                                                                <span class="urgent-badge mt-1">
                                                                    <i class="fas fa-exclamation-triangle me-1"></i>URGENT
                                                                </span>
                                                            <?php endif; ?>
                                                        </div>
                                                    </td>
                                                    <td>
                                                        <small class="text-muted"><?php echo date('M j, g:i A', strtotime($contact['created_at'])); ?></small>
                                                    </td>
                                                    <td>
                                                        <span class="status-badge status-<?php echo $contact['status']; ?>">
                                                            <?php echo ucfirst($contact['status']); ?>
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <div class="btn-group btn-group-sm">
                                                            <button type="button" class="btn btn-info" 
                                                                    data-bs-toggle="modal" 
                                                                    data-bs-target="#replyModal"
                                                                    data-contact-id="<?php echo $contact['id']; ?>"
                                                                    data-contact-name="<?php echo htmlspecialchars($contact['name']); ?>"
                                                                    data-contact-email="<?php echo htmlspecialchars($contact['email']); ?>"
                                                                    data-contact-subject="<?php echo htmlspecialchars($contact['subject']); ?>">
                                                                <i class="fas fa-reply"></i>
                                                            </button>
                                                            <?php if ($contact['status'] == 'pending'): ?>
                                                                <a href="admin.php?action=mark_processing_contact&id=<?php echo $contact['id']; ?>" 
                                                                   class="btn btn-warning"
                                                                   onclick="return confirm('Mark as processing?')">
                                                                    <i class="fas fa-cog"></i>
                                                                </a>
                                                            <?php elseif ($contact['status'] == 'processing'): ?>
                                                                <a href="admin.php?action=mark_resolved_contact&id=<?php echo $contact['id']; ?>" 
                                                                   class="btn btn-success"
                                                                   onclick="return confirm('Mark as resolved?')">
                                                                    <i class="fas fa-check"></i>
                                                                </a>
                                                            <?php endif; ?>
                                                            <a href="admin.php?action=delete_contact&id=<?php echo $contact['id']; ?>" 
                                                               class="btn btn-danger"
                                                               onclick="return confirm('Delete this message?')">
                                                                <i class="fas fa-trash"></i>
                                                            </a>
                                                        </div>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Image Modal -->
<div class="modal fade" id="imageModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h6 class="modal-title">Evidence Image</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body text-center">
                <img id="modalImage" src="" class="img-fluid" alt="Evidence Image">
            </div>
        </div>
    </div>
</div>

<!-- Message Modal (for claims) -->
<div class="modal fade" id="messageModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h6 class="modal-title">Message Claimant</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label small">To:</label>
                        <input type="text" id="claimantName" class="form-control form-control-sm" readonly>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small">Message:</label>
                        <textarea name="custom_message" class="form-control form-control-sm" rows="4" 
                                  placeholder="Type your message..." required></textarea>
                    </div>
                    <input type="hidden" name="claim_id" id="claimId">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="send_custom_message" class="btn btn-primary btn-sm">
                        <i class="fas fa-paper-plane me-1"></i> Send
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Reply Modal (for contact messages) -->
<div class="modal fade" id="replyModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h6 class="modal-title">Reply to Contact Message</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label small">To:</label>
                        <input type="text" id="contactName" class="form-control form-control-sm" readonly>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small">Email:</label>
                        <input type="text" id="contactEmail" class="form-control form-control-sm" readonly>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small">Subject:</label>
                        <input type="text" id="contactSubject" class="form-control form-control-sm" readonly>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small">Your Reply:</label>
                        <textarea name="reply_message" class="form-control form-control-sm" rows="4" 
                                  placeholder="Type your response..." required></textarea>
                    </div>
                    <input type="hidden" name="contact_id" id="contactId">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="admin_contact_reply" class="btn btn-primary btn-sm">
                        <i class="fas fa-paper-plane me-1"></i> Send Reply
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Footer -->
<footer class="text-center py-3 mt-3">
    <p class="mb-0 small">&copy; 2025 UEP Lost and Found Hub - Admin Panel</p>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Image Modal
    const imageModal = document.getElementById('imageModal');
    if (imageModal) {
        imageModal.addEventListener('show.bs.modal', function (event) {
            const button = event.relatedTarget;
            const imageSrc = button.getAttribute('data-image');
            const modalImage = imageModal.querySelector('#modalImage');
            modalImage.src = imageSrc;
        });
    }

    // Message Modal (claims)
    const messageModal = document.getElementById('messageModal');
    if (messageModal) {
        messageModal.addEventListener('show.bs.modal', function (event) {
            const button = event.relatedTarget;
            const claimId = button.getAttribute('data-claim-id');
            const claimantName = button.getAttribute('data-claimant');
            
            document.getElementById('claimId').value = claimId;
            document.getElementById('claimantName').value = claimantName;
        });
    }

    // Reply Modal (contact messages)
    const replyModal = document.getElementById('replyModal');
    if (replyModal) {
        replyModal.addEventListener('show.bs.modal', function (event) {
            const button = event.relatedTarget;
            const contactId = button.getAttribute('data-contact-id');
            const contactName = button.getAttribute('data-contact-name');
            const contactEmail = button.getAttribute('data-contact-email');
            const contactSubject = button.getAttribute('data-contact-subject');
            
            document.getElementById('contactId').value = contactId;
            document.getElementById('contactName').value = contactName;
            document.getElementById('contactEmail').value = contactEmail;
            document.getElementById('contactSubject').value = contactSubject;
        });
    }

    // Handle tab switching with URL hash
    document.addEventListener('DOMContentLoaded', function() {
        const urlHash = window.location.hash;
        if (urlHash) {
            const tabId = urlHash.replace('#', '');
            const tabButton = document.querySelector(`button[data-bs-target="#${tabId}"]`);
            if (tabButton) {
                const tab = new bootstrap.Tab(tabButton);
                tab.show();
            }
        }
        
        // Update URL hash when tab changes
        const tabButtons = document.querySelectorAll('button[data-bs-toggle="tab"]');
        tabButtons.forEach(button => {
            button.addEventListener('shown.bs.tab', function(event) {
                const target = event.target.getAttribute('data-bs-target');
                window.location.hash = target.replace('#', '');
            });
        });
    });
</script>
</body>
</html>