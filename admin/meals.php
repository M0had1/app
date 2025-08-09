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
        case 'add_meal_plan':
            $weekStartDate = sanitizeInput($_POST['week_start_date']);
            $mealType = sanitizeInput($_POST['meal_type']);
            $dayOfWeek = sanitizeInput($_POST['day_of_week']);
            $menuItem = sanitizeInput($_POST['menu_item']);
            $description = sanitizeInput($_POST['description']);
            $nutritionalInfo = sanitizeInput($_POST['nutritional_info']);
            $allergens = sanitizeInput($_POST['allergens']);
            $preparationTime = (int)$_POST['preparation_time'];
            $costPerChild = (float)$_POST['cost_per_child'];
            
            try {
                $stmt = $pdo->prepare("
                    INSERT INTO meal_plans (week_start_date, meal_type, day_of_week, menu_item, description, nutritional_info, allergens, preparation_time, cost_per_child, created_by)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([$weekStartDate, $mealType, $dayOfWeek, $menuItem, $description, $nutritionalInfo, $allergens, $preparationTime, $costPerChild, $_SESSION['admin_id']]);
                
                createNotification('admin', $_SESSION['admin_id'], 'meals', 'Meal Plan Added', "New meal plan added for $dayOfWeek");
                $successMessage = "Meal plan added successfully!";
            } catch (PDOException $e) {
                $errorMessage = "Error adding meal plan: " . $e->getMessage();
            }
            break;
    }
}

// Get current week's meal plans
$currentWeek = date('Y-m-d', strtotime('monday this week'));
try {
    $stmt = $pdo->prepare("
        SELECT * FROM meal_plans 
        WHERE week_start_date = ?
        ORDER BY FIELD(day_of_week, 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'),
               FIELD(meal_type, 'breakfast', 'lunch', 'snack', 'dinner')
    ");
    $stmt->execute([$currentWeek]);
    $currentMealPlans = $stmt->fetchAll();
} catch (PDOException $e) {
    $currentMealPlans = [];
    error_log("Meal plans query failed: " . $e->getMessage());
}

// Get children with allergies
try {
    $stmt = $pdo->query("
        SELECT id, first_name, last_name, allergies 
        FROM children 
        WHERE allergies IS NOT NULL AND allergies != '' AND status = 'active'
    ");
    $childrenWithAllergies = $stmt->fetchAll();
} catch (PDOException $e) {
    $childrenWithAllergies = [];
}

// Get meal statistics
try {
    $stmt = $pdo->query("SELECT COUNT(*) as total_meals FROM meal_plans WHERE week_start_date = '$currentWeek'");
    $totalMeals = $stmt->fetch()['total_meals'];
    
    $stmt = $pdo->query("SELECT AVG(cost_per_child) as avg_cost FROM meal_plans WHERE week_start_date = '$currentWeek'");
    $avgCost = $stmt->fetch()['avg_cost'] ?? 0;
    
    $stmt = $pdo->query("SELECT COUNT(DISTINCT day_of_week) as days_planned FROM meal_plans WHERE week_start_date = '$currentWeek'");
    $daysPlanned = $stmt->fetch()['days_planned'];
} catch (PDOException $e) {
    $totalMeals = 0;
    $avgCost = 0;
    $daysPlanned = 0;
}

$days = ['monday' => 'Monday', 'tuesday' => 'Tuesday', 'wednesday' => 'Wednesday', 'thursday' => 'Thursday', 'friday' => 'Friday', 'saturday' => 'Saturday', 'sunday' => 'Sunday'];
$mealTypes = ['breakfast' => 'Breakfast', 'lunch' => 'Lunch', 'snack' => 'Snack', 'dinner' => 'Dinner'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Meal Planning - Admin Portal</title>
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
        
        .meal-card {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
        }
        
        .allergy-alert {
            background: #fff3cd;
            border-left: 4px solid #ffc107;
        }
        
        .nutrition-info {
            background: #d1ecf1;
            border-left: 4px solid #17a2b8;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #667eea, #764ba2);
            border: none;
        }
        
        .btn-primary:hover {
            background: linear-gradient(135deg, #5a6fd8, #6a4190);
        }
        
        .meal-type-badge {
            font-size: 0.8em;
            padding: 0.25em 0.5em;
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
                        <a class="nav-link text-white" href="inventory.php">
                            <i class="fas fa-boxes me-2"></i> Inventory
                        </a>
                        <a class="nav-link text-white active" href="meals.php">
                            <i class="fas fa-utensils me-2"></i> Meal Planning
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
                        <h2 class="mb-1">Meal Planning</h2>
                        <p class="text-muted">Plan nutritious meals for the children</p>
                    </div>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addMealModal">
                        <i class="fas fa-plus"></i> Add Meal Plan
                    </button>
                </div>

                <!-- Statistics Cards -->
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="card meal-card">
                            <div class="card-body text-center">
                                <h3><?= $totalMeals ?></h3>
                                <p class="mb-0">Total Meals This Week</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card meal-card">
                            <div class="card-body text-center">
                                <h3><?= $daysPlanned ?></h3>
                                <p class="mb-0">Days Planned</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card meal-card">
                            <div class="card-body text-center">
                                <h3><?= formatCurrency($avgCost) ?></h3>
                                <p class="mb-0">Average Cost per Child</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card meal-card">
                            <div class="card-body text-center">
                                <h3><?= count($childrenWithAllergies) ?></h3>
                                <p class="mb-0">Children with Allergies</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Current Week Meal Plan -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="mb-0">This Week's Meal Plan</h5>
                        <small class="text-muted">Week of <?= date('M d, Y', strtotime($currentWeek)) ?></small>
                    </div>
                    <div class="card-body">
                        <?php if (empty($currentMealPlans)): ?>
                            <p class="text-muted text-center">No meal plans for this week. Add some meals to get started!</p>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Day</th>
                                            <th>Breakfast</th>
                                            <th>Lunch</th>
                                            <th>Snack</th>
                                            <th>Dinner</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($days as $dayKey => $dayName): ?>
                                            <tr>
                                                <td><strong><?= $dayName ?></strong></td>
                                                <?php foreach ($mealTypes as $mealKey => $mealName): ?>
                                                    <td>
                                                        <?php
                                                        $meal = array_filter($currentMealPlans, function($m) use ($dayKey, $mealKey) {
                                                            return $m['day_of_week'] === $dayKey && $m['meal_type'] === $mealKey;
                                                        });
                                                        $meal = reset($meal);
                                                        ?>
                                                        <?php if ($meal): ?>
                                                            <div class="meal-item">
                                                                <strong><?= htmlspecialchars($meal['menu_item']) ?></strong>
                                                                <br>
                                                                <small class="text-muted"><?= htmlspecialchars($meal['description']) ?></small>
                                                                <?php if ($meal['allergens']): ?>
                                                                    <br>
                                                                    <span class="badge bg-warning meal-type-badge">
                                                                        <i class="fas fa-exclamation-triangle"></i> Allergens
                                                                    </span>
                                                                <?php endif; ?>
                                                                <br>
                                                                <small class="text-success"><?= formatCurrency($meal['cost_per_child']) ?> per child</small>
                                                            </div>
                                                        <?php else: ?>
                                                            <span class="text-muted">-</span>
                                                        <?php endif; ?>
                                                    </td>
                                                <?php endforeach; ?>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Allergy Alerts -->
                <?php if (!empty($childrenWithAllergies)): ?>
                    <div class="card mb-4">
                        <div class="card-header bg-warning text-dark">
                            <h5 class="mb-0"><i class="fas fa-exclamation-triangle me-2"></i>Allergy Alerts</h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <?php foreach ($childrenWithAllergies as $child): ?>
                                    <div class="col-md-6 mb-3">
                                        <div class="card allergy-alert">
                                            <div class="card-body">
                                                <h6 class="card-title"><?= htmlspecialchars($child['first_name'] . ' ' . $child['last_name']) ?></h6>
                                                <p class="card-text">
                                                    <strong>Allergies:</strong> <?= htmlspecialchars($child['allergies']) ?>
                                                </p>
                                                <button class="btn btn-sm btn-warning" onclick="viewChildDetails(<?= $child['id'] ?>)">
                                                    View Details
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Nutritional Guidelines -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Nutritional Guidelines</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="nutrition-info p-3 rounded">
                                    <h6><i class="fas fa-apple-alt me-2"></i>Breakfast Guidelines</h6>
                                    <ul class="mb-0">
                                        <li>Include whole grains</li>
                                        <li>Add protein (eggs, yogurt)</li>
                                        <li>Include fruits</li>
                                        <li>Limit added sugars</li>
                                    </ul>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="nutrition-info p-3 rounded">
                                    <h6><i class="fas fa-carrot me-2"></i>Lunch Guidelines</h6>
                                    <ul class="mb-0">
                                        <li>Lean protein source</li>
                                        <li>Colorful vegetables</li>
                                        <li>Whole grains</li>
                                        <li>Healthy fats</li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                        <div class="row mt-3">
                            <div class="col-md-6">
                                <div class="nutrition-info p-3 rounded">
                                    <h6><i class="fas fa-cookie-bite me-2"></i>Snack Guidelines</h6>
                                    <ul class="mb-0">
                                        <li>Fruits or vegetables</li>
                                        <li>Nuts or seeds (if no allergies)</li>
                                        <li>Whole grain crackers</li>
                                        <li>Limit processed snacks</li>
                                    </ul>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="nutrition-info p-3 rounded">
                                    <h6><i class="fas fa-fish me-2"></i>Dinner Guidelines</h6>
                                    <ul class="mb-0">
                                        <li>Lean protein</li>
                                        <li>Complex carbohydrates</li>
                                        <li>Vegetables</li>
                                        <li>Moderate portions</li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Add Meal Plan Modal -->
    <div class="modal fade" id="addMealModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add Meal Plan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="add_meal_plan">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Week Start Date</label>
                                    <input type="date" class="form-control" name="week_start_date" value="<?= $currentWeek ?>" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Day of Week</label>
                                    <select class="form-select" name="day_of_week" required>
                                        <option value="">Select Day</option>
                                        <?php foreach ($days as $key => $day): ?>
                                            <option value="<?= $key ?>"><?= $day ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Meal Type</label>
                                    <select class="form-select" name="meal_type" required>
                                        <option value="">Select Meal Type</option>
                                        <?php foreach ($mealTypes as $key => $type): ?>
                                            <option value="<?= $key ?>"><?= $type ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Preparation Time (minutes)</label>
                                    <input type="number" class="form-control" name="preparation_time" min="0" required>
                                </div>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Menu Item</label>
                            <input type="text" class="form-control" name="menu_item" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <textarea class="form-control" name="description" rows="3"></textarea>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Nutritional Information</label>
                                    <textarea class="form-control" name="nutritional_info" rows="3" placeholder="e.g., Protein: 15g, Fiber: 3g, Calories: 250"></textarea>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Allergens</label>
                                    <textarea class="form-control" name="allergens" rows="3" placeholder="e.g., Nuts, Dairy, Gluten"></textarea>
                                </div>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Cost per Child</label>
                            <input type="number" class="form-control" name="cost_per_child" step="0.01" min="0" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Add Meal Plan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function viewChildDetails(childId) {
            // This would open a modal with child details
            alert('Child details feature coming soon!');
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