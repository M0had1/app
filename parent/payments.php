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

// Get selected child
$selectedChild = null;
if (isset($_GET['child']) && !empty($_GET['child'])) {
    $stmt = $pdo->prepare("SELECT * FROM children WHERE id = ? AND parent_email = ? AND status = 'active'");
    $stmt->execute([$_GET['child'], $_SESSION['parent_email']]);
    $selectedChild = $stmt->fetch();
}

// Get real payment data from database
$paymentData = [];
if ($selectedChild) {
    $stmt = $pdo->prepare("SELECT * FROM payments WHERE child_id = ? AND parent_email = ? ORDER BY created_at DESC");
    $stmt->execute([$selectedChild['id'], $_SESSION['parent_email']]);
    $paymentData = $stmt->fetchAll();
}

// Calculate totals
$totalPaid = array_sum(array_column(array_filter($paymentData, function($p) { return $p['status'] === 'completed'; }), 'amount'));
$totalPending = array_sum(array_column(array_filter($paymentData, function($p) { return $p['status'] === 'pending'; }), 'amount'));
$totalAmount = $totalPaid + $totalPending;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payments - Parent Portal</title>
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
        .payment-card {
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            transition: transform 0.2s;
        }
        .payment-card:hover {
            transform: translateY(-2px);
        }
        .amount-positive {
            color: #2ecc71;
            font-weight: bold;
        }
        .amount-negative {
            color: #e74c3c;
            font-weight: bold;
        }
        .payment-method {
            padding: 5px 10px;
            border-radius: 15px;
            font-size: 0.8rem;
            font-weight: bold;
        }
        .method-credit {
            background: #3498db;
            color: white;
        }
        .method-bank {
            background: #2ecc71;
            color: white;
        }
        .method-cash {
            background: #f39c12;
            color: white;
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
                        <a class="nav-link active" href="payments.php">
                            <i class="fas fa-credit-card me-2"></i> Payments
                        </a>
                        <a class="nav-link" href="messages.php">
                            <i class="fas fa-envelope me-2"></i> Messages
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
                            <h2>Payment Center</h2>
                            <p class="text-muted">Manage your daycare payments</p>
                        </div>
                        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#makePaymentModal">
                            <i class="fas fa-plus me-2"></i>Make Payment
                        </button>
                    </div>

                    <!-- Display Messages -->
                    <?php if (isset($_GET['message'])): ?>
                        <div class="alert alert-<?php echo $_GET['type'] ?? 'info'; ?> alert-dismissible fade show" role="alert">
                            <?php echo htmlspecialchars($_GET['message']); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <?php if (empty($children)): ?>
                        <div class="text-center py-5">
                            <i class="fas fa-credit-card text-muted" style="font-size: 4rem;"></i>
                            <h4 class="mt-3 text-muted">No Children Found</h4>
                            <p class="text-muted">Please contact the daycare office to enroll your child.</p>
                        </div>
                    <?php else: ?>
                        <!-- Child Selection -->
                        <div class="card mb-4">
                            <div class="card-header">
                                <h5 class="mb-0">Select Child</h5>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <?php foreach ($children as $child): ?>
                                        <div class="col-md-4 mb-3">
                                            <a href="?child=<?php echo $child['id']; ?>" class="text-decoration-none">
                                                <div class="card <?php echo ($selectedChild && $selectedChild['id'] == $child['id']) ? 'border-primary' : ''; ?>">
                                                    <div class="card-body text-center">
                                                        <i class="fas fa-child text-primary mb-2" style="font-size: 2rem;"></i>
                                                        <h6><?php echo htmlspecialchars($child['first_name'] . ' ' . $child['last_name']); ?></h6>
                                                        <span class="badge bg-info"><?php echo ucfirst($child['program_type']); ?></span>
                                                    </div>
                                                </div>
                                            </a>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>

                        <?php if ($selectedChild): ?>
                            <!-- Payment Summary -->
                            <div class="row mb-4">
                                <div class="col-md-3 mb-3">
                                    <div class="payment-card p-3 text-center">
                                        <i class="fas fa-money-bill text-success" style="font-size: 2rem;"></i>
                                        <h4 class="mt-2 amount-positive">KSh <?php echo number_format($totalPaid, 0); ?></h4>
                                        <p class="text-muted mb-0">Total Paid</p>
                                    </div>
                                </div>
                                <div class="col-md-3 mb-3">
                                    <div class="payment-card p-3 text-center">
                                        <i class="fas fa-clock text-warning" style="font-size: 2rem;"></i>
                                        <h4 class="mt-2 amount-negative">KSh <?php echo number_format($totalPending, 0); ?></h4>
                                        <p class="text-muted mb-0">Pending Amount</p>
                                    </div>
                                </div>
                                <div class="col-md-3 mb-3">
                                    <div class="payment-card p-3 text-center">
                                        <i class="fas fa-calculator text-primary" style="font-size: 2rem;"></i>
                                        <h4 class="mt-2">KSh <?php echo number_format($totalAmount, 0); ?></h4>
                                        <p class="text-muted mb-0">Total Amount</p>
                                    </div>
                                </div>
                                <div class="col-md-3 mb-3">
                                    <div class="payment-card p-3 text-center">
                                        <i class="fas fa-receipt text-info" style="font-size: 2rem;"></i>
                                        <h4 class="mt-2"><?php echo count($paymentData); ?></h4>
                                        <p class="text-muted mb-0">Total Transactions</p>
                                    </div>
                                </div>
                            </div>

                            <!-- Payment History -->
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="mb-0">
                                        <i class="fas fa-history me-2"></i>
                                        Payment History - <?php echo htmlspecialchars($selectedChild['first_name'] . ' ' . $selectedChild['last_name']); ?>
                                    </h5>
                                </div>
                                <div class="card-body">
                                    <div class="table-responsive">
                                        <table class="table table-hover">
                                            <thead>
                                                <tr>
                                                    <th>Date</th>
                                                    <th>Description</th>
                                                    <th>Amount</th>
                                                    <th>Status</th>
                                                    <th>Method</th>
                                                    <th>Reference</th>
                                                    <th>Actions</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($paymentData as $payment): ?>
                                                    <tr>
                                                        <td><?php echo date('M j, Y', strtotime($payment['created_at'])); ?></td>
                                                        <td><?php echo htmlspecialchars($payment['description']); ?></td>
                                                        <td class="amount-<?php echo $payment['status'] === 'completed' ? 'positive' : 'negative'; ?>">
                                                            KSh <?php echo number_format($payment['amount'], 0); ?>
                                                        </td>
                                                        <td>
                                                            <span class="badge bg-<?php echo $payment['status'] === 'completed' ? 'success' : 'warning'; ?>">
                                                                <?php echo ucfirst($payment['status']); ?>
                                                            </span>
                                                        </td>
                                                        <td>
                                                            <?php if ($payment['payment_method']): ?>
                                                                <span class="payment-method method-<?php echo strtolower(str_replace('_', '', $payment['payment_method'])); ?>">
                                                                    <?php echo ucfirst(str_replace('_', ' ', $payment['payment_method'])); ?>
                                                                </span>
                                                            <?php else: ?>
                                                                <span class="text-muted">-</span>
                                                            <?php endif; ?>
                                                        </td>
                                                        <td><?php echo $payment['transaction_reference'] ?? '-'; ?></td>
                                                        <td>
                                                            <?php if ($payment['status'] === 'completed'): ?>
                                                                <button class="btn btn-sm btn-outline-primary">
                                                                    <i class="fas fa-download me-1"></i>Receipt
                                                                </button>
                                                            <?php else: ?>
                                                                <button class="btn btn-sm btn-success">
                                                                    <i class="fas fa-credit-card me-1"></i>Pay Now
                                                                </button>
                                                            <?php endif; ?>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>

                            <!-- Payment Methods -->
                            <div class="card mt-4">
                                <div class="card-header">
                                    <h5 class="mb-0">Payment Methods</h5>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-md-4 mb-3">
                                            <div class="card border-success">
                                                <div class="card-body text-center">
                                                    <i class="fas fa-mobile-alt text-success mb-2" style="font-size: 2rem;"></i>
                                                    <h6>M-Pesa</h6>
                                                    <p class="text-muted small">Mobile money transfer</p>
                                                    <button class="btn btn-success btn-sm">Pay with M-Pesa</button>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-4 mb-3">
                                            <div class="card border-primary">
                                                <div class="card-body text-center">
                                                    <i class="fas fa-mobile text-primary mb-2" style="font-size: 2rem;"></i>
                                                    <h6>Airtel Money</h6>
                                                    <p class="text-muted small">Airtel mobile money</p>
                                                    <button class="btn btn-primary btn-sm">Pay with Airtel</button>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-4 mb-3">
                                            <div class="card border-warning">
                                                <div class="card-body text-center">
                                                    <i class="fas fa-university text-warning mb-2" style="font-size: 2rem;"></i>
                                                    <h6>Bank Transfer</h6>
                                                    <p class="text-muted small">Direct bank transfer</p>
                                                    <button class="btn btn-warning btn-sm">Setup Transfer</button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Make Payment Modal -->
    <div class="modal fade" id="makePaymentModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Make Payment</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form action="process_payment.php" method="POST" id="paymentForm">
                        <div class="mb-3">
                            <label class="form-label">Select Child</label>
                            <select class="form-control" name="child_id" required>
                                <option value="">Choose a child...</option>
                                <?php foreach ($children as $child): ?>
                                    <option value="<?php echo $child['id']; ?>">
                                        <?php echo htmlspecialchars($child['first_name'] . ' ' . $child['last_name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Payment Amount (KSh)</label>
                            <input type="number" class="form-control" name="amount" placeholder="0" step="1" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Payment Method</label>
                            <select class="form-control" name="payment_method" required>
                                <option value="">Select payment method...</option>
                                <option value="mpesa">M-Pesa</option>
                                <option value="airtel_money">Airtel Money</option>
                                <option value="bank_transfer">Bank Transfer</option>
                                <option value="cash">Cash</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <input type="text" class="form-control" name="description" placeholder="e.g., January 2025 Tuition" required>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" form="paymentForm" class="btn btn-primary">Process Payment</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Payment form enhancement
        document.addEventListener('DOMContentLoaded', function() {
            const paymentForm = document.getElementById('paymentForm');
            const amountInput = paymentForm.querySelector('input[name="amount"]');
            const childSelect = paymentForm.querySelector('select[name="child_id"]');
            
            // Format amount input
            amountInput.addEventListener('input', function() {
                let value = this.value.replace(/[^0-9]/g, '');
                if (value) {
                    this.value = parseInt(value).toLocaleString();
                }
            });
            
            // Auto-select child if one is selected in the main view
            <?php if ($selectedChild): ?>
            childSelect.value = '<?php echo $selectedChild['id']; ?>';
            <?php endif; ?>
            
            // Form validation
            paymentForm.addEventListener('submit', function(e) {
                const amount = amountInput.value.replace(/[^0-9]/g, '');
                if (amount < 100) {
                    e.preventDefault();
                    alert('Minimum payment amount is KSh 100');
                    return false;
                }
                
                // Convert formatted amount back to number for submission
                amountInput.value = amount;
            });
            
            // Auto-close modal after successful payment
            <?php if (isset($_GET['message']) && ($_GET['type'] ?? '') === 'success'): ?>
            setTimeout(function() {
                const modal = bootstrap.Modal.getInstance(document.getElementById('makePaymentModal'));
                if (modal) {
                    modal.hide();
                }
            }, 2000);
            <?php endif; ?>
        });
    </script>
</body>
</html> 