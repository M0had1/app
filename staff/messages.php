<?php
session_start();

// Check if staff is logged in
if (!isset($_SESSION['staff_id'])) {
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

// Get assigned children
$stmt = $pdo->prepare("SELECT * FROM children WHERE status = 'active' ORDER BY first_name");
$stmt->execute();
$assignedChildren = $stmt->fetchAll();

// Get selected child
$selectedChild = null;
if (isset($_GET['child']) && !empty($_GET['child'])) {
    $stmt = $pdo->prepare("SELECT * FROM children WHERE id = ? AND status = 'active'");
    $stmt->execute([$_GET['child']]);
    $selectedChild = $stmt->fetch();
}

// Generate sample messages
function generateMessages($staffEmail) {
    return [
        [
            'id' => 1,
            'from' => 'Jennifer Smith',
            'to' => $staffEmail,
            'subject' => 'Emma\'s lunch preferences',
            'message' => 'Hi, I wanted to let you know that Emma is allergic to nuts. Please make sure she doesn\'t have any nut products during lunch time.',
            'date' => '2024-12-15 14:30:00',
            'read' => true,
            'type' => 'parent'
        ],
        [
            'id' => 2,
            'from' => $staffEmail,
            'to' => 'Michael Rodriguez',
            'subject' => 'Lucas\'s progress update',
            'message' => 'Hi Michael, Lucas had a great week! He\'s showing excellent progress in his social skills and is participating more in group activities.',
            'date' => '2024-12-14 16:15:00',
            'read' => true,
            'type' => 'parent'
        ],
        [
            'id' => 3,
            'from' => 'Sarah Mitchell',
            'to' => $staffEmail,
            'subject' => 'Staff meeting reminder',
            'message' => 'Don\'t forget we have a staff meeting tomorrow at 4 PM to discuss the upcoming holiday schedule.',
            'date' => '2024-12-14 10:30:00',
            'read' => false,
            'type' => 'staff'
        ],
        [
            'id' => 4,
            'from' => 'Amanda Thompson',
            'to' => $staffEmail,
            'subject' => 'Ava\'s health update',
            'message' => 'Hi, Ava has been feeling better and will be back tomorrow. She\'s excited to return to daycare!',
            'date' => '2024-12-13 09:45:00',
            'read' => true,
            'type' => 'parent'
        ]
    ];
}

$messages = generateMessages($_SESSION['staff_email']);
$unreadCount = count(array_filter($messages, function($m) { return !$m['read']; }));

// Handle compose action
$showCompose = isset($_GET['action']) && $_GET['action'] === 'compose';
$subject = isset($_GET['subject']) ? $_GET['subject'] : '';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Messages - Staff Portal</title>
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
                        <i class="fas fa-user-tie text-primary" style="font-size: 2rem;"></i>
                        <h5 class="text-white mt-2">Staff Portal</h5>
                        <small class="text-muted">Little Stars</small>
                    </div>
                    <nav class="nav flex-column">
                        <a class="nav-link" href="dashboard.php">
                            <i class="fas fa-tachometer-alt me-2"></i> Dashboard
                        </a>
                        <a class="nav-link" href="children.php">
                            <i class="fas fa-child me-2"></i> My Children
                        </a>
                        <a class="nav-link" href="attendance.php">
                            <i class="fas fa-check-circle me-2"></i> Attendance
                        </a>
                        <a class="nav-link" href="activities.php">
                            <i class="fas fa-palette me-2"></i> Activities
                        </a>
                        <a class="nav-link" href="reports.php">
                            <i class="fas fa-chart-bar me-2"></i> Reports
                        </a>
                        <a class="nav-link active" href="messages.php">
                            <i class="fas fa-envelope me-2"></i> Messages
                            <?php if ($unreadCount > 0): ?>
                                <span class="badge bg-danger ms-2"><?php echo $unreadCount; ?></span>
                            <?php endif; ?>
                        </a>
                        <a class="nav-link" href="schedule.php">
                            <i class="fas fa-calendar me-2"></i> My Schedule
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
                            <p class="text-muted">Communicate with parents and staff</p>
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
                                        <optgroup label="Parents">
                                            <?php foreach ($assignedChildren as $child): ?>
                                                <option value="parent_<?php echo $child['id']; ?>">
                                                    <?php echo htmlspecialchars($child['parent_name']); ?> (<?php echo htmlspecialchars($child['first_name']); ?>'s parent)
                                                </option>
                                            <?php endforeach; ?>
                                        </optgroup>
                                        <optgroup label="Staff">
                                            <option value="director">Sarah Mitchell (Director)</option>
                                            <option value="staff">All Staff</option>
                                        </optgroup>
                                    </select>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Message Type</label>
                                    <select class="form-control" required>
                                        <option value="">Select type...</option>
                                        <option value="update">Progress Update</option>
                                        <option value="concern">Concern/Issue</option>
                                        <option value="general">General Communication</option>
                                        <option value="emergency">Emergency</option>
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
                                                            <strong><?php echo $message['from'] === $_SESSION['staff_email'] ? 'You' : $message['from']; ?></strong>
                                                            to 
                                                            <strong><?php echo $message['to'] === $_SESSION['staff_email'] ? 'You' : $message['to']; ?></strong>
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
                                    <button class="btn btn-outline-primary w-100" onclick="useTemplate('progress')">
                                        <i class="fas fa-chart-line me-2"></i>Progress Update
                                    </button>
                                </div>
                                <div class="col-md-3 mb-2">
                                    <button class="btn btn-outline-success w-100" onclick="useTemplate('behavior')">
                                        <i class="fas fa-smile me-2"></i>Behavior Report
                                    </button>
                                </div>
                                <div class="col-md-3 mb-2">
                                    <button class="btn btn-outline-warning w-100" onclick="useTemplate('concern')">
                                        <i class="fas fa-exclamation-triangle me-2"></i>Concern
                                    </button>
                                </div>
                                <div class="col-md-3 mb-2">
                                    <button class="btn btn-outline-info w-100" onclick="useTemplate('general')">
                                        <i class="fas fa-info-circle me-2"></i>General Update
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
                progress: {
                    subject: 'Progress Update',
                    message: 'Hi, I wanted to share an update on your child\'s progress...'
                },
                behavior: {
                    subject: 'Behavior Report',
                    message: 'Hi, I wanted to let you know about your child\'s behavior today...'
                },
                concern: {
                    subject: 'Concern/Issue',
                    message: 'Hi, I wanted to discuss a concern regarding your child...'
                },
                general: {
                    subject: 'General Update',
                    message: 'Hi, I wanted to provide a general update on your child\'s day...'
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