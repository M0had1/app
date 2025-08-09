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

// Generate sample documents
function generateDocuments() {
    return [
        [
            'id' => 1,
            'title' => 'Employee Handbook',
            'category' => 'Policy',
            'description' => 'Complete employee handbook with all policies and procedures',
            'file_size' => '2.5 MB',
            'file_type' => 'PDF',
            'upload_date' => '2024-01-15',
            'downloads' => 45,
            'icon' => 'fas fa-book'
        ],
        [
            'id' => 2,
            'title' => 'Daily Activity Log Template',
            'category' => 'Forms',
            'description' => 'Template for logging daily activities and observations',
            'file_size' => '150 KB',
            'file_type' => 'DOCX',
            'upload_date' => '2024-01-10',
            'downloads' => 23,
            'icon' => 'fas fa-clipboard-list'
        ],
        [
            'id' => 3,
            'title' => 'Emergency Procedures',
            'category' => 'Safety',
            'description' => 'Emergency procedures and contact information',
            'file_size' => '800 KB',
            'file_type' => 'PDF',
            'upload_date' => '2024-01-05',
            'downloads' => 67,
            'icon' => 'fas fa-exclamation-triangle'
        ],
        [
            'id' => 4,
            'title' => 'Curriculum Guidelines',
            'category' => 'Education',
            'description' => 'Age-appropriate curriculum guidelines and learning objectives',
            'file_size' => '1.2 MB',
            'file_type' => 'PDF',
            'upload_date' => '2024-01-08',
            'downloads' => 34,
            'icon' => 'fas fa-graduation-cap'
        ],
        [
            'id' => 5,
            'title' => 'Incident Report Form',
            'category' => 'Forms',
            'description' => 'Form for reporting incidents and accidents',
            'file_size' => '200 KB',
            'file_type' => 'PDF',
            'upload_date' => '2024-01-12',
            'downloads' => 12,
            'icon' => 'fas fa-exclamation-circle'
        ],
        [
            'id' => 6,
            'title' => 'Health & Safety Checklist',
            'category' => 'Safety',
            'description' => 'Daily health and safety inspection checklist',
            'file_size' => '300 KB',
            'file_type' => 'DOCX',
            'upload_date' => '2024-01-03',
            'downloads' => 89,
            'icon' => 'fas fa-shield-alt'
        ],
        [
            'id' => 7,
            'title' => 'Parent Communication Log',
            'category' => 'Forms',
            'description' => 'Template for logging parent communications',
            'file_size' => '180 KB',
            'file_type' => 'DOCX',
            'upload_date' => '2024-01-07',
            'downloads' => 28,
            'icon' => 'fas fa-comments'
        ],
        [
            'id' => 8,
            'title' => 'Staff Training Materials',
            'category' => 'Training',
            'description' => 'Training materials for new staff orientation',
            'file_size' => '3.1 MB',
            'file_type' => 'PDF',
            'upload_date' => '2024-01-01',
            'downloads' => 56,
            'icon' => 'fas fa-chalkboard-teacher'
        ]
    ];
}

$documents = generateDocuments();

// Get categories
$categories = array_unique(array_column($documents, 'category'));

// Filter by category
$selectedCategory = $_GET['category'] ?? '';
$filteredDocuments = $selectedCategory ? array_filter($documents, function($doc) use ($selectedCategory) {
    return $doc['category'] === $selectedCategory;
}) : $documents;

// Search functionality
$searchTerm = $_GET['search'] ?? '';
if ($searchTerm) {
    $filteredDocuments = array_filter($filteredDocuments, function($doc) use ($searchTerm) {
        return stripos($doc['title'], $searchTerm) !== false || 
               stripos($doc['description'], $searchTerm) !== false;
    });
}

// Handle document update
$documentUpdateMessage = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_document'])) {
    $id = $_POST['document_id'];
    $title = $_POST['title'];
    $description = $_POST['description'];
    $category = $_POST['category'];
    $file_type = $_POST['file_type'];
    $file_size = $_POST['file_size'];
    try {
        $stmt = $pdo->prepare("UPDATE documents SET title=?, description=?, category=?, file_type=?, file_size=? WHERE id=?");
        $stmt->execute([$title, $description, $category, $file_type, $file_size, $id]);
        $documentUpdateMessage = '<div class="alert alert-success">Document updated successfully!</div>';
    } catch (Exception $e) {
        $documentUpdateMessage = '<div class="alert alert-danger">Error updating document: ' . htmlspecialchars($e->getMessage()) . '</div>';
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Documents - Staff Portal</title>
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
        .document-card {
            background: #fff;
            border-radius: 18px;
            box-shadow: 0 2px 10px rgba(102,126,234,0.08);
            transition: transform 0.3s cubic-bezier(.4,2,.6,1), box-shadow 0.3s;
            animation: fadeInUp 1.1s;
        }
        .document-card:hover {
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
                        <a class="nav-link" href="messages.php">
                            <i class="fas fa-envelope me-2"></i> Messages
                        </a>
                        <a class="nav-link" href="schedule.php">
                            <i class="fas fa-calendar me-2"></i> My Schedule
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
                            <p class="text-muted">Access important daycare documents and forms</p>
                        </div>
                        <div class="d-flex gap-2">
                            <button class="btn btn-outline-primary" onclick="uploadDocument()">
                                <i class="fas fa-upload me-2"></i>Upload Document
                            </button>
                            <button class="btn btn-primary" onclick="createDocument()">
                                <i class="fas fa-plus me-2"></i>Create New
                            </button>
                        </div>
                    </div>

                    <!-- Search and Filter -->
                    <div class="card mb-4">
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <form method="GET" class="d-flex">
                                        <input type="text" class="form-control me-2" name="search" 
                                               placeholder="Search documents..." value="<?php echo htmlspecialchars($searchTerm); ?>">
                                        <button type="submit" class="btn btn-primary">
                                            <i class="fas fa-search"></i>
                                        </button>
                                    </form>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <select class="form-control" onchange="filterByCategory(this.value)">
                                        <option value="">All Categories</option>
                                        <?php foreach ($categories as $category): ?>
                                            <option value="<?php echo $category; ?>" 
                                                    <?php echo $selectedCategory === $category ? 'selected' : ''; ?>>
                                                <?php echo $category; ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Statistics -->
                    <div class="row mb-4">
                        <div class="col-md-3 mb-3">
                            <div class="document-card p-3 text-center">
                                <i class="fas fa-file-alt text-primary" style="font-size: 2rem;"></i>
                                <h4 class="mt-2"><?php echo count($documents); ?></h4>
                                <p class="text-muted mb-0">Total Documents</p>
                            </div>
                        </div>
                        <div class="col-md-3 mb-3">
                            <div class="document-card p-3 text-center">
                                <i class="fas fa-download text-success" style="font-size: 2rem;"></i>
                                <h4 class="mt-2"><?php echo array_sum(array_column($documents, 'downloads')); ?></h4>
                                <p class="text-muted mb-0">Total Downloads</p>
                            </div>
                        </div>
                        <div class="col-md-3 mb-3">
                            <div class="document-card p-3 text-center">
                                <i class="fas fa-folder text-warning" style="font-size: 2rem;"></i>
                                <h4 class="mt-2"><?php echo count($categories); ?></h4>
                                <p class="text-muted mb-0">Categories</p>
                            </div>
                        </div>
                        <div class="col-md-3 mb-3">
                            <div class="document-card p-3 text-center">
                                <i class="fas fa-clock text-info" style="font-size: 2rem;"></i>
                                <h4 class="mt-2"><?php echo count(array_filter($documents, function($doc) {
                                    return strtotime($doc['upload_date']) > strtotime('-7 days');
                                })); ?></h4>
                                <p class="text-muted mb-0">Recent Uploads</p>
                            </div>
                        </div>
                    </div>

                    <!-- Documents List -->
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">
                                <i class="fas fa-list me-2"></i>
                                Documents (<?php echo count($filteredDocuments); ?>)
                            </h5>
                        </div>
                        <div class="card-body">
                            <?php if (empty($filteredDocuments)): ?>
                                <div class="text-center py-5">
                                    <i class="fas fa-file-alt text-muted" style="font-size: 4rem;"></i>
                                    <h4 class="mt-3 text-muted">No Documents Found</h4>
                                    <p class="text-muted">Try adjusting your search or filter criteria.</p>
                                </div>
                            <?php else: ?>
                                <div class="row">
                                    <?php foreach ($filteredDocuments as $document): ?>
                                        <div class="col-lg-6 mb-4">
                                            <div class="document-card p-4">
                                                <div class="d-flex align-items-start">
                                                    <div class="file-icon icon-<?php echo strtolower($document['file_type']); ?> me-3">
                                                        <i class="<?php echo $document['icon']; ?>"></i>
                                                    </div>
                                                    <div class="flex-grow-1">
                                                        <div class="d-flex justify-content-between align-items-start mb-2">
                                                            <h6 class="mb-1"><?php echo htmlspecialchars($document['title']); ?></h6>
                                                            <span class="category-badge category-<?php echo strtolower($document['category']); ?>">
                                                                <?php echo $document['category']; ?>
                                                            </span>
                                                        </div>
                                                        <p class="text-muted mb-2"><?php echo htmlspecialchars($document['description']); ?></p>
                                                        <div class="d-flex justify-content-between align-items-center">
                                                            <div>
                                                                <small class="text-muted">
                                                                    <i class="fas fa-file me-1"></i>
                                                                    <?php echo $document['file_type']; ?> • 
                                                                    <?php echo $document['file_size']; ?>
                                                                </small>
                                                                <br>
                                                                <small class="text-muted">
                                                                    <i class="fas fa-calendar me-1"></i>
                                                                    <?php echo date('M j, Y', strtotime($document['upload_date'])); ?>
                                                                </small>
                                                            </div>
                                                            <div class="d-flex gap-2">
                                                                <button class="btn btn-sm btn-outline-primary" onclick="downloadDocument(<?php echo $document['id']; ?>)">
                                                                    <i class="fas fa-download"></i>
                                                                </button>
                                                                <button class="btn btn-sm btn-outline-info" onclick="previewDocument(<?php echo $document['id']; ?>)">
                                                                    <i class="fas fa-eye"></i>
                                                                </button>
                                                                <button class="btn btn-sm btn-outline-secondary" onclick="shareDocument(<?php echo $document['id']; ?>)">
                                                                    <i class="fas fa-share"></i>
                                                                </button>
                                                                <button class="btn btn-sm btn-outline-warning" onclick="editDocument(<?php echo $document['id']; ?>)">
                                                                    <i class="fas fa-edit"></i>
                                                                </button>
                                                            </div>
                                                        </div>
                                                        <div class="mt-2">
                                                            <small class="text-muted">
                                                                <i class="fas fa-download me-1"></i>
                                                                <?php echo $document['downloads']; ?> downloads
                                                            </small>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Quick Access -->
                    <div class="card mt-4">
                        <div class="card-header">
                            <h5 class="mb-0">Quick Access</h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-3 mb-2">
                                    <button class="btn btn-outline-primary w-100" onclick="quickAccess('handbook')">
                                        <i class="fas fa-book me-2"></i>Employee Handbook
                                    </button>
                                </div>
                                <div class="col-md-3 mb-2">
                                    <button class="btn btn-outline-success w-100" onclick="quickAccess('emergency')">
                                        <i class="fas fa-exclamation-triangle me-2"></i>Emergency Procedures
                                    </button>
                                </div>
                                <div class="col-md-3 mb-2">
                                    <button class="btn btn-outline-warning w-100" onclick="quickAccess('incident')">
                                        <i class="fas fa-exclamation-circle me-2"></i>Incident Report
                                    </button>
                                </div>
                                <div class="col-md-3 mb-2">
                                    <button class="btn btn-outline-info w-100" onclick="quickAccess('checklist')">
                                        <i class="fas fa-shield-alt me-2"></i>Safety Checklist
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Edit Document Modal -->
    <div class="modal fade" id="editDocumentModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Document</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" id="editDocumentForm">
                    <div class="modal-body">
                        <input type="hidden" name="document_id" id="editDocumentId">
                        <div class="mb-3">
                            <label class="form-label">Title</label>
                            <input type="text" class="form-control" name="title" id="editDocumentTitle" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <textarea class="form-control" name="description" id="editDocumentDescription" rows="2" required></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Category</label>
                            <input type="text" class="form-control" name="category" id="editDocumentCategory" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">File Type</label>
                            <input type="text" class="form-control" name="file_type" id="editDocumentFileType" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">File Size</label>
                            <input type="text" class="form-control" name="file_size" id="editDocumentFileSize" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="update_document" class="btn btn-primary">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <?php if (!empty($documentUpdateMessage)) echo $documentUpdateMessage; ?>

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

        function downloadDocument(documentId) {
            // In a real app, this would trigger a download
            alert('Downloading document ' + documentId);
        }

        function previewDocument(documentId) {
            // In a real app, this would open a preview modal
            alert('Previewing document ' + documentId);
        }

        function shareDocument(documentId) {
            // In a real app, this would open a share dialog
            alert('Sharing document ' + documentId);
        }

        function uploadDocument() {
            // In a real app, this would open an upload form
            alert('Opening document upload form...');
        }

        function createDocument() {
            // In a real app, this would open a document creation form
            alert('Opening document creation form...');
        }

        function quickAccess(type) {
            const documents = {
                'handbook': 1,
                'emergency': 3,
                'incident': 5,
                'checklist': 6
            };
            
            if (documents[type]) {
                downloadDocument(documents[type]);
            }
        }

        function editDocument(documentId) {
            const document = <?php echo json_encode($documents); ?>.find(d => d.id == documentId);
            if (!document) return;
            document.getElementById('editDocumentId').value = document.id;
            document.getElementById('editDocumentTitle').value = document.title;
            document.getElementById('editDocumentDescription').value = document.description;
            document.getElementById('editDocumentCategory').value = document.category;
            document.getElementById('editDocumentFileType').value = document.file_type;
            document.getElementById('editDocumentFileSize').value = document.file_size;
            var modal = new bootstrap.Modal(document.getElementById('editDocumentModal'));
            modal.show();
        }
    </script>
</body>
</html> 