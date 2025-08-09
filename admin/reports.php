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
    die("Database connection failed: " . $e->getMessage());
}

// Set page variables for header
$page_title = 'Reports';
$page_description = 'Comprehensive insights and performance analytics';
$page_icon = 'fas fa-chart-bar';

// Include header
include 'includes/header.php';

// Get filter parameters with validation
$report_type = $_GET['type'] ?? 'overview';
$start_date = $_GET['start_date'] ?? date('Y-m-01');
$end_date = $_GET['end_date'] ?? date('Y-m-d');
$program_filter = $_GET['program'] ?? '';

// Validate dates
if (!strtotime($start_date) || !strtotime($end_date)) {
    $start_date = date('Y-m-01');
    $end_date = date('Y-m-d');
}

if (strtotime($start_date) > strtotime($end_date)) {
    $temp = $start_date;
    $start_date = $end_date;
    $end_date = $temp;
}

// Initialize statistics array
$overview_stats = [];
$errors = [];

try {
    // Total children by program
    $stmt = $pdo->query("SELECT program_type, COUNT(*) as count FROM children WHERE status = 'active' GROUP BY program_type");
    $overview_stats['children_by_program'] = $stmt->fetchAll();

    // Total staff
    $stmt = $pdo->query("SELECT COUNT(*) FROM staff WHERE status = 'active'");
    $overview_stats['total_staff'] = $stmt->fetchColumn();

    // Total enrollments this month
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM enrollment_applications WHERE MONTH(created_at) = MONTH(CURDATE()) AND YEAR(created_at) = YEAR(CURDATE())");
    $stmt->execute();
    $overview_stats['monthly_enrollments'] = $stmt->fetchColumn();

    // Revenue this month
    $stmt = $pdo->prepare("SELECT COUNT(*) * 1000 FROM enrollment_applications WHERE status = 'approved' AND MONTH(created_at) = MONTH(CURDATE()) AND YEAR(created_at) = YEAR(CURDATE())");
    $stmt->execute();
    $overview_stats['monthly_revenue'] = $stmt->fetchColumn();

    // Attendance statistics with error handling
    $stmt = $pdo->prepare("SELECT 
        COUNT(*) as total_days,
        SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present_days,
        SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) as absent_days,
        SUM(CASE WHEN status = 'late' THEN 1 ELSE 0 END) as late_days
        FROM attendance WHERE date BETWEEN ? AND ?");
    $stmt->execute([$start_date, $end_date]);
    $attendance_data = $stmt->fetch();
    $overview_stats['attendance'] = $attendance_data ?: ['total_days' => 0, 'present_days' => 0, 'absent_days' => 0, 'late_days' => 0];

    // Activity statistics - using age_group instead of activity_type, and created_at instead of date
    $stmt = $pdo->prepare("SELECT 
        age_group,
        COUNT(*) as count,
        COUNT(DISTINCT DATE(created_at)) as days_with_activities
        FROM activities WHERE created_at BETWEEN ? AND ? GROUP BY age_group");
    $stmt->execute([$start_date, $end_date]);
    $overview_stats['activities'] = $stmt->fetchAll();

    // Staff performance - simplified since activities don't have staff_id
    $stmt = $pdo->prepare("SELECT 
        s.first_name, s.last_name, s.position,
        0 as activities_conducted,
        0 as days_active,
        COUNT(DISTINCT sa.child_id) as children_attended
        FROM staff s 
        LEFT JOIN staff_assignments sa ON s.id = sa.staff_id AND sa.is_active = TRUE
        WHERE s.status = 'active'
        GROUP BY s.id
        ORDER BY children_attended DESC");
    $stmt->execute();
    $overview_stats['staff_performance'] = $stmt->fetchAll();

    // Enrollment trends
    $stmt = $pdo->query("SELECT 
        DATE_FORMAT(created_at, '%Y-%m') as month,
        COUNT(*) as count,
        SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approved_count
        FROM enrollment_applications 
        WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
        GROUP BY DATE_FORMAT(created_at, '%Y-%m')
        ORDER BY month");
    $overview_stats['enrollment_trends'] = $stmt->fetchAll();

    // Program distribution
    $stmt = $pdo->query("SELECT 
        program_type,
        COUNT(*) as count
        FROM children 
        WHERE status = 'active'
        GROUP BY program_type");
    $overview_stats['program_distribution'] = $stmt->fetchAll();

    // Payment statistics
    $stmt = $pdo->query("SELECT 
        payment_method,
        COUNT(*) as count,
        SUM(payment_amount) as total_amount
        FROM enrollment_applications 
        WHERE status = 'approved' AND payment_confirmed = 1
        GROUP BY payment_method");
    $overview_stats['payment_stats'] = $stmt->fetchAll();

} catch(PDOException $e) {
    $errors[] = "Database error: " . $e->getMessage();
}

// Helper functions
function calculateAttendanceRate($present_days, $total_records) {
    if ($total_records == 0) return 0;
    return round(($present_days / $total_records) * 100, 2);
}

function calculatePerformanceScore($attendance_rate, $activities_count) {
    return $attendance_rate + ($activities_count * 2);
}

// Page Actions
$page_actions = '
<div class="d-flex gap-2">
    <button class="btn btn-outline-primary" onclick="exportReport(\'pdf\')">
                                    <i class="fas fa-file-pdf me-1"></i>Export PDF
                                </button>
    <button class="btn btn-outline-success" onclick="exportReport(\'excel\')">
                                    <i class="fas fa-file-excel me-1"></i>Export Excel
                                </button>
    <button class="btn btn-outline-secondary" onclick="printReport()">
                                    <i class="fas fa-print me-1"></i>Print
                                </button>
</div>';
?>

                <!-- Error Messages -->
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        <strong>Errors occurred:</strong>
                        <ul class="mb-0 mt-2">
                            <?php foreach ($errors as $error): ?>
                                <li><?php echo htmlspecialchars($error); ?></li>
                            <?php endforeach; ?>
                        </ul>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <!-- Report Filters -->
<div class="card mb-4">
    <div class="card-header">
        <h5 class="mb-0">
            <i class="fas fa-filter text-primary me-2"></i>
            Report Filters
        </h5>
    </div>
    <div class="card-body">
                    <form method="GET" class="row g-3">
                        <div class="col-md-3">
                            <label class="form-label">Report Type</label>
                            <select name="type" class="form-select">
                                <option value="overview" <?php echo $report_type === 'overview' ? 'selected' : ''; ?>>Overview</option>
                                <option value="attendance" <?php echo $report_type === 'attendance' ? 'selected' : ''; ?>>Attendance</option>
                                <option value="activities" <?php echo $report_type === 'activities' ? 'selected' : ''; ?>>Activities</option>
                                <option value="staff" <?php echo $report_type === 'staff' ? 'selected' : ''; ?>>Staff Performance</option>
                    <option value="enrollments" <?php echo $report_type === 'enrollments' ? 'selected' : ''; ?>>Enrollments</option>
                    <option value="financial" <?php echo $report_type === 'financial' ? 'selected' : ''; ?>>Financial</option>
                            </select>
                        </div>
            <div class="col-md-2">
                            <label class="form-label">Start Date</label>
                <input type="date" name="start_date" class="form-control" value="<?php echo $start_date; ?>">
                        </div>
            <div class="col-md-2">
                            <label class="form-label">End Date</label>
                <input type="date" name="end_date" class="form-control" value="<?php echo $end_date; ?>">
                        </div>
                        <div class="col-md-3">
                <label class="form-label">Program</label>
                            <select name="program" class="form-select">
                                <option value="">All Programs</option>
                    <option value="early_childhood" <?php echo $program_filter === 'early_childhood' ? 'selected' : ''; ?>>Early Childhood Program</option>
                    <option value="elementary" <?php echo $program_filter === 'elementary' ? 'selected' : ''; ?>>Elementary Support Program</option>
                    <option value="older_children" <?php echo $program_filter === 'older_children' ? 'selected' : ''; ?>>Older Children Program</option>
                            </select>
                        </div>
            <div class="col-md-2">
                <label class="form-label">&nbsp;</label>
                <div class="d-grid">
                            <button type="submit" class="btn btn-primary">
                        <i class="fas fa-search me-1"></i>Generate Report
                            </button>
                </div>
                        </div>
                    </form>
    </div>
                </div>

<?php if ($report_type === 'overview'): ?>
<!-- Overview Report -->
                <div class="row mb-4">
    <!-- Key Metrics -->
    <div class="col-md-3 mb-3">
        <div class="metric-card success">
                            <i class="fas fa-child fa-2x mb-2"></i>
                            <h3><?php echo array_sum(array_column($overview_stats['children_by_program'], 'count')); ?></h3>
            <p>Total Children</p>
                        </div>
                    </div>
    <div class="col-md-3 mb-3">
        <div class="metric-card info">
                            <i class="fas fa-users fa-2x mb-2"></i>
                            <h3><?php echo $overview_stats['total_staff']; ?></h3>
            <p>Active Staff</p>
                        </div>
                    </div>
    <div class="col-md-3 mb-3">
                        <div class="metric-card warning">
                            <i class="fas fa-user-plus fa-2x mb-2"></i>
                            <h3><?php echo $overview_stats['monthly_enrollments']; ?></h3>
            <p>Monthly Enrollments</p>
                        </div>
                    </div>
    <div class="col-md-3 mb-3">
        <div class="metric-card primary">
                            <i class="fas fa-dollar-sign fa-2x mb-2"></i>
                            <h3>KSh <?php echo number_format($overview_stats['monthly_revenue']); ?></h3>
            <p>Monthly Revenue</p>
                        </div>
                    </div>
                </div>

                <!-- Charts Row -->
                <div class="row mb-4">
    <div class="col-md-6 mb-3">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="fas fa-chart-pie text-primary me-2"></i>
                    Program Distribution
                </h5>
            </div>
            <div class="card-body">
                <canvas id="programChart" height="300"></canvas>
            </div>
                        </div>
                    </div>
    <div class="col-md-6 mb-3">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="fas fa-chart-line text-success me-2"></i>
                    Enrollment Trends
                </h5>
            </div>
            <div class="card-body">
                <canvas id="enrollmentChart" height="300"></canvas>
            </div>
                        </div>
                    </div>
                </div>

<!-- Attendance Overview -->
                <div class="row mb-4">
    <div class="col-md-6 mb-3">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="fas fa-calendar-check text-info me-2"></i>
                    Attendance Overview
                </h5>
                        </div>
            <div class="card-body">
                <div class="row text-center">
                    <div class="col-4">
                        <h4 class="text-success"><?php echo $overview_stats['attendance']['present_days']; ?></h4>
                        <small class="text-muted">Present</small>
                    </div>
                    <div class="col-4">
                        <h4 class="text-warning"><?php echo $overview_stats['attendance']['late_days']; ?></h4>
                        <small class="text-muted">Late</small>
                    </div>
                    <div class="col-4">
                        <h4 class="text-danger"><?php echo $overview_stats['attendance']['absent_days']; ?></h4>
                        <small class="text-muted">Absent</small>
                    </div>
                </div>
                <div class="mt-3">
                    <div class="progress">
                        <?php 
                        $total_days = $overview_stats['attendance']['total_days'];
                        $present_rate = $total_days > 0 ? ($overview_stats['attendance']['present_days'] / $total_days) * 100 : 0;
                        ?>
                        <div class="progress-bar bg-success" style="width: <?php echo $present_rate; ?>%"></div>
                    </div>
                    <small class="text-muted">Attendance Rate: <?php echo round($present_rate, 1); ?>%</small>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-6 mb-3">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="fas fa-chart-bar text-warning me-2"></i>
                    Activity Distribution
                </h5>
            </div>
            <div class="card-body">
                <canvas id="activityChart" height="300"></canvas>
            </div>
                        </div>
                    </div>
                </div>

<!-- Staff Performance Table -->
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0">
            <i class="fas fa-user-tie text-primary me-2"></i>
            Staff Performance
                                </h5>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr>
                        <th>Staff Member</th>
                        <th>Position</th>
                        <th>Activities Conducted</th>
                        <th>Days Active</th>
                        <th>Children Attended</th>
                                                <th>Performance Score</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                    <?php if (!empty($overview_stats['staff_performance'])): ?>
                        <?php foreach ($overview_stats['staff_performance'] as $staff): ?>
                                                <tr>
                                                    <td>
                                    <strong><?php echo htmlspecialchars($staff['first_name'] . ' ' . $staff['last_name']); ?></strong>
                                                    </td>
                                <td><?php echo ucfirst($staff['position']); ?></td>
                                                    <td>
                                    <span class="badge bg-primary"><?php echo $staff['activities_conducted']; ?></span>
                                                    </td>
                                <td><?php echo $staff['days_active']; ?></td>
                                <td><?php echo $staff['children_attended']; ?></td>
                                                    <td>
                                                        <?php 
                                    $score = calculatePerformanceScore(0, $staff['activities_conducted']);
                                    $color = $score > 10 ? 'success' : ($score > 5 ? 'warning' : 'danger');
                                    ?>
                                    <span class="badge bg-<?php echo $color; ?>"><?php echo $score; ?></span>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="text-center text-muted">No staff performance data available</td>
                        </tr>
                    <?php endif; ?>
                                        </tbody>
                                    </table>
                        </div>
                    </div>
                </div>

                                <?php endif; ?>

<?php
// Page-specific scripts
$page_scripts = "
    <script>
        // Program Distribution Chart
        const programCtx = document.getElementById('programChart').getContext('2d');
        new Chart(programCtx, {
            type: 'doughnut',
            data: {
            labels: " . json_encode(array_column($overview_stats['program_distribution'] ?? [], 'program_type')) . ",
                datasets: [{
                data: " . json_encode(array_column($overview_stats['program_distribution'] ?? [], 'count')) . ",
                backgroundColor: ['#667eea', '#764ba2', '#f093fb'],
                borderWidth: 2,
                borderColor: '#fff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom'
                    }
                }
            }
        });

    // Enrollment Trends Chart
    const enrollmentCtx = document.getElementById('enrollmentChart').getContext('2d');
    new Chart(enrollmentCtx, {
            type: 'line',
            data: {
            labels: " . json_encode(array_column($overview_stats['enrollment_trends'] ?? [], 'month')) . ",
                datasets: [{
                label: 'Total Applications',
                data: " . json_encode(array_column($overview_stats['enrollment_trends'] ?? [], 'count')) . ",
                borderColor: '#667eea',
                backgroundColor: 'rgba(102, 126, 234, 0.1)',
                tension: 0.4
            }, {
                label: 'Approved',
                data: " . json_encode(array_column($overview_stats['enrollment_trends'] ?? [], 'approved_count')) . ",
                    borderColor: '#28a745',
                    backgroundColor: 'rgba(40, 167, 69, 0.1)',
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                    beginAtZero: true
                }
                }
            }
        });

        // Activity Distribution Chart
        const activityCtx = document.getElementById('activityChart').getContext('2d');
        new Chart(activityCtx, {
            type: 'bar',
            data: {
            labels: " . json_encode(array_column($overview_stats['activities'] ?? [], 'age_group')) . ",
                datasets: [{
                label: 'Activities Conducted',
                data: " . json_encode(array_column($overview_stats['activities'] ?? [], 'count')) . ",
                backgroundColor: '#ffc107',
                borderColor: '#e0a800',
                borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                    beginAtZero: true
                    }
                }
            }
        });

    function exportReport(type) {
        AdminUtils.showInfo('Export functionality will be implemented soon.');
        }

        function printReport() {
            window.print();
        }
    </script>
";

// Include footer
include 'includes/footer.php';
?> 