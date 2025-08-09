<?php
session_start();

// Check if parent is logged in
if (!isset($_SESSION['parent_email'])) {
    header('Location: parent/login.php');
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

$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Validate input
        $child_id = $_POST['child_id'] ?? '';
        $amount = $_POST['amount'] ?? '';
        $payment_method = $_POST['payment_method'] ?? '';
        $description = $_POST['description'] ?? '';
        
        if (empty($child_id) || empty($amount) || empty($payment_method) || empty($description)) {
            throw new Exception('All fields are required');
        }
        
        // Verify child belongs to parent
        $stmt = $pdo->prepare("SELECT id FROM children WHERE id = ? AND parent_email = ? AND status = 'active'");
        $stmt->execute([$child_id, $_SESSION['parent_email']]);
        if (!$stmt->fetch()) {
            throw new Exception('Invalid child selected');
        }
        
        // Generate transaction reference
        $transaction_reference = strtoupper($payment_method) . '-' . date('Y-m-d') . '-' . rand(1000, 9999);
        
        // Insert payment record
        $stmt = $pdo->prepare("INSERT INTO payments (child_id, parent_email, amount, currency, description, payment_method, status, transaction_reference, payment_date, due_date) VALUES (?, ?, ?, 'KSH', ?, ?, 'completed', ?, CURDATE(), CURDATE())");
        $stmt->execute([
            $child_id,
            $_SESSION['parent_email'],
            $amount,
            $description,
            $payment_method,
            $transaction_reference
        ]);
        
        $message = "Payment of KSh " . number_format($amount, 0) . " processed successfully! Transaction Reference: " . $transaction_reference;
        $message_type = 'success';
        
    } catch(Exception $e) {
        $message = 'Error: ' . $e->getMessage();
        $message_type = 'danger';
    }
}

// Redirect back to payments page with message
$redirect_url = 'parent/payments.php';
if (isset($_POST['child_id'])) {
    $redirect_url .= '?child=' . $_POST['child_id'];
}
if ($message) {
    $redirect_url .= (strpos($redirect_url, '?') !== false ? '&' : '?') . 'message=' . urlencode($message) . '&type=' . $message_type;
}

header('Location: ' . $redirect_url);
exit;
?> 