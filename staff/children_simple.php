<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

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

// Get staff information
$staff_id = $_SESSION['staff_id'];
$staff_name = $_SESSION['staff_name'] ?? 'Staff Member';

// Get all active children (simplified query without staff assignments)
try {
    $stmt = $pdo->prepare("
        SELECT c.* 
        FROM children c 
        WHERE c.status = 'active'
        ORDER BY c.first_name, c.last_name
    ");
    $stmt->execute();
    $children = $stmt->fetchAll();
} catch (PDOException $e) {
    // If query fails, use empty array
    $children = [];
    error_log("Children query failed: " . $e->getMessage());
}

// Get search parameters
$search = $_GET['search'] ?? '';
$age_filter = $_GET['age_filter'] ?? '';

// Apply filters if provided
if ($search || $age_filter) {
    $filtered_children = [];
    foreach ($children as $child) {
        $matches_search = empty($search) || 
            stripos($child['first_name'], $search) !== false || 
            stripos($child['last_name'], $search) !== false ||
            stripos($child['parent_name'], $search) !== false;
        
        $matches_age = empty($age_filter) || $child['age'] == $age_filter;
        
        if ($matches_search && $matches_age) {
            $filtered_children[] = $child;
        }
    }
    $children = $filtered_children;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Children - Staff Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #f8fafc 0%, #e0e7ff 100%);
            font-family: 'Segoe UI', 'Roboto', Arial, sans-serif;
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
        }
        .card {
            background: #fff;
            border-radius: 18px;
            box-shadow: 0 2px 10px rgba(102,126,234,0.08);
            transition: transform 0.3s cubic-bezier(.4,2,.6,1), box-shadow 0.3s;
        }
        .card:hover {
            transform: translateY(-6px) scale(1.02);
            box-shadow: 0 8px 32px rgba(102,126,234,0.18);
        }
        .child-card {
            border: 1px solid #e9ecef;
            border-radius: 15px;
            transition: all 0.3s ease;
        }
        .child-card:hover {
            border-color: #667eea;
            box-shadow: 0 5px 15px rgba(102,126,234,0.1);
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
                            <i class="fas fa-tachometer-alt me-2"></i>Dashboard
                        </a>
                        <a class="nav-link active" href="children.php">
                            <i class="fas fa-child me-2"></i>Children
                        </a>
                        <a class="nav-link" href="attendance.php">
                            <i class="fas fa-clipboard-check me-2"></i>Attendance
                        </a>
                        <a class="nav-link" href="activities.php">
                            <i class="fas fa-palette me-2"></i>Activities
                        </a>
                        <a class="nav-link" href="schedule.php">
                            <i class="fas fa-calendar-alt me-2"></i>Schedule
                        </a>
                        <a class="nav-link" href="messages.php">
                            <i class="fas fa-envelope me-2"></i>Messages
                        </a>
                        <a class="nav-link" href="documents.php">
                            <i class="fas fa-file-alt me-2"></i>Documents
                        </a>
                        <a class="nav-link" href="profile.php">
                            <i class="fas fa-user me-2"></i>Profile
                        </a>
                        <a class="nav-link" href="logout.php">
                            <i class="fas fa-sign-out-alt me-2"></i>Logout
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
                            <h2 class="mb-1">Children</h2>
                            <p class="text-muted mb-0">Manage and view children information</p>
                        </div>
                        <div class="text-end">
                            <div class="badge bg-primary fs-6">Total: <?php echo count($children); ?></div>
                        </div>
                    </div>

                    <!-- Search and Filters -->
                    <div class="card mb-4">
                        <div class="card-body">
                            <form method="GET" class="row g-3">
                                <div class="col-md-6">
                                    <label for="search" class="form-label">Search Children</label>
                                    <input type="text" class="form-control" id="search" name="search" 
                                           value="<?php echo htmlspecialchars($search); ?>" 
                                           placeholder="Search by name or parent name">
                                </div>
                                <div class="col-md-3">
                                    <label for="age_filter" class="form-label">Age Filter</label>
                                    <select class="form-select" id="age_filter" name="age_filter">
                                        <option value="">All Ages</option>
                                        <?php for ($i = 2; $i <= 10; $i++): ?>
                                            <option value="<?php echo $i; ?>" <?php echo $age_filter == $i ? 'selected' : ''; ?>>
                                                <?php echo $i; ?> years
                                            </option>
                                        <?php endfor; ?>
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">&nbsp;</label>
                                    <div class="d-grid">
                                        <button type="submit" class="btn btn-primary">
                                            <i class="fas fa-search me-2"></i>Search
                                        </button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Children Grid -->
                    <div class="row">
                        <?php if (empty($children)): ?>
                            <div class="col-12">
                                <div class="card">
                                    <div class="card-body text-center py-5">
                                        <i class="fas fa-child text-muted" style="font-size: 3rem;"></i>
                                        <h4 class="mt-3 text-muted">No children found</h4>
                                        <p class="text-muted">No active children match your search criteria.</p>
                                    </div>
                                </div>
                            </div>
                        <?php else: ?>
                            <?php foreach ($children as $child): ?>
                                <div class="col-lg-4 col-md-6 mb-4">
                                    <div class="card child-card h-100">
                                        <div class="card-body">
                                            <div class="d-flex align-items-center mb-3">
                                                <div class="flex-shrink-0">
                                                    <i class="fas fa-child text-primary" style="font-size: 2rem;"></i>
                                                </div>
                                                <div class="flex-grow-1 ms-3">
                                                    <h5 class="mb-1"><?php echo htmlspecialchars($child['first_name'] . ' ' . $child['last_name']); ?></h5>
                                                    <p class="text-muted mb-0">Age: <?php echo $child['age']; ?> years</p>
                                                </div>
                                            </div>
                                            
                                            <div class="row mb-3">
                                                <div class="col-6">
                                                    <small class="text-muted">Gender</small>
                                                    <div><?php echo htmlspecialchars($child['gender'] ?? 'Not specified'); ?></div>
                                                </div>
                                                <div class="col-6">
                                                    <small class="text-muted">Blood Type</small>
                                                    <div><?php echo htmlspecialchars($child['blood_type'] ?? 'Not specified'); ?></div>
                                                </div>
                                            </div>
                                            
                                            <div class="mb-3">
                                                <small class="text-muted">Parent</small>
                                                <div><?php echo htmlspecialchars($child['parent_name'] ?? 'Not specified'); ?></div>
                                            </div>
                                            
                                            <div class="mb-3">
                                                <small class="text-muted">Contact</small>
                                                <div><?php echo htmlspecialchars($child['parent_phone'] ?? 'Not specified'); ?></div>
                                            </div>
                                            
                                            <?php if (!empty($child['allergies'])): ?>
                                                <div class="mb-3">
                                                    <small class="text-muted">Allergies</small>
                                                    <div class="text-warning"><?php echo htmlspecialchars($child['allergies']); ?></div>
                                                </div>
                                            <?php endif; ?>
                                            
                                            <?php if (!empty($child['medical_conditions'])): ?>
                                                <div class="mb-3">
                                                    <small class="text-muted">Medical Conditions</small>
                                                    <div class="text-info"><?php echo htmlspecialchars($child['medical_conditions']); ?></div>
                                                </div>
                                            <?php endif; ?>
                                            
                                            <div class="d-flex justify-content-between align-items-center">
                                                <span class="badge bg-<?php echo $child['status'] === 'active' ? 'success' : 'secondary'; ?>">
                                                    <?php echo ucfirst($child['status']); ?>
                                                </span>
                                                <button class="btn btn-sm btn-outline-primary" onclick="viewChildDetails(<?php echo $child['id']; ?>)">
                                                    <i class="fas fa-eye me-1"></i>View Details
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
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function viewChildDetails(childId) {
            // Implement child details view functionality
            alert('View details for child ID: ' + childId);
        }
    </script>
</body>
</html> 