<?php
// Include admin permissions
require_once 'admin_permissions.php';

// Set page variables
$page_title = 'Admin Dashboard';
$page_description = 'Complete admin control panel with full system access';
$page_icon = 'fas fa-shield-alt';

// Get admin capabilities
$capabilities = get_admin_capabilities();
$permissions_summary = get_admin_permissions_summary();

// Log dashboard access
log_admin_action_enhanced('Dashboard accessed', 'Admin dashboard loaded with full permissions');

// Include header
include 'includes/header.php';
?>

<!-- Quick Actions -->
<div class="row mb-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="fas fa-bolt me-2"></i>
                    Quick Actions
                </h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-2 col-sm-4 mb-3">
                        <div class="d-grid">
                            <a href="children.php" class="btn btn-primary">
                                <i class="fas fa-child me-2"></i>Manage Children
                            </a>
                        </div>
                    </div>
                    <div class="col-md-2 col-sm-4 mb-3">
                        <div class="d-grid">
                            <a href="staff.php" class="btn btn-info">
                                <i class="fas fa-users me-2"></i>Manage Staff
                            </a>
                        </div>
                    </div>
                    <div class="col-md-2 col-sm-4 mb-3">
                        <div class="d-grid">
                            <a href="enrollments.php" class="btn btn-success">
                                <i class="fas fa-user-plus me-2"></i>Enrollments
                            </a>
                        </div>
                    </div>
                    <div class="col-md-2 col-sm-4 mb-3">
                        <div class="d-grid">
                            <a href="payments.php" class="btn btn-warning">
                                <i class="fas fa-credit-card me-2"></i>Payments
                            </a>
                        </div>
                    </div>
                    <div class="col-md-2 col-sm-4 mb-3">
                        <div class="d-grid">
                            <a href="reports.php" class="btn btn-secondary">
                                <i class="fas fa-chart-bar me-2"></i>Reports
                            </a>
                        </div>
                    </div>
                    <div class="col-md-2 col-sm-4 mb-3">
                        <div class="d-grid">
                            <a href="settings.php" class="btn btn-dark">
                                <i class="fas fa-cog me-2"></i>Settings
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- System Management Cards -->
<div class="row mb-4">
    <div class="col-md-4 mb-3">
        <div class="card h-100 border-success">
            <div class="card-header bg-success text-white">
                <h6 class="mb-0">
                    <i class="fas fa-users me-2"></i>
                    People Management
                </h6>
            </div>
            <div class="card-body">
                <ul class="list-unstyled mb-0">
                    <li><i class="fas fa-check text-success me-2"></i>Manage Children</li>
                    <li><i class="fas fa-check text-success me-2"></i>Manage Staff</li>
                    <li><i class="fas fa-check text-success me-2"></i>Manage Enrollments</li>
                    <li><i class="fas fa-check text-success me-2"></i>Manage Contacts</li>
                </ul>
            </div>
        </div>
    </div>
    
    <div class="col-md-4 mb-3">
        <div class="card h-100 border-info">
            <div class="card-header bg-info text-white">
                <h6 class="mb-0">
                    <i class="fas fa-calendar-alt me-2"></i>
                    Operations Management
                </h6>
            </div>
            <div class="card-body">
                <ul class="list-unstyled mb-0">
                    <li><i class="fas fa-check text-success me-2"></i>Manage Attendance</li>
                    <li><i class="fas fa-check text-success me-2"></i>Manage Activities</li>
                    <li><i class="fas fa-check text-success me-2"></i>Manage Schedules</li>
                    <li><i class="fas fa-check text-success me-2"></i>Manage Payments</li>
                </ul>
            </div>
        </div>
    </div>
    
    <div class="col-md-4 mb-3">
        <div class="card h-100 border-warning">
            <div class="card-header bg-warning text-white">
                <h6 class="mb-0">
                    <i class="fas fa-cogs me-2"></i>
                    System Management
                </h6>
            </div>
            <div class="card-body">
                <ul class="list-unstyled mb-0">
                    <li><i class="fas fa-check text-success me-2"></i>Manage Messages</li>
                    <li><i class="fas fa-check text-success me-2"></i>Manage Documents</li>
                    <li><i class="fas fa-check text-success me-2"></i>View Reports</li>
                    <li><i class="fas fa-check text-success me-2"></i>Manage Settings</li>
                </ul>
            </div>
        </div>
    </div>
</div>

<!-- Additional Quick Links -->
<div class="row">
    <div class="col-md-6 mb-3">
        <div class="card">
            <div class="card-header">
                <h6 class="mb-0">
                    <i class="fas fa-tasks me-2"></i>
                    Daily Tasks
                </h6>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-6 mb-2">
                        <a href="attendance.php" class="btn btn-outline-primary btn-sm w-100">
                            <i class="fas fa-clipboard-check me-1"></i>Attendance
                        </a>
                    </div>
                    <div class="col-6 mb-2">
                        <a href="activities.php" class="btn btn-outline-success btn-sm w-100">
                            <i class="fas fa-gamepad me-1"></i>Activities
                        </a>
                    </div>
                    <div class="col-6 mb-2">
                        <a href="messages.php" class="btn btn-outline-info btn-sm w-100">
                            <i class="fas fa-envelope me-1"></i>Messages
                        </a>
                    </div>
                    <div class="col-6 mb-2">
                        <a href="documents.php" class="btn btn-outline-warning btn-sm w-100">
                            <i class="fas fa-file-alt me-1"></i>Documents
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-6 mb-3">
        <div class="card">
            <div class="card-header">
                <h6 class="mb-0">
                    <i class="fas fa-chart-line me-2"></i>
                    Quick Stats
                </h6>
            </div>
            <div class="card-body">
                <div class="row text-center">
                    <div class="col-6">
                        <h4 class="text-primary mb-1"><?php echo $permissions_summary['granted_permissions'] ?? 0; ?></h4>
                        <small class="text-muted">Active Permissions</small>
                    </div>
                    <div class="col-6">
                        <h4 class="text-success mb-1"><?php echo get_admin_role_display($admin_data['role'] ?? 'admin'); ?></h4>
                        <small class="text-muted">Admin Role</small>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Log admin actions
document.addEventListener('DOMContentLoaded', function() {
    console.log('Admin dashboard loaded with streamlined interface');
    console.log('Admin capabilities:', <?php echo json_encode($capabilities); ?>);
});
</script>

<?php
// Include footer
include 'includes/footer.php';
?> 