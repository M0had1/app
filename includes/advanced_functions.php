<?php
/**
 * Advanced Functions for Daycare Management System
 * Little Stars Daycare - Advanced Features
 */

// Prevent direct access
if (!defined('SECURE_ACCESS')) {
    define('SECURE_ACCESS', true);
}

/**
 * Database connection with advanced error handling
 */
function getAdvancedDatabaseConnection() {
    static $pdo = null;
    
    if ($pdo === null) {
        $host = 'localhost';
        $dbname = 'daycare_db';
        $username = 'root';
        $password = '';
        
        try {
            $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
            $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
        } catch(PDOException $e) {
            error_log("Database connection failed: " . $e->getMessage());
            return null;
        }
    }
    
    return $pdo;
}

/**
 * Advanced session management with security
 */
function initializeSecureSession() {
    if (session_status() === PHP_SESSION_NONE) {
        ini_set('session.cookie_httponly', 1);
        ini_set('session.cookie_secure', 1);
        ini_set('session.use_strict_mode', 1);
        session_start();
    }
}

/**
 * User authentication with role checking
 */
function authenticateUser($userType, $redirectUrl = null) {
    initializeSecureSession();
    
    $validTypes = ['admin', 'staff', 'parent'];
    if (!in_array($userType, $validTypes)) {
        return false;
    }
    
    $sessionKey = $userType . '_id';
    if (!isset($_SESSION[$sessionKey])) {
        if ($redirectUrl) {
            header("Location: $redirectUrl");
            exit;
        }
        return false;
    }
    
    return true;
}

/**
 * Advanced notification system
 */
function createNotification($recipientType, $recipientId, $type, $title, $message, $relatedId = null, $relatedType = null) {
    $pdo = getAdvancedDatabaseConnection();
    if (!$pdo) return false;
    
    try {
        $stmt = $pdo->prepare("
            INSERT INTO notifications (recipient_type, recipient_id, notification_type, title, message, related_id, related_type)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");
        return $stmt->execute([$recipientType, $recipientId, $type, $title, $message, $relatedId, $relatedType]);
    } catch (PDOException $e) {
        error_log("Notification creation failed: " . $e->getMessage());
        return false;
    }
}

/**
 * Get unread notifications count
 */
function getUnreadNotificationsCount($recipientType, $recipientId) {
    $pdo = getAdvancedDatabaseConnection();
    if (!$pdo) return 0;
    
    try {
        $stmt = $pdo->prepare("
            SELECT COUNT(*) as count 
            FROM notifications 
            WHERE recipient_type = ? AND recipient_id = ? AND is_read = FALSE
        ");
        $stmt->execute([$recipientType, $recipientId]);
        $result = $stmt->fetch();
        return $result['count'] ?? 0;
    } catch (PDOException $e) {
        error_log("Notification count failed: " . $e->getMessage());
        return 0;
    }
}

/**
 * Advanced search with multiple criteria
 */
function advancedSearch($table, $criteria, $orderBy = null, $limit = null) {
    $pdo = getAdvancedDatabaseConnection();
    if (!$pdo) return [];
    
    $whereClauses = [];
    $params = [];
    
    foreach ($criteria as $field => $value) {
        if ($value !== null && $value !== '') {
            $whereClauses[] = "$field LIKE ?";
            $params[] = "%$value%";
        }
    }
    
    $sql = "SELECT * FROM $table";
    if (!empty($whereClauses)) {
        $sql .= " WHERE " . implode(' AND ', $whereClauses);
    }
    
    if ($orderBy) {
        $sql .= " ORDER BY $orderBy";
    }
    
    if ($limit) {
        $sql .= " LIMIT $limit";
    }
    
    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("Advanced search failed: " . $e->getMessage());
        return [];
    }
}

/**
 * Generate PDF reports
 */
function generatePDFReport($data, $title, $type = 'general') {
    // This would integrate with a PDF library like TCPDF or FPDF
    // For now, return HTML that can be converted to PDF
    $html = "
    <!DOCTYPE html>
    <html>
    <head>
        <title>$title</title>
        <style>
            body { font-family: Arial, sans-serif; margin: 20px; }
            .header { text-align: center; margin-bottom: 30px; }
            .content { margin: 20px 0; }
            table { width: 100%; border-collapse: collapse; }
            th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
            th { background-color: #f2f2f2; }
        </style>
    </head>
    <body>
        <div class='header'>
            <h1>Little Stars Daycare</h1>
            <h2>$title</h2>
            <p>Generated on: " . date('Y-m-d H:i:s') . "</p>
        </div>
        <div class='content'>
            $data
        </div>
    </body>
    </html>";
    
    return $html;
}

/**
 * Advanced data validation
 */
function validateData($data, $rules) {
    $errors = [];
    
    foreach ($rules as $field => $rule) {
        $value = $data[$field] ?? null;
        
        if (isset($rule['required']) && $rule['required'] && empty($value)) {
            $errors[$field] = ucfirst($field) . " is required.";
            continue;
        }
        
        if (!empty($value)) {
            if (isset($rule['type'])) {
                switch ($rule['type']) {
                    case 'email':
                        if (!filter_var($value, FILTER_VALIDATE_EMAIL)) {
                            $errors[$field] = "Invalid email format.";
                        }
                        break;
                    case 'phone':
                        if (!preg_match('/^[\+]?[1-9][\d]{0,15}$/', $value)) {
                            $errors[$field] = "Invalid phone number format.";
                        }
                        break;
                    case 'date':
                        if (!strtotime($value)) {
                            $errors[$field] = "Invalid date format.";
                        }
                        break;
                    case 'number':
                        if (!is_numeric($value)) {
                            $errors[$field] = "Must be a number.";
                        }
                        break;
                }
            }
            
            if (isset($rule['min_length']) && strlen($value) < $rule['min_length']) {
                $errors[$field] = ucfirst($field) . " must be at least " . $rule['min_length'] . " characters.";
            }
            
            if (isset($rule['max_length']) && strlen($value) > $rule['max_length']) {
                $errors[$field] = ucfirst($field) . " must be no more than " . $rule['max_length'] . " characters.";
            }
        }
    }
    
    return $errors;
}

/**
 * File upload with security
 */
function secureFileUpload($file, $allowedTypes = ['jpg', 'jpeg', 'png', 'pdf'], $maxSize = 5242880) {
    $errors = [];
    
    if (!isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
        $errors[] = "File upload failed.";
        return ['success' => false, 'errors' => $errors];
    }
    
    if ($file['size'] > $maxSize) {
        $errors[] = "File size exceeds maximum allowed size.";
    }
    
    $fileExtension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($fileExtension, $allowedTypes)) {
        $errors[] = "File type not allowed.";
    }
    
    if (!empty($errors)) {
        return ['success' => false, 'errors' => $errors];
    }
    
    $uploadDir = 'uploads/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }
    
    $fileName = uniqid() . '.' . $fileExtension;
    $filePath = $uploadDir . $fileName;
    
    if (move_uploaded_file($file['tmp_name'], $filePath)) {
        return ['success' => true, 'file_path' => $filePath, 'file_name' => $fileName];
    } else {
        $errors[] = "Failed to save uploaded file.";
        return ['success' => false, 'errors' => $errors];
    }
}

/**
 * Advanced logging system
 */
function logActivity($action, $table, $recordId, $userId, $details = null) {
    $pdo = getAdvancedDatabaseConnection();
    if (!$pdo) return false;
    
    try {
        $stmt = $pdo->prepare("
            INSERT INTO system_logs (action, table_name, record_id, user_id, details, ip_address)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        return $stmt->execute([$action, $table, $recordId, $userId, $details, $_SERVER['REMOTE_ADDR'] ?? 'unknown']);
    } catch (PDOException $e) {
        error_log("Activity logging failed: " . $e->getMessage());
        return false;
    }
}

/**
 * Generate charts data
 */
function generateChartData($query, $params = []) {
    $pdo = getAdvancedDatabaseConnection();
    if (!$pdo) return [];
    
    try {
        $stmt = $pdo->prepare($query);
        $stmt->execute($params);
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("Chart data generation failed: " . $e->getMessage());
        return [];
    }
}

/**
 * Send email notifications
 */
function sendEmail($to, $subject, $message, $from = null) {
    if (!$from) {
        $from = 'noreply@littlestarsdaycare.com';
    }
    
    $headers = [
        'From: ' . $from,
        'Reply-To: ' . $from,
        'X-Mailer: PHP/' . phpversion(),
        'Content-Type: text/html; charset=UTF-8'
    ];
    
    return mail($to, $subject, $message, implode("\r\n", $headers));
}

/**
 * Calculate age from date of birth
 */
function calculateAge($dateOfBirth) {
    $birthDate = new DateTime($dateOfBirth);
    $currentDate = new DateTime();
    $age = $currentDate->diff($birthDate);
    return $age->y;
}

/**
 * Format currency
 */
function formatCurrency($amount) {
    return '$' . number_format($amount, 2);
}

/**
 * Format date
 */
function formatDate($date, $format = 'Y-m-d') {
    return date($format, strtotime($date));
}

/**
 * Get time ago
 */
function timeAgo($datetime) {
    $time = time() - strtotime($datetime);
    $time = ($time < 1) ? 1 : $time;
    $tokens = [
        31536000 => 'year',
        2592000 => 'month',
        604800 => 'week',
        86400 => 'day',
        3600 => 'hour',
        60 => 'minute',
        1 => 'second'
    ];

    foreach ($tokens as $unit => $text) {
        if ($time < $unit) continue;
        $numberOfUnits = floor($time / $unit);
        return $numberOfUnits . ' ' . $text . (($numberOfUnits > 1) ? 's' : '') . ' ago';
    }
}

/**
 * Generate random string
 */
function generateRandomString($length = 10) {
    $characters = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $string = '';
    for ($i = 0; $i < $length; $i++) {
        $string .= $characters[rand(0, strlen($characters) - 1)];
    }
    return $string;
}

/**
 * Sanitize input
 */
function sanitizeInput($input) {
    if (is_array($input)) {
        return array_map('sanitizeInput', $input);
    }
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

/**
 * Check if user has permission
 */
function hasPermission($userId, $userType, $permission) {
    // This would integrate with a permissions system
    // For now, return true for basic permissions
    $permissions = [
        'admin' => ['all'],
        'staff' => ['view_children', 'mark_attendance', 'view_schedules'],
        'parent' => ['view_own_children', 'view_payments']
    ];
    
    return isset($permissions[$userType]) && 
           (in_array('all', $permissions[$userType]) || 
            in_array($permission, $permissions[$userType]));
}

/**
 * Get dashboard statistics
 */
function getDashboardStats($userType, $userId) {
    $pdo = getAdvancedDatabaseConnection();
    if (!$pdo) return [];
    
    $stats = [];
    
    try {
        switch ($userType) {
            case 'admin':
                // Admin statistics
                $stmt = $pdo->query("SELECT COUNT(*) as total FROM children WHERE status = 'active'");
                $stats['total_children'] = $stmt->fetch()['total'];
                
                $stmt = $pdo->query("SELECT COUNT(*) as total FROM staff WHERE status = 'active'");
                $stats['total_staff'] = $stmt->fetch()['total'];
                
                $stmt = $pdo->query("SELECT COUNT(*) as total FROM payments WHERE payment_status = 'pending'");
                $stats['pending_payments'] = $stmt->fetch()['total'];
                
                $stmt = $pdo->query("SELECT COUNT(*) as total FROM incident_reports WHERE incident_date = CURDATE()");
                $stats['today_incidents'] = $stmt->fetch()['total'];
                break;
                
            case 'staff':
                // Staff statistics
                $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM staff_assignments WHERE staff_id = ?");
                $stmt->execute([$userId]);
                $stats['assigned_children'] = $stmt->fetch()['total'];
                
                $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM attendance WHERE staff_id = ? AND DATE(check_in) = CURDATE()");
                $stmt->execute([$userId]);
                $stats['today_attendance'] = $stmt->fetch()['total'];
                break;
                
            case 'parent':
                // Parent statistics
                $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM children WHERE parent_email = (SELECT email FROM parents WHERE id = ?)");
                $stmt->execute([$userId]);
                $stats['my_children'] = $stmt->fetch()['total'];
                
                $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM payments WHERE child_id IN (SELECT id FROM children WHERE parent_email = (SELECT email FROM parents WHERE id = ?)) AND payment_status = 'pending'");
                $stmt->execute([$userId]);
                $stats['pending_payments'] = $stmt->fetch()['total'];
                break;
        }
    } catch (PDOException $e) {
        error_log("Dashboard stats failed: " . $e->getMessage());
    }
    
    return $stats;
}

/**
 * Create backup of database
 */
function createDatabaseBackup() {
    $host = 'localhost';
    $dbname = 'daycare_db';
    $username = 'root';
    $password = '';
    
    $backupDir = 'backups/';
    if (!is_dir($backupDir)) {
        mkdir($backupDir, 0755, true);
    }
    
    $filename = $backupDir . 'backup_' . date('Y-m-d_H-i-s') . '.sql';
    
    $command = "mysqldump --host=$host --user=$username --password=$password $dbname > $filename";
    
    exec($command, $output, $returnVar);
    
    return $returnVar === 0 ? $filename : false;
}

/**
 * Clean old files
 */
function cleanOldFiles($directory, $daysOld = 30) {
    $files = glob($directory . '/*');
    $now = time();
    
    foreach ($files as $file) {
        if (is_file($file)) {
            if ($now - filemtime($file) >= $daysOld * 24 * 60 * 60) {
                unlink($file);
            }
        }
    }
}

/**
 * Get system health status
 */
function getSystemHealth() {
    $health = [
        'database' => false,
        'disk_space' => false,
        'memory_usage' => false,
        'php_version' => false
    ];
    
    // Check database
    $pdo = getAdvancedDatabaseConnection();
    if ($pdo) {
        try {
            $pdo->query('SELECT 1');
            $health['database'] = true;
        } catch (PDOException $e) {
            $health['database'] = false;
        }
    }
    
    // Check disk space
    $freeSpace = disk_free_space('/');
    $totalSpace = disk_total_space('/');
    $health['disk_space'] = ($freeSpace / $totalSpace) > 0.1; // 10% free space
    
    // Check memory usage
    $memoryUsage = memory_get_usage(true);
    $memoryLimit = ini_get('memory_limit');
    $health['memory_usage'] = $memoryUsage < (1024 * 1024 * 100); // 100MB limit
    
    // Check PHP version
    $health['php_version'] = version_compare(PHP_VERSION, '7.4.0', '>=');
    
    return $health;
}

// Initialize secure session when file is included
if (defined('SECURE_ACCESS')) {
    initializeSecureSession();
}
?> 