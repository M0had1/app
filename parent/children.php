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

// Get specific child if requested
$selectedChild = null;
if (isset($_GET['child'])) {
    $stmt = $pdo->prepare("SELECT * FROM children WHERE id = ? AND parent_email = ? AND status = 'active'");
    $stmt->execute([$_GET['child'], $_SESSION['parent_email']]);
    $selectedChild = $stmt->fetch();
}

// Get all parent's children
$stmt = $pdo->prepare("SELECT * FROM children WHERE parent_email = ? AND status = 'active' ORDER BY first_name");
$stmt->execute([$_SESSION['parent_email']]);
$children = $stmt->fetchAll();

// Get schedules for selected child
$childSchedules = [];
if ($selectedChild) {
    $stmt = $pdo->prepare("
        SELECT * FROM schedules 
        WHERE child_id = ? 
        ORDER BY FIELD(day_of_week, 'monday', 'tuesday', 'wednesday', 'thursday', 'friday')
    ");
    $stmt->execute([$selectedChild['id']]);
    $childSchedules = $stmt->fetchAll();
}

$days = ['monday' => 'Monday', 'tuesday' => 'Tuesday', 'wednesday' => 'Wednesday', 'thursday' => 'Thursday', 'friday' => 'Friday'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Children - Parent Portal</title>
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
        .child-card {
            background: #fff;
            border-radius: 18px;
            box-shadow: 0 2px 10px rgba(102,126,234,0.08);
            transition: transform 0.3s cubic-bezier(.4,2,.6,1), box-shadow 0.3s;
            animation: fadeInUp 1.1s;
        }
        .child-card:hover {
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
                        <a class="nav-link active" href="children.php">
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
                        <a class="nav-link" href="profile.php">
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
                        <h2>My Children</h2>
                        <div>
                            <span class="badge bg-primary fs-6"><?php echo count($children); ?> Children</span>
                        </div>
                    </div>

                    <?php if (empty($children)): ?>
                        <div class="text-center py-5">
                            <i class="fas fa-child text-muted" style="font-size: 4rem;"></i>
                            <h4 class="mt-3 text-muted">No Children Found</h4>
                            <p class="text-muted">Please contact the daycare office to enroll your child.</p>
                        </div>
                    <?php else: ?>
                        <!-- Children List -->
                        <div class="row mb-4">
                            <?php foreach ($children as $child): ?>
                                <div class="col-lg-4 col-md-6 mb-4">
                                    <div class="child-card p-4">
                                        <div class="text-center mb-3">
                                            <i class="fas fa-child text-primary" style="font-size: 3rem;"></i>
                                        </div>
                                        <h5 class="text-center mb-3"><?php echo htmlspecialchars($child['first_name'] . ' ' . $child['last_name']); ?></h5>
                                        
                                        <div class="mb-3">
                                            <strong>Age:</strong> 
                                            <?php 
                                            $dob = new DateTime($child['date_of_birth']);
                                            $now = new DateTime();
                                            $age = $now->diff($dob);
                                            echo $age->y . ' years, ' . $age->m . ' months';
                                            ?>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <strong>Program:</strong> 
                                            <span class="badge bg-info"><?php echo ucfirst($child['program_type']); ?></span>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <strong>Enrolled:</strong> 
                                            <?php echo date('M j, Y', strtotime($child['enrollment_date'])); ?>
                                        </div>
                                        
                                        <div class="d-grid">
                                            <a href="?child=<?php echo $child['id']; ?>" class="btn btn-primary">
                                                <i class="fas fa-eye me-2"></i>View Details
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <!-- Child Details -->
                        <?php if ($selectedChild): ?>
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="mb-0">
                                        <i class="fas fa-child me-2"></i>
                                        <?php echo htmlspecialchars($selectedChild['first_name'] . ' ' . $selectedChild['last_name']); ?> - Details
                                    </h5>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <h6>Child Information</h6>
                                            <table class="table table-borderless">
                                                <tr>
                                                    <td><strong>Full Name:</strong></td>
                                                    <td><?php echo htmlspecialchars($selectedChild['first_name'] . ' ' . $selectedChild['last_name']); ?></td>
                                                </tr>
                                                <tr>
                                                    <td><strong>Date of Birth:</strong></td>
                                                    <td><?php echo date('F j, Y', strtotime($selectedChild['date_of_birth'])); ?></td>
                                                </tr>
                                                <tr>
                                                    <td><strong>Age:</strong></td>
                                                    <td>
                                                        <?php 
                                                        $dob = new DateTime($selectedChild['date_of_birth']);
                                                        $now = new DateTime();
                                                        $age = $now->diff($dob);
                                                        echo $age->y . ' years, ' . $age->m . ' months';
                                                        ?>
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <td><strong>Program Type:</strong></td>
                                                    <td><span class="badge bg-info"><?php echo ucfirst($selectedChild['program_type']); ?></span></td>
                                                </tr>
                                                <tr>
                                                    <td><strong>Enrollment Date:</strong></td>
                                                    <td><?php echo date('F j, Y', strtotime($selectedChild['enrollment_date'])); ?></td>
                                                </tr>
                                            </table>
                                        </div>
                                        <div class="col-md-6">
                                            <h6>Parent Information</h6>
                                            <table class="table table-borderless">
                                                <tr>
                                                    <td><strong>Parent Name:</strong></td>
                                                    <td><?php echo htmlspecialchars($selectedChild['parent_name']); ?></td>
                                                </tr>
                                                <tr>
                                                    <td><strong>Phone:</strong></td>
                                                    <td><a href="tel:<?php echo $selectedChild['parent_phone']; ?>"><?php echo htmlspecialchars($selectedChild['parent_phone']); ?></a></td>
                                                </tr>
                                                <tr>
                                                    <td><strong>Email:</strong></td>
                                                    <td><a href="mailto:<?php echo $selectedChild['parent_email']; ?>"><?php echo htmlspecialchars($selectedChild['parent_email']); ?></a></td>
                                                </tr>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Child's Schedule -->
                            <div class="card mt-4">
                                <div class="card-header">
                                    <h5 class="mb-0">
                                        <i class="fas fa-calendar me-2"></i>
                                        <?php echo htmlspecialchars($selectedChild['first_name']); ?>'s Weekly Schedule
                                    </h5>
                                </div>
                                <div class="card-body">
                                    <?php if (empty($childSchedules)): ?>
                                        <p class="text-muted text-center">No schedule found for this child</p>
                                    <?php else: ?>
                                        <div class="row">
                                            <?php foreach ($days as $dayKey => $dayName): ?>
                                                <div class="col-md-6 col-lg-4 mb-3">
                                                    <div class="schedule-day">
                                                        <h6 class="text-primary"><?php echo $dayName; ?></h6>
                                                        <?php 
                                                        $daySchedules = array_filter($childSchedules, function($s) use ($dayKey) {
                                                            return $s['day_of_week'] === $dayKey;
                                                        });
                                                        ?>
                                                        <?php if (empty($daySchedules)): ?>
                                                            <p class="text-muted small mb-0">No schedule</p>
                                                        <?php else: ?>
                                                            <?php foreach ($daySchedules as $schedule): ?>
                                                                <div class="d-flex justify-content-between align-items-center">
                                                                    <div>
                                                                        <small class="text-muted">
                                                                            <?php echo date('g:i A', strtotime($schedule['start_time'])); ?> - 
                                                                            <?php echo date('g:i A', strtotime($schedule['end_time'])); ?>
                                                                        </small>
                                                                    </div>
                                                                    <span class="badge bg-success">Active</span>
                                                                </div>
                                                            <?php endforeach; ?>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <!-- Quick Actions -->
                            <div class="card mt-4">
                                <div class="card-header">
                                    <h5 class="mb-0">Quick Actions</h5>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-md-3 mb-2">
                                            <a href="messages.php?child=<?php echo $selectedChild['id']; ?>" class="btn btn-primary w-100">
                                                <i class="fas fa-envelope me-2"></i>Message Staff
                                            </a>
                                        </div>
                                        <div class="col-md-3 mb-2">
                                            <a href="attendance.php?child=<?php echo $selectedChild['id']; ?>" class="btn btn-success w-100">
                                                <i class="fas fa-check-circle me-2"></i>View Attendance
                                            </a>
                                        </div>
                                        <div class="col-md-3 mb-2">
                                            <a href="documents.php?child=<?php echo $selectedChild['id']; ?>" class="btn btn-info w-100">
                                                <i class="fas fa-file-alt me-2"></i>View Documents
                                            </a>
                                        </div>
                                        <div class="col-md-3 mb-2">
                                            <a href="payments.php?child=<?php echo $selectedChild['id']; ?>" class="btn btn-warning w-100">
                                                <i class="fas fa-credit-card me-2"></i>View Payments
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 