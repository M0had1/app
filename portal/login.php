<?php
session_start();

// Database configuration
$host = 'localhost';
$dbname = 'daycare_db';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'] ?? '';
    $phone = $_POST['phone'] ?? '';
    $login_type = $_POST['login_type'] ?? 'auto'; // auto, staff, or parent
    
    // Debug logging
    error_log("Portal login attempt - Email: $email, Phone: $phone, Type: $login_type");
    
    if (!empty($email) && !empty($phone)) {
        if ($login_type === 'staff') {
            // Check for staff member only
            $stmt = $pdo->prepare("SELECT * FROM staff WHERE email = ? AND phone = ? AND status = 'active'");
            $stmt->execute([$email, $phone]);
            $staff = $stmt->fetch();
            
            if ($staff) {
                error_log("Staff login successful for: " . $staff['first_name'] . " " . $staff['last_name']);
                $_SESSION['staff_id'] = $staff['id'];
                $_SESSION['staff_name'] = $staff['first_name'] . ' ' . $staff['last_name'];
                $_SESSION['staff_email'] = $staff['email'];
                $_SESSION['staff_position'] = $staff['position'];
                
                header('Location: ../staff/dashboard.php');
                exit;
            } else {
                $error = 'No active staff account found with these credentials.';
            }
        } elseif ($login_type === 'parent') {
            // Check for parent only
            $stmt = $pdo->prepare("SELECT DISTINCT parent_email, parent_phone, parent_name FROM children WHERE parent_email = ? AND parent_phone = ? AND status = 'active'");
            $stmt->execute([$email, $phone]);
            $parent = $stmt->fetch();
            
            // Debug output
            error_log("Parent login attempt - Email: $email, Phone: $phone");
            error_log("Parent query result: " . ($parent ? "Found" : "Not found"));
            if ($parent) {
                error_log("Parent found: " . $parent['parent_name']);
            }
            
            // Temporary debug output in browser
            if ($parent) {
                echo "<div style='background: yellow; padding: 10px; margin: 10px;'>";
                echo "DEBUG: Parent found - " . $parent['parent_name'] . "<br>";
                echo "Email: " . $parent['parent_email'] . "<br>";
                echo "Phone: " . $parent['parent_phone'] . "<br>";
                echo "</div>";
            } else {
                echo "<div style='background: red; color: white; padding: 10px; margin: 10px;'>";
                echo "DEBUG: Parent NOT found<br>";
                echo "Email: $email<br>";
                echo "Phone: $phone<br>";
                echo "</div>";
            }
            
            if ($parent) {
                error_log("Parent login successful for: " . $parent['parent_name']);
                $_SESSION['parent_email'] = $parent['parent_email'];
                $_SESSION['parent_phone'] = $parent['parent_phone'];
                $_SESSION['parent_name'] = $parent['parent_name'];
                
                error_log("Redirecting to parent dashboard");
                header('Location: ../parent/dashboard.php');
                exit;
            } else {
                error_log("Parent login failed - no active parent account found");
                $error = 'No active parent account found with these credentials.';
            }
        } else {
            // Auto-detect (original logic)
            // Check for staff member
            $stmt = $pdo->prepare("SELECT * FROM staff WHERE email = ? AND phone = ? AND status = 'active'");
            $stmt->execute([$email, $phone]);
            $staff = $stmt->fetch();
            
            // Check for parent
            $stmt = $pdo->prepare("SELECT DISTINCT parent_email, parent_phone, parent_name FROM children WHERE parent_email = ? AND parent_phone = ? AND status = 'active'");
            $stmt->execute([$email, $phone]);
            $parent = $stmt->fetch();
            
            if ($staff && $parent) {
                // User exists in both systems - store both in session and redirect to selection page
                $_SESSION['staff_id'] = $staff['id'];
                $_SESSION['staff_name'] = $staff['first_name'] . ' ' . $staff['last_name'];
                $_SESSION['staff_email'] = $staff['email'];
                $_SESSION['staff_position'] = $staff['position'];
                
                $_SESSION['parent_email'] = $parent['parent_email'];
                $_SESSION['parent_phone'] = $parent['parent_phone'];
                $_SESSION['parent_name'] = $parent['parent_name'];
                
                // Redirect to portal selection page
                header('Location: select_portal.php');
                exit;
            } elseif ($staff) {
                // Staff only
                error_log("Staff login successful for: " . $staff['first_name'] . " " . $staff['last_name']);
                $_SESSION['staff_id'] = $staff['id'];
                $_SESSION['staff_name'] = $staff['first_name'] . ' ' . $staff['last_name'];
                $_SESSION['staff_email'] = $staff['email'];
                $_SESSION['staff_position'] = $staff['position'];
                
                header('Location: ../staff/dashboard.php');
                exit;
            } elseif ($parent) {
                // Parent only
                error_log("Parent login successful for: " . $parent['parent_name']);
                $_SESSION['parent_email'] = $parent['parent_email'];
                $_SESSION['parent_phone'] = $parent['parent_phone'];
                $_SESSION['parent_name'] = $parent['parent_name'];
                
                header('Location: ../parent/dashboard.php');
                exit;
            } else {
                error_log("No active account found for email: $email, phone: $phone");
                $error = 'No active account found with these credentials. Please contact the daycare office.';
            }
        }
    } else {
        error_log("Missing email or phone in login attempt");
        $error = 'Please enter both email and phone number';
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Portal Login - Little Stars Daycare</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-color: #667eea;
            --secondary-color: #764ba2;
            --accent-color: #f093fb;
            --success-color: #4facfe;
            --warning-color: #f093fb;
            --danger-color: #ff6b6b;
            --light-bg: #f8fafc;
            --dark-bg: #2c3e50;
            --text-primary: #2c3e50;
            --text-secondary: #6c757d;
            --border-radius: 20px;
            --box-shadow: 0 8px 32px rgba(102,126,234,0.15);
            --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 50%, var(--accent-color) 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            position: relative;
            overflow: hidden;
        }

        body::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><defs><pattern id="grain" width="100" height="100" patternUnits="userSpaceOnUse"><circle cx="25" cy="25" r="1" fill="white" opacity="0.1"/><circle cx="75" cy="75" r="1" fill="white" opacity="0.1"/><circle cx="50" cy="10" r="0.5" fill="white" opacity="0.1"/></pattern></defs><rect width="100" height="100" fill="url(%23grain)"/></svg>');
            pointer-events: none;
        }

        .login-container {
            position: relative;
            z-index: 2;
        }

        .login-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            border: 1px solid rgba(255, 255, 255, 0.2);
            overflow: hidden;
            animation: slideInUp 0.8s ease-out;
        }

        .login-header {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            padding: 2rem;
            text-align: center;
            position: relative;
            overflow: hidden;
        }

        .login-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><defs><pattern id="dots" width="20" height="20" patternUnits="userSpaceOnUse"><circle cx="10" cy="10" r="1" fill="white" opacity="0.3"/></pattern></defs><rect width="100" height="100" fill="url(%23dots)"/></svg>');
            pointer-events: none;
        }

        .login-header::after {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: linear-gradient(45deg, transparent, rgba(255,255,255,0.1), transparent);
            animation: shimmer 3s infinite;
        }

        .login-header-content {
            position: relative;
            z-index: 2;
        }

        .portal-icon {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.2);
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1rem;
            font-size: 2rem;
            backdrop-filter: blur(10px);
            animation: pulse 2s infinite;
            transition: var(--transition);
        }

        .portal-icon:hover {
            transform: scale(1.1) rotate(5deg);
        }

        .form-control {
            border-radius: 15px;
            border: 2px solid #e9ecef;
            padding: 12px 20px;
            transition: var(--transition);
            background: rgba(255, 255, 255, 0.9);
            position: relative;
        }

        .form-control:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.2rem rgba(102,126,234,0.25);
            background: white;
            transform: translateY(-2px);
        }

        .input-group {
            position: relative;
            transition: var(--transition);
        }

        .input-group:focus-within {
            transform: scale(1.02);
        }

        .input-group-text {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            border: none;
            color: white;
            border-radius: 15px 0 0 15px;
            transition: var(--transition);
        }

        .input-group:focus-within .input-group-text {
            background: linear-gradient(135deg, var(--secondary-color), var(--primary-color));
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            border: none;
            border-radius: 15px;
            padding: 12px 30px;
            font-weight: 600;
            transition: var(--transition);
            position: relative;
            overflow: hidden;
        }

        .btn-primary::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
            transition: left 0.5s;
        }

        .btn-primary:hover::before {
            left: 100%;
        }

        .btn-primary:hover {
            background: linear-gradient(135deg, var(--secondary-color), var(--primary-color));
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(102,126,234,0.3);
        }

        .btn-primary:active {
            transform: translateY(0);
        }

        .alert {
            border-radius: 15px;
            border: none;
            padding: 1rem 1.5rem;
            font-weight: 500;
            animation: slideInDown 0.5s ease-out;
        }

        .alert-danger {
            background: linear-gradient(135deg, #f8d7da, #f5c6cb);
            color: #721c24;
        }

        .back-link {
            color: rgba(255, 255, 255, 0.8);
            text-decoration: none;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem 1rem;
            border-radius: 25px;
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
        }

        .back-link:hover {
            color: white;
            transform: translateX(-5px);
            background: rgba(255, 255, 255, 0.2);
        }

        .floating-elements {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            pointer-events: none;
            z-index: 1;
        }

        .floating-element {
            position: absolute;
            color: rgba(255, 255, 255, 0.3);
            animation: float 6s ease-in-out infinite;
        }

        .floating-element:nth-child(1) {
            top: 10%;
            left: 10%;
            font-size: 2rem;
            animation-delay: 0s;
        }

        .floating-element:nth-child(2) {
            top: 20%;
            right: 15%;
            font-size: 1.5rem;
            animation-delay: 2s;
        }

        .floating-element:nth-child(3) {
            bottom: 20%;
            left: 15%;
            font-size: 2.5rem;
            animation-delay: 4s;
        }

        .floating-element:nth-child(4) {
            top: 60%;
            right: 10%;
            font-size: 1.8rem;
            animation-delay: 1s;
        }

        .floating-element:nth-child(5) {
            bottom: 10%;
            right: 20%;
            font-size: 1.2rem;
            animation-delay: 3s;
        }

        .floating-element:nth-child(6) {
            top: 40%;
            left: 5%;
            font-size: 1.6rem;
            animation-delay: 5s;
        }

        /* Enhanced Animations */
        @keyframes slideInUp {
            from {
                opacity: 0;
                transform: translateY(50px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes slideInDown {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes float {
            0%, 100% { transform: translateY(0px) rotate(0deg); }
            50% { transform: translateY(-20px) rotate(5deg); }
        }

        @keyframes pulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.05); }
        }

        @keyframes shimmer {
            0% { transform: translateX(-100%) translateY(-100%) rotate(45deg); }
            100% { transform: translateX(100%) translateY(100%) rotate(45deg); }
        }

        /* Loading animation for button */
        .btn-loading {
            position: relative;
            pointer-events: none;
        }

        .btn-loading::after {
            content: '';
            position: absolute;
            width: 20px;
            height: 20px;
            top: 50%;
            left: 50%;
            margin-left: -10px;
            margin-top: -10px;
            border: 2px solid transparent;
            border-top: 2px solid white;
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        /* Feature highlights */
        .feature-highlights {
            display: flex;
            justify-content: space-around;
            margin-top: 2rem;
            padding: 1rem;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 15px;
            backdrop-filter: blur(10px);
        }

        .feature-item {
            text-align: center;
            color: rgba(255, 255, 255, 0.8);
            transition: var(--transition);
        }

        .feature-item:hover {
            color: white;
            transform: translateY(-5px);
        }

        .feature-icon {
            font-size: 1.5rem;
            margin-bottom: 0.5rem;
            display: block;
        }

        .feature-text {
            font-size: 0.8rem;
            font-weight: 500;
        }

        /* Password strength indicator */
        .password-strength {
            height: 4px;
            border-radius: 2px;
            margin-top: 0.5rem;
            transition: var(--transition);
        }

        .strength-weak { background: var(--danger-color); }
        .strength-medium { background: var(--warning-color); }
        .strength-strong { background: var(--success-color); }

        @media (max-width: 768px) {
            .login-card {
                margin: 1rem;
            }
            
            .feature-highlights {
                flex-direction: column;
                gap: 1rem;
            }
        }
    </style>
</head>
<body>
    <!-- Floating background elements -->
    <div class="floating-elements">
        <i class="fas fa-star floating-element"></i>
        <i class="fas fa-heart floating-element"></i>
        <i class="fas fa-sun floating-element"></i>
        <i class="fas fa-cloud floating-element"></i>
        <i class="fas fa-child floating-element"></i>
        <i class="fas fa-graduation-cap floating-element"></i>
    </div>

    <div class="container login-container">
        <div class="row justify-content-center">
            <div class="col-md-6 col-lg-5 col-xl-4">
                <!-- Back to home link -->
                <div class="text-center mb-4">
                    <a href="../index.php" class="back-link">
                        <i class="fas fa-arrow-left"></i>
                        Back to Home
                    </a>
                </div>

                <div class="login-card">
                    <div class="login-header">
                        <div class="login-header-content">
                            <div class="portal-icon">
                                <i class="fas fa-users"></i>
                            </div>
                            <h3 class="mb-2">Welcome Back!</h3>
                            <p class="mb-0 opacity-75">Little Stars Daycare Portal</p>
                        </div>
                    </div>
                    <div class="card-body p-4">
                        <?php if ($error): ?>
                            <div class="alert alert-danger">
                                <i class="fas fa-exclamation-circle me-2"></i>
                                <?php echo htmlspecialchars($error); ?>
                            </div>
                        <?php endif; ?>
                        
                        <form method="POST" id="loginForm">
                            <div class="mb-3">
                                <label for="email" class="form-label fw-semibold">
                                    <i class="fas fa-envelope me-1"></i>Email Address
                                </label>
                                <div class="input-group">
                                    <span class="input-group-text">
                                        <i class="fas fa-envelope"></i>
                                    </span>
                                    <input type="email" class="form-control" id="email" name="email" 
                                           placeholder="Enter your email" required>
                                </div>
                            </div>
                            <div class="mb-4">
                                <label for="phone" class="form-label fw-semibold">
                                    <i class="fas fa-phone me-1"></i>Phone Number
                                </label>
                                <div class="input-group">
                                    <span class="input-group-text">
                                        <i class="fas fa-phone"></i>
                                    </span>
                                    <input type="tel" class="form-control" id="phone" name="phone" 
                                           placeholder="Enter your phone number" required>
                                </div>
                            </div>
                            <div class="mb-4">
                                <label for="login_type" class="form-label fw-semibold">
                                    <i class="fas fa-user-tag me-1"></i>Login As
                                </label>
                                <div class="input-group">
                                    <span class="input-group-text">
                                        <i class="fas fa-user-tag"></i>
                                    </span>
                                    <select class="form-select" id="login_type" name="login_type" required>
                                        <option value="auto">Auto Detect (Recommended)</option>
                                        <option value="staff">Staff Member</option>
                                        <option value="parent">Parent</option>
                                    </select>
                                </div>
                                <small class="text-muted">
                                    <i class="fas fa-info-circle me-1"></i>
                                    Choose "Auto Detect" to let the system determine your role, or select a specific role.
                                </small>
                            </div>
                            <button type="submit" class="btn btn-primary w-100" id="loginBtn">
                                <i class="fas fa-sign-in-alt me-2"></i>
                                <span class="btn-text">Sign In</span>
                            </button>
                        </form>

                        <div class="text-center mt-4">
                            <p class="text-muted mb-0">
                                <small>
                                    <i class="fas fa-info-circle me-1"></i>
                                    This portal serves both parents and staff members
                                </small>
                            </p>
                        </div>

                        <!-- Feature highlights -->
                        <div class="feature-highlights">
                            <div class="feature-item">
                                <i class="fas fa-shield-alt feature-icon"></i>
                                <div class="feature-text">Secure</div>
                            </div>
                            <div class="feature-item">
                                <i class="fas fa-clock feature-icon"></i>
                                <div class="feature-text">24/7 Access</div>
                            </div>
                            <div class="feature-item">
                                <i class="fas fa-mobile-alt feature-icon"></i>
                                <div class="feature-text">Mobile Ready</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Form submission with loading animation
        document.getElementById('loginForm').addEventListener('submit', function(e) {
            const btn = document.getElementById('loginBtn');
            const btnText = btn.querySelector('.btn-text');
            
            // Add loading state
            btn.classList.add('btn-loading');
            btnText.textContent = 'Signing In...';
            
            // Remove loading state after a delay (in case of errors)
            setTimeout(() => {
                btn.classList.remove('btn-loading');
                btnText.textContent = 'Sign In';
            }, 3000);
        });

        // Input focus animations
        document.querySelectorAll('.form-control').forEach(input => {
            input.addEventListener('focus', function() {
                this.parentElement.style.transform = 'scale(1.02)';
            });
            
            input.addEventListener('blur', function() {
                this.parentElement.style.transform = 'scale(1)';
            });
        });

        // Typing animation for placeholders
        const placeholders = [
            'Enter your email address',
            'Enter your phone number'
        ];
        
        let currentPlaceholder = 0;
        setInterval(() => {
            const emailInput = document.getElementById('email');
            const phoneInput = document.getElementById('phone');
            
            if (!emailInput.matches(':focus') && !phoneInput.matches(':focus')) {
                emailInput.placeholder = placeholders[currentPlaceholder];
                currentPlaceholder = (currentPlaceholder + 1) % placeholders.length;
            }
        }, 3000);

        // Parallax effect for floating elements
        document.addEventListener('mousemove', function(e) {
            const floatingElements = document.querySelectorAll('.floating-element');
            const mouseX = e.clientX / window.innerWidth;
            const mouseY = e.clientY / window.innerHeight;
            
            floatingElements.forEach((element, index) => {
                const speed = (index + 1) * 0.5;
                const x = (mouseX - 0.5) * speed;
                const y = (mouseY - 0.5) * speed;
                
                element.style.transform = `translate(${x}px, ${y}px)`;
            });
        });

        // Add some interactive hover effects
        document.querySelectorAll('.feature-item').forEach(item => {
            item.addEventListener('mouseenter', function() {
                this.style.transform = 'translateY(-5px) scale(1.1)';
            });
            
            item.addEventListener('mouseleave', function() {
                this.style.transform = 'translateY(0) scale(1)';
            });
        });
    </script>
</body>
</html> 