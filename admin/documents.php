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
$page_title = 'Document Management';
$page_description = 'Manage important documents, forms, and files for the daycare';
$page_icon = 'fas fa-file-alt';

// Include header
include 'includes/header.php';

// Handle form submissions
$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (isset($_POST['action'])) {
            switch ($_POST['action']) {
                case 'upload_document':
                    $upload_dir = 'uploads/documents/';
                    if (!is_dir($upload_dir)) {
                        mkdir($upload_dir, 0755, true);
                    }
                    
                    $file = $_FILES['document_file'];
                    $file_name = time() . '_' . $file['name'];
                    $file_path = $upload_dir . $file_name;
                    
                    if (move_uploaded_file($file['tmp_name'], $file_path)) {
                        $stmt = $pdo->prepare("INSERT INTO documents (title, description, file_path, file_name, document_type, category, uploaded_by, status) VALUES (?, ?, ?, ?, ?, ?, ?, 'active')");
                        $stmt->execute([
                            $_POST['title'],
                            $_POST['description'] ?: null,
                            $file_path,
                            $file['name'],
                            $_POST['document_type'],
                            $_POST['category'],
                            $_SESSION['admin_id']
                        ]);
                        $message = 'Document uploaded successfully!';
                        $message_type = 'success';
                    } else {
                        $message = 'Error uploading file!';
                        $message_type = 'danger';
                    }
                    break;
                    
                case 'update_document':
                    $stmt = $pdo->prepare("UPDATE documents SET title = ?, description = ?, document_type = ?, category = ?, status = ? WHERE id = ?");
                    $stmt->execute([
                        $_POST['title'],
                        $_POST['description'] ?: null,
                        $_POST['document_type'],
                        $_POST['category'],
                        $_POST['status'],
                        $_POST['document_id']
                    ]);
                    $message = 'Document updated successfully!';
                    $message_type = 'success';
                    break;
                    
                case 'delete_document':
                    // Get file path before deleting
                    $stmt = $pdo->prepare("SELECT file_path FROM documents WHERE id = ?");
                    $stmt->execute([$_POST['document_id']]);
                    $document = $stmt->fetch();
                    
                    if ($document && file_exists($document['file_path'])) {
                        unlink($document['file_path']);
                    }
                    
                    $stmt = $pdo->prepare("DELETE FROM documents WHERE id = ?");
                    $stmt->execute([$_POST['document_id']]);
                    $message = 'Document deleted successfully!';
                    $message_type = 'success';
                    break;
            }
        }
    } catch(PDOException $e) {
        $message = 'Error: ' . $e->getMessage();
        $message_type = 'danger';
    }
}

// Get documents data with filters
$search = $_GET['search'] ?? '';
$category_filter = $_GET['category'] ?? '';
$type_filter = $_GET['type'] ?? '';
$status_filter = $_GET['status'] ?? '';

$where_conditions = ["1=1"];
$params = [];

if ($search) {
    $where_conditions[] = "(d.title LIKE ? OR d.description LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($category_filter) {
    $where_conditions[] = "d.category = ?";
    $params[] = $category_filter;
}

if ($type_filter) {
    $where_conditions[] = "d.document_type = ?";
    $params[] = $type_filter;
}

if ($status_filter) {
    $where_conditions[] = "d.status = ?";
    $params[] = $status_filter;
}

$where_clause = implode(' AND ', $where_conditions);

try {
    $stmt = $pdo->prepare("SELECT d.*, a.username as uploaded_by_name FROM documents d LEFT JOIN admins a ON d.uploaded_by = a.id WHERE $where_clause ORDER BY d.created_at DESC");
    $stmt->execute($params);
    $documents = $stmt->fetchAll();
} catch(PDOException $e) {
    $documents = [];
    $message = 'Error loading documents: ' . $e->getMessage();
    $message_type = 'danger';
}

// Get document statistics
$stmt = $pdo->query("SELECT 
    COUNT(*) as total_documents,
    COUNT(CASE WHEN status = 'active' THEN 1 END) as active_documents,
    COUNT(CASE WHEN document_type = 'form' THEN 1 END) as forms,
    COUNT(CASE WHEN document_type = 'policy' THEN 1 END) as policies
    FROM documents");
$document_stats = $stmt->fetch();

// Get categories and types for filters
$stmt = $pdo->query("SELECT DISTINCT category FROM documents WHERE category IS NOT NULL ORDER BY category");
$categories = $stmt->fetchAll();

$stmt = $pdo->query("SELECT DISTINCT document_type FROM documents ORDER BY document_type");
$document_types = $stmt->fetchAll();
?>

<!-- Page Actions -->
<?php
$page_actions = '
<div class="d-flex gap-2">
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#uploadDocumentModal">
        <i class="fas fa-upload me-1"></i>Upload Document
    </button>
    <button class="btn btn-outline-secondary" onclick="exportDocuments()">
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
            <i class="fas fa-file-alt"></i>
            <h3><?php echo $document_stats['total_documents']; ?></h3>
            <p>Total Documents</p>
        </div>
    </div>
    <div class="col-md-3 col-sm-6 mb-3">
        <div class="metric-card success">
            <i class="fas fa-check-circle"></i>
            <h3><?php echo $document_stats['active_documents']; ?></h3>
            <p>Active Documents</p>
        </div>
    </div>
    <div class="col-md-3 col-sm-6 mb-3">
        <div class="metric-card info">
            <i class="fas fa-clipboard-list"></i>
            <h3><?php echo $document_stats['forms']; ?></h3>
            <p>Forms</p>
        </div>
    </div>
    <div class="col-md-3 col-sm-6 mb-3">
        <div class="metric-card warning">
            <i class="fas fa-gavel"></i>
            <h3><?php echo $document_stats['policies']; ?></h3>
            <p>Policies</p>
        </div>
    </div>
</div>

<!-- Filters and Search -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" class="row g-3">
            <div class="col-md-3">
                <input type="text" name="search" class="form-control" placeholder="Search documents..." value="<?php echo htmlspecialchars($search); ?>">
            </div>
            <div class="col-md-2">
                <select name="category" class="form-select">
                    <option value="">All Categories</option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?php echo htmlspecialchars($category['category']); ?>" <?php echo $category_filter === $category['category'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($category['category']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <select name="type" class="form-select">
                    <option value="">All Types</option>
                    <?php foreach ($document_types as $type): ?>
                        <option value="<?php echo htmlspecialchars($type['document_type']); ?>" <?php echo $type_filter === $type['document_type'] ? 'selected' : ''; ?>>
                            <?php echo ucfirst(htmlspecialchars($type['document_type'])); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <select name="status" class="form-select">
                    <option value="">All Status</option>
                    <option value="active" <?php echo $status_filter === 'active' ? 'selected' : ''; ?>>Active</option>
                    <option value="archived" <?php echo $status_filter === 'archived' ? 'selected' : ''; ?>>Archived</option>
                </select>
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-primary me-2">
                    <i class="fas fa-search me-1"></i>Filter
                </button>
                <a href="documents.php" class="btn btn-outline-secondary">
                    <i class="fas fa-times me-1"></i>Clear
                </a>
            </div>
        </form>
    </div>
</div>

<!-- Documents Table -->
<div class="card">
    <div class="card-header">
        <h5 class="mb-0">
            <i class="fas fa-file-alt text-primary me-2"></i>
            Documents
        </h5>
    </div>
    <div class="card-body">
        <?php if (empty($documents)): ?>
            <div class="text-center py-4">
                <i class="fas fa-folder-open fa-3x text-muted mb-3"></i>
                <h5 class="text-muted">No documents found</h5>
                <p class="text-muted">Start by uploading a new document or check your filters.</p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover" id="documentsTable">
                    <thead>
                        <tr>
                            <th>Title</th>
                            <th>Type</th>
                            <th>Category</th>
                            <th>File</th>
                            <th>Status</th>
                            <th>Uploaded By</th>
                            <th>Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($documents as $doc): ?>
                            <tr>
                                <td>
                                    <strong><?php echo htmlspecialchars($doc['title']); ?></strong>
                                    <?php if ($doc['description']): ?>
                                        <br><small class="text-muted"><?php echo htmlspecialchars($doc['description']); ?></small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge bg-info"><?php echo ucfirst($doc['document_type']); ?></span>
                                </td>
                                <td>
                                    <?php echo htmlspecialchars($doc['category']); ?>
                                </td>
                                <td>
                                    <a href="<?php echo htmlspecialchars($doc['file_path']); ?>" target="_blank" class="btn btn-sm btn-outline-primary">
                                        <i class="fas fa-download me-1"></i><?php echo htmlspecialchars($doc['file_name']); ?>
                                    </a>
                                </td>
                                <td>
                                    <?php if ($doc['status'] === 'active'): ?>
                                        <span class="badge bg-success">Active</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">Archived</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php echo htmlspecialchars($doc['uploaded_by_name'] ?? 'Admin'); ?>
                                </td>
                                <td>
                                    <?php echo date('M j, Y', strtotime($doc['created_at'])); ?>
                                    <br><small class="text-muted"><?php echo date('g:i A', strtotime($doc['created_at'])); ?></small>
                                </td>
                                <td>
                                    <div class="btn-group" role="group">
                                        <button class="btn btn-sm btn-outline-primary" onclick="editDocument(<?php echo (int)$doc['id']; ?>, '<?php echo htmlspecialchars($doc['title']); ?>', '<?php echo htmlspecialchars($doc['document_type']); ?>', '<?php echo htmlspecialchars($doc['category']); ?>', '<?php echo htmlspecialchars($doc['status']); ?>', '<?php echo htmlspecialchars($doc['description']); ?>')">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button class="btn btn-sm btn-outline-danger" onclick="deleteDocument(<?php echo (int)$doc['id']; ?>, '<?php echo htmlspecialchars($doc['title']); ?>')">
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

<!-- Upload Document Modal -->
<div class="modal fade" id="uploadDocumentModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="fas fa-upload text-primary me-2"></i>
                    Upload Document
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" enctype="multipart/form-data">
                <div class="modal-body">
                    <input type="hidden" name="action" value="upload_document">
                    
                    <div class="mb-3">
                        <label class="form-label">Document Title *</label>
                        <input type="text" name="title" class="form-control" required>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Document Type *</label>
                                <select name="document_type" class="form-select" required>
                                    <option value="">Select Type</option>
                                    <option value="form">Form</option>
                                    <option value="policy">Policy</option>
                                    <option value="contract">Contract</option>
                                    <option value="manual">Manual</option>
                                    <option value="other">Other</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Category</label>
                                <input type="text" name="category" class="form-control" placeholder="e.g., Enrollment, Staff, etc.">
                            </div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea name="description" class="form-control" rows="3" placeholder="Brief description of the document..."></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">File *</label>
                        <input type="file" name="document_file" class="form-control" required accept=".pdf,.doc,.docx,.txt,.jpg,.jpeg,.png">
                        <small class="text-muted">Supported formats: PDF, DOC, DOCX, TXT, JPG, PNG (Max 10MB)</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-upload me-1"></i>Upload Document
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Document Modal -->
<div class="modal fade" id="editDocumentModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="fas fa-edit text-primary me-2"></i>
                    Edit Document
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="action" value="update_document">
                    <input type="hidden" name="document_id" id="editDocumentId">
                    
                    <div class="mb-3">
                        <label class="form-label">Document Title *</label>
                        <input type="text" name="title" class="form-control" id="editTitle" required>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Document Type *</label>
                                <select name="document_type" class="form-select" id="editDocumentType" required>
                                    <option value="form">Form</option>
                                    <option value="policy">Policy</option>
                                    <option value="contract">Contract</option>
                                    <option value="manual">Manual</option>
                                    <option value="other">Other</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Category</label>
                                <input type="text" name="category" class="form-control" id="editCategory">
                            </div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea name="description" class="form-control" id="editDescription" rows="3"></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Status</label>
                        <select name="status" class="form-select" id="editStatus">
                            <option value="active">Active</option>
                            <option value="archived">Archived</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save me-1"></i>Update Document
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php
// Page-specific scripts
$page_scripts = '
<script>
    function editDocument(documentId, title, documentType, category, status, description) {
        document.getElementById("editDocumentId").value = documentId;
        document.getElementById("editTitle").value = title;
        document.getElementById("editDocumentType").value = documentType;
        document.getElementById("editCategory").value = category;
        document.getElementById("editStatus").value = status;
        document.getElementById("editDescription").value = description;
        
        const modal = new bootstrap.Modal(document.getElementById("editDocumentModal"));
        modal.show();
    }
    
    function deleteDocument(documentId, title) {
        AdminUtils.confirmAction("Are you sure you want to delete the document \'" + title + "\'? This action cannot be undone.", function() {
            const form = document.createElement("form");
            form.method = "POST";
            form.innerHTML = "<input type=\\"hidden\\" name=\\"action\\" value=\\"delete_document\\"><input type=\\"hidden\\" name=\\"document_id\\" value=\\"" + documentId + "\\">";
            document.body.appendChild(form);
            form.submit();
        });
    }
    
    function exportDocuments() {
        AdminUtils.exportTableToCSV("documentsTable", "documents_data.csv");
    }
</script>
';

// Include footer
include 'includes/footer.php';
?> 