<?php
session_start();

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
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

// Set page variables for header
$page_title = 'Attendance Management';
$page_description = 'Track daily attendance, health monitoring, and attendance reports';
$page_icon = 'fas fa-calendar-check';

// Include header
include 'includes/header.php';

// Handle form submissions
$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (isset($_POST['action'])) {
            switch ($_POST['action']) {
                case 'mark_attendance':
                    $stmt = $pdo->prepare("INSERT INTO attendance (child_id, staff_id, date, status, check_in, check_out, notes) VALUES (?, ?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE status = VALUES(status), check_in = VALUES(check_in), check_out = VALUES(check_out), notes = VALUES(notes)");
                    $stmt->execute([
                        $_POST['child_id'],
                        $_SESSION['admin_id'],
                        $_POST['date'],
                        $_POST['status'],
                        $_POST['check_in'] ?: null,
                        $_POST['check_out'] ?: null,
                        $_POST['notes'] ?: null
                    ]);
                    $message = 'Attendance marked successfully!';
                    $message_type = 'success';
                    break;
                    
                case 'bulk_update':
                    foreach ($_POST['attendance'] as $child_id => $data) {
                        $stmt = $pdo->prepare("INSERT INTO attendance (child_id, staff_id, date, status, check_in, check_out, notes) VALUES (?, ?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE status = VALUES(status), check_in = VALUES(check_in), check_out = VALUES(check_out), notes = VALUES(notes)");
                        $stmt->execute([
                            $child_id,
                            $_SESSION['admin_id'],
                            $_POST['date'],
                            $data['status'],
                            $data['check_in'] ?: null,
                            $data['check_out'] ?: null,
                            $data['notes'] ?: null
                        ]);
                    }
                    $message = 'Bulk attendance updated successfully!';
                    $message_type = 'success';
                    break;
            }
        }
    } catch(PDOException $e) {
        $message = 'Error: ' . $e->getMessage();
        $message_type = 'danger';
    }
}

// Get date filter
$selected_date = $_GET['date'] ?? date('Y-m-d');
$program_filter = $_GET['program'] ?? '';

// Get children for attendance
$where_conditions = ["c.status = 'active'"];
$params = [];

if ($program_filter) {
    $where_conditions[] = "c.program_type = ?";
    $params[] = $program_filter;
}

$where_clause = implode(' AND ', $where_conditions);

$stmt = $pdo->prepare("SELECT c.*, a.status as attendance_status, a.check_in, a.check_out, a.notes FROM children c LEFT JOIN attendance a ON c.id = a.child_id AND a.date = ? WHERE $where_clause ORDER BY c.first_name, c.last_name");
$params = array_merge([$selected_date], $params);
$stmt->execute($params);
$children_attendance = $stmt->fetchAll();

// Get attendance statistics
$stmt = $pdo->prepare("SELECT 
    COUNT(*) as total,
    SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present,
    SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) as absent,
    SUM(CASE WHEN status = 'late' THEN 1 ELSE 0 END) as late
    FROM attendance WHERE date = ?");
$stmt->execute([$selected_date]);
$attendance_stats = $stmt->fetch();

// Get weekly attendance trends
$stmt = $pdo->prepare("SELECT 
    date,
    COUNT(*) as total,
    SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present,
    SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) as absent
    FROM attendance 
    WHERE date >= DATE_SUB(?, INTERVAL 7 DAY) AND date <= ?
    GROUP BY date 
    ORDER BY date");
$stmt->execute([$selected_date, $selected_date]);
$weekly_trends = $stmt->fetchAll();
?>

<!-- Page Actions -->
<?php
$page_actions = '
<div class="d-flex gap-2">
    <button class="btn btn-success" onclick="markAllPresent()">
        <i class="fas fa-check me-1"></i>Mark All Present
    </button>
    <button class="btn btn-outline-secondary" onclick="exportAttendance()">
        <i class="fas fa-download me-1"></i>Export
    </button>
</div>';
?>

<!-- Alert Messages -->
<?php if ($message): ?>
    <div class="alert alert-<?php echo $message_type; ?> alert-dismissible fade show" role="alert">
        <i class="fas fa-<?php echo $message_type === 'success' ? 'check-circle' : 'exclamation-triangle'; ?> me-2"></i>
        <?php echo htmlspecialchars($message); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<!-- Statistics Cards -->
<div class="row mb-4">
    <div class="col-md-3 col-sm-6 mb-3">
        <div class="metric-card success">
            <i class="fas fa-check-circle"></i>
            <h3><?php echo $attendance_stats['present'] ?? 0; ?></h3>
            <p>Present Today</p>
        </div>
    </div>
    <div class="col-md-3 col-sm-6 mb-3">
        <div class="metric-card danger">
            <i class="fas fa-times-circle"></i>
            <h3><?php echo $attendance_stats['absent'] ?? 0; ?></h3>
            <p>Absent Today</p>
        </div>
    </div>
    <div class="col-md-3 col-sm-6 mb-3">
        <div class="metric-card warning">
            <i class="fas fa-clock"></i>
            <h3><?php echo $attendance_stats['late'] ?? 0; ?></h3>
            <p>Late Today</p>
        </div>
    </div>
    <div class="col-md-3 col-sm-6 mb-3">
        <div class="metric-card info">
            <i class="fas fa-percentage"></i>
            <h3><?php echo $attendance_stats['total'] > 0 ? round(($attendance_stats['present'] / $attendance_stats['total']) * 100) : 0; ?>%</h3>
            <p>Attendance Rate</p>
        </div>
    </div>
</div>

<!-- Date and Filter Controls -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" class="row g-3">
            <div class="col-md-4">
                <label class="form-label">Date</label>
                <input type="date" name="date" class="form-control" value="<?php echo $selected_date; ?>" onchange="this.form.submit()">
            </div>
            <div class="col-md-4">
                <label class="form-label">Program Filter</label>
                <select name="program" class="form-select" onchange="this.form.submit()">
                    <option value="">All Programs</option>
                                                <option value="early_childhood" <?php echo $program_filter === 'early_childhood' ? 'selected' : ''; ?>>Early Childhood</option>
                            <option value="elementary" <?php echo $program_filter === 'elementary' ? 'selected' : ''; ?>>Elementary Support</option>
                            <option value="older_children" <?php echo $program_filter === 'older_children' ? 'selected' : ''; ?>>Older Children</option>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">&nbsp;</label>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-outline-primary" onclick="setDate('<?php echo date('Y-m-d'); ?>')">
                        <i class="fas fa-calendar-day me-1"></i>Today
                    </button>
                    <button type="button" class="btn btn-outline-secondary" onclick="setDate('<?php echo date('Y-m-d', strtotime('-1 day')); ?>')">
                        <i class="fas fa-arrow-left me-1"></i>Yesterday
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Weekly Attendance Chart -->
<div class="row mb-4">
    <div class="col-12">
        <div class="chart-container">
            <h5 class="mb-3">Weekly Attendance Trends</h5>
            <canvas id="weeklyAttendanceChart"></canvas>
        </div>
    </div>
</div>

<!-- Attendance Table -->
<div class="card">
    <div class="card-header">
        <h5 class="mb-0">
            <i class="fas fa-calendar-check text-primary me-2"></i>
            Daily Attendance - <?php echo date('l, F j, Y', strtotime($selected_date)); ?>
        </h5>
    </div>
    <div class="card-body">
        <?php if (empty($children_attendance)): ?>
            <div class="text-center text-muted py-5">
                <i class="fas fa-child fa-3x mb-3"></i>
                <h5>No children found</h5>
                <p>Add children to the system to start tracking attendance.</p>
            </div>
        <?php else: ?>
            <form method="POST" id="attendanceForm">
                <input type="hidden" name="action" value="bulk_update">
                <input type="hidden" name="date" value="<?php echo $selected_date; ?>">
                
                <div class="table-responsive">
                    <table class="table table-hover" id="attendanceTable">
                        <thead>
                            <tr>
                                <th>Child</th>
                                <th>Program</th>
                                <th>Status</th>
                                <th>Check In</th>
                                <th>Check Out</th>
                                                        <th>Notes</th>
        
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($children_attendance as $child): ?>
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center me-3" style="width: 40px; height: 40px;">
                                                <i class="fas fa-child"></i>
                                            </div>
                                            <div>
                                                <h6 class="mb-0"><?php echo htmlspecialchars($child['first_name'] . ' ' . $child['last_name']); ?></h6>
                                                <small class="text-muted"><?php echo ucfirst($child['gender']); ?></small>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="badge bg-info"><?php echo ucfirst($child['program_type']); ?></span>
                                    </td>
                                    <td>
                                        <select name="attendance[<?php echo $child['id']; ?>][status]" class="form-select form-select-sm" onchange="updateRow(this)">
                                            <option value="">Not Marked</option>
                                            <option value="present" <?php echo $child['attendance_status'] === 'present' ? 'selected' : ''; ?>>Present</option>
                                            <option value="absent" <?php echo $child['attendance_status'] === 'absent' ? 'selected' : ''; ?>>Absent</option>
                                            <option value="late" <?php echo $child['attendance_status'] === 'late' ? 'selected' : ''; ?>>Late</option>
                                        </select>
                                    </td>
                                    <td>
                                        <input type="time" name="attendance[<?php echo $child['id']; ?>][check_in]" class="form-control form-control-sm" value="<?php echo $child['check_in']; ?>">
                                    </td>
                                    <td>
                                        <input type="time" name="attendance[<?php echo $child['id']; ?>][check_out]" class="form-control form-control-sm" value="<?php echo $child['check_out']; ?>">
                                    </td>
                                    <td>
                                                                    <textarea name="attendance[<?php echo $child['id']; ?>][notes]" class="form-control form-control-sm" rows="2" placeholder="Notes..."><?php echo htmlspecialchars($child['notes'] ?? ''); ?></textarea>
                                    </td>
                                    <td>
                            <textarea name="attendance[<?php echo $child['id']; ?>][activities_participated]" class="form-control form-control-sm" rows="2" placeholder="Activities participated..."><?php echo htmlspecialchars($child['activities_participated'] ?? ''); ?></textarea>
                                    </td>
                                    <td>
                                        <button type="button" class="btn btn-sm btn-outline-primary" onclick="saveRow(<?php echo $child['id']; ?>)">
                                            <i class="fas fa-save"></i>
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <div class="text-end mt-3">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save me-1"></i>Save All Changes
                    </button>
                </div>
            </form>
        <?php endif; ?>
    </div>
</div>

<?php
// Page-specific scripts
$page_scripts = "
<script>
    // Weekly Attendance Chart
    const weeklyCtx = document.getElementById('weeklyAttendanceChart').getContext('2d');
    new Chart(weeklyCtx, {
        type: 'line',
        data: {
            labels: " . json_encode(array_column($weekly_trends, 'date')) . ",
            datasets: [{
                label: 'Present',
                data: " . json_encode(array_column($weekly_trends, 'present')) . ",
                borderColor: '#28a745',
                backgroundColor: 'rgba(40, 167, 69, 0.1)',
                tension: 0.4
            }, {
                label: 'Absent',
                data: " . json_encode(array_column($weekly_trends, 'absent')) . ",
                borderColor: '#dc3545',
                backgroundColor: 'rgba(220, 53, 69, 0.1)',
                tension: 0.4
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'top'
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        stepSize: 1
                    }
                }
            }
        }
    });
    
    function setDate(date) {
        const dateInput = document.querySelector('input[name=\"date\"]');
        dateInput.value = date;
        dateInput.form.submit();
    }
    
    function markAllPresent() {
        const statusSelects = document.querySelectorAll('select[name$=\"[status]\"]');
        statusSelects.forEach(select => {
            select.value = 'present';
        });
        AdminUtils.showSuccess('All children marked as present. Click \"Save All Changes\" to confirm.');
    }
    
    function updateRow(select) {
        const row = select.closest('tr');
        if (select.value === 'present') {
            row.classList.add('table-success');
            row.classList.remove('table-danger', 'table-warning');
        } else if (select.value === 'absent') {
            row.classList.add('table-danger');
            row.classList.remove('table-success', 'table-warning');
        } else if (select.value === 'late') {
            row.classList.add('table-warning');
            row.classList.remove('table-success', 'table-danger');
        } else {
            row.classList.remove('table-success', 'table-danger', 'table-warning');
        }
    }
    
    function saveRow(childId) {
        // Implement individual row save
        AdminUtils.showInfo('Individual save functionality will be implemented soon.');
    }
    
    function exportAttendance() {
        AdminUtils.exportTableToCSV('attendanceTable', 'attendance_data.csv');
    }
    
    // Initialize row colors
    document.addEventListener('DOMContentLoaded', function() {
        const statusSelects = document.querySelectorAll('select[name$=\"[status]\"]');
        statusSelects.forEach(select => {
            updateRow(select);
        });
    });
</script>
";

// Include footer
include 'includes/footer.php';
?> 