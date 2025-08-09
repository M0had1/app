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

// Generate sample documents
function generateDocuments() {
    return [
        [
            'id' => 1,
            'title' => 'Parent Handbook 2024',
            'type' => 'handbook',
            'category' => 'General',
            'date' => '2024-01-15',
            'size' => '2.5 MB',
            'format' => 'PDF',
            'description' => 'Complete parent handbook with all policies and procedures',
            'downloads' => 45
        ],
        [
            'id' => 2,
            'title' => 'Enrollment Form',
            'type' => 'form',
            'category' => 'Enrollment',
            'date' => '2024-01-10',
            'size' => '1.2 MB',
            'format' => 'PDF',
            'description' => 'Official enrollment form for new children',
            'downloads' => 23
        ],
        [
            'id' => 3,
            'title' => 'Medical Authorization Form',
            'type' => 'form',
            'category' => 'Health',
            'date' => '2024-01-08',
            'size' => '0.8 MB',
            'format' => 'PDF',
            'description' => 'Medical authorization and emergency contact form',
            'downloads' => 67
        ],
        [
            'id' => 4,
            'title' => 'Monthly Newsletter - December 2024',
            'type' => 'newsletter',
            'category' => 'Newsletter',
            'date' => '2024-12-01',
            'size' => '1.5 MB',
            'format' => 'PDF',
            'description' => 'Monthly newsletter with updates and upcoming events',
            'downloads' => 89
        ],
        [
            'id' => 5,
            'title' => 'Holiday Schedule 2024-2025',
            'type' => 'schedule',
            'category' => 'Schedule',
            'date' => '2024-11-15',
            'size' => '0.5 MB',
            'format' => 'PDF',
            'description' => 'Complete holiday and closure schedule',
            'downloads' => 156
        ],
        [
            'id' => 6,
            'title' => 'Emergency Contact Form',
            'type' => 'form',
            'category' => 'Emergency',
            'date' => '2024-01-05',
            'size' => '0.6 MB',
            'format' => 'PDF',
            'description' => 'Emergency contact information form',
            'downloads' => 34
        ],
        [
            'id' => 7,
            'title' => 'Photo Release Form',
            'type' => 'form',
            'category' => 'Media',
            'date' => '2024-01-12',
            'size' => '0.4 MB',
            'format' => 'PDF',
            'description' => 'Photo and media release authorization',
            'downloads' => 28
        ],
        [
            'id' => 8,
            'title' => 'Curriculum Overview 2024',
            'type' => 'curriculum',
            'category' => 'Education',
            'date' => '2024-01-20',
            'size' => '3.2 MB',
            'format' => 'PDF',
            'description' => 'Complete curriculum overview for all age groups',
            'downloads' => 78
        ]
    ];
}

$documents = generateDocuments();
$categories = array_unique(array_column($documents, 'category'));
$types = array_unique(array_column($documents, 'type'));

// Filter documents
$selectedCategory = $_GET['category'] ?? '';
$selectedType = $_GET['type'] ?? '';

if ($selectedCategory) {
    $documents = array_filter($documents, function($doc) use ($selectedCategory) {
        return $doc['category'] === $selectedCategory;
    });
}

if ($selectedType) {
    $documents = array_filter($documents, function($doc) use ($selectedType) {
        return $doc['type'] === $selectedType;
    });
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Documents - Parent Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .sidebar {
            min-height: 100vh;
            background: #2c3e50;
        }
        .sidebar .nav-link {
            color: #ecf0f1;
            padding: 15px 20px;
            border-radius: 0;
        }
        .sidebar .nav-link:hover {
            background: #34495e;
            color: white;
        }
        .sidebar .nav-link.active {
            background: #3498db;
            color: white;
        }
        .main-content {
            background: #f8f9fa;
            min-height: 100vh;
        }
        .document-card {
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            transition: transform 0.2s;
        }
        .document-card:hover {
            transform: translateY(-2px);
        }
        .document-icon {
            width: 60px;
            height: 60px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            color: white;
        }
        .type-handbook { background: #3498db; }
        .type-form { background: #2ecc71; }
        .type-newsletter { background: #f39c12; }
        .type-schedule { background: #e74c3c; }
        .type-curriculum { background: #9b59b6; }
        .filter-badge {
            cursor: pointer;
            transition: all 0.2s;
        }
        .filter-badge:hover {
            transform: scale(1.05);
        }
        .filter-badge.active {
            background: #3498db !important;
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
                        <a class="nav-link" href="messages.php">
                            <i class="fas fa-envelope me-2"></i> Messages
                        </a>
                        <a class="nav-link active" href="documents.php">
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
                            <h2>Documents & Forms</h2>
                            <p class="text-muted">Download important daycare documents and forms</p>
                        </div>
                        <div>
                            <span class="badge bg-primary fs-6"><?php echo count($documents); ?> Documents</span>
                        </div>
                    </div>

                    <!-- Filters -->
                    <div class="card mb-4">
                        <div class="card-header">
                            <h5 class="mb-0">Filter Documents</h5>
                        </div>
                        <div class="card-body">
                            <div class="mb-3">
                                <h6>Categories:</h6>
                                <div class="d-flex flex-wrap gap-2">
                                    <span class="badge bg-secondary filter-badge <?php echo empty($selectedCategory) ? 'active' : ''; ?>" 
                                          onclick="filterByCategory('')">All Categories</span>
                                    <?php foreach ($categories as $category): ?>
                                        <span class="badge bg-secondary filter-badge <?php echo $selectedCategory === $category ? 'active' : ''; ?>" 
                                              onclick="filterByCategory('<?php echo $category; ?>')"><?php echo $category; ?></span>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            <div>
                                <h6>Types:</h6>
                                <div class="d-flex flex-wrap gap-2">
                                    <span class="badge bg-secondary filter-badge <?php echo empty($selectedType) ? 'active' : ''; ?>" 
                                          onclick="filterByType('')">All Types</span>
                                    <?php foreach ($types as $type): ?>
                                        <span class="badge bg-secondary filter-badge <?php echo $selectedType === $type ? 'active' : ''; ?>" 
                                              onclick="filterByType('<?php echo $type; ?>')"><?php echo ucfirst($type); ?></span>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Documents Grid -->
                    <div class="row">
                        <?php if (empty($documents)): ?>
                            <div class="col-12">
                                <div class="text-center py-5">
                                    <i class="fas fa-file-alt text-muted" style="font-size: 4rem;"></i>
                                    <h4 class="mt-3 text-muted">No Documents Found</h4>
                                    <p class="text-muted">No documents match your current filters.</p>
                                </div>
                            </div>
                        <?php else: ?>
                            <?php foreach ($documents as $document): ?>
                                <div class="col-lg-6 col-xl-4 mb-4">
                                    <div class="document-card p-4">
                                        <div class="d-flex align-items-start mb-3">
                                            <div class="document-icon type-<?php echo $document['type']; ?> me-3">
                                                <i class="fas fa-<?php 
                                                    echo $document['type'] === 'handbook' ? 'book' : 
                                                        ($document['type'] === 'form' ? 'file-alt' : 
                                                        ($document['type'] === 'newsletter' ? 'newspaper' : 
                                                        ($document['type'] === 'schedule' ? 'calendar' : 'graduation-cap'))); 
                                                ?>"></i>
                                            </div>
                                            <div class="flex-grow-1">
                                                <h6 class="mb-1"><?php echo htmlspecialchars($document['title']); ?></h6>
                                                <div class="d-flex gap-2 mb-2">
                                                    <span class="badge bg-info"><?php echo $document['category']; ?></span>
                                                    <span class="badge bg-secondary"><?php echo ucfirst($document['type']); ?></span>
                                                </div>
                                                <p class="text-muted small mb-2"><?php echo htmlspecialchars($document['description']); ?></p>
                                                <div class="d-flex justify-content-between align-items-center">
                                                    <small class="text-muted">
                                                        <i class="fas fa-download me-1"></i><?php echo $document['downloads']; ?> downloads
                                                    </small>
                                                    <small class="text-muted">
                                                        <?php echo $document['size']; ?> • <?php echo $document['format']; ?>
                                                    </small>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="d-flex justify-content-between align-items-center">
                                            <small class="text-muted">
                                                <i class="fas fa-calendar me-1"></i>
                                                <?php echo date('M j, Y', strtotime($document['date'])); ?>
                                            </small>
                                            <button class="btn btn-primary btn-sm" onclick="downloadDocument(<?php echo $document['id']; ?>)">
                                                <i class="fas fa-download me-1"></i>Download
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>

                    <!-- Quick Actions -->
                    <div class="card mt-4">
                        <div class="card-header">
                            <h5 class="mb-0">Quick Actions</h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-3 mb-2">
                                    <button class="btn btn-outline-primary w-100" onclick="filterByType('form')">
                                        <i class="fas fa-file-alt me-2"></i>View Forms
                                    </button>
                                </div>
                                <div class="col-md-3 mb-2">
                                    <button class="btn btn-outline-success w-100" onclick="filterByCategory('Schedule')">
                                        <i class="fas fa-calendar me-2"></i>View Schedules
                                    </button>
                                </div>
                                <div class="col-md-3 mb-2">
                                    <button class="btn btn-outline-info w-100" onclick="filterByType('handbook')">
                                        <i class="fas fa-book me-2"></i>View Handbook
                                    </button>
                                </div>
                                <div class="col-md-3 mb-2">
                                    <button class="btn btn-outline-warning w-100" onclick="requestDocument()">
                                        <i class="fas fa-plus me-2"></i>Request Document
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
        function filterByCategory(category) {
            const url = new URL(window.location);
            if (category) {
                url.searchParams.set('category', category);
            } else {
                url.searchParams.delete('category');
            }
            window.location.href = url.toString();
        }

        function filterByType(type) {
            const url = new URL(window.location);
            if (type) {
                url.searchParams.set('type', type);
            } else {
                url.searchParams.delete('type');
            }
            window.location.href = url.toString();
        }

        function downloadDocument(documentId) {
            // In a real app, this would trigger a file download
            alert('Downloading document ' + documentId + '...');
        }

        function requestDocument() {
            // In a real app, this would open a form to request a document
            alert('Document request feature would open here...');
        }
    </script>
</body>
</html> 