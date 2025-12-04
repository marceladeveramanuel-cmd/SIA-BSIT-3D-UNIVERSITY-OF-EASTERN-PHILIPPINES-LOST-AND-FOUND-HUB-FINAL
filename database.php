<?php
// Database configuration
define('DB_HOST', '127.0.0.1');
define('DB_USER', 'root');
define('DB_PASS', 'iloveyou.mamako');
define('DB_NAME', 'lost_and_found');

// Create connection
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Set charset to UTF-8
$conn->set_charset("utf8mb4");

// Error reporting (for development)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Function to close connection (optional)
function closeConnection($conn) {
    $conn->close();
}
?>