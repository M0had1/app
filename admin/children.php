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
$page_title = 'Children Management';
$page_description = 'Manage children records, enrollment status, and program assignments';
$page_icon = 'fas fa-child';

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
                    $stmt = $pdo->prepare("INSERT INTO children (first_name, last_name, date_of_birth, gender, allergies, medical_conditions, parent_name, parent_phone, parent_email, emergency_contact, address, enrollment_date, program_type, schedule_type, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                    $stmt->execute([
                        $_POST['first_name'],
                        $_POST['last_name'],
                        $_POST['date_of_birth'],
                        $_POST['gender'],
                        $_POST['allergies'] ?? null,
                        $_POST['medical_conditions'] ?? null,
                        $_POST['parent_name'],
                        $_POST['parent_phone'],
                        $_POST['parent_email'],
                        $_POST['emergency_contact'],
                        $_POST['address'],
                        $_POST['enrollment_date'],
                        $_POST['program_type'],
                        $_POST['schedule_type'],
                        'active'
                    ]);
                    $message = 'Child added successfully!';
                    $message_type = 'success';
                    break;
                    
                case 'update':
                    $stmt = $pdo->prepare("UPDATE children SET first_name = ?, last_name = ?, date_of_birth = ?, gender = ?, parent_name = ?, parent_phone = ?, parent_email = ?, emergency_contact = ?, address = ?, program_type = ?, schedule_type = ?, status = ? WHERE id = ?");
                    $stmt->execute([
                        $_POST['first_name'],
                        $_POST['last_name'],
                        $_POST['date_of_birth'],
                        $_POST['gender'],
                        $_POST['parent_name'],
                        $_POST['parent_phone'],
                        $_POST['parent_email'],
                        $_POST['emergency_contact'],
                        $_POST['address'],
                        $_POST['program_type'],
                        $_POST['schedule_type'],
                        $_POST['status'],
                        $_POST['child_id']
                    ]);
                    $message = 'Child updated successfully!';
                    $message_type = 'success';
                    break;
                    
                case 'delete':
                    $stmt = $pdo->prepare("UPDATE children SET status = 'inactive' WHERE id = ?");
                    $stmt->execute([$_POST['child_id']]);
                    $message = 'Child deactivated successfully!';
                    $message_type = 'success';
                    break;
            }
        }
    } catch(PDOException $e) {
        $message = 'Error: ' . $e->getMessage();
        $message_type = 'danger';
    }
}

// Get children data
$search = $_GET['search'] ?? '';
$program_filter = $_GET['program'] ?? '';
$status_filter = $_GET['status'] ?? 'active';

$where_conditions = ["status = ?"];
$params = [$status_filter];

if ($search) {
    $where_conditions[] = "(first_name LIKE ? OR last_name LIKE ? OR parent_name LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($program_filter) {
    $where_conditions[] = "program_type = ?";
    $params[] = $program_filter;
}

$where_clause = implode(' AND ', $where_conditions);

$stmt = $pdo->prepare("SELECT * FROM children WHERE $where_clause ORDER BY first_name, last_name");
$stmt->execute($params);
$children = $stmt->fetchAll();

// Get program statistics
$stmt = $pdo->query("SELECT program_type, COUNT(*) as count FROM children WHERE status = 'active' GROUP BY program_type");
$program_stats = $stmt->fetchAll();
?>

<!-- Page Actions -->
<?php
$page_actions = '
<div class="d-flex gap-2">
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addChildModal">
        <i class="fas fa-plus me-1"></i>Add Child
    </button>
    <button class="btn btn-outline-secondary" onclick="exportChildren()">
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
    <?php foreach ($program_stats as $stat): ?>
        <div class="col-md-3 col-sm-6 mb-3">
            <div class="metric-card info">
                <i class="fas fa-child"></i>
                <h3><?php echo $stat['count']; ?></h3>
                <p><?php echo ucfirst($stat['program_type']); ?> Children</p>
            </div>
        </div>
    <?php endforeach; ?>
    <div class="col-md-3 col-sm-6 mb-3">
        <div class="metric-card success">
            <i class="fas fa-users"></i>
            <h3><?php echo array_sum(array_column($program_stats, 'count')); ?></h3>
            <p>Total Active Children</p>
        </div>
    </div>
</div>

<!-- Filters -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" class="row g-3">
            <div class="col-md-4">
                <label class="form-label">Search</label>
                <input type="text" name="search" class="form-control" placeholder="Search by name or parent..." value="<?php echo htmlspecialchars($search); ?>">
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

<!-- Children Table -->
<div class="card">
    <div class="card-header">
        <h5 class="mb-0">
            <i class="fas fa-child text-primary me-2"></i>
            Children Records
        </h5>
    </div>
    <div class="card-body">
        <?php if (empty($children)): ?>
            <div class="text-center text-muted py-5">
                <i class="fas fa-child fa-3x mb-3"></i>
                <h5>No children found</h5>
                <p>Try adjusting your search criteria or add a new child.</p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover" id="childrenTable">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Age</th>
                            <th>Program</th>
                            <th>Parent</th>
                            <th>Contact</th>
                            <th>Enrollment Date</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($children as $child): ?>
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
                                    <?php 
                                    $birth_date = new DateTime($child['date_of_birth']);
                                    $today = new DateTime();
                                    $age = $today->diff($birth_date);
                                    echo $age->y . 'y ' . $age->m . 'm';
                                    ?>
                                </td>
                                <td>
                                    <span class="badge bg-info"><?php echo ucfirst($child['program_type']); ?></span>
                                    <br><small class="text-muted"><?php echo ucfirst(str_replace('_', ' ', $child['schedule_type'])); ?></small>
                                    <?php if (!empty($child['allergies']) || !empty($child['medical_conditions'])): ?>
                                        <br><small class="text-warning"><i class="fas fa-exclamation-triangle"></i> Medical Info</small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <strong><?php echo htmlspecialchars($child['parent_name']); ?></strong>
                                    <br><small class="text-muted"><?php echo htmlspecialchars($child['parent_email']); ?></small>
                                </td>
                                <td>
                                    <i class="fas fa-phone me-1"></i><?php echo htmlspecialchars($child['parent_phone']); ?>
                                    <br><small class="text-muted">Emergency: <?php echo htmlspecialchars($child['emergency_contact']); ?></small>
                                </td>
                                <td>
                                    <?php echo date('M j, Y', strtotime($child['enrollment_date'])); ?>
                                </td>
                                <td>
                                    <span class="badge bg-<?php echo $child['status'] === 'active' ? 'success' : 'secondary'; ?>">
                                        <?php echo ucfirst($child['status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="btn-group" role="group">
                                        <button class="btn btn-sm btn-outline-primary" onclick="editChild(<?php echo $child['id']; ?>)">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button class="btn btn-sm btn-outline-info" onclick="viewChild(<?php echo $child['id']; ?>)">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                        <?php if ($child['status'] === 'active'): ?>
                                            <button class="btn btn-sm btn-outline-danger" onclick="deleteChild(<?php echo $child['id']; ?>, '<?php echo htmlspecialchars($child['first_name'] . ' ' . $child['last_name']); ?>')">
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

<!-- Add Child Modal -->
<div class="modal fade" id="addChildModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="fas fa-plus text-primary me-2"></i>
                    Add New Child
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" data-validate>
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
                                <label class="form-label">Date of Birth *</label>
                                <input type="date" name="date_of_birth" id="admin_date_of_birth" class="form-control" 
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
                                <label class="form-label">Parent Name *</label>
                                <input type="text" name="parent_name" class="form-control" required>
                            </div>
                        </div>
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
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Parent Email</label>
                                <input type="email" name="parent_email" class="form-control">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Emergency Contact *</label>
                                <input type="tel" name="emergency_contact" class="form-control" 
                                       pattern="[0-9]{10}" maxlength="10" 
                                       placeholder="10 digits only (e.g., 0712345678)" required>
                                <div class="invalid-feedback">
                                    Please enter a valid 10-digit phone number.
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Address</label>
                        <textarea name="address" class="form-control" rows="2"></textarea>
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
                    
                    <div class="mb-3">
                        <label class="form-label">Enrollment Date *</label>
                        <input type="date" name="enrollment_date" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save me-1"></i>Add Child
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
    function editChild(childId) {
        // Implement edit functionality
        AdminUtils.showInfo('Edit functionality will be implemented soon.');
    }
    
    function viewChild(childId) {
        // Implement view functionality
        AdminUtils.showInfo('View functionality will be implemented soon.');
    }
    
    function deleteChild(childId, childName) {
        AdminUtils.confirmAction('Are you sure you want to deactivate ' + childName + '?', function() {
            const form = document.createElement('form');
            form.method = 'POST';
            form.innerHTML = '<input type=\"hidden\" name=\"action\" value=\"delete\"><input type=\"hidden\" name=\"child_id\" value=\"' + childId + '\">';
            document.body.appendChild(form);
            form.submit();
        });
    }
    
    function exportChildren() {
        AdminUtils.exportTableToCSV('childrenTable', 'children_data.csv');
    }
    
    // Date of birth validation for age restriction (2-10 years)
    document.addEventListener('DOMContentLoaded', function() {
        const dateOfBirthInput = document.getElementById('admin_date_of_birth');
        if (dateOfBirthInput) {
            // Calculate min and max dates for 2-10 years old
            const today = new Date();
            const minDate = new Date(today.getFullYear() - 10, today.getMonth(), today.getDate());
            const maxDate = new Date(today.getFullYear() - 2, today.getMonth(), today.getDate());
            
            // Set min and max attributes
            dateOfBirthInput.min = minDate.toISOString().split('T')[0];
            dateOfBirthInput.max = maxDate.toISOString().split('T')[0];
            
            // Validate age on input change
            dateOfBirthInput.addEventListener('change', function() {
                validateAdminAge(this);
            });
            
            // Validate age on blur
            dateOfBirthInput.addEventListener('blur', function() {
                validateAdminAge(this);
            });
        }
    });

    // Function to validate age for admin form
    function validateAdminAge(input) {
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
            input.classList.add('is-invalid');
            return false;
        } else {
            input.classList.remove('is-invalid');
            return true;
        }
    }
</script>
";

// Include footer
include 'includes/footer.php';
?> 