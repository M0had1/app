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
$page_title = 'System Settings';
$page_description = 'Configure daycare settings, user preferences, and system parameters';
$page_icon = 'fas fa-cog';

// Include header
include 'includes/header.php';

// Add modern CSS styling
echo '<style>
    body {
        background: linear-gradient(135deg, #f8fafc 0%, #e0e7ff 100%);
        font-family: "Segoe UI", "Roboto", Arial, sans-serif;
        color: #222;
    }
    .card {
        border-radius: 18px;
        box-shadow: 0 4px 16px rgba(102,126,234,0.08);
        border: none;
        animation: fadeInUp 1s;
    }
    .card-header {
        background: linear-gradient(90deg, #667eea 60%, #764ba2 100%);
        color: #fff;
        border-radius: 18px 18px 0 0;
        font-weight: 600;
        font-size: 1.2rem;
        letter-spacing: 1px;
    }
    .nav-tabs .nav-link.active {
        background: linear-gradient(90deg, #667eea 60%, #764ba2 100%);
        color: #fff;
        border: none;
        border-radius: 18px 18px 0 0;
    }
    .nav-tabs .nav-link {
        color: #667eea;
        font-weight: 500;
        border: none;
        border-radius: 18px 18px 0 0;
        margin-right: 4px;
        transition: background 0.2s, color 0.2s;
    }
    .nav-tabs .nav-link:hover {
        background: #e0e7ff;
        color: #764ba2;
    }
    .btn, .btn-lg {
        border-radius: 30px;
        font-weight: 500;
        transition: background 0.2s, color 0.2s, box-shadow 0.2s;
    }
    .btn-primary, .btn-outline-primary {
        background: linear-gradient(90deg, #667eea 60%, #764ba2 100%);
        border: none;
    }
    .btn-primary:hover, .btn-outline-primary:hover {
        background: linear-gradient(90deg, #764ba2 60%, #667eea 100%);
        color: #fff;
    }
    .alert {
        border-radius: 10px;
        border: none;
        font-size: 1.1rem;
    }
    .metric-card {
        background: #fff;
        border-radius: 18px;
        box-shadow: 0 2px 12px rgba(44,62,80,0.07);
        padding: 24px 16px;
        text-align: center;
        margin-bottom: 16px;
        animation: fadeInUp 1.1s;
    }
    .metric-card i {
        font-size: 2.2rem;
        margin-bottom: 8px;
        color: #667eea;
    }
    .metric-card.success i { color: #2ecc71; }
    .metric-card.info i { color: #3498db; }
    .metric-card.warning i { color: #f39c12; }
    .metric-card.primary i { color: #764ba2; }
    @keyframes fadeInUp {
        from { opacity: 0; transform: translateY(40px); }
        to { opacity: 1; transform: translateY(0); }
    }
    .form-label {
        font-weight: 500;
        color: #667eea;
    }
    .form-control, .form-select {
        border-radius: 12px;
        border: 1px solid #e0e7ff;
        box-shadow: none;
        transition: border 0.2s;
    }
    .form-control:focus, .form-select:focus {
        border: 1.5px solid #764ba2;
        box-shadow: 0 0 0 2px #e0e7ff;
    }
    .tab-pane {
        padding-top: 24px;
    }
    .table {
        border-radius: 12px;
        overflow: hidden;
    }
    .table th, .table td {
        vertical-align: middle;
    }
    .badge {
        border-radius: 8px;
        font-size: 0.95rem;
        padding: 6px 12px;
    }
    .bg-info {
        background: linear-gradient(90deg, #667eea 60%, #764ba2 100%)!important;
        color: #fff!important;
    }
    .bg-success {
        background: #2ecc71!important;
        color: #fff!important;
    }
    .bg-warning {
        background: #f39c12!important;
        color: #fff!important;
    }
    .bg-primary {
        background: #764ba2!important;
        color: #fff!important;
    }
</style>';

// Handle form submissions
$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (isset($_POST['action'])) {
            switch ($_POST['action']) {
                case 'update_profile':
                    $stmt = $pdo->prepare("UPDATE admins SET username = ?, email = ?, first_name = ?, last_name = ? WHERE id = ?");
                    $stmt->execute([
                        $_POST['username'],
                        $_POST['email'],
                        $_POST['first_name'],
                        $_POST['last_name'],
                        $_SESSION['admin_id']
                    ]);
                    $message = 'Profile updated successfully!';
                    $message_type = 'success';
                    break;
                    
                case 'change_password':
                    // Verify current password
                    $stmt = $pdo->prepare("SELECT password FROM admins WHERE id = ?");
                    $stmt->execute([$_SESSION['admin_id']]);
                    $current_hash = $stmt->fetchColumn();
                    
                    if (password_verify($_POST['current_password'], $current_hash)) {
                        if ($_POST['new_password'] === $_POST['confirm_password']) {
                            $new_hash = password_hash($_POST['new_password'], PASSWORD_DEFAULT);
                            $stmt = $pdo->prepare("UPDATE admins SET password = ? WHERE id = ?");
                            $stmt->execute([$new_hash, $_SESSION['admin_id']]);
                            $message = 'Password changed successfully!';
                            $message_type = 'success';
                        } else {
                            $message = 'New passwords do not match!';
                            $message_type = 'danger';
                        }
                    } else {
                        $message = 'Current password is incorrect!';
                        $message_type = 'danger';
                    }
                    break;
                    
                case 'update_settings':
                    // Update system settings
                    $settings = [
                        'daycare_name' => $_POST['daycare_name'],
                        'app_name' => $_POST['app_name'],
                        'logo_url' => $_POST['logo_url'],
                        'address' => $_POST['address'],
                        'phone' => $_POST['phone'],
                        'email' => $_POST['email'],
                        'website' => $_POST['website'],
                        'about_us' => $_POST['about_us'],
                        'about_us_gallery' => $_POST['about_us_gallery'],
                                    'capacity_early_childhood' => $_POST['capacity_early_childhood'],
            'capacity_elementary' => $_POST['capacity_elementary'],
            'capacity_older_children' => $_POST['capacity_older_children'],
                        'opening_time' => $_POST['opening_time'],
                        'closing_time' => $_POST['closing_time'],
                        'currency' => $_POST['currency'],
                        'timezone' => $_POST['timezone']
                    ];
                    
                    foreach ($settings as $key => $value) {
                        $stmt = $pdo->prepare("INSERT INTO system_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
                        $stmt->execute([$key, $value]);
                    }
                    
                    $message = 'System settings updated successfully!';
                    $message_type = 'success';
                    break;
                    
                case 'update_homepage':
                    // Update homepage content settings
                    $homepage_settings = [
                        'hero_title' => $_POST['hero_title'],
                        'hero_subtitle' => $_POST['hero_subtitle'],
                        'hero_primary_button' => $_POST['hero_primary_button'],
                        'hero_secondary_button' => $_POST['hero_secondary_button'],
                        'feature1_icon' => $_POST['feature1_icon'],
                        'feature1_title' => $_POST['feature1_title'],
                        'feature1_description' => $_POST['feature1_description'],
                        'feature2_icon' => $_POST['feature2_icon'],
                        'feature2_title' => $_POST['feature2_title'],
                        'feature2_description' => $_POST['feature2_description'],
                        'feature3_icon' => $_POST['feature3_icon'],
                        'feature3_title' => $_POST['feature3_title'],
                        'feature3_description' => $_POST['feature3_description'],
                        'testimonials_title' => $_POST['testimonials_title'],
                        'testimonial1_name' => $_POST['testimonial1_name'],
                        'testimonial1_child' => $_POST['testimonial1_child'],
                        'testimonial1_text' => $_POST['testimonial1_text'],
                        'testimonial2_name' => $_POST['testimonial2_name'],
                        'testimonial2_child' => $_POST['testimonial2_child'],
                        'testimonial2_text' => $_POST['testimonial2_text'],
                        'contact_title' => $_POST['contact_title'],
                        'contact_subtitle' => $_POST['contact_subtitle']
                    ];
                    
                    foreach ($homepage_settings as $key => $value) {
                        $stmt = $pdo->prepare("INSERT INTO system_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
                        $stmt->execute([$key, $value]);
                    }
                    
                    $message = 'Homepage content updated successfully!';
                    $message_type = 'success';
                    break;
            }
        }
    } catch(PDOException $e) {
        $message = 'Error: ' . $e->getMessage();
        $message_type = 'danger';
    }
}

// Get current admin data
$stmt = $pdo->prepare("SELECT * FROM admins WHERE id = ?");
$stmt->execute([$_SESSION['admin_id']]);
$admin_data = $stmt->fetch();

// Get system settings
$stmt = $pdo->query("SELECT setting_key, setting_value FROM settings");
$settings_data = $stmt->fetchAll();

$settings = [];
foreach ($settings_data as $setting) {
    $settings[$setting['setting_key']] = $setting['setting_value'];
}

// Get system statistics
$stmt = $pdo->query("SELECT 
    (SELECT COUNT(*) FROM children WHERE status = 'active') as active_children,
    (SELECT COUNT(*) FROM staff WHERE status = 'active') as active_staff,
    (SELECT COUNT(*) FROM enrollment_applications WHERE status = 'pending') as pending_enrollments,
    (SELECT COUNT(*) FROM activities WHERE DATE(created_at) = CURDATE()) as today_activities");
$system_stats = $stmt->fetch();

// Get recent system logs
$stmt = $pdo->query("SELECT * FROM system_logs ORDER BY created_at DESC LIMIT 10");
$recent_logs = $stmt->fetchAll();
?>

<!-- Alert Messages -->
<?php if ($message): ?>
    <div class="alert alert-<?php echo $message_type; ?> alert-dismissible fade show" role="alert">
        <i class="fas fa-<?php echo $message_type === 'success' ? 'check-circle' : 'exclamation-triangle'; ?> me-2"></i>
        <?php echo htmlspecialchars($message); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<!-- System Statistics -->
<div class="row mb-4">
    <div class="col-md-3 col-sm-6 mb-3">
        <div class="metric-card success">
            <i class="fas fa-child"></i>
            <h3><?php echo $system_stats['active_children']; ?></h3>
            <p>Active Children</p>
        </div>
    </div>
    <div class="col-md-3 col-sm-6 mb-3">
        <div class="metric-card info">
            <i class="fas fa-users"></i>
            <h3><?php echo $system_stats['active_staff']; ?></h3>
            <p>Active Staff</p>
        </div>
    </div>
    <div class="col-md-3 col-sm-6 mb-3">
        <div class="metric-card warning">
            <i class="fas fa-user-plus"></i>
            <h3><?php echo $system_stats['pending_enrollments']; ?></h3>
            <p>Pending Enrollments</p>
        </div>
    </div>
    <div class="col-md-3 col-sm-6 mb-3">
        <div class="metric-card primary">
            <i class="fas fa-calendar-check"></i>
            <h3><?php echo $system_stats['today_activities']; ?></h3>
            <p>Today's Activities</p>
        </div>
    </div>
</div>

<!-- Settings Tabs -->
<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <ul class="nav nav-tabs card-header-tabs" id="settingsTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="profile-tab" data-bs-toggle="tab" data-bs-target="#profile" type="button" role="tab">
                            <i class="fas fa-user me-2"></i>Profile
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="password-tab" data-bs-toggle="tab" data-bs-target="#password" type="button" role="tab">
                            <i class="fas fa-lock me-2"></i>Password
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="system-tab" data-bs-toggle="tab" data-bs-target="#system" type="button" role="tab">
                            <i class="fas fa-cog me-2"></i>System
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="homepage-tab" data-bs-toggle="tab" data-bs-target="#homepage" type="button" role="tab">
                            <i class="fas fa-home me-2"></i>Homepage
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="logs-tab" data-bs-toggle="tab" data-bs-target="#logs" type="button" role="tab">
                            <i class="fas fa-list me-2"></i>Logs
                        </button>
                    </li>
                </ul>
            </div>
            <div class="card-body">
                <div class="tab-content" id="settingsTabContent">
                    <!-- Profile Tab -->
                    <div class="tab-pane fade show active" id="profile" role="tabpanel">
                        <form method="POST" data-validate>
                            <input type="hidden" name="action" value="update_profile">
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Username *</label>
                                        <input type="text" name="username" class="form-control" value="<?php echo htmlspecialchars($admin_data['username']); ?>" required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Email *</label>
                                        <input type="email" name="email" class="form-control" value="<?php echo htmlspecialchars($admin_data['email'] ?? ''); ?>" required>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">First Name</label>
                                        <input type="text" name="first_name" class="form-control" value="<?php echo htmlspecialchars($admin_data['first_name'] ?? ''); ?>">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Last Name</label>
                                        <input type="text" name="last_name" class="form-control" value="<?php echo htmlspecialchars($admin_data['last_name'] ?? ''); ?>">
                                    </div>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Role</label>
                                <input type="text" class="form-control" value="<?php echo ucfirst(str_replace('_', ' ', $admin_data['role'] ?? 'admin')); ?>" readonly>
                            </div>
                            
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save me-1"></i>Update Profile
                            </button>
                        </form>
                    </div>
                    
                    <!-- Password Tab -->
                    <div class="tab-pane fade" id="password" role="tabpanel">
                        <form method="POST" data-validate>
                            <input type="hidden" name="action" value="change_password">
                            
                            <div class="mb-3">
                                <label class="form-label">Current Password *</label>
                                <input type="password" name="current_password" class="form-control" required>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">New Password *</label>
                                        <input type="password" name="new_password" class="form-control" required minlength="8">
                                        <small class="text-muted">Minimum 8 characters</small>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Confirm New Password *</label>
                                        <input type="password" name="confirm_password" class="form-control" required minlength="8">
                                    </div>
                                </div>
                            </div>
                            
                            <button type="submit" class="btn btn-warning">
                                <i class="fas fa-key me-1"></i>Change Password
                            </button>
                        </form>
                    </div>
                    
                    <!-- System Tab -->
                    <div class="tab-pane fade" id="system" role="tabpanel">
                        <form method="POST" data-validate>
                            <input type="hidden" name="action" value="update_settings">
                            
                            <h6 class="mb-3">Daycare Information</h6>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Daycare Name *</label>
                                        <input type="text" name="daycare_name" class="form-control" value="<?php echo htmlspecialchars($settings['daycare_name'] ?? 'Little Stars Daycare'); ?>" required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Phone Number</label>
                                        <input type="tel" name="phone" class="form-control" value="<?php echo htmlspecialchars($settings['phone'] ?? ''); ?>">
                                    </div>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Email Address</label>
                                        <input type="email" name="email" class="form-control" value="<?php echo htmlspecialchars($settings['email'] ?? ''); ?>">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Website</label>
                                        <input type="url" name="website" class="form-control" value="<?php echo htmlspecialchars($settings['website'] ?? ''); ?>">
                                    </div>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Address</label>
                                <textarea name="address" class="form-control" rows="2"><?php echo htmlspecialchars($settings['address'] ?? ''); ?></textarea>
                            </div>
                            
                            <h6 class="mb-3 mt-4">Capacity Settings</h6>
                            <div class="row">
                                <div class="col-md-4">
                                    <div class="mb-3">
                                        <label class="form-label">Early Childhood Capacity (2-5 years)</label>
                                        <input type="number" name="capacity_early_childhood" class="form-control" value="<?php echo $settings['capacity_early_childhood'] ?? 15; ?>" min="1" max="25">
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="mb-3">
                                        <label class="form-label">Elementary Support Capacity (6-8 years)</label>
                                        <input type="number" name="capacity_elementary" class="form-control" value="<?php echo $settings['capacity_elementary'] ?? 20; ?>" min="1" max="30">
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="mb-3">
                                        <label class="form-label">Older Children Capacity (9-10 years)</label>
                                        <input type="number" name="capacity_older_children" class="form-control" value="<?php echo $settings['capacity_older_children'] ?? 15; ?>" min="1" max="25">
                                    </div>
                                </div>
                            </div>
                            
                            <h6 class="mb-3 mt-4">Operating Hours</h6>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Opening Time</label>
                                        <input type="time" name="opening_time" class="form-control" value="<?php echo $settings['opening_time'] ?? '07:00'; ?>">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Closing Time</label>
                                        <input type="time" name="closing_time" class="form-control" value="<?php echo $settings['closing_time'] ?? '18:00'; ?>">
                                    </div>
                                </div>
                            </div>
                            
                            <h6 class="mb-3 mt-4">Regional Settings</h6>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Currency</label>
                                        <select name="currency" class="form-select">
                                            <option value="KSH" <?php echo ($settings['currency'] ?? 'KSH') === 'KSH' ? 'selected' : ''; ?>>KSH (KSh)</option>
                                            <option value="USD" <?php echo ($settings['currency'] ?? 'KSH') === 'USD' ? 'selected' : ''; ?>>USD ($)</option>
                                            <option value="EUR" <?php echo ($settings['currency'] ?? 'KSH') === 'EUR' ? 'selected' : ''; ?>>EUR (€)</option>
                                            <option value="GBP" <?php echo ($settings['currency'] ?? 'KSH') === 'GBP' ? 'selected' : ''; ?>>GBP (£)</option>
                                            <option value="UGX" <?php echo ($settings['currency'] ?? 'KSH') === 'UGX' ? 'selected' : ''; ?>>UGX (USh)</option>
                                            <option value="TZS" <?php echo ($settings['currency'] ?? 'KSH') === 'TZS' ? 'selected' : ''; ?>>TZS (TSh)</option>
                                            <option value="NGN" <?php echo ($settings['currency'] ?? 'KSH') === 'NGN' ? 'selected' : ''; ?>>NGN (₦)</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Timezone</label>
                                        <select name="timezone" class="form-select">
                                            <option value="Africa/Nairobi" <?php echo ($settings['timezone'] ?? 'Africa/Nairobi') === 'Africa/Nairobi' ? 'selected' : ''; ?>>East Africa Time (EAT)</option>
                                            <option value="Africa/Dar_es_Salaam" <?php echo ($settings['timezone'] ?? 'Africa/Nairobi') === 'Africa/Dar_es_Salaam' ? 'selected' : ''; ?>>Tanzania Time</option>
                                            <option value="Africa/Kampala" <?php echo ($settings['timezone'] ?? 'Africa/Nairobi') === 'Africa/Kampala' ? 'selected' : ''; ?>>Uganda Time</option>
                                            <option value="Africa/Lagos" <?php echo ($settings['timezone'] ?? 'Africa/Nairobi') === 'Africa/Lagos' ? 'selected' : ''; ?>>West Africa Time (WAT)</option>
                                            <option value="America/New_York" <?php echo ($settings['timezone'] ?? 'Africa/Nairobi') === 'America/New_York' ? 'selected' : ''; ?>>Eastern Time</option>
                                            <option value="Europe/London" <?php echo ($settings['timezone'] ?? 'Africa/Nairobi') === 'Europe/London' ? 'selected' : ''; ?>>London Time</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                            
                            <h6 class="mb-3 mt-4">Site Settings</h6>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">App Name</label>
                                        <input type="text" name="app_name" class="form-control" value="<?php echo htmlspecialchars($settings['app_name'] ?? 'Little Stars Daycare App'); ?>">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Logo URL</label>
                                        <input type="url" name="logo_url" class="form-control" value="<?php echo htmlspecialchars($settings['logo_url'] ?? ''); ?>">
                                    </div>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">About Us</label>
                                <textarea name="about_us" class="form-control" rows="4"><?php echo htmlspecialchars($settings['about_us'] ?? ''); ?></textarea>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">About Us Gallery (comma-separated image URLs)</label>
                                <input type="text" name="about_us_gallery" class="form-control" value="<?php echo htmlspecialchars($settings['about_us_gallery'] ?? ''); ?>">
                                <small class="text-muted">Add multiple image URLs separated by commas.</small>
                            </div>
                            
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save me-1"></i>Save Settings
                            </button>
                        </form>
                    </div>
                    
                    <!-- Homepage Content Tab -->
                    <div class="tab-pane fade" id="homepage" role="tabpanel">
                        <form method="POST">
                            <input type="hidden" name="action" value="update_homepage">
                            
                            <h6 class="mb-3">Hero Section</h6>
                            <div class="mb-3">
                                <label class="form-label">Hero Title</label>
                                <input type="text" name="hero_title" class="form-control" value="<?php echo htmlspecialchars($settings['hero_title'] ?? 'Welcome to Little Stars Daycare'); ?>">
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Hero Subtitle</label>
                                <textarea name="hero_subtitle" class="form-control" rows="2"><?php echo htmlspecialchars($settings['hero_subtitle'] ?? 'Where every child shines bright! We provide a nurturing, educational environment for children ages 6 weeks to 5 years.'); ?></textarea>
                            </div>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Primary Button Text</label>
                                        <input type="text" name="hero_primary_button" class="form-control" value="<?php echo htmlspecialchars($settings['hero_primary_button'] ?? 'Enroll Now'); ?>">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Secondary Button Text</label>
                                        <input type="text" name="hero_secondary_button" class="form-control" value="<?php echo htmlspecialchars($settings['hero_secondary_button'] ?? 'Learn More'); ?>">
                                    </div>
                                </div>
                            </div>
                            
                            <h6 class="mb-3 mt-4">Features Section</h6>
                            <div class="row">
                                <div class="col-md-4">
                                    <div class="card">
                                        <div class="card-header">
                                            <h6 class="mb-0">Feature 1</h6>
                                        </div>
                                        <div class="card-body">
                                            <div class="mb-3">
                                                <label class="form-label">Icon (FontAwesome class)</label>
                                                <input type="text" name="feature1_icon" class="form-control" value="<?php echo htmlspecialchars($settings['feature1_icon'] ?? 'fas fa-heart'); ?>">
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label">Title</label>
                                                <input type="text" name="feature1_title" class="form-control" value="<?php echo htmlspecialchars($settings['feature1_title'] ?? 'Nurturing Care'); ?>">
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label">Description</label>
                                                <textarea name="feature1_description" class="form-control" rows="3"><?php echo htmlspecialchars($settings['feature1_description'] ?? 'We provide loving, individualized care that meets each child\'s unique needs and developmental stage.'); ?></textarea>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="card">
                                        <div class="card-header">
                                            <h6 class="mb-0">Feature 2</h6>
                                        </div>
                                        <div class="card-body">
                                            <div class="mb-3">
                                                <label class="form-label">Icon (FontAwesome class)</label>
                                                <input type="text" name="feature2_icon" class="form-control" value="<?php echo htmlspecialchars($settings['feature2_icon'] ?? 'fas fa-graduation-cap'); ?>">
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label">Title</label>
                                                <input type="text" name="feature2_title" class="form-control" value="<?php echo htmlspecialchars($settings['feature2_title'] ?? 'Educational Excellence'); ?>">
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label">Description</label>
                                                <textarea name="feature2_description" class="form-control" rows="3"><?php echo htmlspecialchars($settings['feature2_description'] ?? 'Our curriculum is designed to foster cognitive, social, and emotional development through play-based learning.'); ?></textarea>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="card">
                                        <div class="card-header">
                                            <h6 class="mb-0">Feature 3</h6>
                                        </div>
                                        <div class="card-body">
                                            <div class="mb-3">
                                                <label class="form-label">Icon (FontAwesome class)</label>
                                                <input type="text" name="feature3_icon" class="form-control" value="<?php echo htmlspecialchars($settings['feature3_icon'] ?? 'fas fa-shield-alt'); ?>">
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label">Title</label>
                                                <input type="text" name="feature3_title" class="form-control" value="<?php echo htmlspecialchars($settings['feature3_title'] ?? 'Safe Environment'); ?>">
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label">Description</label>
                                                <textarea name="feature3_description" class="form-control" rows="3"><?php echo htmlspecialchars($settings['feature3_description'] ?? 'Your child\'s safety is our top priority with secure facilities and trained staff.'); ?></textarea>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <h6 class="mb-3 mt-4">Testimonials Section</h6>
                            <div class="mb-3">
                                <label class="form-label">Section Title</label>
                                <input type="text" name="testimonials_title" class="form-control" value="<?php echo htmlspecialchars($settings['testimonials_title'] ?? 'What Parents Say'); ?>">
                            </div>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="card">
                                        <div class="card-header">
                                            <h6 class="mb-0">Testimonial 1</h6>
                                        </div>
                                        <div class="card-body">
                                            <div class="mb-3">
                                                <label class="form-label">Parent Name</label>
                                                <input type="text" name="testimonial1_name" class="form-control" value="<?php echo htmlspecialchars($settings['testimonial1_name'] ?? 'Sarah Johnson'); ?>">
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label">Child's Name</label>
                                                <input type="text" name="testimonial1_child" class="form-control" value="<?php echo htmlspecialchars($settings['testimonial1_child'] ?? 'Emma'); ?>">
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label">Testimonial Text</label>
                                                <textarea name="testimonial1_text" class="form-control" rows="3"><?php echo htmlspecialchars($settings['testimonial1_text'] ?? 'Little Stars has been amazing for Emma\'s development. The teachers are caring and the curriculum is excellent.'); ?></textarea>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="card">
                                        <div class="card-header">
                                            <h6 class="mb-0">Testimonial 2</h6>
                                        </div>
                                        <div class="card-body">
                                            <div class="mb-3">
                                                <label class="form-label">Parent Name</label>
                                                <input type="text" name="testimonial2_name" class="form-control" value="<?php echo htmlspecialchars($settings['testimonial2_name'] ?? 'Michael Chen'); ?>">
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label">Child's Name</label>
                                                <input type="text" name="testimonial2_child" class="form-control" value="<?php echo htmlspecialchars($settings['testimonial2_child'] ?? 'Lucas'); ?>">
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label">Testimonial Text</label>
                                                <textarea name="testimonial2_text" class="form-control" rows="3"><?php echo htmlspecialchars($settings['testimonial2_text'] ?? 'The staff at Little Stars are professional and caring. Lucas loves coming here every day!'); ?></textarea>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <h6 class="mb-3 mt-4">Contact Information</h6>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Contact Section Title</label>
                                        <input type="text" name="contact_title" class="form-control" value="<?php echo htmlspecialchars($settings['contact_title'] ?? 'Get In Touch'); ?>">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Contact Section Subtitle</label>
                                        <input type="text" name="contact_subtitle" class="form-control" value="<?php echo htmlspecialchars($settings['contact_subtitle'] ?? 'Ready to enroll your child? Contact us today!'); ?>">
                                    </div>
                                </div>
                            </div>
                            
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save me-1"></i>Save Homepage Content
                            </button>
                        </form>
                    </div>
                    
                    <!-- Logs Tab -->
                    <div class="tab-pane fade" id="logs" role="tabpanel">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h6 class="mb-0">Recent System Logs</h6>
                            <button class="btn btn-outline-secondary btn-sm" onclick="exportLogs()">
                                <i class="fas fa-download me-1"></i>Export Logs
                            </button>
                        </div>
                        
                        <?php if (empty($recent_logs)): ?>
                            <div class="text-center text-muted py-4">
                                <i class="fas fa-list fa-2x mb-3"></i>
                                <p>No system logs found</p>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-sm" id="logsTable">
                                    <thead>
                                        <tr>
                                            <th>Timestamp</th>
                                            <th>Admin</th>
                                            <th>Action</th>
                                            <th>Details</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($recent_logs as $log): ?>
                                            <tr>
                                                <td>
                                                    <small><?php echo date('M j, Y g:i A', strtotime($log['created_at'])); ?></small>
                                                </td>
                                                <td>
                                                    <small><?php echo htmlspecialchars($log['admin_username']); ?></small>
                                                </td>
                                                <td>
                                                    <span class="badge bg-info"><?php echo htmlspecialchars($log['action']); ?></span>
                                                </td>
                                                <td>
                                                    <small><?php echo htmlspecialchars($log['details']); ?></small>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
// Page-specific scripts
$page_scripts = "
<script>
    function exportLogs() {
        AdminUtils.exportTableToCSV('logsTable', 'system_logs.csv');
    }
    
    // Initialize tooltips
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle=\"tooltip\"]'));
    var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });
</script>
";

// Include footer
include 'includes/footer.php';
?> 