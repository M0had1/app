<?php
// Include admin permissions
require_once 'admin_permissions.php';

// Set page variables
$page_title = 'Admin Permissions Summary';
$page_description = 'Complete overview of admin permissions and capabilities';
$page_icon = 'fas fa-shield-alt';

// Get all capabilities
$capabilities = get_admin_capabilities();
$permissions_summary = get_admin_permissions_summary();

// Log permissions summary access
log_admin_action_enhanced('Permissions summary accessed', 'Admin permissions overview displayed');

// Include header
include 'includes/header.php';
?>

<!-- Permissions Overview -->
<div class="row mb-4">
    <div class="col-12">
        <div class="card border-primary">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0">
                    <i class="fas fa-shield-alt me-2"></i>
                    Admin Permissions Summary
                </h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-3 text-center">
                        <h2 class="text-primary"><?php echo $permissions_summary['granted_permissions']; ?></h2>
                        <p class="text-muted">Active Permissions</p>
                    </div>
                    <div class="col-md-3 text-center">
                        <h2 class="text-success"><?php echo $permissions_summary['permission_percentage']; ?>%</h2>
                        <p class="text-muted">Access Level</p>
                    </div>
                    <div class="col-md-3 text-center">
                        <h2 class="text-info"><?php echo get_admin_role_display($admin_data['role']); ?></h2>
                        <p class="text-muted">Admin Role</p>
                    </div>
                    <div class="col-md-3 text-center">
                        <h2 class="text-warning"><?php echo is_super_admin() ? 'Full Access' : 'Standard Access'; ?></h2>
                        <p class="text-muted">Access Type</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Detailed Permissions -->
<div class="row">
    <!-- People Management -->
    <div class="col-md-6 mb-4">
        <div class="card h-100 border-success">
            <div class="card-header bg-success text-white">
                <h6 class="mb-0">
                    <i class="fas fa-users me-2"></i>
                    People Management Permissions
                </h6>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-6">
                        <div class="d-flex align-items-center mb-3">
                            <i class="fas fa-check-circle text-success me-2"></i>
                            <span>Manage Children</span>
                        </div>
                        <div class="d-flex align-items-center mb-3">
                            <i class="fas fa-check-circle text-success me-2"></i>
                            <span>Manage Staff</span>
                        </div>
                        <div class="d-flex align-items-center mb-3">
                            <i class="fas fa-check-circle text-success me-2"></i>
                            <span>Manage Enrollments</span>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="d-flex align-items-center mb-3">
                            <i class="fas fa-check-circle text-success me-2"></i>
                            <span>Manage Contacts</span>
                        </div>
                        <div class="d-flex align-items-center mb-3">
                            <i class="fas fa-check-circle text-success me-2"></i>
                            <span>View All Records</span>
                        </div>
                        <div class="d-flex align-items-center mb-3">
                            <i class="fas fa-check-circle text-success me-2"></i>
                            <span>Edit All Records</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Operations Management -->
    <div class="col-md-6 mb-4">
        <div class="card h-100 border-info">
            <div class="card-header bg-info text-white">
                <h6 class="mb-0">
                    <i class="fas fa-calendar-alt me-2"></i>
                    Operations Management Permissions
                </h6>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-6">
                        <div class="d-flex align-items-center mb-3">
                            <i class="fas fa-check-circle text-success me-2"></i>
                            <span>Manage Attendance</span>
                        </div>
                        <div class="d-flex align-items-center mb-3">
                            <i class="fas fa-check-circle text-success me-2"></i>
                            <span>Manage Activities</span>
                        </div>
                        <div class="d-flex align-items-center mb-3">
                            <i class="fas fa-check-circle text-success me-2"></i>
                            <span>Manage Schedules</span>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="d-flex align-items-center mb-3">
                            <i class="fas fa-check-circle text-success me-2"></i>
                            <span>Manage Payments</span>
                        </div>
                        <div class="d-flex align-items-center mb-3">
                            <i class="fas fa-check-circle text-success me-2"></i>
                            <span>View Reports</span>
                        </div>
                        <div class="d-flex align-items-center mb-3">
                            <i class="fas fa-check-circle text-success me-2"></i>
                            <span>Export Data</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- System Management -->
    <div class="col-md-6 mb-4">
        <div class="card h-100 border-warning">
            <div class="card-header bg-warning text-white">
                <h6 class="mb-0">
                    <i class="fas fa-cogs me-2"></i>
                    System Management Permissions
                </h6>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-6">
                        <div class="d-flex align-items-center mb-3">
                            <i class="fas fa-check-circle text-success me-2"></i>
                            <span>Manage Messages</span>
                        </div>
                        <div class="d-flex align-items-center mb-3">
                            <i class="fas fa-check-circle text-success me-2"></i>
                            <span>Manage Documents</span>
                        </div>
                        <div class="d-flex align-items-center mb-3">
                            <i class="fas fa-check-circle text-success me-2"></i>
                            <span>Manage Settings</span>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="d-flex align-items-center mb-3">
                            <i class="fas fa-check-circle text-success me-2"></i>
                            <span>View System Logs</span>
                        </div>
                        <div class="d-flex align-items-center mb-3">
                            <i class="fas fa-check-circle text-success me-2"></i>
                            <span>Manage Users</span>
                        </div>
                        <div class="d-flex align-items-center mb-3">
                            <i class="fas fa-check-circle text-success me-2"></i>
                            <span>Import Data</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Advanced Permissions -->
    <div class="col-md-6 mb-4">
        <div class="card h-100 border-danger">
            <div class="card-header bg-danger text-white">
                <h6 class="mb-0">
                    <i class="fas fa-crown me-2"></i>
                    Advanced Permissions
                </h6>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-6">
                        <div class="d-flex align-items-center mb-3">
                            <i class="fas fa-check-circle text-success me-2"></i>
                            <span>Delete Records</span>
                        </div>
                        <div class="d-flex align-items-center mb-3">
                            <i class="fas fa-check-circle text-success me-2"></i>
                            <span>Edit Records</span>
                        </div>
                        <div class="d-flex align-items-center mb-3">
                            <i class="fas fa-check-circle text-success me-2"></i>
                            <span>Create Records</span>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="d-flex align-items-center mb-3">
                            <i class="fas fa-check-circle text-success me-2"></i>
                            <span>View Records</span>
                        </div>
                        <div class="d-flex align-items-center mb-3">
                            <i class="fas fa-check-circle text-success me-2"></i>
                            <span>Full Access</span>
                        </div>
                        <div class="d-flex align-items-center mb-3">
                            <i class="fas fa-check-circle text-success me-2"></i>
                            <span>System Control</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Super Admin Features -->
<?php if (is_super_admin()): ?>
<div class="row mb-4">
    <div class="col-12">
        <div class="card border-danger">
            <div class="card-header bg-danger text-white">
                <h5 class="mb-0">
                    <i class="fas fa-crown me-2"></i>
                    Super Administrator Exclusive Features
                </h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-3 mb-3">
                        <div class="text-center">
                            <i class="fas fa-database fa-2x text-danger mb-2"></i>
                            <h6>Database Manager</h6>
                            <small class="text-muted">Full database access and management</small>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="text-center">
                            <i class="fas fa-download fa-2x text-danger mb-2"></i>
                            <h6>Backup Manager</h6>
                            <small class="text-muted">System backup and restore</small>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="text-center">
                            <i class="fas fa-lock fa-2x text-danger mb-2"></i>
                            <h6>Security Manager</h6>
                            <small class="text-muted">Security settings and access control</small>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="text-center">
                            <i class="fas fa-list-alt fa-2x text-danger mb-2"></i>
                            <h6>System Logs</h6>
                            <small class="text-muted">Complete system activity logs</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Permission Details Table -->
<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="fas fa-list me-2"></i>
                    Detailed Permission Breakdown
                </h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>Permission</th>
                                <th>Status</th>
                                <th>Description</th>
                                <th>Access Level</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($capabilities as $capability => $status): ?>
                            <tr>
                                <td>
                                    <strong><?php echo ucwords(str_replace('_', ' ', $capability)); ?></strong>
                                </td>
                                <td>
                                    <?php if ($status): ?>
                                        <span class="badge bg-success">Granted</span>
                                    <?php else: ?>
                                        <span class="badge bg-danger">Denied</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php
                                    $descriptions = [
                                        'manage_children' => 'Full access to manage children records',
                                        'manage_staff' => 'Full access to manage staff records',
                                        'manage_enrollments' => 'Full access to manage enrollment applications',
                                        'manage_attendance' => 'Full access to manage attendance records',
                                        'manage_activities' => 'Full access to manage activities',
                                        'manage_schedules' => 'Full access to manage schedules',
                                        'manage_payments' => 'Full access to manage payments',
                                        'manage_messages' => 'Full access to manage messages',
                                        'manage_documents' => 'Full access to manage documents',
                                        'manage_contacts' => 'Full access to manage contacts',
                                        'view_reports' => 'Full access to view all reports',
                                        'manage_settings' => 'Full access to manage system settings',
                                        'delete_records' => 'Permission to delete any record',
                                        'edit_records' => 'Permission to edit any record',
                                        'create_records' => 'Permission to create new records',
                                        'view_records' => 'Permission to view any record',
                                        'export_data' => 'Permission to export data',
                                        'import_data' => 'Permission to import data',
                                        'manage_logs' => 'Permission to manage system logs',
                                        'manage_users' => 'Permission to manage user accounts',
                                        'manage_database' => 'Permission to manage database',
                                        'manage_backups' => 'Permission to manage backups',
                                        'manage_security' => 'Permission to manage security settings',
                                        'full_access' => 'Complete system access'
                                    ];
                                    echo $descriptions[$capability] ?? 'Permission for ' . $capability;
                                    ?>
                                </td>
                                <td>
                                    <?php if (strpos($capability, 'manage_') === 0): ?>
                                        <span class="badge bg-primary">Management</span>
                                    <?php elseif (strpos($capability, 'view_') === 0): ?>
                                        <span class="badge bg-info">View</span>
                                    <?php elseif (strpos($capability, 'edit_') === 0 || strpos($capability, 'create_') === 0 || strpos($capability, 'delete_') === 0): ?>
                                        <span class="badge bg-warning">Modify</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">System</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Log permissions summary access
document.addEventListener('DOMContentLoaded', function() {
    console.log('Admin permissions summary loaded');
    console.log('Total permissions:', <?php echo $permissions_summary['total_permissions']; ?>);
    console.log('Granted permissions:', <?php echo $permissions_summary['granted_permissions']; ?>);
    console.log('Permission percentage:', <?php echo $permissions_summary['permission_percentage']; ?>);
});
</script>

<?php
// Include footer
include 'includes/footer.php';
?> 