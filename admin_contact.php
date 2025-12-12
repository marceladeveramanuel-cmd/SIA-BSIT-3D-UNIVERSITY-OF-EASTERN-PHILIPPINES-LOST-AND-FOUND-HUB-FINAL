<?php
session_start();
require_once 'database.php';

// Admin authentication
function requireAdmin() {
    if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
        header('Location: index.php');
        exit();
    }
}

requireAdmin();

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['action'])) {
    $action = $_GET['action'];
    $id = isset($_GET['id']) ? intval($_GET['id']) : 0;
    
    if ($id > 0) {
        try {
            switch($action) {
                case 'mark_processing':
                    $sql = "UPDATE contact_messages SET status = 'processing', responded_at = NOW() WHERE id = ?";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("i", $id);
                    $stmt->execute();
                    $_SESSION['success'] = "🔄 Message marked as processing!";
                    break;
                    
                case 'mark_resolved':
                    $sql = "UPDATE contact_messages SET status = 'resolved' WHERE id = ?";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("i", $id);
                    $stmt->execute();
                    $_SESSION['success'] = "✅ Message marked as resolved!";
                    break;
                    
                case 'mark_closed':
                    $sql = "UPDATE contact_messages SET status = 'closed' WHERE id = ?";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("i", $id);
                    $stmt->execute();
                    $_SESSION['success'] = "🔒 Message closed!";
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
            
            header('Location: admin_contact.php');
            exit();
            
        } catch (Exception $e) {
            $_SESSION['error'] = "❌ Action failed: " . $e->getMessage();
            header('Location: admin_contact.php');
            exit();
        }
    }
}

// Handle admin reply
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['admin_reply'])) {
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
            
            // Get user info for notification
            $user_stmt = $conn->prepare("SELECT user_id, email FROM contact_messages WHERE id = ?");
            $user_stmt->bind_param("i", $contact_id);
            $user_stmt->execute();
            $user_result = $user_stmt->get_result();
            
            if ($user_row = $user_result->fetch_assoc()) {
                if ($user_row['user_id']) {
                    // Create notification for user
                    $notification_sql = "INSERT INTO Notification (user_id, title, message, type, related_id) 
                                       VALUES (?, 'Admin Replied to Your Message', ?, 'info', ?)";
                    $notification_stmt = $conn->prepare($notification_sql);
                    $notification_message = "An admin has replied to your contact message. Please check your messages.";
                    $notification_stmt->bind_param("isi", $user_row['user_id'], $notification_message, $contact_id);
                    $notification_stmt->execute();
                }
            }
            
            $_SESSION['success'] = "💬 Your reply has been sent to the user!";
            header("Location: admin_contact.php?view=" . $contact_id);
            exit();
            
        } catch (Exception $e) {
            $_SESSION['error'] = "Error sending reply: " . $e->getMessage();
            header("Location: admin_contact.php?view=" . $contact_id);
            exit();
        }
    }
}

// Get statistics
$stats = [
    'pending' => 0,
    'processing' => 0,
    'resolved' => 0,
    'closed' => 0,
    'total' => 0,
    'urgent' => 0
];

try {
    // Get pending count
    $result = $conn->query("SELECT COUNT(*) as count FROM contact_messages WHERE status = 'pending'");
    if ($result) $stats['pending'] = $result->fetch_assoc()['count'];
    
    // Get processing count
    $result = $conn->query("SELECT COUNT(*) as count FROM contact_messages WHERE status = 'processing'");
    if ($result) $stats['processing'] = $result->fetch_assoc()['count'];
    
    // Get resolved count
    $result = $conn->query("SELECT COUNT(*) as count FROM contact_messages WHERE status = 'resolved'");
    if ($result) $stats['resolved'] = $result->fetch_assoc()['count'];
    
    // Get closed count
    $result = $conn->query("SELECT COUNT(*) as count FROM contact_messages WHERE status = 'closed'");
    if ($result) $stats['closed'] = $result->fetch_assoc()['count'];
    
    // Get urgent count
    $result = $conn->query("SELECT COUNT(*) as count FROM contact_messages WHERE urgent = 1");
    if ($result) $stats['urgent'] = $result->fetch_assoc()['count'];
    
    // Get total count
    $result = $conn->query("SELECT COUNT(*) as count FROM contact_messages");
    if ($result) $stats['total'] = $result->fetch_assoc()['count'];
    
} catch (Exception $e) {
    error_log("Error fetching stats: " . $e->getMessage());
}

// Get all contact messages
$messages = [];
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'all';
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

try {
    $sql = "SELECT cm.*, cc.name as category_name, u.username 
            FROM contact_messages cm 
            LEFT JOIN contact_categories cc ON cm.category_id = cc.id 
            LEFT JOIN users u ON cm.user_id = u.id 
            WHERE 1=1";
    
    $params = [];
    $types = "";
    
    if ($filter !== 'all') {
        $sql .= " AND cm.status = ?";
        $params[] = $filter;
        $types .= "s";
    }
    
    if (!empty($search)) {
        $sql .= " AND (cm.name LIKE ? OR cm.email LIKE ? OR cm.subject LIKE ? OR cm.message LIKE ?)";
        $search_term = "%$search%";
        $params = array_merge($params, [$search_term, $search_term, $search_term, $search_term]);
        $types .= "ssss";
    }
    
    $sql .= " ORDER BY cm.urgent DESC, cm.created_at DESC";
    
    $stmt = $conn->prepare($sql);
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $messages = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    
} catch (Exception $e) {
    error_log("Error fetching messages: " . $e->getMessage());
    $messages = [];
}

// Get specific conversation if viewing
$current_conversation = null;
$conversation_replies = [];
if (isset($_GET['view'])) {
    $conversation_id = intval($_GET['view']);
    
    try {
        // Get conversation details
        $stmt = $conn->prepare("SELECT cm.*, cc.name as category_name, u.username 
                               FROM contact_messages cm 
                               LEFT JOIN contact_categories cc ON cm.category_id = cc.id 
                               LEFT JOIN users u ON cm.user_id = u.id 
                               WHERE cm.id = ?");
        $stmt->bind_param("i", $conversation_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $current_conversation = $result->fetch_assoc();
            
            // Get all replies for this conversation
            $reply_stmt = $conn->prepare("SELECT cr.*, u.username, u.role 
                                         FROM contact_replies cr 
                                         LEFT JOIN users u ON cr.user_id = u.id 
                                         WHERE cr.contact_message_id = ? 
                                         ORDER BY cr.created_at ASC");
            $reply_stmt->bind_param("i", $conversation_id);
            $reply_stmt->execute();
            $conversation_replies = $reply_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        }
    } catch (Exception $e) {
        error_log("Error fetching conversation: " . $e->getMessage());
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Contact Messages - UEP Lost and Found</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --pastel-pink: #ffd6e7;
            --pastel-blue: #d6eaff;
            --pastel-lavender: #e6d6ff;
            --pastel-mint: #d6ffe7;
            --soft-pink: #ffcce6;
            --soft-blue: #b3d9ff;
            --light-pink: #fff0f5;
            --accent-blue: #4a90e2;
            --success-green: #51cf66;
            --warning-yellow: #ffc107;
            --danger-red: #ff6b6b;
            --dark-bg: #2c3e50;
        }
        
        body {
            background: var(--light-pink);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .admin-container {
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            margin-top: 2rem;
            margin-bottom: 2rem;
        }
        
        .stats-card {
            border: none;
            border-radius: 12px;
            transition: all 0.3s ease;
            margin-bottom: 1rem;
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
        }
        
        .card:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.1);
        }
        
        .table th {
            background: linear-gradient(135deg, var(--soft-pink), var(--soft-blue));
            color: var(--dark-bg);
            border: none;
            font-weight: 600;
            padding: 1rem;
        }
        
        .table td {
            padding: 0.8rem;
            vertical-align: middle;
            border-color: #f8f9fa;
        }
        
        .badge {
            font-weight: 500;
            padding: 0.4rem 0.6rem;
            border-radius: 6px;
        }
        
        .btn {
            border-radius: 6px;
            font-weight: 500;
        }
        
        .btn-primary {
            background-color: var(--accent-blue);
            border-color: var(--accent-blue);
        }
        
        .btn-primary:hover {
            background-color: #3a7bc8;
            border-color: #3a7bc8;
        }
        
        .btn-success {
            background-color: var(--success-green);
            border-color: var(--success-green);
        }
        
        .btn-warning {
            background-color: var(--warning-yellow);
            border-color: var(--warning-yellow);
            color: #000;
        }
        
        .btn-danger {
            background-color: var(--danger-red);
            border-color: var(--danger-red);
        }
        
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
            color: #333;
            margin-left: auto;
            border-bottom-right-radius: 4px;
        }
        
        .admin-message {
            background: var(--pastel-mint);
            color: #333;
            border-bottom-left-radius: 4px;
        }
        
        .message-time {
            font-size: 0.75rem;
            color: #666;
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
        
        .urgent-badge {
            background: var(--danger-red);
            color: white;
            font-size: 0.7rem;
            padding: 0.2rem 0.5rem;
            border-radius: 10px;
        }
        
        .stats-number {
            font-size: 1.8rem;
            font-weight: 700;
            background: linear-gradient(135deg, #ff6b9d, #4a90e2);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        
        .nav-pills .nav-link.active {
            background: linear-gradient(135deg, var(--soft-pink), var(--soft-blue));
            color: var(--dark-bg);
            font-weight: 600;
        }
        
        .navbar {
            background: var(--dark-bg) !important;
        }
        
        .navbar-brand {
            color: white !important;
            font-weight: 700;
        }
        
        .nav-link {
            color: rgba(255, 255, 255, 0.9) !important;
        }
        
        .nav-link:hover {
            color: #ff6b9d !important;
        }
        
        .admin-badge {
            background: linear-gradient(135deg, #ff6b9d, #9d6bff);
            color: white;
            font-size: 0.7rem;
            padding: 0.2rem 0.5rem;
            border-radius: 15px;
        }
        
        .table-hover tbody tr:hover {
            background-color: rgba(255, 182, 217, 0.1);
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
            
            <div class="navbar-nav ms-auto">
                <a class="nav-link mx-2" href="index.php">
                    <i class="fas fa-home me-1"></i>Home
                </a>
                <a class="nav-link mx-2" href="admin.php">
                    <i class="fas fa-tachometer-alt me-1"></i>Dashboard
                </a>
                <a class="nav-link mx-2 active" href="admin_contact.php">
                    <i class="fas fa-envelope me-1"></i>Contact Messages
                </a>
                <span class="nav-link mx-2 text-warning">
                    <i class="fas fa-crown me-1"></i><?php echo htmlspecialchars($_SESSION['username']); ?>
                    <span class="admin-badge ms-1">ADMIN</span>
                </span>
                <a class="nav-link mx-2" href="logout.php">
                    <i class="fas fa-sign-out-alt me-1"></i>Logout
                </a>
            </div>
        </div>
    </nav>

    <div class="container">
        <div class="admin-container p-4">
            <!-- Header -->
            <div class="row mb-4">
                <div class="col-md-8">
                    <h1 class="display-5 fw-bold mb-2">
                        <i class="fas fa-envelope-open-text me-3"></i>Contact Messages
                    </h1>
                    <p class="lead mb-0">Manage and respond to user inquiries</p>
                </div>
                <div class="col-md-4 text-md-end">
                    <div class="btn-group">
                        <a href="admin.php" class="btn btn-outline-primary">
                            <i class="fas fa-arrow-left me-1"></i>Back to Dashboard
                        </a>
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
            
            <?php if ($current_conversation): ?>
                <!-- Conversation View -->
                <div class="row">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header bg-info text-white d-flex justify-content-between align-items-center">
                                <div>
                                    <h5 class="mb-0">
                                        <i class="fas fa-comments me-2"></i>
                                        Conversation #<?php echo $current_conversation['id']; ?>
                                    </h5>
                                    <small class="opacity-75">
                                        From: <?php echo htmlspecialchars($current_conversation['name']); ?> 
                                        (<?php echo htmlspecialchars($current_conversation['email']); ?>)
                                        <?php if ($current_conversation['username']): ?>
                                            - User: <?php echo htmlspecialchars($current_conversation['username']); ?>
                                        <?php endif; ?>
                                    </small>
                                </div>
                                <a href="admin_contact.php" class="btn btn-sm btn-light">
                                    <i class="fas fa-times"></i> Back to List
                                </a>
                            </div>
                            
                            <!-- Conversation Messages -->
                            <div class="conversation-container">
                                <!-- Original message -->
                                <div class="message-bubble user-message">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <strong><?php echo htmlspecialchars($current_conversation['name']); ?></strong>
                                        <small class="message-time"><?php echo date('M j, g:i A', strtotime($current_conversation['created_at'])); ?></small>
                                    </div>
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <small class="text-muted">Subject: <?php echo htmlspecialchars($current_conversation['subject']); ?></small>
                                        <span class="status-badge status-<?php echo $current_conversation['status']; ?>">
                                            <?php echo ucfirst($current_conversation['status']); ?>
                                        </span>
                                    </div>
                                    <p class="mb-0 mt-2"><?php echo nl2br(htmlspecialchars($current_conversation['message'])); ?></p>
                                    <?php if ($current_conversation['urgent']): ?>
                                        <div class="mt-2">
                                            <span class="urgent-badge">
                                                <i class="fas fa-exclamation-triangle me-1"></i>URGENT
                                            </span>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                
                                <!-- Replies -->
                                <?php foreach ($conversation_replies as $reply): ?>
                                    <div class="message-bubble <?php echo $reply['is_admin_reply'] ? 'admin-message' : 'user-message'; ?>">
                                        <div class="d-flex justify-content-between align-items-start">
                                            <strong>
                                                <?php if ($reply['is_admin_reply']): ?>
                                                    <i class="fas fa-crown text-warning me-1"></i>
                                                    <?php echo htmlspecialchars($reply['username']); ?> (Admin)
                                                <?php else: ?>
                                                    <i class="fas fa-user me-1"></i>
                                                    <?php echo htmlspecialchars($reply['username']); ?>
                                                <?php endif; ?>
                                            </strong>
                                            <small class="message-time"><?php echo date('M j, g:i A', strtotime($reply['created_at'])); ?></small>
                                        </div>
                                        <p class="mb-0 mt-2"><?php echo nl2br(htmlspecialchars($reply['message'])); ?></p>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            
                            <!-- Admin Reply Form -->
                            <div class="card-footer">
                                <form method="POST">
                                    <input type="hidden" name="contact_id" value="<?php echo $current_conversation['id']; ?>">
                                    <div class="mb-3">
                                        <label class="form-label">Your Reply:</label>
                                        <textarea class="form-control" name="reply_message" rows="3" 
                                                  placeholder="Type your response here..." required></textarea>
                                    </div>
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div class="btn-group">
                                            <button type="submit" name="admin_reply" class="btn btn-primary">
                                                <i class="fas fa-paper-plane me-1"></i> Send Reply
                                            </button>
                                            <a href="admin_contact.php?action=mark_resolved&id=<?php echo $current_conversation['id']; ?>" 
                                               class="btn btn-success" 
                                               onclick="return confirm('Mark this conversation as resolved?')">
                                                <i class="fas fa-check me-1"></i> Mark Resolved
                                            </a>
                                            <a href="admin_contact.php?action=mark_closed&id=<?php echo $current_conversation['id']; ?>" 
                                               class="btn btn-secondary" 
                                               onclick="return confirm('Close this conversation?')">
                                                <i class="fas fa-lock me-1"></i> Close
                                            </a>
                                        </div>
                                        <a href="admin_contact.php?action=delete_contact&id=<?php echo $current_conversation['id']; ?>" 
                                           class="btn btn-danger" 
                                           onclick="return confirm('Delete this conversation? This cannot be undone.')">
                                            <i class="fas fa-trash me-1"></i> Delete
                                        </a>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
                
            <?php else: ?>
                <!-- Statistics Cards -->
                <div class="row mb-4">
                    <div class="col-md-2 col-6 mb-3">
                        <div class="card stats-card h-100">
                            <div class="card-body text-center p-3">
                                <i class="fas fa-clock fa-lg mb-2 text-warning"></i>
                                <div class="stats-number"><?php echo $stats['pending']; ?></div>
                                <p class="card-text text-muted small mb-0">Pending</p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-2 col-6 mb-3">
                        <div class="card stats-card h-100">
                            <div class="card-body text-center p-3">
                                <i class="fas fa-cog fa-lg mb-2 text-primary"></i>
                                <div class="stats-number"><?php echo $stats['processing']; ?></div>
                                <p class="card-text text-muted small mb-0">Processing</p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-2 col-6 mb-3">
                        <div class="card stats-card h-100">
                            <div class="card-body text-center p-3">
                                <i class="fas fa-check-circle fa-lg mb-2 text-success"></i>
                                <div class="stats-number"><?php echo $stats['resolved']; ?></div>
                                <p class="card-text text-muted small mb-0">Resolved</p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-2 col-6 mb-3">
                        <div class="card stats-card h-100">
                            <div class="card-body text-center p-3">
                                <i class="fas fa-lock fa-lg mb-2 text-secondary"></i>
                                <div class="stats-number"><?php echo $stats['closed']; ?></div>
                                <p class="card-text text-muted small mb-0">Closed</p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-2 col-6 mb-3">
                        <div class="card stats-card h-100">
                            <div class="card-body text-center p-3">
                                <i class="fas fa-exclamation-triangle fa-lg mb-2 text-danger"></i>
                                <div class="stats-number"><?php echo $stats['urgent']; ?></div>
                                <p class="card-text text-muted small mb-0">Urgent</p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-2 col-6 mb-3">
                        <div class="card stats-card h-100">
                            <div class="card-body text-center p-3">
                                <i class="fas fa-envelope fa-lg mb-2 text-info"></i>
                                <div class="stats-number"><?php echo $stats['total']; ?></div>
                                <p class="card-text text-muted small mb-0">Total</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Filter and Search -->
                <div class="card mb-4">
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-8">
                                <ul class="nav nav-pills">
                                    <li class="nav-item">
                                        <a class="nav-link <?php echo $filter === 'all' ? 'active' : ''; ?>" 
                                           href="admin_contact.php?filter=all">All</a>
                                    </li>
                                    <li class="nav-item">
                                        <a class="nav-link <?php echo $filter === 'pending' ? 'active' : ''; ?>" 
                                           href="admin_contact.php?filter=pending">Pending</a>
                                    </li>
                                    <li class="nav-item">
                                        <a class="nav-link <?php echo $filter === 'processing' ? 'active' : ''; ?>" 
                                           href="admin_contact.php?filter=processing">Processing</a>
                                    </li>
                                    <li class="nav-item">
                                        <a class="nav-link <?php echo $filter === 'resolved' ? 'active' : ''; ?>" 
                                           href="admin_contact.php?filter=resolved">Resolved</a>
                                    </li>
                                    <li class="nav-item">
                                        <a class="nav-link <?php echo $filter === 'closed' ? 'active' : ''; ?>" 
                                           href="admin_contact.php?filter=closed">Closed</a>
                                    </li>
                                </ul>
                            </div>
                            <div class="col-md-4">
                                <form method="GET" class="d-flex">
                                    <input type="hidden" name="filter" value="<?php echo $filter; ?>">
                                    <input type="text" class="form-control me-2" name="search" 
                                           placeholder="Search messages..." value="<?php echo htmlspecialchars($search); ?>">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-search"></i>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Messages Table -->
                <div class="card">
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead>
                                    <tr>
                                        <th>From</th>
                                        <th>Subject</th>
                                        <th>Category</th>
                                        <th>Date</th>
                                        <th>Status</th>
                                        <th class="text-center">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($messages)): ?>
                                        <tr>
                                            <td colspan="6" class="text-center py-4">
                                                <i class="fas fa-envelope fa-3x text-muted mb-3 opacity-50"></i>
                                                <p class="text-muted mb-0">No contact messages found</p>
                                            </td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($messages as $msg): ?>
                                            <tr>
                                                <td>
                                                    <div>
                                                        <strong><?php echo htmlspecialchars($msg['name']); ?></strong>
                                                        <div class="small text-muted"><?php echo htmlspecialchars($msg['email']); ?></div>
                                                        <?php if ($msg['username']): ?>
                                                            <small class="text-primary">User: <?php echo htmlspecialchars($msg['username']); ?></small>
                                                        <?php endif; ?>
                                                    </div>
                                                </td>
                                                <td>
                                                    <div>
                                                        <strong><?php echo htmlspecialchars($msg['subject']); ?></strong>
                                                        <div class="small text-muted"><?php echo htmlspecialchars(substr($msg['message'], 0, 60)); ?>...</div>
                                                        <?php if ($msg['urgent']): ?>
                                                            <span class="urgent-badge mt-1">
                                                                <i class="fas fa-exclamation-triangle me-1"></i>URGENT
                                                            </span>
                                                        <?php endif; ?>
                                                    </div>
                                                </td>
                                                <td>
                                                    <span class="badge bg-info"><?php echo htmlspecialchars($msg['category_name']); ?></span>
                                                </td>
                                                <td>
                                                    <small class="text-muted"><?php echo date('M j, g:i A', strtotime($msg['created_at'])); ?></small>
                                                </td>
                                                <td>
                                                    <span class="status-badge status-<?php echo $msg['status']; ?>">
                                                        <?php echo ucfirst($msg['status']); ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <div class="btn-group btn-group-sm">
                                                        <a href="admin_contact.php?view=<?php echo $msg['id']; ?>" 
                                                           class="btn btn-primary" title="View & Reply">
                                                            <i class="fas fa-eye"></i>
                                                        </a>
                                                        <a href="admin_contact.php?action=mark_processing&id=<?php echo $msg['id']; ?>" 
                                                           class="btn btn-warning" 
                                                           title="Mark as Processing"
                                                           onclick="return confirm('Mark as processing?')">
                                                            <i class="fas fa-cog"></i>
                                                        </a>
                                                        <a href="admin_contact.php?action=delete_contact&id=<?php echo $msg['id']; ?>" 
                                                           class="btn btn-danger" 
                                                           title="Delete"
                                                           onclick="return confirm('Delete this message? This cannot be undone.')">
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
            <?php endif; ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Auto-scroll conversation to bottom
            const conversationContainer = document.querySelector('.conversation-container');
            if (conversationContainer) {
                conversationContainer.scrollTop = conversationContainer.scrollHeight;
            }
            
            // Auto-expand textarea
            const replyTextarea = document.querySelector('textarea[name="reply_message"]');
            if (replyTextarea) {
                replyTextarea.addEventListener('input', function() {
                    this.style.height = 'auto';
                    this.style.height = (this.scrollHeight) + 'px';
                });
            }
            
            // Confirm before deleting
            const deleteButtons = document.querySelectorAll('a[href*="action=delete_contact"]');
            deleteButtons.forEach(button => {
                button.addEventListener('click', function(e) {
                    if (!confirm('Are you sure you want to delete this message? This action cannot be undone.')) {
                        e.preventDefault();
                    }
                });
            });
        });
    </script>
</body>
</html>