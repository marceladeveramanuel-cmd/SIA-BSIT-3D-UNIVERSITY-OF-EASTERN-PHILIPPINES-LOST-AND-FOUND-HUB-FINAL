<?php
function createNotification($user_id, $title, $message, $type = 'system', $action_url = null) {
    global $conn;
    
    if (!$conn) {
        return false;
    }
    
    // Check if notification table exists
    $table_check = $conn->query("SHOW TABLES LIKE 'notification'");
    if (!$table_check || $table_check->num_rows == 0) {
        error_log("Notification table doesn't exist");
        return false;
    }
    
    $sql = "INSERT INTO notification (user_id, title, message, type, action_url) VALUES (?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        error_log("Prepare failed: " . $conn->error);
        return false;
    }
    $stmt->bind_param("issss", $user_id, $title, $message, $type, $action_url);
    
    return $stmt->execute();
}

function getUserNotifications($user_id, $limit = 10) {
    global $conn;
    
    if (!$conn) {
        return false;
    }
    
    // Check if notification table exists
    $table_check = $conn->query("SHOW TABLES LIKE 'notification'");
    if (!$table_check || $table_check->num_rows == 0) {
        return false;
    }
    
    $sql = "SELECT * FROM notification WHERE user_id = ? ORDER BY created_at DESC LIMIT ?";
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        return false;
    }
    $stmt->bind_param("ii", $user_id, $limit);
    $stmt->execute();
    
    return $stmt->get_result();
}

function markNotificationAsRead($notification_id) {
    global $conn;
    
    if (!$conn) {
        return false;
    }
    
    // Check if notification table exists
    $table_check = $conn->query("SHOW TABLES LIKE 'notification'");
    if (!$table_check || $table_check->num_rows == 0) {
        return false;
    }
    
    $sql = "UPDATE notification SET is_read = 1 WHERE id = ?";
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        return false;
    }
    $stmt->bind_param("i", $notification_id);
    
    return $stmt->execute();
}

function markAllNotificationsAsRead($user_id) {
    global $conn;
    
    if (!$conn) {
        return false;
    }
    
    // Check if notification table exists
    $table_check = $conn->query("SHOW TABLES LIKE 'notification'");
    if (!$table_check || $table_check->num_rows == 0) {
        return false;
    }
    
    // This only updates is_read to 1, doesn't delete anything
    $sql = "UPDATE notification SET is_read = 1 WHERE user_id = ? AND is_read = 0";
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        return false;
    }
    $stmt->bind_param("i", $user_id);
    
    return $stmt->execute();
}

function getUnreadNotificationCount($user_id) {
    global $conn;
    
    if (!$conn) {
        return 0;
    }
    
    // Check if notification table exists
    $table_check = $conn->query("SHOW TABLES LIKE 'notification'");
    if (!$table_check || $table_check->num_rows == 0) {
        return 0;
    }
    
    $sql = "SELECT COUNT(*) as count FROM notification WHERE user_id = ? AND is_read = 0";
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        return 0;
    }
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    
    $result = $stmt->get_result();
    if ($result && $row = $result->fetch_assoc()) {
        return $row['count'];
    }
    return 0;
}

// Function to get total notification count (both read and unread)
function getTotalNotificationCount($user_id) {
    global $conn;
    
    if (!$conn) {
        return 0;
    }
    
    // Check if notification table exists
    $table_check = $conn->query("SHOW TABLES LIKE 'notification'");
    if (!$table_check || $table_check->num_rows == 0) {
        return 0;
    }
    
    $sql = "SELECT COUNT(*) as count FROM notification WHERE user_id = ?";
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        return 0;
    }
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    
    $result = $stmt->get_result();
    if ($result && $row = $result->fetch_assoc()) {
        return $row['count'];
    }
    return 0;
}
?>