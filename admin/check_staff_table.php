<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Database configuration
$host = 'localhost';
$dbname = 'daycare_db';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<h2>Staff Table Structure</h2>";
    
    // Check if staff table exists
    $stmt = $pdo->query("SHOW TABLES LIKE 'staff'");
    if ($stmt->rowCount() > 0) {
        echo "<p style='color: green;'>✓ Staff table exists</p>";
        
        // Get table structure
        $stmt = $pdo->query("DESCRIBE staff");
        $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo "<h3>Columns:</h3>";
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
        
        // Check current staff count
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM staff");
        $count = $stmt->fetch()['count'];
        echo "<p><strong>Current staff count: $count</strong></p>";
        
        // Show sample data
        $stmt = $pdo->query("SELECT * FROM staff LIMIT 5");
        $staff = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        if ($staff) {
            echo "<h3>Sample Staff Data:</h3>";
            echo "<table border='1' style='border-collapse: collapse;'>";
            echo "<tr>";
            foreach (array_keys($staff[0]) as $header) {
                echo "<th>$header</th>";
            }
            echo "</tr>";
            
            foreach ($staff as $row) {
                echo "<tr>";
                foreach ($row as $value) {
                    echo "<td>" . htmlspecialchars($value) . "</td>";
                }
                echo "</tr>";
            }
            echo "</table>";
        }
        
    } else {
        echo "<p style='color: red;'>✗ Staff table does not exist</p>";
    }
    
    // Test INSERT query
    echo "<h2>Testing INSERT Query</h2>";
    
    $test_data = [
        'first_name' => 'Test',
        'last_name' => 'Staff',
        'position' => 'teacher',
        'email' => 'test@example.com',
        'phone' => '1234567890',
        'hire_date' => '2024-01-01',
        'salary' => 50000.00,
        'qualifications' => 'Test Degree',
        'status' => 'active'
    ];
    
    try {
        $stmt = $pdo->prepare("INSERT INTO staff (first_name, last_name, position, email, phone, hire_date, salary, qualifications, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $result = $stmt->execute([
            $test_data['first_name'],
            $test_data['last_name'],
            $test_data['position'],
            $test_data['email'],
            $test_data['phone'],
            $test_data['hire_date'],
            $test_data['salary'],
            $test_data['qualifications'],
            $test_data['status']
        ]);
        
        if ($result) {
            $new_id = $pdo->lastInsertId();
            echo "<p style='color: green;'>✓ Test INSERT successful! New ID: $new_id</p>";
            
            // Clean up test data
            $stmt = $pdo->prepare("DELETE FROM staff WHERE id = ?");
            $stmt->execute([$new_id]);
            echo "<p style='color: blue;'>✓ Test data cleaned up</p>";
        } else {
            echo "<p style='color: red;'>✗ Test INSERT failed</p>";
        }
    } catch (PDOException $e) {
        echo "<p style='color: red;'>✗ INSERT Error: " . $e->getMessage() . "</p>";
    }
    
} catch(PDOException $e) {
    echo "<p style='color: red;'>Database connection failed: " . $e->getMessage() . "</p>";
}
?> 