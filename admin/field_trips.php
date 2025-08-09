<?php
define('SECURE_ACCESS', true);
require_once '../includes/advanced_functions.php';

// Authenticate admin
authenticateUser('admin', 'login.php');

$pdo = getAdvancedDatabaseConnection();

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    switch ($action) {
        case 'add_trip':
            $tripName = sanitizeInput($_POST['trip_name']);
            $destination = sanitizeInput($_POST['destination']);
            $tripDate = sanitizeInput($_POST['trip_date']);
            $departureTime = sanitizeInput($_POST['departure_time']);
            $returnTime = sanitizeInput($_POST['return_time']);
            $description = sanitizeInput($_POST['description']);
            $costPerChild = (float)$_POST['cost_per_child'];
            $maxParticipants = (int)$_POST['max_participants'];
            $minAge = (int)$_POST['min_age'];
            $maxAge = (int)$_POST['max_age'];
            $requiredPermissionForms = isset($_POST['required_permission_forms']) ? 1 : 0;
            
            try {
                $stmt = $pdo->prepare("
                    INSERT INTO field_trips (trip_name, destination, trip_date, departure_time, return_time, description, cost_per_child, max_participants, min_age, max_age, required_permission_forms, created_by)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([$tripName, $destination, $tripDate, $departureTime, $returnTime, $description, $costPerChild, $maxParticipants, $minAge, $maxAge, $requiredPermissionForms, $_SESSION['admin_id']]);
                
                createNotification('admin', $_SESSION['admin_id'], 'field_trips', 'Field Trip Added', "New field trip '$tripName' added");
                $successMessage = "Field trip added successfully!";
            } catch (PDOException $e) {
                $errorMessage = "Error adding field trip: " . $e->getMessage();
            }
            break;
            
        case 'add_participant':
            $fieldTripId = (int)$_POST['field_trip_id'];
            $childId = (int)$_POST['child_id'];
            $parentPermission = isset($_POST['parent_permission']) ? 1 : 0;
            $paymentStatus = sanitizeInput($_POST['payment_status']);
            $specialRequirements = sanitizeInput($_POST['special_requirements']);
            $emergencyContact = sanitizeInput($_POST['emergency_contact']);
            
            try {
                $stmt = $pdo->prepare("
                    INSERT INTO field_trip_participants (field_trip_id, child_id, parent_permission, payment_status, special_requirements, emergency_contact)
                    VALUES (?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([$fieldTripId, $childId, $parentPermission, $paymentStatus, $specialRequirements, $emergencyContact]);
                
                createNotification('admin', $_SESSION['admin_id'], 'field_trips', 'Participant Added', "Child added to field trip");
                $successMessage = "Participant added successfully!";
            } catch (PDOException $e) {
                $errorMessage = "Error adding participant: " . $e->getMessage();
            }
            break;
    }
}

// Get field trips
$status = $_GET['status'] ?? '';
$whereClause = $status ? "WHERE status = ?" : "";

try {
    $stmt = $pdo->prepare("
        SELECT * FROM field_trips 
        $whereClause
        ORDER BY trip_date DESC
    ");
    $params = $status ? [$status] : [];
    $stmt->execute($params);
    $fieldTrips = $stmt->fetchAll();
} catch (PDOException $e) {
    $fieldTrips = [];
    error_log("Field trips query failed: " . $e->getMessage());
}

// Get available children for field trips
try {
    $stmt = $pdo->query("
        SELECT id, first_name, last_name, age, parent_name, parent_phone
        FROM children 
        WHERE status = 'active'
        ORDER BY first_name, last_name
    ");
    $availableChildren = $stmt->fetchAll();
} catch (PDOException $e) {
    $availableChildren = [];
}

// Get field trip statistics
try {
    $stmt = $pdo->query("SELECT COUNT(*) as total_trips FROM field_trips");
    $totalTrips = $stmt->fetch()['total_trips'];
    
    $stmt = $pdo->query("SELECT COUNT(*) as upcoming_trips FROM field_trips WHERE trip_date >= CURDATE()");
    $upcomingTrips = $stmt->fetch()['upcoming_trips'];
    
    $stmt = $pdo->query("SELECT COUNT(*) as total_participants FROM field_trip_participants");
    $totalParticipants = $stmt->fetch()['total_participants'];
    
    $stmt = $pdo->query("SELECT SUM(cost_per_child) as total_revenue FROM field_trips");
    $totalRevenue = $stmt->fetch()['total_revenue'] ?? 0;
} catch (PDOException $e) {
    $totalTrips = 0;
    $upcomingTrips = 0;
    $totalParticipants = 0;
    $totalRevenue = 0;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Field Trips - Admin Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #f8fafc 0%, #e0e7ff 100%);
            font-family: 'Segoe UI', 'Roboto', Arial, sans-serif;
        }
        
        .main-content {
            background: #f8f9fa;
            min-height: 100vh;
            border-radius: 24px;
            box-shadow: 0 4px 24px rgba(102,126,234,0.08);
        }
        
        .card {
            border-radius: 18px;
            box-shadow: 0 2px 10px rgba(102,126,234,0.08);
            border: none;
            transition: transform 0.3s ease;
        }
        
        .card:hover {
            transform: translateY(-5px);
        }
        
        .trip-card {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
        }
        
        .status-planned { background: #fff3cd; border-left: 4px solid #ffc107; }
        .status-confirmed { background: #d1ecf1; border-left: 4px solid #17a2b8; }
        .status-in-progress { background: #d4edda; border-left: 4px solid #28a745; }
        .status-completed { background: #f8d7da; border-left: 4px solid #dc3545; }
        .status-cancelled { background: #f8d7da; border-left: 4px solid #6c757d; }
        
        .btn-primary {
            background: linear-gradient(135deg, #667eea, #764ba2);
            border: none;
        }
        
        .btn-primary:hover {
            background: linear-gradient(135deg, #5a6fd8, #6a4190);
        }
        
        .participant-list {
            max-height: 300px;
            overflow-y: auto;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-3 col-lg-2 bg-dark text-white p-0">
                <div class="p-4">
                    <h4 class="mb-4">
                        <i class="fas fa-star"></i> Little Stars
                    </h4>
                    <nav class="nav flex-column">
                        <a class="nav-link text-white" href="dashboard_advanced.php">
                            <i class="fas fa-tachometer-alt me-2"></i> Dashboard
                        </a>
                        <a class="nav-link text-white" href="children.php">
                            <i class="fas fa-child me-2"></i> Children
                        </a>
                        <a class="nav-link text-white" href="meals.php">
                            <i class="fas fa-utensils me-2"></i> Meal Planning
                        </a>
                        <a class="nav-link text-white active" href="field_trips.php">
                            <i class="fas fa-bus me-2"></i> Field Trips
                        </a>
                        <a class="nav-link text-white" href="logout.php">
                            <i class="fas fa-sign-out-alt me-2"></i> Logout
                        </a>
                    </nav>
                </div>
            </div>

            <!-- Main Content -->
            <div class="col-md-9 col-lg-10 main-content p-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h2 class="mb-1">Field Trips Management</h2>
                        <p class="text-muted">Organize educational outings for children</p>
                    </div>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addTripModal">
                        <i class="fas fa-plus"></i> Add Field Trip
                    </button>
                </div>

                <!-- Statistics Cards -->
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="card trip-card">
                            <div class="card-body text-center">
                                <h3><?= $totalTrips ?></h3>
                                <p class="mb-0">Total Field Trips</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card trip-card">
                            <div class="card-body text-center">
                                <h3><?= $upcomingTrips ?></h3>
                                <p class="mb-0">Upcoming Trips</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card trip-card">
                            <div class="card-body text-center">
                                <h3><?= $totalParticipants ?></h3>
                                <p class="mb-0">Total Participants</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card trip-card">
                            <div class="card-body text-center">
                                <h3><?= formatCurrency($totalRevenue) ?></h3>
                                <p class="mb-0">Total Revenue</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Filter -->
                <div class="card mb-4">
                    <div class="card-body">
                        <form method="GET" class="row g-3">
                            <div class="col-md-4">
                                <select class="form-select" name="status">
                                    <option value="">All Status</option>
                                    <option value="planned" <?= $status === 'planned' ? 'selected' : '' ?>>Planned</option>
                                    <option value="confirmed" <?= $status === 'confirmed' ? 'selected' : '' ?>>Confirmed</option>
                                    <option value="in_progress" <?= $status === 'in_progress' ? 'selected' : '' ?>>In Progress</option>
                                    <option value="completed" <?= $status === 'completed' ? 'selected' : '' ?>>Completed</option>
                                    <option value="cancelled" <?= $status === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <button type="submit" class="btn btn-primary w-100">Filter</button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Field Trips List -->
                <div class="row">
                    <?php if (empty($fieldTrips)): ?>
                        <div class="col-12">
                            <div class="card">
                                <div class="card-body text-center">
                                    <p class="text-muted">No field trips found.</p>
                                </div>
                            </div>
                        </div>
                    <?php else: ?>
                        <?php foreach ($fieldTrips as $trip): ?>
                            <div class="col-md-6 mb-4">
                                <div class="card status-<?= $trip['status'] ?>">
                                    <div class="card-header d-flex justify-content-between align-items-center">
                                        <h5 class="mb-0"><?= htmlspecialchars($trip['trip_name']) ?></h5>
                                        <span class="badge bg-<?= $trip['status'] === 'planned' ? 'warning' : ($trip['status'] === 'confirmed' ? 'info' : ($trip['status'] === 'in_progress' ? 'success' : ($trip['status'] === 'completed' ? 'secondary' : 'danger'))) ?>">
                                            <?= ucfirst(str_replace('_', ' ', $trip['status'])) ?>
                                        </span>
                                    </div>
                                    <div class="card-body">
                                        <div class="row">
                                            <div class="col-md-6">
                                                <p><strong>Destination:</strong><br><?= htmlspecialchars($trip['destination']) ?></p>
                                                <p><strong>Date:</strong><br><?= formatDate($trip['trip_date'], 'M d, Y') ?></p>
                                                <p><strong>Time:</strong><br><?= $trip['departure_time'] ?> - <?= $trip['return_time'] ?></p>
                                            </div>
                                            <div class="col-md-6">
                                                <p><strong>Cost:</strong><br><?= formatCurrency($trip['cost_per_child']) ?> per child</p>
                                                <p><strong>Age Range:</strong><br><?= $trip['min_age'] ?>-<?= $trip['max_age'] ?> years</p>
                                                <p><strong>Max Participants:</strong><br><?= $trip['max_participants'] ?></p>
                                            </div>
                                        </div>
                                        <?php if ($trip['description']): ?>
                                            <p><strong>Description:</strong><br><?= htmlspecialchars($trip['description']) ?></p>
                                        <?php endif; ?>
                                        
                                        <!-- Participants -->
                                        <?php
                                        try {
                                            $stmt = $pdo->prepare("
                                                SELECT ftp.*, c.first_name, c.last_name, c.parent_name
                                                FROM field_trip_participants ftp
                                                JOIN children c ON ftp.child_id = c.id
                                                WHERE ftp.field_trip_id = ?
                                            ");
                                            $stmt->execute([$trip['id']]);
                                            $participants = $stmt->fetchAll();
                                        } catch (PDOException $e) {
                                            $participants = [];
                                        }
                                        ?>
                                        
                                        <div class="mt-3">
                                            <h6>Participants (<?= count($participants) ?>/<?= $trip['max_participants'] ?>)</h6>
                                            <div class="participant-list">
                                                <?php if (empty($participants)): ?>
                                                    <p class="text-muted">No participants yet.</p>
                                                <?php else: ?>
                                                    <?php foreach ($participants as $participant): ?>
                                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                                            <div>
                                                                <strong><?= htmlspecialchars($participant['first_name'] . ' ' . $participant['last_name']) ?></strong>
                                                                <br>
                                                                <small class="text-muted"><?= htmlspecialchars($participant['parent_name']) ?></small>
                                                            </div>
                                                            <div class="text-end">
                                                                <span class="badge bg-<?= $participant['parent_permission'] ? 'success' : 'warning' ?>">
                                                                    <?= $participant['parent_permission'] ? 'Permission' : 'No Permission' ?>
                                                                </span>
                                                                <br>
                                                                <span class="badge bg-<?= $participant['payment_status'] === 'paid' ? 'success' : 'warning' ?>">
                                                                    <?= ucfirst($participant['payment_status']) ?>
                                                                </span>
                                                            </div>
                                                        </div>
                                                    <?php endforeach; ?>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                        
                                        <div class="mt-3">
                                            <button class="btn btn-sm btn-primary" onclick="addParticipant(<?= $trip['id'] ?>)">
                                                <i class="fas fa-plus"></i> Add Participant
                                            </button>
                                            <button class="btn btn-sm btn-outline-secondary" onclick="viewTripDetails(<?= $trip['id'] ?>)">
                                                <i class="fas fa-eye"></i> View Details
                                            </button>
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

    <!-- Add Field Trip Modal -->
    <div class="modal fade" id="addTripModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add Field Trip</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="add_trip">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Trip Name</label>
                                    <input type="text" class="form-control" name="trip_name" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Destination</label>
                                    <input type="text" class="form-control" name="destination" required>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label class="form-label">Trip Date</label>
                                    <input type="date" class="form-control" name="trip_date" required>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label class="form-label">Departure Time</label>
                                    <input type="time" class="form-control" name="departure_time" required>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label class="form-label">Return Time</label>
                                    <input type="time" class="form-control" name="return_time" required>
                                </div>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <textarea class="form-control" name="description" rows="3"></textarea>
                        </div>
                        <div class="row">
                            <div class="col-md-3">
                                <div class="mb-3">
                                    <label class="form-label">Cost per Child</label>
                                    <input type="number" class="form-control" name="cost_per_child" step="0.01" min="0" required>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="mb-3">
                                    <label class="form-label">Max Participants</label>
                                    <input type="number" class="form-control" name="max_participants" min="1" required>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="mb-3">
                                    <label class="form-label">Min Age</label>
                                    <input type="number" class="form-control" name="min_age" min="0" required>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="mb-3">
                                    <label class="form-label">Max Age</label>
                                    <input type="number" class="form-control" name="max_age" min="0" required>
                                </div>
                            </div>
                        </div>
                        <div class="mb-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="required_permission_forms" id="permissionForms" checked>
                                <label class="form-check-label" for="permissionForms">
                                    Require Permission Forms
                                </label>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Add Field Trip</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Add Participant Modal -->
    <div class="modal fade" id="participantModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add Participant</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="add_participant">
                        <input type="hidden" name="field_trip_id" id="participant_trip_id">
                        <div class="mb-3">
                            <label class="form-label">Select Child</label>
                            <select class="form-select" name="child_id" required>
                                <option value="">Choose a child...</option>
                                <?php foreach ($availableChildren as $child): ?>
                                    <option value="<?= $child['id'] ?>">
                                        <?= htmlspecialchars($child['first_name'] . ' ' . $child['last_name']) ?> 
                                        (Age: <?= $child['age'] ?>, Parent: <?= htmlspecialchars($child['parent_name']) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="parent_permission" id="parentPermission">
                                <label class="form-check-label" for="parentPermission">
                                    Parent Permission Received
                                </label>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Payment Status</label>
                            <select class="form-select" name="payment_status" required>
                                <option value="pending">Pending</option>
                                <option value="paid">Paid</option>
                                <option value="waived">Waived</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Special Requirements</label>
                            <textarea class="form-control" name="special_requirements" rows="3" placeholder="Any special needs or requirements"></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Emergency Contact</label>
                            <input type="text" class="form-control" name="emergency_contact" placeholder="Emergency contact number">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Add Participant</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function addParticipant(tripId) {
            document.getElementById('participant_trip_id').value = tripId;
            new bootstrap.Modal(document.getElementById('participantModal')).show();
        }

        function viewTripDetails(tripId) {
            // This would open a detailed view modal
            alert('Trip details feature coming soon!');
        }

        // Show success/error messages
        <?php if (isset($successMessage)): ?>
            alert('<?= addslashes($successMessage) ?>');
        <?php endif; ?>
        
        <?php if (isset($errorMessage)): ?>
            alert('<?= addslashes($errorMessage) ?>');
        <?php endif; ?>
    </script>
</body>
</html> 