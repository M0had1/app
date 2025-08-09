<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>Login Systems Test</h1>";

// Database configuration
$host = 'localhost';
$dbname = 'daycare_db';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<p style='color: green;'>✓ Database connected successfully</p>";
    
    // Test Staff Login System
    echo "<h2>Staff Login System Test</h2>";
    
    // Check staff table
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM staff");
    $staff_count = $stmt->fetch()['count'];
    echo "<p><strong>Total staff records:</strong> $staff_count</p>";
    
    // Show active staff
    $stmt = $pdo->query("SELECT id, first_name, last_name, email, phone, status FROM staff WHERE status = 'active' LIMIT 5");
    $active_staff = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if ($active_staff) {
        echo "<h4>Active Staff Members (for testing):</h4>";
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr style='background-color: #f0f0f0;'>";
        echo "<th>ID</th><th>Name</th><th>Email</th><th>Phone</th><th>Status</th>";
        echo "</tr>";
        
        foreach ($active_staff as $staff) {
            echo "<tr>";
            echo "<td>" . $staff['id'] . "</td>";
            echo "<td>" . htmlspecialchars($staff['first_name'] . ' ' . $staff['last_name']) . "</td>";
            echo "<td>" . htmlspecialchars($staff['email']) . "</td>";
            echo "<td>" . htmlspecialchars($staff['phone']) . "</td>";
            echo "<td>" . htmlspecialchars($staff['status']) . "</td>";
            echo "</tr>";
        }
        echo "</table>";
        
        // Test staff login query
        if (count($active_staff) > 0) {
            $test_staff = $active_staff[0];
            $stmt = $pdo->prepare("SELECT * FROM staff WHERE email = ? AND phone = ? AND status = 'active'");
            $stmt->execute([$test_staff['email'], $test_staff['phone']]);
            $login_test = $stmt->fetch();
            
            if ($login_test) {
                echo "<p style='color: green;'>✓ Staff login query works correctly</p>";
            } else {
                echo "<p style='color: red;'>✗ Staff login query failed</p>";
            }
        }
    } else {
        echo "<p style='color: orange;'>No active staff members found</p>";
    }
    
    // Test Parent Login System
    echo "<h2>Parent Login System Test</h2>";
    
    // Check children table for parent data
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM children");
    $children_count = $stmt->fetch()['count'];
    echo "<p><strong>Total children records:</strong> $children_count</p>";
    
    // Show active children with parent info
    $stmt = $pdo->query("SELECT id, first_name, last_name, parent_email, parent_phone, parent_name, status FROM children WHERE status = 'active' LIMIT 5");
    $active_children = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if ($active_children) {
        echo "<h4>Active Children with Parent Info (for testing):</h4>";
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr style='background-color: #f0f0f0;'>";
        echo "<th>Child ID</th><th>Child Name</th><th>Parent Email</th><th>Parent Phone</th><th>Parent Name</th><th>Status</th>";
        echo "</tr>";
        
        foreach ($active_children as $child) {
            echo "<tr>";
            echo "<td>" . $child['id'] . "</td>";
            echo "<td>" . htmlspecialchars($child['first_name'] . ' ' . $child['last_name']) . "</td>";
            echo "<td>" . htmlspecialchars($child['parent_email']) . "</td>";
            echo "<td>" . htmlspecialchars($child['parent_phone']) . "</td>";
            echo "<td>" . htmlspecialchars($child['parent_name']) . "</td>";
            echo "<td>" . htmlspecialchars($child['status']) . "</td>";
            echo "</tr>";
        }
        echo "</table>";
        
        // Test parent login query
        if (count($active_children) > 0) {
            $test_child = $active_children[0];
            $stmt = $pdo->prepare("SELECT DISTINCT parent_email, parent_phone, parent_name FROM children WHERE parent_email = ? AND parent_phone = ? AND status = 'active' LIMIT 1");
            $stmt->execute([$test_child['parent_email'], $test_child['parent_phone']]);
            $parent_login_test = $stmt->fetch();
            
            if ($parent_login_test) {
                echo "<p style='color: green;'>✓ Parent login query works correctly</p>";
            } else {
                echo "<p style='color: red;'>✗ Parent login query failed</p>";
            }
        }
    } else {
        echo "<p style='color: orange;'>No active children found</p>";
    }
    
    // Test Session Management
    echo "<h2>Session Management Test</h2>";
    
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    echo "<p><strong>Session status:</strong> " . session_status() . "</p>";
    echo "<p><strong>Session ID:</strong> " . session_id() . "</p>";
    
    // Test session variables
    $_SESSION['test_staff_id'] = 1;
    $_SESSION['test_staff_name'] = 'Test Staff';
    $_SESSION['test_parent_email'] = 'test@example.com';
    $_SESSION['test_parent_name'] = 'Test Parent';
    
    echo "<p style='color: green;'>✓ Session variables set successfully</p>";
    echo "<p><strong>Test session data:</strong></p>";
    echo "<ul>";
    foreach ($_SESSION as $key => $value) {
        if (strpos($key, 'test_') === 0) {
            echo "<li><strong>$key:</strong> $value</li>";
        }
    }
    echo "</ul>";
    
    // Clean up test session data
    unset($_SESSION['test_staff_id']);
    unset($_SESSION['test_staff_name']);
    unset($_SESSION['test_parent_email']);
    unset($_SESSION['test_parent_name']);
    
    echo "<p style='color: blue;'>✓ Test session data cleaned up</p>";
    
} catch(PDOException $e) {
    echo "<p style='color: red;'>Database connection failed: " . $e->getMessage() . "</p>";
}

echo "<hr>";
echo "<h2>Login System Status</h2>";
echo "<div style='background: #f8f9fa; padding: 20px; border-radius: 10px;'>";
echo "<h4>✅ Ready for Testing:</h4>";
echo "<ul>";
echo "<li><strong>Staff Login:</strong> <a href='staff/login.php' target='_blank'>staff/login.php</a></li>";
echo "<li><strong>Parent Login:</strong> <a href='parent/login.php' target='_blank'>parent/login.php</a></li>";
echo "<li><strong>Admin Login:</strong> <a href='admin/login.php' target='_blank'>admin/login.php</a></li>";
echo "</ul>";
echo "</div>";

echo "<hr>";
echo "<h2>Test Instructions</h2>";
echo "<div style='background: #e7f3ff; padding: 20px; border-radius: 10px;'>";
echo "<h4>🔧 How to Test:</h4>";
echo "<ol>";
echo "<li><strong>Staff Login Test:</strong>";
echo "<ul>";
echo "<li>Go to <a href='staff/login.php' target='_blank'>staff/login.php</a></li>";
echo "<li>Use email and phone from the staff table above</li>";
echo "<li>Should redirect to staff/dashboard.php</li>";
echo "</ul></li>";
echo "<li><strong>Parent Login Test:</strong>";
echo "<ul>";
echo "<li>Go to <a href='parent/login.php' target='_blank'>parent/login.php</a></li>";
echo "<li>Use parent email and phone from the children table above</li>";
echo "<li>Should redirect to parent/dashboard.php</li>";
echo "</ul></li>";
echo "</ol>";
echo "</div>";
?> 