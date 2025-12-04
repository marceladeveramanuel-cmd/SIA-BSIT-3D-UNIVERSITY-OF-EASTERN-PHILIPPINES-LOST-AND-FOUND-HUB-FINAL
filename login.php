<?php
session_start();
require_once 'database.php';

// Check if user is already logged in
if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

// Admin credentials (keep these private in the code)
$ADMIN_EMAIL = "admin@uep.edu.ph";
$ADMIN_PASSWORD = "Admin123!";

// Auto-create admin user if it doesn't exist
function createAdminUser($conn, $email, $password) {
    $check_sql = "SELECT id FROM User WHERE email = ?";
    $check_stmt = $conn->prepare($check_sql);
    $check_stmt->bind_param("s", $email);
    $check_stmt->execute();
    $result = $check_stmt->get_result();
    
    if ($result->num_rows == 0) {
        // Admin user doesn't exist, create it
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $username = "admin";
        $role = "admin";
        
        $sql = "INSERT INTO User (username, email, password, role, created_at) 
                VALUES (?, ?, ?, ?, NOW())";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssss", $username, $email, $hashed_password, $role);
        
        if ($stmt->execute()) {
            error_log("Admin user created automatically");
            return true;
        }
        $stmt->close();
    }
    $check_stmt->close();
    return false;
}

// Create admin user if it doesn't exist
$admin_created = createAdminUser($conn, $ADMIN_EMAIL, $ADMIN_PASSWORD);

// Handle login form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    
    // Validate inputs
    if (empty($email) || empty($password)) {
        $error = "Please fill in all fields!";
    } else {
        // Use prepared statement to prevent SQL injection
        $sql = "SELECT * FROM User WHERE email = ?";
        $stmt = $conn->prepare($sql);
        
        if ($stmt) {
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows == 1) {
                $user = $result->fetch_assoc();
                
                // Verify password
                if (password_verify($password, $user['password'])) {
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['username'] = $user['username'];
                    $_SESSION['email'] = $user['email'];
                    $_SESSION['role'] = $user['role'];
                    
                    // Redirect based on role
                    if ($user['role'] === 'admin') {
                        header("Location: admin.php");
                    } else {
                        header("Location: index.php");
                    }
                    exit();
                } else {
                    $error = "Invalid password!";
                }
            } else {
                $error = "No user found with that email!";
            }
            $stmt->close();
        } else {
            $error = "Database error!";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - UEP Lost and Found</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --primary-gradient: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            --secondary-gradient: linear-gradient(135deg, #4a90e2 0%, #6a5acd 100%);
            --accent-color: #ff6b6b;
            --light-bg: #f8f9fa;
        }
        
        body {
            background: var(--light-bg);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .hero-section {
            background: var(--primary-gradient);
            color: white;
            padding: 3rem 0;
            margin-bottom: 2rem;
            position: relative;
            overflow: hidden;
        }
        
        .hero-section::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1000 100" fill="rgba(255,255,255,0.1)"><polygon points="1000,100 1000,0 0,100"/></svg>');
            background-size: cover;
        }
        
        .login-container {
            max-width: 450px;
            margin: 0 auto;
        }
        
        .card {
            box-shadow: 0 1rem 3rem rgba(0, 0, 0, 0.175);
            border-radius: 20px;
            border: none;
            overflow: hidden;
            background: white;
        }
        
        .card-header {
            background: var(--secondary-gradient) !important;
            padding: 2rem 2rem 1.5rem 2rem;
            border-bottom: none;
            position: relative;
        }
        
        .card-header::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 80px;
            height: 4px;
            background: var(--accent-color);
            border-radius: 2px;
        }
        
        .nav-link {
            font-weight: 500;
            transition: all 0.3s ease;
            position: relative;
        }
        
        .nav-link:hover {
            color: #ffc107 !important;
        }
        
        .system-alert {
            border-radius: 15px;
            border-left: 5px solid #28a745;
            background: linear-gradient(135deg, #f8fff9 0%, #e8f5e8 100%);
            box-shadow: 0 0.5rem 1rem rgba(40, 167, 69, 0.15);
        }
        
        .password-input-group {
            position: relative;
        }
        
        .password-toggle {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: #6c757d;
            cursor: pointer;
            z-index: 3;
            transition: all 0.3s ease;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .password-toggle:hover {
            color: #495057;
            background-color: rgba(0, 0, 0, 0.05);
        }
        
        .form-control {
            border-radius: 12px;
            padding: 15px 20px;
            border: 2px solid #e9ecef;
            font-size: 1rem;
            transition: all 0.3s ease;
            background: #fff;
        }
        
        .form-control:focus {
            border-color: #4a90e2;
            box-shadow: 0 0 0 0.25rem rgba(74, 144, 226, 0.15);
        }
        
        .form-label {
            font-weight: 600;
            color: #495057;
            margin-bottom: 0.75rem;
            font-size: 0.95rem;
        }
        
        .btn-primary {
            background: var(--secondary-gradient);
            border: none;
            border-radius: 12px;
            padding: 15px 30px;
            font-weight: 600;
            font-size: 1.1rem;
            transition: all 0.3s ease;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 0.5rem 1.5rem rgba(74, 144, 226, 0.4);
        }
        
        .alert {
            border-radius: 15px;
            border: none;
            padding: 1.25rem 1.5rem;
            box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.1);
        }
        
        .alert-danger {
            background: linear-gradient(135deg, #ffeaea 0%, #ffdada 100%);
            border-left: 5px solid #dc3545;
            color: #721c24;
        }
        
        .feature-icon {
            width: 80px;
            height: 80px;
            border-radius: 20px;
            background: var(--secondary-gradient);
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            box-shadow: 0 0.5rem 1.5rem rgba(74, 144, 226, 0.3);
        }
        
        .feature-card {
            border-radius: 20px;
            border: none;
            box-shadow: 0 0.5rem 1.5rem rgba(0, 0, 0, 0.08);
            height: 100%;
            background: white;
            /* No transitions or animations */
        }
        
        .floating-shapes {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            overflow: hidden;
            z-index: 0;
        }
        
        .floating-shape {
            position: absolute;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
        }
        
        .shape-1 { width: 80px; height: 80px; top: 10%; left: 10%; }
        .shape-2 { width: 60px; height: 60px; top: 60%; left: 80%; }
        .shape-3 { width: 100px; height: 100px; top: 30%; left: 70%; }
        .shape-4 { width: 50px; height: 50px; top: 80%; left: 20%; }
        
        footer {
            background: linear-gradient(135deg, #2c3e50 0%, #34495e 100%);
            margin-top: 4rem;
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
                <a class="nav-link mx-2 active" href="login.php">Login</a>
                <a class="nav-link mx-2" href="register.php">Register</a>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <div class="hero-section">
        <div class="floating-shapes">
            <div class="floating-shape shape-1"></div>
            <div class="floating-shape shape-2"></div>
            <div class="floating-shape shape-3"></div>
            <div class="floating-shape shape-4"></div>
        </div>
        <div class="container text-center position-relative">
            <h1 class="display-4 fw-bold mb-3">Welcome Back</h1>
            <p class="lead fs-4">Access your UEP Lost and Found account securely</p>
        </div>
    </div>

    <!-- Login Form -->
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <!-- System Status Alert -->
                <?php if ($admin_created): ?>
                <div class="alert system-alert mb-4">
                    <div class="d-flex align-items-center">
                        <i class="fas fa-check-circle fa-2x text-success me-3"></i>
                        <div>
                            <h6 class="mb-1 fw-bold">System Ready</h6>
                            <p class="mb-0">Admin account has been initialized. You can now log in with administrator credentials.</p>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Three Feature Boxes - No animations -->
                <div class="row mb-5">
                    <div class="col-md-4 mb-4">
                        <div class="card feature-card text-center p-4 h-100">
                            <div class="feature-icon">
                                <i class="fas fa-shield-alt text-white fa-2x"></i>
                            </div>
                            <h5 class="fw-bold">Secure Access</h5>
                            <p class="text-muted">Protected login with encrypted credentials and session management</p>
                        </div>
                    </div>
                    <div class="col-md-4 mb-4">
                        <div class="card feature-card text-center p-4 h-100">
                            <div class="feature-icon">
                                <i class="fas fa-bolt text-white fa-2x"></i>
                            </div>
                            <h5 class="fw-bold">Quick Access</h5>
                            <p class="text-muted">Fast and responsive login system with instant redirection</p>
                        </div>
                    </div>
                    <div class="col-md-4 mb-4">
                        <div class="card feature-card text-center p-4 h-100">
                            <div class="feature-icon">
                                <i class="fas fa-user-cog text-white fa-2x"></i>
                            </div>
                            <h5 class="fw-bold">Role-Based Access</h5>
                            <p class="text-muted">Different interfaces for students and administrators</p>
                        </div>
                    </div>
                </div>

                <!-- Login Card -->
                <div class="card mb-5">
                    <div class="card-header text-white text-center">
                        <h3 class="mb-2"><i class="fas fa-sign-in-alt me-2"></i>User Login</h3>
                        <p class="mb-0 opacity-75">Enter your credentials to access your account</p>
                    </div>
                    <div class="card-body p-5">
                        <?php if (isset($error)): ?>
                            <div class="alert alert-danger">
                                <div class="d-flex align-items-center">
                                    <i class="fas fa-exclamation-triangle fa-2x me-3"></i>
                                    <div>
                                        <h6 class="mb-1">Login Failed</h6>
                                        <p class="mb-1"><?php echo $error; ?></p>
                                        <?php if (strpos($error, 'No user found') !== false): ?>
                                            <small class="text-muted">
                                                New to the platform? <a href="register.php" class="alert-link">Create an account here</a>
                                            </small>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>
                        
                        <form method="POST" action="">
                            <div class="mb-4">
                                <label for="email" class="form-label">Email Address</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light border-end-0">
                                        <i class="fas fa-envelope text-muted"></i>
                                    </span>
                                    <input type="email" class="form-control border-start-0" id="email" name="email" 
                                           value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>" 
                                           required placeholder="Enter your email address">
                                </div>
                            </div>
                            
                            <div class="mb-4">
                                <label for="password" class="form-label">Password</label>
                                <div class="password-input-group">
                                    <div class="input-group">
                                        <span class="input-group-text bg-light border-end-0">
                                            <i class="fas fa-lock text-muted"></i>
                                        </span>
                                        <input type="password" class="form-control border-start-0 pe-5" id="password" name="password" 
                                               required placeholder="Enter your password">
                                    </div>
                                    <button type="button" class="password-toggle" id="passwordToggle">
                                        <i class="fas fa-eye-slash"></i>
                                    </button>
                                </div>
                                <div class="form-text mt-2">
                                    <a href="#" class="text-decoration-none" data-bs-toggle="modal" data-bs-target="#forgotPasswordModal">
                                        <i class="fas fa-question-circle me-1"></i> Forgot your password?
                                    </a>
                                </div>
                            </div>
                            
                            <div class="d-grid gap-2">
                                <button type="submit" class="btn btn-primary btn-lg py-3">
                                    <i class="fas fa-sign-in-alt me-2"></i> Sign In to Your Account
                                </button>
                            </div>
                        </form>
                        
                        <div class="text-center mt-4 pt-3 border-top">
                            <p class="mb-3">Don't have an account yet?</p>
                            <a href="register.php" class="btn btn-outline-primary btn-lg px-4">
                                <i class="fas fa-user-plus me-2"></i> Create New Account
                            </a>
                        </div>

                        <!-- Admin Note -->
                        <div class="text-center mt-4">
                            <div class="alert alert-light border">
                                <i class="fas fa-info-circle text-primary me-2"></i>
                                <small class="text-muted">
                                    <strong>Administrators:</strong> Use your system credentials to access the admin panel with enhanced privileges.
                                </small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Forgot Password Modal -->
    <div class="modal fade" id="forgotPasswordModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-key me-2"></i>Password Assistance</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="text-center mb-4">
                        <i class="fas fa-lock fa-3x text-primary mb-3"></i>
                        <h6>Need help with your password?</h6>
                    </div>
                    <p>If you've forgotten your password, please contact the system administrator for assistance.</p>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle me-2"></i>
                        <strong>For administrators:</strong> Ensure you're using the correct system credentials provided during setup.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="button" class="btn btn-primary">Contact Admin</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="bg-dark text-white py-5">
        <div class="container text-center">
            <div class="row justify-content-center">
                <div class="col-lg-8">
                    <h5 class="mb-3">UEP Lost & Found Hub</h5>
                    <p class="mb-4 opacity-75">A secure platform for managing lost and found items within the university campus</p>
                    <p>&copy; 2024 University Lost and Found System. All rights reserved.</p>
                </div>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Password visibility toggle
        document.addEventListener('DOMContentLoaded', function() {
            const passwordToggle = document.getElementById('passwordToggle');
            const passwordInput = document.getElementById('password');
            const passwordIcon = passwordToggle.querySelector('i');
            
            passwordToggle.addEventListener('click', function() {
                // Toggle password visibility
                if (passwordInput.type === 'password') {
                    passwordInput.type = 'text';
                    passwordIcon.classList.remove('fa-eye-slash');
                    passwordIcon.classList.add('fa-eye');
                    passwordToggle.setAttribute('title', 'Hide password');
                } else {
                    passwordInput.type = 'password';
                    passwordIcon.classList.remove('fa-eye');
                    passwordIcon.classList.add('fa-eye-slash');
                    passwordToggle.setAttribute('title', 'Show password');
                }
            });
            
            // Add hover effects
            passwordToggle.addEventListener('mouseenter', function() {
                passwordIcon.style.transform = 'scale(1.2)';
            });
            
            passwordToggle.addEventListener('mouseleave', function() {
                passwordIcon.style.transform = 'scale(1)';
            });
            
            // Prevent form submission when clicking the toggle
            passwordToggle.addEventListener('mousedown', function(e) {
                e.preventDefault();
            });
        });
    </script>
</body>
</html>