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
$page_title = 'Staff Management';
$page_description = 'Manage staff records, positions, class assignments, and performance tracking';
$page_icon = 'fas fa-users';

// Include header
include 'includes/header.php';

// Handle form submissions
$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Debug: Log POST data
    error_log("=== STAFF FORM SUBMISSION DEBUG ===");
    error_log("POST data received: " . print_r($_POST, true));
    error_log("Request method: " . $_SERVER['REQUEST_METHOD']);
    
    try {
        if (isset($_POST['action'])) {
            error_log("Action: " . $_POST['action']);
            
            switch ($_POST['action']) {
                case 'add':
                    error_log("Processing ADD staff action");
                    
                    // Validate required fields
                    $required_fields = ['first_name', 'last_name', 'position', 'email', 'phone', 'hire_date', 'salary'];
                    $missing_fields = [];
                    
                    foreach ($required_fields as $field) {
                        if (empty($_POST[$field])) {
                            $missing_fields[] = $field;
                        }
                    }
                    
                    if (!empty($missing_fields)) {
                        error_log("Missing required fields: " . implode(', ', $missing_fields));
                        $message = 'Error: Missing required fields: ' . implode(', ', $missing_fields);
                        $message_type = 'danger';
                        break;
                    }
                    
                    // Debug: Log the data being inserted
                    $insert_data = [
                        $_POST['first_name'],
                        $_POST['last_name'],
                        $_POST['position'],
                        $_POST['email'],
                        $_POST['phone'],
                        $_POST['hire_date'],
                        $_POST['salary'],
                        $_POST['qualifications'] ?? '',
                        'active'
                    ];
                    error_log("Insert data: " . print_r($insert_data, true));
                    
                    // Check if email already exists
                    $stmt = $pdo->prepare("SELECT id FROM staff WHERE email = ?");
                    $stmt->execute([$_POST['email']]);
                    if ($stmt->fetch()) {
                        error_log("Email already exists: " . $_POST['email']);
                        $message = 'Error: Email address already exists';
                        $message_type = 'danger';
                        break;
                    }
                    
                    $stmt = $pdo->prepare("INSERT INTO staff (first_name, last_name, position, email, phone, hire_date, salary, qualifications, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
                    $result = $stmt->execute($insert_data);
                    
                    if ($result) {
                        $staff_id = $pdo->lastInsertId();
                        error_log("Staff inserted successfully with ID: $staff_id");
                        
                        // Verify the insert
                        $stmt = $pdo->prepare("SELECT * FROM staff WHERE id = ?");
                        $stmt->execute([$staff_id]);
                        $inserted_staff = $stmt->fetch(PDO::FETCH_ASSOC);
                        
                        if ($inserted_staff) {
                            error_log("Insert verification successful: " . print_r($inserted_staff, true));
                        } else {
                            error_log("Insert verification failed - staff not found after insert");
                        }
                        
                        // Handle class assignments
                        if (isset($_POST['class_assignments']) && is_array($_POST['class_assignments'])) {
                            error_log("Processing class assignments: " . print_r($_POST['class_assignments'], true));
                            
                            foreach ($_POST['class_assignments'] as $program_type) {
                                $stmt = $pdo->prepare("INSERT INTO staff_assignments (staff_id, child_id, assignment_type, start_date) 
                                                      SELECT ?, id, 'primary', CURDATE() 
                                                      FROM children 
                                                      WHERE program_type = ? AND status = 'active'");
                                $stmt->execute([$staff_id, $program_type]);
                            }
                        }
                        
                        $message = 'Staff member added successfully with class assignments!';
                        $message_type = 'success';
                        error_log("Staff addition completed successfully");
                    } else {
                        error_log("Staff insert failed - execute() returned false");
                        $message = 'Error: Failed to add staff member';
                        $message_type = 'danger';
                    }
                    break;
                    
                case 'update':
                    error_log("Processing staff update for ID: " . $_POST['staff_id']);
                    
                    // Validate required fields
                    $required_fields = ['first_name', 'last_name', 'position', 'email', 'phone', 'hire_date', 'salary'];
                    $missing_fields = [];
                    
                    foreach ($required_fields as $field) {
                        if (empty($_POST[$field])) {
                            $missing_fields[] = $field;
                        }
                    }
                    
                    if (!empty($missing_fields)) {
                        error_log("Missing required fields: " . implode(', ', $missing_fields));
                        $message = 'Error: Missing required fields: ' . implode(', ', $missing_fields);
                        $message_type = 'danger';
                        break;
                    }
                    
                    // Check if email already exists for other staff members
                    $stmt = $pdo->prepare("SELECT id FROM staff WHERE email = ? AND id != ?");
                    $stmt->execute([$_POST['email'], $_POST['staff_id']]);
                    if ($stmt->fetch()) {
                        error_log("Email already exists for another staff member: " . $_POST['email']);
                        $message = 'Error: Email address already exists for another staff member';
                        $message_type = 'danger';
                        break;
                    }
                    
                    try {
                        // Start transaction for data consistency
                        $pdo->beginTransaction();
                        
                        // Update staff record
                        $stmt = $pdo->prepare("UPDATE staff SET first_name = ?, last_name = ?, position = ?, email = ?, phone = ?, hire_date = ?, salary = ?, qualifications = ?, status = ?, updated_at = NOW() WHERE id = ?");
                        $result = $stmt->execute([
                            $_POST['first_name'],
                            $_POST['last_name'],
                            $_POST['position'],
                            $_POST['email'],
                            $_POST['phone'],
                            $_POST['hire_date'],
                            $_POST['salary'],
                            $_POST['qualifications'] ?? '',
                            $_POST['status'],
                            $_POST['staff_id']
                        ]);
                        
                        if ($result) {
                            error_log("Staff record updated successfully");
                            
                            // Update class assignments if provided
                            if (isset($_POST['class_assignments']) && is_array($_POST['class_assignments'])) {
                                error_log("Updating class assignments for staff ID: " . $_POST['staff_id']);
                                
                                // Remove existing assignments
                                $stmt = $pdo->prepare("DELETE FROM staff_assignments WHERE staff_id = ?");
                                $stmt->execute([$_POST['staff_id']]);
                                
                                // Add new assignments
                                foreach ($_POST['class_assignments'] as $program_type) {
                                    $stmt = $pdo->prepare("INSERT INTO staff_assignments (staff_id, child_id, assignment_type, start_date, is_active) 
                                                          SELECT ?, id, 'primary', CURDATE(), TRUE 
                                                          FROM children 
                                                          WHERE program_type = ? AND status = 'active'");
                                    $stmt->execute([$_POST['staff_id'], $program_type]);
                                }
                                
                                error_log("Class assignments updated successfully");
                            }
                            
                            // Log the update
                            try {
                                $stmt = $pdo->query("SHOW TABLES LIKE 'system_logs'");
                                if ($stmt->rowCount() > 0) {
                                    $stmt = $pdo->prepare("INSERT INTO system_logs (log_level, category, message, user_id, ip_address) VALUES (?, ?, ?, ?, ?)");
                                    $stmt->execute(['info', 'staff', 'Staff member updated: ' . $_POST['first_name'] . ' ' . $_POST['last_name'], $_SESSION['admin_id'], $_SERVER['REMOTE_ADDR'] ?? 'unknown']);
                                }
                            } catch(PDOException $e) {
                                error_log("Failed to log staff update: " . $e->getMessage());
                            }
                            
                            // Commit transaction
                            $pdo->commit();
                            $message = 'Staff member updated successfully!';
                            $message_type = 'success';
                            
                        } else {
                            error_log("Failed to update staff record");
                            $pdo->rollBack();
                            $message = 'Error: Failed to update staff member';
                            $message_type = 'danger';
                        }
                        
                    } catch(PDOException $e) {
                        error_log("Database error during staff update: " . $e->getMessage());
                        $pdo->rollBack();
                        $message = 'Database error: ' . $e->getMessage();
                        $message_type = 'danger';
                    }
                    break;
                    
                case 'delete':
                    $stmt = $pdo->prepare("UPDATE staff SET status = 'inactive' WHERE id = ?");
                    $stmt->execute([$_POST['staff_id']]);
                    $message = 'Staff member deactivated successfully!';
                    $message_type = 'success';
                    break;
                    
                case 'assign_classes':
                    $staff_id = $_POST['staff_id'];
                    $class_assignments = $_POST['class_assignments'] ?? [];
                    
                    // Remove existing assignments
                    $stmt = $pdo->prepare("DELETE FROM staff_assignments WHERE staff_id = ?");
                    $stmt->execute([$staff_id]);
                    
                    // Add new assignments
                    foreach ($class_assignments as $program_type) {
                        $stmt = $pdo->prepare("INSERT INTO staff_assignments (staff_id, child_id, assignment_type, start_date) 
                                              SELECT ?, id, 'primary', CURDATE() 
                                              FROM children 
                                              WHERE program_type = ? AND status = 'active'");
                        $stmt->execute([$staff_id, $program_type]);
                    }
                    
                    $message = 'Class assignments updated successfully!';
                    $message_type = 'success';
                    break;
            }
        }
    } catch(PDOException $e) {
        $message = 'Error: ' . $e->getMessage();
        $message_type = 'danger';
    }
}

// Get staff data
$search = $_GET['search'] ?? '';
$position_filter = $_GET['position'] ?? '';
$status_filter = $_GET['status'] ?? 'active';

// Debug: Log the filter values
error_log("Staff query filters - search: '$search', position: '$position_filter', status: '$status_filter'");

$where_conditions = ["status = ?"];
$params = [$status_filter];

if ($search) {
    $where_conditions[] = "(first_name LIKE ? OR last_name LIKE ? OR email LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($position_filter) {
    $where_conditions[] = "position = ?";
    $params[] = $position_filter;
}

$where_clause = implode(' AND ', $where_conditions);

// Debug: Log the query
error_log("Staff query WHERE clause: $where_clause");
error_log("Staff query params: " . print_r($params, true));

$stmt = $pdo->prepare("SELECT * FROM staff WHERE $where_clause ORDER BY first_name, last_name");
$stmt->execute($params);
$staff_members = $stmt->fetchAll();

// Debug: Log the results
error_log("Staff query returned " . count($staff_members) . " records");

// Also get ALL staff members for debugging
$stmt_all = $pdo->query("SELECT * FROM staff ORDER BY id DESC");
$all_staff = $stmt_all->fetchAll();
error_log("Total staff in database: " . count($all_staff));
foreach ($all_staff as $staff) {
    error_log("Staff ID: {$staff['id']}, Name: {$staff['first_name']} {$staff['last_name']}, Status: {$staff['status']}");
}

// Get staff statistics
$stmt = $pdo->query("SELECT position, COUNT(*) as count FROM staff WHERE status = 'active' GROUP BY position");
$position_stats = $stmt->fetchAll();

// Get performance data (based on assigned children instead of activities)
$stmt = $pdo->query("SELECT s.id, s.first_name, s.last_name, COUNT(sa.child_id) as assigned_children FROM staff s LEFT JOIN staff_assignments sa ON s.id = sa.staff_id AND sa.is_active = TRUE WHERE s.status = 'active' GROUP BY s.id ORDER BY assigned_children DESC");
$performance_data = $stmt->fetchAll();

// Get class assignment data for each staff member
$staff_assignments = [];
foreach ($staff_members as $staff) {
    $stmt = $pdo->prepare("SELECT DISTINCT c.program_type, COUNT(c.id) as child_count 
                           FROM children c 
                           INNER JOIN staff_assignments sa ON c.id = sa.child_id 
                           WHERE sa.staff_id = ? AND sa.is_active = TRUE AND c.status = 'active' 
                           GROUP BY c.program_type");
    $stmt->execute([$staff['id']]);
    $staff_assignments[$staff['id']] = $stmt->fetchAll();
}

// Get available program types
$stmt = $pdo->query("SELECT DISTINCT program_type FROM children WHERE status = 'active' ORDER BY program_type");
$program_types = $stmt->fetchAll();

// Function to get staff data for editing
function getStaffData($pdo, $staff_id) {
    $stmt = $pdo->prepare("SELECT * FROM staff WHERE id = ?");
    $stmt->execute([$staff_id]);
    $staff = $stmt->fetch();
    
    if ($staff) {
        // Get current class assignments
        $stmt = $pdo->prepare("SELECT DISTINCT c.program_type 
                               FROM children c 
                               INNER JOIN staff_assignments sa ON c.id = sa.child_id 
                               WHERE sa.staff_id = ? AND sa.is_active = TRUE AND c.status = 'active'");
        $stmt->execute([$staff_id]);
        $assignments = $stmt->fetchAll();
        $staff['assigned_programs'] = array_column($assignments, 'program_type');
    }
    
    return $staff;
}

// Handle AJAX request for staff data
if (isset($_GET['get_staff']) && isset($_GET['staff_id'])) {
    $staff_data = getStaffData($pdo, $_GET['staff_id']);
    header('Content-Type: application/json');
    echo json_encode($staff_data);
    exit;
}
?>

<!-- Page Actions -->
<?php
$page_actions = '
<div class="d-flex gap-2">
    <button class="btn btn-primary btn-lg" data-bs-toggle="modal" data-bs-target="#addStaffModal">
        <i class="fas fa-plus me-2"></i>Add New Staff Member
    </button>
    <button class="btn btn-outline-secondary" onclick="exportStaff()">
        <i class="fas fa-download me-1"></i>Export
    </button>
    <a href="check_staff_records.php" class="btn btn-outline-info">
        <i class="fas fa-database me-1"></i>Debug Database
    </a>
</div>';
?>

<!-- Quick Action Card -->
<div class="row mb-4">
    <div class="col-12">
        <div class="card border-primary">
            <div class="card-body text-center">
                <h5 class="card-title text-primary mb-3">
                    <i class="fas fa-user-plus me-2"></i>
                    Need to Add a New Staff Member?
                </h5>
                <p class="card-text mb-4">Quickly add new staff members with all necessary information and class assignments.</p>
                <div class="d-flex justify-content-center gap-3">
                    <button class="btn btn-primary btn-lg" data-bs-toggle="modal" data-bs-target="#addStaffModal">
                        <i class="fas fa-plus me-2"></i>Add New Staff Member
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Debug Section (Temporary) -->
<?php if (isset($_GET['debug']) && $_GET['debug'] === '1'): ?>
<div class="card mb-4 border-warning">
    <div class="card-header bg-warning text-white">
        <h5 class="mb-0">
            <i class="fas fa-bug me-2"></i>
            Debug Information - All Staff Members
        </h5>
    </div>
    <div class="card-body">
        <?php
        $stmt_all = $pdo->query("SELECT * FROM staff ORDER BY id DESC");
        $all_staff = $stmt_all->fetchAll();
        ?>
        <p><strong>Total staff in database:</strong> <?php echo count($all_staff); ?></p>
        <p><strong>Filtered staff shown:</strong> <?php echo count($staff_members); ?></p>
        
        <h6>All Staff Members:</h6>
        <div class="table-responsive">
            <table class="table table-sm">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Position</th>
                        <th>Email</th>
                        <th>Status</th>
                        <th>Created</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($all_staff as $staff): ?>
                    <tr class="<?php echo $staff['status'] === 'active' ? 'table-success' : 'table-secondary'; ?>">
                        <td><?php echo $staff['id']; ?></td>
                        <td><?php echo htmlspecialchars($staff['first_name'] . ' ' . $staff['last_name']); ?></td>
                        <td><?php echo ucfirst($staff['position']); ?></td>
                        <td><?php echo htmlspecialchars($staff['email']); ?></td>
                        <td>
                            <span class="badge bg-<?php echo $staff['status'] === 'active' ? 'success' : 'secondary'; ?>">
                                <?php echo ucfirst($staff['status']); ?>
                            </span>
                        </td>
                        <td><?php echo $staff['created_at'] ?? 'N/A'; ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php endif; ?>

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
    <?php foreach ($position_stats as $stat): ?>
        <div class="col-md-3 col-sm-6 mb-3">
            <div class="metric-card info">
                <i class="fas fa-user-tie"></i>
                <h3><?php echo $stat['count']; ?></h3>
                <p><?php echo ucfirst($stat['position']); ?> Staff</p>
            </div>
        </div>
    <?php endforeach; ?>
    <div class="col-md-3 col-sm-6 mb-3">
        <div class="metric-card success">
            <i class="fas fa-users"></i>
            <h3><?php echo array_sum(array_column($position_stats, 'count')); ?></h3>
            <p>Total Active Staff</p>
        </div>
    </div>
</div>

<!-- Performance Overview -->
<div class="row mb-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="fas fa-chart-line text-success me-2"></i>
                    Staff Performance Overview
                </h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <?php foreach (array_slice($performance_data, 0, 4) as $perf): ?>
                        <div class="col-md-3 col-sm-6 mb-3">
                            <div class="d-flex align-items-center p-3 bg-light rounded">
                                <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center me-3" style="width: 50px; height: 50px;">
                                    <i class="fas fa-user"></i>
                                </div>
                                <div>
                                    <h6 class="mb-1"><?php echo htmlspecialchars($perf['first_name'] . ' ' . $perf['last_name']); ?></h6>
                                    <small class="text-muted"><?php echo $perf['assigned_children']; ?> children</small>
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
                <label class="form-label">Search</label>
                <input type="text" name="search" class="form-control" placeholder="Search by name or email..." value="<?php echo htmlspecialchars($search); ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label">Position</label>
                <select name="position" class="form-select">
                    <option value="">All Positions</option>
                    <option value="director" <?php echo $position_filter === 'director' ? 'selected' : ''; ?>>Director</option>
                    <option value="teacher" <?php echo $position_filter === 'teacher' ? 'selected' : ''; ?>>Teacher</option>
                    <option value="assistant" <?php echo $position_filter === 'assistant' ? 'selected' : ''; ?>>Assistant</option>
                    <option value="specialist" <?php echo $position_filter === 'specialist' ? 'selected' : ''; ?>>Specialist</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Status</label>
                <select name="status" class="form-select">
                    <option value="active" <?php echo $status_filter === 'active' ? 'selected' : ''; ?>>Active</option>
                    <option value="inactive" <?php echo $status_filter === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                </select>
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

<!-- Staff Table -->
<div class="card">
    <div class="card-header">
        <h5 class="mb-0">
            <i class="fas fa-users text-primary me-2"></i>
            Staff Records
        </h5>
    </div>
    <div class="card-body">
        <?php if (empty($staff_members)): ?>
            <div class="text-center text-muted py-5">
                <i class="fas fa-users fa-3x mb-3"></i>
                <h5>No staff members found</h5>
                <p>Try adjusting your search criteria or add a new staff member.</p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover" id="staffTable">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Position</th>
                            <th>Contact</th>
                            <th>Class Assignments</th>
                            <th>Hire Date</th>
                            <th>Salary</th>
                            <th>Performance</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($staff_members as $staff): ?>
                            <?php 
                            $performance = array_filter($performance_data, function($p) use ($staff) {
                                return $p['id'] == $staff['id'];
                            });
                            $activity_count = !empty($performance) ? reset($performance)['assigned_children'] : 0;
                            $assignments = $staff_assignments[$staff['id']] ?? [];
                            ?>
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center me-3" style="width: 40px; height: 40px;">
                                            <i class="fas fa-user"></i>
                                        </div>
                                        <div>
                                            <h6 class="mb-0"><?php echo htmlspecialchars($staff['first_name'] . ' ' . $staff['last_name']); ?></h6>
                                            <small class="text-muted"><?php echo htmlspecialchars($staff['email']); ?></small>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge bg-info"><?php echo ucfirst($staff['position']); ?></span>
                                    <br><small class="text-muted"><?php echo htmlspecialchars($staff['qualifications']); ?></small>
                                </td>
                                <td>
                                    <i class="fas fa-phone me-1"></i><?php echo htmlspecialchars($staff['phone']); ?>
                                </td>
                                <td>
                                    <?php if (!empty($assignments)): ?>
                                        <?php foreach ($assignments as $assignment): ?>
                                            <span class="badge bg-success me-1">
                                                <?php echo ucfirst(str_replace('_', ' ', $assignment['program_type'])); ?>
                                                (<?php echo $assignment['child_count']; ?>)
                                            </span>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <span class="text-muted">No assignments</span>
                                    <?php endif; ?>
                                    <br>
                                    <button class="btn btn-sm btn-outline-primary mt-1" onclick="assignClasses(<?php echo $staff['id']; ?>, '<?php echo htmlspecialchars($staff['first_name'] . ' ' . $staff['last_name']); ?>')">
                                        <i class="fas fa-edit me-1"></i>Assign Classes
                                    </button>
                                </td>
                                <td>
                                    <?php echo date('M j, Y', strtotime($staff['hire_date'])); ?>
                                    <br><small class="text-muted">
                                        <?php 
                                        $hire_date = new DateTime($staff['hire_date']);
                                        $today = new DateTime();
                                        $tenure = $today->diff($hire_date);
                                        echo $tenure->y . 'y ' . $tenure->m . 'm';
                                        ?>
                                    </small>
                                </td>
                                <td>
                                    $<?php echo number_format($staff['salary']); ?>
                                </td>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <div class="progress me-2" style="width: 60px; height: 8px;">
                                            <?php 
                                            $max_activities = max(array_column($performance_data, 'assigned_children'));
                                            $percentage = $max_activities > 0 ? ($activity_count / $max_activities) * 100 : 0;
                                            ?>
                                            <div class="progress-bar bg-success" style="width: <?php echo $percentage; ?>%"></div>
                                        </div>
                                        <small><?php echo $activity_count; ?> children</small>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge bg-<?php echo $staff['status'] === 'active' ? 'success' : 'secondary'; ?>">
                                        <?php echo ucfirst($staff['status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="btn-group" role="group">
                                        <button class="btn btn-sm btn-outline-primary" onclick="editStaff(<?php echo $staff['id']; ?>)">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button class="btn btn-sm btn-outline-info" onclick="viewStaff(<?php echo $staff['id']; ?>)">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                        <?php if ($staff['status'] === 'active'): ?>
                                            <button class="btn btn-sm btn-outline-danger" onclick="deleteStaff(<?php echo $staff['id']; ?>, '<?php echo htmlspecialchars($staff['first_name'] . ' ' . $staff['last_name']); ?>')">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        <?php endif; ?>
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

<!-- Add Staff Modal -->
<div class="modal fade" id="addStaffModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="fas fa-plus text-primary me-2"></i>
                    Add New Staff Member
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="action" value="add">
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">First Name *</label>
                                <input type="text" name="first_name" class="form-control" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Last Name *</label>
                                <input type="text" name="last_name" class="form-control" required>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Position *</label>
                                <select name="position" class="form-select" required>
                                    <option value="">Select Position</option>
                                    <option value="director">Director</option>
                                    <option value="teacher">Teacher</option>
                                    <option value="assistant">Assistant</option>
                                    <option value="specialist">Specialist</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Email *</label>
                                <input type="email" name="email" class="form-control" required>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Phone *</label>
                                <input type="tel" name="phone" class="form-control" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Hire Date *</label>
                                <input type="date" name="hire_date" class="form-control" required>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Salary *</label>
                                <input type="number" name="salary" class="form-control" step="0.01" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Qualifications</label>
                                <input type="text" name="qualifications" class="form-control" placeholder="e.g., Early Childhood Education Degree">
                            </div>
                        </div>
                    </div>
                    
                    <!-- Class Assignments Section -->
                    <div class="mb-3">
                        <label class="form-label fw-bold">
                            <i class="fas fa-graduation-cap text-primary me-2"></i>
                            Class Assignments
                        </label>
                        <div class="row">
                            <?php foreach ($program_types as $program): ?>
                                <div class="col-md-6">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="class_assignments[]" 
                                               value="<?php echo $program['program_type']; ?>" 
                                               id="class_<?php echo $program['program_type']; ?>">
                                        <label class="form-check-label" for="class_<?php echo $program['program_type']; ?>">
                                            <?php echo ucfirst(str_replace('_', ' ', $program['program_type'])); ?> Program
                                        </label>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <small class="text-muted">
                            <i class="fas fa-info-circle me-1"></i>
                            Select the classes this staff member will be assigned to. They will be automatically assigned to all children in those programs.
                        </small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save me-1"></i>Add Staff Member
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Staff Modal -->
<div class="modal fade" id="editStaffModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="fas fa-edit text-primary me-2"></i>
                    Edit Staff Member
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" id="editStaffForm" data-validate>
                <div class="modal-body">
                    <input type="hidden" name="action" value="update">
                    <input type="hidden" name="staff_id" id="editStaffId">
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">First Name *</label>
                                <input type="text" name="first_name" id="editFirstName" class="form-control" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Last Name *</label>
                                <input type="text" name="last_name" id="editLastName" class="form-control" required>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Position *</label>
                                <select name="position" id="editPosition" class="form-select" required>
                                    <option value="">Select Position</option>
                                    <option value="director">Director</option>
                                    <option value="teacher">Teacher</option>
                                    <option value="assistant">Assistant</option>
                                    <option value="specialist">Specialist</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Email *</label>
                                <input type="email" name="email" id="editEmail" class="form-control" required>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Phone *</label>
                                <input type="tel" name="phone" id="editPhone" class="form-control" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Hire Date *</label>
                                <input type="date" name="hire_date" id="editHireDate" class="form-control" required>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Salary *</label>
                                <input type="number" name="salary" id="editSalary" class="form-control" step="0.01" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Qualifications</label>
                                <input type="text" name="qualifications" id="editQualifications" class="form-control" placeholder="e.g., Early Childhood Education Degree">
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Status *</label>
                                <select name="status" id="editStatus" class="form-select" required>
                                    <option value="active">Active</option>
                                    <option value="inactive">Inactive</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Class Assignments Section -->
                    <div class="mb-3">
                        <label class="form-label fw-bold">
                            <i class="fas fa-graduation-cap text-primary me-2"></i>
                            Class Assignments
                        </label>
                        <div class="row">
                            <?php foreach ($program_types as $program): ?>
                                <div class="col-md-6">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="class_assignments[]" 
                                               value="<?php echo $program['program_type']; ?>" 
                                               id="edit_class_<?php echo $program['program_type']; ?>">
                                        <label class="form-check-label" for="edit_class_<?php echo $program['program_type']; ?>">
                                            <?php echo ucfirst(str_replace('_', ' ', $program['program_type'])); ?> Program
                                        </label>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <small class="text-muted">
                            <i class="fas fa-info-circle me-1"></i>
                            Select the classes this staff member will be assigned to. They will be automatically assigned to all children in those programs.
                        </small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save me-1"></i>Update Staff Member
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Assign Classes Modal -->
<div class="modal fade" id="assignClassesModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="fas fa-graduation-cap text-primary me-2"></i>
                    Assign Classes
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="action" value="assign_classes">
                    <input type="hidden" name="staff_id" id="assignStaffId">
                    
                    <div class="mb-3">
                        <label class="form-label fw-bold" id="assignStaffName"></label>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Select Classes to Assign:</label>
                        <div class="row">
                            <?php foreach ($program_types as $program): ?>
                                <div class="col-md-6">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="class_assignments[]" 
                                               value="<?php echo $program['program_type']; ?>" 
                                               id="assign_class_<?php echo $program['program_type']; ?>">
                                        <label class="form-check-label" for="assign_class_<?php echo $program['program_type']; ?>">
                                            <?php echo ucfirst(str_replace('_', ' ', $program['program_type'])); ?> Program
                                        </label>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save me-1"></i>Update Assignments
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Floating Action Button for Quick Add Staff -->
<div class="position-fixed bottom-0 end-0 p-3" style="z-index: 1050;">
    <button class="btn btn-primary btn-lg rounded-circle shadow-lg" 
            data-bs-toggle="modal" 
            data-bs-target="#addStaffModal"
            title="Add New Staff Member"
            style="width: 60px; height: 60px;">
        <i class="fas fa-plus fa-lg"></i>
    </button>
</div>

<script>
    function editStaff(staffId) {
        console.log('Loading staff data for ID:', staffId);
        
        // Show loading state
        const editBtn = event.target.closest('.btn');
        const originalText = editBtn.innerHTML;
        editBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
        editBtn.disabled = true;
        
        // Fetch staff data via AJAX
        fetch('?get_staff=1&staff_id=' + staffId)
            .then(response => {
                if (!response.ok) {
                    throw new Error('Network response was not ok');
                }
                return response.json();
            })
            .then(staff => {
                console.log('Staff data loaded:', staff);
                
                // Populate the edit modal with staff data
                document.getElementById('editStaffId').value = staff.id;
                document.getElementById('editFirstName').value = staff.first_name;
                document.getElementById('editLastName').value = staff.last_name;
                document.getElementById('editPosition').value = staff.position;
                document.getElementById('editEmail').value = staff.email;
                document.getElementById('editPhone').value = staff.phone;
                document.getElementById('editHireDate').value = staff.hire_date;
                document.getElementById('editSalary').value = staff.salary;
                document.getElementById('editQualifications').value = staff.qualifications || '';
                document.getElementById('editStatus').value = staff.status;
                
                // Clear and set class assignments
                document.querySelectorAll('#editStaffModal input[type="checkbox"]').forEach(checkbox => {
                    checkbox.checked = false;
                });
                
                if (staff.assigned_programs) {
                    staff.assigned_programs.forEach(program => {
                        const checkbox = document.getElementById('edit_class_' + program);
                        if (checkbox) {
                            checkbox.checked = true;
                        }
                    });
                }
                
                // Show the edit modal
                var modal = new bootstrap.Modal(document.getElementById('editStaffModal'));
                modal.show();
                
                // Reset button state
                editBtn.innerHTML = originalText;
                editBtn.disabled = false;
            })
            .catch(error => {
                console.error('Error fetching staff data:', error);
                alert('Error loading staff data. Please try again.');
                
                // Reset button state
                editBtn.innerHTML = originalText;
                editBtn.disabled = false;
            });
    }
    
    function viewStaff(staffId) {
        // Implement view functionality
        alert('View functionality will be implemented soon.');
    }
    
    function deleteStaff(staffId, staffName) {
        if (confirm('Are you sure you want to deactivate ' + staffName + '?')) {
            const form = document.createElement('form');
            form.method = 'POST';
            form.innerHTML = '<input type="hidden" name="action" value="delete"><input type="hidden" name="staff_id" value="' + staffId + '">';
            document.body.appendChild(form);
            form.submit();
        }
    }
    
    function assignClasses(staffId, staffName) {
        document.getElementById('assignStaffId').value = staffId;
        document.getElementById('assignStaffName').textContent = 'Assign classes for: ' + staffName;
        
        // Clear previous selections
        document.querySelectorAll('#assignClassesModal input[type="checkbox"]').forEach(checkbox => {
            checkbox.checked = false;
        });
        
        var modal = new bootstrap.Modal(document.getElementById('assignClassesModal'));
        modal.show();
    }
    
    function exportStaff() {
        alert('Export functionality will be implemented soon.');
    }
    
    // Form validation for edit staff form
    document.getElementById('editStaffForm').addEventListener('submit', function(e) {
        const email = this.querySelector('input[name="email"]').value.trim();
        const phone = this.querySelector('input[name="phone"]').value.trim();
        const salary = this.querySelector('input[name="salary"]').value;
        
        // Basic email validation
        if (email && !email.includes('@')) {
            e.preventDefault();
            alert('Please enter a valid email address');
            return false;
        }
        
        // Basic phone validation
        if (phone && phone.replace(/\D/g, '').length < 7) {
            e.preventDefault();
            alert('Please enter a valid phone number (at least 7 digits)');
            return false;
        }
        
        // Salary validation
        if (salary && parseFloat(salary) < 0) {
            e.preventDefault();
            alert('Salary cannot be negative');
            return false;
        }
        
        // Show loading state
        const submitBtn = this.querySelector('button[type="submit"]');
        const originalText = submitBtn.innerHTML;
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Updating...';
        submitBtn.disabled = true;
        
        // Re-enable after a delay in case of error
        setTimeout(() => {
            submitBtn.innerHTML = originalText;
            submitBtn.disabled = false;
        }, 5000);
    });
    
    // Enhanced Add Staff functionality
    $(document).ready(function() {
        // Auto-fill hire date with today's date
        $('#addStaffModal input[name="hire_date"]').val(new Date().toISOString().split('T')[0]);
        
        // Form validation enhancement - make it less restrictive
        $('#addStaffModal form').on('submit', function(e) {
            var email = $(this).find('input[name="email"]').val();
            var phone = $(this).find('input[name="phone"]').val();
            
            // Basic email validation - allow if it contains @
            if (email && !email.includes('@')) {
                alert('Please enter a valid email address');
                e.preventDefault();
                return false;
            }
            
            // Basic phone validation - allow if it has at least 7 digits
            if (phone && phone.replace(/\D/g, '').length < 7) {
                alert('Please enter a valid phone number (at least 7 digits)');
                e.preventDefault();
                return false;
            }
            
            // Log form submission for debugging
            console.log('Form submitted with data:', {
                first_name: $(this).find('input[name="first_name"]').val(),
                last_name: $(this).find('input[name="last_name"]').val(),
                position: $(this).find('select[name="position"]').val(),
                email: email,
                phone: phone,
                hire_date: $(this).find('input[name="hire_date"]').val(),
                salary: $(this).find('input[name="salary"]').val(),
                qualifications: $(this).find('input[name="qualifications"]').val()
            });
            
            return true;
        });
        
        // Success message auto-hide
        $('.alert-success').delay(5000).fadeOut();
        
        // Enhanced modal animations
        $('#addStaffModal').on('shown.bs.modal', function () {
            $(this).find('input[name="first_name"]').focus();
        });
    });
</script>

<?php
// Include footer
include 'includes/footer.php';
?> 