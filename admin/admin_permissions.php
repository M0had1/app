<?php
/**
 * Admin Permissions System
 * Grants full access to manage, edit, delete, and update everything in the app
 */

// Include authentication check
require_once 'auth_check.php';

/**
 * Admin Permission Functions
 */

// Check if admin has full access (super_admin role)
function admin_has_full_access() {
    global $admin_data;
    return isset($admin_data['role']) && $admin_data['role'] === 'super_admin';
}

// Check if admin can manage children
function admin_can_manage_children() {
    return true; // All admins can manage children
}

// Check if admin can manage staff
function admin_can_manage_staff() {
    return true; // All admins can manage staff
}

// Check if admin can manage enrollments
function admin_can_manage_enrollments() {
    return true; // All admins can manage enrollments
}

// Check if admin can manage attendance
function admin_can_manage_attendance() {
    return true; // All admins can manage attendance
}

// Check if admin can manage activities
function admin_can_manage_activities() {
    return true; // All admins can manage activities
}

// Check if admin can manage schedules
function admin_can_manage_schedules() {
    return true; // All admins can manage schedules
}

// Check if admin can manage payments
function admin_can_manage_payments() {
    return true; // All admins can manage payments
}

// Check if admin can manage messages
function admin_can_manage_messages() {
    return true; // All admins can manage messages
}

// Check if admin can manage documents
function admin_can_manage_documents() {
    return true; // All admins can manage documents
}

// Check if admin can manage contacts
function admin_can_manage_contacts() {
    return true; // All admins can manage contacts
}

// Check if admin can view reports
function admin_can_view_reports() {
    return true; // All admins can view reports
}

// Check if admin can manage settings
function admin_can_manage_settings() {
    return true; // All admins can manage settings
}

// Check if admin can delete records
function admin_can_delete($table, $record_id) {
    return true; // All admins can delete any record
}

// Check if admin can edit records
function admin_can_edit($table, $record_id) {
    return true; // All admins can edit any record
}

// Check if admin can create records
function admin_can_create($table) {
    return true; // All admins can create any record
}

// Check if admin can view records
function admin_can_view($table, $record_id = null) {
    return true; // All admins can view any record
}

// Check if admin can export data
function admin_can_export() {
    return true; // All admins can export data
}

// Check if admin can import data
function admin_can_import() {
    return true; // All admins can import data
}

// Check if admin can manage system logs
function admin_can_manage_logs() {
    return true; // All admins can manage logs
}

// Check if admin can manage user accounts
function admin_can_manage_users() {
    return true; // All admins can manage user accounts
}

// Check if admin can manage database
function admin_can_manage_database() {
    return admin_has_full_access(); // Only super_admin can manage database
}

// Check if admin can manage backups
function admin_can_manage_backups() {
    return admin_has_full_access(); // Only super_admin can manage backups
}

// Check if admin can manage security settings
function admin_can_manage_security() {
    return admin_has_full_access(); // Only super_admin can manage security
}

/**
 * Permission Enforcement Functions
 */

// Enforce permission check and redirect if not authorized
function enforce_permission($permission_function, $redirect_url = 'dashboard.php') {
    if (!$permission_function()) {
        log_admin_action('Permission denied', 'Attempted to access restricted area');
        header('Location: ' . $redirect_url . '?error=unauthorized');
        exit;
    }
}

// Enforce CRUD permissions
function enforce_crud_permission($action, $table, $record_id = null) {
    $permission_map = [
        'create' => 'admin_can_create',
        'read' => 'admin_can_view',
        'update' => 'admin_can_edit',
        'delete' => 'admin_can_delete'
    ];
    
    if (isset($permission_map[$action])) {
        $permission_function = $permission_map[$action];
        if (!$permission_function($table, $record_id)) {
            log_admin_action('CRUD permission denied', "Action: $action, Table: $table, Record: $record_id");
            return false;
        }
    }
    
    return true;
}

/**
 * Admin Action Logging
 */

// Log admin actions with enhanced details
function log_admin_action_enhanced($action, $details = '', $table = '', $record_id = null) {
    global $admin_data;
    
    $log_data = [
        'action' => $action,
        'details' => $details,
        'table' => $table,
        'record_id' => $record_id,
        'admin_id' => $admin_data['id'] ?? null,
        'admin_username' => $admin_data['username'] ?? null,
        'admin_role' => $admin_data['role'] ?? null,
        'ip_address' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
        'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown',
        'timestamp' => date('Y-m-d H:i:s'),
        'page' => $_SERVER['PHP_SELF'] ?? 'unknown'
    ];
    
    log_admin_action($action, json_encode($log_data));
}

/**
 * Admin Capabilities
 */

// Get all admin capabilities
function get_admin_capabilities() {
    return [
        'manage_children' => admin_can_manage_children(),
        'manage_staff' => admin_can_manage_staff(),
        'manage_enrollments' => admin_can_manage_enrollments(),
        'manage_attendance' => admin_can_manage_attendance(),
        'manage_activities' => admin_can_manage_activities(),
        'manage_schedules' => admin_can_manage_schedules(),
        'manage_payments' => admin_can_manage_payments(),
        'manage_messages' => admin_can_manage_messages(),
        'manage_documents' => admin_can_manage_documents(),
        'manage_contacts' => admin_can_manage_contacts(),
        'view_reports' => admin_can_view_reports(),
        'manage_settings' => admin_can_manage_settings(),
        'delete_records' => admin_can_delete('any', null),
        'edit_records' => admin_can_edit('any', null),
        'create_records' => admin_can_create('any'),
        'view_records' => admin_can_view('any'),
        'export_data' => admin_can_export(),
        'import_data' => admin_can_import(),
        'manage_logs' => admin_can_manage_logs(),
        'manage_users' => admin_can_manage_users(),
        'manage_database' => admin_can_manage_database(),
        'manage_backups' => admin_can_manage_backups(),
        'manage_security' => admin_can_manage_security(),
        'full_access' => admin_has_full_access()
    ];
}

/**
 * Security Functions
 */

// Sanitize input for admin operations
function sanitize_admin_input($input) {
    if (is_array($input)) {
        return array_map('sanitize_admin_input', $input);
    }
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

// Validate admin session
function validate_admin_session() {
    if (!isset($_SESSION['admin_id']) || !isset($_SESSION['admin_username'])) {
        return false;
    }
    
    // Check if session is not expired (8 hours)
    if (isset($_SESSION['login_time']) && (time() - $_SESSION['login_time']) > 28800) {
        session_destroy();
        return false;
    }
    
    return true;
}

// Refresh admin session
function refresh_admin_session() {
    if (isset($_SESSION['login_time'])) {
        $_SESSION['login_time'] = time();
    }
}

/**
 * Admin Utilities
 */

// Get admin role display name
function get_admin_role_display($role) {
    $role_names = [
        'super_admin' => 'Super Administrator',
        'admin' => 'Administrator',
        'manager' => 'Manager'
    ];
    
    return $role_names[$role] ?? $role;
}

// Check if admin is super admin
function is_super_admin() {
    return admin_has_full_access();
}

// Get admin permissions summary
function get_admin_permissions_summary() {
    $capabilities = get_admin_capabilities();
    $granted = array_filter($capabilities);
    $total = count($capabilities);
    
    return [
        'total_permissions' => $total,
        'granted_permissions' => count($granted),
        'permission_percentage' => round((count($granted) / $total) * 100, 2),
        'capabilities' => $capabilities
    ];
}

// Log admin permission check
function log_permission_check($permission, $result, $context = '') {
    $status = $result ? 'GRANTED' : 'DENIED';
    log_admin_action_enhanced("Permission Check: $permission - $status", $context);
}

// Initialize admin permissions
if (validate_admin_session()) {
    refresh_admin_session();
    
    // Log admin permissions summary on page load
    $permissions_summary = get_admin_permissions_summary();
    log_admin_action_enhanced(
        'Admin permissions loaded', 
        "Permissions: {$permissions_summary['granted_permissions']}/{$permissions_summary['total_permissions']} ({$permissions_summary['permission_percentage']}%)"
    );
} else {
    // Redirect to login if session is invalid
    header('Location: login.php?error=session_expired');
    exit;
}
?> 