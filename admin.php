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

// Handle actions (approve/reject items, block users, manage claims)
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['action'])) {
    $action = $_GET['action'];
    $id = isset($_GET['id']) ? intval($_GET['id']) : 0;
    
    if ($id > 0) {
        try {
            switch($action) {
                case 'approve_item':
                    // Get the item first to know its type
                    $get_sql = "SELECT * FROM Item WHERE id = ?";
                    $get_stmt = $conn->prepare($get_sql);
                    $get_stmt->bind_param("i", $id);
                    $get_stmt->execute();
                    $item_result = $get_stmt->get_result();
                    
                    if ($item_row = $item_result->fetch_assoc()) {
                        // Determine if it's lost or found based on description and title
                        $description = strtolower($item_row['description']);
                        $title = strtolower($item_row['title']);
                        $new_status = (strpos($description, 'lost') !== false || strpos($title, 'lost') !== false) ? 'lost' : 'found';
                        
                        $sql = "UPDATE Item SET status = ? WHERE id = ?";
                        $stmt = $conn->prepare($sql);
                        $stmt->bind_param("si", $new_status, $id);
                        $stmt->execute();
                        $_SESSION['success'] = "✅ Item approved successfully! It is now visible on the site as '$new_status'.";
                    }
                    break;
                    
                case 'reject_item':
                    $sql = "UPDATE Item SET status = 'rejected' WHERE id = ?";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("i", $id);
                    $stmt->execute();
                    $_SESSION['success'] = "❌ Item rejected successfully!";
                    break;
                    
                case 'delete_item':
                    // First, delete any claims associated with the item
                    $delete_claims_sql = "DELETE FROM Claim WHERE item_id = ?";
                    $delete_claims_stmt = $conn->prepare($delete_claims_sql);
                    $delete_claims_stmt->bind_param("i", $id);
                    $delete_claims_stmt->execute();
                    
                    // Then delete the item
                    $sql = "DELETE FROM Item WHERE id = ?";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("i", $id);
                    $stmt->execute();
                    $_SESSION['success'] = "🗑️ Item deleted successfully!";
                    break;
                    
                case 'block_user':
                    $sql = "UPDATE User SET status = 'blocked' WHERE id = ?";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("i", $id);
                    $stmt->execute();
                    $_SESSION['success'] = "🚫 User blocked successfully!";
                    break;
                    
                case 'unblock_user':
                    $sql = "UPDATE User SET status = 'active' WHERE id = ?";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("i", $id);
                    $stmt->execute();
                    $_SESSION['success'] = "✅ User unblocked successfully!";
                    break;
                    
                case 'make_admin':
                    $sql = "UPDATE User SET role = 'admin' WHERE id = ?";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("i", $id);
                    $stmt->execute();
                    $_SESSION['success'] = "👑 User promoted to admin successfully!";
                    break;
                    
                case 'remove_admin':
                    $sql = "UPDATE User SET role = 'student' WHERE id = ?";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("i", $id);
                    $stmt->execute();
                    $_SESSION['success'] = "👤 Admin privileges removed successfully!";
                    break;
                    
                case 'approve_claim':
                    // Get claim details first
                    $claim_sql = "SELECT c.*, i.title, i.user_id as item_owner_id, u.email, u.username 
                                 FROM Claim c 
                                 JOIN Item i ON c.item_id = i.id 
                                 JOIN User u ON c.user_id = u.id 
                                 WHERE c.id = ?";
                    $claim_stmt = $conn->prepare($claim_sql);
                    $claim_stmt->bind_param("i", $id);
                    $claim_stmt->execute();
                    $claim_result = $claim_stmt->get_result();
                    
                    if ($claim_row = $claim_result->fetch_assoc()) {
                        // Update claim status
                        $sql = "UPDATE Claim SET status = 'approved' WHERE id = ?";
                        $stmt = $conn->prepare($sql);
                        $stmt->bind_param("i", $id);
                        $stmt->execute();
                        
                        // Update item status to claimed
                        $update_item_sql = "UPDATE Item SET status = 'claimed' WHERE id = ?";
                        $update_stmt = $conn->prepare($update_item_sql);
                        $update_stmt->bind_param("i", $claim_row['item_id']);
                        $update_stmt->execute();
                        
                        // Create notification for the claimant
                        $notification_sql = "INSERT INTO Notification (user_id, title, message, type, related_id) 
                                           VALUES (?, 'Claim Approved!', ?, 'success', ?)";
                        $notification_stmt = $conn->prepare($notification_sql);
                        $notification_message = "🎉 Congratulations! Your claim for '{$claim_row['title']}' has been approved. Please contact the admin to arrange pickup.";
                        $notification_stmt->bind_param("isi", $claim_row['user_id'], $notification_message, $claim_row['item_id']);
                        $notification_stmt->execute();
                        
                        $_SESSION['success'] = "✅ Claim approved successfully! The claimant has been notified.";
                    }
                    break;
                    
                case 'reject_claim':
                    // Get claim details first
                    $claim_sql = "SELECT c.*, i.title, u.email, u.username 
                                 FROM Claim c 
                                 JOIN Item i ON c.item_id = i.id 
                                 JOIN User u ON c.user_id = u.id 
                                 WHERE c.id = ?";
                    $claim_stmt = $conn->prepare($claim_sql);
                    $claim_stmt->bind_param("i", $id);
                    $claim_stmt->execute();
                    $claim_result = $claim_stmt->get_result();
                    
                    if ($claim_row = $claim_result->fetch_assoc()) {
                        // Update claim status
                        $sql = "UPDATE Claim SET status = 'rejected' WHERE id = ?";
                        $stmt = $conn->prepare($sql);
                        $stmt->bind_param("i", $id);
                        $stmt->execute();
                        
                        // Create notification for the claimant
                        $notification_sql = "INSERT INTO Notification (user_id, title, message, type, related_id) 
                                           VALUES (?, 'Claim Rejected', ?, 'warning', ?)";
                        $notification_stmt = $conn->prepare($notification_sql);
                        $notification_message = "❌ Unfortunately, your claim for '{$claim_row['title']}' has been rejected. Please verify your ownership details or contact support.";
                        $notification_stmt->bind_param("isi", $claim_row['user_id'], $notification_message, $claim_row['item_id']);
                        $notification_stmt->execute();
                        
                        $_SESSION['success'] = "❌ Claim rejected successfully! The claimant has been notified.";
                    }
                    break;
                    
                case 'delete_claim':
                    $sql = "DELETE FROM Claim WHERE id = ?";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("i", $id);
                    $stmt->execute();
                    $_SESSION['success'] = "🗑️ Claim deleted successfully!";
                    break;
            }
            
            header('Location: admin.php');
            exit();
            
        } catch (Exception $e) {
            $_SESSION['error'] = "❌ Action failed: " . $e->getMessage();
            header('Location: admin.php');
            exit();
        }
    }
}

// Handle POST requests for custom messages
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_custom_message'])) {
    $claim_id = intval($_POST['claim_id']);
    $custom_message = trim($_POST['custom_message']);
    
    if ($claim_id > 0 && !empty($custom_message)) {
        // Get claim details
        $claim_sql = "SELECT c.user_id, i.title FROM Claim c 
                     JOIN Item i ON c.item_id = i.id 
                     WHERE c.id = ?";
        $claim_stmt = $conn->prepare($claim_sql);
        $claim_stmt->bind_param("i", $claim_id);
        $claim_stmt->execute();
        $claim_result = $claim_stmt->get_result();
        
        if ($claim_row = $claim_result->fetch_assoc()) {
            // Create custom notification
            $notification_sql = "INSERT INTO Notification (user_id, title, message, type, related_id) 
                               VALUES (?, 'Message from Admin', ?, 'info', ?)";
            $notification_stmt = $conn->prepare($notification_sql);
            $notification_stmt->bind_param("isi", $claim_row['user_id'], $custom_message, $claim_id);
            $notification_stmt->execute();
            
            $_SESSION['success'] = "💬 Custom message sent to claimant successfully!";
        }
    } else {
        $_SESSION['error'] = "❌ Please enter a message to send.";
    }
    
    header('Location: admin.php');
    exit();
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
            --primary: #2c3e50;
            --secondary: #34495e;
            --accent: #3498db;
            --success: #27ae60;
            --warning: #f39c12;
            --danger: #e74c3c;
            --info: #17a2b8;
        }
        
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .admin-container {
            background: rgba(255, 255, 255, 0.98);
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
            margin-top: 2rem;
            margin-bottom: 2rem;
            overflow: hidden;
        }
        
        .stats-card {
            border: none;
            border-radius: 12px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
            border-left: 4px solid var(--accent);
        }
        
        .stats-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.15);
        }
        
        .card {
            border: none;
            border-radius: 12px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
            margin-bottom: 1.5rem;
        }
        
        .card:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.15);
        }
        
        .table th {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            border: none;
            font-weight: 600;
            padding: 1rem;
            font-size: 0.9rem;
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
        
        .btn {
            border-radius: 6px;
            font-weight: 500;
            font-size: 0.8rem;
            padding: 0.4rem 0.8rem;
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
            border-color: var(--accent);
        }
        
        .claim-message {
            background: #f8f9fa;
            border-left: 3px solid var(--info);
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
            background: linear-gradient(135deg, var(--primary), var(--accent));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        
        .section-title {
            font-size: 1.1rem;
            font-weight: 600;
            color: var(--primary);
        }
        
        .admin-header {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            padding: 2rem;
            border-radius: 15px 15px 0 0;
            margin: -1.5rem -1.5rem 2rem -1.5rem;
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark" style="background: linear-gradient(135deg, var(--primary), var(--secondary));">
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
                <div class="col-md-3 col-6 mb-3">
                    <div class="card stats-card h-100">
                        <div class="card-body text-center p-3">
                            <i class="fas fa-users fa-lg text-primary mb-2"></i>
                            <div class="stats-number">
                                <?php
                                $sql = "SELECT COUNT(*) as count FROM User WHERE role != 'admin'";
                                $result = $conn->query($sql);
                                echo $result ? $result->fetch_assoc()['count'] : 0;
                                ?>
                            </div>
                            <p class="card-text text-muted small mb-0">Users</p>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-3 col-6 mb-3">
                    <div class="card stats-card h-100">
                        <div class="card-body text-center p-3">
                            <i class="fas fa-clock fa-lg text-warning mb-2"></i>
                            <div class="stats-number">
                                <?php
                                $sql = "SELECT COUNT(*) as count FROM Item WHERE status = 'pending'";
                                $result = $conn->query($sql);
                                echo $result ? $result->fetch_assoc()['count'] : 0;
                                ?>
                            </div>
                            <p class="card-text text-muted small mb-0">Pending</p>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-3 col-6 mb-3">
                    <div class="card stats-card h-100">
                        <div class="card-body text-center p-3">
                            <i class="fas fa-check-circle fa-lg text-success mb-2"></i>
                            <div class="stats-number">
                                <?php
                                $sql = "SELECT COUNT(*) as count FROM Item WHERE status IN ('lost', 'found')";
                                $result = $conn->query($sql);
                                echo $result ? $result->fetch_assoc()['count'] : 0;
                                ?>
                            </div>
                            <p class="card-text text-muted small mb-0">Approved</p>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-3 col-6 mb-3">
                    <div class="card stats-card h-100">
                        <div class="card-body text-center p-3">
                            <i class="fas fa-hand-holding-heart fa-lg text-info mb-2"></i>
                            <div class="stats-number">
                                <?php
                                $sql = "SELECT COUNT(*) as count FROM Claim WHERE status = 'pending'";
                                $result = $conn->query($sql);
                                echo $result ? $result->fetch_assoc()['count'] : 0;
                                ?>
                            </div>
                            <p class="card-text text-muted small mb-0">Claims</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Pending Items -->
            <div class="card mb-4">
                <div class="card-header text-white" style="background: linear-gradient(135deg, var(--warning), #e67e22);">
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
                                            <img src="<?php echo $row['image'] ? 'uploads/' . htmlspecialchars($row['image']) : 'https://via.placeholder.com/50x50/6c757d/ffffff?text=📷'; ?>" 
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

            <!-- Claim Management -->
            <div class="card mb-4">
                <div class="card-header text-white" style="background: linear-gradient(135deg, var(--success), #229954);">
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

            <!-- User Management -->
            <div class="card">
                <div class="card-header text-white" style="background: linear-gradient(135deg, var(--info), #138496);">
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

<!-- Message Modal -->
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

<!-- Footer -->
<footer class="text-center text-white py-3 mt-3">
    <p class="mb-0 small">&copy; 2024 UEP Lost and Found Hub - Admin Panel</p>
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

    // Message Modal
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
</script>
</body>
</html>