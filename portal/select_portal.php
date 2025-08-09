<?php
session_start();

// Check if user has both staff and parent access
if (!isset($_SESSION['staff_id']) || !isset($_SESSION['parent_email'])) {
    header('Location: login.php');
    exit;
}

// Handle portal selection
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $selected_portal = $_POST['portal'] ?? '';
    
    if ($selected_portal === 'staff') {
        header('Location: ../staff/dashboard.php');
        exit;
    } elseif ($selected_portal === 'parent') {
        header('Location: ../parent/dashboard.php');
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Select Portal - Little Stars Daycare</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-color: #667eea;
            --secondary-color: #764ba2;
            --accent-color: #f093fb;
            --success-color: #4facfe;
            --warning-color: #f093fb;
            --danger-color: #ff6b6b;
            --light-bg: #f8fafc;
            --dark-bg: #2c3e50;
            --text-primary: #2c3e50;
            --text-secondary: #6c757d;
            --border-radius: 20px;
            --box-shadow: 0 8px 32px rgba(102,126,234,0.15);
            --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 50%, var(--accent-color) 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            overflow: hidden;
        }

        body::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><defs><pattern id="grain" width="100" height="100" patternUnits="userSpaceOnUse"><circle cx="25" cy="25" r="1" fill="white" opacity="0.1"/><circle cx="75" cy="75" r="1" fill="white" opacity="0.1"/><circle cx="50" cy="10" r="0.5" fill="white" opacity="0.1"/></pattern></defs><rect width="100" height="100" fill="url(%23grain)"/></svg>');
            pointer-events: none;
        }

        .portal-selection-container {
            position: relative;
            z-index: 10;
            width: 100%;
            max-width: 500px;
            padding: 20px;
        }

        .portal-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            padding: 40px;
            text-align: center;
            border: 1px solid rgba(255, 255, 255, 0.2);
            animation: slideInUp 0.6s ease-out;
        }

        @keyframes slideInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .portal-header {
            margin-bottom: 30px;
        }

        .portal-header h1 {
            color: var(--text-primary);
            font-weight: 600;
            margin-bottom: 10px;
            font-size: 2rem;
        }

        .portal-header p {
            color: var(--text-secondary);
            font-size: 1.1rem;
        }

        .user-info {
            background: linear-gradient(135deg, var(--success-color), var(--primary-color));
            color: white;
            padding: 20px;
            border-radius: 15px;
            margin-bottom: 30px;
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.02); }
        }

        .portal-options {
            display: grid;
            gap: 20px;
            margin-bottom: 30px;
        }

        .portal-option {
            background: white;
            border: 2px solid #e9ecef;
            border-radius: 15px;
            padding: 25px;
            cursor: pointer;
            transition: var(--transition);
            position: relative;
            overflow: hidden;
        }

        .portal-option:hover {
            border-color: var(--primary-color);
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(102, 126, 234, 0.2);
        }

        .portal-option.selected {
            border-color: var(--primary-color);
            background: linear-gradient(135deg, rgba(102, 126, 234, 0.1), rgba(118, 75, 162, 0.1));
        }

        .portal-option-icon {
            font-size: 2.5rem;
            margin-bottom: 15px;
            color: var(--primary-color);
        }

        .portal-option h3 {
            color: var(--text-primary);
            font-weight: 600;
            margin-bottom: 10px;
        }

        .portal-option p {
            color: var(--text-secondary);
            font-size: 0.9rem;
            margin-bottom: 0;
        }

        .portal-option input[type="radio"] {
            position: absolute;
            opacity: 0;
        }

        .btn-continue {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            border: none;
            color: white;
            padding: 15px 40px;
            border-radius: 25px;
            font-weight: 600;
            font-size: 1.1rem;
            cursor: pointer;
            transition: var(--transition);
            width: 100%;
            position: relative;
            overflow: hidden;
        }

        .btn-continue:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(102, 126, 234, 0.3);
        }

        .btn-continue:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none;
        }

        .btn-logout {
            background: transparent;
            border: 2px solid var(--danger-color);
            color: var(--danger-color);
            padding: 10px 20px;
            border-radius: 20px;
            font-weight: 500;
            cursor: pointer;
            transition: var(--transition);
            margin-top: 15px;
        }

        .btn-logout:hover {
            background: var(--danger-color);
            color: white;
        }

        .floating-elements {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            pointer-events: none;
            z-index: 1;
        }

        .floating-element {
            position: absolute;
            opacity: 0.1;
            animation: float 6s ease-in-out infinite;
        }

        .floating-element:nth-child(1) {
            top: 20%;
            left: 10%;
            animation-delay: 0s;
        }

        .floating-element:nth-child(2) {
            top: 60%;
            right: 15%;
            animation-delay: 2s;
        }

        .floating-element:nth-child(3) {
            bottom: 30%;
            left: 20%;
            animation-delay: 4s;
        }

        @keyframes float {
            0%, 100% { transform: translateY(0px) rotate(0deg); }
            50% { transform: translateY(-20px) rotate(180deg); }
        }
    </style>
</head>
<body>
    <div class="floating-elements">
        <div class="floating-element">
            <i class="fas fa-child" style="font-size: 3rem; color: var(--accent-color);"></i>
        </div>
        <div class="floating-element">
            <i class="fas fa-graduation-cap" style="font-size: 2.5rem; color: var(--success-color);"></i>
        </div>
        <div class="floating-element">
            <i class="fas fa-heart" style="font-size: 2rem; color: var(--warning-color);"></i>
        </div>
    </div>

    <div class="portal-selection-container">
        <div class="portal-card">
            <div class="portal-header">
                <h1><i class="fas fa-door-open me-2"></i>Welcome!</h1>
                <p>You have access to both portals. Please select which one you'd like to use:</p>
            </div>

            <div class="user-info">
                <h4><i class="fas fa-user me-2"></i><?php echo htmlspecialchars($_SESSION['staff_name'] ?? $_SESSION['parent_name']); ?></h4>
                <p class="mb-0">
                    <i class="fas fa-envelope me-1"></i><?php echo htmlspecialchars($_SESSION['staff_email'] ?? $_SESSION['parent_email']); ?>
                </p>
            </div>

            <form method="POST" id="portalForm">
                <div class="portal-options">
                    <label class="portal-option" for="staff-portal">
                        <input type="radio" name="portal" value="staff" id="staff-portal" required>
                        <div class="portal-option-icon">
                            <i class="fas fa-chalkboard-teacher"></i>
                        </div>
                        <h3>Staff Portal</h3>
                        <p>Access to attendance, activities, reports, and child management</p>
                    </label>

                    <label class="portal-option" for="parent-portal">
                        <input type="radio" name="portal" value="parent" id="parent-portal" required>
                        <div class="portal-option-icon">
                            <i class="fas fa-users"></i>
                        </div>
                        <h3>Parent Portal</h3>
                        <p>View your child's progress, schedules, and communications</p>
                    </label>
                </div>

                <button type="submit" class="btn-continue" id="continueBtn" disabled>
                    <i class="fas fa-arrow-right me-2"></i>Continue to Selected Portal
                </button>
            </form>

            <a href="logout.php" class="btn-logout">
                <i class="fas fa-sign-out-alt me-2"></i>Logout
            </a>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Handle portal selection
        document.querySelectorAll('input[name="portal"]').forEach(radio => {
            radio.addEventListener('change', function() {
                // Remove selected class from all options
                document.querySelectorAll('.portal-option').forEach(option => {
                    option.classList.remove('selected');
                });
                
                // Add selected class to chosen option
                if (this.checked) {
                    this.closest('.portal-option').classList.add('selected');
                    document.getElementById('continueBtn').disabled = false;
                }
            });
        });

        // Handle form submission
        document.getElementById('portalForm').addEventListener('submit', function(e) {
            const selectedPortal = document.querySelector('input[name="portal"]:checked');
            if (!selectedPortal) {
                e.preventDefault();
                alert('Please select a portal to continue.');
                return;
            }
            
            // Add loading state
            const btn = document.getElementById('continueBtn');
            btn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Redirecting...';
            btn.disabled = true;
        });

        // Add click handlers for portal options
        document.querySelectorAll('.portal-option').forEach(option => {
            option.addEventListener('click', function() {
                const radio = this.querySelector('input[type="radio"]');
                radio.checked = true;
                radio.dispatchEvent(new Event('change'));
            });
        });
    </script>
</body>
</html> 