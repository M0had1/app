<?php
session_start();

// Debug: Log all POST requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    error_log("POST request to enrollments.php: " . print_r($_POST, true));
}

// Enable debug mode (set to false in production)
$debug_mode = true;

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
$page_title = 'Enrollment Management';
$page_description = 'Process enrollment applications, manage waitlists, and track enrollment status';
$page_icon = 'fas fa-user-plus';

// Include header
include 'includes/header.php';

// Handle form submissions
$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Debug: Log the POST data
    error_log("POST data received in enrollments.php: " . print_r($_POST, true));
    
    try {
        if (isset($_POST['action'])) {
            error_log("Action: " . $_POST['action']);
            
            switch ($_POST['action']) {
                case 'add':
                    $stmt = $pdo->prepare("INSERT INTO enrollment_applications (child_first_name, child_last_name, date_of_birth, gender, program_type, schedule_type, allergies, medical_conditions, parent_name, parent_phone, parent_email, parent_id_number, parent_id_image, parent_occupation, emergency_contact, emergency_contact_name, address, enrollment_date, payment_method, payment_phone, payment_amount, payment_confirmed, terms_accepted, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                    $stmt->execute([
                        $_POST['child_first_name'],
                        $_POST['child_last_name'],
                        $_POST['date_of_birth'],
                        $_POST['gender'],
                        $_POST['program_type'],
                        $_POST['schedule_type'],
                        $_POST['allergies'] ?? null,
                        $_POST['medical_conditions'] ?? null,
                        $_POST['parent_name'],
                        $_POST['parent_phone'],
                        $_POST['parent_email'],
                        $_POST['parent_id_number'] ?? 'N/A',
                        $_POST['parent_id_image'] ?? 'N/A',
                        $_POST['parent_occupation'] ?? null,
                        $_POST['emergency_contact'] ?? null,
                        $_POST['emergency_contact_name'] ?? null,
                        $_POST['address'],
                        $_POST['enrollment_date'],
                        $_POST['payment_method'] ?? 'cash',
                        $_POST['payment_phone'] ?? null,
                        $_POST['payment_amount'] ?? 1000.00,
                        $_POST['payment_confirmed'] ? 1 : 0,
                        $_POST['terms_accepted'] ? 1 : 0,
                        'pending'
                    ]);
                    $message = 'Enrollment application submitted successfully!';
                    $message_type = 'success';
                    break;
                    
                case 'update_status':
                    // Debug logging
                    error_log("Enrollment update attempt - ID: " . $_POST['enrollment_id'] . ", Status: " . $_POST['status']);
                    error_log("Admin ID: " . $_SESSION['admin_id']);
                    error_log("Full POST data: " . print_r($_POST, true));
                    
                    // Validate required fields
                    if (empty($_POST['enrollment_id']) || empty($_POST['status'])) {
                        $message = 'Error: Missing required fields (enrollment_id or status)';
                        $message_type = 'danger';
                        break;
                    }
                    
                    try {
                        $stmt = $pdo->prepare("UPDATE enrollment_applications SET status = ?, admin_notes = ?, reviewed_by = ?, reviewed_at = NOW() WHERE id = ?");
                        $result = $stmt->execute([
                            $_POST['status'],
                            $_POST['admin_notes'] ?: null,
                            $_SESSION['admin_id'],
                            $_POST['enrollment_id']
                        ]);
                        
                        if ($result) {
                            error_log("Enrollment update successful - Rows affected: " . $stmt->rowCount());
                            if ($stmt->rowCount() == 0) {
                                $message = 'Warning: No rows were updated. Enrollment ID may not exist.';
                                $message_type = 'warning';
                            } else {
                                $message = 'Enrollment status updated successfully!';
                                $message_type = 'success';
                            }
                        } else {
                            error_log("Enrollment update failed");
                            $message = 'Error: Failed to update enrollment status';
                            $message_type = 'danger';
                        }
                    } catch(PDOException $e) {
                        error_log("Database error during enrollment update: " . $e->getMessage());
                        $message = 'Database error: ' . $e->getMessage();
                        $message_type = 'danger';
                    }
                    
                    // If approved, create child record
                    if ($_POST['status'] === 'approved') {
                        error_log("Processing approval for enrollment ID: " . $_POST['enrollment_id']);
                        
                        // Start transaction for data consistency
                        $pdo->beginTransaction();
                        
                        try {
                            $stmt = $pdo->prepare("SELECT * FROM enrollment_applications WHERE id = ?");
                            $stmt->execute([$_POST['enrollment_id']]);
                            $enrollment = $stmt->fetch();
                            
                            if ($enrollment) {
                                error_log("Found enrollment data for: " . $enrollment['child_first_name'] . ' ' . $enrollment['child_last_name']);
                                
                                // Check if child already exists
                                $stmt = $pdo->prepare("SELECT id FROM children WHERE parent_email = ? AND first_name = ? AND last_name = ?");
                                $stmt->execute([$enrollment['parent_email'], $enrollment['child_first_name'], $enrollment['child_last_name']]);
                                $existingChild = $stmt->fetch();
                                
                                if (!$existingChild) {
                                    error_log("Creating new child record...");
                                    
                                    $stmt = $pdo->prepare("INSERT INTO children (first_name, last_name, date_of_birth, gender, allergies, medical_conditions, parent_name, parent_phone, parent_email, emergency_contact, emergency_contact_name, address, enrollment_date, program_type, schedule_type, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                                    $result = $stmt->execute([
                                        $enrollment['child_first_name'],
                                        $enrollment['child_last_name'],
                                        $enrollment['date_of_birth'],
                                        $enrollment['gender'],
                                        $enrollment['allergies'] ?? null,
                                        $enrollment['medical_conditions'] ?? null,
                                        $enrollment['parent_name'],
                                        $enrollment['parent_phone'],
                                        $enrollment['parent_email'],
                                        $enrollment['emergency_contact'] ?? $enrollment['parent_phone'],
                                        $enrollment['emergency_contact_name'] ?? null,
                                        $enrollment['address'],
                                        $enrollment['enrollment_date'],
                                        $enrollment['program_type'],
                                        $enrollment['schedule_type'],
                                        'active'
                                    ]);
                                    
                                    if ($result) {
                                        error_log("Child record created successfully");
                                        
                                        // Log the approval
                                        try {
                                            $stmt = $pdo->query("SHOW TABLES LIKE 'system_logs'");
                                            if ($stmt->rowCount() > 0) {
                                                $stmt = $pdo->prepare("INSERT INTO system_logs (log_level, category, message, user_id, ip_address) VALUES (?, ?, ?, ?, ?)");
                                                $stmt->execute(['info', 'enrollment', 'Enrollment approved for ' . $enrollment['child_first_name'] . ' ' . $enrollment['child_last_name'], $_SESSION['admin_id'], $_SERVER['REMOTE_ADDR'] ?? 'unknown']);
                                            }
                                        } catch(PDOException $e) {
                                            // Silently fail logging
                                            error_log("Failed to log approval: " . $e->getMessage());
                                        }
                                        
                                        // Commit transaction
                                        $pdo->commit();
                                        $message = 'Enrollment approved and child record created successfully!';
                                        $message_type = 'success';
                                    } else {
                                        error_log("Failed to create child record");
                                        $pdo->rollBack();
                                        $message = 'Enrollment approved but failed to create child record.';
                                        $message_type = 'warning';
                                    }
                                } else {
                                    error_log("Child already exists with ID: " . $existingChild['id']);
                                    $pdo->commit();
                                    $message = 'Enrollment approved. Child record already exists.';
                                    $message_type = 'success';
                                }
                            } else {
                                error_log("Enrollment not found for ID: " . $_POST['enrollment_id']);
                                $pdo->rollBack();
                                $message = 'Error: Enrollment not found.';
                                $message_type = 'danger';
                            }
                        } catch(PDOException $e) {
                            error_log("Database error during approval process: " . $e->getMessage());
                            $pdo->rollBack();
                            $message = 'Database error during approval: ' . $e->getMessage();
                            $message_type = 'danger';
                        }
                    } else {
                        // For non-approval status updates
                        $message = 'Enrollment status updated successfully!';
                        $message_type = 'success';
                    }
                    break;
                    
                case 'delete':
                    $stmt = $pdo->prepare("DELETE FROM enrollment_applications WHERE id = ?");
                    $stmt->execute([$_POST['enrollment_id']]);
                    $message = 'Enrollment application deleted successfully!';
                    $message_type = 'success';
                    break;
            }
        }
    } catch(PDOException $e) {
        $message = 'Error: ' . $e->getMessage();
        $message_type = 'danger';
    }
}

// Get enrollments data
$search = $_GET['search'] ?? '';
$status_filter = $_GET['status'] ?? '';
$program_filter = $_GET['program'] ?? '';

$where_conditions = ["1=1"];
$params = [];

if ($search) {
    $where_conditions[] = "(CONCAT(child_first_name, ' ', child_last_name) LIKE ? OR parent_name LIKE ? OR parent_email LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($status_filter) {
    $where_conditions[] = "status = ?";
    $params[] = $status_filter;
}

if ($program_filter) {
    $where_conditions[] = "program_type = ?";
    $params[] = $program_filter;
}

$where_clause = implode(' AND ', $where_conditions);

try {
    $stmt = $pdo->prepare("SELECT * FROM enrollment_applications WHERE $where_clause ORDER BY created_at DESC");
    $stmt->execute($params);
    $enrollments = $stmt->fetchAll();
} catch(PDOException $e) {
    $enrollments = [];
    $message = 'Error loading enrollments: ' . $e->getMessage();
    $message_type = 'danger';
}

// Get enrollment statistics
$stmt = $pdo->query("SELECT 
    status,
    COUNT(*) as count
    FROM enrollment_applications 
    GROUP BY status");
$enrollment_stats = $stmt->fetchAll();

// Get monthly enrollment trends
$stmt = $pdo->query("SELECT 
    DATE_FORMAT(created_at, '%Y-%m') as month,
    COUNT(*) as total_applications,
    COUNT(CASE WHEN status = 'approved' THEN 1 END) as approved
    FROM enrollment_applications 
    WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
    GROUP BY DATE_FORMAT(created_at, '%Y-%m')
    ORDER BY month");
$monthly_trends = $stmt->fetchAll();

// Get program capacity
$stmt = $pdo->query("SELECT 
    program_type,
    COUNT(*) as current_enrollment,
    CASE 
        WHEN program_type = 'early_childhood' THEN 15
        WHEN program_type = 'elementary' THEN 20
        WHEN program_type = 'older_children' THEN 15
        ELSE 10
    END as capacity
    FROM children 
    WHERE status = 'active'
    GROUP BY program_type");
$capacity_data = $stmt->fetchAll();
?>

<!-- Page Actions -->
<?php
$page_actions = '
<div class="d-flex gap-2">
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addEnrollmentModal">
        <i class="fas fa-plus me-1"></i>Add Enrollment
    </button>
    <button class="btn btn-outline-secondary" onclick="exportEnrollments()">
        <i class="fas fa-download me-1"></i>Export
    </button>
    <a href="test_enrollment_update.php" class="btn btn-outline-warning">
        <i class="fas fa-bug me-1"></i>Debug Status Update
    </a>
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
    <?php foreach ($enrollment_stats as $stat): ?>
        <div class="col-md-3 col-sm-6 mb-3">
            <div class="metric-card <?php echo $stat['status'] === 'approved' ? 'success' : ($stat['status'] === 'pending' ? 'warning' : 'info'); ?>">
                <i class="fas fa-user-plus"></i>
                <h3><?php echo $stat['count']; ?></h3>
                <p><?php echo ucfirst($stat['status']); ?> Applications</p>
            </div>
        </div>
    <?php endforeach; ?>
    <div class="col-md-3 col-sm-6 mb-3">
        <div class="metric-card info">
            <i class="fas fa-users"></i>
            <h3><?php echo array_sum(array_column($enrollment_stats, 'count')); ?></h3>
            <p>Total Applications</p>
        </div>
    </div>
</div>

<!-- Capacity Overview -->
<div class="row mb-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="fas fa-chart-pie text-info me-2"></i>
                    Program Capacity Overview
                </h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <?php foreach ($capacity_data as $program): ?>
                        <?php 
                        $percentage = $program['capacity'] > 0 ? ($program['current_enrollment'] / $program['capacity']) * 100 : 0;
                        $color_class = $percentage >= 90 ? 'danger' : ($percentage >= 75 ? 'warning' : 'success');
                        ?>
                        <div class="col-md-4 col-sm-6 mb-3">
                            <div class="d-flex align-items-center p-3 bg-light rounded">
                                <div class="bg-<?php echo $color_class; ?> text-white rounded-circle d-flex align-items-center justify-content-center me-3" style="width: 50px; height: 50px;">
                                    <i class="fas fa-child"></i>
                                </div>
                                <div class="flex-grow-1">
                                    <h6 class="mb-1"><?php echo ucfirst($program['program_type']); ?></h6>
                                    <div class="d-flex justify-content-between align-items-center">
                                        <small class="text-muted">
                                            <?php echo $program['current_enrollment']; ?>/<?php echo $program['capacity']; ?> enrolled
                                        </small>
                                        <small class="text-<?php echo $color_class; ?>">
                                            <?php echo round($percentage); ?>%
                                        </small>
                                    </div>
                                    <div class="progress mt-1" style="height: 6px;">
                                        <div class="progress-bar bg-<?php echo $color_class; ?>" style="width: <?php echo $percentage; ?>%"></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Monthly Trends Chart -->
<div class="row mb-4">
    <div class="col-12">
        <div class="chart-container">
            <h5 class="mb-3">Monthly Enrollment Trends</h5>
            <canvas id="enrollmentTrendsChart"></canvas>
        </div>
    </div>
</div>

<!-- Filters -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" class="row g-3">
            <div class="col-md-4">
                <label class="form-label">Search</label>
                <input type="text" name="search" class="form-control" placeholder="Search by child or parent name..." value="<?php echo htmlspecialchars($search); ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label">Status</label>
                <select name="status" class="form-select">
                    <option value="">All Status</option>
                    <option value="pending" <?php echo $status_filter === 'pending' ? 'selected' : ''; ?>>Pending</option>
                    <option value="approved" <?php echo $status_filter === 'approved' ? 'selected' : ''; ?>>Approved</option>
                    <option value="rejected" <?php echo $status_filter === 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                    <option value="waitlist" <?php echo $status_filter === 'waitlist' ? 'selected' : ''; ?>>Waitlist</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Program</label>
                <select name="program" class="form-select">
                    <option value="">All Programs</option>
                                                <option value="early_childhood" <?php echo $program_filter === 'early_childhood' ? 'selected' : ''; ?>>Early Childhood</option>
                            <option value="elementary" <?php echo $program_filter === 'elementary' ? 'selected' : ''; ?>>Elementary Support</option>
                            <option value="older_children" <?php echo $program_filter === 'older_children' ? 'selected' : ''; ?>>Older Children</option>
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

<!-- Enrollments Table -->
<div class="card">
    <div class="card-header">
        <h5 class="mb-0">
            <i class="fas fa-user-plus text-primary me-2"></i>
            Enrollment Applications
        </h5>
    </div>
    <div class="card-body">
        <?php if (empty($enrollments)): ?>
            <div class="text-center text-muted py-5">
                <i class="fas fa-user-plus fa-3x mb-3"></i>
                <h5>No enrollment applications found</h5>
                <p>Create a new application or adjust your search criteria.</p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover" id="enrollmentsTable">
                    <thead>
                        <tr>
                            <th>Child</th>
                            <th>Parent</th>
                            <th>Program</th>
                            <th>Age</th>
                            <th>Start Date</th>
                            <th>Status</th>
                            <th>Applied</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($enrollments as $enrollment): ?>
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center me-3" style="width: 40px; height: 40px;">
                                            <i class="fas fa-child"></i>
                                        </div>
                                        <div>
                                            <h6 class="mb-0"><?php echo htmlspecialchars($enrollment['child_first_name'] . ' ' . $enrollment['child_last_name']); ?></h6>
                                            <small class="text-muted"><?php echo ucfirst($enrollment['gender']); ?></small>
                                            <?php if (!empty($enrollment['allergies']) || !empty($enrollment['medical_conditions'])): ?>
                                                <br><small class="text-warning">
                                                    <i class="fas fa-exclamation-triangle me-1"></i>Medical Info
                                                </small>
                                            <?php endif; ?>
                                            <?php if (!empty($enrollment['special_needs'])): ?>
                                                <br><small class="text-info">
                                                    <i class="fas fa-star me-1"></i>Special Needs
                                                </small>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <strong><?php echo htmlspecialchars($enrollment['parent_name']); ?></strong>
                                    <br><small class="text-muted"><?php echo htmlspecialchars($enrollment['parent_email']); ?></small>
                                    <br><small class="text-muted"><?php echo htmlspecialchars($enrollment['parent_phone']); ?></small>
                                    <?php if (!empty($enrollment['parent_id_number'])): ?>
                                        <br><small class="text-success">
                                            <i class="fas fa-id-card me-1"></i>ID: <?php echo htmlspecialchars($enrollment['parent_id_number']); ?>
                                        </small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge bg-info"><?php echo ucfirst($enrollment['program_type']); ?></span>
                                </td>
                                <td>
                                    <?php 
                                    // Calculate age from date_of_birth
                                    $birth_date = new DateTime($enrollment['date_of_birth']);
                                    $today = new DateTime();
                                    $age = $today->diff($birth_date);
                                    echo $age->y . 'y ' . $age->m . 'm';
                                    ?>
                                </td>
                                <td>
                                    <?php echo date('M j, Y', strtotime($enrollment['enrollment_date'])); ?>
                                </td>
                                <td>
                                    <?php 
                                    $status_colors = [
                                        'pending' => 'warning',
                                        'approved' => 'success',
                                        'rejected' => 'danger',
                                        'waitlist' => 'info'
                                    ];
                                    $status_color = $status_colors[$enrollment['status']] ?? 'secondary';
                                    ?>
                                    <span class="badge bg-<?php echo $status_color; ?>">
                                        <?php echo ucfirst($enrollment['status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <?php echo date('M j, Y', strtotime($enrollment['created_at'])); ?>
                                    <br><small class="text-muted"><?php echo date('g:i A', strtotime($enrollment['created_at'])); ?></small>
                                </td>
                                <td>
                                    <div class="btn-group" role="group">
                                        <?php if ($enrollment['status'] === 'pending'): ?>
                                            <button class="btn btn-sm btn-success" onclick="quickApprove(<?php echo (int)$enrollment['id']; ?>, '<?php echo htmlspecialchars($enrollment['child_first_name'] . ' ' . $enrollment['child_last_name']); ?>')" title="Quick Approve">
                                                <i class="fas fa-check"></i>
                                            </button>
                                        <?php endif; ?>
                                        <button class="btn btn-sm btn-outline-primary" onclick="updateStatus(<?php echo (int)$enrollment['id']; ?>, '<?php echo htmlspecialchars($enrollment['child_first_name'] . ' ' . $enrollment['child_last_name']); ?>')" title="Update Status">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button class="btn btn-sm btn-outline-info" onclick="viewEnrollment(<?php echo (int)$enrollment['id']; ?>)" title="View Details">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                        <button class="btn btn-sm btn-outline-danger" onclick="deleteEnrollment(<?php echo (int)$enrollment['id']; ?>, '<?php echo htmlspecialchars($enrollment['child_first_name'] . ' ' . $enrollment['child_last_name']); ?>')" title="Delete">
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

<!-- Add Enrollment Modal -->
<div class="modal fade" id="addEnrollmentModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="fas fa-plus text-primary me-2"></i>
                    New Enrollment Application
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="action" value="add">
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Child First Name *</label>
                                <input type="text" name="child_first_name" class="form-control" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Child Last Name *</label>
                                <input type="text" name="child_last_name" class="form-control" required>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Date of Birth *</label>
                                <input type="date" name="date_of_birth" id="enrollment_date_of_birth" class="form-control" 
                                       min="" max="" required>
                                <div class="invalid-feedback">
                                    Child must be between 2 and 10 years old for enrollment.
                                </div>
                                <small class="text-muted">Child must be between 2 and 10 years old</small>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Gender *</label>
                                <select name="gender" class="form-select" required>
                                    <option value="">Select Gender</option>
                                    <option value="male">Male</option>
                                    <option value="female">Female</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Allergies</label>
                                <input type="text" name="allergies" class="form-control" placeholder="e.g., Peanuts, Dairy, etc.">
                                <small class="text-muted">Please list any known allergies</small>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Medical Conditions</label>
                                <input type="text" name="medical_conditions" class="form-control" placeholder="e.g., Asthma, Diabetes, etc.">
                                <small class="text-muted">Please list any medical conditions</small>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Program Type *</label>
                                <select name="program_type" class="form-select" required>
                                    <option value="">Select Program</option>
                                    <option value="early_childhood">Early Childhood (2-5 years)</option>
                                    <option value="elementary">Elementary Support (6-8 years)</option>
                                    <option value="older_children">Older Children (9-10 years)</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Schedule Type *</label>
                                <select name="schedule_type" class="form-select" required>
                                    <option value="">Select Schedule</option>
                                    <option value="full_time">Full Time</option>
                                    <option value="part_time">Part Time</option>
                                    <option value="half_day">Half Day</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Parent Name *</label>
                                <input type="text" name="parent_name" class="form-control" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Parent Email *</label>
                                <input type="email" name="parent_email" class="form-control" required>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Parent Phone *</label>
                                <input type="tel" name="parent_phone" class="form-control" 
                                       pattern="[0-9]{10}" maxlength="10" 
                                       placeholder="10 digits only (e.g., 0712345678)" required>
                                <div class="invalid-feedback">
                                    Please enter a valid 10-digit phone number.
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Parent ID Number *</label>
                                <input type="text" name="parent_id_number" class="form-control" required placeholder="National ID Number">
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Parent Occupation</label>
                                <input type="text" name="parent_occupation" class="form-control" placeholder="e.g., Teacher, Engineer, etc.">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Emergency Contact</label>
                                <input type="tel" name="emergency_contact" class="form-control" 
                                       pattern="[0-9]{10}" maxlength="10" 
                                       placeholder="10 digits only (e.g., 0712345678)">
                                <div class="invalid-feedback">
                                    Please enter a valid 10-digit phone number.
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Emergency Contact Name</label>
                                <input type="text" name="emergency_contact_name" class="form-control" placeholder="Name of emergency contact person">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Enrollment Date *</label>
                                <input type="date" name="enrollment_date" class="form-control" required>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Address *</label>
                        <textarea name="address" class="form-control" rows="2" required placeholder="Full residential address"></textarea>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Special Needs</label>
                                <input type="text" name="special_needs" class="form-control" placeholder="Any special requirements...">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Additional Notes</label>
                                <textarea name="additional_info" class="form-control" rows="3" placeholder="Any additional information..."></textarea>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save me-1"></i>Submit Application
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Update Status Modal -->
<div class="modal fade" id="updateStatusModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="fas fa-edit text-primary me-2"></i>
                    Update Enrollment Status
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" id="updateStatusForm">
                <div class="modal-body">
                    <input type="hidden" name="action" value="update_status">
                    <input type="hidden" name="enrollment_id" id="updateEnrollmentId">
                    
                    <div class="mb-3">
                        <label class="form-label">Status *</label>
                        <select name="status" class="form-select" required>
                            <option value="">Select Status</option>
                            <option value="pending">Pending</option>
                            <option value="approved">Approved</option>
                            <option value="rejected">Rejected</option>
                            <option value="waitlist">Waitlist</option>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Admin Notes</label>
                        <textarea name="admin_notes" class="form-control" rows="3" placeholder="Add notes about the decision..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save me-1"></i>Update Status
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- View Enrollment Modal -->
<div class="modal fade" id="viewEnrollmentModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="fas fa-eye text-primary me-2"></i>
                    Enrollment Details
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="enrollmentDetails">
                <!-- Content will be loaded dynamically -->
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<?php
// Page-specific scripts
$page_scripts = '
<script>
    // Enrollment Trends Chart
    const enrollmentCtx = document.getElementById("enrollmentTrendsChart").getContext("2d");
    new Chart(enrollmentCtx, {
        type: "line",
        data: {
            labels: ' . json_encode(array_column($monthly_trends, 'month')) . ',
            datasets: [{
                label: "Total Applications",
                data: ' . json_encode(array_column($monthly_trends, 'total_applications')) . ',
                borderColor: "#667eea",
                backgroundColor: "rgba(102, 126, 234, 0.1)",
                tension: 0.4
            }, {
                label: "Approved",
                data: ' . json_encode(array_column($monthly_trends, 'approved')) . ',
                borderColor: "#28a745",
                backgroundColor: "rgba(40, 167, 69, 0.1)",
                tension: 0.4
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: "top"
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
    
    function updateStatus(enrollmentId, childName) {
        console.log(\'updateStatus called with ID:\', enrollmentId, \'Name:\', childName);
        document.getElementById("updateEnrollmentId").value = enrollmentId;
        
        // Reset form
        document.getElementById("updateStatusForm").reset();
        
        const modal = new bootstrap.Modal(document.getElementById("updateStatusModal"));
        modal.show();
    }
    
    // Handle form submission
    document.getElementById("updateStatusForm").addEventListener("submit", function(e) {
        const enrollmentId = document.getElementById("updateEnrollmentId").value;
        const status = this.querySelector(\'select[name="status"]\').value;
        
        if (!enrollmentId || !status) {
            e.preventDefault();
            alert("Please select a status.");
            return false;
        }
        
        console.log(\'Submitting enrollment update - ID:\', enrollmentId, \'Status:\', status);
        
        // Show loading state
        const submitBtn = this.querySelector(\'button[type="submit"]\');
        const originalText = submitBtn.innerHTML;
        submitBtn.innerHTML = \'<i class="fas fa-spinner fa-spin me-1"></i>Updating...\';
        submitBtn.disabled = true;
        
        // Re-enable after a delay in case of error
        setTimeout(() => {
            submitBtn.innerHTML = originalText;
            submitBtn.disabled = false;
        }, 5000);
    });
    
    // Quick approve function
    function quickApprove(enrollmentId, childName) {
        if (confirm(\'Are you sure you want to approve the enrollment for \' + childName + \'?\')) {
            console.log(\'Quick approving enrollment ID:\', enrollmentId);
            
            // Create and submit form
            const form = document.createElement("form");
            form.method = "POST";
            form.innerHTML = \'<input type="hidden" name="action" value="update_status">\' +
                \'<input type="hidden" name="enrollment_id" value="\' + enrollmentId + \'">\' +
                \'<input type="hidden" name="status" value="approved">\' +
                \'<input type="hidden" name="admin_notes" value="Quick approved by admin">\';
            document.body.appendChild(form);
            form.submit();
        }
    }
    
    function viewEnrollment(enrollmentId) {
        // Load enrollment details via AJAX
        fetch("get_enrollment.php?id=" + enrollmentId)
            .then(response => response.text())
            .then(html => {
                document.getElementById("enrollmentDetails").innerHTML = html;
                const modal = new bootstrap.Modal(document.getElementById("viewEnrollmentModal"));
                modal.show();
            })
            .catch(error => {
                console.error(\'Error:\', error);
                AdminUtils.showError(\'Failed to load enrollment details\');
            });
    }
    
    function deleteEnrollment(enrollmentId, childName) {
        AdminUtils.confirmAction(\'Are you sure you want to delete the enrollment application for \' + childName + \'?\', function() {
            const form = document.createElement("form");
            form.method = "POST";
            form.innerHTML = "<input type=\\"hidden\\" name=\\"action\\" value=\\"delete\\"><input type=\\"hidden\\" name=\\"enrollment_id\\" value=\\"" + enrollmentId + "\\">";
            document.body.appendChild(form);
            form.submit();
        });
    }
    
    function exportEnrollments() {
        AdminUtils.exportTableToCSV(\'enrollmentsTable\', \'enrollments_data.csv\');
    }
    
    // Date of birth validation for age restriction (2-10 years)
    document.addEventListener(\'DOMContentLoaded\', function() {
        const dateOfBirthInput = document.getElementById(\'enrollment_date_of_birth\');
        if (dateOfBirthInput) {
            // Calculate min and max dates for 2-10 years old
            const today = new Date();
            const minDate = new Date(today.getFullYear() - 10, today.getMonth(), today.getDate());
            const maxDate = new Date(today.getFullYear() - 2, today.getMonth(), today.getDate());
            
            // Set min and max attributes
            dateOfBirthInput.min = minDate.toISOString().split(\'T\')[0];
            dateOfBirthInput.max = maxDate.toISOString().split(\'T\')[0];
            
            // Validate age on input change
            dateOfBirthInput.addEventListener(\'change\', function() {
                validateEnrollmentAge(this);
            });
            
            // Validate age on blur
            dateOfBirthInput.addEventListener(\'blur\', function() {
                validateEnrollmentAge(this);
            });
        }
    });

    // Function to validate age for enrollment form
    function validateEnrollmentAge(input) {
        const selectedDate = new Date(input.value);
        const today = new Date();
        const age = today.getFullYear() - selectedDate.getFullYear();
        const monthDiff = today.getMonth() - selectedDate.getMonth();
        
        // Calculate exact age
        let exactAge = age;
        if (monthDiff < 0 || (monthDiff === 0 && today.getDate() < selectedDate.getDate())) {
            exactAge--;
        }
        
        if (exactAge < 2 || exactAge > 10) {
            input.classList.add(\'is-invalid\');
            return false;
        } else {
            input.classList.remove(\'is-invalid\');
            return true;
        }
    }
</script>
';

// Include footer
include 'includes/footer.php';
?> 