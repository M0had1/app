<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>Fix Schedules Table</h1>";

// Database configuration
$host = 'localhost';
$dbname = 'daycare_db';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<p style='color: green;'>✓ Database connected successfully</p>";
    
    // Check current schedules table structure
    echo "<h2>Current Schedules Table Structure</h2>";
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
    
    // Check if children_id column exists
    $column_names = array_column($columns, 'Field');
    
    if (!in_array('children_id', $column_names)) {
        echo "<h2>Adding Missing children_id Column</h2>";
        
        try {
            // Add the children_id column
            $pdo->exec("ALTER TABLE schedules ADD COLUMN children_id INT NULL");
            echo "<p style='color: green;'>✓ Added children_id column</p>";
            
            // Add foreign key constraint
            $pdo->exec("ALTER TABLE schedules ADD CONSTRAINT fk_schedules_children FOREIGN KEY (children_id) REFERENCES children(id) ON DELETE SET NULL");
            echo "<p style='color: green;'>✓ Added foreign key constraint</p>";
            
        } catch (PDOException $e) {
            echo "<p style='color: red;'>✗ Error adding column: " . $e->getMessage() . "</p>";
        }
    } else {
        echo "<p style='color: green;'>✓ children_id column already exists</p>";
    }
    
    // Show updated structure
    echo "<h2>Updated Schedules Table Structure</h2>";
    $stmt = $pdo->query("DESCRIBE schedules");
    $updated_columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
    
    foreach ($updated_columns as $column) {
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
    
    // Test the query that was failing
    echo "<h2>Testing Fixed Query</h2>";
    $todayDay = date('l');
    echo "<p><strong>Today's day:</strong> $todayDay</p>";
    
    try {
        $stmt = $pdo->prepare("
            SELECT s.*, c.first_name, c.last_name 
            FROM schedules s 
            LEFT JOIN children c ON s.children_id = c.id 
            WHERE s.day_of_week = ? AND (c.status = 'active' OR c.status IS NULL)
            ORDER BY s.start_time
        ");
        $stmt->execute([$todayDay]);
        $result = $stmt->fetchAll();
        
        echo "<p style='color: green;'>✓ Query works! Found " . count($result) . " schedules for today</p>";
        
    } catch (PDOException $e) {
        echo "<p style='color: red;'>✗ Query still failing: " . $e->getMessage() . "</p>";
        
        // Try a simpler query to see what columns actually exist
        echo "<h3>Trying Simple Query</h3>";
        try {
            $stmt = $pdo->query("SELECT * FROM schedules LIMIT 1");
            $simple_result = $stmt->fetch();
            
            if ($simple_result) {
                echo "<p style='color: green;'>✓ Simple query works. Available columns:</p>";
                echo "<ul>";
                foreach (array_keys($simple_result) as $col) {
                    echo "<li>$col</li>";
                }
                echo "</ul>";
            }
        } catch (PDOException $e2) {
            echo "<p style='color: red;'>✗ Even simple query failed: " . $e2->getMessage() . "</p>";
        }
    }
    
} catch(PDOException $e) {
    echo "<p style='color: red;'>Database connection failed: " . $e->getMessage() . "</p>";
}

echo "<hr>";
echo "<h2>Next Steps</h2>";
echo "<div style='background: #f8f9fa; padding: 20px; border-radius: 10px;'>";
echo "<h4>🔧 After running this fix:</h4>";
echo "<ol>";
echo "<li>Check that children_id column was added</li>";
echo "<li>Test the staff dashboard query</li>";
echo "<li>Go to <a href='staff/dashboard.php' target='_blank'>staff/dashboard.php</a></li>";
echo "<li>Should load without errors</li>";
echo "</ol>";
echo "</div>";
?> 