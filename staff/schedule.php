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

// Generate sample staff schedule
function generateStaffSchedule($staffId) {
    return [
        'monday' => [
            ['time' => '07:30-08:00', 'activity' => 'Arrival & Setup', 'location' => 'Main Room'],
            ['time' => '08:00-09:00', 'activity' => 'Morning Circle', 'location' => 'Circle Area'],
            ['time' => '09:00-10:00', 'activity' => 'Art Activity', 'location' => 'Art Center'],
            ['time' => '10:00-10:30', 'activity' => 'Snack Time', 'location' => 'Dining Area'],
            ['time' => '10:30-11:30', 'activity' => 'Outdoor Play', 'location' => 'Playground'],
            ['time' => '11:30-12:30', 'activity' => 'Lunch', 'location' => 'Dining Area'],
            ['time' => '12:30-14:30', 'activity' => 'Nap Time', 'location' => 'Nap Room'],
            ['time' => '14:30-15:00', 'activity' => 'Wake Up & Snack', 'location' => 'Dining Area'],
            ['time' => '15:00-16:00', 'activity' => 'Story Time', 'location' => 'Reading Corner'],
            ['time' => '16:00-17:00', 'activity' => 'Free Play', 'location' => 'Main Room'],
            ['time' => '17:00-17:30', 'activity' => 'Cleanup & Dismissal', 'location' => 'Main Room']
        ],
        'tuesday' => [
            ['time' => '07:30-08:00', 'activity' => 'Arrival & Setup', 'location' => 'Main Room'],
            ['time' => '08:00-09:00', 'activity' => 'Morning Circle', 'location' => 'Circle Area'],
            ['time' => '09:00-10:00', 'activity' => 'Music & Movement', 'location' => 'Music Room'],
            ['time' => '10:00-10:30', 'activity' => 'Snack Time', 'location' => 'Dining Area'],
            ['time' => '10:30-11:30', 'activity' => 'Indoor Games', 'location' => 'Main Room'],
            ['time' => '11:30-12:30', 'activity' => 'Lunch', 'location' => 'Dining Area'],
            ['time' => '12:30-14:30', 'activity' => 'Nap Time', 'location' => 'Nap Room'],
            ['time' => '14:30-15:00', 'activity' => 'Wake Up & Snack', 'location' => 'Dining Area'],
            ['time' => '15:00-16:00', 'activity' => 'Science Activity', 'location' => 'Science Center'],
            ['time' => '16:00-17:00', 'activity' => 'Free Play', 'location' => 'Main Room'],
            ['time' => '17:00-17:30', 'activity' => 'Cleanup & Dismissal', 'location' => 'Main Room']
        ],
        'wednesday' => [
            ['time' => '07:30-08:00', 'activity' => 'Arrival & Setup', 'location' => 'Main Room'],
            ['time' => '08:00-09:00', 'activity' => 'Morning Circle', 'location' => 'Circle Area'],
            ['time' => '09:00-10:00', 'activity' => 'Math Activities', 'location' => 'Math Center'],
            ['time' => '10:00-10:30', 'activity' => 'Snack Time', 'location' => 'Dining Area'],
            ['time' => '10:30-11:30', 'activity' => 'Outdoor Play', 'location' => 'Playground'],
            ['time' => '11:30-12:30', 'activity' => 'Lunch', 'location' => 'Dining Area'],
            ['time' => '12:30-14:30', 'activity' => 'Nap Time', 'location' => 'Nap Room'],
            ['time' => '14:30-15:00', 'activity' => 'Wake Up & Snack', 'location' => 'Dining Area'],
            ['time' => '15:00-16:00', 'activity' => 'Cooking Activity', 'location' => 'Kitchen'],
            ['time' => '16:00-17:00', 'activity' => 'Free Play', 'location' => 'Main Room'],
            ['time' => '17:00-17:30', 'activity' => 'Cleanup & Dismissal', 'location' => 'Main Room']
        ],
        'thursday' => [
            ['time' => '07:30-08:00', 'activity' => 'Arrival & Setup', 'location' => 'Main Room'],
            ['time' => '08:00-09:00', 'activity' => 'Morning Circle', 'location' => 'Circle Area'],
            ['time' => '09:00-10:00', 'activity' => 'Language Activities', 'location' => 'Language Center'],
            ['time' => '10:00-10:30', 'activity' => 'Snack Time', 'location' => 'Dining Area'],
            ['time' => '10:30-11:30', 'activity' => 'Indoor Games', 'location' => 'Main Room'],
            ['time' => '11:30-12:30', 'activity' => 'Lunch', 'location' => 'Dining Area'],
            ['time' => '12:30-14:30', 'activity' => 'Nap Time', 'location' => 'Nap Room'],
            ['time' => '14:30-15:00', 'activity' => 'Wake Up & Snack', 'location' => 'Dining Area'],
            ['time' => '15:00-16:00', 'activity' => 'Dramatic Play', 'location' => 'Drama Center'],
            ['time' => '16:00-17:00', 'activity' => 'Free Play', 'location' => 'Main Room'],
            ['time' => '17:00-17:30', 'activity' => 'Cleanup & Dismissal', 'location' => 'Main Room']
        ],
        'friday' => [
            ['time' => '07:30-08:00', 'activity' => 'Arrival & Setup', 'location' => 'Main Room'],
            ['time' => '08:00-09:00', 'activity' => 'Morning Circle', 'location' => 'Circle Area'],
            ['time' => '09:00-10:00', 'activity' => 'Special Activity', 'location' => 'Main Room'],
            ['time' => '10:00-10:30', 'activity' => 'Snack Time', 'location' => 'Dining Area'],
            ['time' => '10:30-11:30', 'activity' => 'Outdoor Play', 'location' => 'Playground'],
            ['time' => '11:30-12:30', 'activity' => 'Lunch', 'location' => 'Dining Area'],
            ['time' => '12:30-14:30', 'activity' => 'Nap Time', 'location' => 'Nap Room'],
            ['time' => '14:30-15:00', 'activity' => 'Wake Up & Snack', 'location' => 'Dining Area'],
            ['time' => '15:00-16:00', 'activity' => 'Show & Tell', 'location' => 'Circle Area'],
            ['time' => '16:00-17:00', 'activity' => 'Free Play', 'location' => 'Main Room'],
            ['time' => '17:00-17:30', 'activity' => 'Cleanup & Dismissal', 'location' => 'Main Room']
        ]
    ];
}

$staffSchedule = generateStaffSchedule($_SESSION['staff_id']);

// Get current day
$currentDay = strtolower(date('l'));
$days = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday'];

// Get today's schedule
$todaySchedule = $staffSchedule[$currentDay] ?? [];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Schedule - Staff Portal</title>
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
                        <a class="nav-link active" href="schedule.php">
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
                            <h2>My Schedule</h2>
                            <p class="text-muted"><?php echo htmlspecialchars($_SESSION['staff_name']); ?> - <?php echo htmlspecialchars($_SESSION['staff_position']); ?></p>
                        </div>
                        <div class="text-end">
                            <small class="text-muted"><?php echo date('l, F j, Y'); ?></small>
                        </div>
                    </div>

                    <!-- Today's Overview -->
                    <div class="row mb-4">
                        <div class="col-md-3 mb-3">
                            <div class="schedule-card p-3 text-center">
                                <i class="fas fa-clock text-primary" style="font-size: 2rem;"></i>
                                <h4 class="mt-2"><?php echo count($todaySchedule); ?></h4>
                                <p class="text-muted mb-0">Today's Activities</p>
                            </div>
                        </div>
                        <div class="col-md-3 mb-3">
                            <div class="schedule-card p-3 text-center">
                                <i class="fas fa-child text-success" style="font-size: 2rem;"></i>
                                <h4 class="mt-2"><?php echo count($assignedChildren); ?></h4>
                                <p class="text-muted mb-0">Children Assigned</p>
                            </div>
                        </div>
                        <div class="col-md-3 mb-3">
                            <div class="schedule-card p-3 text-center">
                                <i class="fas fa-calendar-check text-warning" style="font-size: 2rem;"></i>
                                <h4 class="mt-2">10:00</h4>
                                <p class="text-muted mb-0">Next Activity</p>
                            </div>
                        </div>
                        <div class="col-md-3 mb-3">
                            <div class="schedule-card p-3 text-center">
                                <i class="fas fa-hourglass-half text-info" style="font-size: 2rem;"></i>
                                <h4 class="mt-2">9.5 hrs</h4>
                                <p class="text-muted mb-0">Work Hours</p>
                            </div>
                        </div>
                    </div>

                    <!-- Day Navigation -->
                    <div class="card mb-4">
                        <div class="card-header">
                            <h5 class="mb-0">Weekly Schedule</h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <?php foreach ($days as $day): ?>
                                    <div class="col mb-2">
                                        <div class="day-tab p-3 text-center rounded <?php echo $day === $currentDay ? 'active' : ''; ?>" 
                                             onclick="showDay('<?php echo $day; ?>')">
                                            <h6 class="mb-1"><?php echo ucfirst($day); ?></h6>
                                            <small><?php echo count($staffSchedule[$day] ?? []); ?> activities</small>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Schedule Display -->
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">
                                <i class="fas fa-calendar-day me-2"></i>
                                <span id="currentDayTitle"><?php echo ucfirst($currentDay); ?></span> Schedule
                            </h5>
                        </div>
                        <div class="card-body">
                            <div id="scheduleContent">
                                <?php if (empty($todaySchedule)): ?>
                                    <div class="text-center py-5">
                                        <i class="fas fa-calendar-times text-muted" style="font-size: 4rem;"></i>
                                        <h4 class="mt-3 text-muted">No Schedule</h4>
                                        <p class="text-muted">No activities scheduled for this day.</p>
                                    </div>
                                <?php else: ?>
                                    <?php foreach ($todaySchedule as $index => $activity): ?>
                                        <div class="time-slot <?php echo $index === 2 ? 'current' : ($index < 2 ? 'completed' : ''); ?>">
                                            <div class="d-flex justify-content-between align-items-center">
                                                <div class="flex-grow-1">
                                                    <h6 class="mb-1"><?php echo htmlspecialchars($activity['activity']); ?></h6>
                                                    <p class="mb-1 text-muted">
                                                        <i class="fas fa-clock me-1"></i>
                                                        <?php echo $activity['time']; ?>
                                                    </p>
                                                    <small class="text-muted">
                                                        <i class="fas fa-map-marker-alt me-1"></i>
                                                        <?php echo htmlspecialchars($activity['location']); ?>
                                                    </small>
                                                </div>
                                                <div class="flex-shrink-0">
                                                    <?php if ($index === 2): ?>
                                                        <span class="badge bg-warning">Current</span>
                                                    <?php elseif ($index < 2): ?>
                                                        <span class="badge bg-secondary">Completed</span>
                                                    <?php else: ?>
                                                        <span class="badge bg-primary">Upcoming</span>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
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
                                    <button class="btn btn-primary w-100" onclick="markActivityComplete()">
                                        <i class="fas fa-check me-2"></i>Mark Complete
                                    </button>
                                </div>
                                <div class="col-md-3 mb-2">
                                    <button class="btn btn-success w-100" onclick="startNextActivity()">
                                        <i class="fas fa-play me-2"></i>Start Next
                                    </button>
                                </div>
                                <div class="col-md-3 mb-2">
                                    <button class="btn btn-info w-100" onclick="viewFullSchedule()">
                                        <i class="fas fa-calendar-alt me-2"></i>Full Schedule
                                    </button>
                                </div>
                                <div class="col-md-3 mb-2">
                                    <button class="btn btn-warning w-100" onclick="requestTimeOff()">
                                        <i class="fas fa-calendar-minus me-2"></i>Request Time Off
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const scheduleData = <?php echo json_encode($staffSchedule); ?>;

        function showDay(day) {
            // Update active tab
            document.querySelectorAll('.day-tab').forEach(tab => {
                tab.classList.remove('active');
            });
            event.target.closest('.day-tab').classList.add('active');

            // Update title
            document.getElementById('currentDayTitle').textContent = day.charAt(0).toUpperCase() + day.slice(1);

            // Update schedule content
            const schedule = scheduleData[day] || [];
            const content = document.getElementById('scheduleContent');

            if (schedule.length === 0) {
                content.innerHTML = `
                    <div class="text-center py-5">
                        <i class="fas fa-calendar-times text-muted" style="font-size: 4rem;"></i>
                        <h4 class="mt-3 text-muted">No Schedule</h4>
                        <p class="text-muted">No activities scheduled for this day.</p>
                    </div>
                `;
            } else {
                let html = '';
                schedule.forEach((activity, index) => {
                    const isCurrent = day === '<?php echo $currentDay; ?>' && index === 2;
                    const isCompleted = day === '<?php echo $currentDay; ?>' && index < 2;
                    const statusClass = isCurrent ? 'current' : (isCompleted ? 'completed' : '');
                    const statusBadge = isCurrent ? 'Current' : (isCompleted ? 'Completed' : 'Upcoming');
                    const badgeClass = isCurrent ? 'bg-warning' : (isCompleted ? 'bg-secondary' : 'bg-primary');

                    html += `
                        <div class="time-slot ${statusClass}">
                            <div class="d-flex justify-content-between align-items-center">
                                <div class="flex-grow-1">
                                    <h6 class="mb-1">${activity.activity}</h6>
                                    <p class="mb-1 text-muted">
                                        <i class="fas fa-clock me-1"></i>
                                        ${activity.time}
                                    </p>
                                    <small class="text-muted">
                                        <i class="fas fa-map-marker-alt me-1"></i>
                                        ${activity.location}
                                    </small>
                                </div>
                                <div class="flex-shrink-0">
                                    <span class="badge ${badgeClass}">${statusBadge}</span>
                                </div>
                            </div>
                        </div>
                    `;
                });
                content.innerHTML = html;
            }
        }

        function markActivityComplete() {
            alert('Marking current activity as complete...');
        }

        function startNextActivity() {
            alert('Starting next activity...');
        }

        function viewFullSchedule() {
            alert('Opening full schedule view...');
        }

        function requestTimeOff() {
            alert('Opening time off request form...');
        }
    </script>
</body>
</html> 