<?php
// Database configuration
$host = 'localhost';
$dbname = 'daycare_db';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    // If database doesn't exist, create it
    $pdo = new PDO("mysql:host=$host", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Create database
    $pdo->exec("CREATE DATABASE IF NOT EXISTS daycare_db");
    $pdo->exec("USE daycare_db");
    
    // Create contacts table
    $pdo->exec("CREATE TABLE IF NOT EXISTS contacts (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        email VARCHAR(100) NOT NULL,
        phone VARCHAR(20),
        interest VARCHAR(50),
        message TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'] ?? '';
    $email = $_POST['email'] ?? '';
    $phone = $_POST['phone'] ?? '';
    $interest = $_POST['interest'] ?? '';
    $message = $_POST['message'] ?? '';
    
    // Basic validation
    if (empty($name) || empty($email)) {
        header('Location: index.php?error=missing_fields');
        exit;
    }
    
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        header('Location: index.php?error=invalid_email');
        exit;
    }
    
    // Validate phone number if provided (10 digits only)
    if (!empty($phone)) {
        $phone = preg_replace('/\D/', '', $phone); // Remove non-digits
        if (strlen($phone) !== 10) {
            header('Location: index.php?error=invalid_phone');
            exit;
        }
    }
    
    try {
        // Store phone number with only digits
        $phone_digits = !empty($phone) ? preg_replace('/\D/', '', $phone) : '';
        $stmt = $pdo->prepare("INSERT INTO contacts (name, email, phone, interest, message) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$name, $email, $phone_digits, $interest, $message]);
        
        // Send email notification (optional)
        $to = "info@littlestarsdaycare.com";
        $subject = "New Contact Form Submission";
        $emailMessage = "New inquiry from website:\n\n";
        $emailMessage .= "Name: $name\n";
        $emailMessage .= "Email: $email\n";
        $emailMessage .= "Phone: $phone_digits\n";
        $emailMessage .= "Interest: $interest\n";
        $emailMessage .= "Message: $message\n";
        
        mail($to, $subject, $emailMessage);
        
        header('Location: index.php?success=message_sent');
    } catch(PDOException $e) {
        header('Location: index.php?error=database_error');
    }
} else {
    header('Location: index.php');
}
?> 