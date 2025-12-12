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
    $uep_id = (int) trim($_POST['uep_id']); // Force to integer
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Determine role - Check if any users exist in the User table
    $check_sql = "SELECT COUNT(*) as count FROM User";
    $check_result = $conn->query($check_sql);
    $user_count = $check_result ? $check_result->fetch_assoc()['count'] : 0;
    
    // First user becomes admin, others become student by default
    $role = $user_count == 0 ? 'admin' : 'student';
    
    $errors = [];
    
    // Validate inputs
    if (empty($username)) {
        $errors[] = "Username is required";
    } elseif (strlen($username) < 3) {
        $errors[] = "Username must be at least 3 characters";
    }
    
    if (empty($email)) {
        $errors[] = "Email is required";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email format";
    }
    
    // INT ONLY validation
    if (empty($uep_id) || $uep_id == 0) {
        $errors[] = "Student/Staff ID is required";
    } elseif (!is_numeric($uep_id)) {
        $errors[] = "Student/Staff ID must be a number";
    } elseif ($uep_id < 10000) {
        $errors[] = "Student/Staff ID must be at least 5 digits (10000 or higher)";
    } elseif ($uep_id > 999999999) {
        $errors[] = "Student/Staff ID is too large";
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
                // Check if UEP ID already exists
                $check_uep_sql = "SELECT id FROM User WHERE uep_id = ?";
                $check_uep_stmt = $conn->prepare($check_uep_sql);
                $check_uep_stmt->bind_param("i", $uep_id);
                $check_uep_stmt->execute();
                $check_uep_result = $check_uep_stmt->get_result();
                
                if ($check_uep_result->num_rows > 0) {
                    $error = "Student/Staff ID already registered!";
                    $check_uep_stmt->close();
                } else {
                    $check_uep_stmt->close();
                    
                    // Hash password
                    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                    
                    // Insert new user with INT uep_id
                    $sql = "INSERT INTO User (username, email, uep_id, password, role, created_at) 
                            VALUES (?, ?, ?, ?, ?, NOW())";
                    $stmt = $conn->prepare($sql);
                    
                    if ($stmt) {
                        $stmt->bind_param("ssiss", $username, $email, $uep_id, $hashed_password, $role);
                        
                        if ($stmt->execute()) {
                            if ($role === 'admin') {
                                $success = "🎉 Admin account created successfully! You have been granted administrator privileges.";
                            } else {
                                $success = "✅ Registration successful! You can now login with your credentials.";
                            }
                            
                            // Clear form fields
                            $username = $email = '';
                            $uep_id = 0;
                        } else {
                            $error = "❌ Registration failed: " . $conn->error;
                        }
                        $stmt->close();
                    } else {
                        $error = "❌ Database error: " . $conn->error;
                    }
                }
            }
            if (isset($check_username_stmt)) $check_username_stmt->close();
        }
        if (isset($check_stmt)) $check_stmt->close();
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
        
        .card-header h3 {
            color: white !important;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.2);
        }
        
        .card-header p {
            color: rgba(255, 255, 255, 0.9) !important;
        }
        
        .card-header i {
            color: white !important;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.2);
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
        
        .form-control {
            background: white !important;
            border: 2px solid var(--pastel-pink);
            border-radius: 15px;
            padding: 16px 20px;
            font-size: 1rem;
            transition: all 0.3s ease;
            color: var(--dark-text);
        }
        
        .form-control:focus {
            background: white !important;
            border-color: var(--accent-purple);
            box-shadow: 0 0 0 0.3rem rgba(157, 107, 255, 0.15);
        }
        
        .form-control:-webkit-autofill,
        .form-control:-webkit-autofill:hover,
        .form-control:-webkit-autofill:focus,
        .form-control:-webkit-autofill:active {
            -webkit-box-shadow: 0 0 0 30px white inset !important;
            background-color: white !important;
        }
        
        .input-group-text {
            background: linear-gradient(135deg, var(--pastel-pink) 0%, var(--soft-pink) 100%);
            border: 2px solid var(--pastel-pink);
            border-right: none;
            color: var(--accent-pink);
            font-weight: 500;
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
        
        .alert-success {
            background: linear-gradient(135deg, var(--pastel-mint) 0%, #c1ffd7 100%);
            border-left: 5px solid #2ecc71;
            color: #27ae60;
        }
        
        .alert-danger {
            background: linear-gradient(135deg, #ffcccc 0%, #ffb3b3 100%);
            border-left: 5px solid #e74c3c;
            color: #c0392b;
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
        
        .feature-icon i {
            color: white !important;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.2);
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
        
        .form-text {
            color: #888;
            font-size: 0.9rem;
            padding-left: 5px;
        }
        
        .register-form-section {
            position: relative;
            z-index: 1;
        }
        
        .form-control.is-valid {
            border-color: var(--accent-blue);
            background-color: white !important;
        }
        
        .form-control.is-invalid {
            border-color: var(--accent-pink);
            background-color: white !important;
        }
        
        .number-input {
            -moz-appearance: textfield;
        }
        
        .number-input::-webkit-outer-spin-button,
        .number-input::-webkit-inner-spin-button {
            -webkit-appearance: none;
            margin: 0;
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
                <a class="nav-link mx-2" href="login.php">Login</a>
                <a class="nav-link mx-2 active" href="register.php">Register</a>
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
            <h1 class="display-4 fw-bold mb-3">Join Our Community</h1>
            <p class="lead fs-4">Create your UEP Lost and Found account today</p>
        </div>
    </div>

    <!-- Registration Form -->
    <div class="container register-form-section">
        <div class="row justify-content-center">
            <div class="col-lg-10">
                <!-- Features Section -->
                <div class="row mb-5">
                    <div class="col-md-4 mb-4">
                        <div class="feature-card text-center">
                            <div class="feature-icon">
                                <i class="fas fa-user-graduate fa-2x"></i>
                            </div>
                            <h5 class="fw-bold mb-3">Student & Staff Access</h5>
                            <p class="text-muted">Register with your official UEP ID number for secure access</p>
                        </div>
                    </div>
                    <div class="col-md-4 mb-4">
                        <div class="feature-card text-center">
                            <div class="feature-icon">
                                <i class="fas fa-shield-alt fa-2x"></i>
                            </div>
                            <h5 class="fw-bold mb-3">Secure & Protected</h5>
                            <p class="text-muted">Your data is encrypted and protected with industry-standard security</p>
                        </div>
                    </div>
                    <div class="col-md-4 mb-4">
                        <div class="feature-card text-center">
                            <div class="feature-icon">
                                <i class="fas fa-bolt fa-2x"></i>
                            </div>
                            <h5 class="fw-bold mb-3">Instant Access</h5>
                            <p class="text-muted">Get immediate access to report and claim lost items on campus</p>
                        </div>
                    </div>
                </div>

                <!-- Registration Card -->
                <div class="card mb-5">
                    <div class="card-header text-center">
                        <h3 class="mb-2"><i class="fas fa-user-plus me-2"></i>Create Your Account</h3>
                        <p class="mb-0 opacity-90">Fill in your details to join the UEP Lost and Found community</p>
                    </div>
                    <div class="card-body p-5">
                        <?php if (isset($error)): ?>
                            <div class="alert alert-danger">
                                <div class="d-flex align-items-center">
                                    <i class="fas fa-exclamation-triangle fa-2x me-3"></i>
                                    <div>
                                        <h6 class="mb-1">Registration Error</h6>
                                        <p class="mb-1"><?php echo $error; ?></p>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>
                        
                        <?php if (isset($success)): ?>
                            <div class="alert alert-success">
                                <div class="d-flex align-items-center">
                                    <i class="fas fa-check-circle fa-2x me-3"></i>
                                    <div>
                                        <h6 class="mb-1">Success!</h6>
                                        <p class="mb-1"><?php echo $success; ?></p>
                                        <?php if (strpos($success, 'Admin') !== false): ?>
                                            <small class="d-block mt-2">
                                                <a href="login.php" class="alert-link fw-bold">Click here to login</a> and access the admin panel.
                                            </small>
                                        <?php else: ?>
                                            <small class="d-block mt-2">
                                                <a href="login.php" class="alert-link fw-bold">Click here to login</a> with your new account.
                                            </small>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>
                        
                        <form method="POST" action="" id="registrationForm">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-4">
                                        <label for="username" class="form-label">Username <span class="text-danger">*</span></label>
                                        <div class="input-group">
                                            <span class="input-group-text">
                                                <i class="fas fa-user"></i>
                                            </span>
                                            <input type="text" class="form-control" id="username" name="username" 
                                                   value="<?php echo isset($username) ? htmlspecialchars($username) : ''; ?>" 
                                                   required placeholder="Choose a username">
                                        </div>
                                        <div class="form-text mt-2">
                                            <i class="fas fa-info-circle me-1"></i> Must be at least 3 characters
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-4">
                                        <label for="email" class="form-label">Email Address <span class="text-danger">*</span></label>
                                        <div class="input-group">
                                            <span class="input-group-text">
                                                <i class="fas fa-envelope"></i>
                                            </span>
                                            <input type="email" class="form-control" id="email" name="email" 
                                                   value="<?php echo isset($email) ? htmlspecialchars($email) : ''; ?>" 
                                                   required placeholder="your.email@uep.edu.ph">
                                        </div>
                                        <div class="form-text mt-2">
                                            <i class="fas fa-info-circle me-1"></i> Use your UEP email if available
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Student/Staff ID Field - INT ONLY -->
                            <div class="mb-4">
                                <label for="uep_id" class="form-label">Student/Staff ID Number <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text">
                                        <i class="fas fa-id-card"></i>
                                    </span>
                                    <input type="number" class="form-control number-input" id="uep_id" name="uep_id" 
                                           value="<?php echo isset($uep_id) && $uep_id > 0 ? $uep_id : ''; ?>" 
                                           required 
                                           min="10000" 
                                           max="999999999"
                                           step="1"
                                           placeholder="e.g., 20230001">
                                </div>
                                <div class="form-text mt-2">
                                    <i class="fas fa-info-circle me-1"></i> Enter your official UEP Student or Staff ID number (numbers only, 5-9 digits)
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-4">
                                        <label for="password" class="form-label">Password <span class="text-danger">*</span></label>
                                        <div class="password-input-group">
                                            <div class="input-group">
                                                <span class="input-group-text">
                                                    <i class="fas fa-lock"></i>
                                                </span>
                                                <input type="password" class="form-control pe-5" id="password" name="password" 
                                                       required placeholder="Create a strong password">
                                            </div>
                                            <button type="button" class="password-toggle" id="passwordToggle">
                                                <i class="fas fa-eye-slash"></i>
                                            </button>
                                        </div>
                                        <div class="form-text mt-2">
                                            <i class="fas fa-info-circle me-1"></i> Must be at least 6 characters long
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-4">
                                        <label for="confirm_password" class="form-label">Confirm Password <span class="text-danger">*</span></label>
                                        <div class="password-input-group">
                                            <div class="input-group">
                                                <span class="input-group-text">
                                                    <i class="fas fa-lock"></i>
                                                </span>
                                                <input type="password" class="form-control pe-5" id="confirm_password" 
                                                       name="confirm_password" required placeholder="Confirm your password">
                                            </div>
                                            <button type="button" class="password-toggle" id="confirmPasswordToggle">
                                                <i class="fas fa-eye-slash"></i>
                                            </button>
                                        </div>
                                        <div class="form-text mt-2">
                                            <i class="fas fa-info-circle me-1"></i> Re-enter your password for verification
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="d-grid gap-2 mt-4">
                                <button type="submit" class="btn btn-primary btn-lg py-3">
                                    <i class="fas fa-user-plus me-2"></i> Create My Account
                                </button>
                            </div>
                        </form>
                        
                        <div class="text-center mt-4 pt-4 border-top">
                            <p class="mb-3">Already have an account?</p>
                            <a href="login.php" class="btn btn-outline-primary btn-lg px-4">
                                <i class="fas fa-sign-in-alt me-2"></i> Login to Your Account
                            </a>
                        </div>
                    </div>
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
                    <p class="mb-4 opacity-75">A secure and efficient platform for managing lost and found items within the university campus</p>
                    <p>&copy; 2025 University Lost and Found System. All rights reserved.</p>
                    <div class="mt-3">
                        <small class="opacity-75">Need help? Contact: support@uep-lostfound.edu.ph</small>
                    </div>
                </div>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Password visibility toggle for both password fields
            const passwordToggle = document.getElementById('passwordToggle');
            const confirmPasswordToggle = document.getElementById('confirmPasswordToggle');
            const passwordInput = document.getElementById('password');
            const confirmPasswordInput = document.getElementById('confirm_password');
            
            function setupPasswordToggle(toggle, input) {
                const icon = toggle.querySelector('i');
                
                toggle.addEventListener('click', function() {
                    if (input.type === 'password') {
                        input.type = 'text';
                        icon.classList.remove('fa-eye-slash');
                        icon.classList.add('fa-eye');
                        toggle.setAttribute('title', 'Hide password');
                    } else {
                        input.type = 'password';
                        icon.classList.remove('fa-eye');
                        icon.classList.add('fa-eye-slash');
                        toggle.setAttribute('title', 'Show password');
                    }
                });
                
                toggle.addEventListener('mouseenter', function() {
                    icon.style.transform = 'scale(1.2)';
                });
                
                toggle.addEventListener('mouseleave', function() {
                    icon.style.transform = 'scale(1)';
                });
            }
            
            setupPasswordToggle(passwordToggle, passwordInput);
            setupPasswordToggle(confirmPasswordToggle, confirmPasswordInput);
            
            // Real-time validation
            const usernameInput = document.getElementById('username');
            const uepIdInput = document.getElementById('uep_id');
            const emailInput = document.getElementById('email');
            
            // UEP ID validation - INT ONLY
            uepIdInput.addEventListener('input', function() {
                // Ensure it's a valid integer
                let value = this.value.replace(/[^0-9]/g, '');
                this.value = value;
                
                const numValue = parseInt(value) || 0;
                const isValid = numValue >= 10000 && numValue <= 999999999 && value.length >= 5;
                
                if (value.length > 0) {
                    if (isValid) {
                        this.classList.remove('is-invalid');
                        this.classList.add('is-valid');
                    } else {
                        this.classList.add('is-invalid');
                        this.classList.remove('is-valid');
                    }
                } else {
                    this.classList.remove('is-invalid', 'is-valid');
                }
            });
            
            usernameInput.addEventListener('input', function() {
                if (this.value.length < 3) {
                    this.classList.add('is-invalid');
                    this.classList.remove('is-valid');
                } else {
                    this.classList.remove('is-invalid');
                    this.classList.add('is-valid');
                }
            });
            
            // Email validation
            emailInput.addEventListener('input', function() {
                const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                if (this.value.length > 0) {
                    if (emailRegex.test(this.value)) {
                        this.classList.remove('is-invalid');
                        this.classList.add('is-valid');
                    } else {
                        this.classList.add('is-invalid');
                        this.classList.remove('is-valid');
                    }
                } else {
                    this.classList.remove('is-invalid', 'is-valid');
                }
            });
            
            // Password match validation
            confirmPasswordInput.addEventListener('input', function() {
                if (passwordInput.value !== this.value && this.value.length > 0) {
                    this.classList.add('is-invalid');
                    this.classList.remove('is-valid');
                } else if (this.value.length > 0) {
                    this.classList.remove('is-invalid');
                    this.classList.add('is-valid');
                }
            });
            
            passwordInput.addEventListener('input', function() {
                if (confirmPasswordInput.value.length > 0) {
                    if (passwordInput.value !== confirmPasswordInput.value) {
                        confirmPasswordInput.classList.add('is-invalid');
                        confirmPasswordInput.classList.remove('is-valid');
                    } else {
                        confirmPasswordInput.classList.remove('is-invalid');
                        confirmPasswordInput.classList.add('is-valid');
                    }
                }
                
                // Validate password length
                if (this.value.length < 6 && this.value.length > 0) {
                    this.classList.add('is-invalid');
                    this.classList.remove('is-valid');
                } else if (this.value.length >= 6) {
                    this.classList.remove('is-invalid');
                    this.classList.add('is-valid');
                } else {
                    this.classList.remove('is-invalid', 'is-valid');
                }
            });
            
            // Form submission validation
            document.getElementById('registrationForm').addEventListener('submit', function(e) {
                let valid = true;
                const inputs = [usernameInput, emailInput, uepIdInput, passwordInput, confirmPasswordInput];
                
                // Check each required field
                inputs.forEach(input => {
                    if (input.value.trim() === '') {
                        valid = false;
                        input.classList.add('is-invalid');
                        input.classList.remove('is-valid');
                    } else if (input.classList.contains('is-invalid')) {
                        valid = false;
                    }
                });
                
                // Special checks
                if (usernameInput.value.length < 3) {
                    valid = false;
                    usernameInput.classList.add('is-invalid');
                }
                
                const uepIdValue = parseInt(uepIdInput.value) || 0;
                if (uepIdValue < 10000 || uepIdValue > 999999999) {
                    valid = false;
                    uepIdInput.classList.add('is-invalid');
                }
                
                if (passwordInput.value.length < 6) {
                    valid = false;
                    passwordInput.classList.add('is-invalid');
                }
                
                if (passwordInput.value !== confirmPasswordInput.value) {
                    valid = false;
                    confirmPasswordInput.classList.add('is-invalid');
                }
                
                if (!valid) {
                    e.preventDefault();
                    // Scroll to first error
                    const firstError = document.querySelector('.is-invalid');
                    if (firstError) {
                        firstError.scrollIntoView({ behavior: 'smooth', block: 'center' });
                        firstError.focus();
                    }
                    
                    // Show error message
                    if (!document.querySelector('.alert-danger')) {
                        const errorDiv = document.createElement('div');
                        errorDiv.className = 'alert alert-danger';
                        errorDiv.innerHTML = `
                            <div class="d-flex align-items-center">
                                <i class="fas fa-exclamation-triangle fa-2x me-3"></i>
                                <div>
                                    <h6 class="mb-1">Form Validation Error</h6>
                                    <p class="mb-1">Please fix the errors in the form before submitting.</p>
                                </div>
                            </div>
                        `;
                        document.querySelector('.card-body').insertBefore(errorDiv, document.querySelector('form'));
                    }
                }
            });
            
            // Clear error alerts when user starts typing
            const formInputs = document.querySelectorAll('input');
            formInputs.forEach(input => {
                input.addEventListener('input', function() {
                    const errorAlert = document.querySelector('.alert-danger');
                    if (errorAlert && !errorAlert.classList.contains('permanent')) {
                        errorAlert.remove();
                    }
                });
            });
            
            // Prevent non-numeric input in UEP ID field
            uepIdInput.addEventListener('keypress', function(e) {
                const charCode = e.which ? e.which : e.keyCode;
                if (charCode < 48 || charCode > 57) {
                    e.preventDefault();
                    return false;
                }
                return true;
            });
            
            // Prevent paste of non-numeric content
            uepIdInput.addEventListener('paste', function(e) {
                const pastedData = e.clipboardData.getData('text');
                if (!/^\d+$/.test(pastedData)) {
                    e.preventDefault();
                }
            });
        });
    </script>
</body>
</html>