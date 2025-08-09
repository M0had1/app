<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>Parent Login Debug</h1>";

// Database configuration
$host = 'localhost';
$dbname = 'daycare_db';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<p style='color: green;'>✓ Database connected successfully</p>";
    
    // Check children table structure
    echo "<h2>Children Table Structure</h2>";
    $stmt = $pdo->query("DESCRIBE children");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
    
    foreach ($columns as $column) {
        echo "<tr>";
        echo "<td>" . $column['Field'] . "</td>";
        echo "<td>" . $column['Type'] . "</td>";
        echo "<td>" . $column['Null'] . "</td>";
        echo "<td>" . $column['Key'] . "</td>";
        echo "<td>" . $column['Default'] . "</td>";
        echo "<td>" . $column['Extra'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    // Check total children count
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM children");
    $total_count = $stmt->fetch()['count'];
    echo "<p><strong>Total children records:</strong> $total_count</p>";
    
    // Check active children count
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM children WHERE status = 'active'");
    $active_count = $stmt->fetch()['count'];
    echo "<p><strong>Active children records:</strong> $active_count</p>";
    
    // Show all children with parent info
    echo "<h2>All Children Records</h2>";
    $stmt = $pdo->query("SELECT id, first_name, last_name, parent_email, parent_phone, parent_name, status FROM children ORDER BY id DESC LIMIT 10");
    $children = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if ($children) {
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr style='background-color: #f0f0f0;'>";
        echo "<th>ID</th><th>Child Name</th><th>Parent Email</th><th>Parent Phone</th><th>Parent Name</th><th>Status</th>";
        echo "</tr>";
        
        foreach ($children as $child) {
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
    } else {
        echo "<p style='color: orange;'>No children records found</p>";
    }
    
    // Test parent login query
    echo "<h2>Parent Login Query Test</h2>";
    
    if ($children) {
        $test_child = $children[0];
        $test_email = $test_child['parent_email'];
        $test_phone = $test_child['parent_phone'];
        
        echo "<p><strong>Testing with:</strong></p>";
        echo "<ul>";
        echo "<li>Email: " . htmlspecialchars($test_email) . "</li>";
        echo "<li>Phone: " . htmlspecialchars($test_phone) . "</li>";
        echo "<li>Status: " . htmlspecialchars($test_child['status']) . "</li>";
        echo "</ul>";
        
        // Test the exact query from parent login
        $stmt = $pdo->prepare("SELECT DISTINCT parent_email, parent_phone, parent_name FROM children WHERE parent_email = ? AND parent_phone = ? AND status = 'active' LIMIT 1");
        $stmt->execute([$test_email, $test_phone]);
        $result = $stmt->fetch();
        
        if ($result) {
            echo "<p style='color: green;'>✓ Parent login query successful!</p>";
            echo "<p><strong>Found parent:</strong></p>";
            echo "<ul>";
            echo "<li>Email: " . htmlspecialchars($result['parent_email']) . "</li>";
            echo "<li>Phone: " . htmlspecialchars($result['parent_phone']) . "</li>";
            echo "<li>Name: " . htmlspecialchars($result['parent_name']) . "</li>";
            echo "</ul>";
        } else {
            echo "<p style='color: red;'>✗ Parent login query failed</p>";
            
            // Check if it's because of status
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
    
    // Check for common issues
    echo "<h2>Common Issues Check</h2>";
    
    // Check for empty parent emails
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM children WHERE parent_email IS NULL OR parent_email = ''");
    $empty_emails = $stmt->fetch()['count'];
    echo "<p><strong>Children with empty parent emails:</strong> $empty_emails</p>";
    
    // Check for empty parent phones
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM children WHERE parent_phone IS NULL OR parent_phone = ''");
    $empty_phones = $stmt->fetch()['count'];
    echo "<p><strong>Children with empty parent phones:</strong> $empty_phones</p>";
    
    // Check for empty parent names
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM children WHERE parent_name IS NULL OR parent_name = ''");
    $empty_names = $stmt->fetch()['count'];
    echo "<p><strong>Children with empty parent names:</strong> $empty_names</p>";
    
    // Show sample data for testing
    echo "<h2>Sample Data for Testing</h2>";
    $stmt = $pdo->query("SELECT parent_email, parent_phone, parent_name, status FROM children WHERE parent_email IS NOT NULL AND parent_email != '' AND parent_phone IS NOT NULL AND parent_phone != '' LIMIT 5");
    $sample_data = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if ($sample_data) {
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr style='background-color: #f0f0f0;'>";
        echo "<th>Parent Email</th><th>Parent Phone</th><th>Parent Name</th><th>Status</th><th>Test Link</th>";
        echo "</tr>";
        
        foreach ($sample_data as $data) {
            $email = htmlspecialchars($data['parent_email']);
            $phone = htmlspecialchars($data['parent_phone']);
            $name = htmlspecialchars($data['parent_name']);
            $status = htmlspecialchars($data['status']);
            
            echo "<tr>";
            echo "<td>$email</td>";
            echo "<td>$phone</td>";
            echo "<td>$name</td>";
            echo "<td>$status</td>";
            echo "<td><a href='parent/login.php?test_email=$email&test_phone=$phone' target='_blank'>Test Login</a></td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    
} catch(PDOException $e) {
    echo "<p style='color: red;'>Database connection failed: " . $e->getMessage() . "</p>";
}

echo "<hr>";
echo "<h2>Next Steps</h2>";
echo "<div style='background: #f8f9fa; padding: 20px; border-radius: 10px;'>";
echo "<h4>🔧 Debugging Steps:</h4>";
echo "<ol>";
echo "<li>Check if children table has parent_email, parent_phone, and parent_name columns</li>";
echo "<li>Verify that there are active children records</li>";
echo "<li>Ensure parent_email and parent_phone are not empty</li>";
echo "<li>Test the login query manually</li>";
echo "<li>Check if status field is set to 'active'</li>";
echo "</ol>";
echo "</div>";
?> 