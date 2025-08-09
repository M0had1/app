<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>Staff Database Debug</h1>";

// Database configuration
$host = 'localhost';
$dbname = 'daycare_db';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<p style='color: green;'>✓ Database connected successfully</p>";
    
    // Check if staff table exists
    $stmt = $pdo->query("SHOW TABLES LIKE 'staff'");
    if ($stmt->rowCount() > 0) {
        echo "<p style='color: green;'>✓ Staff table exists</p>";
        
        // Get table structure
        $stmt = $pdo->query("DESCRIBE staff");
        $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo "<h3>Staff Table Structure:</h3>";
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
        
        // Show existing staff
        $stmt = $pdo->query("SELECT * FROM staff ORDER BY id DESC LIMIT 5");
        $staff = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        if ($staff) {
            echo "<h3>Recent Staff Members:</h3>";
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
        
        // Try to create the table
        echo "<h3>Creating Staff Table:</h3>";
        try {
            $sql = "CREATE TABLE staff (
                id INT AUTO_INCREMENT PRIMARY KEY,
                first_name VARCHAR(50) NOT NULL,
                last_name VARCHAR(50) NOT NULL,
                position ENUM('director', 'teacher', 'assistant', 'specialist') NOT NULL,
                email VARCHAR(100) UNIQUE NOT NULL,
                phone VARCHAR(20) NOT NULL,
                hire_date DATE NOT NULL,
                salary DECIMAL(10,2) NOT NULL,
                qualifications TEXT,
                status ENUM('active', 'inactive') DEFAULT 'active',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_staff_status (status),
                INDEX idx_staff_position (position),
                INDEX idx_staff_email (email)
            )";
            
            $pdo->exec($sql);
            echo "<p style='color: green;'>✓ Staff table created successfully</p>";
            
        } catch (PDOException $e) {
            echo "<p style='color: red;'>✗ Error creating table: " . $e->getMessage() . "</p>";
        }
    }
    
    // Test INSERT operation
    echo "<h3>Testing Staff Insert:</h3>";
    
    $test_data = [
        'first_name' => 'Test',
        'last_name' => 'Staff',
        'position' => 'teacher',
        'email' => 'test.staff@example.com',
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
            
            // Verify the insert
            $stmt = $pdo->prepare("SELECT * FROM staff WHERE id = ?");
            $stmt->execute([$new_id]);
            $inserted_staff = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($inserted_staff) {
                echo "<p style='color: green;'>✓ Data verified in database:</p>";
                echo "<ul>";
                foreach ($inserted_staff as $key => $value) {
                    echo "<li><strong>$key:</strong> $value</li>";
                }
                echo "</ul>";
            }
            
            // Clean up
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

echo "<hr>";
echo "<h2>Form Debug Information</h2>";
echo "<p>If you're having issues with the form, check:</p>";
echo "<ul>";
echo "<li>Form method is POST</li>";
echo "<li>Action field is set to 'add'</li>";
echo "<li>All required fields are filled</li>";
echo "<li>Database connection is working</li>";
echo "<li>No JavaScript errors preventing form submission</li>";
echo "</ul>";

echo "<h3>Common Issues:</h3>";
echo "<ul>";
echo "<li><strong>Form not submitting:</strong> Check browser console for JavaScript errors</li>";
echo "<li><strong>Database connection:</strong> Ensure MySQL is running</li>";
echo "<li><strong>Table structure:</strong> Verify all required columns exist</li>";
echo "<li><strong>Permissions:</strong> Ensure database user has INSERT permissions</li>";
echo "<li><strong>Data validation:</strong> Check if form validation is preventing submission</li>";
echo "</ul>";
?> 