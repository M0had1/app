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

// Get all schedules for parent's children
$allSchedules = [];
if (!empty($children)) {
    $childIds = array_column($children, 'id');
    $placeholders = str_repeat('?,', count($childIds) - 1) . '?';
    $stmt = $pdo->prepare("
        SELECT s.*, c.first_name, c.last_name 
        FROM schedules s 
        JOIN children c ON s.child_id = c.id 
        WHERE c.id IN ($placeholders) 
        ORDER BY c.first_name, FIELD(s.day_of_week, 'monday', 'tuesday', 'wednesday', 'thursday', 'friday')
    ");
    $stmt->execute($childIds);
    $allSchedules = $stmt->fetchAll();
}

$days = ['monday' => 'Monday', 'tuesday' => 'Tuesday', 'wednesday' => 'Wednesday', 'thursday' => 'Thursday', 'friday' => 'Friday'];
$currentDay = strtolower(date('l'));
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Schedules - Parent Portal</title>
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
        .schedule-card {
            background: #fff;
            border-radius: 18px;
            box-shadow: 0 2px 10px rgba(102,126,234,0.08);
            transition: transform 0.3s cubic-bezier(.4,2,.6,1), box-shadow 0.3s;
            animation: fadeInUp 1.1s;
        }
        .schedule-card:hover {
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
                        <a class="nav-link active" href="schedules.php">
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
                            <h2>Weekly Schedules</h2>
                            <p class="text-muted">View your children's daycare schedules</p>
                        </div>
                        <div class="text-end">
                            <small class="text-muted"><?php echo date('F j, Y'); ?></small>
                        </div>
                    </div>

                    <?php if (empty($children)): ?>
                        <div class="text-center py-5">
                            <i class="fas fa-calendar-times text-muted" style="font-size: 4rem;"></i>
                            <h4 class="mt-3 text-muted">No Children Found</h4>
                            <p class="text-muted">Please contact the daycare office to enroll your child.</p>
                        </div>
                    <?php else: ?>
                        <!-- Children Summary -->
                        <div class="card mb-4">
                            <div class="card-header">
                                <h5 class="mb-0">
                                    <i class="fas fa-child me-2"></i>
                                    Your Children (<?php echo count($children); ?>)
                                </h5>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <?php foreach ($children as $child): ?>
                                        <div class="col-md-4 mb-3">
                                            <div class="d-flex align-items-center p-3 border rounded">
                                                <div class="child-avatar me-3">
                                                    <?php echo strtoupper(substr($child['first_name'], 0, 1)); ?>
                                                </div>
                                                <div>
                                                    <h6 class="mb-1"><?php echo htmlspecialchars($child['first_name'] . ' ' . $child['last_name']); ?></h6>
                                                    <span class="badge bg-info"><?php echo ucfirst($child['program_type']); ?></span>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>

                        <!-- Weekly Schedule -->
                        <div class="row">
                            <?php foreach ($days as $dayKey => $dayName): ?>
                                <div class="col-lg-6 col-xl-4 mb-4">
                                    <div class="schedule-card">
                                        <div class="day-header <?php echo $dayKey === $currentDay ? 'today' : ''; ?>">
                                            <h6 class="mb-0">
                                                <i class="fas fa-calendar-day me-2"></i>
                                                <?php echo $dayName; ?>
                                                <?php if ($dayKey === $currentDay): ?>
                                                    <span class="badge bg-light text-dark ms-2">Today</span>
                                                <?php endif; ?>
                                            </h6>
                                        </div>
                                        <div class="card-body p-0">
                                            <?php 
                                            $daySchedules = array_filter($allSchedules, function($s) use ($dayKey) {
                                                return $s['day_of_week'] === $dayKey;
                                            });
                                            ?>
                                            <?php if (empty($daySchedules)): ?>
                                                <div class="p-3 text-center text-muted">
                                                    <i class="fas fa-calendar-times mb-2"></i>
                                                    <p class="mb-0">No scheduled sessions</p>
                                                </div>
                                            <?php else: ?>
                                                <?php foreach ($daySchedules as $schedule): ?>
                                                    <div class="schedule-item">
                                                        <div class="d-flex align-items-center">
                                                            <div class="child-avatar me-3">
                                                                <?php echo strtoupper(substr($schedule['first_name'], 0, 1)); ?>
                                                            </div>
                                                            <div class="flex-grow-1">
                                                                <h6 class="mb-1"><?php echo htmlspecialchars($schedule['first_name'] . ' ' . $schedule['last_name']); ?></h6>
                                                                <div class="d-flex align-items-center">
                                                                    <span class="time-badge me-2">
                                                                        <?php echo date('g:i A', strtotime($schedule['start_time'])); ?> - 
                                                                        <?php echo date('g:i A', strtotime($schedule['end_time'])); ?>
                                                                    </span>
                                                                    <span class="badge bg-success">Active</span>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                <?php endforeach; ?>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <!-- Schedule Statistics -->
                        <div class="row mt-4">
                            <div class="col-md-4 mb-3">
                                <div class="card text-center">
                                    <div class="card-body">
                                        <i class="fas fa-clock text-primary" style="font-size: 2rem;"></i>
                                        <h4 class="mt-2"><?php echo count($allSchedules); ?></h4>
                                        <p class="text-muted mb-0">Total Sessions</p>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4 mb-3">
                                <div class="card text-center">
                                    <div class="card-body">
                                        <i class="fas fa-child text-success" style="font-size: 2rem;"></i>
                                        <h4 class="mt-2"><?php echo count($children); ?></h4>
                                        <p class="text-muted mb-0">Enrolled Children</p>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4 mb-3">
                                <div class="card text-center">
                                    <div class="card-body">
                                        <i class="fas fa-calendar-check text-warning" style="font-size: 2rem;"></i>
                                        <h4 class="mt-2">
                                            <?php 
                                            $todaySchedules = array_filter($allSchedules, function($s) use ($currentDay) {
                                                return $s['day_of_week'] === $currentDay;
                                            });
                                            echo count($todaySchedules);
                                            ?>
                                        </h4>
                                        <p class="text-muted mb-0">Today's Sessions</p>
                                    </div>
                                </div>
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
                                        <a href="messages.php?subject=schedule" class="btn btn-primary w-100">
                                            <i class="fas fa-envelope me-2"></i>Ask About Schedule
                                        </a>
                                    </div>
                                    <div class="col-md-3 mb-2">
                                        <a href="attendance.php" class="btn btn-success w-100">
                                            <i class="fas fa-check-circle me-2"></i>View Attendance
                                        </a>
                                    </div>
                                    <div class="col-md-3 mb-2">
                                        <a href="children.php" class="btn btn-info w-100">
                                            <i class="fas fa-child me-2"></i>Child Details
                                        </a>
                                    </div>
                                    <div class="col-md-3 mb-2">
                                        <a href="dashboard.php" class="btn btn-warning w-100">
                                            <i class="fas fa-home me-2"></i>Back to Dashboard
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 