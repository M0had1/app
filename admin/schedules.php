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
$page_title = 'Schedule Management';
$page_description = 'Manage daily schedules, routines, and program timetables';
$page_icon = 'fas fa-clock';

// Include header
include 'includes/header.php';

// Handle form submissions
$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (isset($_POST['action'])) {
            switch ($_POST['action']) {
                case 'add':
                    $stmt = $pdo->prepare("INSERT INTO schedules (day_of_week, start_time, end_time, activity_type, description, staff_id, room_location) VALUES (?, ?, ?, ?, ?, ?, ?)");
                    $stmt->execute([
                        $_POST['day_of_week'],
                        $_POST['start_time'],
                        $_POST['end_time'],
                        $_POST['activity_type'],
                        $_POST['description'],
                        $_POST['staff_id'] ?: null,
                        $_POST['room_location']
                    ]);
                    $message = 'Schedule item added successfully!';
                    $message_type = 'success';
                    break;
                    
                case 'update':
                    $stmt = $pdo->prepare("UPDATE schedules SET day_of_week = ?, start_time = ?, end_time = ?, activity_type = ?, description = ?, staff_id = ?, room_location = ? WHERE id = ?");
                    $stmt->execute([
                        $_POST['day_of_week'],
                        $_POST['start_time'],
                        $_POST['end_time'],
                        $_POST['activity_type'],
                        $_POST['description'],
                        $_POST['staff_id'] ?: null,
                        $_POST['room_location'],
                        $_POST['schedule_id']
                    ]);
                    $message = 'Schedule updated successfully!';
                    $message_type = 'success';
                    break;
                    
                case 'delete':
                    $stmt = $pdo->prepare("DELETE FROM schedules WHERE id = ?");
                    $stmt->execute([$_POST['schedule_id']]);
                    $message = 'Schedule item deleted successfully!';
                    $message_type = 'success';
                    break;
            }
        }
    } catch(PDOException $e) {
        $message = 'Error: ' . $e->getMessage();
        $message_type = 'danger';
    }
}

// Get schedules data
$day_filter = $_GET['day'] ?? '';

$where_conditions = ["1=1"];
$params = [];

if ($day_filter) {
    $where_conditions[] = "s.day_of_week = ?";
    $params[] = $day_filter;
}

$where_clause = implode(' AND ', $where_conditions);

$stmt = $pdo->prepare("SELECT s.* FROM schedules s WHERE $where_clause ORDER BY s.day_of_week, s.start_time");
$stmt->execute($params);
$schedules = $stmt->fetchAll();

// Get staff for assignment
$stmt = $pdo->query("SELECT id, first_name, last_name, position FROM staff WHERE status = 'active' ORDER BY first_name, last_name");
$staff_members = $stmt->fetchAll();

// Get schedule statistics
$stmt = $pdo->query("SELECT 
    COUNT(*) as total_items,
    COUNT(DISTINCT day_of_week) as days_covered
    FROM schedules");
$schedule_stats = $stmt->fetchAll();

// Get daily schedule overview
$stmt = $pdo->query("SELECT 
    day_of_week,
    COUNT(*) as activities_count,
    SUM(TIME_TO_SEC(TIMEDIFF(end_time, start_time))) / 3600 as total_hours
    FROM schedules 
    GROUP BY day_of_week 
    ORDER BY FIELD(day_of_week, 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday')");
$daily_overview = $stmt->fetchAll();
?>

<!-- Page Actions -->
<?php
$page_actions = '
<div class="d-flex gap-2">
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addScheduleModal">
        <i class="fas fa-plus me-1"></i>Add Schedule Item
    </button>
    <button class="btn btn-outline-secondary" onclick="exportSchedule()">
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
    <div class="col-md-6 col-sm-12 mb-3">
        <div class="metric-card info">
            <i class="fas fa-calendar"></i>
            <h3><?php echo $schedule_stats[0]['total_items']; ?></h3>
            <p>Total Schedule Items</p>
            <small class="opacity-75"><?php echo $schedule_stats[0]['days_covered']; ?> days covered</small>
        </div>
    </div>
</div>

<!-- Daily Schedule Overview -->
<div class="row mb-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="fas fa-calendar-week text-success me-2"></i>
                    Weekly Schedule Overview
                </h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <?php foreach ($daily_overview as $day): ?>
                        <div class="col-md-3 col-sm-6 mb-3">
                            <div class="d-flex align-items-center p-3 bg-light rounded">
                                <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center me-3" style="width: 50px; height: 50px;">
                                    <i class="fas fa-calendar-day"></i>
                                </div>
                                <div>
                                    <h6 class="mb-1"><?php echo ucfirst($day['day_of_week']); ?></h6>
                                    <small class="text-muted">
                                        <?php echo $day['activities_count']; ?> activities
                                        <br><?php echo round($day['total_hours'], 1); ?> hours
                                    </small>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Filters -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" class="row g-3">
            <div class="col-md-4">
                <label class="form-label">Day Filter</label>
                <select name="day" class="form-select" onchange="this.form.submit()">
                    <option value="">All Days</option>
                    <option value="monday" <?php echo $day_filter === 'monday' ? 'selected' : ''; ?>>Monday</option>
                    <option value="tuesday" <?php echo $day_filter === 'tuesday' ? 'selected' : ''; ?>>Tuesday</option>
                    <option value="wednesday" <?php echo $day_filter === 'wednesday' ? 'selected' : ''; ?>>Wednesday</option>
                    <option value="thursday" <?php echo $day_filter === 'thursday' ? 'selected' : ''; ?>>Thursday</option>
                    <option value="friday" <?php echo $day_filter === 'friday' ? 'selected' : ''; ?>>Friday</option>
                    <option value="saturday" <?php echo $day_filter === 'saturday' ? 'selected' : ''; ?>>Saturday</option>
                    <option value="sunday" <?php echo $day_filter === 'sunday' ? 'selected' : ''; ?>>Sunday</option>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">&nbsp;</label>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-outline-primary" onclick="setFilter('', '')">
                        <i class="fas fa-undo me-1"></i>Clear Filters
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Schedule Table -->
<div class="card">
    <div class="card-header">
        <h5 class="mb-0">
            <i class="fas fa-clock text-primary me-2"></i>
            Schedule Items
        </h5>
    </div>
    <div class="card-body">
        <?php if (empty($schedules)): ?>
            <div class="text-center text-muted py-5">
                <i class="fas fa-clock fa-3x mb-3"></i>
                <h5>No schedule items found</h5>
                <p>Create schedule items to organize your daily routines.</p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover" id="scheduleTable">
                    <thead>
                        <tr>
                            <th>Day</th>
                            <th>Time</th>
                            <th>Activity</th>
                            <th>Staff</th>
                            <th>Location</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($schedules as $schedule): ?>
                            <tr>
                                <td>
                                    <span class="badge bg-info"><?php echo ucfirst($schedule['day_of_week'] ?? ''); ?></span>
                                </td>
                                <td>
                                    <strong><?php echo date('g:i A', strtotime($schedule['start_time'] ?? '00:00:00')); ?></strong>
                                    <br><small class="text-muted">to <?php echo date('g:i A', strtotime($schedule['end_time'] ?? '00:00:00')); ?></small>
                                    <br><small class="text-muted">
                                        <?php 
                                        $start = new DateTime($schedule['start_time'] ?? '00:00:00');
                                        $end = new DateTime($schedule['end_time'] ?? '00:00:00');
                                        $duration = $start->diff($end);
                                        echo $duration->format('%h hr %i min');
                                        ?>
                                    </small>
                                </td>
                                <td>
                                    <div>
                                        <?php
                                        $activity_colors = [
                                            'arrival' => 'primary',
                                            'breakfast' => 'warning',
                                            'circle_time' => 'info',
                                            'learning_centers' => 'success',
                                            'outdoor_play' => 'success',
                                            'lunch' => 'danger',
                                            'nap_time' => 'secondary',
                                            'snack' => 'warning',
                                            'free_play' => 'info',
                                            'story_time' => 'primary',
                                            'art' => 'info',
                                            'music' => 'success',
                                            'dismissal' => 'dark',
                                        ];
                                        $atype = $schedule['activity_type'] ?? '';
                                        $acolor = $activity_colors[$atype] ?? 'secondary';
                                        ?>
                                        <h6 class="mb-1">
                                            <span class="badge bg-<?php echo $acolor; ?>" data-bs-toggle="tooltip" title="<?php echo htmlspecialchars($atype); ?>">
                                                <i class="fas fa-star"></i> <?php echo ucfirst(str_replace('_', ' ', $atype)); ?>
                                            </span>
                                        </h6>
                                        <small class="text-muted" data-bs-toggle="tooltip" title="<?php echo htmlspecialchars($schedule['description'] ?? ''); ?>">
                                            <?php echo htmlspecialchars(mb_strimwidth($schedule['description'] ?? '', 0, 30, '...')); ?>
                                        </small>
                                    </div>
                                </td>
                                <td>
                                    <?php if (($schedule['staff_id'] ?? null)): ?>
                                        <div class="d-flex align-items-center">
                                            <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center me-2" style="width: 30px; height: 30px;">
                                                <i class="fas fa-user"></i>
                                            </div>
                                            <div>
                                                <small><?php echo htmlspecialchars($schedule['staff_id']); ?></small>
                                            </div>
                                        </div>
                                    <?php else: ?>
                                        <span class="badge bg-light text-muted"><i class="fas fa-user-slash"></i> Not assigned</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge bg-light text-dark" data-bs-toggle="tooltip" title="Room/Location">
                                        <i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($schedule['room_location'] ?? ''); ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="dropdown">
                                        <button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown">
                                            <i class="fas fa-ellipsis-v"></i>
                                        </button>
                                        <ul class="dropdown-menu">
                                            <li><a class="dropdown-item" href="#" onclick="editSchedule(<?php echo $schedule['id']; ?>)"><i class="fas fa-edit me-1"></i>Edit</a></li>
                                            <li><a class="dropdown-item text-danger" href="#" onclick="deleteSchedule(<?php echo $schedule['id']; ?>, '<?php echo htmlspecialchars($schedule['activity_type'] ?? ''); ?>')"><i class="fas fa-trash me-1"></i>Delete</a></li>
                                        </ul>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Add Schedule Modal -->
<div class="modal fade" id="addScheduleModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="fas fa-plus text-primary me-2"></i>
                    Add Schedule Item
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" data-validate>
                <div class="modal-body">
                    <input type="hidden" name="action" value="add">
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Day of Week *</label>
                                <select name="day_of_week" class="form-select" required>
                                    <option value="">Select Day</option>
                                    <option value="monday">Monday</option>
                                    <option value="tuesday">Tuesday</option>
                                    <option value="wednesday">Wednesday</option>
                                    <option value="thursday">Thursday</option>
                                    <option value="friday">Friday</option>
                                    <option value="saturday">Saturday</option>
                                    <option value="sunday">Sunday</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Start Time *</label>
                                <input type="time" name="start_time" class="form-control" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">End Time *</label>
                                <input type="time" name="end_time" class="form-control" required>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Activity Type *</label>
                                <select name="activity_type" class="form-select" required>
                                    <option value="">Select Activity</option>
                                    <option value="arrival">Arrival & Welcome</option>
                                    <option value="breakfast">Breakfast</option>
                                    <option value="circle_time">Circle Time</option>
                                    <option value="learning_centers">Learning Centers</option>
                                    <option value="outdoor_play">Outdoor Play</option>
                                    <option value="lunch">Lunch</option>
                                    <option value="nap_time">Nap Time</option>
                                    <option value="snack">Snack Time</option>
                                    <option value="free_play">Free Play</option>
                                    <option value="story_time">Story Time</option>
                                    <option value="art">Art & Crafts</option>
                                    <option value="music">Music & Movement</option>
                                    <option value="dismissal">Dismissal</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Assigned Staff</label>
                                <select name="staff_id" class="form-select">
                                    <option value="">Not Assigned</option>
                                    <?php foreach ($staff_members as $staff): ?>
                                        <option value="<?php echo $staff['id']; ?>">
                                            <?php echo htmlspecialchars($staff['first_name'] . ' ' . $staff['last_name'] . ' (' . ucfirst($staff['position']) . ')'); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Room/Location</label>
                                <input type="text" name="room_location" class="form-control" placeholder="e.g., Main Room, Playground, Art Center">
                            </div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea name="description" class="form-control" rows="3" placeholder="Detailed description of the activity..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save me-1"></i>Add Schedule Item
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php
// Page-specific scripts
$page_scripts = "
<script>
    function setFilter(program, day) {
        const url = new URL(window.location);
        if (day) url.searchParams.set('day', day);
        else url.searchParams.delete('day');
        window.location.href = url.toString();
    }
    
    function editSchedule(scheduleId) {
        // Implement edit functionality
        AdminUtils.showInfo('Edit functionality will be implemented soon.');
    }
    
    function deleteSchedule(scheduleId, activityType) {
        AdminUtils.confirmAction('Are you sure you want to delete the schedule item \"' + activityType + '\"?', function() {
            const form = document.createElement('form');
            form.method = 'POST';
            form.innerHTML = '<input type=\"hidden\" name=\"action\" value=\"delete\"><input type=\"hidden\" name=\"schedule_id\" value=\"' + scheduleId + '\">';
            document.body.appendChild(form);
            form.submit();
        });
    }
    
    function exportSchedule() {
        AdminUtils.exportTableToCSV('scheduleTable', 'schedule_data.csv');
    }
</script>
";

// Include footer
include 'includes/footer.php';
?> 