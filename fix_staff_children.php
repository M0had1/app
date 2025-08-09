<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>Fix Staff Children Page</h1>";

// Database configuration
$host = 'localhost';
$dbname = 'daycare_db';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<p style='color: green;'>✓ Database connected successfully</p>";
    
    // Check staff_assignments table structure
    echo "<h2>Staff Assignments Table Structure</h2>";
    $stmt = $pdo->query("DESCRIBE staff_assignments");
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
    
    // Check if we need to add missing columns
    $column_names = array_column($columns, 'Field');
    
    if (!in_array('child_id', $column_names)) {
        echo "<h2>Adding Missing Column</h2>";
        echo "<p style='color: orange;'>Column 'child_id' not found. Adding it...</p>";
        
        try {
            $pdo->exec("ALTER TABLE staff_assignments ADD COLUMN child_id INT NULL");
            echo "<p style='color: green;'>✓ Added child_id column</p>";
            
            // Add foreign key constraint
            $pdo->exec("ALTER TABLE staff_assignments ADD CONSTRAINT fk_staff_assignments_children FOREIGN KEY (child_id) REFERENCES children(id) ON DELETE CASCADE");
            echo "<p style='color: green;'>✓ Added foreign key constraint</p>";
            
        } catch (PDOException $e) {
            echo "<p style='color: red;'>✗ Error adding column: " . $e->getMessage() . "</p>";
        }
    } else {
        echo "<p style='color: green;'>✓ child_id column already exists</p>";
    }
    
    if (!in_array('staff_id', $column_names)) {
        echo "<h2>Adding Missing Column</h2>";
        echo "<p style='color: orange;'>Column 'staff_id' not found. Adding it...</p>";
        
        try {
            $pdo->exec("ALTER TABLE staff_assignments ADD COLUMN staff_id INT NULL");
            echo "<p style='color: green;'>✓ Added staff_id column</p>";
            
            // Add foreign key constraint
            $pdo->exec("ALTER TABLE staff_assignments ADD CONSTRAINT fk_staff_assignments_staff FOREIGN KEY (staff_id) REFERENCES staff(id) ON DELETE CASCADE");
            echo "<p style='color: green;'>✓ Added foreign key constraint</p>";
            
        } catch (PDOException $e) {
            echo "<p style='color: red;'>✗ Error adding column: " . $e->getMessage() . "</p>";
        }
    } else {
        echo "<p style='color: green;'>✓ staff_id column already exists</p>";
    }
    
    // Check if we need to add sample assignment data
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM staff_assignments");
    $assignment_count = $stmt->fetch()['count'];
    echo "<p><strong>Current staff assignments count:</strong> $assignment_count</p>";
    
    if ($assignment_count == 0) {
        echo "<h2>Adding Sample Assignment Data</h2>";
        
        // Get some active staff and children
        $stmt = $pdo->query("SELECT id FROM staff WHERE status = 'active' LIMIT 1");
        $staff = $stmt->fetch();
        
        $stmt = $pdo->query("SELECT id FROM children WHERE status = 'active' LIMIT 3");
        $children = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        if ($staff && $children) {
            foreach ($children as $child_id) {
                try {
                    $stmt = $pdo->prepare("INSERT INTO staff_assignments (staff_id, child_id, assigned_date, created_at) VALUES (?, ?, CURDATE(), NOW())");
                    $result = $stmt->execute([$staff['id'], $child_id]);
                    
                    if ($result) {
                        $id = $pdo->lastInsertId();
                        echo "<p style='color: green;'>✓ Added assignment: Staff ID {$staff['id']} -> Child ID $child_id (ID: $id)</p>";
                    }
                } catch (PDOException $e) {
                    echo "<p style='color: red;'>✗ Error adding assignment: " . $e->getMessage() . "</p>";
                }
            }
        } else {
            echo "<p style='color: orange;'>No active staff or children found for assignments</p>";
        }
    }
    
    // Test the staff children query
    echo "<h2>Testing Staff Children Query</h2>";
    
    // Get first active staff member for testing
    $stmt = $pdo->query("SELECT id FROM staff WHERE status = 'active' LIMIT 1");
    $test_staff = $stmt->fetch();
    
    if ($test_staff) {
        $staff_id = $test_staff['id'];
        echo "<p><strong>Testing with staff ID:</strong> $staff_id</p>";
        
        try {
            $stmt = $pdo->prepare("
                SELECT c.* 
                FROM children c 
                INNER JOIN staff_assignments sa ON c.id = sa.child_id 
                WHERE sa.staff_id = ? AND c.status = 'active'
                ORDER BY c.first_name, c.last_name
            ");
            $stmt->execute([$staff_id]);
            $result = $stmt->fetchAll();
            
            echo "<p style='color: green;'>✓ Staff children query works! Found " . count($result) . " assigned children</p>";
            
            if ($result) {
                echo "<h3>Assigned Children:</h3>";
                echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
                echo "<tr style='background-color: #f0f0f0;'>";
                echo "<th>ID</th><th>Name</th><th>Age</th><th>Status</th>";
                echo "</tr>";
                
                foreach ($result as $child) {
                    echo "<tr>";
                    echo "<td>" . $child['id'] . "</td>";
                    echo "<td>" . htmlspecialchars($child['first_name'] . ' ' . $child['last_name']) . "</td>";
                    echo "<td>" . $child['age'] . "</td>";
                    echo "<td>" . htmlspecialchars($child['status']) . "</td>";
                    echo "</tr>";
                }
                echo "</table>";
            }
            
        } catch (PDOException $e) {
            echo "<p style='color: red;'>✗ Staff children query failed: " . $e->getMessage() . "</p>";
        }
    } else {
        echo "<p style='color: orange;'>No active staff members found for testing</p>";
    }
    
} catch(PDOException $e) {
    echo "<p style='color: red;'>Database connection failed: " . $e->getMessage() . "</p>";
}

echo "<hr>";
echo "<h2>Next Steps</h2>";
echo "<div style='background: #f8f9fa; padding: 20px; border-radius: 10px;'>";
echo "<h4>🔧 After running this fix:</h4>";
echo "<ol>";
echo "<li>Check that staff_assignments table structure is correct</li>";
echo "<li>Verify that sample assignment data was added</li>";
echo "<li>Test the staff children query</li>";
echo "<li>Go to <a href='staff/children.php' target='_blank'>staff/children.php</a></li>";
echo "<li>Should load without errors</li>";
echo "</ol>";
echo "</div>";
?> 