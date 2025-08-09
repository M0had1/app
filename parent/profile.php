<?php
session_start();

// Check if parent is logged in
if (!isset($_SESSION['parent_email'])) {
    header('Location: login.php');
    exit;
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

// Get parent's information
$stmt = $pdo->prepare("SELECT DISTINCT parent_name, parent_email, parent_phone FROM children WHERE parent_email = ? AND status = 'active' LIMIT 1");
$stmt->execute([$_SESSION['parent_email']]);
$parentInfo = $stmt->fetch();

// Get parent's children
$stmt = $pdo->prepare("SELECT * FROM children WHERE parent_email = ? AND status = 'active' ORDER BY first_name");
$stmt->execute([$_SESSION['parent_email']]);
$children = $stmt->fetchAll();

// Handle form submission for profile update
$successMessage = '';
$errorMessage = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $newName = $_POST['parent_name'] ?? '';
    $newPhone = $_POST['parent_phone'] ?? '';
    $newEmail = $_POST['parent_email'] ?? '';
    
    if (!empty($newName) && !empty($newPhone) && !empty($newEmail)) {
        try {
            // Update parent information for all children
            $stmt = $pdo->prepare("UPDATE children SET parent_name = ?, parent_phone = ?, parent_email = ? WHERE parent_email = ?");
            $stmt->execute([$newName, $newPhone, $newEmail, $_SESSION['parent_email']]);
            
            // Update session
            $_SESSION['parent_name'] = $newName;
            $_SESSION['parent_email'] = $newEmail;
            $_SESSION['parent_phone'] = $newPhone;
            
            $successMessage = 'Profile updated successfully!';
            
            // Refresh parent info
            $stmt = $pdo->prepare("SELECT DISTINCT parent_name, parent_email, parent_phone FROM children WHERE parent_email = ? AND status = 'active' LIMIT 1");
            $stmt->execute([$_SESSION['parent_email']]);
            $parentInfo = $stmt->fetch();
            
        } catch(PDOException $e) {
            $errorMessage = 'Error updating profile: ' . $e->getMessage();
        }
    } else {
        $errorMessage = 'Please fill in all fields';
    }
}

// Calculate statistics
$totalChildren = count($children);
$totalEnrollmentDays = 0;
$averageAge = 0;

if ($totalChildren > 0) {
    foreach ($children as $child) {
        $enrollmentDate = new DateTime($child['enrollment_date']);
        $now = new DateTime();
        $totalEnrollmentDays += $now->diff($enrollmentDate)->days;
        
        $dob = new DateTime($child['date_of_birth']);
        $age = $now->diff($dob);
        $averageAge += $age->y + ($age->m / 12);
    }
    $averageAge = round($averageAge / $totalChildren, 1);
    $averageEnrollmentDays = round($totalEnrollmentDays / $totalChildren);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile - Parent Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #f8fafc 0%, #e0e7ff 100%);
            font-family: 'Segoe UI', 'Roboto', Arial, sans-serif;
            color: #222;
        }
        .sidebar {
            min-height: 100vh;
            background: linear-gradient(135deg, #2c3e50 60%, #667eea 100%);
            box-shadow: 2px 0 16px rgba(44,62,80,0.08);
        }
        .sidebar .nav-link {
            color: #ecf0f1;
            padding: 15px 20px;
            border-radius: 12px;
            margin-bottom: 4px;
            font-weight: 500;
            transition: background 0.2s, color 0.2s;
        }
        .sidebar .nav-link:hover {
            background: #34495e;
            color: #fff;
        }
        .sidebar .nav-link.active {
            background: linear-gradient(90deg, #667eea 60%, #764ba2 100%);
            color: #fff;
        }
        .main-content {
            background: #f8f9fa;
            min-height: 100vh;
            border-radius: 24px;
            box-shadow: 0 4px 24px rgba(102,126,234,0.08);
            animation: fadeInUp 1s;
        }
        .profile-card {
            background: #fff;
            border-radius: 18px;
            box-shadow: 0 2px 10px rgba(102,126,234,0.08);
            transition: transform 0.3s cubic-bezier(.4,2,.6,1), box-shadow 0.3s;
            animation: fadeInUp 1.1s;
        }
        .profile-card:hover {
            transform: translateY(-6px) scale(1.02);
            box-shadow: 0 8px 32px rgba(102,126,234,0.18);
        }
        .alert {
            border-radius: 10px;
            border: none;
            font-size: 1.1rem;
        }
        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(40px); }
            to { opacity: 1; transform: translateY(0); }
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-3 col-lg-2 px-0">
                <div class="sidebar">
                    <div class="p-3 text-center">
                        <i class="fas fa-users text-primary" style="font-size: 2rem;"></i>
                        <h5 class="text-white mt-2">Parent Portal</h5>
                        <small class="text-muted">Little Stars</small>
                    </div>
                    <nav class="nav flex-column">
                        <a class="nav-link" href="dashboard.php">
                            <i class="fas fa-tachometer-alt me-2"></i> Dashboard
                        </a>
                        <a class="nav-link" href="children.php">
                            <i class="fas fa-child me-2"></i> My Children
                        </a>
                        <a class="nav-link" href="schedules.php">
                            <i class="fas fa-calendar me-2"></i> Schedules
                        </a>
                        <a class="nav-link" href="attendance.php">
                            <i class="fas fa-check-circle me-2"></i> Attendance
                        </a>
                        <a class="nav-link" href="payments.php">
                            <i class="fas fa-credit-card me-2"></i> Payments
                        </a>
                        <a class="nav-link" href="messages.php">
                            <i class="fas fa-envelope me-2"></i> Messages
                        </a>
                        <a class="nav-link" href="documents.php">
                            <i class="fas fa-file-alt me-2"></i> Documents
                        </a>
                        <a class="nav-link active" href="profile.php">
                            <i class="fas fa-user me-2"></i> Profile
                        </a>
                        <hr class="text-muted">
                        <a class="nav-link" href="logout.php">
                            <i class="fas fa-sign-out-alt me-2"></i> Logout
                        </a>
                    </nav>
                </div>
            </div>

            <!-- Main Content -->
            <div class="col-md-9 col-lg-10">
                <div class="main-content p-4">
                    <!-- Header -->
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <div>
                            <h2>My Profile</h2>
                            <p class="text-muted">Manage your account information</p>
                        </div>
                        <div class="text-end">
                            <small class="text-muted">Member since <?php echo date('F Y'); ?></small>
                        </div>
                    </div>

                    <?php if ($successMessage): ?>
                        <div class="alert alert-success"><?php echo htmlspecialchars($successMessage); ?></div>
                    <?php endif; ?>

                    <?php if ($errorMessage): ?>
                        <div class="alert alert-danger"><?php echo htmlspecialchars($errorMessage); ?></div>
                    <?php endif; ?>

                    <div class="row">
                        <!-- Profile Information -->
                        <div class="col-lg-8 mb-4">
                            <div class="profile-card p-4">
                                <div class="text-center mb-4">
                                    <div class="profile-avatar mb-3">
                                        <?php echo strtoupper(substr($parentInfo['parent_name'], 0, 1)); ?>
                                    </div>
                                    <h4><?php echo htmlspecialchars($parentInfo['parent_name']); ?></h4>
                                    <p class="text-muted">Parent Account</p>
                                </div>

                                <form method="POST">
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Full Name</label>
                                            <input type="text" class="form-control" name="parent_name" 
                                                   value="<?php echo htmlspecialchars($parentInfo['parent_name']); ?>" required>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Phone Number</label>
                                            <input type="tel" class="form-control" name="parent_phone" 
                                                   value="<?php echo htmlspecialchars($parentInfo['parent_phone']); ?>" required>
                                        </div>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Email Address</label>
                                        <input type="email" class="form-control" name="parent_email" 
                                               value="<?php echo htmlspecialchars($parentInfo['parent_email']); ?>" required>
                                    </div>
                                    <div class="d-grid">
                                        <button type="submit" class="btn btn-primary">
                                            <i class="fas fa-save me-2"></i>Update Profile
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>

                        <!-- Statistics -->
                        <div class="col-lg-4 mb-4">
                            <div class="row">
                                <div class="col-12 mb-3">
                                    <div class="stat-card p-3 text-center">
                                        <i class="fas fa-child text-primary" style="font-size: 2rem;"></i>
                                        <h4 class="mt-2"><?php echo $totalChildren; ?></h4>
                                        <p class="text-muted mb-0">Enrolled Children</p>
                                    </div>
                                </div>
                                <div class="col-12 mb-3">
                                    <div class="stat-card p-3 text-center">
                                        <i class="fas fa-calendar-check text-success" style="font-size: 2rem;"></i>
                                        <h4 class="mt-2"><?php echo $averageEnrollmentDays ?? 0; ?></h4>
                                        <p class="text-muted mb-0">Avg. Enrollment Days</p>
                                    </div>
                                </div>
                                <div class="col-12 mb-3">
                                    <div class="stat-card p-3 text-center">
                                        <i class="fas fa-birthday-cake text-warning" style="font-size: 2rem;"></i>
                                        <h4 class="mt-2"><?php echo $averageAge ?? 0; ?></h4>
                                        <p class="text-muted mb-0">Avg. Child Age</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- My Children -->
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">
                                <i class="fas fa-child me-2"></i>
                                My Children (<?php echo $totalChildren; ?>)
                            </h5>
                        </div>
                        <div class="card-body">
                            <?php if (empty($children)): ?>
                                <p class="text-muted text-center">No children found</p>
                            <?php else: ?>
                                <div class="row">
                                    <?php foreach ($children as $child): ?>
                                        <div class="col-md-6 col-lg-4 mb-3">
                                            <div class="d-flex align-items-center p-3 border rounded">
                                                <div class="child-avatar me-3">
                                                    <?php echo strtoupper(substr($child['first_name'], 0, 1)); ?>
                                                </div>
                                                <div class="flex-grow-1">
                                                    <h6 class="mb-1"><?php echo htmlspecialchars($child['first_name'] . ' ' . $child['last_name']); ?></h6>
                                                    <p class="mb-1 text-muted">
                                                        <?php 
                                                        $dob = new DateTime($child['date_of_birth']);
                                                        $now = new DateTime();
                                                        $age = $now->diff($dob);
                                                        echo $age->y . ' years, ' . $age->m . ' months';
                                                        ?>
                                                    </p>
                                                    <span class="badge bg-info"><?php echo ucfirst($child['program_type']); ?></span>
                                                </div>
                                                <div class="flex-shrink-0">
                                                    <a href="children.php?child=<?php echo $child['id']; ?>" class="btn btn-sm btn-outline-primary">View</a>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Account Actions -->
                    <div class="card mt-4">
                        <div class="card-header">
                            <h5 class="mb-0">Account Actions</h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-3 mb-2">
                                    <button class="btn btn-outline-primary w-100" onclick="changePassword()">
                                        <i class="fas fa-key me-2"></i>Change Password
                                    </button>
                                </div>
                                <div class="col-md-3 mb-2">
                                    <button class="btn btn-outline-success w-100" onclick="downloadData()">
                                        <i class="fas fa-download me-2"></i>Download Data
                                    </button>
                                </div>
                                <div class="col-md-3 mb-2">
                                    <button class="btn btn-outline-info w-100" onclick="contactSupport()">
                                        <i class="fas fa-headset me-2"></i>Contact Support
                                    </button>
                                </div>
                                <div class="col-md-3 mb-2">
                                    <button class="btn btn-outline-danger w-100" onclick="deactivateAccount()">
                                        <i class="fas fa-user-times me-2"></i>Deactivate Account
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Recent Activity -->
                    <div class="card mt-4">
                        <div class="card-header">
                            <h5 class="mb-0">Recent Activity</h5>
                        </div>
                        <div class="card-body">
                            <div class="timeline">
                                <div class="d-flex align-items-center mb-3">
                                    <div class="flex-shrink-0">
                                        <i class="fas fa-user-edit text-primary"></i>
                                    </div>
                                    <div class="flex-grow-1 ms-3">
                                        <p class="mb-1">Profile information updated</p>
                                        <small class="text-muted"><?php echo date('M j, Y g:i A'); ?></small>
                                    </div>
                                </div>
                                <div class="d-flex align-items-center mb-3">
                                    <div class="flex-shrink-0">
                                        <i class="fas fa-sign-in-alt text-success"></i>
                                    </div>
                                    <div class="flex-grow-1 ms-3">
                                        <p class="mb-1">Logged into parent portal</p>
                                        <small class="text-muted"><?php echo date('M j, Y g:i A', strtotime('-1 hour')); ?></small>
                                    </div>
                                </div>
                                <div class="d-flex align-items-center mb-3">
                                    <div class="flex-shrink-0">
                                        <i class="fas fa-envelope text-info"></i>
                                    </div>
                                    <div class="flex-grow-1 ms-3">
                                        <p class="mb-1">Sent message to daycare staff</p>
                                        <small class="text-muted"><?php echo date('M j, Y g:i A', strtotime('-2 hours')); ?></small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function changePassword() {
            alert('Password change feature would open here...');
        }

        function downloadData() {
            alert('Data download feature would open here...');
        }

        function contactSupport() {
            alert('Contact support feature would open here...');
        }

        function deactivateAccount() {
            if (confirm('Are you sure you want to deactivate your account? This action cannot be undone.')) {
                alert('Account deactivation feature would open here...');
            }
        }
    </script>
</body>
</html> 