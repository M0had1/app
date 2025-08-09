<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>Enrollment Approval Verification</h1>";

// Database configuration
$host = 'localhost';
$dbname = 'daycare_db';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<p style='color: green;'>✓ Database connected successfully</p>";
    
    // Check enrollment applications
    echo "<h2>Enrollment Applications Status</h2>";
    
    $stmt = $pdo->query("SELECT status, COUNT(*) as count FROM enrollment_applications GROUP BY status");
    $enrollment_stats = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr style='background-color: #f0f0f0;'>";
    echo "<th>Status</th><th>Count</th>";
    echo "</tr>";
    
    foreach ($enrollment_stats as $stat) {
        $color = $stat['status'] === 'approved' ? 'green' : ($stat['status'] === 'pending' ? 'orange' : 'red');
        echo "<tr>";
        echo "<td style='color: $color;'>" . ucfirst($stat['status']) . "</td>";
        echo "<td>" . $stat['count'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    // Check children records
    echo "<h2>Children Records Status</h2>";
    
    $stmt = $pdo->query("SELECT status, COUNT(*) as count FROM children GROUP BY status");
    $children_stats = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr style='background-color: #f0f0f0;'>";
    echo "<th>Status</th><th>Count</th>";
    echo "</tr>";
    
    foreach ($children_stats as $stat) {
        $color = $stat['status'] === 'active' ? 'green' : 'red';
        echo "<tr>";
        echo "<td style='color: $color;'>" . ucfirst($stat['status']) . "</td>";
        echo "<td>" . $stat['count'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    // Check for approved enrollments that don't have corresponding children
    echo "<h2>Approval Verification</h2>";
    
    $stmt = $pdo->query("
        SELECT ea.id, ea.child_first_name, ea.child_last_name, ea.parent_email, ea.status
        FROM enrollment_applications ea
        LEFT JOIN children c ON ea.parent_email = c.parent_email 
            AND ea.child_first_name = c.first_name 
            AND ea.child_last_name = c.last_name
        WHERE ea.status = 'approved' AND c.id IS NULL
    ");
    $orphaned_approvals = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if ($orphaned_approvals) {
        echo "<p style='color: red;'>⚠ Found " . count($orphaned_approvals) . " approved enrollments without corresponding children:</p>";
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr style='background-color: #f0f0f0;'>";
        echo "<th>Enrollment ID</th><th>Child Name</th><th>Parent Email</th><th>Status</th>";
        echo "</tr>";
        
        foreach ($orphaned_approvals as $orphaned) {
            echo "<tr>";
            echo "<td>" . $orphaned['id'] . "</td>";
            echo "<td>" . htmlspecialchars($orphaned['child_first_name'] . ' ' . $orphaned['child_last_name']) . "</td>";
            echo "<td>" . htmlspecialchars($orphaned['parent_email']) . "</td>";
            echo "<td>" . htmlspecialchars($orphaned['status']) . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p style='color: green;'>✓ All approved enrollments have corresponding children records</p>";
    }
    
    // Check for children without approved enrollments
    $stmt = $pdo->query("
        SELECT c.id, c.first_name, c.last_name, c.parent_email, c.status
        FROM children c
        LEFT JOIN enrollment_applications ea ON c.parent_email = ea.parent_email 
            AND c.first_name = ea.child_first_name 
            AND c.last_name = ea.child_last_name
        WHERE c.status = 'active' AND (ea.id IS NULL OR ea.status != 'approved')
    ");
    $orphaned_children = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if ($orphaned_children) {
        echo "<p style='color: orange;'>⚠ Found " . count($orphaned_children) . " active children without approved enrollments:</p>";
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr style='background-color: #f0f0f0;'>";
        echo "<th>Child ID</th><th>Child Name</th><th>Parent Email</th><th>Status</th>";
        echo "</tr>";
        
        foreach ($orphaned_children as $orphaned) {
            echo "<tr>";
            echo "<td>" . $orphaned['id'] . "</td>";
            echo "<td>" . htmlspecialchars($orphaned['first_name'] . ' ' . $orphaned['last_name']) . "</td>";
            echo "<td>" . htmlspecialchars($orphaned['parent_email']) . "</td>";
            echo "<td>" . htmlspecialchars($orphaned['status']) . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p style='color: green;'>✓ All active children have corresponding approved enrollments</p>";
    }
    
    // Test parent login with approved enrollments
    echo "<h2>Parent Login Test</h2>";
    
    $stmt = $pdo->query("
        SELECT DISTINCT c.parent_email, c.parent_phone, c.parent_name
        FROM children c
        WHERE c.status = 'active'
        LIMIT 3
    ");
    $test_parents = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if ($test_parents) {
        echo "<p><strong>Test Parent Login Credentials:</strong></p>";
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr style='background-color: #f0f0f0;'>";
        echo "<th>Parent Name</th><th>Email</th><th>Phone</th><th>Test Link</th>";
        echo "</tr>";
        
        foreach ($test_parents as $parent) {
            $test_url = "parent/login.php?test_email=" . urlencode($parent['parent_email']) . "&test_phone=" . urlencode($parent['parent_phone']);
            echo "<tr>";
            echo "<td>" . htmlspecialchars($parent['parent_name']) . "</td>";
            echo "<td>" . htmlspecialchars($parent['parent_email']) . "</td>";
            echo "<td>" . htmlspecialchars($parent['parent_phone']) . "</td>";
            echo "<td><a href='$test_url' target='_blank'>Test Login</a></td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p style='color: orange;'>No active children found for parent login testing.</p>";
    }
    
    // Summary
    echo "<h2>Summary</h2>";
    
    $total_enrollments = array_sum(array_column($enrollment_stats, 'count'));
    $approved_enrollments = array_sum(array_column(array_filter($enrollment_stats, function($s) { return $s['status'] === 'approved'; }), 'count'));
    $active_children = array_sum(array_column(array_filter($children_stats, function($s) { return $s['status'] === 'active'; }), 'count'));
    
    echo "<ul>";
    echo "<li><strong>Total Enrollments:</strong> $total_enrollments</li>";
    echo "<li><strong>Approved Enrollments:</strong> $approved_enrollments</li>";
    echo "<li><strong>Active Children:</strong> $active_children</li>";
    echo "<li><strong>Approval Rate:</strong> " . ($total_enrollments > 0 ? round(($approved_enrollments / $total_enrollments) * 100, 1) : 0) . "%</li>";
    echo "</ul>";
    
    if ($approved_enrollments > 0 && $active_children > 0) {
        echo "<p style='color: green;'>✓ Enrollment approval system appears to be working correctly!</p>";
    } else {
        echo "<p style='color: orange;'>⚠ No approved enrollments or active children found. Please test the approval process.</p>";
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