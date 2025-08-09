<?php
// Admin Authentication Check
// Include this file at the top of all admin pages to ensure proper authentication

// Check if session is already active before starting
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if admin is logged in
if (!isset($_SESSION['admin_id']) || !isset($_SESSION['admin_username'])) {
    // Redirect to login page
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
    die("Database connection failed: " . $e->getMessage());
}

// Verify admin still exists in database
try {
    $stmt = $pdo->prepare("SELECT * FROM admins WHERE id = ? AND username = ?");
    $stmt->execute([$_SESSION['admin_id'], $_SESSION['admin_username']]);
    $admin = $stmt->fetch();
    
    if (!$admin) {
        // Admin no longer exists, destroy session and redirect
        session_destroy();
        header('Location: login.php?error=session_expired');
        exit;
    }
    
    // Store admin data for use in pages
    $GLOBALS['admin_data'] = $admin;
    
} catch(PDOException $e) {
    die("Error verifying admin: " . $e->getMessage());
}

// Function to check if admin has specific role (for future role-based access)
function admin_has_role($role) {
    global $admin_data;
    return isset($admin_data['role']) && $admin_data['role'] === $role;
}

// Function to log admin actions
function log_admin_action($action, $details = '') {
    global $pdo, $admin_data;
    
    try {
        $stmt = $pdo->prepare("INSERT INTO system_logs (log_level, category, message, context, user_id, ip_address) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            'info',
            'admin_action',
            $action,
            json_encode(['details' => $details, 'page' => $_SERVER['PHP_SELF']]),
            $admin_data['id'],
            $_SERVER['REMOTE_ADDR'] ?? 'unknown'
        ]);
    } catch(PDOException $e) {
        // Silently fail logging to avoid breaking the main functionality
        error_log("Failed to log admin action: " . $e->getMessage());
    }
}

// Function to get admin info
function get_admin_info() {
    global $admin_data;
    return $admin_data;
}

// Log page access
log_admin_action('Page accessed: ' . basename($_SERVER['PHP_SELF']));
?> 