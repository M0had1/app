<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Database configuration
$host = 'localhost';
$dbname = 'daycare_db';
$username = 'root';
$password = '';

$message = '';
$message_type = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Handle form submission
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        echo "<h3>Form Submitted!</h3>";
        echo "<p>POST data: " . print_r($_POST, true) . "</p>";
        
        try {
            // Get first staff member for testing
            $stmt = $pdo->query("SELECT id FROM staff WHERE status = 'active' LIMIT 1");
            $staff = $stmt->fetch();
            
            if ($staff) {
                $stmt = $pdo->prepare("INSERT INTO messages (sender_id, sender_type, recipient_id, recipient_type, subject, message, priority, status) VALUES (?, ?, ?, ?, ?, ?, ?, 'sent')");
                $result = $stmt->execute([
                    1, // admin_id
                    'admin',
                    $staff['id'],
                    'staff',
                    $_POST['subject'],
                    $_POST['message'],
                    $_POST['priority'] ?? 'normal'
                ]);
                
                if ($result) {
                    $new_id = $pdo->lastInsertId();
                    $message = "Message sent successfully! ID: $new_id";
                    $message_type = 'success';
                    
                    // Verify the insert
                    $stmt = $pdo->prepare("SELECT * FROM messages WHERE id = ?");
                    $stmt->execute([$new_id]);
                    $inserted_message = $stmt->fetch(PDO::FETCH_ASSOC);
                    
                    if ($inserted_message) {
                        echo "<h4>Inserted Message:</h4>";
                        echo "<ul>";
                        foreach ($inserted_message as $key => $value) {
                            echo "<li><strong>$key:</strong> $value</li>";
                        }
                        echo "</ul>";
                    }
                } else {
                    $message = "Failed to send message";
                    $message_type = 'danger';
                }
            } else {
                $message = "No active staff members found for testing";
                $message_type = 'warning';
            }
        } catch (PDOException $e) {
            $message = "Database error: " . $e->getMessage();
            $message_type = 'danger';
        }
    }
    
} catch(PDOException $e) {
    $message = "Database connection failed: " . $e->getMessage();
    $message_type = 'danger';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Test Message Sending</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-5">
        <h1>Test Message Sending</h1>
        
        <?php if ($message): ?>
            <div class="alert alert-<?php echo $message_type; ?> alert-dismissible fade show" role="alert">
                <?php echo htmlspecialchars($message); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <div class="card">
            <div class="card-header">
                <h5>Send Test Message</h5>
            </div>
            <div class="card-body">
                <form method="POST">
                    <div class="mb-3">
                        <label class="form-label">Subject *</label>
                        <input type="text" name="subject" class="form-control" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Priority</label>
                        <select name="priority" class="form-select">
                            <option value="normal">Normal</option>
                            <option value="high">High</option>
                            <option value="low">Low</option>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Message *</label>
                        <textarea name="message" class="form-control" rows="4" required></textarea>
                    </div>
                    
                    <div class="d-grid">
                        <button type="submit" class="btn btn-primary">
                            Send Test Message
                        </button>
                    </div>
                </form>
            </div>
        </div>
        
        <div class="mt-4">
            <a href="messages.php" class="btn btn-secondary">Back to Messages</a>
            <a href="debug_message_sending.php" class="btn btn-info">Database Debug</a>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 