<?php
session_start();

// Check if staff is logged in
if (!isset($_SESSION['staff_id'])) {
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

// Get staff information
$stmt = $pdo->prepare("SELECT * FROM staff WHERE id = ?");
$stmt->execute([$_SESSION['staff_id']]);
$staffInfo = $stmt->fetch();

// Generate sample profile data
function generateProfileData($staffId) {
    return [
        'personal_info' => [
            'first_name' => 'Maria',
            'last_name' => 'Johnson',
            'email' => 'maria@littlestarsdaycare.com',
            'phone' => '(555) 123-4568',
            'position' => 'Lead Teacher',
            'hire_date' => '2021-03-01',
            'address' => '123 Main Street, City, State 12345',
            'emergency_contact' => 'John Johnson (555) 987-6543'
        ],
        'work_info' => [
            'employee_id' => 'STF-2021-001',
            'department' => 'Education',
            'supervisor' => 'Sarah Mitchell',
            'work_schedule' => 'Monday-Friday, 7:30 AM - 5:30 PM',
            'break_time' => '30 minutes lunch, 15 minutes morning break',
            'overtime_hours' => '2.5 hours this month'
        ],
        'certifications' => [
            ['name' => 'Early Childhood Education Certificate', 'expiry' => '2025-06-15', 'status' => 'Active'],
            ['name' => 'First Aid & CPR', 'expiry' => '2024-12-31', 'status' => 'Active'],
            ['name' => 'Child Development Associate', 'expiry' => '2026-03-20', 'status' => 'Active']
        ],
        'training_history' => [
            ['course' => 'Behavior Management', 'date' => '2024-11-15', 'hours' => 4, 'status' => 'Completed'],
            ['course' => 'Safety Protocols', 'date' => '2024-10-20', 'hours' => 3, 'status' => 'Completed'],
            ['course' => 'Curriculum Development', 'date' => '2024-09-10', 'hours' => 6, 'status' => 'Completed']
        ],
        'performance' => [
            'rating' => 4.8,
            'reviews' => 12,
            'attendance_rate' => 98.5,
            'children_assigned' => 8,
            'activities_conducted' => 45
        ]
    ];
}

$profileData = generateProfileData($_SESSION['staff_id']);

// Handle form submissions
$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_personal'])) {
        // In a real app, this would update the database
        $message = 'Personal information updated successfully!';
        $messageType = 'success';
    } elseif (isset($_POST['change_password'])) {
        $currentPassword = $_POST['current_password'] ?? '';
        $newPassword = $_POST['new_password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';
        
        if ($newPassword === $confirmPassword) {
            // In a real app, this would update the password
            $message = 'Password changed successfully!';
            $messageType = 'success';
        } else {
            $message = 'New passwords do not match!';
            $messageType = 'danger';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile - Staff Portal</title>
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
                        <i class="fas fa-user-tie text-primary" style="font-size: 2rem;"></i>
                        <h5 class="text-white mt-2">Staff Portal</h5>
                        <small class="text-muted">Little Stars</small>
                    </div>
                    <nav class="nav flex-column">
                        <a class="nav-link" href="dashboard.php">
                            <i class="fas fa-tachometer-alt me-2"></i> Dashboard
                        </a>
                        <a class="nav-link" href="children.php">
                            <i class="fas fa-child me-2"></i> My Children
                        </a>
                        <a class="nav-link" href="attendance.php">
                            <i class="fas fa-check-circle me-2"></i> Attendance
                        </a>
                        <a class="nav-link" href="activities.php">
                            <i class="fas fa-palette me-2"></i> Activities
                        </a>
                        <a class="nav-link" href="reports.php">
                            <i class="fas fa-chart-bar me-2"></i> Reports
                        </a>
                        <a class="nav-link" href="messages.php">
                            <i class="fas fa-envelope me-2"></i> Messages
                        </a>
                        <a class="nav-link" href="schedule.php">
                            <i class="fas fa-calendar me-2"></i> My Schedule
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
                            <p class="text-muted">Manage your personal information and account settings</p>
                        </div>
                        <div class="text-end">
                            <small class="text-muted">Last updated: <?php echo date('M j, Y'); ?></small>
                        </div>
                    </div>

                    <?php if ($message): ?>
                        <div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show" role="alert">
                            <?php echo $message; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <!-- Profile Overview -->
                    <div class="row mb-4">
                        <div class="col-lg-4 mb-4">
                            <div class="profile-card p-4 text-center">
                                <div class="profile-avatar">
                                    <?php echo strtoupper(substr($profileData['personal_info']['first_name'], 0, 1)); ?>
                                </div>
                                <h4><?php echo htmlspecialchars($profileData['personal_info']['first_name'] . ' ' . $profileData['personal_info']['last_name']); ?></h4>
                                <p class="text-muted"><?php echo htmlspecialchars($profileData['personal_info']['position']); ?></p>
                                <div class="rating-stars mb-2">
                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                        <i class="fas fa-star<?php echo $i <= $profileData['performance']['rating'] ? '' : '-o'; ?>"></i>
                                    <?php endfor; ?>
                                    <span class="ms-2 text-muted">(<?php echo $profileData['performance']['rating']; ?>)</span>
                                </div>
                                <p class="text-muted"><?php echo $profileData['performance']['reviews']; ?> reviews</p>
                            </div>
                        </div>
                        <div class="col-lg-8">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <div class="profile-card p-3 text-center">
                                        <i class="fas fa-calendar-check text-success" style="font-size: 2rem;"></i>
                                        <h4 class="mt-2"><?php echo $profileData['performance']['attendance_rate']; ?>%</h4>
                                        <p class="text-muted mb-0">Attendance Rate</p>
                                    </div>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <div class="profile-card p-3 text-center">
                                        <i class="fas fa-child text-primary" style="font-size: 2rem;"></i>
                                        <h4 class="mt-2"><?php echo $profileData['performance']['children_assigned']; ?></h4>
                                        <p class="text-muted mb-0">Children Assigned</p>
                                    </div>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <div class="profile-card p-3 text-center">
                                        <i class="fas fa-palette text-warning" style="font-size: 2rem;"></i>
                                        <h4 class="mt-2"><?php echo $profileData['performance']['activities_conducted']; ?></h4>
                                        <p class="text-muted mb-0">Activities Conducted</p>
                                    </div>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <div class="profile-card p-3 text-center">
                                        <i class="fas fa-clock text-info" style="font-size: 2rem;"></i>
                                        <h4 class="mt-2"><?php echo $profileData['work_info']['overtime_hours']; ?></h4>
                                        <p class="text-muted mb-0">Overtime Hours</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <!-- Personal Information -->
                        <div class="col-lg-6 mb-4">
                            <div class="profile-card p-4">
                                <h5 class="mb-3">
                                    <i class="fas fa-user me-2"></i>Personal Information
                                </h5>
                                <form method="POST">
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">First Name</label>
                                            <input type="text" class="form-control" name="first_name" value="<?php echo htmlspecialchars($profileData['personal_info']['first_name']); ?>" required>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Last Name</label>
                                            <input type="text" class="form-control" name="last_name" value="<?php echo htmlspecialchars($profileData['personal_info']['last_name']); ?>" required>
                                        </div>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Email</label>
                                        <input type="email" class="form-control" name="email" value="<?php echo htmlspecialchars($profileData['personal_info']['email']); ?>" required>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Phone</label>
                                        <input type="tel" class="form-control" name="phone" value="<?php echo htmlspecialchars($profileData['personal_info']['phone']); ?>" required>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Address</label>
                                        <textarea class="form-control" name="address" rows="2"><?php echo htmlspecialchars($profileData['personal_info']['address']); ?></textarea>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Emergency Contact</label>
                                        <input type="text" class="form-control" name="emergency_contact" value="<?php echo htmlspecialchars($profileData['personal_info']['emergency_contact']); ?>">
                                    </div>
                                    <button type="submit" name="update_personal" class="btn btn-primary">
                                        <i class="fas fa-save me-2"></i>Update Information
                                    </button>
                                </form>
                            </div>
                        </div>

                        <!-- Work Information -->
                        <div class="col-lg-6 mb-4">
                            <div class="profile-card p-4">
                                <h5 class="mb-3">
                                    <i class="fas fa-briefcase me-2"></i>Work Information
                                </h5>
                                <div class="mb-3">
                                    <strong>Employee ID:</strong> <?php echo $profileData['work_info']['employee_id']; ?>
                                </div>
                                <div class="mb-3">
                                    <strong>Position:</strong> <?php echo htmlspecialchars($profileData['personal_info']['position']); ?>
                                </div>
                                <div class="mb-3">
                                    <strong>Department:</strong> <?php echo $profileData['work_info']['department']; ?>
                                </div>
                                <div class="mb-3">
                                    <strong>Supervisor:</strong> <?php echo $profileData['work_info']['supervisor']; ?>
                                </div>
                                <div class="mb-3">
                                    <strong>Hire Date:</strong> <?php echo date('F j, Y', strtotime($profileData['personal_info']['hire_date'])); ?>
                                </div>
                                <div class="mb-3">
                                    <strong>Work Schedule:</strong> <?php echo $profileData['work_info']['work_schedule']; ?>
                                </div>
                                <div class="mb-3">
                                    <strong>Break Time:</strong> <?php echo $profileData['work_info']['break_time']; ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Certifications -->
                    <div class="profile-card p-4 mb-4">
                        <h5 class="mb-3">
                            <i class="fas fa-certificate me-2"></i>Certifications & Training
                        </h5>
                        <div class="row">
                            <div class="col-md-6">
                                <h6>Active Certifications</h6>
                                <?php foreach ($profileData['certifications'] as $cert): ?>
                                    <div class="d-flex justify-content-between align-items-center mb-2 p-2 border rounded">
                                        <div>
                                            <strong><?php echo htmlspecialchars($cert['name']); ?></strong>
                                            <br>
                                            <small class="text-muted">Expires: <?php echo date('M j, Y', strtotime($cert['expiry'])); ?></small>
                                        </div>
                                        <span class="certification-badge status-<?php echo strtolower($cert['status']); ?>">
                                            <?php echo $cert['status']; ?>
                                        </span>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <div class="col-md-6">
                                <h6>Recent Training</h6>
                                <?php foreach ($profileData['training_history'] as $training): ?>
                                    <div class="d-flex justify-content-between align-items-center mb-2 p-2 border rounded">
                                        <div>
                                            <strong><?php echo htmlspecialchars($training['course']); ?></strong>
                                            <br>
                                            <small class="text-muted"><?php echo date('M j, Y', strtotime($training['date'])); ?> • <?php echo $training['hours']; ?> hours</small>
                                        </div>
                                        <span class="badge bg-success"><?php echo $training['status']; ?></span>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Change Password -->
                    <div class="profile-card p-4">
                        <h5 class="mb-3">
                            <i class="fas fa-lock me-2"></i>Change Password
                        </h5>
                        <form method="POST">
                            <div class="row">
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Current Password</label>
                                    <input type="password" class="form-control" name="current_password" required>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">New Password</label>
                                    <input type="password" class="form-control" name="new_password" required>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Confirm New Password</label>
                                    <input type="password" class="form-control" name="confirm_password" required>
                                </div>
                            </div>
                            <button type="submit" name="change_password" class="btn btn-warning">
                                <i class="fas fa-key me-2"></i>Change Password
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 