<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>Staff Records Check</h1>";

// Database configuration
$host = 'localhost';
$dbname = 'daycare_db';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<p style='color: green;'>✓ Database connected successfully</p>";
    
    // Check current staff count
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM staff");
    $count = $stmt->fetch()['count'];
    echo "<h3>Current Staff Count: $count</h3>";
    
    // Show all staff records
    $stmt = $pdo->query("SELECT * FROM staff ORDER BY id DESC");
    $staff = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if ($staff) {
        echo "<h3>All Staff Records:</h3>";
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr style='background-color: #f0f0f0;'>";
        foreach (array_keys($staff[0]) as $header) {
            echo "<th style='padding: 8px;'>$header</th>";
        }
        echo "</tr>";
        
        foreach ($staff as $row) {
            echo "<tr>";
            foreach ($row as $value) {
                echo "<td style='padding: 8px;'>" . htmlspecialchars($value) . "</td>";
            }
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p style='color: orange;'>No staff records found</p>";
    }
    
    // Test adding a new staff member
    echo "<h3>Testing Staff Addition:</h3>";
    
    $test_email = 'test.' . time() . '@example.com'; // Unique email
    
    try {
        $stmt = $pdo->prepare("INSERT INTO staff (first_name, last_name, position, email, phone, hire_date, salary, qualifications, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $result = $stmt->execute([
            'Test',
            'Staff',
            'teacher',
            $test_email,
            '1234567890',
            '2024-01-01',
            50000.00,
            'Test Degree',
            'active'
        ]);
        
        if ($result) {
            $new_id = $pdo->lastInsertId();
            echo "<p style='color: green;'>✓ Test staff added successfully! ID: $new_id</p>";
            
            // Verify the insert
            $stmt = $pdo->prepare("SELECT * FROM staff WHERE id = ?");
            $stmt->execute([$new_id]);
            $inserted_staff = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($inserted_staff) {
                echo "<p style='color: green;'>✓ Insert verification successful:</p>";
                echo "<ul>";
                foreach ($inserted_staff as $key => $value) {
                    echo "<li><strong>$key:</strong> $value</li>";
                }
                echo "</ul>";
            } else {
                echo "<p style='color: red;'>✗ Insert verification failed</p>";
            }
            
            // Show updated count
            $stmt = $pdo->query("SELECT COUNT(*) as count FROM staff");
            $new_count = $stmt->fetch()['count'];
            echo "<p><strong>Updated staff count: $new_count</strong></p>";
            
        } else {
            echo "<p style='color: red;'>✗ Test staff addition failed</p>";
        }
    } catch (PDOException $e) {
        echo "<p style='color: red;'>✗ Error adding test staff: " . $e->getMessage() . "</p>";
    }
    
    // Check if there are any issues with the staff table
    echo "<h3>Table Structure Check:</h3>";
    $stmt = $pdo->query("DESCRIBE staff");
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
    
} catch(PDOException $e) {
    echo "<p style='color: red;'>Database connection failed: " . $e->getMessage() . "</p>";
}

echo "<hr>";
echo "<h3>Debug Information:</h3>";
echo "<p><strong>PHP Version:</strong> " . phpversion() . "</p>";
echo "<p><strong>PDO Drivers:</strong> " . implode(', ', PDO::getAvailableDrivers()) . "</p>";
echo "<p><strong>Current Time:</strong> " . date('Y-m-d H:i:s') . "</p>";
?> 