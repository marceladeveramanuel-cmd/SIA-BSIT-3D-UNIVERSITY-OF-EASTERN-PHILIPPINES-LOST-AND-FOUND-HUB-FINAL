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
            --pastel-pink: #ffd6e7;
            --pastel-blue: #d6eaff;
            --pastel-lavender: #e6d6ff;
            --pastel-mint: #d6ffe7;
            --pastel-peach: #ffe8d6;
            --soft-pink: #ffcce6;
            --soft-blue: #b3d9ff;
            --light-pink: #fff0f5;
            --light-blue: #f0f8ff;
            --dark-text: #5a5a5a;
            --accent-pink: #ff6b9d;
            --accent-blue: #4a90e2;
            --accent-purple: #9d6bff;
            --card-bg: rgba(255, 255, 255, 0.98);
        }
        
        body {
            background: linear-gradient(135deg, var(--light-pink) 0%, var(--light-blue) 100%);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            min-height: 100vh;
        }
        
        .hero-section {
            background: linear-gradient(135deg, var(--accent-pink) 0%, var(--accent-blue) 100%);
            color: white;
            padding: 4rem 0 3rem;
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
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100" fill="rgba(255,255,255,0.15)"><path d="M50,20 C65,20 77,32 77,47 C77,62 65,74 50,74 C35,74 23,62 23,47 C23,32 35,20 50,20 Z"/></svg>');
            background-size: 180px;
            opacity: 0.3;
        }
        
        .login-container {
            max-width: 450px;
            margin: 0 auto;
        }
        
        .card {
            background: var(--card-bg);
            border: 1px solid rgba(255, 255, 255, 0.6);
            box-shadow: 
                0 20px 40px rgba(255, 107, 157, 0.15),
                0 8px 20px rgba(74, 144, 226, 0.1);
            border-radius: 25px;
            overflow: hidden;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        
        .card:hover {
            transform: translateY(-8px);
            box-shadow: 
                0 25px 50px rgba(255, 107, 157, 0.2),
                0 12px 25px rgba(74, 144, 226, 0.15);
        }
        
        .card-header {
            background: linear-gradient(135deg, #ff9ec0 0%, #7ab8ff 100%) !important;
            border-bottom: none;
            padding: 2.5rem 2rem 2rem;
            position: relative;
            color: white !important;
        }
        
        .card-header::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 120px;
            height: 4px;
            background: linear-gradient(90deg, white 0%, #e6e6ff 100%);
            border-radius: 2px;
        }
        
        .nav-link {
            font-weight: 500;
            transition: all 0.3s ease;
            position: relative;
        }
        
        .nav-link:hover {
            color: var(--accent-pink) !important;
            transform: translateY(-2px);
        }
        
        .navbar {
            background: rgba(255, 255, 255, 0.98) !important;
            backdrop-filter: blur(10px);
            box-shadow: 0 4px 30px rgba(255, 107, 157, 0.1);
            border-bottom: 1px solid rgba(255, 255, 255, 0.3);
        }
        
        .navbar-dark .navbar-brand {
            color: var(--accent-blue) !important;
            font-weight: 700;
        }
        
        .navbar-dark .nav-link {
            color: var(--dark-text) !important;
        }
        
        .system-alert {
            border-radius: 15px;
            border-left: 5px solid #2ecc71;
            background: linear-gradient(135deg, var(--pastel-mint) 0%, #c1ffd7 100%);
            box-shadow: 0 8px 20px rgba(46, 204, 113, 0.15);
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
            color: var(--accent-pink);
            cursor: pointer;
            z-index: 3;
            transition: all 0.3s ease;
            width: 42px;
            height: 42px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            background: rgba(255, 107, 157, 0.1);
        }
        
        .password-toggle:hover {
            color: white;
            background-color: var(--accent-pink);
            transform: translateY(-50%) scale(1.1);
        }
        
        .form-control {
            background: rgba(255, 255, 255, 0.95);
            border: 2px solid var(--pastel-pink);
            border-radius: 15px;
            padding: 16px 20px;
            font-size: 1rem;
            transition: all 0.3s ease;
            color: var(--dark-text);
        }
        
        .form-control:focus {
            background: white;
            border-color: var(--accent-purple);
            box-shadow: 0 0 0 0.3rem rgba(157, 107, 255, 0.15);
        }
        
        .form-label {
            font-weight: 600;
            color: var(--dark-text);
            margin-bottom: 0.75rem;
            font-size: 0.95rem;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, var(--accent-pink) 0%, var(--accent-purple) 100%);
            border: none;
            border-radius: 15px;
            padding: 16px 32px;
            font-weight: 600;
            font-size: 1.1rem;
            transition: all 0.3s ease;
            box-shadow: 0 8px 25px rgba(255, 107, 157, 0.3);
            letter-spacing: 0.5px;
        }
        
        .btn-primary:hover {
            transform: translateY(-3px);
            box-shadow: 0 12px 30px rgba(255, 107, 157, 0.4);
            background: linear-gradient(135deg, #ff5a8f 0%, #8a5aff 100%);
        }
        
        .btn-outline-primary {
            color: var(--accent-blue);
            border: 2px solid var(--accent-blue);
            border-radius: 15px;
            padding: 14px 28px;
            font-weight: 600;
            transition: all 0.3s ease;
            background: rgba(255, 255, 255, 0.9);
        }
        
        .btn-outline-primary:hover {
            background: linear-gradient(135deg, var(--accent-blue) 0%, #3a7bc8 100%);
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(74, 144, 226, 0.3);
        }
        
        .alert {
            border-radius: 15px;
            border: none;
            padding: 1.5rem 1.75rem;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.08);
        }
        
        .alert-danger {
            background: linear-gradient(135deg, #ffcccc 0%, #ffb3b3 100%);
            border-left: 5px solid #e74c3c;
            color: #c0392b;
        }
        
        .alert-light {
            background: linear-gradient(135deg, var(--pastel-lavender) 0%, #e6e6ff 100%);
            border: 1px solid rgba(157, 107, 255, 0.2);
            color: var(--dark-text);
        }
        
        .feature-icon {
            width: 100px;
            height: 100px;
            border-radius: 25px;
            background: linear-gradient(135deg, #ff6b9d 0%, #4a90e2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 25px;
            box-shadow: 0 12px 30px rgba(255, 107, 157, 0.3);
            transition: all 0.4s ease;
        }
        
        .feature-card {
            background: white;
            border-radius: 25px;
            border: none;
            box-shadow: 0 12px 35px rgba(0, 0, 0, 0.08);
            height: 100%;
            padding: 2.5rem 2rem;
            transition: all 0.4s ease;
            position: relative;
            overflow: hidden;
        }
        
        .feature-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 5px;
            background: linear-gradient(90deg, var(--accent-pink) 0%, var(--accent-blue) 100%);
        }
        
        .feature-card:hover {
            transform: translateY(-12px);
            box-shadow: 0 20px 45px rgba(0, 0, 0, 0.12);
        }
        
        .feature-card:hover .feature-icon {
            transform: scale(1.15) rotate(5deg);
            box-shadow: 0 18px 40px rgba(255, 107, 157, 0.35);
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
            background: rgba(255, 255, 255, 0.2);
            border-radius: 50%;
            animation: float 8s ease-in-out infinite;
        }
        
        .shape-1 { width: 140px; height: 140px; top: 15%; left: 10%; animation-delay: 0s; background: rgba(255, 214, 231, 0.3); }
        .shape-2 { width: 90px; height: 90px; top: 65%; left: 85%; animation-delay: 1.5s; background: rgba(214, 234, 255, 0.3); }
        .shape-3 { width: 160px; height: 160px; top: 35%; left: 75%; animation-delay: 2.5s; background: rgba(230, 214, 255, 0.3); }
        .shape-4 { width: 70px; height: 70px; top: 80%; left: 20%; animation-delay: 4s; background: rgba(255, 232, 214, 0.3); }
        
        @keyframes float {
            0%, 100% { transform: translateY(0) rotate(0deg); }
            50% { transform: translateY(-25px) rotate(8deg); }
        }
        
        footer {
            background: linear-gradient(135deg, #2c3e50 0%, #34495e 100%);
            margin-top: 5rem;
            border-top-left-radius: 40px;
            border-top-right-radius: 40px;
            position: relative;
            overflow: hidden;
        }
        
        footer::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 5px;
            background: linear-gradient(90deg, var(--accent-pink) 0%, var(--accent-blue) 100%);
        }
        
        .form-text {
            color: #888;
            font-size: 0.9rem;
            padding-left: 5px;
        }
        
        .text-muted {
            color: #666 !important;
        }
        
        .alert-link {
            color: var(--accent-blue) !important;
            font-weight: 600;
        }
        
        .alert-link:hover {
            color: var(--accent-purple) !important;
        }
        
        .modal-header {
            background: linear-gradient(135deg, var(--pastel-pink) 0%, var(--pastel-blue) 100%);
            color: white;
        }
        
        .modal-header .btn-close {
            filter: brightness(0) invert(1);
        }
        
        .input-group-text {
            background: linear-gradient(135deg, var(--pastel-pink) 0%, var(--soft-pink) 100%);
            border: 2px solid var(--pastel-pink);
            border-right: none;
            color: var(--accent-pink);
            font-weight: 500;
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark">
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
                        <i class="fas fa-check-circle fa-2x me-3"></i>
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
                        <div class="feature-card text-center">
                            <div class="feature-icon">
                                <i class="fas fa-shield-alt text-white fa-2x"></i>
                            </div>
                            <h5 class="fw-bold mb-3">Secure Access</h5>
                            <p class="text-muted">Protected login with encrypted credentials and session management</p>
                        </div>
                    </div>
                    <div class="col-md-4 mb-4">
                        <div class="feature-card text-center">
                            <div class="feature-icon">
                                <i class="fas fa-bolt text-white fa-2x"></i>
                            </div>
                            <h5 class="fw-bold mb-3">Quick Access</h5>
                            <p class="text-muted">Fast and responsive login system with instant redirection</p>
                        </div>
                    </div>
                    <div class="col-md-4 mb-4">
                        <div class="feature-card text-center">
                            <div class="feature-icon">
                                <i class="fas fa-user-cog text-white fa-2x"></i>
                            </div>
                            <h5 class="fw-bold mb-3">Role-Based Access</h5>
                            <p class="text-muted">Different interfaces for students and administrators</p>
                        </div>
                    </div>
                </div>

                <!-- Login Card -->
                <div class="card mb-5">
                    <div class="card-header text-center">
                        <h3 class="mb-2"><i class="fas fa-sign-in-alt me-2"></i>User Login</h3>
                        <p class="mb-0 opacity-90">Enter your credentials to access your account</p>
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
                                    <span class="input-group-text">
                                        <i class="fas fa-envelope"></i>
                                    </span>
                                    <input type="email" class="form-control" id="email" name="email" 
                                           value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>" 
                                           required placeholder="Enter your email address">
                                </div>
                            </div>
                            
                            <div class="mb-4">
                                <label for="password" class="form-label">Password</label>
                                <div class="password-input-group">
                                    <div class="input-group">
                                        <span class="input-group-text">
                                            <i class="fas fa-lock"></i>
                                        </span>
                                        <input type="password" class="form-control pe-5" id="password" name="password" 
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
                                <i class="fas fa-info-circle me-2" style="color: var(--accent-blue);"></i>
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
                        <i class="fas fa-lock fa-3x mb-3" style="color: var(--accent-purple);"></i>
                        <h6>Need help with your password?</h6>
                    </div>
                    <p>If you've forgotten your password, please contact the system administrator for assistance.</p>
                    <div class="alert alert-light">
                        <i class="fas fa-info-circle me-2" style="color: var(--accent-blue);"></i>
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
                    <p>&copy; 2025 University Lost and Found System. All rights reserved.</p>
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