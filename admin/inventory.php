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
        case 'add_item':
            $itemName = sanitizeInput($_POST['item_name']);
            $category = sanitizeInput($_POST['category']);
            $description = sanitizeInput($_POST['description']);
            $quantity = (int)$_POST['quantity'];
            $unit = sanitizeInput($_POST['unit']);
            $unitPrice = (float)$_POST['unit_price'];
            $supplier = sanitizeInput($_POST['supplier']);
            $reorderLevel = (int)$_POST['reorder_level'];
            $location = sanitizeInput($_POST['location']);
            
            try {
                $stmt = $pdo->prepare("
                    INSERT INTO inventory (item_name, category, description, quantity, unit, unit_price, supplier, reorder_level, location)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([$itemName, $category, $description, $quantity, $unit, $unitPrice, $supplier, $reorderLevel, $location]);
                
                createNotification('admin', $_SESSION['admin_id'], 'inventory', 'Item Added', "New item '$itemName' added to inventory");
                $successMessage = "Item added successfully!";
            } catch (PDOException $e) {
                $errorMessage = "Error adding item: " . $e->getMessage();
            }
            break;
            
        case 'update_item':
            $itemId = (int)$_POST['item_id'];
            $quantity = (int)$_POST['quantity'];
            $unitPrice = (float)$_POST['unit_price'];
            
            try {
                $stmt = $pdo->prepare("
                    UPDATE inventory 
                    SET quantity = ?, unit_price = ?, last_updated = CURRENT_TIMESTAMP
                    WHERE id = ?
                ");
                $stmt->execute([$quantity, $unitPrice, $itemId]);
                
                createNotification('admin', $_SESSION['admin_id'], 'inventory', 'Item Updated', "Inventory item updated");
                $successMessage = "Item updated successfully!";
            } catch (PDOException $e) {
                $errorMessage = "Error updating item: " . $e->getMessage();
            }
            break;
            
        case 'add_transaction':
            $inventoryId = (int)$_POST['inventory_id'];
            $transactionType = sanitizeInput($_POST['transaction_type']);
            $quantity = (int)$_POST['quantity'];
            $unitPrice = (float)$_POST['unit_price'];
            $notes = sanitizeInput($_POST['notes']);
            
            try {
                $stmt = $pdo->prepare("
                    INSERT INTO inventory_transactions (inventory_id, transaction_type, quantity, unit_price, total_amount, notes, staff_id)
                    VALUES (?, ?, ?, ?, ?, ?, ?)
                ");
                $totalAmount = $quantity * $unitPrice;
                $stmt->execute([$inventoryId, $transactionType, $quantity, $unitPrice, $totalAmount, $notes, $_SESSION['admin_id']]);
                
                createNotification('admin', $_SESSION['admin_id'], 'inventory', 'Transaction Added', "New inventory transaction recorded");
                $successMessage = "Transaction added successfully!";
            } catch (PDOException $e) {
                $errorMessage = "Error adding transaction: " . $e->getMessage();
            }
            break;
    }
}

// Get inventory items with search and filter
$search = $_GET['search'] ?? '';
$category = $_GET['category'] ?? '';
$status = $_GET['status'] ?? '';

$whereConditions = [];
$params = [];

if ($search) {
    $whereConditions[] = "(item_name LIKE ? OR description LIKE ? OR supplier LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($category) {
    $whereConditions[] = "category = ?";
    $params[] = $category;
}

if ($status) {
    $whereConditions[] = "status = ?";
    $params[] = $status;
}

$whereClause = !empty($whereConditions) ? "WHERE " . implode(" AND ", $whereConditions) : "";

try {
    $stmt = $pdo->prepare("
        SELECT * FROM inventory 
        $whereClause
        ORDER BY item_name
    ");
    $stmt->execute($params);
    $inventoryItems = $stmt->fetchAll();
} catch (PDOException $e) {
    $inventoryItems = [];
    error_log("Inventory query failed: " . $e->getMessage());
}

// Get low stock items
try {
    $stmt = $pdo->query("
        SELECT * FROM inventory 
        WHERE quantity <= reorder_level 
        ORDER BY quantity ASC
    ");
    $lowStockItems = $stmt->fetchAll();
} catch (PDOException $e) {
    $lowStockItems = [];
}

// Get recent transactions
try {
    $stmt = $pdo->query("
        SELECT it.*, i.item_name 
        FROM inventory_transactions it
        JOIN inventory i ON it.inventory_id = i.id
        ORDER BY it.transaction_date DESC
        LIMIT 10
    ");
    $recentTransactions = $stmt->fetchAll();
} catch (PDOException $e) {
    $recentTransactions = [];
}

// Get inventory statistics
try {
    $stmt = $pdo->query("SELECT COUNT(*) as total_items FROM inventory");
    $totalItems = $stmt->fetch()['total_items'];
    
    $stmt = $pdo->query("SELECT COUNT(*) as low_stock FROM inventory WHERE quantity <= reorder_level");
    $lowStockCount = $stmt->fetch()['low_stock'];
    
    $stmt = $pdo->query("SELECT SUM(quantity * unit_price) as total_value FROM inventory");
    $totalValue = $stmt->fetch()['total_value'] ?? 0;
} catch (PDOException $e) {
    $totalItems = 0;
    $lowStockCount = 0;
    $totalValue = 0;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inventory Management - Admin Portal</title>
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
        
        .stat-card {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
        }
        
        .low-stock {
            background: #fff3cd;
            border-left: 4px solid #ffc107;
        }
        
        .out-of-stock {
            background: #f8d7da;
            border-left: 4px solid #dc3545;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #667eea, #764ba2);
            border: none;
        }
        
        .btn-primary:hover {
            background: linear-gradient(135deg, #5a6fd8, #6a4190);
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
                        <a class="nav-link text-white" href="staff.php">
                            <i class="fas fa-users me-2"></i> Staff
                        </a>
                        <a class="nav-link text-white active" href="inventory.php">
                            <i class="fas fa-boxes me-2"></i> Inventory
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
                        <h2 class="mb-1">Inventory Management</h2>
                        <p class="text-muted">Manage daycare supplies and equipment</p>
                    </div>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addItemModal">
                        <i class="fas fa-plus"></i> Add Item
                    </button>
                </div>

                <!-- Statistics Cards -->
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="card stat-card">
                            <div class="card-body text-center">
                                <h3><?= $totalItems ?></h3>
                                <p class="mb-0">Total Items</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card stat-card">
                            <div class="card-body text-center">
                                <h3><?= $lowStockCount ?></h3>
                                <p class="mb-0">Low Stock Items</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card stat-card">
                            <div class="card-body text-center">
                                <h3><?= formatCurrency($totalValue) ?></h3>
                                <p class="mb-0">Total Value</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card stat-card">
                            <div class="card-body text-center">
                                <h3><?= count($recentTransactions) ?></h3>
                                <p class="mb-0">Recent Transactions</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Search and Filter -->
                <div class="card mb-4">
                    <div class="card-body">
                        <form method="GET" class="row g-3">
                            <div class="col-md-4">
                                <input type="text" class="form-control" name="search" placeholder="Search items..." value="<?= htmlspecialchars($search) ?>">
                            </div>
                            <div class="col-md-3">
                                <select class="form-select" name="category">
                                    <option value="">All Categories</option>
                                    <option value="toys" <?= $category === 'toys' ? 'selected' : '' ?>>Toys</option>
                                    <option value="books" <?= $category === 'books' ? 'selected' : '' ?>>Books</option>
                                    <option value="art_supplies" <?= $category === 'art_supplies' ? 'selected' : '' ?>>Art Supplies</option>
                                    <option value="furniture" <?= $category === 'furniture' ? 'selected' : '' ?>>Furniture</option>
                                    <option value="electronics" <?= $category === 'electronics' ? 'selected' : '' ?>>Electronics</option>
                                    <option value="medical" <?= $category === 'medical' ? 'selected' : '' ?>>Medical</option>
                                    <option value="cleaning" <?= $category === 'cleaning' ? 'selected' : '' ?>>Cleaning</option>
                                    <option value="food" <?= $category === 'food' ? 'selected' : '' ?>>Food</option>
                                    <option value="other" <?= $category === 'other' ? 'selected' : '' ?>>Other</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <select class="form-select" name="status">
                                    <option value="">All Status</option>
                                    <option value="available" <?= $status === 'available' ? 'selected' : '' ?>>Available</option>
                                    <option value="low_stock" <?= $status === 'low_stock' ? 'selected' : '' ?>>Low Stock</option>
                                    <option value="out_of_stock" <?= $status === 'out_of_stock' ? 'selected' : '' ?>>Out of Stock</option>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <button type="submit" class="btn btn-primary w-100">Filter</button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Inventory Table -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="mb-0">Inventory Items</h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($inventoryItems)): ?>
                            <p class="text-muted text-center">No inventory items found.</p>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Item Name</th>
                                            <th>Category</th>
                                            <th>Quantity</th>
                                            <th>Unit Price</th>
                                            <th>Total Value</th>
                                            <th>Status</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($inventoryItems as $item): ?>
                                            <tr class="<?= $item['quantity'] == 0 ? 'out-of-stock' : ($item['quantity'] <= $item['reorder_level'] ? 'low-stock' : '') ?>">
                                                <td>
                                                    <strong><?= htmlspecialchars($item['item_name']) ?></strong>
                                                    <br>
                                                    <small class="text-muted"><?= htmlspecialchars($item['description']) ?></small>
                                                </td>
                                                <td>
                                                    <span class="badge bg-secondary"><?= ucfirst(str_replace('_', ' ', $item['category'])) ?></span>
                                                </td>
                                                <td>
                                                    <strong><?= $item['quantity'] ?></strong> <?= $item['unit'] ?>
                                                </td>
                                                <td><?= formatCurrency($item['unit_price']) ?></td>
                                                <td><?= formatCurrency($item['quantity'] * $item['unit_price']) ?></td>
                                                <td>
                                                    <?php if ($item['quantity'] == 0): ?>
                                                        <span class="badge bg-danger">Out of Stock</span>
                                                    <?php elseif ($item['quantity'] <= $item['reorder_level']): ?>
                                                        <span class="badge bg-warning">Low Stock</span>
                                                    <?php else: ?>
                                                        <span class="badge bg-success">Available</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <button class="btn btn-sm btn-outline-primary" onclick="editItem(<?= $item['id'] ?>)">
                                                        <i class="fas fa-edit"></i>
                                                    </button>
                                                    <button class="btn btn-sm btn-outline-success" onclick="addTransaction(<?= $item['id'] ?>)">
                                                        <i class="fas fa-plus"></i>
                                                    </button>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Low Stock Alerts -->
                <?php if (!empty($lowStockItems)): ?>
                    <div class="card mb-4">
                        <div class="card-header bg-warning text-dark">
                            <h5 class="mb-0"><i class="fas fa-exclamation-triangle me-2"></i>Low Stock Alerts</h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <?php foreach ($lowStockItems as $item): ?>
                                    <div class="col-md-6 mb-3">
                                        <div class="card border-warning">
                                            <div class="card-body">
                                                <h6 class="card-title"><?= htmlspecialchars($item['item_name']) ?></h6>
                                                <p class="card-text">
                                                    Current: <strong><?= $item['quantity'] ?></strong> <?= $item['unit'] ?><br>
                                                    Reorder Level: <?= $item['reorder_level'] ?> <?= $item['unit'] ?>
                                                </p>
                                                <button class="btn btn-sm btn-warning" onclick="addTransaction(<?= $item['id'] ?>)">
                                                    Reorder
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Recent Transactions -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Recent Transactions</h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($recentTransactions)): ?>
                            <p class="text-muted text-center">No recent transactions.</p>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-sm">
                                    <thead>
                                        <tr>
                                            <th>Date</th>
                                            <th>Item</th>
                                            <th>Type</th>
                                            <th>Quantity</th>
                                            <th>Total</th>
                                            <th>Notes</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($recentTransactions as $transaction): ?>
                                            <tr>
                                                <td><?= formatDate($transaction['transaction_date'], 'M d, Y') ?></td>
                                                <td><?= htmlspecialchars($transaction['item_name']) ?></td>
                                                <td>
                                                    <span class="badge bg-<?= $transaction['transaction_type'] === 'purchase' ? 'success' : 'info' ?>">
                                                        <?= ucfirst($transaction['transaction_type']) ?>
                                                    </span>
                                                </td>
                                                <td><?= $transaction['quantity'] ?></td>
                                                <td><?= formatCurrency($transaction['total_amount']) ?></td>
                                                <td><?= htmlspecialchars($transaction['notes']) ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Add Item Modal -->
    <div class="modal fade" id="addItemModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add New Item</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="add_item">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Item Name</label>
                                    <input type="text" class="form-control" name="item_name" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Category</label>
                                    <select class="form-select" name="category" required>
                                        <option value="">Select Category</option>
                                        <option value="toys">Toys</option>
                                        <option value="books">Books</option>
                                        <option value="art_supplies">Art Supplies</option>
                                        <option value="furniture">Furniture</option>
                                        <option value="electronics">Electronics</option>
                                        <option value="medical">Medical</option>
                                        <option value="cleaning">Cleaning</option>
                                        <option value="food">Food</option>
                                        <option value="other">Other</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <textarea class="form-control" name="description" rows="3"></textarea>
                        </div>
                        <div class="row">
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label class="form-label">Quantity</label>
                                    <input type="number" class="form-control" name="quantity" min="0" required>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label class="form-label">Unit</label>
                                    <input type="text" class="form-control" name="unit" required>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label class="form-label">Unit Price</label>
                                    <input type="number" class="form-control" name="unit_price" step="0.01" min="0" required>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Supplier</label>
                                    <input type="text" class="form-control" name="supplier">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Reorder Level</label>
                                    <input type="number" class="form-control" name="reorder_level" min="0" required>
                                </div>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Location</label>
                            <input type="text" class="form-control" name="location">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Add Item</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Add Transaction Modal -->
    <div class="modal fade" id="transactionModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add Transaction</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="add_transaction">
                        <input type="hidden" name="inventory_id" id="transaction_inventory_id">
                        <div class="mb-3">
                            <label class="form-label">Transaction Type</label>
                            <select class="form-select" name="transaction_type" required>
                                <option value="purchase">Purchase</option>
                                <option value="usage">Usage</option>
                                <option value="damage">Damage</option>
                                <option value="donation">Donation</option>
                                <option value="return">Return</option>
                                <option value="adjustment">Adjustment</option>
                            </select>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Quantity</label>
                                    <input type="number" class="form-control" name="quantity" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Unit Price</label>
                                    <input type="number" class="form-control" name="unit_price" step="0.01" required>
                                </div>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Notes</label>
                            <textarea class="form-control" name="notes" rows="3"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Add Transaction</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function editItem(itemId) {
            // This would populate an edit modal
            alert('Edit functionality coming soon!');
        }

        function addTransaction(itemId) {
            document.getElementById('transaction_inventory_id').value = itemId;
            new bootstrap.Modal(document.getElementById('transactionModal')).show();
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