<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>Message Sending Debug</h1>";

// Database configuration
$host = 'localhost';
$dbname = 'daycare_db';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<p style='color: green;'>✓ Database connected successfully</p>";
    
    // Check if messages table exists
    $stmt = $pdo->query("SHOW TABLES LIKE 'messages'");
    if ($stmt->rowCount() > 0) {
        echo "<p style='color: green;'>✓ Messages table exists</p>";
        
        // Get table structure
        $stmt = $pdo->query("DESCRIBE messages");
        $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo "<h3>Messages Table Structure:</h3>";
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
        
        // Check current message count
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM messages");
        $count = $stmt->fetch()['count'];
        echo "<p><strong>Current message count: $count</strong></p>";
        
    } else {
        echo "<p style='color: red;'>✗ Messages table does not exist</p>";
        
        // Try to create the table
        echo "<h3>Creating Messages Table:</h3>";
        try {
            $sql = "CREATE TABLE messages (
                id INT AUTO_INCREMENT PRIMARY KEY,
                sender_id INT NOT NULL,
                sender_type ENUM('admin', 'staff', 'parent') NOT NULL,
                recipient_id INT NOT NULL,
                recipient_type ENUM('admin', 'staff', 'parent') NOT NULL,
                subject VARCHAR(200) NOT NULL,
                message TEXT NOT NULL,
                priority ENUM('low', 'normal', 'high') DEFAULT 'normal',
                status ENUM('sent', 'delivered', 'read') DEFAULT 'sent',
                is_read TINYINT(1) DEFAULT 0,
                read_at TIMESTAMP NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_messages_sender (sender_id, sender_type),
                INDEX idx_messages_recipient (recipient_id, recipient_type),
                INDEX idx_messages_read (is_read),
                INDEX idx_messages_created (created_at)
            )";
            
            $pdo->exec($sql);
            echo "<p style='color: green;'>✓ Messages table created successfully</p>";
            
        } catch (PDOException $e) {
            echo "<p style='color: red;'>✗ Error creating table: " . $e->getMessage() . "</p>";
        }
    }
    
    // Test message sending
    echo "<h3>Testing Message Sending:</h3>";
    
    // Check if we have recipients
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM staff WHERE status = 'active'");
    $staff_count = $stmt->fetch()['count'];
    echo "<p>Active staff count: $staff_count</p>";
    
    if ($staff_count > 0) {
        // Get first staff member
        $stmt = $pdo->query("SELECT id FROM staff WHERE status = 'active' LIMIT 1");
        $staff_id = $stmt->fetch()['id'];
        
        try {
            $stmt = $pdo->prepare("INSERT INTO messages (sender_id, sender_type, recipient_id, recipient_type, subject, message, priority, status) VALUES (?, ?, ?, ?, ?, ?, ?, 'sent')");
            $result = $stmt->execute([
                1, // admin_id
                'admin',
                $staff_id,
                'staff',
                'Test Message',
                'This is a test message from admin',
                'normal'
            ]);
            
            if ($result) {
                $new_id = $pdo->lastInsertId();
                echo "<p style='color: green;'>✓ Test message sent successfully! ID: $new_id</p>";
                
                // Verify the insert
                $stmt = $pdo->prepare("SELECT * FROM messages WHERE id = ?");
                $stmt->execute([$new_id]);
                $inserted_message = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($inserted_message) {
                    echo "<p style='color: green;'>✓ Message verified in database:</p>";
                    echo "<ul>";
                    foreach ($inserted_message as $key => $value) {
                        echo "<li><strong>$key:</strong> $value</li>";
                    }
                    echo "</ul>";
                }
                
                // Clean up
                $stmt = $pdo->prepare("DELETE FROM messages WHERE id = ?");
                $stmt->execute([$new_id]);
                echo "<p style='color: blue;'>✓ Test message cleaned up</p>";
                
            } else {
                echo "<p style='color: red;'>✗ Test message sending failed</p>";
            }
        } catch (PDOException $e) {
            echo "<p style='color: red;'>✗ Error sending test message: " . $e->getMessage() . "</p>";
        }
    } else {
        echo "<p style='color: orange;'>No active staff members found for testing</p>";
    }
    
} catch(PDOException $e) {
    echo "<p style='color: red;'>Database connection failed: " . $e->getMessage() . "</p>";
}

echo "<hr>";
echo "<h2>Form Debug Information</h2>";
echo "<p>If you're having issues with message sending, check:</p>";
echo "<ul>";
echo "<li>Form method is POST</li>";
echo "<li>Action field is set to 'send_message'</li>";
echo "<li>All required fields are filled</li>";
echo "<li>Recipient type and ID are selected</li>";
echo "<li>Subject and message are provided</li>";
echo "<li>Database connection is working</li>";
echo "</ul>";
?> 