<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>Fix Staff Dashboard</h1>";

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
    
    // Check if we need to add missing columns
    $column_names = array_column($columns, 'Field');
    
    if (!in_array('children_id', $column_names)) {
        echo "<h2>Adding Missing Column</h2>";
        echo "<p style='color: orange;'>Column 'children_id' not found. Adding it...</p>";
        
        try {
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
    
    // Check if we need to add sample schedule data
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM schedules");
    $schedule_count = $stmt->fetch()['count'];
    echo "<p><strong>Current schedules count:</strong> $schedule_count</p>";
    
    if ($schedule_count == 0) {
        echo "<h2>Adding Sample Schedule Data</h2>";
        
        // Get some active children
        $stmt = $pdo->query("SELECT id FROM children WHERE status = 'active' LIMIT 3");
        $children = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        if ($children) {
            $sample_schedules = [
                [
                    'day_of_week' => 'Monday',
                    'start_time' => '09:00:00',
                    'end_time' => '10:00:00',
                    'activity_type' => 'Circle Time',
                    'children_id' => $children[0] ?? null,
                    'staff_id' => 1,
                    'location' => 'Main Room',
                    'notes' => 'Morning circle time with songs and stories'
                ],
                [
                    'day_of_week' => 'Monday',
                    'start_time' => '10:30:00',
                    'end_time' => '11:30:00',
                    'activity_type' => 'Art Project',
                    'children_id' => $children[1] ?? null,
                    'staff_id' => 1,
                    'location' => 'Art Room',
                    'notes' => 'Creative art project'
                ],
                [
                    'day_of_week' => 'Tuesday',
                    'start_time' => '09:00:00',
                    'end_time' => '10:00:00',
                    'activity_type' => 'Outdoor Play',
                    'children_id' => $children[2] ?? null,
                    'staff_id' => 1,
                    'location' => 'Playground',
                    'notes' => 'Outdoor activities and games'
                ]
            ];
            
            foreach ($sample_schedules as $schedule) {
                try {
                    $stmt = $pdo->prepare("INSERT INTO schedules (day_of_week, start_time, end_time, activity_type, children_id, staff_id, location, notes, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())");
                    $result = $stmt->execute([
                        $schedule['day_of_week'],
                        $schedule['start_time'],
                        $schedule['end_time'],
                        $schedule['activity_type'],
                        $schedule['children_id'],
                        $schedule['staff_id'],
                        $schedule['location'],
                        $schedule['notes']
                    ]);
                    
                    if ($result) {
                        $id = $pdo->lastInsertId();
                        echo "<p style='color: green;'>✓ Added schedule: {$schedule['activity_type']} (ID: $id)</p>";
                    }
                } catch (PDOException $e) {
                    echo "<p style='color: red;'>✗ Error adding schedule: " . $e->getMessage() . "</p>";
                }
            }
        } else {
            echo "<p style='color: orange;'>No active children found to assign schedules to</p>";
        }
    }
    
    // Test the fixed query
    echo "<h2>Testing Fixed Dashboard Query</h2>";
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
        
        echo "<p style='color: green;'>✓ Fixed query works! Found " . count($result) . " schedules for today</p>";
        
        if ($result) {
            echo "<h3>Today's Schedules:</h3>";
            echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
            echo "<tr style='background-color: #f0f0f0;'>";
            echo "<th>Time</th><th>Activity</th><th>Child</th><th>Location</th><th>Notes</th>";
            echo "</tr>";
            
            foreach ($result as $schedule) {
                echo "<tr>";
                echo "<td>" . date('H:i', strtotime($schedule['start_time'])) . " - " . date('H:i', strtotime($schedule['end_time'])) . "</td>";
                echo "<td>" . htmlspecialchars($schedule['activity_type']) . "</td>";
                echo "<td>" . htmlspecialchars($schedule['first_name'] . ' ' . $schedule['last_name']) . "</td>";
                echo "<td>" . htmlspecialchars($schedule['location']) . "</td>";
                echo "<td>" . htmlspecialchars($schedule['notes']) . "</td>";
                echo "</tr>";
            }
            echo "</table>";
        }
        
    } catch (PDOException $e) {
        echo "<p style='color: red;'>✗ Fixed query failed: " . $e->getMessage() . "</p>";
    }
    
} catch(PDOException $e) {
    echo "<p style='color: red;'>Database connection failed: " . $e->getMessage() . "</p>";
}

echo "<hr>";
echo "<h2>Next Steps</h2>";
echo "<div style='background: #f8f9fa; padding: 20px; border-radius: 10px;'>";
echo "<h4>🔧 Dashboard Fix Complete:</h4>";
echo "<ol>";
echo "<li>Fixed schedules table structure</li>";
echo "<li>Added sample schedule data</li>";
echo "<li>Tested the fixed query</li>";
echo "<li>Staff dashboard should now work</li>";
echo "</ol>";
echo "<p><a href='staff/dashboard.php' class='btn btn-primary'>Test Staff Dashboard</a></p>";
echo "</div>";
?> 