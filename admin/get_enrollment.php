<?php
session_start();

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    http_response_code(403);
    exit('Unauthorized');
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
    http_response_code(500);
    exit('Database connection failed');
}

$enrollment_id = $_GET['id'] ?? 0;

if (!$enrollment_id) {
    http_response_code(400);
    exit('Enrollment ID required');
}

try {
    $stmt = $pdo->prepare("SELECT * FROM enrollment_applications WHERE id = ?");
    $stmt->execute([$enrollment_id]);
    $enrollment = $stmt->fetch();
    
    if (!$enrollment) {
        http_response_code(404);
        exit('Enrollment not found');
    }
    
    // Calculate age
    $birth_date = new DateTime($enrollment['date_of_birth']);
    $today = new DateTime();
    $age = $today->diff($birth_date);
    
    // Status colors
    $status_colors = [
        'pending' => 'warning',
        'approved' => 'success',
        'rejected' => 'danger',
        'waitlist' => 'info'
    ];
    $status_color = $status_colors[$enrollment['status']] ?? 'secondary';
    
} catch(PDOException $e) {
    http_response_code(500);
    exit('Database error');
}
?>

<div class="row">
    <div class="col-md-6">
        <h6 class="text-primary mb-3">
            <i class="fas fa-child me-2"></i>Child Information
        </h6>
        <table class="table table-sm">
            <tr>
                <td><strong>Name:</strong></td>
                <td><?php echo htmlspecialchars($enrollment['child_first_name'] . ' ' . $enrollment['child_last_name']); ?></td>
            </tr>
            <tr>
                <td><strong>Date of Birth:</strong></td>
                <td><?php echo date('M j, Y', strtotime($enrollment['date_of_birth'])); ?> (<?php echo $age->y; ?> years, <?php echo $age->m; ?> months)</td>
            </tr>
            <tr>
                <td><strong>Gender:</strong></td>
                <td><?php echo ucfirst($enrollment['gender']); ?></td>
            </tr>
            <?php if (!empty($enrollment['blood_type'])): ?>
            <tr>
                <td><strong>Blood Type:</strong></td>
                <td><?php echo htmlspecialchars($enrollment['blood_type']); ?></td>
            </tr>
            <?php endif; ?>
            <?php if (!empty($enrollment['allergies'])): ?>
            <tr>
                <td><strong>Allergies:</strong></td>
                <td><span class="text-warning"><?php echo htmlspecialchars($enrollment['allergies']); ?></span></td>
            </tr>
            <?php endif; ?>
            <?php if (!empty($enrollment['medical_conditions'])): ?>
            <tr>
                <td><strong>Medical Conditions:</strong></td>
                <td><span class="text-warning"><?php echo htmlspecialchars($enrollment['medical_conditions']); ?></span></td>
            </tr>
            <?php endif; ?>
            <?php if (!empty($enrollment['special_needs'])): ?>
            <tr>
                <td><strong>Special Needs:</strong></td>
                <td><span class="text-info"><?php echo htmlspecialchars($enrollment['special_needs']); ?></span></td>
            </tr>
            <?php endif; ?>
        </table>
    </div>
    
    <div class="col-md-6">
        <h6 class="text-primary mb-3">
            <i class="fas fa-user me-2"></i>Parent Information
        </h6>
        <table class="table table-sm">
            <tr>
                <td><strong>Name:</strong></td>
                <td><?php echo htmlspecialchars($enrollment['parent_name']); ?></td>
            </tr>
            <tr>
                <td><strong>Email:</strong></td>
                <td><?php echo htmlspecialchars($enrollment['parent_email']); ?></td>
            </tr>
            <tr>
                <td><strong>Phone:</strong></td>
                <td><?php echo htmlspecialchars($enrollment['parent_phone']); ?></td>
            </tr>
            <?php if (!empty($enrollment['parent_id_number'])): ?>
            <tr>
                <td><strong>ID Number:</strong></td>
                <td><?php echo htmlspecialchars($enrollment['parent_id_number']); ?></td>
            </tr>
            <?php endif; ?>
            <?php if (!empty($enrollment['parent_occupation'])): ?>
            <tr>
                <td><strong>Occupation:</strong></td>
                <td><?php echo htmlspecialchars($enrollment['parent_occupation']); ?></td>
            </tr>
            <?php endif; ?>
            <?php if (!empty($enrollment['emergency_contact'])): ?>
            <tr>
                <td><strong>Emergency Contact:</strong></td>
                <td><?php echo htmlspecialchars($enrollment['emergency_contact']); ?></td>
            </tr>
            <?php endif; ?>
            <?php if (!empty($enrollment['emergency_contact_name'])): ?>
            <tr>
                <td><strong>Emergency Contact Name:</strong></td>
                <td><?php echo htmlspecialchars($enrollment['emergency_contact_name']); ?></td>
            </tr>
            <?php endif; ?>
            <tr>
                <td><strong>Address:</strong></td>
                <td><?php echo nl2br(htmlspecialchars($enrollment['address'])); ?></td>
            </tr>
        </table>
    </div>
</div>

<div class="row mt-3">
    <div class="col-md-6">
        <h6 class="text-primary mb-3">
            <i class="fas fa-calendar me-2"></i>Enrollment Details
        </h6>
        <table class="table table-sm">
            <tr>
                <td><strong>Program:</strong></td>
                <td><span class="badge bg-info"><?php echo ucfirst(str_replace('_', ' ', $enrollment['program_type'])); ?></span></td>
            </tr>
            <tr>
                <td><strong>Schedule:</strong></td>
                <td><?php echo ucfirst(str_replace('_', ' ', $enrollment['schedule_type'])); ?></td>
            </tr>
            <tr>
                <td><strong>Start Date:</strong></td>
                <td><?php echo date('M j, Y', strtotime($enrollment['enrollment_date'])); ?></td>
            </tr>
            <tr>
                <td><strong>Status:</strong></td>
                <td><span class="badge bg-<?php echo $status_color; ?>"><?php echo ucfirst($enrollment['status']); ?></span></td>
            </tr>
            <tr>
                <td><strong>Applied:</strong></td>
                <td><?php echo date('M j, Y g:i A', strtotime($enrollment['created_at'])); ?></td>
            </tr>
        </table>
    </div>
    
    <div class="col-md-6">
        <h6 class="text-primary mb-3">
            <i class="fas fa-credit-card me-2"></i>Payment Information
        </h6>
        <table class="table table-sm">
            <tr>
                <td><strong>Method:</strong></td>
                <td><?php echo ucfirst(str_replace('_', ' ', $enrollment['payment_method'])); ?></td>
            </tr>
            <tr>
                <td><strong>Amount:</strong></td>
                <td><?php echo number_format($enrollment['payment_amount'], 2); ?> KSH</td>
            </tr>
            <tr>
                <td><strong>Confirmed:</strong></td>
                <td><?php echo $enrollment['payment_confirmed'] ? '<span class="text-success">Yes</span>' : '<span class="text-warning">No</span>'; ?></td>
            </tr>
            <?php if (!empty($enrollment['payment_phone'])): ?>
            <tr>
                <td><strong>Payment Phone:</strong></td>
                <td><?php echo htmlspecialchars($enrollment['payment_phone']); ?></td>
            </tr>
            <?php endif; ?>
        </table>
    </div>
</div>

<?php if (!empty($enrollment['additional_info'])): ?>
<div class="row mt-3">
    <div class="col-12">
        <h6 class="text-primary mb-3">
            <i class="fas fa-sticky-note me-2"></i>Additional Information
        </h6>
        <div class="alert alert-info">
            <?php echo nl2br(htmlspecialchars($enrollment['additional_info'])); ?>
        </div>
    </div>
</div>
<?php endif; ?>

<?php if (!empty($enrollment['admin_notes'])): ?>
<div class="row mt-3">
    <div class="col-12">
        <h6 class="text-primary mb-3">
            <i class="fas fa-comment me-2"></i>Admin Notes
        </h6>
        <div class="alert alert-warning">
            <?php echo nl2br(htmlspecialchars($enrollment['admin_notes'])); ?>
        </div>
    </div>
</div>
<?php endif; ?> 