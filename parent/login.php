<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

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
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    
    // Debug logging
    error_log("Parent login attempt - Email: $email, Phone: $phone");
    
    if (!empty($email) && !empty($phone)) {
        // Clean phone number (remove any formatting)
        $phone = preg_replace('/\D/', '', $phone);
        
        // Check if parent exists with this email and phone
        $stmt = $pdo->prepare("SELECT DISTINCT parent_email, parent_phone, parent_name FROM children WHERE parent_email = ? AND parent_phone = ? AND status = 'active' LIMIT 1");
        $stmt->execute([$email, $phone]);
        $parent = $stmt->fetch();
        
        // Debug: Log the query result
        error_log("Parent login query result: " . ($parent ? "Found" : "Not found"));
        if ($parent) {
            error_log("Found parent: " . $parent['parent_name']);
        }
        
        if ($parent) {
            // Set session variables
            $_SESSION['parent_email'] = $parent['parent_email'];
            $_SESSION['parent_phone'] = $parent['parent_phone'];
            $_SESSION['parent_name'] = $parent['parent_name'];
            $_SESSION['login_time'] = time();
            $_SESSION['user_type'] = 'parent';
            
            error_log("Parent login successful - Email: {$parent['parent_email']}, Name: {$_SESSION['parent_name']}");
            
            // Redirect to dashboard
            header('Location: dashboard.php');
            exit;
        } else {
            // Try with different phone formats
            $phone_variations = [
                $phone,
                preg_replace('/^0/', '', $phone), // Remove leading 0
                '0' . $phone, // Add leading 0
                preg_replace('/^(\d{3})(\d{3})(\d{4})$/', '$1-$2-$3', $phone), // Add dashes
                preg_replace('/^(\d{3})(\d{3})(\d{4})$/', '($1) $2-$3', $phone), // Add parentheses
            ];
            
            $found_parent = false;
            foreach ($phone_variations as $phone_var) {
                $stmt = $pdo->prepare("SELECT DISTINCT parent_email, parent_phone, parent_name FROM children WHERE parent_email = ? AND parent_phone = ? AND status = 'active' LIMIT 1");
                $stmt->execute([$email, $phone_var]);
                $parent = $stmt->fetch();
                
                if ($parent) {
                    // Set session variables
                    $_SESSION['parent_email'] = $parent['parent_email'];
                    $_SESSION['parent_phone'] = $parent['parent_phone'];
                    $_SESSION['parent_name'] = $parent['parent_name'];
                    $_SESSION['login_time'] = time();
                    $_SESSION['user_type'] = 'parent';
                    
                    error_log("Parent login successful with phone variation - Email: {$parent['parent_email']}, Name: {$_SESSION['parent_name']}");
                    
                    // Redirect to dashboard
                    header('Location: dashboard.php');
                    exit;
                }
            }
            
            // Check if parent exists but children are inactive
            $stmt = $pdo->prepare("SELECT DISTINCT parent_email, parent_phone, parent_name, status FROM children WHERE parent_email = ? AND parent_phone = ?");
            $stmt->execute([$email, $phone]);
            $inactive_parent = $stmt->fetch();
            
            if ($inactive_parent) {
                $error = 'Your children\'s enrollment is currently inactive. Please contact the daycare office to reactivate your account.';
                error_log("Parent found but inactive - Status: " . $inactive_parent['status']);
            } else {
                $error = 'No active children found with these credentials. Please check your email and phone number.';
                error_log("No parent found with credentials - Email: $email, Phone: $phone");
                
                // Additional debug: Check what's in the database
                $stmt = $pdo->query("SELECT COUNT(*) as count FROM children WHERE status = 'active'");
                $active_count = $stmt->fetch()['count'];
                error_log("Total active children in database: $active_count");
                
                $stmt = $pdo->query("SELECT COUNT(*) as count FROM children WHERE parent_email IS NOT NULL AND parent_email != ''");
                $with_email_count = $stmt->fetch()['count'];
                error_log("Children with parent email: $with_email_count");
                
                // Show available test credentials if no data found
                if ($active_count == 0) {
                    $error .= '<br><br><strong>Test Credentials:</strong><br>';
                    $error .= 'Email: emma.parent@example.com, Phone: 555-0101<br>';
                    $error .= 'Email: liam.parent@example.com, Phone: 555-0102<br>';
                    $error .= 'Email: olivia.parent@example.com, Phone: 555-0103';
                }
            }
        }
    } else {
        $error = 'Please enter both email and phone number';
        error_log("Parent login failed - Missing email or phone");
    }
}

// Check if already logged in
if (isset($_SESSION['parent_email'])) {
    header('Location: dashboard.php');
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Parent Portal Login - Little Stars Daycare</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            font-family: 'Poppins', sans-serif;
        }
        .login-card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
            overflow: hidden;
            animation: slideInUp 0.6s ease-out;
        }
        .login-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 40px 30px;
            text-align: center;
        }
        .login-body {
            padding: 40px 30px;
        }
        .form-control {
            border-radius: 10px;
            border: 2px solid #e9ecef;
            padding: 12px 15px;
            transition: all 0.3s ease;
        }
        .form-control:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
        }
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            border-radius: 10px;
            padding: 12px;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }
        .input-group-text {
            background: #f8f9fa;
            border: 2px solid #e9ecef;
            border-right: none;
            border-radius: 10px 0 0 10px;
        }
        .input-group .form-control {
            border-left: none;
            border-radius: 0 10px 10px 0;
        }
        @keyframes slideInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        .help-section {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
            margin-top: 20px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-6 col-lg-4">
                <div class="login-card">
                    <div class="login-header">
                        <i class="fas fa-users" style="font-size: 3rem; margin-bottom: 15px;"></i>
                        <h3 class="mb-2">Parent Portal</h3>
                        <p class="mb-0 opacity-75">Little Stars Daycare</p>
                    </div>
                    <div class="login-body">
                        <?php if ($error): ?>
                            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                <i class="fas fa-exclamation-triangle me-2"></i>
                                <?php echo htmlspecialchars($error); ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>
                        
                        <?php if ($success): ?>
                            <div class="alert alert-success alert-dismissible fade show" role="alert">
                                <i class="fas fa-check-circle me-2"></i>
                                <?php echo htmlspecialchars($success); ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>
                        
                        <form method="POST" id="loginForm">
                            <div class="mb-3">
                                <label for="email" class="form-label fw-semibold">
                                    <i class="fas fa-envelope me-2"></i>Parent Email
                                </label>
                                <div class="input-group">
                                    <span class="input-group-text">
                                        <i class="fas fa-envelope"></i>
                                    </span>
                                    <input type="email" class="form-control" id="email" name="email" 
                                           placeholder="Enter your email address" required>
                                </div>
                            </div>
                            
                            <div class="mb-4">
                                <label for="phone" class="form-label fw-semibold">
                                    <i class="fas fa-phone me-2"></i>Parent Phone
                                </label>
                                <div class="input-group">
                                    <span class="input-group-text">
                                        <i class="fas fa-phone"></i>
                                    </span>
                                    <input type="tel" class="form-control" id="phone" name="phone" 
                                           pattern="[0-9\-\(\)\s]+" maxlength="15"
                                           placeholder="Enter your phone number (e.g., 555-0101)" required>
                                </div>
                                <small class="text-muted">Enter your phone number as registered with the daycare</small>
                            </div>
                            
                            <button type="submit" class="btn btn-primary w-100 mb-3">
                                <i class="fas fa-sign-in-alt me-2"></i>Access Parent Portal
                            </button>
                        </form>
                        
                        <div class="text-center">
                            <a href="../index.php" class="text-decoration-none text-muted">
                                <i class="fas fa-arrow-left me-1"></i> Back to Website
                            </a>
                        </div>
                        
                        <div class="help-section">
                            <h6 class="fw-semibold mb-3">
                                <i class="fas fa-question-circle me-2"></i>Need Help?
                            </h6>
                            <p class="small text-muted mb-2">
                                If you're having trouble accessing your parent portal, please contact the daycare office.
                            </p>
                            <div class="small text-muted">
                                <strong>Contact:</strong><br>
                                • Email: office@littlestars.com<br>
                                • Phone: (555) 123-4567
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Form validation
        document.getElementById('loginForm').addEventListener('submit', function(e) {
            const email = document.getElementById('email').value.trim();
            const phone = document.getElementById('phone').value.trim();
            
            if (!email || !phone) {
                e.preventDefault();
                alert('Please fill in all required fields.');
                return false;
            }
            
            // Basic email validation
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!emailRegex.test(email)) {
                e.preventDefault();
                alert('Please enter a valid email address.');
                return false;
            }
            
            // Basic phone validation
            const phoneRegex = /^[\d\s\-\(\)]+$/;
            if (!phoneRegex.test(phone)) {
                e.preventDefault();
                alert('Please enter a valid phone number.');
                return false;
            }
        });
        
        // Phone number formatting
        document.getElementById('phone').addEventListener('input', function(e) {
            let value = e.target.value.replace(/\D/g, ''); // Remove non-digits
            if (value.length > 0) {
                // Format as XXX-XXXX
                if (value.length <= 3) {
                    value = value;
                } else if (value.length <= 7) {
                    value = value.slice(0, 3) + '-' + value.slice(3);
                } else {
                    value = value.slice(0, 3) + '-' + value.slice(3, 7) + '-' + value.slice(7, 11);
                }
            }
            e.target.value = value;
        });
    </script>
</body>
</html> 