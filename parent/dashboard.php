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

// Get parent's children
$stmt = $pdo->prepare("SELECT * FROM children WHERE parent_email = ? AND status = 'active' ORDER BY first_name");
$stmt->execute([$_SESSION['parent_email']]);
$children = $stmt->fetchAll();

// Get today's schedule for all children
$today = strtolower(date('l')); // monday, tuesday, etc.
$stmt = $pdo->prepare("
    SELECT s.*, c.first_name, c.last_name 
    FROM schedules s 
    JOIN children c ON s.child_id = c.id 
    WHERE c.parent_email = ? AND s.day_of_week = ? AND c.status = 'active'
    ORDER BY s.start_time
");
$stmt->execute([$_SESSION['parent_email'], $today]);
$todaySchedules = $stmt->fetchAll();

// Get recent announcements (placeholder for future feature)
$announcements = [
    ['title' => 'Holiday Schedule', 'date' => '2024-12-25', 'message' => 'Daycare will be closed for Christmas Day'],
    ['title' => 'Parent Meeting', 'date' => '2024-12-20', 'message' => 'Monthly parent meeting this Friday at 6 PM'],
    ['title' => 'Winter Activities', 'date' => '2024-12-15', 'message' => 'Winter-themed activities starting next week']
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Parent Dashboard - Little Stars Daycare</title>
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
        .schedule-item {
            border-left: 4px solid #667eea;
            background: #fff;
            margin-bottom: 10px;
            padding: 15px 18px;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(102,126,234,0.07);
            animation: fadeInUp 1.2s;
        }
        .announcement-card {
            background: linear-gradient(120deg, #f8fafc 60%, #e0e7ff 100%);
            border-radius: 18px;
            padding: 24px 20px;
            margin-bottom: 18px;
            box-shadow: 0 2px 12px rgba(44,62,80,0.07);
            animation: fadeInUp 1.3s;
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
                        <a class="nav-link active" href="dashboard.php">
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
                        <div>
                            <h2>Welcome, <?php echo htmlspecialchars($_SESSION['parent_name']); ?>!</h2>
                            <p class="text-muted">Here's what's happening with your children today</p>
                        </div>
                        <div class="text-end">
                            <small class="text-muted"><?php echo date('l, F j, Y'); ?></small>
                        </div>
                    </div>

                    <!-- Quick Stats -->
                    <div class="row mb-4">
                        <div class="col-md-3 mb-3">
                            <div class="child-card p-3">
                                <div class="d-flex align-items-center">
                                    <div class="flex-shrink-0">
                                        <i class="fas fa-child text-primary" style="font-size: 2rem;"></i>
                                    </div>
                                    <div class="flex-grow-1 ms-3">
                                        <h4 class="mb-0"><?php echo count($children); ?></h4>
                                        <small class="text-muted">Enrolled Children</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3 mb-3">
                            <div class="child-card p-3">
                                <div class="d-flex align-items-center">
                                    <div class="flex-shrink-0">
                                        <i class="fas fa-calendar-check text-success" style="font-size: 2rem;"></i>
                                    </div>
                                    <div class="flex-grow-1 ms-3">
                                        <h4 class="mb-0"><?php echo count($todaySchedules); ?></h4>
                                        <small class="text-muted">Today's Sessions</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3 mb-3">
                            <div class="child-card p-3">
                                <div class="d-flex align-items-center">
                                    <div class="flex-shrink-0">
                                        <i class="fas fa-envelope text-warning" style="font-size: 2rem;"></i>
                                    </div>
                                    <div class="flex-grow-1 ms-3">
                                        <h4 class="mb-0">3</h4>
                                        <small class="text-muted">New Messages</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3 mb-3">
                            <div class="child-card p-3">
                                <div class="d-flex align-items-center">
                                    <div class="flex-shrink-0">
                                        <i class="fas fa-file-alt text-info" style="font-size: 2rem;"></i>
                                    </div>
                                    <div class="flex-grow-1 ms-3">
                                        <h4 class="mb-0">2</h4>
                                        <small class="text-muted">New Documents</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <!-- My Children -->
                        <div class="col-lg-6 mb-4">
                            <div class="card">
                                <div class="card-header d-flex justify-content-between align-items-center">
                                    <h5 class="mb-0">My Children</h5>
                                    <a href="children.php" class="btn btn-sm btn-outline-primary">View All</a>
                                </div>
                                <div class="card-body">
                                    <?php if (empty($children)): ?>
                                        <p class="text-muted text-center">No children found</p>
                                    <?php else: ?>
                                        <?php foreach ($children as $child): ?>
                                            <div class="d-flex align-items-center mb-3 p-3 border rounded">
                                                <div class="flex-shrink-0">
                                                    <i class="fas fa-child text-primary" style="font-size: 2rem;"></i>
                                                </div>
                                                <div class="flex-grow-1 ms-3">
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
                                                    <a href="children.php?child=<?php echo $child['id']; ?>" class="btn btn-sm btn-outline-primary">Details</a>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <!-- Today's Schedule -->
                        <div class="col-lg-6 mb-4">
                            <div class="card">
                                <div class="card-header d-flex justify-content-between align-items-center">
                                    <h5 class="mb-0">Today's Schedule</h5>
                                    <a href="schedules.php" class="btn btn-sm btn-outline-primary">View All</a>
                                </div>
                                <div class="card-body">
                                    <?php if (empty($todaySchedules)): ?>
                                        <p class="text-muted text-center">No scheduled sessions today</p>
                                    <?php else: ?>
                                        <?php foreach ($todaySchedules as $schedule): ?>
                                            <div class="schedule-item">
                                                <div class="d-flex justify-content-between align-items-center">
                                                    <div>
                                                        <h6 class="mb-1"><?php echo htmlspecialchars($schedule['first_name'] . ' ' . $schedule['last_name']); ?></h6>
                                                        <small class="text-muted">
                                                            <?php echo date('g:i A', strtotime($schedule['start_time'])); ?> - 
                                                            <?php echo date('g:i A', strtotime($schedule['end_time'])); ?>
                                                        </small>
                                                    </div>
                                                    <span class="badge bg-success">Active</span>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Quick Actions -->
                    <div class="row mb-4">
                        <div class="col-12">
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="mb-0">Quick Actions</h5>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-md-3 mb-2">
                                            <a href="messages.php?action=compose" class="btn btn-primary w-100">
                                                <i class="fas fa-envelope me-2"></i>Send Message
                                            </a>
                                        </div>
                                        <div class="col-md-3 mb-2">
                                            <a href="attendance.php" class="btn btn-success w-100">
                                                <i class="fas fa-check-circle me-2"></i>View Attendance
                                            </a>
                                        </div>
                                        <div class="col-md-3 mb-2">
                                            <a href="payments.php" class="btn btn-info w-100">
                                                <i class="fas fa-credit-card me-2"></i>Make Payment
                                            </a>
                                        </div>
                                        <div class="col-md-3 mb-2">
                                            <a href="documents.php" class="btn btn-warning w-100">
                                                <i class="fas fa-download me-2"></i>Download Forms
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Recent Announcements -->
                    <div class="row">
                        <div class="col-12">
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="mb-0">Recent Announcements</h5>
                                </div>
                                <div class="card-body">
                                    <?php foreach ($announcements as $announcement): ?>
                                        <div class="d-flex align-items-start mb-3 p-3 border rounded">
                                            <div class="flex-shrink-0">
                                                <i class="fas fa-bullhorn text-warning mt-1"></i>
                                            </div>
                                            <div class="flex-grow-1 ms-3">
                                                <h6 class="mb-1"><?php echo htmlspecialchars($announcement['title']); ?></h6>
                                                <p class="mb-1"><?php echo htmlspecialchars($announcement['message']); ?></p>
                                                <small class="text-muted"><?php echo date('M j, Y', strtotime($announcement['date'])); ?></small>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 