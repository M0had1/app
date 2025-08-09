<?php
session_start();

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

// Database configuration
$host = 'localhost';
$dbname = 'daycare_db';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

echo "<h2>Enrollment Status Update Test</h2>";

// Test 1: Check if there are any enrollment applications
echo "<h3>Test 1: Check Enrollment Applications</h3>";
try {
    $stmt = $pdo->query("SELECT id, child_first_name, child_last_name, status FROM enrollment_applications LIMIT 5");
    $enrollments = $stmt->fetchAll();
    
    if (empty($enrollments)) {
        echo "<p style='color: red;'>No enrollment applications found in database.</p>";
    } else {
        echo "<p style='color: green;'>Found " . count($enrollments) . " enrollment applications:</p>";
        echo "<ul>";
        foreach ($enrollments as $enrollment) {
            echo "<li>ID: {$enrollment['id']} - {$enrollment['child_first_name']} {$enrollment['child_last_name']} (Status: {$enrollment['status']})</li>";
        }
        echo "</ul>";
    }
} catch(PDOException $e) {
    echo "<p style='color: red;'>Error: " . $e->getMessage() . "</p>";
}

// Test 2: Test the update query
echo "<h3>Test 2: Test Update Query</h3>";
if (!empty($enrollments)) {
    $test_id = $enrollments[0]['id'];
    $current_status = $enrollments[0]['status'];
    $new_status = ($current_status === 'pending') ? 'approved' : 'pending';
    
    echo "<p>Testing update for enrollment ID: {$test_id}</p>";
    echo "<p>Current status: {$current_status}</p>";
    echo "<p>New status: {$new_status}</p>";
    
    try {
        $stmt = $pdo->prepare("UPDATE enrollment_applications SET status = ?, admin_notes = ?, reviewed_by = ?, reviewed_at = NOW() WHERE id = ?");
        $result = $stmt->execute([
            $new_status,
            'Test update from debug script',
            $_SESSION['admin_id'],
            $test_id
        ]);
        
        if ($result) {
            echo "<p style='color: green;'>Update successful! Rows affected: " . $stmt->rowCount() . "</p>";
            
            // Verify the update
            $stmt = $pdo->prepare("SELECT status FROM enrollment_applications WHERE id = ?");
            $stmt->execute([$test_id]);
            $updated = $stmt->fetch();
            echo "<p>Updated status: " . $updated['status'] . "</p>";
            
            // Revert back to original status
            $stmt = $pdo->prepare("UPDATE enrollment_applications SET status = ? WHERE id = ?");
            $stmt->execute([$current_status, $test_id]);
            echo "<p style='color: blue;'>Reverted back to original status: {$current_status}</p>";
        } else {
            echo "<p style='color: red;'>Update failed!</p>";
        }
    } catch(PDOException $e) {
        echo "<p style='color: red;'>Error: " . $e->getMessage() . "</p>";
    }
}

// Test 3: Check admin session
echo "<h3>Test 3: Check Admin Session</h3>";
echo "<p>Admin ID: " . $_SESSION['admin_id'] . "</p>";

// Test 4: Check table structure
echo "<h3>Test 4: Check Table Structure</h3>";
try {
    $stmt = $pdo->query("SHOW COLUMNS FROM enrollment_applications LIKE 'status'");
    $status_column = $stmt->fetch();
    echo "<p>Status column type: " . $status_column['Type'] . "</p>";
    
    $stmt = $pdo->query("SHOW COLUMNS FROM enrollment_applications LIKE 'admin_notes'");
    $notes_column = $stmt->fetch();
    echo "<p>Admin notes column type: " . $notes_column['Type'] . "</p>";
    
    $stmt = $pdo->query("SHOW COLUMNS FROM enrollment_applications LIKE 'reviewed_by'");
    $reviewed_column = $stmt->fetch();
    echo "<p>Reviewed by column type: " . $reviewed_column['Type'] . "</p>";
} catch(PDOException $e) {
    echo "<p style='color: red;'>Error: " . $e->getMessage() . "</p>";
}

echo "<hr>";
echo "<p><a href='enrollments.php'>Back to Enrollments</a></p>";
?> 