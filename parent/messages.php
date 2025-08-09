<?php
session_start();

// Check if parent is logged in
if (!isset($_SESSION['parent_email'])) {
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

// Get parent's children
$stmt = $pdo->prepare("SELECT * FROM children WHERE parent_email = ? AND status = 'active' ORDER BY first_name");
$stmt->execute([$_SESSION['parent_email']]);
$children = $stmt->fetchAll();

// Generate sample messages
function generateMessages($parentEmail) {
    return [
        [
            'id' => 1,
            'from' => 'Daycare Staff',
            'to' => $parentEmail,
            'subject' => 'Weekly Update - Emma Smith',
            'message' => 'Emma had a wonderful week! She participated in all activities and made great progress with her social skills. She especially enjoyed the art project on Wednesday.',
            'date' => '2024-12-15 14:30:00',
            'read' => true,
            'type' => 'update'
        ],
        [
            'id' => 2,
            'from' => $parentEmail,
            'to' => 'Daycare Staff',
            'subject' => 'Question about lunch menu',
            'message' => 'Hi, I was wondering if you could share this week\'s lunch menu? Emma has some food allergies and I want to make sure everything is safe for her.',
            'date' => '2024-12-14 09:15:00',
            'read' => true,
            'type' => 'question'
        ],
        [
            'id' => 3,
            'from' => 'Daycare Staff',
            'to' => $parentEmail,
            'subject' => 'Lunch Menu - Week of Dec 16',
            'message' => 'Here\'s this week\'s lunch menu. All meals are prepared with Emma\'s allergies in mind. Monday: Grilled chicken with rice and vegetables. Tuesday: Turkey sandwich with fruit...',
            'date' => '2024-12-14 10:30:00',
            'read' => false,
            'type' => 'response'
        ],
        [
            'id' => 4,
            'from' => 'Daycare Staff',
            'to' => $parentEmail,
            'subject' => 'Holiday Schedule Reminder',
            'message' => 'Just a reminder that the daycare will be closed from December 24th to January 1st for the holidays. We will reopen on January 2nd, 2025.',
            'date' => '2024-12-13 16:45:00',
            'read' => true,
            'type' => 'announcement'
        ]
    ];
}

$messages = generateMessages($_SESSION['parent_email']);
$unreadCount = count(array_filter($messages, function($m) { return !$m['read']; }));

// Handle compose action
$showCompose = isset($_GET['action']) && $_GET['action'] === 'compose';
$selectedChild = isset($_GET['child']) ? $_GET['child'] : null;
$subject = isset($_GET['subject']) ? $_GET['subject'] : '';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Messages - Parent Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #f8fafc 0%, #e0e7ff 100%);
            font-family: 'Segoe UI', 'Roboto', Arial, sans-serif;
            color: #222;
        }
        .sidebar {
            min-height: 100vh;
            background: linear-gradient(135deg, #2c3e50 60%, #667eea 100%);
            box-shadow: 2px 0 16px rgba(44,62,80,0.08);
        }
        .sidebar .nav-link {
            color: #ecf0f1;
            padding: 15px 20px;
            border-radius: 12px;
            margin-bottom: 4px;
            font-weight: 500;
            transition: background 0.2s, color 0.2s;
        }
        .sidebar .nav-link:hover {
            background: #34495e;
            color: #fff;
        }
        .sidebar .nav-link.active {
            background: linear-gradient(90deg, #667eea 60%, #764ba2 100%);
            color: #fff;
        }
        .main-content {
            background: #f8f9fa;
            min-height: 100vh;
            border-radius: 24px;
            box-shadow: 0 4px 24px rgba(102,126,234,0.08);
            animation: fadeInUp 1s;
        }
        .message-card {
            background: #fff;
            border-radius: 18px;
            box-shadow: 0 2px 10px rgba(102,126,234,0.08);
            transition: transform 0.3s cubic-bezier(.4,2,.6,1), box-shadow 0.3s;
            animation: fadeInUp 1.1s;
        }
        .message-card:hover {
            transform: translateY(-6px) scale(1.02);
            box-shadow: 0 8px 32px rgba(102,126,234,0.18);
        }
        .alert {
            border-radius: 10px;
            border: none;
            font-size: 1.1rem;
        }
        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(40px); }
            to { opacity: 1; transform: translateY(0); }
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-3 col-lg-2 px-0">
                <div class="sidebar">
                    <div class="p-3 text-center">
                        <i class="fas fa-users text-primary" style="font-size: 2rem;"></i>
                        <h5 class="text-white mt-2">Parent Portal</h5>
                        <small class="text-muted">Little Stars</small>
                    </div>
                    <nav class="nav flex-column">
                        <a class="nav-link" href="dashboard.php">
                            <i class="fas fa-tachometer-alt me-2"></i> Dashboard
                        </a>
                        <a class="nav-link" href="children.php">
                            <i class="fas fa-child me-2"></i> My Children
                        </a>
                        <a class="nav-link" href="schedules.php">
                            <i class="fas fa-calendar me-2"></i> Schedules
                        </a>
                        <a class="nav-link" href="attendance.php">
                            <i class="fas fa-check-circle me-2"></i> Attendance
                        </a>
                        <a class="nav-link" href="payments.php">
                            <i class="fas fa-credit-card me-2"></i> Payments
                        </a>
                        <a class="nav-link active" href="messages.php">
                            <i class="fas fa-envelope me-2"></i> Messages
                            <?php if ($unreadCount > 0): ?>
                                <span class="badge bg-danger ms-2"><?php echo $unreadCount; ?></span>
                            <?php endif; ?>
                        </a>
                        <a class="nav-link" href="documents.php">
                            <i class="fas fa-file-alt me-2"></i> Documents
                        </a>
                        <a class="nav-link" href="profile.php">
                            <i class="fas fa-user me-2"></i> Profile
                        </a>
                        <hr class="text-muted">
                        <a class="nav-link" href="logout.php">
                            <i class="fas fa-sign-out-alt me-2"></i> Logout
                        </a>
                    </nav>
                </div>
            </div>

            <!-- Main Content -->
            <div class="col-md-9 col-lg-10">
                <div class="main-content p-4">
                    <!-- Header -->
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <div>
                            <h2>Messages</h2>
                            <p class="text-muted">Communicate with daycare staff</p>
                        </div>
                        <button class="btn btn-primary" onclick="showComposeForm()">
                            <i class="fas fa-plus me-2"></i>New Message
                        </button>
                    </div>

                    <!-- Compose Message Form -->
                    <div id="composeForm" class="compose-area p-4 mb-4" style="display: <?php echo $showCompose ? 'block' : 'none'; ?>;">
                        <h5 class="mb-3">
                            <i class="fas fa-edit me-2"></i>Compose New Message
                        </h5>
                        <form>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">To</label>
                                    <select class="form-control" required>
                                        <option value="">Select recipient...</option>
                                        <option value="staff">Daycare Staff</option>
                                        <option value="director">Director</option>
                                        <option value="teacher">Child's Teacher</option>
                                    </select>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Regarding Child</label>
                                    <select class="form-control">
                                        <option value="">General inquiry</option>
                                        <?php foreach ($children as $child): ?>
                                            <option value="<?php echo $child['id']; ?>" <?php echo $selectedChild == $child['id'] ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($child['first_name'] . ' ' . $child['last_name']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Subject</label>
                                <input type="text" class="form-control" value="<?php echo htmlspecialchars($subject); ?>" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Message</label>
                                <textarea class="form-control" rows="6" placeholder="Type your message here..." required></textarea>
                            </div>
                            <div class="d-flex justify-content-between">
                                <button type="button" class="btn btn-secondary" onclick="hideComposeForm()">Cancel</button>
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-paper-plane me-2"></i>Send Message
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- Messages List -->
                    <div class="row">
                        <div class="col-12">
                            <div class="card">
                                <div class="card-header d-flex justify-content-between align-items-center">
                                    <h5 class="mb-0">
                                        <i class="fas fa-inbox me-2"></i>
                                        Inbox (<?php echo count($messages); ?> messages)
                                    </h5>
                                    <div>
                                        <span class="badge bg-primary"><?php echo $unreadCount; ?> unread</span>
                                    </div>
                                </div>
                                <div class="card-body p-0">
                                    <?php if (empty($messages)): ?>
                                        <div class="text-center py-5">
                                            <i class="fas fa-inbox text-muted" style="font-size: 4rem;"></i>
                                            <h4 class="mt-3 text-muted">No Messages</h4>
                                            <p class="text-muted">You don't have any messages yet.</p>
                                        </div>
                                    <?php else: ?>
                                        <?php foreach ($messages as $message): ?>
                                            <div class="message-card p-3 m-3 <?php echo !$message['read'] ? 'unread' : ''; ?>" 
                                                 onclick="viewMessage(<?php echo $message['id']; ?>)">
                                                <div class="d-flex justify-content-between align-items-start">
                                                    <div class="flex-grow-1">
                                                        <div class="d-flex align-items-center mb-2">
                                                            <h6 class="mb-0 me-2">
                                                                <?php echo htmlspecialchars($message['subject']); ?>
                                                                <?php if (!$message['read']): ?>
                                                                    <span class="badge bg-primary ms-2">New</span>
                                                                <?php endif; ?>
                                                            </h6>
                                                            <span class="message-type type-<?php echo $message['type']; ?>">
                                                                <?php echo ucfirst($message['type']); ?>
                                                            </span>
                                                        </div>
                                                        <p class="text-muted mb-1">
                                                            <strong><?php echo $message['from'] === $_SESSION['parent_email'] ? 'You' : $message['from']; ?></strong>
                                                            to 
                                                            <strong><?php echo $message['to'] === $_SESSION['parent_email'] ? 'You' : $message['to']; ?></strong>
                                                        </p>
                                                        <p class="mb-1 text-truncate"><?php echo htmlspecialchars($message['message']); ?></p>
                                                        <small class="text-muted">
                                                            <i class="fas fa-clock me-1"></i>
                                                            <?php echo date('M j, Y g:i A', strtotime($message['date'])); ?>
                                                        </small>
                                                    </div>
                                                    <div class="flex-shrink-0">
                                                        <button class="btn btn-sm btn-outline-primary" onclick="event.stopPropagation(); replyMessage(<?php echo $message['id']; ?>)">
                                                            <i class="fas fa-reply"></i>
                                                        </button>
                                                    </div>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Quick Actions -->
                    <div class="card mt-4">
                        <div class="card-header">
                            <h5 class="mb-0">Quick Message Templates</h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-3 mb-2">
                                    <button class="btn btn-outline-primary w-100" onclick="useTemplate('schedule')">
                                        <i class="fas fa-calendar me-2"></i>Schedule Question
                                    </button>
                                </div>
                                <div class="col-md-3 mb-2">
                                    <button class="btn btn-outline-success w-100" onclick="useTemplate('health')">
                                        <i class="fas fa-heartbeat me-2"></i>Health Update
                                    </button>
                                </div>
                                <div class="col-md-3 mb-2">
                                    <button class="btn btn-outline-info w-100" onclick="useTemplate('payment')">
                                        <i class="fas fa-credit-card me-2"></i>Payment Question
                                    </button>
                                </div>
                                <div class="col-md-3 mb-2">
                                    <button class="btn btn-outline-warning w-100" onclick="useTemplate('general')">
                                        <i class="fas fa-question-circle me-2"></i>General Inquiry
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function showComposeForm() {
            document.getElementById('composeForm').style.display = 'block';
        }

        function hideComposeForm() {
            document.getElementById('composeForm').style.display = 'none';
        }

        function viewMessage(messageId) {
            // In a real app, this would open a modal or navigate to message detail
            alert('Viewing message ' + messageId);
        }

        function replyMessage(messageId) {
            showComposeForm();
            // In a real app, this would pre-fill the form with reply information
            alert('Replying to message ' + messageId);
        }

        function useTemplate(template) {
            showComposeForm();
            const templates = {
                schedule: {
                    subject: 'Schedule Question',
                    message: 'Hi, I have a question about my child\'s schedule...'
                },
                health: {
                    subject: 'Health Update',
                    message: 'Hi, I wanted to update you about my child\'s health...'
                },
                payment: {
                    subject: 'Payment Question',
                    message: 'Hi, I have a question about my payment...'
                },
                general: {
                    subject: 'General Inquiry',
                    message: 'Hi, I have a general question...'
                }
            };
            
            const selected = templates[template];
            if (selected) {
                document.querySelector('#composeForm input[type="text"]').value = selected.subject;
                document.querySelector('#composeForm textarea').value = selected.message;
            }
        }
    </script>
</body>
</html> 