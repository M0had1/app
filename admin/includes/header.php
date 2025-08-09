<?php
// Check if session is already active before starting
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Include admin permissions system
require_once __DIR__ . '/../admin_permissions.php';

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
    die("Database connection failed: " . $e->getMessage());
}

// Set current page for navigation highlighting
$current_page = basename($_SERVER['PHP_SELF'], '.php');

// Get admin capabilities for UI display
$admin_capabilities = get_admin_capabilities();
$permissions_summary = get_admin_permissions_summary();

// Log page access with permissions context
log_admin_action_enhanced(
    'Page accessed', 
    "Page: $current_page, Permissions: {$permissions_summary['granted_permissions']}/{$permissions_summary['total_permissions']}"
);

// Get admin info
$admin_id = $_SESSION['admin_id'];
$stmt = $pdo->prepare("SELECT * FROM admins WHERE id = ?");
$stmt->execute([$admin_id]);
$admin_data = $stmt->fetch();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title ?? 'Admin Panel'; ?> - Little Stars Daycare</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        :root {
            --primary-color: #667eea;
            --secondary-color: #764ba2;
            --success-color: #28a745;
            --warning-color: #ffc107;
            --danger-color: #dc3545;
            --info-color: #17a2b8;
            --light-color: #f8f9fa;
            --dark-color: #343a40;
            --border-radius: 15px;
            --box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            --transition: all 0.3s ease;
            
            /* Light mode colors */
            --bg-primary: #f5f7fa;
            --bg-secondary: #c3cfe2;
            --bg-card: white;
            --bg-sidebar: white;
            --text-primary: #343a40;
            --text-secondary: #6c757d;
            --border-color: #dee2e6;
        }
        
        /* Dark mode colors */
        [data-theme="dark"] {
            --bg-primary: #1a1a1a;
            --bg-secondary: #2d2d2d;
            --bg-card: #2d2d2d;
            --bg-sidebar: #2d2d2d;
            --text-primary: #ffffff;
            --text-secondary: #b0b0b0;
            --border-color: #404040;
            --box-shadow: 0 5px 15px rgba(0,0,0,0.3);
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            background: linear-gradient(135deg, var(--bg-primary) 0%, var(--bg-secondary) 100%);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            min-height: 100vh;
            overflow-x: hidden;
            color: var(--text-primary);
            transition: var(--transition);
        }
        
        /* Navigation */
        .navbar {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            box-shadow: var(--box-shadow);
            padding: 1rem 0;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 1030;
        }
        
        .navbar-brand {
            font-weight: 700;
            font-size: 1.5rem;
        }
        
        .navbar-nav .nav-link {
            color: rgba(255,255,255,0.9) !important;
            transition: var(--transition);
            padding: 0.5rem 1rem;
            border-radius: 25px;
            margin: 0 0.25rem;
        }
        
        .navbar-nav .nav-link:hover,
        .navbar-nav .nav-link.active {
            background: rgba(255,255,255,0.2);
            color: white !important;
        }
        
        /* Dark mode toggle button */
        .theme-toggle {
            background: rgba(255, 255, 255, 0.2);
            border: none;
            color: white;
            padding: 0.5rem;
            border-radius: 50%;
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: var(--transition);
            margin-right: 1rem;
        }
        
        .theme-toggle:hover {
            background: rgba(255, 255, 255, 0.3);
            transform: scale(1.1);
        }
        
        /* Sidebar */
        .sidebar {
            background: var(--bg-sidebar);
            box-shadow: var(--box-shadow);
            height: 100vh;
            position: fixed;
            top: 0;
            left: 0;
            z-index: 1020;
            width: 280px;
            transition: var(--transition);
            overflow-y: auto;
        }
        
        .sidebar-header {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            color: white;
            padding: 2rem 1.5rem;
            text-align: center;
        }
        
        .sidebar-nav {
            padding: 1rem 0;
        }
        
        .sidebar-nav .nav-link {
            color: var(--text-primary);
            padding: 1rem 1.5rem;
            border-radius: 0;
            transition: var(--transition);
            border-left: 4px solid transparent;
        }
        
        .sidebar-nav .nav-link:hover,
        .sidebar-nav .nav-link.active {
            background: rgba(102, 126, 234, 0.1);
            color: var(--primary-color);
            border-left-color: var(--primary-color);
        }
        
        .sidebar-nav .nav-link i {
            width: 20px;
            margin-right: 10px;
        }
        
        /* Main Content */
        .main-content {
            margin-left: 280px;
            margin-top: 80px;
            padding: 2rem;
            min-height: calc(100vh - 80px);
            transition: var(--transition);
        }
        
        /* Cards */
        .card {
            background: var(--bg-card);
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            border: 1px solid var(--border-color);
            margin-bottom: 1.5rem;
            transition: var(--transition);
        }
        
        .card:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        }
        
        .card-header {
            background: var(--bg-card);
            border-bottom: 1px solid var(--border-color);
            border-radius: var(--border-radius) var(--border-radius) 0 0 !important;
            padding: 1.25rem 1.5rem;
            color: var(--text-primary);
        }
        
        .card-body {
            padding: 1.5rem;
            color: var(--text-primary);
        }
        
        /* Tables */
        .table {
            color: var(--text-primary);
        }
        
        .table th {
            background: var(--bg-card);
            color: var(--text-primary);
            border-color: var(--border-color);
        }
        
        .table td {
            border-color: var(--border-color);
        }
        
        /* Forms */
        .form-control, .form-select {
            background: var(--bg-card);
            border-color: var(--border-color);
            color: var(--text-primary);
        }
        
        .form-control:focus, .form-select:focus {
            background: var(--bg-card);
            border-color: var(--primary-color);
            color: var(--text-primary);
        }
        
        .form-label {
            color: var(--text-primary);
        }
        
        /* Text colors */
        .text-muted {
            color: var(--text-secondary) !important;
        }
        
        /* Dropdown menus */
        .dropdown-menu {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            box-shadow: var(--box-shadow);
        }
        
        .dropdown-item {
            color: var(--text-primary);
        }
        
        .dropdown-item:hover {
            background: rgba(102, 126, 234, 0.1);
            color: var(--primary-color);
        }
        
        /* Charts */
        .chart-container {
            background: var(--bg-card);
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            height: 400px;
        }
        
        /* Metric Cards */
        .metric-card {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            color: white;
            border-radius: var(--border-radius);
            padding: 2rem;
            text-align: center;
            transition: var(--transition);
            height: 100%;
        }
        
        .metric-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(102, 126, 234, 0.3);
        }
        
        .metric-card.success {
            background: linear-gradient(135deg, var(--success-color) 0%, #20c997 100%);
        }
        
        .metric-card.warning {
            background: linear-gradient(135deg, var(--warning-color) 0%, #fd7e14 100%);
        }
        
        .metric-card.info {
            background: linear-gradient(135deg, var(--info-color) 0%, #6f42c1 100%);
        }
        
        .metric-card.danger {
            background: linear-gradient(135deg, var(--danger-color) 0%, #e74c3c 100%);
        }
        
        .metric-card i {
            font-size: 2.5rem;
            margin-bottom: 1rem;
            opacity: 0.9;
        }
        
        .metric-card h3 {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
        }
        
        .metric-card p {
            font-size: 1rem;
            opacity: 0.9;
            margin: 0;
        }
        
        /* Buttons */
        .btn {
            border-radius: 25px;
            padding: 0.5rem 1.5rem;
            font-weight: 600;
            transition: var(--transition);
            border: none;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }
        
        .btn-success {
            background: linear-gradient(135deg, var(--success-color) 0%, #20c997 100%);
        }
        
        .btn-warning {
            background: linear-gradient(135deg, var(--warning-color) 0%, #fd7e14 100%);
        }
        
        .btn-danger {
            background: linear-gradient(135deg, var(--danger-color) 0%, #e74c3c 100%);
        }
        
        .btn-info {
            background: linear-gradient(135deg, var(--info-color) 0%, #6f42c1 100%);
        }
        
        /* Tables */
        .table {
            border-radius: var(--border-radius);
            overflow: hidden;
        }
        
        .table th {
            border: none;
            font-weight: 600;
            padding: 1rem;
        }
        
        .table td {
            border: none;
            border-bottom: 1px solid var(--border-color);
            padding: 1rem;
            vertical-align: middle;
        }
        
        .table tbody tr:hover {
            background: rgba(102, 126, 234, 0.05);
        }
        
        /* Badges */
        .badge {
            border-radius: 20px;
            padding: 0.5rem 1rem;
            font-weight: 600;
        }
        
        /* Alerts */
        .alert {
            border-radius: var(--border-radius);
            border: none;
            padding: 1rem 1.5rem;
        }
        
        /* Utilities */
        .text-gradient {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        .shadow-custom {
            box-shadow: var(--box-shadow);
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
            }
            
            .main-content {
                margin-left: 0;
            }
            
            .sidebar.show {
                transform: translateX(0);
            }
        }
        
        /* Loading Spinner */
        .loading {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 3px solid rgba(255,255,255,.3);
            border-radius: 50%;
            border-top-color: #fff;
            animation: spin 1s ease-in-out infinite;
        }
        
        @keyframes spin {
            to { transform: rotate(360deg); }
        }
        
        /* Custom Scrollbar */
        ::-webkit-scrollbar {
            width: 8px;
        }
        
        ::-webkit-scrollbar-track {
            background: var(--bg-primary);
            border-radius: 10px;
        }
        
        ::-webkit-scrollbar-thumb {
            background: var(--primary-color);
            border-radius: 10px;
        }
        
        ::-webkit-scrollbar-thumb:hover {
            background: var(--secondary-color);
        }
    </style>
    
    <script>
        // Dark mode functionality
        document.addEventListener('DOMContentLoaded', function() {
            const themeToggle = document.getElementById('theme-toggle');
            const icon = themeToggle.querySelector('i');
            
            // Check for saved theme preference or default to light mode
            const currentTheme = localStorage.getItem('theme') || 'light';
            document.documentElement.setAttribute('data-theme', currentTheme);
            updateIcon(currentTheme);
            
            // Toggle theme on button click
            themeToggle.addEventListener('click', function() {
                const currentTheme = document.documentElement.getAttribute('data-theme');
                const newTheme = currentTheme === 'dark' ? 'light' : 'dark';
                
                document.documentElement.setAttribute('data-theme', newTheme);
                localStorage.setItem('theme', newTheme);
                updateIcon(newTheme);
            });
            
            function updateIcon(theme) {
                if (theme === 'dark') {
                    icon.className = 'fas fa-sun';
                    icon.title = 'Switch to Light Mode';
                } else {
                    icon.className = 'fas fa-moon';
                    icon.title = 'Switch to Dark Mode';
                }
            }
        });
    </script>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container-fluid">
            <a class="navbar-brand" href="dashboard.php">
                <i class="fas fa-star text-warning me-2"></i>
                Little Stars Daycare
            </a>
            
            <div class="navbar-nav ms-auto">
                <div class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown">
                        <i class="fas fa-user-circle me-1"></i>
                        <?php echo htmlspecialchars($admin_data['username'] ?? 'Admin'); ?>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item" href="permissions_summary.php"><i class="fas fa-shield-alt me-2"></i>Permissions</a></li>
                        <li><a class="dropdown-item" href="settings.php"><i class="fas fa-cog me-2"></i>Settings</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
                    </ul>
                </div>
                <button class="theme-toggle" id="theme-toggle">
                    <i class="fas fa-moon"></i>
                </button>
            </div>
        </div>
    </nav>

    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-3 col-lg-2 sidebar">
                <div class="sidebar-header">
                    <i class="fas fa-star fa-2x mb-3"></i>
                    <h5 class="mb-0">Admin Panel</h5>
                    <small class="opacity-75">Welcome back!</small>
                </div>
                
                <nav class="sidebar-nav">
                    <a class="nav-link <?php echo $current_page === 'dashboard' ? 'active' : ''; ?>" href="dashboard.php">
                        <i class="fas fa-tachometer-alt"></i>Dashboard
                    </a>
                    <a class="nav-link <?php echo $current_page === 'children' ? 'active' : ''; ?>" href="children.php">
                        <i class="fas fa-child"></i>Children
                    </a>
                    <a class="nav-link <?php echo $current_page === 'staff' ? 'active' : ''; ?>" href="staff.php">
                        <i class="fas fa-users"></i>Staff
                    </a>
                    <a class="nav-link <?php echo $current_page === 'enrollments' ? 'active' : ''; ?>" href="enrollments.php">
                        <i class="fas fa-user-plus"></i>Enrollments
                    </a>
                    <a class="nav-link <?php echo $current_page === 'attendance' ? 'active' : ''; ?>" href="attendance.php">
                        <i class="fas fa-calendar-check"></i>Attendance
                    </a>
                    <a class="nav-link <?php echo $current_page === 'activities' ? 'active' : ''; ?>" href="activities.php">
                        <i class="fas fa-palette"></i>Activities
                    </a>
                    <a class="nav-link <?php echo $current_page === 'schedules' ? 'active' : ''; ?>" href="schedules.php">
                        <i class="fas fa-clock"></i>Schedules
                    </a>
                    <a class="nav-link <?php echo $current_page === 'contacts' ? 'active' : ''; ?>" href="contacts.php">
                        <i class="fas fa-address-book"></i>Contacts
                    </a>
                    <a class="nav-link <?php echo $current_page === 'payments' ? 'active' : ''; ?>" href="payments.php">
                        <i class="fas fa-credit-card"></i>Payments
                    </a>
                    <a class="nav-link <?php echo $current_page === 'messages' ? 'active' : ''; ?>" href="messages.php">
                        <i class="fas fa-envelope"></i>Messages
                    </a>
                    <a class="nav-link <?php echo $current_page === 'documents' ? 'active' : ''; ?>" href="documents.php">
                        <i class="fas fa-file-alt"></i>Documents
                    </a>
                    <a class="nav-link <?php echo $current_page === 'reports' ? 'active' : ''; ?>" href="reports.php">
                        <i class="fas fa-chart-bar"></i>Reports
                    </a>
                    <a class="nav-link <?php echo $current_page === 'settings' ? 'active' : ''; ?>" href="settings.php">
                        <i class="fas fa-cog"></i>Settings
                    </a>
                </nav>
            </div>

            <!-- Main Content -->
            <div class="col-md-9 col-lg-10 main-content">
                <!-- Page Header -->
                <div class="row mb-4">
                    <div class="col-12">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h2 class="mb-1">
                                    <i class="<?php echo $page_icon ?? 'fas fa-star'; ?> text-primary me-2"></i>
                                    <?php echo $page_title ?? 'Admin Panel'; ?>
                                </h2>
                                <p class="text-muted mb-0"><?php echo $page_description ?? 'Manage your daycare operations'; ?></p>
                            </div>
                            <div class="page-actions">
                                <?php if (isset($page_actions)): ?>
                                    <?php echo $page_actions; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div> 