<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>Enrollment Database Update Test</h1>";

// Database configuration
$host = 'localhost';
$dbname = 'daycare_db';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<p style='color: green;'>✓ Database connected successfully</p>";
    
    // Check current state
    echo "<h2>Current Database State</h2>";
    
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM enrollment_applications WHERE status = 'pending'");
    $pending_count = $stmt->fetch()['count'];
    echo "<p><strong>Pending enrollments:</strong> $pending_count</p>";
    
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM enrollment_applications WHERE status = 'approved'");
    $approved_count = $stmt->fetch()['count'];
    echo "<p><strong>Approved enrollments:</strong> $approved_count</p>";
    
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM children WHERE status = 'active'");
    $active_children = $stmt->fetch()['count'];
    echo "<p><strong>Active children:</strong> $active_children</p>";
    
    // Find a pending enrollment to test
    $stmt = $pdo->prepare("SELECT * FROM enrollment_applications WHERE status = 'pending' LIMIT 1");
    $stmt->execute();
    $test_enrollment = $stmt->fetch();
    
    if ($test_enrollment) {
        echo "<h2>Testing Database Update Process</h2>";
        echo "<p><strong>Test Enrollment:</strong></p>";
        echo "<ul>";
        echo "<li>ID: " . $test_enrollment['id'] . "</li>";
        echo "<li>Child: " . htmlspecialchars($test_enrollment['child_first_name'] . ' ' . $test_enrollment['child_last_name']) . "</li>";
        echo "<li>Parent: " . htmlspecialchars($test_enrollment['parent_name']) . "</li>";
        echo "<li>Email: " . htmlspecialchars($test_enrollment['parent_email']) . "</li>";
        echo "<li>Status: " . htmlspecialchars($test_enrollment['status']) . "</li>";
        echo "</ul>";
        
        // Test the approval process
        try {
            echo "<h3>Step 1: Update Enrollment Status</h3>";
            
            // Start transaction
            $pdo->beginTransaction();
            
            // Update enrollment status
            $stmt = $pdo->prepare("UPDATE enrollment_applications SET status = ?, admin_notes = ?, reviewed_by = ?, reviewed_at = NOW() WHERE id = ?");
            $result = $stmt->execute(['approved', 'Test approval via database test', 1, $test_enrollment['id']]);
            
            if ($result) {
                echo "<p style='color: green;'>✓ Enrollment status updated to 'approved'</p>";
                
                // Verify the update
                $stmt = $pdo->prepare("SELECT status FROM enrollment_applications WHERE id = ?");
                $stmt->execute([$test_enrollment['id']]);
                $updated_enrollment = $stmt->fetch();
                
                if ($updated_enrollment['status'] === 'approved') {
                    echo "<p style='color: green;'>✓ Verified: Enrollment status is now 'approved'</p>";
                } else {
                    echo "<p style='color: red;'>✗ Error: Enrollment status not updated correctly</p>";
                }
                
                echo "<h3>Step 2: Create Child Record</h3>";
                
                // Check if child already exists
                $stmt = $pdo->prepare("SELECT id FROM children WHERE parent_email = ? AND first_name = ? AND last_name = ?");
                $stmt->execute([$test_enrollment['parent_email'], $test_enrollment['child_first_name'], $test_enrollment['child_last_name']]);
                $existingChild = $stmt->fetch();
                
                if (!$existingChild) {
                    echo "<p style='color: blue;'>→ Creating child record...</p>";
                    
                    // Create child record
                    $stmt = $pdo->prepare("INSERT INTO children (first_name, last_name, date_of_birth, gender, allergies, medical_conditions, parent_name, parent_phone, parent_email, emergency_contact, emergency_contact_name, address, enrollment_date, program_type, schedule_type, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                    $result = $stmt->execute([
                        $test_enrollment['child_first_name'],
                        $test_enrollment['child_last_name'],
                        $test_enrollment['date_of_birth'],
                        $test_enrollment['gender'],
                        $test_enrollment['allergies'] ?? null,
                        $test_enrollment['medical_conditions'] ?? null,
                        $test_enrollment['parent_name'],
                        $test_enrollment['parent_phone'],
                        $test_enrollment['parent_email'],
                        $test_enrollment['emergency_contact'] ?? $test_enrollment['parent_phone'],
                        $test_enrollment['emergency_contact_name'] ?? null,
                        $test_enrollment['address'],
                        $test_enrollment['enrollment_date'],
                        $test_enrollment['program_type'],
                        $test_enrollment['schedule_type'],
                        'active'
                    ]);
                    
                    if ($result) {
                        echo "<p style='color: green;'>✓ Child record created successfully</p>";
                        
                        // Verify child record
                        $stmt = $pdo->prepare("SELECT * FROM children WHERE parent_email = ? AND first_name = ? AND last_name = ? AND status = 'active'");
                        $stmt->execute([$test_enrollment['parent_email'], $test_enrollment['child_first_name'], $test_enrollment['child_last_name']]);
                        $new_child = $stmt->fetch();
                        
                        if ($new_child) {
                            echo "<p style='color: green;'>✓ Verified: Child record exists and is active</p>";
                            echo "<ul>";
                            echo "<li>Child ID: " . $new_child['id'] . "</li>";
                            echo "<li>Status: " . $new_child['status'] . "</li>";
                            echo "<li>Program: " . $new_child['program_type'] . "</li>";
                            echo "</ul>";
                        } else {
                            echo "<p style='color: red;'>✗ Error: Child record not found after creation</p>";
                        }
                    } else {
                        echo "<p style='color: red;'>✗ Failed to create child record</p>";
                    }
                } else {
                    echo "<p style='color: orange;'>→ Child already exists (ID: " . $existingChild['id'] . ")</p>";
                }
                
                // Commit transaction
                $pdo->commit();
                echo "<p style='color: green;'>✓ Transaction committed successfully</p>";
                
            } else {
                echo "<p style='color: red;'>✗ Failed to update enrollment status</p>";
                $pdo->rollBack();
            }
            
        } catch(PDOException $e) {
            echo "<p style='color: red;'>Error during approval process: " . $e->getMessage() . "</p>";
            $pdo->rollBack();
        }
        
        // Show final state
        echo "<h2>Final Database State</h2>";
        
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM enrollment_applications WHERE status = 'pending'");
        $final_pending = $stmt->fetch()['count'];
        echo "<p><strong>Pending enrollments:</strong> $final_pending</p>";
        
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM enrollment_applications WHERE status = 'approved'");
        $final_approved = $stmt->fetch()['count'];
        echo "<p><strong>Approved enrollments:</strong> $final_approved</p>";
        
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM children WHERE status = 'active'");
        $final_children = $stmt->fetch()['count'];
        echo "<p><strong>Active children:</strong> $final_children</p>";
        
        // Show recent children
        echo "<h3>Recent Children Records</h3>";
        $stmt = $pdo->query("SELECT id, first_name, last_name, parent_email, status, created_at FROM children ORDER BY id DESC LIMIT 5");
        $recent_children = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        if ($recent_children) {
            echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
            echo "<tr style='background-color: #f0f0f0;'>";
            echo "<th>ID</th><th>Child Name</th><th>Parent Email</th><th>Status</th><th>Created</th>";
            echo "</tr>";
            
            foreach ($recent_children as $child) {
                echo "<tr>";
                echo "<td>" . $child['id'] . "</td>";
                echo "<td>" . htmlspecialchars($child['first_name'] . ' ' . $child['last_name']) . "</td>";
                echo "<td>" . htmlspecialchars($child['parent_email']) . "</td>";
                echo "<td>" . htmlspecialchars($child['status']) . "</td>";
                echo "<td>" . htmlspecialchars($child['created_at']) . "</td>";
                echo "</tr>";
            }
            echo "</table>";
        }
        
    } else {
        echo "<p style='color: orange;'>No pending enrollments found for testing.</p>";
        echo "<p>Please add some test enrollment data first.</p>";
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