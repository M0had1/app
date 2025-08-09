<?php
session_start();

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    http_response_code(403);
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

$message_id = $_GET['id'] ?? 0;

if (!$message_id) {
    http_response_code(400);
    exit('Message ID required');
}

try {
    $stmt = $pdo->prepare("SELECT m.*, 
        CASE 
            WHEN m.sender_type = 'admin' THEN 'Admin'
            WHEN m.sender_type = 'staff' THEN CONCAT(s.first_name, ' ', s.last_name)
            WHEN m.sender_type = 'parent' THEN CONCAT(c.parent_name)
            ELSE 'Unknown'
        END as sender_name,
        CASE 
            WHEN m.recipient_type = 'admin' THEN 'Admin'
            WHEN m.recipient_type = 'staff' THEN CONCAT(s2.first_name, ' ', s2.last_name)
            WHEN m.recipient_type = 'parent' THEN CONCAT(c2.parent_name)
            ELSE 'Unknown'
        END as recipient_name
        FROM messages m
        LEFT JOIN staff s ON m.sender_id = s.id AND m.sender_type = 'staff'
        LEFT JOIN staff s2 ON m.recipient_id = s2.id AND m.recipient_type = 'staff'
        LEFT JOIN children c ON m.sender_id = c.id AND m.sender_type = 'parent'
        LEFT JOIN children c2 ON m.recipient_id = c2.id AND m.recipient_type = 'parent'
        WHERE m.id = ?");
    $stmt->execute([$message_id]);
    $message = $stmt->fetch();
    
    if (!$message) {
        http_response_code(404);
        exit('Message not found');
    }
    
    // Mark as read if not already read
    if (!$message['is_read']) {
        $stmt = $pdo->prepare("UPDATE messages SET is_read = TRUE WHERE id = ?");
        $stmt->execute([$message_id]);
    }
    
    // Priority colors
    $priority_colors = [
        'low' => 'success',
        'normal' => 'primary',
        'high' => 'danger'
    ];
    $priority_color = $priority_colors[$message['priority']] ?? 'secondary';
    
} catch(PDOException $e) {
    http_response_code(500);
    exit('Database error');
}
?>

<div class="row">
    <div class="col-md-6">
        <h6 class="text-primary mb-3">
            <i class="fas fa-user me-2"></i>Sender Information
        </h6>
        <table class="table table-sm">
            <tr>
                <td><strong>Name:</strong></td>
                <td><?php echo htmlspecialchars($message['sender_name']); ?></td>
            </tr>
            <tr>
                <td><strong>Type:</strong></td>
                <td><?php echo ucfirst($message['sender_type']); ?></td>
            </tr>
        </table>
    </div>
    
    <div class="col-md-6">
        <h6 class="text-primary mb-3">
            <i class="fas fa-user me-2"></i>Recipient Information
        </h6>
        <table class="table table-sm">
            <tr>
                <td><strong>Name:</strong></td>
                <td><?php echo htmlspecialchars($message['recipient_name']); ?></td>
            </tr>
            <tr>
                <td><strong>Type:</strong></td>
                <td><?php echo ucfirst($message['recipient_type']); ?></td>
            </tr>
        </table>
    </div>
</div>

<div class="row mt-3">
    <div class="col-md-6">
        <h6 class="text-primary mb-3">
            <i class="fas fa-envelope me-2"></i>Message Details
        </h6>
        <table class="table table-sm">
            <tr>
                <td><strong>Subject:</strong></td>
                <td><?php echo htmlspecialchars($message['subject']); ?></td>
            </tr>
            <tr>
                <td><strong>Priority:</strong></td>
                <td><span class="badge bg-<?php echo $priority_color; ?>"><?php echo ucfirst($message['priority']); ?></span></td>
            </tr>
            <tr>
                <td><strong>Status:</strong></td>
                <td><?php echo $message['is_read'] ? '<span class="badge bg-success">Read</span>' : '<span class="badge bg-warning">Unread</span>'; ?></td>
            </tr>
            <tr>
                <td><strong>Sent:</strong></td>
                <td><?php echo date('M j, Y g:i A', strtotime($message['created_at'])); ?></td>
            </tr>
        </table>
    </div>
    
    <div class="col-md-6">
        <h6 class="text-primary mb-3">
            <i class="fas fa-comment me-2"></i>Message Content
        </h6>
        <div class="alert alert-light">
            <?php echo nl2br(htmlspecialchars($message['message'])); ?>
        </div>
    </div>
</div>

<?php if ($message['status']): ?>
<div class="row mt-3">
    <div class="col-12">
        <h6 class="text-primary mb-3">
            <i class="fas fa-info-circle me-2"></i>Additional Information
        </h6>
        <table class="table table-sm">
            <tr>
                <td><strong>Status:</strong></td>
                <td><?php echo ucfirst($message['status']); ?></td>
            </tr>
        </table>
    </div>
</div>
<?php endif; ?> 