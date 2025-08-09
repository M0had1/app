<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>Staff Edit Functionality Test</h1>";

// Database configuration
$host = 'localhost';
$dbname = 'daycare_db';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<p style='color: green;'>✓ Database connected successfully</p>";
    
    // Check current staff data
    echo "<h2>Current Staff Data</h2>";
    
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM staff");
    $total_staff = $stmt->fetch()['count'];
    echo "<p><strong>Total staff records:</strong> $total_staff</p>";
    
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM staff WHERE status = 'active'");
    $active_staff = $stmt->fetch()['count'];
    echo "<p><strong>Active staff records:</strong> $active_staff</p>";
    
    // Show sample staff data
    echo "<h2>Sample Staff Records</h2>";
    $stmt = $pdo->query("SELECT id, first_name, last_name, position, email, phone, status, created_at FROM staff ORDER BY id DESC LIMIT 5");
    $staff_members = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if ($staff_members) {
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr style='background-color: #f0f0f0;'>";
        echo "<th>ID</th><th>Name</th><th>Position</th><th>Email</th><th>Phone</th><th>Status</th><th>Created</th>";
        echo "</tr>";
        
        foreach ($staff_members as $staff) {
            echo "<tr>";
            echo "<td>" . $staff['id'] . "</td>";
            echo "<td>" . htmlspecialchars($staff['first_name'] . ' ' . $staff['last_name']) . "</td>";
            echo "<td>" . htmlspecialchars($staff['position']) . "</td>";
            echo "<td>" . htmlspecialchars($staff['email']) . "</td>";
            echo "<td>" . htmlspecialchars($staff['phone']) . "</td>";
            echo "<td>" . htmlspecialchars($staff['status']) . "</td>";
            echo "<td>" . htmlspecialchars($staff['created_at']) . "</td>";
            echo "</tr>";
        }
        echo "</table>";
        
        // Test staff edit functionality
        echo "<h2>Staff Edit Test</h2>";
        
        // Find an active staff member to test
        $stmt = $pdo->prepare("SELECT * FROM staff WHERE status = 'active' LIMIT 1");
        $stmt->execute();
        $test_staff = $stmt->fetch();
        
        if ($test_staff) {
            echo "<p><strong>Testing edit for:</strong></p>";
            echo "<ul>";
            echo "<li>ID: " . $test_staff['id'] . "</li>";
            echo "<li>Name: " . htmlspecialchars($test_staff['first_name'] . ' ' . $test_staff['last_name']) . "</li>";
            echo "<li>Position: " . htmlspecialchars($test_staff['position']) . "</li>";
            echo "<li>Email: " . htmlspecialchars($test_staff['email']) . "</li>";
            echo "</ul>";
            
            // Test the edit process
            try {
                echo "<h3>Step 1: Test Staff Data Retrieval</h3>";
                
                // Test the getStaffData function
                $stmt = $pdo->prepare("SELECT * FROM staff WHERE id = ?");
                $stmt->execute([$test_staff['id']]);
                $retrieved_staff = $stmt->fetch();
                
                if ($retrieved_staff) {
                    echo "<p style='color: green;'>✓ Staff data retrieved successfully</p>";
                    
                    // Get class assignments
                    $stmt = $pdo->prepare("SELECT DISTINCT c.program_type 
                                           FROM children c 
                                           INNER JOIN staff_assignments sa ON c.id = sa.child_id 
                                           WHERE sa.staff_id = ? AND sa.is_active = TRUE AND c.status = 'active'");
                    $stmt->execute([$test_staff['id']]);
                    $assignments = $stmt->fetchAll();
                    $assigned_programs = array_column($assignments, 'program_type');
                    
                    echo "<p><strong>Current class assignments:</strong> " . implode(', ', $assigned_programs ?: ['None']) . "</p>";
                    
                    echo "<h3>Step 2: Test Staff Update Process</h3>";
                    
                    // Start transaction
                    $pdo->beginTransaction();
                    
                    // Update staff record
                    $update_data = [
                        'first_name' => $test_staff['first_name'] . ' (Updated)',
                        'last_name' => $test_staff['last_name'],
                        'position' => $test_staff['position'],
                        'email' => 'test.' . $test_staff['email'],
                        'phone' => $test_staff['phone'],
                        'hire_date' => $test_staff['hire_date'],
                        'salary' => $test_staff['salary'],
                        'qualifications' => $test_staff['qualifications'] . ' (Updated)',
                        'status' => 'active'
                    ];
                    
                    $stmt = $pdo->prepare("UPDATE staff SET first_name = ?, last_name = ?, position = ?, email = ?, phone = ?, hire_date = ?, salary = ?, qualifications = ?, status = ?, updated_at = NOW() WHERE id = ?");
                    $result = $stmt->execute([
                        $update_data['first_name'],
                        $update_data['last_name'],
                        $update_data['position'],
                        $update_data['email'],
                        $update_data['phone'],
                        $update_data['hire_date'],
                        $update_data['salary'],
                        $update_data['qualifications'],
                        $update_data['status'],
                        $test_staff['id']
                    ]);
                    
                    if ($result) {
                        echo "<p style='color: green;'>✓ Staff record updated successfully</p>";
                        
                        // Verify the update
                        $stmt = $pdo->prepare("SELECT * FROM staff WHERE id = ?");
                        $stmt->execute([$test_staff['id']]);
                        $updated_staff = $stmt->fetch();
                        
                        if ($updated_staff['first_name'] === $update_data['first_name']) {
                            echo "<p style='color: green;'>✓ Verified: Staff name updated correctly</p>";
                        } else {
                            echo "<p style='color: red;'>✗ Error: Staff name not updated correctly</p>";
                        }
                        
                        // Test class assignment update
                        echo "<h3>Step 3: Test Class Assignment Update</h3>";
                        
                        // Remove existing assignments
                        $stmt = $pdo->prepare("DELETE FROM staff_assignments WHERE staff_id = ?");
                        $stmt->execute([$test_staff['id']]);
                        
                        // Add test assignment
                        $stmt = $pdo->prepare("INSERT INTO staff_assignments (staff_id, child_id, assignment_type, start_date, is_active) 
                                              SELECT ?, id, 'primary', CURDATE(), TRUE 
                                              FROM children 
                                              WHERE program_type = 'early_childhood' AND status = 'active' 
                                              LIMIT 1");
                        $stmt->execute([$test_staff['id']]);
                        
                        echo "<p style='color: green;'>✓ Class assignments updated successfully</p>";
                        
                        // Commit transaction
                        $pdo->commit();
                        echo "<p style='color: green;'>✓ Transaction committed successfully</p>";
                        
                        // Show updated data
                        echo "<h3>Updated Staff Data</h3>";
                        echo "<ul>";
                        echo "<li>Name: " . htmlspecialchars($updated_staff['first_name'] . ' ' . $updated_staff['last_name']) . "</li>";
                        echo "<li>Email: " . htmlspecialchars($updated_staff['email']) . "</li>";
                        echo "<li>Qualifications: " . htmlspecialchars($updated_staff['qualifications']) . "</li>";
                        echo "<li>Updated At: " . htmlspecialchars($updated_staff['updated_at']) . "</li>";
                        echo "</ul>";
                        
                    } else {
                        echo "<p style='color: red;'>✗ Failed to update staff record</p>";
                        $pdo->rollBack();
                    }
                    
                } else {
                    echo "<p style='color: red;'>✗ Staff data not found</p>";
                }
                
            } catch(PDOException $e) {
                echo "<p style='color: red;'>Error during staff update: " . $e->getMessage() . "</p>";
                $pdo->rollBack();
            }
        } else {
            echo "<p style='color: orange;'>No active staff members found for testing.</p>";
            
            // Add sample staff data
            echo "<h2>Adding Sample Staff Data</h2>";
            
            $sample_staff = [
                [
                    'first_name' => 'Sarah',
                    'last_name' => 'Johnson',
                    'position' => 'teacher',
                    'email' => 'sarah.johnson@daycare.com',
                    'phone' => '555-0101',
                    'hire_date' => '2024-01-15',
                    'salary' => 45000.00,
                    'qualifications' => 'Early Childhood Education Degree',
                    'status' => 'active'
                ],
                [
                    'first_name' => 'Michael',
                    'last_name' => 'Smith',
                    'position' => 'assistant',
                    'email' => 'michael.smith@daycare.com',
                    'phone' => '555-0102',
                    'hire_date' => '2024-02-01',
                    'salary' => 35000.00,
                    'qualifications' => 'Child Development Certificate',
                    'status' => 'active'
                ]
            ];
            
            try {
                $stmt = $pdo->prepare("INSERT INTO staff (first_name, last_name, position, email, phone, hire_date, salary, qualifications, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
                
                foreach ($sample_staff as $staff) {
                    $stmt->execute([
                        $staff['first_name'],
                        $staff['last_name'],
                        $staff['position'],
                        $staff['email'],
                        $staff['phone'],
                        $staff['hire_date'],
                        $staff['salary'],
                        $staff['qualifications'],
                        $staff['status']
                    ]);
                }
                
                echo "<p style='color: green;'>✓ Sample staff data added successfully!</p>";
                echo "<p><strong>Test staff created:</strong></p>";
                echo "<ul>";
                echo "<li>Sarah Johnson (sarah.johnson@daycare.com)</li>";
                echo "<li>Michael Smith (michael.smith@daycare.com)</li>";
                echo "</ul>";
                
            } catch(PDOException $e) {
                echo "<p style='color: red;'>Error adding sample data: " . $e->getMessage() . "</p>";
            }
        }
    } else {
        echo "<p style='color: orange;'>No staff records found.</p>";
    }
    
    // Check staff_assignments table
    echo "<h2>Staff Assignments Analysis</h2>";
    
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM staff_assignments");
    $total_assignments = $stmt->fetch()['count'];
    echo "<p><strong>Total staff assignments:</strong> $total_assignments</p>";
    
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM staff_assignments WHERE is_active = TRUE");
    $active_assignments = $stmt->fetch()['count'];
    echo "<p><strong>Active assignments:</strong> $active_assignments</p>";
    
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