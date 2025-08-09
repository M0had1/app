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

// Get assigned children
$stmt = $pdo->prepare("SELECT * FROM children WHERE status = 'active' ORDER BY first_name");
$stmt->execute();
$assignedChildren = $stmt->fetchAll();

// Get selected child
$selectedChild = null;
if (isset($_GET['child']) && !empty($_GET['child'])) {
    $stmt = $pdo->prepare("SELECT * FROM children WHERE id = ? AND status = 'active'");
    $stmt->execute([$_GET['child']]);
    $selectedChild = $stmt->fetch();
}

// Generate sample report data
function generateReportData($childId) {
    return [
        'attendance' => [
            'total_days' => 22,
            'present_days' => 20,
            'absent_days' => 2,
            'attendance_rate' => 90.9
        ],
        'activities' => [
            'total_activities' => 45,
            'art_activities' => 12,
            'music_activities' => 8,
            'outdoor_activities' => 10,
            'story_activities' => 15
        ],
        'development' => [
            'social_skills' => 'Excellent',
            'motor_skills' => 'Good',
            'language_skills' => 'Very Good',
            'cognitive_skills' => 'Excellent',
            'emotional_skills' => 'Good'
        ],
        'monthly_progress' => [
            ['month' => 'Oct', 'attendance' => 85, 'activities' => 8],
            ['month' => 'Nov', 'attendance' => 88, 'activities' => 12],
            ['month' => 'Dec', 'attendance' => 91, 'activities' => 15]
        ]
    ];
}

$reportData = [];
if ($selectedChild) {
    $reportData = generateReportData($selectedChild['id']);
}

// Get current month and year
$currentMonth = date('F Y');
$currentYear = date('Y');
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports - Staff Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
        .report-card {
            background: #fff;
            border-radius: 18px;
            box-shadow: 0 2px 10px rgba(102,126,234,0.08);
            transition: transform 0.3s cubic-bezier(.4,2,.6,1), box-shadow 0.3s;
            animation: fadeInUp 1.1s;
        }
        .report-card:hover {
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
        .stat-card {
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            transition: transform 0.2s;
        }
        .stat-card:hover {
            transform: translateY(-2px);
        }
        .child-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: #3498db;
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
        }
        .progress-ring {
            width: 120px;
            height: 120px;
            margin: 0 auto;
        }
        .skill-level {
            padding: 3px 8px;
            border-radius: 10px;
            font-size: 0.8rem;
            font-weight: bold;
        }
        .level-excellent { background: #2ecc71; color: white; }
        .level-very-good { background: #27ae60; color: white; }
        .level-good { background: #f39c12; color: white; }
        .level-fair { background: #e67e22; color: white; }
        .level-needs-improvement { background: #e74c3c; color: white; }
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
                        <a class="nav-link active" href="reports.php">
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
                            <h2>Reports & Analytics</h2>
                            <p class="text-muted">View detailed reports and progress tracking</p>
                        </div>
                        <div class="d-flex gap-2">
                            <button class="btn btn-outline-primary" onclick="exportReport()">
                                <i class="fas fa-download me-2"></i>Export Report
                            </button>
                            <button class="btn btn-primary" onclick="printReport()">
                                <i class="fas fa-print me-2"></i>Print Report
                            </button>
                        </div>
                    </div>

                    <!-- Child Selection -->
                    <div class="card mb-4">
                        <div class="card-header">
                            <h5 class="mb-0">Select Child for Report</h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-3 mb-2">
                                    <a href="?child=" class="text-decoration-none">
                                        <div class="card <?php echo !$selectedChild ? 'border-primary' : ''; ?>">
                                            <div class="card-body text-center">
                                                <i class="fas fa-users text-primary mb-2" style="font-size: 2rem;"></i>
                                                <h6>All Children</h6>
                                            </div>
                                        </div>
                                    </a>
                                </div>
                                <?php foreach ($assignedChildren as $child): ?>
                                    <div class="col-md-3 mb-2">
                                        <a href="?child=<?php echo $child['id']; ?>" class="text-decoration-none">
                                            <div class="card <?php echo ($selectedChild && $selectedChild['id'] == $child['id']) ? 'border-primary' : ''; ?>">
                                                <div class="card-body text-center">
                                                    <div class="child-avatar mx-auto mb-2">
                                                        <?php echo strtoupper(substr($child['first_name'], 0, 1)); ?>
                                                    </div>
                                                    <h6><?php echo htmlspecialchars($child['first_name']); ?></h6>
                                                </div>
                                            </div>
                                        </a>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>

                    <?php if ($selectedChild): ?>
                        <!-- Report Header -->
                        <div class="card mb-4">
                            <div class="card-body">
                                <div class="row align-items-center">
                                    <div class="col-md-8">
                                        <h4><?php echo htmlspecialchars($selectedChild['first_name'] . ' ' . $selectedChild['last_name']); ?> - Progress Report</h4>
                                        <p class="text-muted mb-0">
                                            <?php echo ucfirst($selectedChild['program_type']); ?> Program | 
                                            Report Period: <?php echo $currentMonth; ?>
                                        </p>
                                    </div>
                                    <div class="col-md-4 text-end">
                                        <div class="child-avatar mx-auto" style="width: 80px; height: 80px; font-size: 2rem;">
                                            <?php echo strtoupper(substr($selectedChild['first_name'], 0, 1)); ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Key Statistics -->
                        <div class="row mb-4">
                            <div class="col-md-3 mb-3">
                                <div class="stat-card p-3 text-center">
                                    <i class="fas fa-calendar-check text-success" style="font-size: 2rem;"></i>
                                    <h4 class="mt-2"><?php echo $reportData['attendance']['attendance_rate']; ?>%</h4>
                                    <p class="text-muted mb-0">Attendance Rate</p>
                                </div>
                            </div>
                            <div class="col-md-3 mb-3">
                                <div class="stat-card p-3 text-center">
                                    <i class="fas fa-palette text-primary" style="font-size: 2rem;"></i>
                                    <h4 class="mt-2"><?php echo $reportData['activities']['total_activities']; ?></h4>
                                    <p class="text-muted mb-0">Activities Completed</p>
                                </div>
                            </div>
                            <div class="col-md-3 mb-3">
                                <div class="stat-card p-3 text-center">
                                    <i class="fas fa-star text-warning" style="font-size: 2rem;"></i>
                                    <h4 class="mt-2">4.2</h4>
                                    <p class="text-muted mb-0">Average Rating</p>
                                </div>
                            </div>
                            <div class="col-md-3 mb-3">
                                <div class="stat-card p-3 text-center">
                                    <i class="fas fa-trophy text-info" style="font-size: 2rem;"></i>
                                    <h4 class="mt-2">3</h4>
                                    <p class="text-muted mb-0">Achievements</p>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <!-- Attendance Chart -->
                            <div class="col-lg-6 mb-4">
                                <div class="report-card p-4">
                                    <h5 class="mb-3">Attendance Overview</h5>
                                    <canvas id="attendanceChart" width="400" height="200"></canvas>
                                    <div class="row mt-3">
                                        <div class="col-6 text-center">
                                            <h6 class="text-success"><?php echo $reportData['attendance']['present_days']; ?></h6>
                                            <small class="text-muted">Present Days</small>
                                        </div>
                                        <div class="col-6 text-center">
                                            <h6 class="text-danger"><?php echo $reportData['attendance']['absent_days']; ?></h6>
                                            <small class="text-muted">Absent Days</small>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Activity Distribution -->
                            <div class="col-lg-6 mb-4">
                                <div class="report-card p-4">
                                    <h5 class="mb-3">Activity Distribution</h5>
                                    <canvas id="activityChart" width="400" height="200"></canvas>
                                    <div class="mt-3">
                                        <div class="d-flex justify-content-between mb-1">
                                            <span>Art Activities</span>
                                            <span><?php echo $reportData['activities']['art_activities']; ?></span>
                                        </div>
                                        <div class="d-flex justify-content-between mb-1">
                                            <span>Music Activities</span>
                                            <span><?php echo $reportData['activities']['music_activities']; ?></span>
                                        </div>
                                        <div class="d-flex justify-content-between mb-1">
                                            <span>Outdoor Activities</span>
                                            <span><?php echo $reportData['activities']['outdoor_activities']; ?></span>
                                        </div>
                                        <div class="d-flex justify-content-between">
                                            <span>Story Activities</span>
                                            <span><?php echo $reportData['activities']['story_activities']; ?></span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Development Assessment -->
                        <div class="card mb-4">
                            <div class="card-header">
                                <h5 class="mb-0">Development Assessment</h5>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="d-flex justify-content-between align-items-center mb-3">
                                            <span>Social Skills</span>
                                            <span class="skill-level level-<?php echo strtolower(str_replace(' ', '-', $reportData['development']['social_skills'])); ?>">
                                                <?php echo $reportData['development']['social_skills']; ?>
                                            </span>
                                        </div>
                                        <div class="d-flex justify-content-between align-items-center mb-3">
                                            <span>Motor Skills</span>
                                            <span class="skill-level level-<?php echo strtolower(str_replace(' ', '-', $reportData['development']['motor_skills'])); ?>">
                                                <?php echo $reportData['development']['motor_skills']; ?>
                                            </span>
                                        </div>
                                        <div class="d-flex justify-content-between align-items-center mb-3">
                                            <span>Language Skills</span>
                                            <span class="skill-level level-<?php echo strtolower(str_replace(' ', '-', $reportData['development']['language_skills'])); ?>">
                                                <?php echo $reportData['development']['language_skills']; ?>
                                            </span>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="d-flex justify-content-between align-items-center mb-3">
                                            <span>Cognitive Skills</span>
                                            <span class="skill-level level-<?php echo strtolower(str_replace(' ', '-', $reportData['development']['cognitive_skills'])); ?>">
                                                <?php echo $reportData['development']['cognitive_skills']; ?>
                                            </span>
                                        </div>
                                        <div class="d-flex justify-content-between align-items-center mb-3">
                                            <span>Emotional Skills</span>
                                            <span class="skill-level level-<?php echo strtolower(str_replace(' ', '-', $reportData['development']['emotional_skills'])); ?>">
                                                <?php echo $reportData['development']['emotional_skills']; ?>
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Monthly Progress Chart -->
                        <div class="card mb-4">
                            <div class="card-header">
                                <h5 class="mb-0">Monthly Progress</h5>
                            </div>
                            <div class="card-body">
                                <canvas id="progressChart" width="400" height="200"></canvas>
                            </div>
                        </div>

                        <!-- Recommendations -->
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0">Recommendations & Next Steps</h5>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6">
                                        <h6>Strengths</h6>
                                        <ul>
                                            <li>Excellent social interaction with peers</li>
                                            <li>Strong creative expression in art activities</li>
                                            <li>Good listening skills during story time</li>
                                            <li>Consistent attendance and participation</li>
                                        </ul>
                                    </div>
                                    <div class="col-md-6">
                                        <h6>Areas for Growth</h6>
                                        <ul>
                                            <li>Continue developing fine motor skills</li>
                                            <li>Encourage more independent problem-solving</li>
                                            <li>Practice number recognition activities</li>
                                            <li>Work on following multi-step directions</li>
                                        </ul>
                                    </div>
                                </div>
                                <div class="mt-3">
                                    <h6>Next Steps</h6>
                                    <p>Continue with current curriculum while incorporating more hands-on activities to strengthen fine motor skills. Consider introducing more structured math activities to build number recognition.</p>
                                </div>
                            </div>
                        </div>
                    <?php else: ?>
                        <!-- Overview for All Children -->
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0">Overview Report - All Children</h5>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6">
                                        <h6>Class Statistics</h6>
                                        <ul>
                                            <li>Total Children: <?php echo count($assignedChildren); ?></li>
                                            <li>Average Attendance Rate: 92%</li>
                                            <li>Activities Completed This Month: 45</li>
                                            <li>Parent Communication Score: 4.5/5</li>
                                        </ul>
                                    </div>
                                    <div class="col-md-6">
                                        <h6>Program Distribution</h6>
                                        <ul>
                                                                    <li>Early Childhood Program: 5 children</li>
                        <li>Elementary Support Program: 3 children</li>
                        <li>Older Children Program: 2 children</li>
                                        </ul>
                                    </div>
                                </div>
                                <div class="mt-3">
                                    <p class="text-muted">Select a specific child above to view detailed individual reports.</p>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Attendance Chart
        const attendanceCtx = document.getElementById('attendanceChart').getContext('2d');
        new Chart(attendanceCtx, {
            type: 'doughnut',
            data: {
                labels: ['Present', 'Absent'],
                datasets: [{
                    data: [<?php echo $selectedChild ? $reportData['attendance']['present_days'] : 20; ?>, <?php echo $selectedChild ? $reportData['attendance']['absent_days'] : 2; ?>],
                    backgroundColor: ['#2ecc71', '#e74c3c']
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'bottom'
                    }
                }
            }
        });

        // Activity Chart
        const activityCtx = document.getElementById('activityChart').getContext('2d');
        new Chart(activityCtx, {
            type: 'bar',
            data: {
                labels: ['Art', 'Music', 'Outdoor', 'Story'],
                datasets: [{
                    label: 'Activities',
                    data: [<?php echo $selectedChild ? $reportData['activities']['art_activities'] : 12; ?>, <?php echo $selectedChild ? $reportData['activities']['music_activities'] : 8; ?>, <?php echo $selectedChild ? $reportData['activities']['outdoor_activities'] : 10; ?>, <?php echo $selectedChild ? $reportData['activities']['story_activities'] : 15; ?>],
                    backgroundColor: ['#e74c3c', '#9b59b6', '#2ecc71', '#3498db']
                }]
            },
            options: {
                responsive: true,
                scales: {
                    y: {
                        beginAtZero: true
                    }
                }
            }
        });

        // Progress Chart
        const progressCtx = document.getElementById('progressChart').getContext('2d');
        new Chart(progressCtx, {
            type: 'line',
            data: {
                labels: ['Oct', 'Nov', 'Dec'],
                datasets: [{
                    label: 'Attendance Rate (%)',
                    data: [85, 88, 91],
                    borderColor: '#3498db',
                    backgroundColor: 'rgba(52, 152, 219, 0.1)',
                    tension: 0.4
                }, {
                    label: 'Activities Completed',
                    data: [8, 12, 15],
                    borderColor: '#2ecc71',
                    backgroundColor: 'rgba(46, 204, 113, 0.1)',
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                scales: {
                    y: {
                        beginAtZero: true
                    }
                }
            }
        });

        function exportReport() {
            alert('Exporting report...');
        }

        function printReport() {
            window.print();
        }
    </script>
</body>
</html> 