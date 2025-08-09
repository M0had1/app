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
$page_title = 'Payment Management';
$page_description = 'Manage payments, view transaction history, and process payments';
$page_icon = 'fas fa-credit-card';

// Include header
include 'includes/header.php';

// Handle form submissions
$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (isset($_POST['action'])) {
            switch ($_POST['action']) {
                case 'add_payment':
                    $stmt = $pdo->prepare("INSERT INTO payments (child_id, amount, payment_method, payment_date, payment_time, notes, status) VALUES (?, ?, ?, ?, ?, ?, 'pending')");
                    $stmt->execute([
                        $_POST['child_id'],
                        $_POST['amount'],
                        $_POST['payment_method'],
                        $_POST['payment_date'],
                        $_POST['payment_time'] ?? date('H:i:s'),
                        $_POST['notes'] ?? null
                    ]);
                    $message = 'Payment record added successfully!';
                    $message_type = 'success';
                    break;
                    
                case 'update_status':
                    $stmt = $pdo->prepare("UPDATE payments SET status = ?, reference_number = ? WHERE id = ?");
                    $stmt->execute([
                        $_POST['status'],
                        $_POST['transaction_reference'] ?: null,
                        $_POST['payment_id']
                    ]);
                    $message = 'Payment status updated successfully!';
                    $message_type = 'success';
                    break;
            }
        }
    } catch(PDOException $e) {
        $message = 'Error: ' . $e->getMessage();
        $message_type = 'danger';
    }
}

// Get payments data with filters
$search = $_GET['search'] ?? '';
$status_filter = $_GET['status'] ?? '';
$method_filter = $_GET['method'] ?? '';
$date_filter = $_GET['date'] ?? '';

$where_conditions = ["1=1"];
$params = [];

if ($search) {
    $where_conditions[] = "(c.first_name LIKE ? OR c.last_name LIKE ? OR c.parent_email LIKE ? OR p.notes LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($status_filter) {
    $where_conditions[] = "p.status = ?";
    $params[] = $status_filter;
}

if ($method_filter) {
    $where_conditions[] = "p.payment_method = ?";
    $params[] = $method_filter;
}

if ($date_filter) {
    $where_conditions[] = "DATE(p.created_at) = ?";
    $params[] = $date_filter;
}

$where_clause = implode(' AND ', $where_conditions);

$stmt = $pdo->prepare("
    SELECT p.*, c.first_name, c.last_name, c.program_type, c.parent_email 
    FROM payments p 
    JOIN children c ON p.child_id = c.id 
    WHERE $where_clause 
    ORDER BY p.created_at DESC
");
$stmt->execute($params);
$payments = $stmt->fetchAll();

// Get payment statistics
$stmt = $pdo->query("SELECT 
    COUNT(*) as total_payments,
    SUM(CASE WHEN status = 'completed' THEN amount ELSE 0 END) as total_received,
    SUM(CASE WHEN status = 'pending' THEN amount ELSE 0 END) as total_pending,
    COUNT(CASE WHEN status = 'completed' THEN 1 END) as completed_count,
    COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending_count
    FROM payments");
$stats = $stmt->fetch();

// Get children for payment form
$stmt = $pdo->query("SELECT id, first_name, last_name, parent_email FROM children WHERE status = 'active' ORDER BY first_name");
$children = $stmt->fetchAll();
?>

<!-- Alert Messages -->
<?php if ($message): ?>
    <div class="alert alert-<?php echo $message_type; ?> alert-dismissible fade show" role="alert">
        <i class="fas fa-<?php echo $message_type === 'success' ? 'check-circle' : 'exclamation-triangle'; ?> me-2"></i>
        <?php echo htmlspecialchars($message); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<!-- Payment Statistics -->
<div class="row mb-4">
    <div class="col-md-2 col-sm-6 mb-3">
        <div class="metric-card success">
            <i class="fas fa-money-bill"></i>
            <h3>KSh <?php echo number_format($stats['total_received'], 0); ?></h3>
            <p>Total Received</p>
        </div>
    </div>
    <div class="col-md-2 col-sm-6 mb-3">
        <div class="metric-card warning">
            <i class="fas fa-clock"></i>
            <h3>KSh <?php echo number_format($stats['total_pending'], 0); ?></h3>
            <p>Pending Amount</p>
        </div>
    </div>
    <div class="col-md-2 col-sm-6 mb-3">
        <div class="metric-card info">
            <i class="fas fa-check-circle"></i>
            <h3><?php echo $stats['completed_count']; ?></h3>
            <p>Completed</p>
        </div>
    </div>
    <div class="col-md-2 col-sm-6 mb-3">
        <div class="metric-card primary">
            <i class="fas fa-hourglass-half"></i>
            <h3><?php echo $stats['pending_count']; ?></h3>
            <p>Pending</p>
        </div>
    </div>
    <div class="col-md-2 col-sm-6 mb-3">
        <div class="metric-card secondary">
            <i class="fas fa-receipt"></i>
            <h3><?php echo $stats['total_payments']; ?></h3>
            <p>Total Payments</p>
        </div>
    </div>
    <div class="col-md-2 col-sm-6 mb-3">
        <div class="metric-card dark">
            <i class="fas fa-plus"></i>
            <h3>Add</h3>
            <p>New Payment</p>
            <button class="btn btn-sm btn-primary mt-2" data-bs-toggle="modal" data-bs-target="#addPaymentModal">
                <i class="fas fa-plus me-1"></i>Add
            </button>
        </div>
    </div>
</div>

<!-- Filters -->
<div class="card mb-4">
    <div class="card-header">
        <h5 class="mb-0">
            <i class="fas fa-filter me-2"></i>Filters
        </h5>
    </div>
    <div class="card-body">
        <form method="GET" class="row g-3">
            <div class="col-md-3">
                <input type="text" name="search" class="form-control" placeholder="Search payments..." value="<?php echo htmlspecialchars($search); ?>">
            </div>
            <div class="col-md-2">
                <select name="status" class="form-select">
                    <option value="">All Status</option>
                    <option value="pending" <?php echo $status_filter === 'pending' ? 'selected' : ''; ?>>Pending</option>
                    <option value="completed" <?php echo $status_filter === 'completed' ? 'selected' : ''; ?>>Completed</option>
                    <option value="failed" <?php echo $status_filter === 'failed' ? 'selected' : ''; ?>>Failed</option>
                    <option value="cancelled" <?php echo $status_filter === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                </select>
            </div>
            <div class="col-md-2">
                <select name="method" class="form-select">
                    <option value="">All Methods</option>
                    <option value="mpesa" <?php echo $method_filter === 'mpesa' ? 'selected' : ''; ?>>M-Pesa</option>
                    <option value="airtel_money" <?php echo $method_filter === 'airtel_money' ? 'selected' : ''; ?>>Airtel Money</option>
                    <option value="bank_transfer" <?php echo $method_filter === 'bank_transfer' ? 'selected' : ''; ?>>Bank Transfer</option>
                    <option value="cash" <?php echo $method_filter === 'cash' ? 'selected' : ''; ?>>Cash</option>
                </select>
            </div>
            <div class="col-md-2">
                <input type="date" name="date" class="form-control" value="<?php echo htmlspecialchars($date_filter); ?>">
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-primary me-2">
                    <i class="fas fa-search me-1"></i>Filter
                </button>
                <a href="payments.php" class="btn btn-outline-secondary">
                    <i class="fas fa-times me-1"></i>Clear
                </a>
            </div>
        </form>
    </div>
</div>

<!-- Payments Table -->
<div class="card">
    <div class="card-header">
        <h5 class="mb-0">
            <i class="fas fa-list me-2"></i>Payment Transactions
        </h5>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover" id="paymentsTable">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Child</th>
                        <th>Parent</th>
                        <th>Description</th>
                        <th>Amount</th>
                        <th>Method</th>
                        <th>Status</th>
                        <th>Reference</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($payments as $payment): ?>
                        <tr>
                            <td>
                                <div class="d-flex flex-column">
                                    <small class="text-muted"><?php echo date('M j, Y', strtotime($payment['created_at'])); ?></small>
                                    <small class="text-muted"><?php echo date('g:i A', strtotime($payment['created_at'])); ?></small>
                                </div>
                            </td>
                            <td>
                                <div class="d-flex align-items-center">
                                    <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center me-2" style="width: 30px; height: 30px;">
                                        <i class="fas fa-child"></i>
                                    </div>
                                    <div>
                                        <strong><?php echo htmlspecialchars($payment['first_name'] . ' ' . $payment['last_name']); ?></strong>
                                        <br><small class="text-muted"><?php echo ucfirst($payment['program_type']); ?></small>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <small><?php echo htmlspecialchars($payment['parent_email']); ?></small>
                            </td>
                            <td>
                                <div class="d-flex align-items-center">
                                    <i class="fas fa-receipt text-info me-2"></i>
                                    <span><?php echo htmlspecialchars($payment['notes'] ?? ''); ?></span>
                                </div>
                            </td>
                            <td>
                                <span class="fw-bold text-<?php echo $payment['status'] === 'completed' ? 'success' : 'warning'; ?>">
                                    KSh <?php echo number_format($payment['amount'], 0); ?>
                                </span>
                            </td>
                            <td>
                                <?php
                                $method_icons = [
                                    'mpesa' => 'fas fa-mobile-alt text-success',
                                    'airtel_money' => 'fas fa-mobile text-primary',
                                    'bank_transfer' => 'fas fa-university text-warning',
                                    'cash' => 'fas fa-money-bill text-success',
                                    'credit_card' => 'fas fa-credit-card text-info'
                                ];
                                $method_labels = [
                                    'mpesa' => 'M-Pesa',
                                    'airtel_money' => 'Airtel Money',
                                    'bank_transfer' => 'Bank Transfer',
                                    'cash' => 'Cash',
                                    'credit_card' => 'Credit Card'
                                ];
                                ?>
                                <span class="badge bg-light text-dark">
                                    <i class="<?php echo $method_icons[$payment['payment_method']] ?? 'fas fa-question'; ?> me-1"></i>
                                    <?php echo $method_labels[$payment['payment_method']] ?? ucfirst($payment['payment_method']); ?>
                                </span>
                            </td>
                            <td>
                                <?php
                                $status_colors = [
                                    'pending' => 'warning',
                                    'completed' => 'success',
                                    'failed' => 'danger',
                                    'cancelled' => 'secondary'
                                ];
                                ?>
                                <span class="badge bg-<?php echo $status_colors[$payment['status']] ?? 'secondary'; ?>">
                                    <i class="fas fa-<?php echo $payment['status'] === 'completed' ? 'check' : ($payment['status'] === 'pending' ? 'clock' : 'times'); ?> me-1"></i>
                                    <?php echo ucfirst($payment['status']); ?>
                                </span>
                            </td>
                            <td>
                                <small class="text-muted"><?php echo $payment['reference_number'] ?? '-'; ?></small>
                            </td>
                            <td>
                                <div class="btn-group" role="group">
                                    <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editPaymentModal" 
                                            data-payment='<?php echo json_encode($payment); ?>'>
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <?php if ($payment['status'] === 'completed'): ?>
                                        <button class="btn btn-sm btn-outline-success" title="Download Receipt">
                                            <i class="fas fa-download"></i>
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add Payment Modal -->
<div class="modal fade" id="addPaymentModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add Payment Record</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="add_payment">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Child *</label>
                        <select name="child_id" class="form-select" required>
                            <option value="">Select child...</option>
                            <?php foreach ($children as $child): ?>
                                <option value="<?php echo $child['id']; ?>">
                                    <?php echo htmlspecialchars($child['first_name'] . ' ' . $child['last_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Amount (KSh) *</label>
                        <input type="number" name="amount" class="form-control" placeholder="15000" step="1" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Notes</label>
                        <input type="text" name="notes" class="form-control" placeholder="e.g., January 2025 Tuition">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Payment Method *</label>
                        <select name="payment_method" class="form-select" required>
                            <option value="">Select method...</option>
                            <option value="mpesa">M-Pesa</option>
                            <option value="airtel_money">Airtel Money</option>
                            <option value="bank_transfer">Bank Transfer</option>
                            <option value="cash">Cash</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Payment Date *</label>
                        <input type="date" name="payment_date" class="form-control" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Add Payment</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Payment Modal -->
<div class="modal fade" id="editPaymentModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Update Payment Status</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="update_status">
                <input type="hidden" name="payment_id" id="edit_payment_id">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Status *</label>
                        <select name="status" class="form-select" required>
                            <option value="pending">Pending</option>
                            <option value="completed">Completed</option>
                            <option value="failed">Failed</option>
                            <option value="cancelled">Cancelled</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Transaction Reference</label>
                        <input type="text" name="transaction_reference" class="form-control" placeholder="e.g., MP-2024-1201">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Update Status</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Handle edit payment modal
document.querySelectorAll('[data-bs-target="#editPaymentModal"]').forEach(button => {
    button.addEventListener('click', function() {
        const payment = JSON.parse(this.getAttribute('data-payment'));
        document.getElementById('edit_payment_id').value = payment.id;
        document.querySelector('#editPaymentModal select[name="status"]').value = payment.status;
        document.querySelector('#editPaymentModal input[name="transaction_reference"]').value = payment.reference_number || '';
    });
});
</script>

<?php
// Page-specific scripts
$page_scripts = "
<script>
    // Initialize DataTable
    $(document).ready(function() {
        $('#paymentsTable').DataTable({
            order: [[0, 'desc']],
            pageLength: 25,
            responsive: true
        });
    });
</script>
";

// Include footer
include 'includes/footer.php';
?> 