<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>Parent Login Test</h1>";

// Database configuration
$host = 'localhost';
$dbname = 'daycare_db';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<p style='color: green;'>✓ Database connected successfully</p>";
    
    // Check if we have test parameters
    $test_email = $_GET['test_email'] ?? '';
    $test_phone = $_GET['test_phone'] ?? '';
    
    if ($test_email && $test_phone) {
        echo "<h2>Testing Login with Provided Credentials</h2>";
        echo "<p><strong>Email:</strong> $test_email</p>";
        echo "<p><strong>Phone:</strong> $test_phone</p>";
        
        // Test the exact query from parent login
        $stmt = $pdo->prepare("SELECT DISTINCT parent_email, parent_phone, parent_name FROM children WHERE parent_email = ? AND parent_phone = ? AND status = 'active' LIMIT 1");
        $stmt->execute([$test_email, $test_phone]);
        $result = $stmt->fetch();
        
        if ($result) {
            echo "<p style='color: green;'>✓ Login query successful!</p>";
            echo "<p><strong>Found parent:</strong> " . htmlspecialchars($result['parent_name']) . "</p>";
            
            // Test session
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            
            $_SESSION['parent_email'] = $result['parent_email'];
            $_SESSION['parent_phone'] = $result['parent_phone'];
            $_SESSION['parent_name'] = $result['parent_name'];
            $_SESSION['login_time'] = time();
            $_SESSION['user_type'] = 'parent';
            
            echo "<p style='color: green;'>✓ Session variables set successfully</p>";
            echo "<p><strong>Session data:</strong></p>";
            echo "<ul>";
            echo "<li>parent_email: " . $_SESSION['parent_email'] . "</li>";
            echo "<li>parent_phone: " . $_SESSION['parent_phone'] . "</li>";
            echo "<li>parent_name: " . $_SESSION['parent_name'] . "</li>";
            echo "<li>user_type: " . $_SESSION['user_type'] . "</li>";
            echo "</ul>";
            
            echo "<p><a href='dashboard.php' class='btn btn-success'>Go to Dashboard</a></p>";
            
        } else {
            echo "<p style='color: red;'>✗ Login query failed</p>";
            
            // Check what's wrong
            $stmt = $pdo->prepare("SELECT DISTINCT parent_email, parent_phone, parent_name, status FROM children WHERE parent_email = ? AND parent_phone = ?");
            $stmt->execute([$test_email, $test_phone]);
            $status_result = $stmt->fetch();
            
            if ($status_result) {
                echo "<p style='color: orange;'>Found parent but status is: " . htmlspecialchars($status_result['status']) . "</p>";
            } else {
                echo "<p style='color: red;'>No parent found with these credentials</p>";
            }
        }
    }
    
    // Show available test data
    echo "<h2>Available Test Data</h2>";
    $stmt = $pdo->query("SELECT parent_email, parent_phone, parent_name, status FROM children WHERE parent_email IS NOT NULL AND parent_email != '' AND parent_phone IS NOT NULL AND parent_phone != '' ORDER BY id DESC LIMIT 10");
    $test_data = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if ($test_data) {
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr style='background-color: #f0f0f0;'>";
        echo "<th>Parent Email</th><th>Parent Phone</th><th>Parent Name</th><th>Status</th><th>Test Link</th>";
        echo "</tr>";
        
        foreach ($test_data as $data) {
            $email = htmlspecialchars($data['parent_email']);
            $phone = htmlspecialchars($data['parent_phone']);
            $name = htmlspecialchars($data['parent_name']);
            $status = htmlspecialchars($data['status']);
            $status_color = $status === 'active' ? 'green' : 'orange';
            
            echo "<tr>";
            echo "<td>$email</td>";
            echo "<td>$phone</td>";
            echo "<td>$name</td>";
            echo "<td style='color: $status_color;'>$status</td>";
            echo "<td><a href='test_login.php?test_email=" . urlencode($email) . "&test_phone=" . urlencode($phone) . "'>Test Login</a></td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p style='color: red;'>No test data available</p>";
    }
    
} catch(PDOException $e) {
    echo "<p style='color: red;'>Database connection failed: " . $e->getMessage() . "</p>";
}

echo "<hr>";
echo "<p><a href='login.php' class='btn btn-primary'>Back to Parent Login</a></p>";
echo "<p><a href='../debug_parent_login.php' class='btn btn-info'>Full Debug Report</a></p>";
?> 