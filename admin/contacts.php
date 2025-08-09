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
$page_title = 'Contact Management';
$page_description = 'Manage parent contacts, emergency contacts, and communication records';
$page_icon = 'fas fa-address-book';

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
                    $stmt = $pdo->prepare("INSERT INTO contacts (name, relationship, phone, email, address, child_id, is_emergency_contact, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                    $stmt->execute([
                        $_POST['name'],
                        $_POST['relationship'],
                        $_POST['phone'],
                        $_POST['email'] ?: null,
                        $_POST['address'] ?: null,
                        $_POST['child_id'] ?: null,
                        isset($_POST['is_emergency_contact']) ? 1 : 0,
                        $_POST['notes'] ?: null
                    ]);
                    $message = 'Contact added successfully!';
                    $message_type = 'success';
                    break;
                    
                case 'update':
                    $stmt = $pdo->prepare("UPDATE contacts SET name = ?, relationship = ?, phone = ?, email = ?, address = ?, child_id = ?, is_emergency_contact = ?, notes = ? WHERE id = ?");
                    $stmt->execute([
                        $_POST['name'],
                        $_POST['relationship'],
                        $_POST['phone'],
                        $_POST['email'] ?: null,
                        $_POST['address'] ?: null,
                        $_POST['child_id'] ?: null,
                        isset($_POST['is_emergency_contact']) ? 1 : 0,
                        $_POST['notes'] ?: null,
                        $_POST['contact_id']
                    ]);
                    $message = 'Contact updated successfully!';
                    $message_type = 'success';
                    break;
                    
                case 'delete':
                    $stmt = $pdo->prepare("DELETE FROM contacts WHERE id = ?");
                    $stmt->execute([$_POST['contact_id']]);
                    $message = 'Contact deleted successfully!';
                    $message_type = 'success';
                    break;
            }
        }
    } catch(PDOException $e) {
        $message = 'Error: ' . $e->getMessage();
        $message_type = 'danger';
    }
}

// Get contacts data
$search = $_GET['search'] ?? '';
$relationship_filter = $_GET['relationship'] ?? '';

$where_conditions = ["1=1"];
$params = [];

if ($search) {
    $where_conditions[] = "(c.name LIKE ? OR c.phone LIKE ? OR c.email LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($relationship_filter) {
    $where_conditions[] = "c.relationship = ?";
    $params[] = $relationship_filter;
}

$where_clause = implode(' AND ', $where_conditions);

$stmt = $pdo->prepare("SELECT c.* FROM contacts c WHERE $where_clause ORDER BY c.name");
$stmt->execute($params);
$contacts = $stmt->fetchAll();

// Get contact statistics
$stmt = $pdo->query("SELECT 
    relationship,
    COUNT(*) as count
    FROM contacts 
    GROUP BY relationship");
$contact_stats = $stmt->fetchAll();

// Get emergency contacts
$stmt = $pdo->query("SELECT COUNT(*) as emergency_count FROM contacts WHERE is_emergency_contact = 1");
$emergency_count = $stmt->fetchColumn();
?>

<!-- Page Actions -->
<?php
$page_actions = '
<div class="d-flex gap-2">
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addContactModal">
        <i class="fas fa-plus me-1"></i>Add Contact
    </button>
    <button class="btn btn-outline-secondary" onclick="exportContacts()">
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
    <?php foreach ($contact_stats as $stat): ?>
        <div class="col-md-3 col-sm-6 mb-3">
            <div class="metric-card info">
                <i class="fas fa-user"></i>
                <h3><?php echo $stat['count']; ?></h3>
                <p><?php echo ucfirst($stat['relationship']); ?> Contacts</p>
            </div>
        </div>
    <?php endforeach; ?>
    <div class="col-md-3 col-sm-6 mb-3">
        <div class="metric-card warning">
            <i class="fas fa-exclamation-triangle"></i>
            <h3><?php echo $emergency_count; ?></h3>
            <p>Emergency Contacts</p>
        </div>
    </div>
</div>

<!-- Filters -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" class="row g-3">
            <div class="col-md-4">
                <label class="form-label">Search</label>
                <input type="text" name="search" class="form-control" placeholder="Search by name, phone, or email..." value="<?php echo htmlspecialchars($search); ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label">Relationship</label>
                <select name="relationship" class="form-select">
                    <option value="">All Relationships</option>
                    <option value="parent" <?php echo $relationship_filter === 'parent' ? 'selected' : ''; ?>>Parent</option>
                    <option value="guardian" <?php echo $relationship_filter === 'guardian' ? 'selected' : ''; ?>>Guardian</option>
                    <option value="grandparent" <?php echo $relationship_filter === 'grandparent' ? 'selected' : ''; ?>>Grandparent</option>
                    <option value="sibling" <?php echo $relationship_filter === 'sibling' ? 'selected' : ''; ?>>Sibling</option>
                    <option value="other" <?php echo $relationship_filter === 'other' ? 'selected' : ''; ?>>Other</option>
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

<!-- Contacts Table -->
<div class="card">
    <div class="card-header">
        <h5 class="mb-0">
            <i class="fas fa-address-book text-primary me-2"></i>
            Contact Directory
        </h5>
    </div>
    <div class="card-body">
        <?php if (empty($contacts)): ?>
            <div class="text-center text-muted py-5">
                <i class="fas fa-address-book fa-3x mb-3"></i>
                <h5>No contacts found</h5>
                <p>Add contacts to build your directory.</p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover" id="contactsTable">
                    <thead>
                        <tr>
                            <th>Contact</th>
                            <th>Relationship</th>
                            <th>Contact Info</th>
                            <th>Emergency</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($contacts as $contact): ?>
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center me-3" style="width: 40px; height: 40px;">
                                            <i class="fas fa-user"></i>
                                        </div>
                                        <div>
                                            <h6 class="mb-0"><?php echo htmlspecialchars($contact['name'] ?? ''); ?></h6>
                                            <?php if (!empty($contact['address'])): ?>
                                                <small class="text-muted" data-bs-toggle="tooltip" title="<?php echo htmlspecialchars($contact['address']); ?>">
                                                    <?php echo htmlspecialchars(mb_strimwidth($contact['address'], 0, 30, '...')); ?>
                                                </small>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge bg-info"><i class="fas fa-user-tag me-1"></i><?php echo ucfirst($contact['relationship'] ?? ''); ?></span>
                                </td>
                                <td>
                                    <div>
                                        <i class="fas fa-phone me-1"></i><?php echo htmlspecialchars($contact['phone'] ?? ''); ?>
                                        <?php if (!empty($contact['email'])): ?>
                                            <br><i class="fas fa-envelope me-1"></i><?php echo htmlspecialchars($contact['email']); ?>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td>
                                    <?php if (!empty($contact['is_emergency_contact'])): ?>
                                        <span class="badge bg-danger"><i class="fas fa-exclamation-triangle me-1"></i>Emergency</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">Regular</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="dropdown">
                                        <button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown">
                                            <i class="fas fa-ellipsis-v"></i>
                                        </button>
                                        <ul class="dropdown-menu">
                                            <li><a class="dropdown-item" href="#" onclick="editContact(<?php echo $contact['id']; ?>)"><i class="fas fa-edit me-1"></i>Edit</a></li>
                                            <li><a class="dropdown-item text-danger" href="#" onclick="deleteContact(<?php echo $contact['id']; ?>, '<?php echo htmlspecialchars($contact['name'] ?? ''); ?>')"><i class="fas fa-trash me-1"></i>Delete</a></li>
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

<!-- Add Contact Modal -->
<div class="modal fade" id="addContactModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="fas fa-plus text-primary me-2"></i>
                    Add New Contact
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" data-validate>
                <div class="modal-body">
                    <input type="hidden" name="action" value="add">
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Full Name *</label>
                                <input type="text" name="name" class="form-control" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Relationship *</label>
                                <select name="relationship" class="form-select" required>
                                    <option value="">Select Relationship</option>
                                    <option value="parent">Parent</option>
                                    <option value="guardian">Guardian</option>
                                    <option value="grandparent">Grandparent</option>
                                    <option value="sibling">Sibling</option>
                                    <option value="other">Other</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Phone Number *</label>
                                <input type="tel" name="phone" class="form-control" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Email Address</label>
                                <input type="email" name="email" class="form-control">
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Assign to Child</label>
                                <select name="child_id" class="form-select">
                                    <option value="">Not Assigned</option>
                                    <?php foreach ($children as $child): ?>
                                        <option value="<?php echo $child['id']; ?>">
                                            <?php echo htmlspecialchars($child['first_name'] . ' ' . $child['last_name'] . ' (' . ucfirst($child['program_type']) . ')'); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Address</label>
                                <input type="text" name="address" class="form-control" placeholder="Street address, city, state">
                            </div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <div class="form-check">
                            <input type="checkbox" name="is_emergency_contact" class="form-check-input" id="emergencyContact">
                            <label class="form-check-label" for="emergencyContact">
                                Emergency Contact
                            </label>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Notes</label>
                        <textarea name="notes" class="form-control" rows="3" placeholder="Additional notes about this contact..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save me-1"></i>Add Contact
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
    function editContact(contactId) {
        // Implement edit functionality
        AdminUtils.showInfo('Edit functionality will be implemented soon.');
    }
    
    function viewContact(contactId) {
        // Implement view functionality
        AdminUtils.showInfo('View functionality will be implemented soon.');
    }
    
    function deleteContact(contactId, contactName) {
        AdminUtils.confirmAction('Are you sure you want to delete the contact \"' + contactName + '\"?', function() {
            const form = document.createElement('form');
            form.method = 'POST';
            form.innerHTML = '<input type=\"hidden\" name=\"action\" value=\"delete\"><input type=\"hidden\" name=\"contact_id\" value=\"' + contactId + '\">';
            document.body.appendChild(form);
            form.submit();
        });
    }
    
    function exportContacts() {
        AdminUtils.exportTableToCSV('contactsTable', 'contacts_data.csv');
    }
</script>
";

// Include footer
include 'includes/footer.php';
?> 