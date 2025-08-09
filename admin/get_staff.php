<?php
session_start();

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    http_response_code(401);
    exit('Unauthorized');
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
    http_response_code(500);
    exit('Database connection failed');
}

if (isset($_GET['id'])) {
    $stmt = $pdo->prepare("SELECT * FROM staff WHERE id = ?");
    $stmt->execute([$_GET['id']]);
    $staff = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($staff) {
        header('Content-Type: application/json');
        echo json_encode($staff);
    } else {
        http_response_code(404);
        echo json_encode(['error' => 'Staff member not found']);
    }
} else {
    http_response_code(400);
    echo json_encode(['error' => 'Staff ID required']);
}
?> 