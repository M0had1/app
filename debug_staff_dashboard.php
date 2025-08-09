<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>Staff Dashboard Debug</h1>";

// Database configuration
$host = 'localhost';
$dbname = 'daycare_db';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<p style='color: green;'>✓ Database connected successfully</p>";
    
    // Check schedules table structure
    echo "<h2>Schedules Table Structure</h2>";
    $stmt = $pdo->query("DESCRIBE schedules");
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
    
    // Check children table structure
    echo "<h2>Children Table Structure</h2>";
    $stmt = $pdo->query("DESCRIBE children");
    $children_columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
    
    foreach ($children_columns as $column) {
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
    
    // Check staff_assignments table structure
    echo "<h2>Staff Assignments Table Structure</h2>";
    $stmt = $pdo->query("DESCRIBE staff_assignments");
    $assignments_columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
    
    foreach ($assignments_columns as $column) {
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
    
    // Show sample data from schedules
    echo "<h2>Sample Schedules Data</h2>";
    $stmt = $pdo->query("SELECT * FROM schedules LIMIT 5");
    $schedules = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if ($schedules) {
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr style='background-color: #f0f0f0;'>";
        foreach (array_keys($schedules[0]) as $header) {
            echo "<th>$header</th>";
        }
        echo "</tr>";
        
        foreach ($schedules as $schedule) {
            echo "<tr>";
            foreach ($schedule as $value) {
                echo "<td>" . htmlspecialchars($value) . "</td>";
            }
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p style='color: orange;'>No schedules data found</p>";
    }
    
    // Test the problematic query
    echo "<h2>Testing Dashboard Query</h2>";
    $todayDay = date('l'); // Current day name
    
    echo "<p><strong>Today's day:</strong> $todayDay</p>";
    
    try {
        // Test the original query that's failing
        $stmt = $pdo->prepare("
            SELECT s.*, c.first_name, c.last_name 
            FROM schedules s 
            JOIN children c ON s.child_id = c.id 
            WHERE s.day_of_week = ? AND c.status = 'active'
            ORDER BY s.start_time
        ");
        $stmt->execute([$todayDay]);
        $result = $stmt->fetchAll();
        
        echo "<p style='color: green;'>✓ Original query works!</p>";
        echo "<p><strong>Found " . count($result) . " schedules for today</strong></p>";
        
    } catch (PDOException $e) {
        echo "<p style='color: red;'>✗ Original query failed: " . $e->getMessage() . "</p>";
        
        // Try alternative queries
        echo "<h3>Alternative Query Tests</h3>";
        
        // Test 1: Check if schedules table has different column names
        try {
            $stmt = $pdo->prepare("
                SELECT s.*, c.first_name, c.last_name 
                FROM schedules s 
                JOIN children c ON s.children_id = c.id 
                WHERE s.day_of_week = ? AND c.status = 'active'
                ORDER BY s.start_time
            ");
            $stmt->execute([$todayDay]);
            $result = $stmt->fetchAll();
            echo "<p style='color: green;'>✓ Query with 'children_id' works! Found " . count($result) . " schedules</p>";
        } catch (PDOException $e) {
            echo "<p style='color: red;'>✗ Query with 'children_id' failed: " . $e->getMessage() . "</p>";
        }
        
        // Test 2: Check if schedules table has different structure
        try {
            $stmt = $pdo->prepare("
                SELECT s.* 
                FROM schedules s 
                WHERE s.day_of_week = ?
                ORDER BY s.start_time
            ");
            $stmt->execute([$todayDay]);
            $result = $stmt->fetchAll();
            echo "<p style='color: green;'>✓ Simple schedules query works! Found " . count($result) . " schedules</p>";
        } catch (PDOException $e) {
            echo "<p style='color: red;'>✗ Simple schedules query failed: " . $e->getMessage() . "</p>";
        }
    }
    
} catch(PDOException $e) {
    echo "<p style='color: red;'>Database connection failed: " . $e->getMessage() . "</p>";
}

echo "<hr>";
echo "<h2>Next Steps</h2>";
echo "<div style='background: #f8f9fa; padding: 20px; border-radius: 10px;'>";
echo "<h4>🔧 Based on the results above:</h4>";
echo "<ol>";
echo "<li>Check the schedules table structure</li>";
echo "<li>Identify the correct column name for child reference</li>";
echo "<li>Update the staff dashboard query</li>";
echo "<li>Test the fixed query</li>";
echo "</ol>";
echo "</div>";
?> 