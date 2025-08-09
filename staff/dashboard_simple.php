<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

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
$staff_id = $_SESSION['staff_id'];
$staff_name = $_SESSION['staff_name'];

// Get today's date info
$today = date('Y-m-d');
$todayDay = date('l');

// Get today's schedules (simplified query without children join)
try {
    $stmt = $pdo->prepare("
        SELECT s.* 
        FROM schedules s 
        WHERE s.day_of_week = ?
        ORDER BY s.start_time
    ");
    $stmt->execute([$todayDay]);
    $todaySchedules = $stmt->fetchAll();
} catch (PDOException $e) {
    // If schedules table doesn't exist or has issues, use empty array
    $todaySchedules = [];
    error_log("Schedules query failed: " . $e->getMessage());
}

// Get recent announcements
$announcements = [
    ['title' => 'Staff Meeting', 'date' => '2024-12-20', 'message' => 'Monthly staff meeting this Friday at 4 PM'],
    ['title' => 'Holiday Schedule', 'date' => '2024-12-25', 'message' => 'Daycare will be closed for Christmas Day'],
    ['title' => 'New Safety Protocol', 'date' => '2024-12-15', 'message' => 'Updated safety protocols effective immediately']
];

// Get today's tasks
$todayTasks = [
    ['task' => 'Morning circle time', 'time' => '09:00 AM', 'status' => 'pending'],
    ['task' => 'Art project - Winter theme', 'time' => '10:30 AM', 'status' => 'pending'],
    ['task' => 'Outdoor play time', 'time' => '02:00 PM', 'status' => 'pending'],
    ['task' => 'Story time', 'time' => '03:30 PM', 'status' => 'pending']
];

// Get quick stats
try {
    // Count active children
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM children WHERE status = 'active'");
    $activeChildren = $stmt->fetch()['count'];
} catch (PDOException $e) {
    $activeChildren = 0;
}

try {
    // Count today's attendance
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM attendance WHERE DATE(date) = ?");
    $stmt->execute([$today]);
    $todayAttendance = $stmt->fetch()['count'];
} catch (PDOException $e) {
    $todayAttendance = 0;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Staff Dashboard - Little Stars Daycare</title>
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
        .card {
            background: #fff;
            border-radius: 18px;
            box-shadow: 0 2px 10px rgba(102,126,234,0.08);
            transition: transform 0.3s cubic-bezier(.4,2,.6,1), box-shadow 0.3s;
            animation: fadeInUp 1.1s;
        }
        .card:hover {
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
                        <a class="nav-link active" href="dashboard.php">
                            <i class="fas fa-tachometer-alt me-2"></i>Dashboard
                        </a>
                        <a class="nav-link" href="children.php">
                            <i class="fas fa-child me-2"></i>Children
                        </a>
                        <a class="nav-link" href="attendance.php">
                            <i class="fas fa-clipboard-check me-2"></i>Attendance
                        </a>
                        <a class="nav-link" href="activities.php">
                            <i class="fas fa-palette me-2"></i>Activities
                        </a>
                        <a class="nav-link" href="schedule.php">
                            <i class="fas fa-calendar-alt me-2"></i>Schedule
                        </a>
                        <a class="nav-link" href="messages.php">
                            <i class="fas fa-envelope me-2"></i>Messages
                        </a>
                        <a class="nav-link" href="documents.php">
                            <i class="fas fa-file-alt me-2"></i>Documents
                        </a>
                        <a class="nav-link" href="profile.php">
                            <i class="fas fa-user me-2"></i>Profile
                        </a>
                        <a class="nav-link" href="logout.php">
                            <i class="fas fa-sign-out-alt me-2"></i>Logout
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
                            <h2 class="mb-1">Welcome back, <?php echo htmlspecialchars($staff_name); ?>!</h2>
                            <p class="text-muted mb-0"><?php echo date('l, F j, Y'); ?></p>
                        </div>
                        <div class="text-end">
                            <div class="badge bg-primary fs-6">Staff Portal</div>
                        </div>
                    </div>

                    <!-- Quick Stats -->
                    <div class="row mb-4">
                        <div class="col-md-3 mb-3">
                            <div class="card text-center">
                                <div class="card-body">
                                    <i class="fas fa-child text-primary" style="font-size: 2rem;"></i>
                                    <h4 class="mt-2"><?php echo $activeChildren; ?></h4>
                                    <p class="text-muted mb-0">Active Children</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3 mb-3">
                            <div class="card text-center">
                                <div class="card-body">
                                    <i class="fas fa-clipboard-check text-success" style="font-size: 2rem;"></i>
                                    <h4 class="mt-2"><?php echo $todayAttendance; ?></h4>
                                    <p class="text-muted mb-0">Today's Attendance</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3 mb-3">
                            <div class="card text-center">
                                <div class="card-body">
                                    <i class="fas fa-calendar-day text-info" style="font-size: 2rem;"></i>
                                    <h4 class="mt-2"><?php echo count($todaySchedules); ?></h4>
                                    <p class="text-muted mb-0">Today's Activities</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3 mb-3">
                            <div class="card text-center">
                                <div class="card-body">
                                    <i class="fas fa-tasks text-warning" style="font-size: 2rem;"></i>
                                    <h4 class="mt-2"><?php echo count($todayTasks); ?></h4>
                                    <p class="text-muted mb-0">Pending Tasks</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <!-- Today's Schedule -->
                        <div class="col-lg-6 mb-4">
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="mb-0">
                                        <i class="fas fa-calendar-day me-2"></i>Today's Schedule
                                    </h5>
                                </div>
                                <div class="card-body">
                                    <?php if ($todaySchedules): ?>
                                        <div class="list-group list-group-flush">
                                            <?php foreach ($todaySchedules as $schedule): ?>
                                                <div class="list-group-item d-flex justify-content-between align-items-center">
                                                    <div>
                                                        <h6 class="mb-1"><?php echo htmlspecialchars($schedule['activity_type'] ?? 'Activity'); ?></h6>
                                                        <small class="text-muted">
                                                            <?php echo date('H:i', strtotime($schedule['start_time'])); ?> - 
                                                            <?php echo date('H:i', strtotime($schedule['end_time'])); ?>
                                                        </small>
                                                    </div>
                                                    <span class="badge bg-primary rounded-pill">
                                                        <?php echo htmlspecialchars($schedule['location'] ?? 'Main Room'); ?>
                                                    </span>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php else: ?>
                                        <p class="text-muted text-center py-3">No schedules for today</p>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <!-- Today's Tasks -->
                        <div class="col-lg-6 mb-4">
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="mb-0">
                                        <i class="fas fa-tasks me-2"></i>Today's Tasks
                                    </h5>
                                </div>
                                <div class="card-body">
                                    <div class="list-group list-group-flush">
                                        <?php foreach ($todayTasks as $task): ?>
                                            <div class="list-group-item d-flex justify-content-between align-items-center">
                                                <div>
                                                    <h6 class="mb-1"><?php echo htmlspecialchars($task['task']); ?></h6>
                                                    <small class="text-muted"><?php echo $task['time']; ?></small>
                                                </div>
                                                <span class="badge bg-<?php echo $task['status'] === 'completed' ? 'success' : 'warning'; ?> rounded-pill">
                                                    <?php echo ucfirst($task['status']); ?>
                                                </span>
                                            </div>
                                        <?php endforeach; ?>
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
                                    <h5 class="mb-0">
                                        <i class="fas fa-bullhorn me-2"></i>Recent Announcements
                                    </h5>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <?php foreach ($announcements as $announcement): ?>
                                            <div class="col-md-4 mb-3">
                                                <div class="border rounded p-3">
                                                    <h6><?php echo htmlspecialchars($announcement['title']); ?></h6>
                                                    <p class="text-muted small mb-2"><?php echo $announcement['date']; ?></p>
                                                    <p class="mb-0"><?php echo htmlspecialchars($announcement['message']); ?></p>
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
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 