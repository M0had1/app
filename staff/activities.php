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

// Generate sample activities
function generateActivities() {
    return [
        [
            'id' => 1,
            'date' => '2024-12-15',
            'activity_type' => 'Art',
            'title' => 'Winter Painting',
            'description' => 'Children created winter-themed paintings using various art supplies',
            'duration' => '45 minutes',
            'participants' => 'All children',
            'materials' => 'Paint, brushes, paper, glitter',
            'learning_objectives' => 'Creativity, fine motor skills, color recognition',
            'notes' => 'Children were very engaged and enjoyed the glitter addition'
        ],
        [
            'id' => 2,
            'date' => '2024-12-15',
            'activity_type' => 'Outdoor',
            'title' => 'Playground Time',
            'description' => 'Free play on the playground equipment',
            'duration' => '30 minutes',
            'participants' => 'All children',
            'materials' => 'Playground equipment',
            'learning_objectives' => 'Gross motor skills, social interaction',
            'notes' => 'Good weather, children were active and cooperative'
        ],
        [
            'id' => 3,
            'date' => '2024-12-15',
            'activity_type' => 'Story',
            'title' => 'Story Time',
            'description' => 'Read "The Snowy Day" by Ezra Jack Keats',
            'duration' => '20 minutes',
            'participants' => 'All children',
            'materials' => 'Book, story props',
            'learning_objectives' => 'Listening skills, vocabulary, comprehension',
            'notes' => 'Children were attentive and asked good questions'
        ],
        [
            'id' => 4,
            'date' => '2024-12-14',
            'activity_type' => 'Music',
            'title' => 'Sing Along',
            'description' => 'Sang winter songs and played musical instruments',
            'duration' => '25 minutes',
            'participants' => 'All children',
            'materials' => 'Musical instruments, song lyrics',
            'learning_objectives' => 'Rhythm, coordination, language development',
            'notes' => 'Children loved the tambourines and maracas'
        ]
    ];
}

$activities = generateActivities();

// Activity types
$activityTypes = ['Art', 'Music', 'Story', 'Outdoor', 'Science', 'Math', 'Language', 'Social Studies', 'Physical Education', 'Free Play'];

// Learning objectives
$learningObjectives = [
    'Fine motor skills', 'Gross motor skills', 'Creativity', 'Social interaction',
    'Language development', 'Cognitive development', 'Emotional development',
    'Problem solving', 'Critical thinking', 'Self-expression', 'Cooperation',
    'Listening skills', 'Following directions', 'Color recognition', 'Number recognition'
];

// Handle activity update
$activityUpdateMessage = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_activity'])) {
    $id = $_POST['activity_id'];
    $date = $_POST['date'];
    $activity_type = $_POST['activity_type'];
    $title = $_POST['title'];
    $description = $_POST['description'];
    $duration = $_POST['duration'];
    $participants = $_POST['participants'];
    $materials = $_POST['materials'];
    $learning_objectives = $_POST['learning_objectives'];
    $notes = $_POST['notes'];
    try {
        $stmt = $pdo->prepare("UPDATE activities SET date=?, activity_type=?, title=?, description=?, duration=?, participants=?, materials=?, learning_objectives=?, notes=? WHERE id=?");
        $stmt->execute([$date, $activity_type, $title, $description, $duration, $participants, $materials, $learning_objectives, $notes, $id]);
        $activityUpdateMessage = '<div class="alert alert-success">Activity updated successfully!</div>';
    } catch (Exception $e) {
        $activityUpdateMessage = '<div class="alert alert-danger">Error updating activity: ' . htmlspecialchars($e->getMessage()) . '</div>';
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Activities - Staff Portal</title>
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
        .activity-card {
            background: #fff;
            border-radius: 18px;
            box-shadow: 0 2px 10px rgba(102,126,234,0.08);
            transition: transform 0.3s cubic-bezier(.4,2,.6,1), box-shadow 0.3s;
            animation: fadeInUp 1.1s;
        }
        .activity-card:hover {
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
                        <a class="nav-link active" href="activities.php">
                            <i class="fas fa-palette me-2"></i> Activities
                        </a>
                        <a class="nav-link" href="reports.php">
                            <i class="fas fa-chart-bar me-2"></i> Reports
                        </a>
                        <a class="nav-link" href="messages.php">
                            <i class="fas fa-envelope me-2"></i> Messages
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
                            <h2>Activities & Lesson Plans</h2>
                            <p class="text-muted">Log and manage daily activities</p>
                        </div>
                        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addActivityModal">
                            <i class="fas fa-plus me-2"></i>Log Activity
                        </button>
                    </div>

                    <!-- Child Selection -->
                    <div class="card mb-4">
                        <div class="card-header">
                            <h5 class="mb-0">Select Child (Optional)</h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-3 mb-2">
                                    <a href="?child=" class="text-decoration-none">
                                        <div class="card <?php echo !$selectedChild ? 'border-primary' : ''; ?>">
                                            <div class="card-body text-center">
                                                <i class="fas fa-users text-primary mb-2" style="font-size: 2rem;"></i>
                                                <h6>All Children</h6>
                                            </div>
                                        </div>
                                    </a>
                                </div>
                                <?php foreach ($assignedChildren as $child): ?>
                                    <div class="col-md-3 mb-2">
                                        <a href="?child=<?php echo $child['id']; ?>" class="text-decoration-none">
                                            <div class="card <?php echo ($selectedChild && $selectedChild['id'] == $child['id']) ? 'border-primary' : ''; ?>">
                                                <div class="card-body text-center">
                                                    <div class="child-avatar mx-auto mb-2">
                                                        <?php echo strtoupper(substr($child['first_name'], 0, 1)); ?>
                                                    </div>
                                                    <h6><?php echo htmlspecialchars($child['first_name']); ?></h6>
                                                </div>
                                            </div>
                                        </a>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Activity Statistics -->
                    <div class="row mb-4">
                        <div class="col-md-3 mb-3">
                            <div class="activity-card p-3 text-center">
                                <i class="fas fa-palette text-primary" style="font-size: 2rem;"></i>
                                <h4 class="mt-2"><?php echo count($activities); ?></h4>
                                <p class="text-muted mb-0">Total Activities</p>
                            </div>
                        </div>
                        <div class="col-md-3 mb-3">
                            <div class="activity-card p-3 text-center">
                                <i class="fas fa-calendar-day text-success" style="font-size: 2rem;"></i>
                                <h4 class="mt-2"><?php echo count(array_unique(array_column($activities, 'date'))); ?></h4>
                                <p class="text-muted mb-0">Activity Days</p>
                            </div>
                        </div>
                        <div class="col-md-3 mb-3">
                            <div class="activity-card p-3 text-center">
                                <i class="fas fa-clock text-warning" style="font-size: 2rem;"></i>
                                <h4 class="mt-2">2.5 hrs</h4>
                                <p class="text-muted mb-0">Total Duration</p>
                            </div>
                        </div>
                        <div class="col-md-3 mb-3">
                            <div class="activity-card p-3 text-center">
                                <i class="fas fa-star text-info" style="font-size: 2rem;"></i>
                                <h4 class="mt-2"><?php echo count(array_unique(array_column($activities, 'activity_type'))); ?></h4>
                                <p class="text-muted mb-0">Activity Types</p>
                            </div>
                        </div>
                    </div>

                    <!-- Activities List -->
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">
                                <i class="fas fa-list me-2"></i>
                                Recent Activities
                                <?php if ($selectedChild): ?>
                                    - <?php echo htmlspecialchars($selectedChild['first_name']); ?>
                                <?php endif; ?>
                            </h5>
                        </div>
                        <div class="card-body">
                            <?php if (empty($activities)): ?>
                                <div class="text-center py-5">
                                    <i class="fas fa-palette text-muted" style="font-size: 4rem;"></i>
                                    <h4 class="mt-3 text-muted">No Activities Logged</h4>
                                    <p class="text-muted">Start logging activities to track learning progress.</p>
                                </div>
                            <?php else: ?>
                                <?php foreach ($activities as $activity): ?>
                                    <div class="activity-card p-4">
                                        <div class="d-flex justify-content-between align-items-start mb-3">
                                            <div>
                                                <h5 class="mb-1"><?php echo htmlspecialchars($activity['title']); ?></h5>
                                                <p class="text-muted mb-0"><?php echo date('F j, Y', strtotime($activity['date'])); ?></p>
                                            </div>
                                            <span class="activity-type type-<?php echo strtolower($activity['activity_type']); ?>">
                                                <?php echo $activity['activity_type']; ?>
                                            </span>
                                        </div>
                                        
                                        <div class="row">
                                            <div class="col-md-8">
                                                <p class="mb-2"><strong>Description:</strong> <?php echo htmlspecialchars($activity['description']); ?></p>
                                                <p class="mb-2"><strong>Learning Objectives:</strong> <?php echo htmlspecialchars($activity['learning_objectives']); ?></p>
                                                <p class="mb-2"><strong>Materials:</strong> <?php echo htmlspecialchars($activity['materials']); ?></p>
                                                <?php if ($activity['notes']): ?>
                                                    <p class="mb-2"><strong>Notes:</strong> <?php echo htmlspecialchars($activity['notes']); ?></p>
                                                <?php endif; ?>
                                            </div>
                                            <div class="col-md-4">
                                                <div class="text-end">
                                                    <p class="mb-1"><strong>Duration:</strong> <?php echo $activity['duration']; ?></p>
                                                    <p class="mb-1"><strong>Participants:</strong> <?php echo $activity['participants']; ?></p>
                                                    <div class="mt-3">
                                                        <button class="btn btn-sm btn-outline-primary me-2" onclick="editActivity(<?php echo $activity['id']; ?>)">
                                                            <i class="fas fa-edit"></i> Edit
                                                        </button>
                                                        <button class="btn btn-sm btn-outline-danger" onclick="deleteActivity(<?php echo $activity['id']; ?>)">
                                                            <i class="fas fa-trash"></i> Delete
                                                        </button>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Add Activity Modal -->
    <div class="modal fade" id="addActivityModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Log New Activity</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Date</label>
                                <input type="date" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Activity Type</label>
                                <select class="form-control" required>
                                    <option value="">Select activity type...</option>
                                    <?php foreach ($activityTypes as $type): ?>
                                        <option value="<?php echo $type; ?>"><?php echo $type; ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Activity Title</label>
                            <input type="text" class="form-control" placeholder="Enter activity title..." required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <textarea class="form-control" rows="3" placeholder="Describe the activity..." required></textarea>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Duration</label>
                                <input type="text" class="form-control" placeholder="e.g., 30 minutes" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Participants</label>
                                <select class="form-control" required>
                                    <option value="">Select participants...</option>
                                    <option value="All children">All children</option>
                                    <option value="Small group">Small group</option>
                                    <option value="Individual">Individual</option>
                                    <?php if ($selectedChild): ?>
                                        <option value="<?php echo htmlspecialchars($selectedChild['first_name']); ?>"><?php echo htmlspecialchars($selectedChild['first_name']); ?> only</option>
                                    <?php endif; ?>
                                </select>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Materials Used</label>
                            <textarea class="form-control" rows="2" placeholder="List materials used..."></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Learning Objectives</label>
                            <select class="form-control" multiple>
                                <?php foreach ($learningObjectives as $objective): ?>
                                    <option value="<?php echo $objective; ?>"><?php echo $objective; ?></option>
                                <?php endforeach; ?>
                            </select>
                            <small class="text-muted">Hold Ctrl/Cmd to select multiple</small>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Additional Notes</label>
                            <textarea class="form-control" rows="3" placeholder="Any additional observations or notes..."></textarea>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary">Save Activity</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Edit Activity Modal -->
    <div class="modal fade" id="editActivityModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Activity</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" id="editActivityForm">
                    <div class="modal-body">
                        <input type="hidden" name="activity_id" id="editActivityId">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Date</label>
                                <input type="date" class="form-control" name="date" id="editActivityDate" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Activity Type</label>
                                <select class="form-control" name="activity_type" id="editActivityType" required>
                                    <option value="">Select activity type...</option>
                                    <?php foreach ($activityTypes as $type): ?>
                                        <option value="<?php echo $type; ?>"><?php echo $type; ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Activity Title</label>
                            <input type="text" class="form-control" name="title" id="editActivityTitle" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <textarea class="form-control" name="description" id="editActivityDescription" rows="3" required></textarea>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Duration</label>
                                <input type="text" class="form-control" name="duration" id="editActivityDuration" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Participants</label>
                                <input type="text" class="form-control" name="participants" id="editActivityParticipants" required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Materials Used</label>
                            <textarea class="form-control" name="materials" id="editActivityMaterials" rows="2"></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Learning Objectives</label>
                            <input type="text" class="form-control" name="learning_objectives" id="editActivityObjectives">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Additional Notes</label>
                            <textarea class="form-control" name="notes" id="editActivityNotes" rows="3"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="update_activity" class="btn btn-primary">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <?php if (!empty($activityUpdateMessage)) echo $activityUpdateMessage; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function editActivity(activityId) {
            // Find the activity data in JS (or fetch via AJAX in a real app)
            const activity = <?php echo json_encode($activities); ?>.find(a => a.id == activityId);
            if (!activity) return;
            document.getElementById('editActivityId').value = activity.id;
            document.getElementById('editActivityDate').value = activity.date;
            document.getElementById('editActivityType').value = activity.activity_type;
            document.getElementById('editActivityTitle').value = activity.title;
            document.getElementById('editActivityDescription').value = activity.description;
            document.getElementById('editActivityDuration').value = activity.duration;
            document.getElementById('editActivityParticipants').value = activity.participants;
            document.getElementById('editActivityMaterials').value = activity.materials;
            document.getElementById('editActivityObjectives').value = activity.learning_objectives;
            document.getElementById('editActivityNotes').value = activity.notes;
            var modal = new bootstrap.Modal(document.getElementById('editActivityModal'));
            modal.show();
        }

        function deleteActivity(activityId) {
            if (confirm('Are you sure you want to delete this activity?')) {
                // In a real app, this would delete the activity
                alert('Deleting activity ' + activityId);
            }
        }
    </script>
</body>
</html> 