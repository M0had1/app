<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Database configuration
$host = 'localhost';
$dbname = 'daycare_db';
$username = 'root';
$password = '';

$message = '';
$message_type = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Handle form submission
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        echo "<h3>Form Submitted!</h3>";
        echo "<p>POST data: " . print_r($_POST, true) . "</p>";
        
        try {
            $stmt = $pdo->prepare("INSERT INTO staff (first_name, last_name, position, email, phone, hire_date, salary, qualifications, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $result = $stmt->execute([
                $_POST['first_name'],
                $_POST['last_name'],
                $_POST['position'],
                $_POST['email'],
                $_POST['phone'],
                $_POST['hire_date'],
                $_POST['salary'],
                $_POST['qualifications'],
                'active'
            ]);
            
            if ($result) {
                $staff_id = $pdo->lastInsertId();
                $message = "Staff member added successfully! ID: $staff_id";
                $message_type = 'success';
                
                // Verify the insert
                $stmt = $pdo->prepare("SELECT * FROM staff WHERE id = ?");
                $stmt->execute([$staff_id]);
                $inserted_staff = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($inserted_staff) {
                    echo "<h4>Inserted Data:</h4>";
                    echo "<ul>";
                    foreach ($inserted_staff as $key => $value) {
                        echo "<li><strong>$key:</strong> $value</li>";
                    }
                    echo "</ul>";
                }
            } else {
                $message = "Failed to add staff member";
                $message_type = 'danger';
            }
        } catch (PDOException $e) {
            $message = "Database error: " . $e->getMessage();
            $message_type = 'danger';
        }
    }
    
} catch(PDOException $e) {
    $message = "Database connection failed: " . $e->getMessage();
    $message_type = 'danger';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Simple Staff Test</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-5">
        <h1>Simple Staff Addition Test</h1>
        
        <?php if ($message): ?>
            <div class="alert alert-<?php echo $message_type; ?> alert-dismissible fade show" role="alert">
                <?php echo htmlspecialchars($message); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <div class="card">
            <div class="card-header">
                <h5>Add Test Staff Member</h5>
            </div>
            <div class="card-body">
                <form method="POST">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">First Name *</label>
                                <input type="text" name="first_name" class="form-control" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Last Name *</label>
                                <input type="text" name="last_name" class="form-control" required>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Position *</label>
                                <select name="position" class="form-select" required>
                                    <option value="">Select Position</option>
                                    <option value="director">Director</option>
                                    <option value="teacher">Teacher</option>
                                    <option value="assistant">Assistant</option>
                                    <option value="specialist">Specialist</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Email *</label>
                                <input type="email" name="email" class="form-control" required>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Phone *</label>
                                <input type="tel" name="phone" class="form-control" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Hire Date *</label>
                                <input type="date" name="hire_date" class="form-control" required>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Salary *</label>
                                <input type="number" name="salary" class="form-control" step="0.01" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Qualifications</label>
                                <input type="text" name="qualifications" class="form-control" placeholder="e.g., Early Childhood Education Degree">
                            </div>
                        </div>
                    </div>
                    
                    <div class="d-grid">
                        <button type="submit" class="btn btn-primary">
                            Add Test Staff Member
                        </button>
                    </div>
                </form>
            </div>
        </div>
        
        <div class="mt-4">
            <a href="staff.php" class="btn btn-secondary">Back to Staff Management</a>
            <a href="debug_staff_issue.php" class="btn btn-info">Database Debug</a>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 