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

$staff_id = $_SESSION['staff_id'];
$current_date = date('Y-m-d');
$current_time = date('H:i:s');

// Get assigned children for this staff member
$stmt = $pdo->prepare("SELECT DISTINCT c.* FROM children c 
                       INNER JOIN staff_assignments sa ON c.id = sa.child_id 
                       WHERE sa.staff_id = ? AND sa.is_active = TRUE AND c.status = 'active' 
                       ORDER BY c.first_name");
$stmt->execute([$staff_id]);
$assignedChildren = $stmt->fetchAll();

// Get selected child
$selectedChild = null;
if (isset($_GET['child']) && !empty($_GET['child'])) {
    $stmt = $pdo->prepare("SELECT * FROM children WHERE id = ? AND status = 'active'");
    $stmt->execute([$_GET['child']]);
    $selectedChild = $stmt->fetch();
}

// Get date filter (default to current month)
$selectedDate = $_GET['date'] ?? date('Y-m');

// Get real attendance data from database
function getAttendanceData($pdo, $childId, $date) {
    $year = date('Y', strtotime($date . '-01'));
    $month = date('m', strtotime($date . '-01'));
    
    $stmt = $pdo->prepare("SELECT * FROM attendance 
                           WHERE child_id = ? 
                           AND YEAR(date) = ? 
                           AND MONTH(date) = ? 
                           ORDER BY date");
    $stmt->execute([$childId, $year, $month]);
    $attendance_records = $stmt->fetchAll();
    
    // Create array with all days in month
    $daysInMonth = date('t', strtotime($date . '-01'));
    $attendance = [];
    
    for ($day = 1; $day <= $daysInMonth; $day++) {
        $currentDate = sprintf('%04d-%02d-%02d', $year, $month, $day);
        $dayOfWeek = date('N', strtotime($currentDate)); // 1=Monday, 7=Sunday
        
        // Skip weekends
        if ($dayOfWeek >= 6) {
            continue;
        }
        
        // Find existing attendance record
        $existing_record = null;
        foreach ($attendance_records as $record) {
            if ($record['date'] === $currentDate) {
                $existing_record = $record;
                break;
            }
        }
        
        if ($existing_record) {
            $attendance[] = [
                'date' => $currentDate,
                'status' => $existing_record['status'],
                'check_in' => $existing_record['check_in'],
                'check_out' => $existing_record['check_out'],
                'notes' => $existing_record['notes'],
                'marked' => true
            ];
        } else {
        $attendance[] = [
            'date' => $currentDate,
                'status' => 'not_marked',
                'check_in' => null,
                'check_out' => null,
                'notes' => null,
                'marked' => false
            ];
        }
    }
    
    return $attendance;
}

$attendanceData = [];
if ($selectedChild) {
    $attendanceData = getAttendanceData($pdo, $selectedChild['id'], $selectedDate);
}

// Calculate statistics
$totalDays = count($attendanceData);
$presentDays = count(array_filter($attendanceData, function($a) { return $a['status'] === 'present'; }));
$absentDays = count(array_filter($attendanceData, function($a) { return $a['status'] === 'absent'; }));
$lateDays = count(array_filter($attendanceData, function($a) { return $a['status'] === 'late'; }));
$attendanceRate = $totalDays > 0 ? round(($presentDays / $totalDays) * 100, 1) : 0;

// Check if today's attendance is already marked
$todayAttendance = null;
if ($selectedChild) {
    $stmt = $pdo->prepare("SELECT * FROM attendance WHERE child_id = ? AND date = ?");
    $stmt->execute([$selectedChild['id'], $current_date]);
    $todayAttendance = $stmt->fetch();
}

// Handle attendance submission
$attendanceMessage = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['mark_attendance'])) {
        $child_id = $_POST['child_id'];
        $status = $_POST['status'];
        $check_in = $_POST['check_in'];
        $check_out = $_POST['check_out'];
        $notes = $_POST['notes'];
        
        // Validate that we're marking attendance for today only
        if ($_POST['attendance_date'] !== $current_date) {
            $attendanceMessage = '<div class="alert alert-danger">You can only mark attendance for today\'s date.</div>';
        } else {
            try {
                // Check if attendance already exists for today
                $stmt = $pdo->prepare("SELECT id FROM attendance WHERE child_id = ? AND date = ?");
                $stmt->execute([$child_id, $current_date]);
                $existing = $stmt->fetch();
                
                if ($existing) {
                    // Update existing attendance
                    $stmt = $pdo->prepare("UPDATE attendance SET status = ?, check_in = ?, check_out = ?, notes = ?, updated_at = NOW() WHERE child_id = ? AND date = ?");
                    $stmt->execute([$status, $check_in, $check_out, $notes, $child_id, $current_date]);
                } else {
                    // Insert new attendance
                    $stmt = $pdo->prepare("INSERT INTO attendance (child_id, date, status, check_in, check_out, notes, staff_id, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())");
                    $stmt->execute([$child_id, $current_date, $status, $check_in, $check_out, $notes, $staff_id]);
                }
                
                $attendanceMessage = '<div class="alert alert-success">Attendance marked successfully for today!</div>';
                
                // Refresh today's attendance data
                $stmt = $pdo->prepare("SELECT * FROM attendance WHERE child_id = ? AND date = ?");
                $stmt->execute([$child_id, $current_date]);
                $todayAttendance = $stmt->fetch();
                
            } catch (Exception $e) {
                $attendanceMessage = '<div class="alert alert-danger">Error marking attendance: ' . htmlspecialchars($e->getMessage()) . '</div>';
            }
        }
    } elseif (isset($_POST['update_attendance'])) {
        $attendance_date = $_POST['attendance_date'];
    $status = $_POST['status'];
    $check_in = $_POST['check_in'];
    $check_out = $_POST['check_out'];
    $notes = $_POST['notes'];
    $child_id = $selectedChild ? $selectedChild['id'] : null;
        
        // Validate date restrictions
        if ($attendance_date > $current_date) {
            $attendanceMessage = '<div class="alert alert-danger">Cannot mark attendance for future dates.</div>';
        } elseif ($attendance_date < $current_date) {
            $attendanceMessage = '<div class="alert alert-danger">Cannot modify attendance for past dates.</div>';
        } else {
            try {
                $stmt = $pdo->prepare("UPDATE attendance SET status = ?, check_in = ?, check_out = ?, notes = ?, updated_at = NOW() WHERE child_id = ? AND date = ?");
                $stmt->execute([$status, $check_in, $check_out, $notes, $child_id, $attendance_date]);
                $attendanceMessage = '<div class="alert alert-success">Attendance updated successfully!</div>';
        } catch (Exception $e) {
                $attendanceMessage = '<div class="alert alert-danger">Error updating attendance: ' . htmlspecialchars($e->getMessage()) . '</div>';
            }
        }
    }
}

// Refresh attendance data after updates
if ($selectedChild && !empty($attendanceMessage)) {
    $attendanceData = getAttendanceData($pdo, $selectedChild['id'], $selectedDate);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attendance Management - Staff Portal</title>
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
        .attendance-day {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.3s ease;
            border: 2px solid transparent;
        }
        .attendance-day.present {
            background: #28a745;
            color: white;
        }
        .attendance-day.absent {
            background: #dc3545;
            color: white;
        }
        .attendance-day.late {
            background: #ffc107;
            color: #212529;
        }
        .attendance-day.not-marked {
            background: #f8f9fa;
            color: #6c757d;
            border-color: #dee2e6;
        }
        .attendance-day.today {
            border-color: #007bff;
            border-width: 3px;
        }
        .attendance-day.disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }
        .child-avatar {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            font-weight: bold;
            margin: 0 auto;
        }
        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(40px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .date-restriction {
            background: #fff3cd;
            border: 1px solid #ffeaa7;
            border-radius: 8px;
            padding: 10px;
            margin-bottom: 15px;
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
                        <a class="nav-link active" href="attendance.php">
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
                            <h2>Attendance Management</h2>
                            <p class="text-muted">Mark and track children's attendance</p>
                        </div>
                        <div class="text-end">
                            <small class="text-muted"><?php echo date('F j, Y'); ?></small>
                            <br>
                            <small class="text-muted"><?php echo date('g:i A'); ?></small>
                        </div>
                    </div>

                    <?php if (empty($assignedChildren)): ?>
                        <div class="text-center py-5">
                            <i class="fas fa-child text-muted" style="font-size: 4rem;"></i>
                            <h4 class="mt-3 text-muted">No Children Assigned</h4>
                            <p class="text-muted">Please contact the director for child assignments.</p>
                        </div>
                    <?php else: ?>
                        <!-- Child Selection -->
                        <div class="card mb-4">
                            <div class="card-header">
                                <h5 class="mb-0">Select Child</h5>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <?php foreach ($assignedChildren as $child): ?>
                                        <div class="col-md-4 mb-3">
                                            <a href="?child=<?php echo $child['id']; ?>&date=<?php echo $selectedDate; ?>" 
                                               class="text-decoration-none">
                                                <div class="card <?php echo ($selectedChild && $selectedChild['id'] == $child['id']) ? 'border-primary' : ''; ?>">
                                                    <div class="card-body text-center">
                                                        <div class="child-avatar mx-auto mb-2">
                                                            <?php echo strtoupper(substr($child['first_name'], 0, 1)); ?>
                                                        </div>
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
                            <!-- Date Selection -->
                            <div class="card mb-4">
                                <div class="card-header">
                                    <h5 class="mb-0">Select Month</h5>
                                </div>
                                <div class="card-body">
                                    <form method="GET" class="row align-items-center">
                                        <input type="hidden" name="child" value="<?php echo $selectedChild['id']; ?>">
                                        <div class="col-md-4">
                                            <input type="month" class="form-control" name="date" 
                                                   value="<?php echo $selectedDate; ?>" onchange="this.form.submit()">
                                        </div>
                                        <div class="col-md-8">
                                            <h6 class="mb-0">
                                                <?php echo htmlspecialchars($selectedChild['first_name'] . ' ' . $selectedChild['last_name']); ?> - 
                                                <?php echo date('F Y', strtotime($selectedDate . '-01')); ?>
                                            </h6>
                                        </div>
                                    </form>
                                </div>
                            </div>

                            <!-- Today's Quick Attendance -->
                                <div class="card mb-4">
                                    <div class="card-header">
                                    <h5 class="mb-0">
                                        <i class="fas fa-calendar-day text-primary me-2"></i>
                                        Today's Attendance - <?php echo htmlspecialchars($selectedChild['first_name']); ?>
                                    </h5>
                                    </div>
                                    <div class="card-body">
                                    <?php if ($todayAttendance): ?>
                                        <!-- Already marked attendance -->
                                        <div class="alert alert-info">
                                            <i class="fas fa-info-circle me-2"></i>
                                            <strong>Attendance already marked for today:</strong>
                                            <br>
                                            Status: <span class="badge bg-<?php echo $todayAttendance['status'] === 'present' ? 'success' : ($todayAttendance['status'] === 'absent' ? 'danger' : 'warning'); ?>">
                                                <?php echo ucfirst($todayAttendance['status']); ?>
                                            </span>
                                            <?php if ($todayAttendance['check_in']): ?>
                                                | Check-in: <?php echo $todayAttendance['check_in']; ?>
                                            <?php endif; ?>
                                            <?php if ($todayAttendance['check_out']): ?>
                                                | Check-out: <?php echo $todayAttendance['check_out']; ?>
                                            <?php endif; ?>
                                            <?php if ($todayAttendance['notes']): ?>
                                                | Notes: <?php echo htmlspecialchars($todayAttendance['notes']); ?>
                                            <?php endif; ?>
                                        </div>
                                        <button class="btn btn-outline-primary" onclick="editTodayAttendance()">
                                            <i class="fas fa-edit me-1"></i>Edit Today's Attendance
                                        </button>
                                    <?php else: ?>
                                        <!-- Mark today's attendance -->
                                        <div class="date-restriction">
                                            <i class="fas fa-clock me-2"></i>
                                            <strong>Real-time Attendance:</strong> You can only mark attendance for today's date (<?php echo date('F j, Y'); ?>).
                                        </div>
                                        <form method="POST" id="todayAttendanceForm">
                                            <input type="hidden" name="child_id" value="<?php echo $selectedChild['id']; ?>">
                                            <input type="hidden" name="attendance_date" value="<?php echo $current_date; ?>">
                                        <div class="row align-items-center">
                                            <div class="col-md-6">
                                                <h6>Mark Today's Attendance:</h6>
                                                <div class="btn-group" role="group">
                                                        <input type="radio" class="btn-check" name="status" id="status_present" value="present" required>
                                                        <label class="btn btn-outline-success" for="status_present">
                                                        <i class="fas fa-check me-1"></i>Present
                                                        </label>
                                                        
                                                        <input type="radio" class="btn-check" name="status" id="status_absent" value="absent">
                                                        <label class="btn btn-outline-danger" for="status_absent">
                                                        <i class="fas fa-times me-1"></i>Absent
                                                        </label>
                                                        
                                                        <input type="radio" class="btn-check" name="status" id="status_late" value="late">
                                                        <label class="btn btn-outline-warning" for="status_late">
                                                            <i class="fas fa-clock me-1"></i>Late
                                                        </label>
                                                    </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="row">
                                                    <div class="col-6">
                                                        <label class="form-label">Check In Time</label>
                                                            <input type="time" class="form-control" name="check_in" value="<?php echo date('H:i'); ?>">
                                                    </div>
                                                    <div class="col-6">
                                                        <label class="form-label">Check Out Time</label>
                                                            <input type="time" class="form-control" name="check_out">
                                                        </div>
                                                    </div>
                                                    <div class="mt-2">
                                                        <label class="form-label">Notes</label>
                                                        <textarea class="form-control" name="notes" rows="2" placeholder="Any additional notes..."></textarea>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="mt-3">
                                                <button type="submit" name="mark_attendance" class="btn btn-primary">
                                                    <i class="fas fa-save me-1"></i>Mark Attendance
                                                </button>
                                        </div>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <!-- Attendance Statistics -->
                            <div class="row mb-4">
                                <div class="col-md-3 mb-3">
                                    <div class="attendance-card p-3 text-center">
                                        <i class="fas fa-calendar-check text-success" style="font-size: 2rem;"></i>
                                        <h4 class="mt-2"><?php echo $presentDays; ?></h4>
                                        <p class="text-muted mb-0">Days Present</p>
                                    </div>
                                </div>
                                <div class="col-md-3 mb-3">
                                    <div class="attendance-card p-3 text-center">
                                        <i class="fas fa-calendar-times text-danger" style="font-size: 2rem;"></i>
                                        <h4 class="mt-2"><?php echo $absentDays; ?></h4>
                                        <p class="text-muted mb-0">Days Absent</p>
                                    </div>
                                </div>
                                <div class="col-md-3 mb-3">
                                    <div class="attendance-card p-3 text-center">
                                        <i class="fas fa-clock text-warning" style="font-size: 2rem;"></i>
                                        <h4 class="mt-2"><?php echo $lateDays; ?></h4>
                                        <p class="text-muted mb-0">Days Late</p>
                                    </div>
                                </div>
                                <div class="col-md-3 mb-3">
                                    <div class="attendance-card p-3 text-center">
                                        <i class="fas fa-percentage text-primary" style="font-size: 2rem;"></i>
                                        <h4 class="mt-2"><?php echo $attendanceRate; ?>%</h4>
                                        <p class="text-muted mb-0">Attendance Rate</p>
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
                                                    <?php 
                                                    $isToday = $attendance['date'] === $current_date;
                                                    $isPast = $attendance['date'] < $current_date;
                                                    $isFuture = $attendance['date'] > $current_date;
                                                    $canEdit = $isToday || ($isPast && $attendance['marked']);
                                                    ?>
                                                    <div class="me-2 mb-2">
                                                        <div class="attendance-day <?php echo $attendance['status']; ?> <?php echo $isToday ? 'today' : ''; ?> <?php echo !$canEdit ? 'disabled' : ''; ?>" 
                                                             title="<?php echo date('M j, Y', strtotime($attendance['date'])); ?> - <?php echo ucfirst($attendance['status']); ?>"
                                                             <?php if ($canEdit): ?>
                                                             onclick="editAttendance('<?php echo $attendance['date']; ?>')"
                                                             <?php endif; ?>>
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
                                                <div class="attendance-day late me-2">1</div>
                                                <span>Late</span>
                                            </div>
                                            <div class="d-flex align-items-center">
                                                <div class="attendance-day not-marked me-2">1</div>
                                                <span>Not Marked</span>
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
                                                    <th>Actions</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($attendanceData as $attendance): ?>
                                                    <?php 
                                                    $isToday = $attendance['date'] === $current_date;
                                                    $isPast = $attendance['date'] < $current_date;
                                                    $isFuture = $attendance['date'] > $current_date;
                                                    $canEdit = $isToday || ($isPast && $attendance['marked']);
                                                    ?>
                                                    <tr>
                                                        <td>
                                                            <?php echo date('M j, Y', strtotime($attendance['date'])); ?>
                                                            <?php if ($isToday): ?>
                                                                <span class="badge bg-primary">Today</span>
                                                            <?php endif; ?>
                                                        </td>
                                                        <td><?php echo date('l', strtotime($attendance['date'])); ?></td>
                                                        <td>
                                                            <?php if ($attendance['status'] === 'not_marked'): ?>
                                                                <span class="text-muted">Not Marked</span>
                                                            <?php else: ?>
                                                                <span class="badge bg-<?php echo $attendance['status'] === 'present' ? 'success' : ($attendance['status'] === 'absent' ? 'danger' : 'warning'); ?>">
                                                                <?php echo ucfirst($attendance['status']); ?>
                                                            </span>
                                                            <?php endif; ?>
                                                        </td>
                                                        <td><?php echo $attendance['check_in'] ?? '-'; ?></td>
                                                        <td><?php echo $attendance['check_out'] ?? '-'; ?></td>
                                                        <td><?php echo $attendance['notes'] ?? '-'; ?></td>
                                                        <td>
                                                            <?php if ($canEdit): ?>
                                                            <button class="btn btn-sm btn-outline-primary" onclick="editAttendance('<?php echo $attendance['date']; ?>')">
                                                                <i class="fas fa-edit"></i>
                                                            </button>
                                                            <?php else: ?>
                                                                <span class="text-muted"><?php echo $isFuture ? 'Future' : 'Past'; ?></span>
                                                            <?php endif; ?>
                                                        </td>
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

    <!-- Edit Attendance Modal -->
    <div class="modal fade" id="editAttendanceModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Attendance</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" id="editAttendanceForm">
                    <div class="modal-body">
                        <input type="hidden" name="attendance_date" id="editAttendanceDate">
                        <div class="mb-3">
                            <label class="form-label">Status</label>
                            <select class="form-control" name="status" id="editAttendanceStatus" required>
                                <option value="present">Present</option>
                                <option value="absent">Absent</option>
                                <option value="late">Late</option>
                                <option value="early_departure">Early Departure</option>
                                <option value="sick">Sick</option>
                            </select>
                        </div>
                        <div class="row">
                            <div class="col-6 mb-3">
                                <label class="form-label">Check In</label>
                                <input type="time" class="form-control" name="check_in" id="editAttendanceCheckIn">
                            </div>
                            <div class="col-6 mb-3">
                                <label class="form-label">Check Out</label>
                                <input type="time" class="form-control" name="check_out" id="editAttendanceCheckOut">
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Notes</label>
                            <textarea class="form-control" name="notes" id="editAttendanceNotes" rows="2"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="update_attendance" class="btn btn-primary">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <?php if (!empty($attendanceMessage)) echo $attendanceMessage; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function editTodayAttendance() {
            // Find today's attendance data
            const today = '<?php echo $current_date; ?>';
            const attendance = <?php echo json_encode($attendanceData); ?>.find(a => a.date === today);
            if (attendance) {
                editAttendance(today);
            }
        }

        function editAttendance(date) {
            // Find the attendance data
            const attendance = <?php echo json_encode($attendanceData); ?>.find(a => a.date === date);
            if (!attendance) return;
            
            document.getElementById('editAttendanceDate').value = attendance.date;
            document.getElementById('editAttendanceStatus').value = attendance.status;
            document.getElementById('editAttendanceCheckIn').value = attendance.check_in || '';
            document.getElementById('editAttendanceCheckOut').value = attendance.check_out || '';
            document.getElementById('editAttendanceNotes').value = attendance.notes || '';
            
            var modal = new bootstrap.Modal(document.getElementById('editAttendanceModal'));
            modal.show();
        }

        // Auto-refresh time every minute
        setInterval(function() {
            const now = new Date();
            const timeElement = document.querySelector('.text-end small:last-child');
            if (timeElement) {
                timeElement.textContent = now.toLocaleTimeString('en-US', { 
                    hour: 'numeric', 
                    minute: '2-digit',
                    hour12: true 
                });
            }
        }, 60000);
    </script>
</body>
</html> 