<?php
define('SECURE_ACCESS', true);
require_once '../includes/advanced_functions.php';

// Authenticate admin
authenticateUser('admin', 'login.php');

$pdo = getAdvancedDatabaseConnection();
$admin_id = $_SESSION['admin_id'] ?? 1;

// Get dashboard statistics
$stats = getDashboardStats('admin', $admin_id);

// Get unread notifications
$unreadNotifications = getUnreadNotificationsCount('admin', $admin_id);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Advanced Dashboard - Admin Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --primary-color: #667eea;
            --secondary-color: #764ba2;
            --success-color: #28a745;
            --warning-color: #ffc107;
            --danger-color: #dc3545;
            --dark-color: #343a40;
            --light-color: #f8f9fa;
        }

        body {
            background: linear-gradient(135deg, #f8fafc 0%, #e0e7ff 100%);
            font-family: 'Segoe UI', 'Roboto', Arial, sans-serif;
            color: #222;
        }

        .main-content {
            background: #f8f9fa;
            min-height: 100vh;
            border-radius: 24px;
            box-shadow: 0 4px 24px rgba(102,126,234,0.08);
            animation: fadeInUp 1s;
        }

        .stat-card {
            background: #fff;
            border-radius: 18px;
            box-shadow: 0 2px 10px rgba(102,126,234,0.08);
            transition: transform 0.3s cubic-bezier(.4,2,.6,1), box-shadow 0.3s;
            animation: fadeInUp 1.1s;
            border: none;
        }

        .stat-card:hover {
            transform: translateY(-6px) scale(1.02);
            box-shadow: 0 8px 32px rgba(102,126,234,0.18);
        }

        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            color: white;
        }

        .quick-actions {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 30px;
        }

        .quick-action-btn {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            border: none;
            border-radius: 12px;
            padding: 15px;
            text-align: center;
            transition: all 0.3s ease;
            text-decoration: none;
            display: block;
        }

        .quick-action-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(102,126,234,0.3);
            color: white;
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Main Content -->
            <div class="col-12 main-content p-4">
                <!-- Header -->
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h2 class="mb-1">Advanced Dashboard</h2>
                        <p class="text-muted">Welcome back, Administrator!</p>
                    </div>
                    <div class="d-flex align-items-center gap-3">
                        <a href="admin_dashboard.php" class="btn btn-outline-primary">
                            <i class="fas fa-arrow-left me-2"></i>Back to Main Dashboard
                        </a>
                    </div>
                </div>

                <!-- Quick Actions -->
                <div class="quick-actions">
                    <a href="children.php?action=add" class="quick-action-btn">
                        <i class="fas fa-plus-circle mb-2"></i>
                        <div>Add Child</div>
                    </a>
                    <a href="staff.php?action=add" class="quick-action-btn">
                        <i class="fas fa-user-plus mb-2"></i>
                        <div>Add Staff</div>
                    </a>
                    <a href="payments.php?action=process" class="quick-action-btn">
                        <i class="fas fa-credit-card mb-2"></i>
                        <div>Process Payment</div>
                    </a>
                    <a href="reports.php" class="quick-action-btn">
                        <i class="fas fa-file-alt mb-2"></i>
                        <div>Generate Report</div>
                    </a>
                </div>

                <!-- Statistics Cards -->
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="stat-card card">
                            <div class="card-body">
                                <div class="d-flex align-items-center">
                                    <div class="stat-icon bg-primary">
                                        <i class="fas fa-child"></i>
                                    </div>
                                    <div class="ms-3">
                                        <h3 class="mb-0"><?= $stats['total_children'] ?? 0 ?></h3>
                                        <p class="text-muted mb-0">Active Children</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card card">
                            <div class="card-body">
                                <div class="d-flex align-items-center">
                                    <div class="stat-icon bg-success">
                                        <i class="fas fa-users"></i>
                                    </div>
                                    <div class="ms-3">
                                        <h3 class="mb-0"><?= $stats['total_staff'] ?? 0 ?></h3>
                                        <p class="text-muted mb-0">Staff Members</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card card">
                            <div class="card-body">
                                <div class="d-flex align-items-center">
                                    <div class="stat-icon bg-warning">
                                        <i class="fas fa-credit-card"></i>
                                    </div>
                                    <div class="ms-3">
                                        <h3 class="mb-0"><?= $stats['pending_payments'] ?? 0 ?></h3>
                                        <p class="text-muted mb-0">Pending Payments</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card card">
                            <div class="card-body">
                                <div class="d-flex align-items-center">
                                    <div class="stat-icon bg-danger">
                                        <i class="fas fa-exclamation-triangle"></i>
                                    </div>
                                    <div class="ms-3">
                                        <h3 class="mb-0"><?= $stats['today_incidents'] ?? 0 ?></h3>
                                        <p class="text-muted mb-0">Today's Incidents</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Additional Quick Links -->
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <div class="card">
                            <div class="card-header">
                                <h6 class="mb-0">
                                    <i class="fas fa-tasks me-2"></i>
                                    Daily Operations
                                </h6>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-6 mb-2">
                                        <a href="attendance.php" class="btn btn-outline-primary btn-sm w-100">
                                            <i class="fas fa-clipboard-check me-1"></i>Attendance
                                        </a>
                                    </div>
                                    <div class="col-6 mb-2">
                                        <a href="activities.php" class="btn btn-outline-success btn-sm w-100">
                                            <i class="fas fa-gamepad me-1"></i>Activities
                                        </a>
                                    </div>
                                    <div class="col-6 mb-2">
                                        <a href="schedules.php" class="btn btn-outline-info btn-sm w-100">
                                            <i class="fas fa-calendar me-1"></i>Schedules
                                        </a>
                                    </div>
                                    <div class="col-6 mb-2">
                                        <a href="messages.php" class="btn btn-outline-warning btn-sm w-100">
                                            <i class="fas fa-envelope me-1"></i>Messages
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <div class="card">
                            <div class="card-header">
                                <h6 class="mb-0">
                                    <i class="fas fa-cogs me-2"></i>
                                    System Management
                                </h6>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-6 mb-2">
                                        <a href="documents.php" class="btn btn-outline-secondary btn-sm w-100">
                                            <i class="fas fa-file-alt me-1"></i>Documents
                                        </a>
                                    </div>
                                    <div class="col-6 mb-2">
                                        <a href="inventory.php" class="btn btn-outline-dark btn-sm w-100">
                                            <i class="fas fa-boxes me-1"></i>Inventory
                                        </a>
                                    </div>
                                    <div class="col-6 mb-2">
                                        <a href="meals.php" class="btn btn-outline-success btn-sm w-100">
                                            <i class="fas fa-utensils me-1"></i>Meals
                                        </a>
                                    </div>
                                    <div class="col-6 mb-2">
                                        <a href="field_trips.php" class="btn btn-outline-info btn-sm w-100">
                                            <i class="fas fa-bus me-1"></i>Field Trips
                                        </a>
                                    </div>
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
        // Log dashboard access
        document.addEventListener('DOMContentLoaded', function() {
            console.log('Advanced dashboard loaded with streamlined interface');
        });
    </script>
</body>
</html> 