<?php
session_start();
require_once 'database.php';
require_once 'auth.php';

// Check if user is logged in
if (!isLoggedIn()) {
    header('Location: login.php?error=not_logged_in');
    exit();
}

// Check if form is submitted or action is via GET
if ($_SERVER['REQUEST_METHOD'] == 'POST' || isset($_GET['action'])) {
    
    if ($_SERVER['REQUEST_METHOD'] == 'POST') {
        // Handle claim submission from user
        $item_id = intval($_POST['item_id'] ?? 0);
        $user_id = $_SESSION['user_id'];
        $claim_description = trim($_POST['claim_description'] ?? '');
        
        // Validate inputs
        if ($item_id <= 0) {
            header('Location: ../index.php?error=invalid_item');
            exit();
        }
        
        if (empty($claim_description)) {
            header('Location: item_details.php?id='.$item_id.'&error=description_required');
            exit();
        }
        
        // Check if item exists and is not already claimed
        $sql = "SELECT * FROM Item WHERE id = ? AND status != 'claimed'";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $item_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows == 0) {
            header('Location: item_details.php?id='.$item_id.'&error=item_not_available');
            exit();
        }
        
        // Check if user already claimed this item
        $sql = "SELECT id FROM Claim WHERE item_id = ? AND user_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ii", $item_id, $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            header('Location: item_details.php?id='.$item_id.'&error=already_claimed');
            exit();
        }
        
        // Insert claim
        $sql = "INSERT INTO Claim (item_id, user_id, claim_description, status, claim_date) 
                VALUES (?, ?, ?, 'pending', NOW())";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("iis", $item_id, $user_id, $claim_description);
        
        if ($stmt->execute()) {
            header('Location: item_details.php?id='.$item_id.'&success=claim_submitted');
        } else {
            header('Location: item_details.php?id='.$item_id.'&error=database_error');
        }
        $stmt->close();
        
    } else if (isset($_GET['action']) && getUserRole() == 'admin') {
        // Handle admin actions (approve/reject)
        $action = $_GET['action'];
        $claim_id = intval($_GET['id'] ?? 0);
        
        if ($claim_id <= 0) {
            header('Location: admin.php?error=invalid_claim');
            exit();
        }
        
        if ($action == 'approve') {
            // Get claim details
            $sql = "SELECT * FROM Claim WHERE id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $claim_id);
            $stmt->execute();
            $result = $stmt->get_result();
            $claim = $result->fetch_assoc();
            
            if ($claim) {
                // Update claim status
                $sql = "UPDATE Claim SET status = 'approved' WHERE id = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("i", $claim_id);
                $stmt->execute();
                
                // Update item status
                $sql = "UPDATE Item SET status = 'claimed' WHERE id = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("i", $claim['item_id']);
                $stmt->execute();
                
                header('Location: admin.php?success=claim_approved');
            } else {
                header('Location: admin.php?error=claim_not_found');
            }
            
        } else if ($action == 'reject') {
            $sql = "UPDATE Claim SET status = 'rejected' WHERE id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $claim_id);
            
            if ($stmt->execute()) {
                header('Location: admin.php?success=claim_rejected');
            } else {
                header('Location: admin.php?error=database_error');
            }
        }
        $stmt->close();
    }
    
} else {
    header('Location: ../index.php?error=invalid_request');
    exit();
}
?>