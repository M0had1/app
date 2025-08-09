<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>Add Test Parent Data</h1>";

// Database configuration
$host = 'localhost';
$dbname = 'daycare_db';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<p style='color: green;'>✓ Database connected successfully</p>";
    
    // Check if children table exists
    $stmt = $pdo->query("SHOW TABLES LIKE 'children'");
    if ($stmt->rowCount() == 0) {
        echo "<p style='color: red;'>✗ Children table does not exist!</p>";
        exit;
    }
    
    // Check current children count
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM children");
    $current_count = $stmt->fetch()['count'];
    echo "<p><strong>Current children count:</strong> $current_count</p>";
    
    // Add test parent data
    echo "<h2>Adding Test Parent Data</h2>";
    
    $test_data = [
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
    
    foreach ($test_data as $data) {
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
    
    // Show updated data
    echo "<h2>Test Parent Credentials</h2>";
    $stmt = $pdo->query("SELECT id, first_name, last_name, parent_email, parent_phone, parent_name, status FROM children WHERE status = 'active' ORDER BY id DESC LIMIT 5");
    $children = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if ($children) {
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr style='background-color: #f0f0f0;'>";
        echo "<th>Child Name</th><th>Parent Email</th><th>Parent Phone</th><th>Parent Name</th><th>Status</th><th>Test Link</th>";
        echo "</tr>";
        
        foreach ($children as $child) {
            $email = htmlspecialchars($child['parent_email']);
            $phone = htmlspecialchars($child['parent_phone']);
            
            echo "<tr>";
            echo "<td>" . htmlspecialchars($child['first_name'] . ' ' . $child['last_name']) . "</td>";
            echo "<td>$email</td>";
            echo "<td>$phone</td>";
            echo "<td>" . htmlspecialchars($child['parent_name']) . "</td>";
            echo "<td>" . htmlspecialchars($child['status']) . "</td>";
            echo "<td><a href='parent/login.php?test_email=$email&test_phone=$phone' target='_blank'>Test Login</a></td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    
    // Test parent login query
    echo "<h2>Testing Parent Login Query</h2>";
    if ($children) {
        $test_child = $children[0];
        $test_email = $test_child['parent_email'];
        $test_phone = $test_child['parent_phone'];
        
        echo "<p><strong>Testing with:</strong></p>";
        echo "<ul>";
        echo "<li>Email: $test_email</li>";
        echo "<li>Phone: $test_phone</li>";
        echo "</ul>";
        
        // Test the exact query from parent login
        $stmt = $pdo->prepare("SELECT DISTINCT parent_email, parent_phone, parent_name FROM children WHERE parent_email = ? AND parent_phone = ? AND status = 'active' LIMIT 1");
        $stmt->execute([$test_email, $test_phone]);
        $result = $stmt->fetch();
        
        if ($result) {
            echo "<p style='color: green;'>✓ Parent login query successful!</p>";
            echo "<p><strong>Found parent:</strong> " . htmlspecialchars($result['parent_name']) . "</p>";
            
            // Test session creation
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
            
        } else {
            echo "<p style='color: red;'>✗ Parent login query failed</p>";
        }
    }
    
} catch(PDOException $e) {
    echo "<p style='color: red;'>Database connection failed: " . $e->getMessage() . "</p>";
}

echo "<hr>";
echo "<h2>Test Instructions</h2>";
echo "<div style='background: #f8f9fa; padding: 20px; border-radius: 10px;'>";
echo "<h4>🔧 How to Test Parent Login:</h4>";
echo "<ol>";
echo "<li><strong>Use these test credentials:</strong>";
echo "<ul>";
echo "<li>Email: emma.parent@example.com</li>";
echo "<li>Phone: 555-0101</li>";
echo "</ul></li>";
echo "<li><strong>Go to:</strong> <a href='parent/login.php' target='_blank'>parent/login.php</a></li>";
echo "<li><strong>Enter the credentials above</strong></li>";
echo "<li><strong>Should redirect to:</strong> parent/dashboard.php</li>";
echo "</ol>";
echo "</div>";

echo "<hr>";
echo "<p><a href='parent/login.php' class='btn btn-primary'>Go to Parent Login</a></p>";
echo "<p><a href='parent/test_login.php' class='btn btn-info'>Test Login Script</a></p>";
?> 