<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>Enrollment Approval System Test</h1>";

// Database configuration
$host = 'localhost';
$dbname = 'daycare_db';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<p style='color: green;'>✓ Database connected successfully</p>";
    
    // Check enrollment_applications table
    echo "<h2>Enrollment Applications Analysis</h2>";
    
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM enrollment_applications");
    $total_enrollments = $stmt->fetch()['count'];
    echo "<p><strong>Total enrollment applications:</strong> $total_enrollments</p>";
    
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM enrollment_applications WHERE status = 'pending'");
    $pending_enrollments = $stmt->fetch()['count'];
    echo "<p><strong>Pending enrollments:</strong> $pending_enrollments</p>";
    
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM enrollment_applications WHERE status = 'approved'");
    $approved_enrollments = $stmt->fetch()['count'];
    echo "<p><strong>Approved enrollments:</strong> $approved_enrollments</p>";
    
    // Show sample enrollment data
    echo "<h2>Sample Enrollment Applications</h2>";
    $stmt = $pdo->query("SELECT id, child_first_name, child_last_name, parent_email, parent_phone, status, created_at FROM enrollment_applications ORDER BY id DESC LIMIT 5");
    $enrollments = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if ($enrollments) {
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr style='background-color: #f0f0f0;'>";
        echo "<th>ID</th><th>Child Name</th><th>Parent Email</th><th>Parent Phone</th><th>Status</th><th>Created</th>";
        echo "</tr>";
        
        foreach ($enrollments as $enrollment) {
            echo "<tr>";
            echo "<td>" . $enrollment['id'] . "</td>";
            echo "<td>" . htmlspecialchars($enrollment['child_first_name'] . ' ' . $enrollment['child_last_name']) . "</td>";
            echo "<td>" . htmlspecialchars($enrollment['parent_email'] ?? 'NULL') . "</td>";
            echo "<td>" . htmlspecialchars($enrollment['parent_phone'] ?? 'NULL') . "</td>";
            echo "<td>" . htmlspecialchars($enrollment['status']) . "</td>";
            echo "<td>" . htmlspecialchars($enrollment['created_at']) . "</td>";
            echo "</tr>";
        }
        echo "</table>";
        
        // Test approval process
        echo "<h2>Test Approval Process</h2>";
        
        // Find a pending enrollment
        $stmt = $pdo->prepare("SELECT * FROM enrollment_applications WHERE status = 'pending' LIMIT 1");
        $stmt->execute();
        $test_enrollment = $stmt->fetch();
        
        if ($test_enrollment) {
            echo "<p><strong>Testing approval for:</strong></p>";
            echo "<ul>";
            echo "<li>ID: " . $test_enrollment['id'] . "</li>";
            echo "<li>Child: " . htmlspecialchars($test_enrollment['child_first_name'] . ' ' . $test_enrollment['child_last_name']) . "</li>";
            echo "<li>Parent Email: " . htmlspecialchars($test_enrollment['parent_email']) . "</li>";
            echo "<li>Parent Phone: " . htmlspecialchars($test_enrollment['parent_phone']) . "</li>";
            echo "</ul>";
            
            // Test the approval process
            try {
                // Step 1: Update enrollment status
                $stmt = $pdo->prepare("UPDATE enrollment_applications SET status = ?, admin_notes = ?, reviewed_by = ?, reviewed_at = NOW() WHERE id = ?");
                $result = $stmt->execute(['approved', 'Test approval', 1, $test_enrollment['id']]);
                
                if ($result) {
                    echo "<p style='color: green;'>✓ Enrollment status updated successfully</p>";
                    
                    // Step 2: Check if child already exists
                    $stmt = $pdo->prepare("SELECT id FROM children WHERE parent_email = ? AND first_name = ? AND last_name = ?");
                    $stmt->execute([$test_enrollment['parent_email'], $test_enrollment['child_first_name'], $test_enrollment['child_last_name']]);
                    $existingChild = $stmt->fetch();
                    
                    if (!$existingChild) {
                        echo "<p style='color: blue;'>→ Creating child record...</p>";
                        
                        // Step 3: Create child record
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
                        } else {
                            echo "<p style='color: red;'>✗ Failed to create child record</p>";
                        }
                    } else {
                        echo "<p style='color: orange;'>→ Child already exists (ID: " . $existingChild['id'] . ")</p>";
                    }
                } else {
                    echo "<p style='color: red;'>✗ Failed to update enrollment status</p>";
                }
                
            } catch(PDOException $e) {
                echo "<p style='color: red;'>Error during approval process: " . $e->getMessage() . "</p>";
            }
        } else {
            echo "<p style='color: orange;'>No pending enrollments found for testing.</p>";
            
            // Add sample enrollment data
            echo "<h2>Adding Sample Enrollment Data</h2>";
            
            $sample_enrollments = [
                [
                    'child_first_name' => 'Emma',
                    'child_last_name' => 'Johnson',
                    'date_of_birth' => '2019-03-15',
                    'gender' => 'female',
                    'allergies' => 'None',
                    'medical_conditions' => 'None',
                    'parent_name' => 'Sarah Johnson',
                    'parent_phone' => '555-0101',
                    'parent_email' => 'emma.parent@example.com',
                    'parent_id_number' => 'ID123456',
                    'parent_occupation' => 'Teacher',
                    'emergency_contact' => '555-0102',
                    'emergency_contact_name' => 'John Johnson',
                    'address' => '123 Main St, City',
                    'enrollment_date' => '2024-01-15',
                    'program_type' => 'early_childhood',
                    'schedule_type' => 'full_time',
                    'payment_method' => 'cash',
                    'payment_phone' => '555-0101',
                    'payment_amount' => 1000.00,
                    'payment_confirmed' => 1,
                    'terms_accepted' => 1,
                    'status' => 'pending'
                ],
                [
                    'child_first_name' => 'Liam',
                    'child_last_name' => 'Smith',
                    'date_of_birth' => '2020-07-22',
                    'gender' => 'male',
                    'allergies' => 'Peanuts',
                    'medical_conditions' => 'None',
                    'parent_name' => 'Michael Smith',
                    'parent_phone' => '555-0103',
                    'parent_email' => 'liam.parent@example.com',
                    'parent_id_number' => 'ID789012',
                    'parent_occupation' => 'Engineer',
                    'emergency_contact' => '555-0104',
                    'emergency_contact_name' => 'Lisa Smith',
                    'address' => '456 Oak Ave, Town',
                    'enrollment_date' => '2024-01-20',
                    'program_type' => 'early_childhood',
                    'schedule_type' => 'full_time',
                    'payment_method' => 'cash',
                    'payment_phone' => '555-0103',
                    'payment_amount' => 1000.00,
                    'payment_confirmed' => 1,
                    'terms_accepted' => 1,
                    'status' => 'pending'
                ]
            ];
            
            try {
                $stmt = $pdo->prepare("INSERT INTO enrollment_applications (child_first_name, child_last_name, date_of_birth, gender, allergies, medical_conditions, parent_name, parent_phone, parent_email, parent_id_number, parent_occupation, emergency_contact, emergency_contact_name, address, enrollment_date, program_type, schedule_type, payment_method, payment_phone, payment_amount, payment_confirmed, terms_accepted, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                
                foreach ($sample_enrollments as $enrollment) {
                    $stmt->execute([
                        $enrollment['child_first_name'],
                        $enrollment['child_last_name'],
                        $enrollment['date_of_birth'],
                        $enrollment['gender'],
                        $enrollment['allergies'],
                        $enrollment['medical_conditions'],
                        $enrollment['parent_name'],
                        $enrollment['parent_phone'],
                        $enrollment['parent_email'],
                        $enrollment['parent_id_number'],
                        $enrollment['parent_occupation'],
                        $enrollment['emergency_contact'],
                        $enrollment['emergency_contact_name'],
                        $enrollment['address'],
                        $enrollment['enrollment_date'],
                        $enrollment['program_type'],
                        $enrollment['schedule_type'],
                        $enrollment['payment_method'],
                        $enrollment['payment_phone'],
                        $enrollment['payment_amount'],
                        $enrollment['payment_confirmed'],
                        $enrollment['terms_accepted'],
                        $enrollment['status']
                    ]);
                }
                
                echo "<p style='color: green;'>✓ Sample enrollment data added successfully!</p>";
                echo "<p><strong>Test enrollments created:</strong></p>";
                echo "<ul>";
                echo "<li>Emma Johnson (emma.parent@example.com)</li>";
                echo "<li>Liam Smith (liam.parent@example.com)</li>";
                echo "</ul>";
                
            } catch(PDOException $e) {
                echo "<p style='color: red;'>Error adding sample data: " . $e->getMessage() . "</p>";
            }
        }
    } else {
        echo "<p style='color: orange;'>No enrollment applications found.</p>";
    }
    
    // Check children table
    echo "<h2>Children Table Analysis</h2>";
    
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM children");
    $total_children = $stmt->fetch()['count'];
    echo "<p><strong>Total children records:</strong> $total_children</p>";
    
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM children WHERE status = 'active'");
    $active_children = $stmt->fetch()['count'];
    echo "<p><strong>Active children records:</strong> $active_children</p>";
    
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