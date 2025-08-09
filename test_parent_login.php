<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>Parent Login System Test</h1>";

// Database configuration
$host = 'localhost';
$dbname = 'daycare_db';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<p style='color: green;'>✓ Database connected successfully</p>";
    
    // Check children table
    echo "<h2>Children Table Analysis</h2>";
    
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM children");
    $total_children = $stmt->fetch()['count'];
    echo "<p><strong>Total children records:</strong> $total_children</p>";
    
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM children WHERE status = 'active'");
    $active_children = $stmt->fetch()['count'];
    echo "<p><strong>Active children records:</strong> $active_children</p>";
    
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM children WHERE parent_email IS NOT NULL AND parent_email != '' AND status = 'active'");
    $with_email = $stmt->fetch()['count'];
    echo "<p><strong>Active children with parent email:</strong> $with_email</p>";
    
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM children WHERE parent_phone IS NOT NULL AND parent_phone != '' AND status = 'active'");
    $with_phone = $stmt->fetch()['count'];
    echo "<p><strong>Active children with parent phone:</strong> $with_phone</p>";
    
    // Show sample data
    echo "<h2>Sample Active Children Records</h2>";
    $stmt = $pdo->query("SELECT id, first_name, last_name, parent_email, parent_phone, parent_name, status FROM children WHERE status = 'active' ORDER BY id DESC LIMIT 5");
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
        
        // Test parent login with first record
        $test_child = $children[0];
        echo "<h2>Parent Login Test</h2>";
        echo "<p><strong>Testing with:</strong></p>";
        echo "<ul>";
        echo "<li>Email: " . htmlspecialchars($test_child['parent_email']) . "</li>";
        echo "<li>Phone: " . htmlspecialchars($test_child['parent_phone']) . "</li>";
        echo "</ul>";
        
        $stmt = $pdo->prepare("SELECT DISTINCT parent_email, parent_phone, parent_name FROM children WHERE parent_email = ? AND parent_phone = ? AND status = 'active' LIMIT 1");
        $stmt->execute([$test_child['parent_email'], $test_child['parent_phone']]);
        $result = $stmt->fetch();
        
        if ($result) {
            echo "<p style='color: green;'>✓ Parent login query successful!</p>";
            echo "<p><strong>Found parent:</strong> " . htmlspecialchars($result['parent_name']) . "</p>";
        } else {
            echo "<p style='color: red;'>✗ Parent login query failed!</p>";
        }
    } else {
        echo "<p style='color: orange;'>No active children records found.</p>";
        
        // Add sample data
        echo "<h2>Adding Sample Data</h2>";
        
        $sample_data = [
            [
                'first_name' => 'Emma',
                'last_name' => 'Johnson',
                'parent_email' => 'emma.parent@example.com',
                'parent_phone' => '555-0101',
                'parent_name' => 'Sarah Johnson',
                'date_of_birth' => '2019-03-15',
                'gender' => 'female',
                'program_type' => 'early_childhood',
                'schedule_type' => 'full_time',
                'enrollment_date' => '2024-01-15',
                'status' => 'active'
            ],
            [
                'first_name' => 'Liam',
                'last_name' => 'Smith',
                'parent_email' => 'liam.parent@example.com',
                'parent_phone' => '555-0102',
                'parent_name' => 'Michael Smith',
                'date_of_birth' => '2020-07-22',
                'gender' => 'male',
                'program_type' => 'early_childhood',
                'schedule_type' => 'full_time',
                'enrollment_date' => '2024-01-20',
                'status' => 'active'
            ],
            [
                'first_name' => 'Olivia',
                'last_name' => 'Brown',
                'parent_email' => 'olivia.parent@example.com',
                'parent_phone' => '555-0103',
                'parent_name' => 'Jennifer Brown',
                'date_of_birth' => '2018-11-08',
                'gender' => 'female',
                'program_type' => 'elementary',
                'schedule_type' => 'full_time',
                'enrollment_date' => '2024-01-10',
                'status' => 'active'
            ]
        ];
        
        try {
            $stmt = $pdo->prepare("INSERT INTO children (first_name, last_name, parent_email, parent_phone, parent_name, date_of_birth, gender, program_type, schedule_type, enrollment_date, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            
            foreach ($sample_data as $data) {
                $stmt->execute([
                    $data['first_name'],
                    $data['last_name'],
                    $data['parent_email'],
                    $data['parent_phone'],
                    $data['parent_name'],
                    $data['date_of_birth'],
                    $data['gender'],
                    $data['program_type'],
                    $data['schedule_type'],
                    $data['enrollment_date'],
                    $data['status']
                ]);
            }
            
            echo "<p style='color: green;'>✓ Sample data added successfully!</p>";
            echo "<p><strong>Test credentials:</strong></p>";
            echo "<ul>";
            echo "<li>Email: emma.parent@example.com, Phone: 555-0101</li>";
            echo "<li>Email: liam.parent@example.com, Phone: 555-0102</li>";
            echo "<li>Email: olivia.parent@example.com, Phone: 555-0103</li>";
            echo "</ul>";
            
        } catch(PDOException $e) {
            echo "<p style='color: red;'>Error adding sample data: " . $e->getMessage() . "</p>";
        }
    }
    
} catch(PDOException $e) {
    echo "<p style='color: red;'>Database connection failed: " . $e->getMessage() . "</p>";
}
?>

<style>
    body { font-family: Arial, sans-serif; margin: 20px; }
    table { margin: 10px 0; }
    th, td { padding: 8px; text-align: left; }
    th { background-color: #f0f0f0; }
</style> 