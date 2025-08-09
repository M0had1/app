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

// Set page variables for header
$page_title = 'Message Center';
$page_description = 'Manage communications and messages between staff, parents, and administration';
$page_icon = 'fas fa-envelope';

// Include header
include 'includes/header.php';

// Handle form submissions
$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Debug: Log POST data
    error_log("=== MESSAGE FORM SUBMISSION DEBUG ===");
    error_log("POST data received: " . print_r($_POST, true));
    error_log("Request method: " . $_SERVER['REQUEST_METHOD']);
    
    try {
        if (isset($_POST['action'])) {
            error_log("Action: " . $_POST['action']);
            
            switch ($_POST['action']) {
                case 'send_message':
                    error_log("Processing SEND MESSAGE action");
                    
                    // Validate required fields
                    $required_fields = ['subject', 'message'];
                    $missing_fields = [];
                    
                    foreach ($required_fields as $field) {
                        if (empty($_POST[$field])) {
                            $missing_fields[] = $field;
                        }
                    }
                    
                    if (!empty($missing_fields)) {
                        error_log("Missing required fields: " . implode(', ', $missing_fields));
                        $message = 'Error: Missing required fields: ' . implode(', ', $missing_fields);
                        $message_type = 'danger';
                        break;
                    }
                    
                    // Handle quick messages to all staff or all parents
                    if (isset($_POST['quick_recipient'])) {
                        error_log("Processing quick recipient: " . $_POST['quick_recipient']);
                        
                        switch ($_POST['quick_recipient']) {
                            case 'all_staff':
                                error_log("Sending to all staff");
                                // Send to all active staff
                                $stmt = $pdo->query("SELECT id FROM staff WHERE status = 'active'");
                                $staff_ids = $stmt->fetchAll(PDO::FETCH_COLUMN);
                                error_log("Found " . count($staff_ids) . " active staff members");
                                
                                foreach ($staff_ids as $staff_id) {
                                    $stmt = $pdo->prepare("INSERT INTO messages (sender_id, sender_type, recipient_id, recipient_type, subject, message, priority, status) VALUES (?, ?, ?, ?, ?, ?, ?, 'sent')");
                                    $result = $stmt->execute([
                                        $_SESSION['admin_id'],
                                        'admin',
                                        $staff_id,
                                        'staff',
                                        $_POST['subject'],
                                        $_POST['message'],
                                        $_POST['priority'] ?? 'normal'
                                    ]);
                                    error_log("Message to staff ID $staff_id: " . ($result ? 'Success' : 'Failed'));
                                }
                                $message = 'Message sent to all staff members!';
                                break;
                                
                            case 'all_parents':
                                error_log("Sending to all parents");
                                // Send to all active parents
                                $stmt = $pdo->query("SELECT DISTINCT id FROM children WHERE status = 'active'");
                                $parent_ids = $stmt->fetchAll(PDO::FETCH_COLUMN);
                                error_log("Found " . count($parent_ids) . " active parents");
                                
                                foreach ($parent_ids as $parent_id) {
                                    $stmt = $pdo->prepare("INSERT INTO messages (sender_id, sender_type, recipient_id, recipient_type, subject, message, priority, status) VALUES (?, ?, ?, ?, ?, ?, ?, 'sent')");
                                    $result = $stmt->execute([
                                        $_SESSION['admin_id'],
                                        'admin',
                                        $parent_id,
                                        'parent',
                                        $_POST['subject'],
                                        $_POST['message'],
                                        $_POST['priority'] ?? 'normal'
                                    ]);
                                    error_log("Message to parent ID $parent_id: " . ($result ? 'Success' : 'Failed'));
                                }
                                $message = 'Message sent to all parents!';
                                break;
                                
                            case 'specific':
                                error_log("Sending to specific recipient");
                                // Send to specific recipient
                                $stmt = $pdo->prepare("INSERT INTO messages (sender_id, sender_type, recipient_id, recipient_type, subject, message, priority, status) VALUES (?, ?, ?, ?, ?, ?, ?, 'sent')");
                                $result = $stmt->execute([
                                    $_SESSION['admin_id'],
                                    'admin',
                                    $_POST['recipient_id'],
                                    $_POST['recipient_type'],
                                    $_POST['subject'],
                                    $_POST['message'],
                                    $_POST['priority'] ?? 'normal'
                                ]);
                                error_log("Specific message result: " . ($result ? 'Success' : 'Failed'));
                                $message = 'Message sent successfully!';
                                break;
                        }
                    } else {
                        error_log("Processing regular message sending");
                        // Regular message sending
                        $priority = $_POST['priority'] ?? 'normal';
                        if (isset($_POST['mark_urgent']) && $_POST['mark_urgent'] == 'on') {
                            $priority = 'high';
                        }
                        
                        error_log("Sending message - Recipient ID: " . $_POST['recipient_id'] . ", Type: " . $_POST['recipient_type'] . ", Priority: " . $priority);
                        
                        $stmt = $pdo->prepare("INSERT INTO messages (sender_id, sender_type, recipient_id, recipient_type, subject, message, priority, status) VALUES (?, ?, ?, ?, ?, ?, ?, 'sent')");
                        $result = $stmt->execute([
                            $_SESSION['admin_id'],
                            'admin',
                            $_POST['recipient_id'],
                            $_POST['recipient_type'],
                            $_POST['subject'],
                            $_POST['message'],
                            $priority
                        ]);
                        
                        error_log("Regular message result: " . ($result ? 'Success' : 'Failed'));
                        $message = 'Message sent successfully!';
                    }
                    $message_type = 'success';
                    error_log("Message sending completed successfully");
                    break;
                    
                case 'mark_read':
                    $stmt = $pdo->prepare("UPDATE messages SET is_read = TRUE WHERE id = ?");
                    $stmt->execute([$_POST['message_id']]);
                    $message = 'Message marked as read!';
                    $message_type = 'success';
                    break;
                    
                case 'delete_message':
                    $stmt = $pdo->prepare("DELETE FROM messages WHERE id = ?");
                    $stmt->execute([$_POST['message_id']]);
                    $message = 'Message deleted successfully!';
                    $message_type = 'success';
                    break;
            }
        }
    } catch(PDOException $e) {
        $message = 'Error: ' . $e->getMessage();
        $message_type = 'danger';
    }
}

// Get messages data with filters
$search = $_GET['search'] ?? '';
$status_filter = $_GET['status'] ?? '';
$priority_filter = $_GET['priority'] ?? '';
$type_filter = $_GET['type'] ?? '';

$where_conditions = ["1=1"];
$params = [];

if ($search) {
    $where_conditions[] = "(m.subject LIKE ? OR m.message LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($status_filter) {
    $where_conditions[] = "m.is_read = ?";
    $params[] = ($status_filter === 'read') ? 1 : 0;
}

if ($priority_filter) {
    $where_conditions[] = "m.priority = ?";
    $params[] = $priority_filter;
}

if ($type_filter) {
    $where_conditions[] = "m.sender_type = ? OR m.recipient_type = ?";
    $params[] = $type_filter;
    $params[] = $type_filter;
}

$where_clause = implode(' AND ', $where_conditions);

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
        WHERE $where_clause 
        ORDER BY m.created_at DESC");
    $stmt->execute($params);
    $messages = $stmt->fetchAll();
} catch(PDOException $e) {
    $messages = [];
    $message = 'Error loading messages: ' . $e->getMessage();
    $message_type = 'danger';
}

// Get message statistics
$stmt = $pdo->query("SELECT 
    COUNT(*) as total_messages,
    COUNT(CASE WHEN is_read = FALSE THEN 1 END) as unread_messages,
    COUNT(CASE WHEN priority = 'high' THEN 1 END) as `high_priority`,
    COUNT(CASE WHEN sender_type = 'parent' THEN 1 END) as from_parents
    FROM messages");
$message_stats = $stmt->fetch();

// Get staff and parents for message composition
$stmt = $pdo->query("SELECT id, first_name, last_name, 'staff' as type FROM staff WHERE status = 'active' UNION SELECT id, parent_name as first_name, '' as last_name, 'parent' as type FROM children WHERE status = 'active' GROUP BY parent_email");
$recipients = $stmt->fetchAll();
?>

<!-- Page Actions -->
<?php
$page_actions = '
<div class="d-flex gap-2">
    <button class="btn btn-primary btn-lg" data-bs-toggle="modal" data-bs-target="#composeMessageModal">
        <i class="fas fa-plus me-2"></i>Compose Message
    </button>
    <button class="btn btn-outline-info" data-bs-toggle="modal" data-bs-target="#quickMessageModal">
        <i class="fas fa-bolt me-2"></i>Quick Message
    </button>
    <button class="btn btn-outline-secondary" onclick="exportMessages()">
        <i class="fas fa-download me-1"></i>Export
    </button>
</div>';
?>

<!-- Alert Messages -->
<?php if ($message): ?>
    <div class="alert alert-<?php echo $message_type; ?> alert-dismissible fade show" role="alert">
        <i class="fas fa-<?php echo $message_type === 'success' ? 'check-circle' : 'exclamation-triangle'; ?> me-2"></i>
        <?php echo htmlspecialchars($message); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<!-- Statistics Cards -->
<div class="row mb-4">
    <div class="col-md-3 col-sm-6 mb-3">
        <div class="metric-card">
            <i class="fas fa-envelope"></i>
            <h3><?php echo $message_stats['total_messages']; ?></h3>
            <p>Total Messages</p>
        </div>
    </div>
    <div class="col-md-3 col-sm-6 mb-3">
        <div class="metric-card warning">
            <i class="fas fa-envelope-open"></i>
            <h3><?php echo $message_stats['unread_messages']; ?></h3>
            <p>Unread Messages</p>
        </div>
    </div>
    <div class="col-md-3 col-sm-6 mb-3">
        <div class="metric-card danger">
            <i class="fas fa-exclamation-triangle"></i>
            <h3><?php echo $message_stats['high_priority']; ?></h3>
            <p>High Priority</p>
        </div>
    </div>
    <div class="col-md-3 col-sm-6 mb-3">
        <div class="metric-card info">
            <i class="fas fa-users"></i>
            <h3><?php echo $message_stats['from_parents']; ?></h3>
            <p>From Parents</p>
        </div>
    </div>
</div>

<!-- Filters and Search -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" class="row g-3">
            <div class="col-md-3">
                <input type="text" name="search" class="form-control" placeholder="Search messages..." value="<?php echo htmlspecialchars($search); ?>">
            </div>
            <div class="col-md-2">
                <select name="status" class="form-select">
                    <option value="">All Status</option>
                    <option value="unread" <?php echo $status_filter === 'unread' ? 'selected' : ''; ?>>Unread</option>
                    <option value="read" <?php echo $status_filter === 'read' ? 'selected' : ''; ?>>Read</option>
                </select>
            </div>
            <div class="col-md-2">
                <select name="priority" class="form-select">
                    <option value="">All Priority</option>
                    <option value="low" <?php echo $priority_filter === 'low' ? 'selected' : ''; ?>>Low</option>
                    <option value="normal" <?php echo $priority_filter === 'normal' ? 'selected' : ''; ?>>Normal</option>
                    <option value="high" <?php echo $priority_filter === 'high' ? 'selected' : ''; ?>>High</option>
                </select>
            </div>
            <div class="col-md-2">
                <select name="type" class="form-select">
                    <option value="">All Types</option>
                    <option value="admin" <?php echo $type_filter === 'admin' ? 'selected' : ''; ?>>Admin</option>
                    <option value="staff" <?php echo $type_filter === 'staff' ? 'selected' : ''; ?>>Staff</option>
                    <option value="parent" <?php echo $type_filter === 'parent' ? 'selected' : ''; ?>>Parent</option>
                </select>
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-primary me-2">
                    <i class="fas fa-search me-1"></i>Filter
                </button>
                <a href="messages.php" class="btn btn-outline-secondary">
                    <i class="fas fa-times me-1"></i>Clear
                </a>
            </div>
        </form>
    </div>
</div>

<!-- Messages Table -->
<div class="card">
    <div class="card-header">
        <h5 class="mb-0">
            <i class="fas fa-envelope text-primary me-2"></i>
            Messages
        </h5>
    </div>
    <div class="card-body">
        <?php if (empty($messages)): ?>
            <div class="text-center py-4">
                <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                <h5 class="text-muted">No messages found</h5>
                <p class="text-muted">Start by composing a new message or check your filters.</p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover" id="messagesTable">
                    <thead>
                        <tr>
                            <th>From</th>
                            <th>To</th>
                            <th>Subject</th>
                            <th>Priority</th>
                            <th>Status</th>
                            <th>Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($messages as $msg): ?>
                            <tr class="<?php echo !$msg['is_read'] ? 'table-warning' : ''; ?>">
                                <td>
                                    <strong><?php echo htmlspecialchars($msg['sender_name']); ?></strong>
                                    <br><small class="text-muted"><?php echo ucfirst($msg['sender_type']); ?></small>
                                </td>
                                <td>
                                    <strong><?php echo htmlspecialchars($msg['recipient_name']); ?></strong>
                                    <br><small class="text-muted"><?php echo ucfirst($msg['recipient_type']); ?></small>
                                </td>
                                <td>
                                    <strong><?php echo htmlspecialchars($msg['subject']); ?></strong>
                                    <br><small class="text-muted"><?php echo substr(htmlspecialchars($msg['message']), 0, 50) . '...'; ?></small>
                                </td>
                                <td>
                                    <?php 
                                    $priority_colors = [
                                        'low' => 'success',
                                        'normal' => 'primary',
                                        'high' => 'danger'
                                    ];
                                    $priority_color = $priority_colors[$msg['priority']] ?? 'secondary';
                                    ?>
                                    <span class="badge bg-<?php echo $priority_color; ?>">
                                        <?php echo ucfirst($msg['priority']); ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($msg['is_read']): ?>
                                        <span class="badge bg-success">Read</span>
                                    <?php else: ?>
                                        <span class="badge bg-warning">Unread</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php echo date('M j, Y', strtotime($msg['created_at'])); ?>
                                    <br><small class="text-muted"><?php echo date('g:i A', strtotime($msg['created_at'])); ?></small>
                                </td>
                                <td>
                                    <div class="btn-group" role="group">
                                        <button class="btn btn-sm btn-outline-primary" onclick="viewMessage(<?php echo (int)$msg['id']; ?>)">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                        <?php if (!$msg['is_read']): ?>
                                            <button class="btn btn-sm btn-outline-success" onclick="markAsRead(<?php echo (int)$msg['id']; ?>)">
                                                <i class="fas fa-check"></i>
                                            </button>
                                        <?php endif; ?>
                                        <button class="btn btn-sm btn-outline-danger" onclick="deleteMessage(<?php echo (int)$msg['id']; ?>)">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Quick Message Modal -->
<div class="modal fade" id="quickMessageModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="fas fa-bolt text-warning me-2"></i>
                    Quick Message
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="action" value="send_message">
                    
                    <div class="mb-3">
                        <label class="form-label">Send To *</label>
                        <select name="quick_recipient" class="form-select" required onchange="loadQuickRecipients(this.value)">
                            <option value="">Select Recipient Type</option>
                            <option value="all_staff">All Staff</option>
                            <option value="all_parents">All Parents</option>
                            <option value="specific">Specific Person</option>
                        </select>
                    </div>
                    
                    <div class="mb-3" id="specificRecipientDiv" style="display: none;">
                        <label class="form-label">Recipient Type</label>
                        <select name="recipient_type" class="form-select" onchange="loadRecipients(this.value)">
                            <option value="">Select Type</option>
                            <option value="staff">Staff</option>
                            <option value="parent">Parent</option>
                        </select>
                    </div>
                    
                    <div class="mb-3" id="specificRecipientSelectDiv" style="display: none;">
                        <label class="form-label">Recipient</label>
                        <select name="recipient_id" class="form-select" id="quickRecipientSelect">
                            <option value="">Select Recipient</option>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Subject *</label>
                        <input type="text" name="subject" class="form-control" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Priority</label>
                        <select name="priority" class="form-select">
                            <option value="normal">Normal</option>
                            <option value="high">High Priority</option>
                            <option value="low">Low Priority</option>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Message *</label>
                        <textarea name="message" class="form-control" rows="4" required placeholder="Type your quick message here..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-warning">
                        <i class="fas fa-paper-plane me-1"></i>Send Quick Message
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Compose Message Modal -->
<div class="modal fade" id="composeMessageModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="fas fa-edit text-primary me-2"></i>
                    Compose Message
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="action" value="send_message">
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Recipient Type *</label>
                                <select name="recipient_type" class="form-select" required onchange="loadRecipients(this.value)">
                                    <option value="">Select Type</option>
                                    <option value="staff">Staff</option>
                                    <option value="parent">Parent</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Recipient *</label>
                                <select name="recipient_id" class="form-select" required id="recipientSelect">
                                    <option value="">Select Recipient</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Subject *</label>
                        <input type="text" name="subject" class="form-control" required placeholder="Enter message subject...">
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Priority</label>
                        <select name="priority" class="form-select">
                            <option value="normal">Normal</option>
                            <option value="high">High Priority</option>
                            <option value="low">Low Priority</option>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Message *</label>
                        <textarea name="message" class="form-control" rows="8" required placeholder="Type your detailed message here..."></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="mark_urgent" id="markUrgent">
                            <label class="form-check-label" for="markUrgent">
                                <i class="fas fa-exclamation-triangle text-danger me-1"></i>
                                Mark as Urgent
                            </label>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-paper-plane me-1"></i>Send Message
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- View Message Modal -->
<div class="modal fade" id="viewMessageModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="fas fa-envelope text-primary me-2"></i>
                    Message Details
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="messageDetails">
                <!-- Content will be loaded dynamically -->
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<?php
// Page-specific scripts
$page_scripts = '
<script>
    function loadRecipients(type) {
        const recipientSelect = document.getElementById("recipientSelect");
        recipientSelect.innerHTML = "<option value=\\"\\">Select Recipient</option>";
        
        if (!type) return;
        
        const recipients = ' . json_encode($recipients) . ';
        const filteredRecipients = recipients.filter(r => r.type === type);
        
        filteredRecipients.forEach(recipient => {
            const option = document.createElement("option");
            option.value = recipient.id;
            option.textContent = recipient.first_name + (recipient.last_name ? " " + recipient.last_name : "");
            recipientSelect.appendChild(option);
        });
    }
    
    function loadQuickRecipients(type) {
        const specificDiv = document.getElementById("specificRecipientDiv");
        const specificSelectDiv = document.getElementById("specificRecipientSelectDiv");
        
        if (type === "specific") {
            specificDiv.style.display = "block";
            specificSelectDiv.style.display = "block";
        } else {
            specificDiv.style.display = "none";
            specificSelectDiv.style.display = "none";
        }
    }
    
    function viewMessage(messageId) {
        fetch("get_message.php?id=" + messageId)
            .then(response => response.text())
            .then(html => {
                document.getElementById("messageDetails").innerHTML = html;
                new bootstrap.Modal(document.getElementById("viewMessageModal")).show();
            })
            .catch(error => {
                console.error("Error loading message:", error);
                alert("Error loading message details");
            });
    }
    
    function markAsRead(messageId) {
        const form = document.createElement("form");
        form.method = "POST";
        form.innerHTML = "<input type=\\"hidden\\" name=\\"action\\" value=\\"mark_read\\"><input type=\\"hidden\\" name=\\"message_id\\" value=\\"" + messageId + "\\">";
        document.body.appendChild(form);
        form.submit();
    }
    
    function deleteMessage(messageId) {
        if (confirm("Are you sure you want to delete this message?")) {
            const form = document.createElement("form");
            form.method = "POST";
            form.innerHTML = "<input type=\\"hidden\\" name=\\"action\\" value=\\"delete_message\\"><input type=\\"hidden\\" name=\\"message_id\\" value=\\"" + messageId + "\\">";
            document.body.appendChild(form);
            form.submit();
        }
    }
    
    function exportMessages() {
        alert("Export functionality will be implemented soon!");
    }
    
    // Auto-focus on subject field when modal opens
    document.addEventListener("DOMContentLoaded", function() {
        const composeModal = document.getElementById("composeMessageModal");
        const quickModal = document.getElementById("quickMessageModal");
        
        if (composeModal) {
            composeModal.addEventListener("shown.bs.modal", function() {
                this.querySelector("input[name=\\"subject\\"]").focus();
            });
        }
        
        if (quickModal) {
            quickModal.addEventListener("shown.bs.modal", function() {
                this.querySelector("input[name=\\"subject\\"]").focus();
            });
        }
    });
</script>
';

// Include footer
include 'includes/footer.php';
?> 