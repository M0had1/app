<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>Fix Parent Login Data</h1>";

// Database configuration
$host = 'localhost';
$dbname = 'daycare_db';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<p style='color: green;'>✓ Database connected successfully</p>";
    
    // Check current children data
    echo "<h2>Current Children Data</h2>";
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM children");
    $total_children = $stmt->fetch()['count'];
    echo "<p><strong>Total children:</strong> $total_children</p>";
    
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM children WHERE status = 'active'");
    $active_children = $stmt->fetch()['count'];
    echo "<p><strong>Active children:</strong> $active_children</p>";
    
    // Check for missing parent data
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM children WHERE parent_email IS NULL OR parent_email = ''");
    $missing_email = $stmt->fetch()['count'];
    echo "<p><strong>Children missing parent email:</strong> $missing_email</p>";
    
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM children WHERE parent_phone IS NULL OR parent_phone = ''");
    $missing_phone = $stmt->fetch()['count'];
    echo "<p><strong>Children missing parent phone:</strong> $missing_phone</p>";
    
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM children WHERE parent_name IS NULL OR parent_name = ''");
    $missing_name = $stmt->fetch()['count'];
    echo "<p><strong>Children missing parent name:</strong> $missing_name</p>";
    
    // Show current children data
    echo "<h2>Current Children Records</h2>";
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
            echo "<td>" . htmlspecialchars($child['parent_email'] ?? 'NULL') . "</td>";
            echo "<td>" . htmlspecialchars($child['parent_phone'] ?? 'NULL') . "</td>";
            echo "<td>" . htmlspecialchars($child['parent_name'] ?? 'NULL') . "</td>";
            echo "<td>" . htmlspecialchars($child['status']) . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    
    // Add sample parent data if needed
    if ($active_children == 0 || $missing_email > 0) {
        echo "<h2>Adding Sample Parent Data</h2>";
        
        // Check if we need to add sample data
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM children WHERE parent_email IS NOT NULL AND parent_email != '' AND status = 'active'");
        $valid_parents = $stmt->fetch()['count'];
        
        if ($valid_parents == 0) {
            echo "<p style='color: orange;'>No valid parent data found. Adding sample data...</p>";
            
            // Add sample children with parent data
            $sample_data = [
                [
                    'first_name' => 'Emma',
                    'last_name' => 'Johnson',
                    'parent_email' => 'emma.parent@example.com',
                    'parent_phone' => '555-0101',
                    'parent_name' => 'Sarah Johnson',
                    'age' => 5,
                    'status' => 'active'
                ],
                [
                    'first_name' => 'Liam',
                    'last_name' => 'Smith',
                    'parent_email' => 'liam.parent@example.com',
                    'parent_phone' => '555-0102',
                    'parent_name' => 'Michael Smith',
                    'age' => 4,
                    'status' => 'active'
                ],
                [
                    'first_name' => 'Olivia',
                    'last_name' => 'Brown',
                    'parent_email' => 'olivia.parent@example.com',
                    'parent_phone' => '555-0103',
                    'parent_name' => 'Jennifer Brown',
                    'age' => 6,
                    'status' => 'active'
                ]
            ];
            
            foreach ($sample_data as $data) {
                try {
                    $stmt = $pdo->prepare("INSERT INTO children (first_name, last_name, parent_email, parent_phone, parent_name, age, status, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())");
                    $result = $stmt->execute([
                        $data['first_name'],
                        $data['last_name'],
                        $data['parent_email'],
                        $data['parent_phone'],
                        $data['parent_name'],
                        $data['age'],
                        $data['status']
                    ]);
                    
                    if ($result) {
                        $id = $pdo->lastInsertId();
                        echo "<p style='color: green;'>✓ Added child: {$data['first_name']} {$data['last_name']} (ID: $id)</p>";
                    }
                } catch (PDOException $e) {
                    echo "<p style='color: red;'>✗ Error adding child {$data['first_name']}: " . $e->getMessage() . "</p>";
                }
            }
        } else {
            echo "<p style='color: green;'>Valid parent data already exists</p>";
        }
    }
    
    // Show updated data
    echo "<h2>Updated Children Data</h2>";
    $stmt = $pdo->query("SELECT id, first_name, last_name, parent_email, parent_phone, parent_name, status FROM children WHERE status = 'active' ORDER BY id DESC LIMIT 10");
    $updated_children = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if ($updated_children) {
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr style='background-color: #f0f0f0;'>";
        echo "<th>ID</th><th>Child Name</th><th>Parent Email</th><th>Parent Phone</th><th>Parent Name</th><th>Status</th><th>Test Login</th>";
        echo "</tr>";
        
        foreach ($updated_children as $child) {
            $email = htmlspecialchars($child['parent_email']);
            $phone = htmlspecialchars($child['parent_phone']);
            
            echo "<tr>";
            echo "<td>" . $child['id'] . "</td>";
            echo "<td>" . htmlspecialchars($child['first_name'] . ' ' . $child['last_name']) . "</td>";
            echo "<td>$email</td>";
            echo "<td>$phone</td>";
            echo "<td>" . htmlspecialchars($child['parent_name']) . "</td>";
            echo "<td>" . htmlspecialchars($child['status']) . "</td>";
            echo "<td><a href='parent/test_login.php?test_email=" . urlencode($email) . "&test_phone=" . urlencode($phone) . "' target='_blank'>Test</a></td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    
    // Test parent login query
    echo "<h2>Parent Login Query Test</h2>";
    if ($updated_children) {
        $test_child = $updated_children[0];
        $stmt = $pdo->prepare("SELECT DISTINCT parent_email, parent_phone, parent_name FROM children WHERE parent_email = ? AND parent_phone = ? AND status = 'active' LIMIT 1");
        $stmt->execute([$test_child['parent_email'], $test_child['parent_phone']]);
        $result = $stmt->fetch();
        
        if ($result) {
            echo "<p style='color: green;'>✓ Parent login query works correctly!</p>";
            echo "<p><strong>Test credentials:</strong></p>";
            echo "<ul>";
            echo "<li>Email: " . htmlspecialchars($result['parent_email']) . "</li>";
            echo "<li>Phone: " . htmlspecialchars($result['parent_phone']) . "</li>";
            echo "<li>Name: " . htmlspecialchars($result['parent_name']) . "</li>";
            echo "</ul>";
        } else {
            echo "<p style='color: red;'>✗ Parent login query failed</p>";
        }
    }
    
} catch(PDOException $e) {
    echo "<p style='color: red;'>Database connection failed: " . $e->getMessage() . "</p>";
}

echo "<hr>";
echo "<h2>Next Steps</h2>";
echo "<div style='background: #f8f9fa; padding: 20px; border-radius: 10px;'>";
echo "<h4>🔧 Testing Steps:</h4>";
echo "<ol>";
echo "<li>Use the test credentials above</li>";
echo "<li>Go to <a href='parent/login.php' target='_blank'>parent/login.php</a></li>";
echo "<li>Enter the email and phone from the table</li>";
echo "<li>Should redirect to parent dashboard</li>";
echo "</ol>";
echo "</div>";
?> 