<?php
session_start();
require_once 'database.php';

// Create admin user directly
$ADMIN_EMAIL = "admin@uep.edu.ph";
$ADMIN_PASSWORD = "Admin123!";

echo "<h2>Database Setup</h2>";

// Check if User table exists and create admin
$check_sql = "SELECT COUNT(*) as count FROM User WHERE email = ?";
$check_stmt = $conn->prepare($check_sql);
$check_stmt->bind_param("s", $ADMIN_EMAIL);
$check_stmt->execute();
$result = $check_stmt->get_result();

if ($result->num_rows == 0) {
    // Create admin user
    $hashed_password = password_hash($ADMIN_PASSWORD, PASSWORD_DEFAULT);
    $username = "admin";
    $role = "admin";
    
    $sql = "INSERT INTO User (username, email, password, role, created_at) 
            VALUES (?, ?, ?, ?, NOW())";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssss", $username, $ADMIN_EMAIL, $hashed_password, $role);
    
    if ($stmt->execute()) {
        echo "<div class='alert alert-success'>Admin user created successfully!</div>";
        echo "<p><strong>Email:</strong> $ADMIN_EMAIL</p>";
        echo "<p><strong>Password:</strong> $ADMIN_PASSWORD</p>";
        echo "<p><a href='login.php' class='btn btn-primary'>Go to Login</a></p>";
    } else {
        echo "<div class='alert alert-danger'>Failed to create admin user: " . $stmt->error . "</div>";
    }
    $stmt->close();
} else {
    echo "<div class='alert alert-info'>Admin user already exists!</div>";
    echo "<p><a href='login.php' class='btn btn-primary'>Go to Login</a></p>";
}

$check_stmt->close();

// Show all users for debugging
echo "<h3>Current Users in Database:</h3>";
$users_sql = "SELECT id, username, email, role FROM User";
$users_result = $conn->query($users_sql);

if ($users_result && $users_result->num_rows > 0) {
    echo "<table class='table table-striped'>";
    echo "<thead><tr><th>ID</th><th>Username</th><th>Email</th><th>Role</th></tr></thead>";
    echo "<tbody>";
    while($user = $users_result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>{$user['id']}</td>";
        echo "<td>{$user['username']}</td>";
        echo "<td>{$user['email']}</td>";
        echo "<td>{$user['role']}</td>";
        echo "</tr>";
    }
    echo "</tbody></table>";
} else {
    echo "<p>No users found in database.</p>";
}
?>