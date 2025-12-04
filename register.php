<?php
session_start();
require_once 'database.php';

// Check if user is already logged in
if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

// Handle registration form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Determine role
    $check_sql = "SELECT COUNT(*) as count FROM User";
    $check_result = $conn->query($check_sql);
    $user_count = $check_result->fetch_assoc()['count'];
    
    // First user becomes admin, others become students
    $role = $user_count == 0 ? 'admin' : 'student';
    
    $errors = [];
    
    // Validate inputs
    if (empty($username)) {
        $errors[] = "Username is required";
    }
    
    if (empty($email)) {
        $errors[] = "Email is required";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email format";
    }
    
    if (empty($password)) {
        $errors[] = "Password is required";
    } elseif (strlen($password) < 6) {
        $errors[] = "Password must be at least 6 characters long";
    }
    
    if ($password !== $confirm_password) {
        $errors[] = "Passwords do not match";
    }
    
    // If no validation errors, proceed with database operations
    if (empty($errors)) {
        // Check if email already exists
        $check_sql = "SELECT id FROM User WHERE email = ?";
        $check_stmt = $conn->prepare($check_sql);
        $check_stmt->bind_param("s", $email);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        
        if ($check_result->num_rows > 0) {
            $error = "Email already registered!";
        } else {
            // Check if username already exists
            $check_username_sql = "SELECT id FROM User WHERE username = ?";
            $check_username_stmt = $conn->prepare($check_username_sql);
            $check_username_stmt->bind_param("s", $username);
            $check_username_stmt->execute();
            $check_username_result = $check_username_stmt->get_result();
            
            if ($check_username_result->num_rows > 0) {
                $error = "Username already taken!";
            } else {
                // Hash password
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                
                // Insert new user
                $sql = "INSERT INTO User (username, email, password, role, created_at) 
                        VALUES (?, ?, ?, ?, NOW())";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("ssss", $username, $email, $hashed_password, $role);
                
                if ($stmt->execute()) {
                    if ($role === 'admin') {
                        $success = "Admin account created successfully! You are the first user and have been granted admin privileges.";
                    } else {
                        $success = "Registration successful! You can now login.";
                    }
                    // Clear form fields
                    $username = $email = '';
                } else {
                    $error = "Registration failed. Please try again.";
                }
                
                $stmt->close();
            }
            $check_username_stmt->close();
        }
        $check_stmt->close();
    } else {
        $error = implode("<br>", $errors);
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - UEP Lost and Found</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .hero-section {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 2rem 0;
            margin-bottom: 2rem;
        }
        .form-container {
            max-width: 500px;
            margin: 0 auto;
        }
        .card {
            box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15);
            border-radius: 15px;
            border: none;
        }
        .card-header {
            border-radius: 15px 15px 0 0 !important;
            background: linear-gradient(135deg, #4a90e2 0%, #6a5acd 100%) !important;
        }
        .nav-link {
            font-weight: 500;
            transition: color 0.3s ease;
        }
        .nav-link:hover {
            color: #ffc107 !important;
        }
        .admin-info {
            border-left: 4px solid #4a90e2;
            background: linear-gradient(to right, #f8f9fa, #e9ecef);
        }
        .password-requirements {
            font-size: 0.875rem;
        }
        .btn-primary {
            background: linear-gradient(135deg, #4a90e2 0%, #6a5acd 100%);
            border: none;
            border-radius: 8px;
            padding: 12px;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
        }
        .form-control {
            border-radius: 8px;
            padding: 12px;
            border: 1px solid #e1e5e9;
            transition: all 0.3s ease;
        }
        .form-control:focus {
            border-color: #4a90e2;
            box-shadow: 0 0 0 0.2rem rgba(74, 144, 226, 0.25);
        }
        .alert {
            border-radius: 10px;
        }
        .feature-icon {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: linear-gradient(135deg, #4a90e2 0%, #6a5acd 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 15px;
        }
        .feature-card {
            transition: transform 0.3s ease;
            height: 100%;
        }
        .feature-card:hover {
            transform: translateY(-5px);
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
            <div class="navbar-nav ms-auto">
                <a class="nav-link mx-2" href="index.php">Home</a>
                <a class="nav-link mx-2" href="login.php">Login</a>
                <a class="nav-link mx-2 active" href="register.php">Register</a>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <div class="hero-section">
        <div class="container text-center">
            <h1 class="display-5 fw-bold">Create Your Account</h1>
            <p class="lead">Join UEP Lost and Found Hub to report and claim lost items</p>
        </div>
    </div>

    <div class="container mt-4">
        <div class="row justify-content-center">
            <div class="col-md-10">
                <!-- Features Section -->
                <div class="row mb-5">
                    <div class="col-md-4 mb-4">
                        <div class="card feature-card text-center p-4 h-100">
                            <div class="feature-icon">
                                <i class="fas fa-bullhorn text-white fa-lg"></i>
                            </div>
                            <h5>Report Lost Items</h5>
                            <p class="text-muted">Easily report items you've lost on campus with detailed descriptions.</p>
                        </div>
                    </div>
                    <div class="col-md-4 mb-4">
                        <div class="card feature-card text-center p-4 h-100">
                            <div class="feature-icon">
                                <i class="fas fa-search text-white fa-lg"></i>
                            </div>
                            <h5>Find Your Belongings</h5>
                            <p class="text-muted">Browse found items and claim what's yours with proper verification.</p>
                        </div>
                    </div>
                    <div class="col-md-4 mb-4">
                        <div class="card feature-card text-center p-4 h-100">
                            <div class="feature-icon">
                                <i class="fas fa-shield-alt text-white fa-lg"></i>
                            </div>
                            <h5>Secure Platform</h5>
                            <p class="text-muted">Your data is protected with our secure authentication system.</p>
                        </div>
                    </div>
                </div>

                <!-- Registration Form -->
                <div class="card mb-5">
                    <div class="card-header text-white">
                        <h4 class="mb-0"><i class="fas fa-user-plus"></i> Create New Account</h4>
                    </div>
                    <div class="card-body p-4">
                        <?php if (isset($error)): ?>
                            <div class="alert alert-danger">
                                <i class="fas fa-exclamation-triangle"></i> <?php echo $error; ?>
                            </div>
                        <?php endif; ?>
                        
                        <?php if (isset($success)): ?>
                            <div class="alert alert-success">
                                <i class="fas fa-check-circle"></i> <?php echo $success; ?>
                            </div>
                        <?php endif; ?>
                        
                        <form method="POST" action="">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="username" class="form-label">Username <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" id="username" name="username" 
                                               value="<?php echo isset($username) ? htmlspecialchars($username) : ''; ?>" 
                                               required placeholder="Enter your username">
                                        <div class="form-text">Choose a unique username</div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="email" class="form-label">Email Address <span class="text-danger">*</span></label>
                                        <input type="email" class="form-control" id="email" name="email" 
                                               value="<?php echo isset($email) ? htmlspecialchars($email) : ''; ?>" 
                                               required placeholder="Enter your email">
                                        <div class="form-text">We'll never share your email with anyone else</div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="password" class="form-label">Password <span class="text-danger">*</span></label>
                                        <input type="password" class="form-control" id="password" name="password" 
                                               required placeholder="Enter your password">
                                        <div class="form-text password-requirements">
                                            Password must be at least 6 characters long
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="confirm_password" class="form-label">Confirm Password <span class="text-danger">*</span></label>
                                        <input type="password" class="form-control" id="confirm_password" 
                                               name="confirm_password" required placeholder="Confirm your password">
                                    </div>
                                </div>
                            </div>

                            <div class="d-grid mt-4">
                                <button type="submit" class="btn btn-primary btn-lg">
                                    <i class="fas fa-user-plus"></i> Create Account
                                </button>
                            </div>
                        </form>
                        
                        <div class="text-center mt-4">
                            <p class="mb-0">Already have an account? 
                                <a href="login.php" class="fw-bold text-decoration-none">Login here</a>
                            </p>
                        </div>

                        <?php if (isset($success) && strpos($success, 'admin') !== false): ?>
                            <div class="alert alert-info mt-3">
                                <i class="fas fa-info-circle"></i> 
                                <strong>Admin Access:</strong> You can now access the 
                                <a href="admin.php" class="alert-link">Admin Panel</a> after logging in to manage users, items, and claims.
                            </div>
                        <?php endif; ?>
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
    <script>
        // Password confirmation validation
        document.addEventListener('DOMContentLoaded', function() {
            const password = document.getElementById('password');
            const confirmPassword = document.getElementById('confirm_password');
            
            function validatePassword() {
                if (password.value !== confirmPassword.value) {
                    confirmPassword.setCustomValidity("Passwords don't match");
                } else {
                    confirmPassword.setCustomValidity('');
                }
            }
            
            password.addEventListener('change', validatePassword);
            password.addEventListener('keyup', validatePassword);
            confirmPassword.addEventListener('keyup', validatePassword);
        });
    </script>
</body>
</html>