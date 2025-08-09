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
$page_title = 'Activities Management';
$page_description = 'Plan, create, and track educational activities and learning objectives';
$page_icon = 'fas fa-palette';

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
                    $stmt = $pdo->prepare("INSERT INTO activities (name, description, age_group, duration_minutes, materials_needed, learning_objectives, status) VALUES (?, ?, ?, ?, ?, ?, ?)");
                    $stmt->execute([
                        $_POST['title'],
                        $_POST['description'],
                        $_POST['age_group'],
                        $_POST['duration'],
                        $_POST['materials'] ?? null,
                        $_POST['learning_objectives'] ?? null,
                        'active'
                    ]);
                    
                    $activity_id = $pdo->lastInsertId();
                    
                    $message = 'Activity created successfully!';
                    $message_type = 'success';
                    break;
                    
                case 'update':
                    $stmt = $pdo->prepare("UPDATE activities SET name = ?, description = ?, age_group = ?, duration_minutes = ?, materials_needed = ?, learning_objectives = ?, status = ? WHERE id = ?");
                    $stmt->execute([
                        $_POST['title'],
                        $_POST['description'],
                        $_POST['age_group'],
                        $_POST['duration'],
                        $_POST['materials'] ?? null,
                        $_POST['learning_objectives'] ?? null,
                        $_POST['status'],
                        $_POST['activity_id']
                    ]);
                    $message = 'Activity updated successfully!';
                    $message_type = 'success';
                    break;
                    
                case 'delete':
                    $stmt = $pdo->prepare("DELETE FROM activities WHERE id = ?");
                    $stmt->execute([$_POST['activity_id']]);
                    $message = 'Activity deleted successfully!';
                    $message_type = 'success';
                    break;
            }
        }
    } catch(PDOException $e) {
        $message = 'Error: ' . $e->getMessage();
        $message_type = 'danger';
    }
}

// Get activities data
$search = $_GET['search'] ?? '';
$type_filter = $_GET['type'] ?? '';
$status_filter = $_GET['status'] ?? '';
$date_filter = $_GET['date'] ?? '';

$where_conditions = ["1=1"];
$params = [];

if ($search) {
    $where_conditions[] = "(a.name LIKE ? OR a.description LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($type_filter) {
    $where_conditions[] = "a.age_group = ?";
    $params[] = $type_filter;
}

if ($status_filter) {
    $where_conditions[] = "a.status = ?";
    $params[] = $status_filter;
}

if ($date_filter) {
    $where_conditions[] = "DATE(a.created_at) = ?";
    $params[] = $date_filter;
}

$where_clause = implode(' AND ', $where_conditions);

$stmt = $pdo->prepare("SELECT a.* FROM activities a WHERE $where_clause ORDER BY a.created_at DESC");
$stmt->execute($params);
$activities = $stmt->fetchAll();

// Get activity statistics
$stmt = $pdo->query("SELECT 
    age_group,
    COUNT(*) as count,
    AVG(duration_minutes) as avg_duration
    FROM activities 
    WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
    GROUP BY age_group");
$activity_stats = $stmt->fetchAll();

// Get recent activities for chart
$stmt = $pdo->query("SELECT 
    DATE(created_at) as activity_date,
    COUNT(*) as total_activities,
    COUNT(CASE WHEN status = 'active' THEN 1 END) as active
    FROM activities 
    WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
    GROUP BY DATE(created_at) 
    ORDER BY activity_date");
$recent_activities = $stmt->fetchAll();

// Get children for activity assignment
$stmt = $pdo->query("SELECT id, first_name, last_name, program_type FROM children WHERE status = 'active' ORDER BY first_name, last_name");
$children = $stmt->fetchAll();
?>

<!-- Page Actions -->
<?php
$page_actions = '
<div class="d-flex gap-2">
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addActivityModal">
        <i class="fas fa-plus me-1"></i>Create Activity
    </button>
    <button class="btn btn-outline-secondary" onclick="exportActivities()">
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
    <?php foreach ($activity_stats as $stat): ?>
        <div class="col-md-3 col-sm-6 mb-3">
            <div class="metric-card info">
                <i class="fas fa-palette"></i>
                <h3><?php echo $stat['count']; ?></h3>
                <p><?php echo ucfirst($stat['age_group']); ?> Activities</p>
                <small class="opacity-75">Avg: <?php echo round($stat['avg_duration']); ?> min</small>
            </div>
        </div>
    <?php endforeach; ?>
    <div class="col-md-3 col-sm-6 mb-3">
        <div class="metric-card success">
            <i class="fas fa-calendar-check"></i>
            <h3><?php echo array_sum(array_column($activity_stats, 'count')); ?></h3>
            <p>Total Activities (30 days)</p>
        </div>
    </div>
</div>

<!-- Activity Trends Chart -->
<div class="row mb-4">
    <div class="col-12">
        <div class="chart-container">
            <h5 class="mb-3">Recent Activity Trends</h5>
            <canvas id="activityTrendsChart"></canvas>
        </div>
    </div>
</div>

<!-- Filters -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" class="row g-3">
            <div class="col-md-3">
                <label class="form-label">Search</label>
                <input type="text" name="search" class="form-control" placeholder="Search activities..." value="<?php echo htmlspecialchars($search); ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label">Type</label>
                <select name="type" class="form-select">
                    <option value="">All Types</option>
                    <option value="early_childhood" <?php echo $type_filter === 'early_childhood' ? 'selected' : ''; ?>>Early Childhood (2-5 years)</option>
                    <option value="elementary" <?php echo $type_filter === 'elementary' ? 'selected' : ''; ?>>Elementary Support (6-8 years)</option>
                    <option value="older_children" <?php echo $type_filter === 'older_children' ? 'selected' : ''; ?>>Older Children (9-10 years)</option>
                    <option value="all" <?php echo $type_filter === 'all' ? 'selected' : ''; ?>>All Ages</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">Status</label>
                <select name="status" class="form-select">
                    <option value="">All Status</option>
                    <option value="active" <?php echo $status_filter === 'active' ? 'selected' : ''; ?>>Active</option>
                    <option value="inactive" <?php echo $status_filter === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                    <option value="planned" <?php echo $status_filter === 'planned' ? 'selected' : ''; ?>>Planned</option>
                    <option value="in_progress" <?php echo $status_filter === 'in_progress' ? 'selected' : ''; ?>>In Progress</option>
                    <option value="completed" <?php echo $status_filter === 'completed' ? 'selected' : ''; ?>>Completed</option>
                    <option value="cancelled" <?php echo $status_filter === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Date</label>
                <input type="date" name="date" class="form-control" value="<?php echo $date_filter; ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label">&nbsp;</label>
                <div class="d-grid">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-search me-1"></i>Filter
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Activities Table -->
<div class="card">
    <div class="card-header">
        <h5 class="mb-0">
            <i class="fas fa-palette text-primary me-2"></i>
            Activities List
        </h5>
    </div>
    <div class="card-body">
        <?php if (empty($activities)): ?>
            <div class="text-center text-muted py-5">
                <i class="fas fa-palette fa-3x mb-3"></i>
                <h5>No activities found</h5>
                <p>Create your first activity to get started.</p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover" id="activitiesTable">
                    <thead>
                        <tr>
                            <th>Activity</th>
                            <th>Age Group</th>
                            <th>Created By</th>
                            <th>Created Date</th>
                            <th>Duration</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($activities as $activity): ?>
                            <tr>
                                <td>
                                    <div>
                                        <h6 class="mb-1"><?php echo htmlspecialchars($activity['name']); ?></h6>
                                        <small class="text-muted"><?php echo htmlspecialchars(substr($activity['description'], 0, 100)) . (strlen($activity['description']) > 100 ? '...' : ''); ?></small>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge bg-info"><?php echo ucfirst(str_replace('_', ' ', $activity['age_group'])); ?></span>
                                    <br><small class="text-muted"><?php echo $activity['duration_minutes']; ?> minutes</small>
                                </td>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center me-2" style="width: 30px; height: 30px;">
                                            <i class="fas fa-user"></i>
                                        </div>
                                        <div>
                                            <small>Activity</small>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <?php echo date('M j, Y', strtotime($activity['created_at'])); ?>
                                    <br><small class="text-muted"><?php echo date('g:i A', strtotime($activity['created_at'])); ?></small>
                                </td>
                                <td>
                                    <?php echo $activity['duration_minutes']; ?> min
                                    <br><small class="text-muted"><?php echo ucfirst(str_replace('_', ' ', $activity['age_group'])); ?></small>
                                </td>
                                <td>
                                    <?php 
                                    $status_colors = [
                                        'active' => 'success',
                                        'inactive' => 'danger'
                                    ];
                                    $status_color = $status_colors[$activity['status']] ?? 'secondary';
                                    ?>
                                    <span class="badge bg-<?php echo $status_color; ?>">
                                        <?php echo ucfirst($activity['status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="btn-group" role="group">
                                        <button class="btn btn-sm btn-outline-primary" onclick="editActivity(<?php echo $activity['id']; ?>)">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button class="btn btn-sm btn-outline-info" onclick="viewActivity(<?php echo $activity['id']; ?>)">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                        <button class="btn btn-sm btn-outline-danger" onclick="deleteActivity(<?php echo $activity['id']; ?>, '<?php echo htmlspecialchars($activity['name']); ?>')">
                                            <i class="fas fa-trash"></i>
                                        </button>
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

<!-- Add Activity Modal -->
<div class="modal fade" id="addActivityModal" tabindex="-1">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="fas fa-plus text-primary me-2"></i>
                    Create New Activity
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" data-validate>
                <div class="modal-body">
                    <input type="hidden" name="action" value="add">
                    
                    <div class="row">
                        <div class="col-md-8">
                            <div class="mb-3">
                                <label class="form-label">Activity Name *</label>
                                <input type="text" name="title" class="form-control" required>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label class="form-label">Age Group *</label>
                                <select name="age_group" class="form-select" required>
                                    <option value="">Select Age Group</option>
                                    <option value="early_childhood">Early Childhood (2-5 years)</option>
                                    <option value="elementary">Elementary Support (6-8 years)</option>
                                    <option value="older_children">Older Children (9-10 years)</option>
                                    <option value="all">All Ages</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-12">
                    <div class="mb-3">
                        <label class="form-label">Description *</label>
                                <textarea name="description" class="form-control" rows="3" required></textarea>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Duration (minutes) *</label>
                                <input type="number" name="duration" class="form-control" min="15" max="180" value="30" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Status</label>
                                <select name="status" class="form-select">
                                    <option value="active">Active</option>
                                    <option value="inactive">Inactive</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Materials Needed</label>
                                <textarea name="materials" class="form-control" rows="2" placeholder="List materials required for this activity"></textarea>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Learning Objectives</label>
                                <textarea name="learning_objectives" class="form-control" rows="2" placeholder="What skills will children learn?"></textarea>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save me-1"></i>Create Activity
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
    // Activity Trends Chart
    const activityCtx = document.getElementById('activityTrendsChart').getContext('2d');
    new Chart(activityCtx, {
        type: 'bar',
        data: {
            labels: " . json_encode(array_column($recent_activities, 'activity_date')) . ",
            datasets: [{
                label: 'Total Activities',
                data: " . json_encode(array_column($recent_activities, 'total_activities')) . ",
                backgroundColor: '#667eea'
            }, {
                label: 'Active',
                data: " . json_encode(array_column($recent_activities, 'active')) . ",
                backgroundColor: '#28a745'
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
    
    let materialIndex = 1;
    let objectiveIndex = 1;
    
    function addMaterial() {
        const container = document.getElementById('materialsContainer');
        const newRow = document.createElement('div');
        newRow.className = 'row mb-2 material-row';
        newRow.innerHTML = `
            <div class='col-md-4'>
                <input type='text' name='materials[0][name]' class='form-control' placeholder='Material name'>
            </div>
            <div class='col-md-2'>
                <input type='number' name='materials[0][quantity]' class='form-control' placeholder='Qty'>
            </div>
            <div class='col-md-2'>
                <input type='text' name='materials[0][unit]' class='form-control' placeholder='Unit'>
            </div>
            <div class='col-md-2'>
                <input type='number' name='materials[0][cost]' class='form-control' step='0.01' placeholder='Cost'>
            </div>
            <div class='col-md-2'>
                <button type='button' class='btn btn-outline-danger btn-sm' onclick='removeMaterial(this)'>
                    <i class='fas fa-trash'></i>
                </button>
            </div>
        `;
        container.appendChild(newRow);
        materialIndex++;
    }
    
    function removeMaterial(button) {
        button.closest('.material-row').remove();
    }
    
    function addObjective() {
        const container = document.getElementById('objectivesContainer');
        const newRow = document.createElement('div');
        newRow.className = 'row mb-2 objective-row';
        newRow.innerHTML = `
            <div class='col-md-8'>
                <input type='text' name='objectives[0][text]' class='form-control' placeholder='Learning objective'>
            </div>
            <div class='col-md-3'>
                <select name='objectives[0][domain]' class='form-select'>
                    <option value='cognitive'>Cognitive</option>
                    <option value='physical'>Physical</option>
                    <option value='social'>Social</option>
                    <option value='emotional'>Emotional</option>
                    <option value='language'>Language</option>
                    <option value='creative'>Creative</option>
                </select>
            </div>
            <div class='col-md-1'>
                <button type='button' class='btn btn-outline-danger btn-sm' onclick='removeObjective(this)'>
                    <i class='fas fa-trash'></i>
                </button>
            </div>
        `;
        container.appendChild(newRow);
        objectiveIndex++;
    }
    
    function removeObjective(button) {
        button.closest('.objective-row').remove();
    }
    
    function editActivity(activityId) {
        // Implement edit functionality
        AdminUtils.showInfo('Edit functionality will be implemented soon.');
    }
    
    function viewActivity(activityId) {
        // Implement view functionality
        AdminUtils.showInfo('View functionality will be implemented soon.');
    }
    
    function deleteActivity(activityId, activityTitle) {
        AdminUtils.confirmAction('Are you sure you want to delete \"' + activityTitle + '\"?', function() {
            const form = document.createElement('form');
            form.method = 'POST';
            form.innerHTML = '<input type=\"hidden\" name=\"action\" value=\"delete\"><input type=\"hidden\" name=\"activity_id\" value=\"' + activityId + '\">';
            document.body.appendChild(form);
            form.submit();
        });
    }
    
    function exportActivities() {
        AdminUtils.exportTableToCSV('activitiesTable', 'activities_data.csv');
    }
</script>
";

// Include footer
include 'includes/footer.php';
?> 