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

// Get selected child
$selectedChild = null;
if (isset($_GET['child']) && !empty($_GET['child'])) {
    $stmt = $pdo->prepare("SELECT * FROM children WHERE id = ? AND parent_email = ? AND status = 'active'");
    $stmt->execute([$_GET['child'], $_SESSION['parent_email']]);
    $selectedChild = $stmt->fetch();
}

// Get month filter
$selectedMonth = $_GET['month'] ?? date('Y-m');
$year = substr($selectedMonth, 0, 4);
$month = substr($selectedMonth, 5, 2);

// Generate sample attendance data (in a real app, this would come from database)
function generateAttendanceData($childId, $year, $month) {
    $daysInMonth = date('t', mktime(0, 0, 0, $month, 1, $year));
    $attendance = [];
    
    for ($day = 1; $day <= $daysInMonth; $day++) {
        $date = sprintf('%04d-%02d-%02d', $year, $month, $day);
        $dayOfWeek = date('N', strtotime($date)); // 1=Monday, 7=Sunday
        
        // Skip weekends
        if ($dayOfWeek >= 6) {
            continue;
        }
        
        // Random attendance (90% present, 10% absent)
        $status = (rand(1, 100) <= 90) ? 'present' : 'absent';
        
        $attendance[] = [
            'date' => $date,
            'status' => $status,
            'check_in' => $status === 'present' ? '08:' . str_pad(rand(0, 59), 2, '0', STR_PAD_LEFT) : null,
            'check_out' => $status === 'present' ? '16:' . str_pad(rand(0, 59), 2, '0', STR_PAD_LEFT) : null,
            'notes' => $status === 'absent' ? 'Sick day' : null
        ];
    }
    
    return $attendance;
}

$attendanceData = [];
if ($selectedChild) {
    $attendanceData = generateAttendanceData($selectedChild['id'], $year, $month);
}

// Calculate statistics
$totalDays = count($attendanceData);
$presentDays = count(array_filter($attendanceData, function($a) { return $a['status'] === 'present'; }));
$absentDays = $totalDays - $presentDays;
$attendanceRate = $totalDays > 0 ? round(($presentDays / $totalDays) * 100, 1) : 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attendance - Parent Portal</title>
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
        .attendance-card {
            background: #fff;
            border-radius: 18px;
            box-shadow: 0 2px 10px rgba(102,126,234,0.08);
            transition: transform 0.3s cubic-bezier(.4,2,.6,1), box-shadow 0.3s;
            animation: fadeInUp 1.1s;
        }
        .attendance-card:hover {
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
                        <a class="nav-link active" href="attendance.php">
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
                            <h2>Attendance Records</h2>
                            <p class="text-muted">Track your children's attendance</p>
                        </div>
                    </div>

                    <?php if (empty($children)): ?>
                        <div class="text-center py-5">
                            <i class="fas fa-child text-muted" style="font-size: 4rem;"></i>
                            <h4 class="mt-3 text-muted">No Children Found</h4>
                            <p class="text-muted">Please contact the daycare office to enroll your child.</p>
                        </div>
                    <?php else: ?>
                        <!-- Child Selection -->
                        <div class="card mb-4">
                            <div class="card-header">
                                <h5 class="mb-0">Select Child</h5>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <?php foreach ($children as $child): ?>
                                        <div class="col-md-4 mb-3">
                                            <a href="?child=<?php echo $child['id']; ?>&month=<?php echo $selectedMonth; ?>" 
                                               class="text-decoration-none">
                                                <div class="card <?php echo ($selectedChild && $selectedChild['id'] == $child['id']) ? 'border-primary' : ''; ?>">
                                                    <div class="card-body text-center">
                                                        <i class="fas fa-child text-primary mb-2" style="font-size: 2rem;"></i>
                                                        <h6><?php echo htmlspecialchars($child['first_name'] . ' ' . $child['last_name']); ?></h6>
                                                        <span class="badge bg-info"><?php echo ucfirst($child['program_type']); ?></span>
                                                    </div>
                                                </div>
                                            </a>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>

                        <?php if ($selectedChild): ?>
                            <!-- Month Selection -->
                            <div class="card mb-4">
                                <div class="card-header">
                                    <h5 class="mb-0">Select Month</h5>
                                </div>
                                <div class="card-body">
                                    <form method="GET" class="row align-items-center">
                                        <input type="hidden" name="child" value="<?php echo $selectedChild['id']; ?>">
                                        <div class="col-md-4">
                                            <input type="month" class="form-control" name="month" 
                                                   value="<?php echo $selectedMonth; ?>" onchange="this.form.submit()">
                                        </div>
                                        <div class="col-md-8">
                                            <h6 class="mb-0">
                                                <?php echo htmlspecialchars($selectedChild['first_name'] . ' ' . $selectedChild['last_name']); ?> - 
                                                <?php echo date('F Y', strtotime($selectedMonth . '-01')); ?>
                                            </h6>
                                        </div>
                                    </form>
                                </div>
                            </div>

                            <!-- Attendance Statistics -->
                            <div class="row mb-4">
                                <div class="col-md-3 mb-3">
                                    <div class="stat-card p-3 text-center">
                                        <i class="fas fa-calendar-check text-success" style="font-size: 2rem;"></i>
                                        <h4 class="mt-2"><?php echo $presentDays; ?></h4>
                                        <p class="text-muted mb-0">Days Present</p>
                                    </div>
                                </div>
                                <div class="col-md-3 mb-3">
                                    <div class="stat-card p-3 text-center">
                                        <i class="fas fa-calendar-times text-danger" style="font-size: 2rem;"></i>
                                        <h4 class="mt-2"><?php echo $absentDays; ?></h4>
                                        <p class="text-muted mb-0">Days Absent</p>
                                    </div>
                                </div>
                                <div class="col-md-3 mb-3">
                                    <div class="stat-card p-3 text-center">
                                        <i class="fas fa-percentage text-primary" style="font-size: 2rem;"></i>
                                        <h4 class="mt-2"><?php echo $attendanceRate; ?>%</h4>
                                        <p class="text-muted mb-0">Attendance Rate</p>
                                    </div>
                                </div>
                                <div class="col-md-3 mb-3">
                                    <div class="stat-card p-3 text-center">
                                        <i class="fas fa-calendar text-info" style="font-size: 2rem;"></i>
                                        <h4 class="mt-2"><?php echo $totalDays; ?></h4>
                                        <p class="text-muted mb-0">Total Days</p>
                                    </div>
                                </div>
                            </div>

                            <!-- Calendar View -->
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="mb-0">Monthly Calendar</h5>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-12">
                                            <div class="d-flex flex-wrap">
                                                <?php foreach ($attendanceData as $attendance): ?>
                                                    <div class="me-2 mb-2">
                                                        <div class="attendance-day <?php echo $attendance['status']; ?>" 
                                                             title="<?php echo date('M j, Y', strtotime($attendance['date'])); ?> - <?php echo ucfirst($attendance['status']); ?>">
                                                            <?php echo date('j', strtotime($attendance['date'])); ?>
                                                        </div>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <!-- Legend -->
                                    <div class="mt-3">
                                        <h6>Legend:</h6>
                                        <div class="d-flex gap-3">
                                            <div class="d-flex align-items-center">
                                                <div class="attendance-day present me-2">1</div>
                                                <span>Present</span>
                                            </div>
                                            <div class="d-flex align-items-center">
                                                <div class="attendance-day absent me-2">1</div>
                                                <span>Absent</span>
                                            </div>
                                            <div class="d-flex align-items-center">
                                                <div class="attendance-day no-schedule me-2">1</div>
                                                <span>No Schedule</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Detailed Records -->
                            <div class="card mt-4">
                                <div class="card-header">
                                    <h5 class="mb-0">Detailed Records</h5>
                                </div>
                                <div class="card-body">
                                    <div class="table-responsive">
                                        <table class="table table-hover">
                                            <thead>
                                                <tr>
                                                    <th>Date</th>
                                                    <th>Day</th>
                                                    <th>Status</th>
                                                    <th>Check In</th>
                                                    <th>Check Out</th>
                                                    <th>Notes</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($attendanceData as $attendance): ?>
                                                    <tr>
                                                        <td><?php echo date('M j, Y', strtotime($attendance['date'])); ?></td>
                                                        <td><?php echo date('l', strtotime($attendance['date'])); ?></td>
                                                        <td>
                                                            <span class="badge bg-<?php echo $attendance['status'] === 'present' ? 'success' : 'danger'; ?>">
                                                                <?php echo ucfirst($attendance['status']); ?>
                                                            </span>
                                                        </td>
                                                        <td><?php echo $attendance['check_in'] ?? '-'; ?></td>
                                                        <td><?php echo $attendance['check_out'] ?? '-'; ?></td>
                                                        <td><?php echo $attendance['notes'] ?? '-'; ?></td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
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