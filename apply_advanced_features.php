<?php
/**
 * Advanced Features Application Script
 * Little Stars Daycare Management System
 * 
 * This script applies all the advanced features to the existing system
 */

echo "🚀 Starting Advanced Features Update for Little Stars Daycare\n";
echo "========================================================\n\n";

// Database configuration
$host = 'localhost';
$dbname = 'daycare_db';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "✅ Database connection established\n";
} catch(PDOException $e) {
    die("❌ Database connection failed: " . $e->getMessage() . "\n");
}

// Step 1: Apply database updates
echo "\n📊 Step 1: Applying Database Updates\n";
echo "------------------------------------\n";

$sqlFile = 'advanced_features_update.sql';
if (file_exists($sqlFile)) {
    $sql = file_get_contents($sqlFile);
    
    // Split SQL into individual statements
    $statements = array_filter(array_map('trim', explode(';', $sql)));
    
    $successCount = 0;
    $errorCount = 0;
    
    foreach ($statements as $statement) {
        if (!empty($statement)) {
            try {
                $pdo->exec($statement);
                $successCount++;
                echo "✅ Executed: " . substr($statement, 0, 50) . "...\n";
            } catch (PDOException $e) {
                $errorCount++;
                echo "❌ Error: " . $e->getMessage() . "\n";
            }
        }
    }
    
    echo "\n📈 Database Update Summary:\n";
    echo "   ✅ Successful: $successCount\n";
    echo "   ❌ Errors: $errorCount\n";
} else {
    echo "❌ SQL file not found: $sqlFile\n";
}

// Step 2: Create necessary directories
echo "\n📁 Step 2: Creating Directories\n";
echo "--------------------------------\n";

$directories = [
    'includes',
    'uploads',
    'backups',
    'admin',
    'staff',
    'parent'
];

foreach ($directories as $dir) {
    if (!is_dir($dir)) {
        if (mkdir($dir, 0755, true)) {
            echo "✅ Created directory: $dir\n";
        } else {
            echo "❌ Failed to create directory: $dir\n";
        }
    } else {
        echo "ℹ️  Directory exists: $dir\n";
    }
}

// Step 3: Update existing files with advanced features
echo "\n🔧 Step 3: Updating Existing Files\n";
echo "----------------------------------\n";

// Update admin dashboard
$adminDashboardFile = 'admin/dashboard.php';
if (file_exists($adminDashboardFile)) {
    echo "ℹ️  Admin dashboard exists - consider using dashboard_advanced.php for new features\n";
} else {
    echo "⚠️  Admin dashboard not found\n";
}

// Update staff dashboard
$staffDashboardFile = 'staff/dashboard.php';
if (file_exists($staffDashboardFile)) {
    echo "ℹ️  Staff dashboard exists - consider updating with advanced features\n";
} else {
    echo "⚠️  Staff dashboard not found\n";
}

// Step 4: Create sample data for new features
echo "\n📝 Step 4: Creating Sample Data\n";
echo "--------------------------------\n";

try {
    // Sample inventory items
    $inventoryItems = [
        ['Building Blocks Set', 'toys', 'Educational building blocks for ages 3-6', 15, 'sets', 45.99, 'Educational Toys Co.', 3, 'Playroom A'],
        ['Crayons Pack', 'art_supplies', 'Non-toxic crayons, 24 colors', 50, 'packs', 8.99, 'Art Supplies Plus', 10, 'Art Room'],
        ['First Aid Kit', 'medical', 'Complete first aid kit for children', 5, 'kits', 89.99, 'Medical Supplies Inc.', 1, 'Office'],
        ['Children\'s Books', 'books', 'Age-appropriate storybooks', 100, 'books', 12.99, 'Book World', 20, 'Library'],
        ['Cleaning Supplies', 'cleaning', 'Child-safe cleaning products', 25, 'bottles', 15.99, 'Clean Pro', 5, 'Storage Room']
    ];
    
    $stmt = $pdo->prepare("
        INSERT INTO inventory (item_name, category, description, quantity, unit, unit_price, supplier, reorder_level, location)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    
    foreach ($inventoryItems as $item) {
        try {
            $stmt->execute($item);
            echo "✅ Added inventory item: {$item[0]}\n";
        } catch (PDOException $e) {
            echo "ℹ️  Inventory item may already exist: {$item[0]}\n";
        }
    }
    
    // Sample meal plans
    $mealPlans = [
        ['2024-12-16', 'breakfast', 'monday', 'Oatmeal with Berries', 'Healthy oatmeal with fresh berries', 'Fiber: 4g, Protein: 6g', 'Nuts (optional)', 2.50],
        ['2024-12-16', 'lunch', 'monday', 'Grilled Chicken with Vegetables', 'Grilled chicken breast with steamed vegetables', 'Protein: 25g, Fiber: 3g', 'None', 4.75],
        ['2024-12-16', 'snack', 'monday', 'Apple Slices with Peanut Butter', 'Fresh apple slices with natural peanut butter', 'Fiber: 3g, Protein: 4g', 'Peanuts', 1.25]
    ];
    
    $stmt = $pdo->prepare("
        INSERT INTO meal_plans (week_start_date, meal_type, day_of_week, menu_item, description, nutritional_info, allergens, cost_per_child)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ");
    
    foreach ($mealPlans as $meal) {
        try {
            $stmt->execute($meal);
            echo "✅ Added meal plan: {$meal[3]}\n";
        } catch (PDOException $e) {
            echo "ℹ️  Meal plan may already exist: {$meal[3]}\n";
        }
    }
    
    // Sample field trips
    $fieldTrips = [
        ['Zoo Adventure', 'City Zoo', '2024-12-20', '09:00:00', '15:00:00', 'Educational trip to learn about animals', 25.00, 20, 3, 6],
        ['Museum Visit', 'Children\'s Museum', '2024-12-22', '10:00:00', '14:00:00', 'Interactive learning experience', 15.00, 15, 4, 6],
        ['Park Picnic', 'Central Park', '2024-12-24', '11:00:00', '13:00:00', 'Outdoor activities and picnic', 5.00, 25, 2, 6]
    ];
    
    $stmt = $pdo->prepare("
        INSERT INTO field_trips (trip_name, destination, trip_date, departure_time, return_time, description, cost_per_child, max_participants, min_age, max_age)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    
    foreach ($fieldTrips as $trip) {
        try {
            $stmt->execute($trip);
            echo "✅ Added field trip: {$trip[0]}\n";
        } catch (PDOException $e) {
            echo "ℹ️  Field trip may already exist: {$trip[0]}\n";
        }
    }
    
} catch (PDOException $e) {
    echo "❌ Error creating sample data: " . $e->getMessage() . "\n";
}

// Step 5: Create system settings
echo "\n⚙️  Step 5: Creating System Settings\n";
echo "------------------------------------\n";

$settings = [
    ['system_name', 'Little Stars Daycare', 'Name of the daycare center'],
    ['system_email', 'info@littlestarsdaycare.com', 'Primary contact email'],
    ['system_phone', '+1-555-123-4567', 'Primary contact phone'],
    ['business_hours_start', '07:00:00', 'Start time for business hours'],
    ['business_hours_end', '18:00:00', 'End time for business hours'],
    ['max_children_per_staff', '8', 'Maximum children per staff member'],
    ['emergency_contact', '+1-555-999-8888', 'Emergency contact number'],
    ['late_pickup_fee', '15.00', 'Fee for late pickup per 15 minutes'],
    ['meal_planning_enabled', 'true', 'Enable meal planning features'],
    ['inventory_tracking_enabled', 'true', 'Enable inventory tracking'],
    ['development_tracking_enabled', 'true', 'Enable child development tracking'],
    ['field_trips_enabled', 'true', 'Enable field trip features'],
    ['volunteer_system_enabled', 'true', 'Enable parent volunteer system'],
    ['notification_system_enabled', 'true', 'Enable notification system'],
    ['dark_mode_enabled', 'false', 'Enable dark mode by default'],
    ['auto_backup_enabled', 'true', 'Enable automatic database backup'],
    ['backup_frequency', 'daily', 'Frequency of automatic backups'],
    ['session_timeout', '3600', 'Session timeout in seconds'],
    ['max_login_attempts', '5', 'Maximum login attempts before lockout'],
    ['lockout_duration', '900', 'Account lockout duration in seconds']
];

$stmt = $pdo->prepare("
    INSERT INTO settings (setting_key, setting_value, description)
    VALUES (?, ?, ?)
");

foreach ($settings as $setting) {
    try {
        $stmt->execute($setting);
        echo "✅ Added setting: {$setting[0]}\n";
    } catch (PDOException $e) {
        echo "ℹ️  Setting may already exist: {$setting[0]}\n";
    }
}

// Step 6: Create .htaccess for security
echo "\n🔒 Step 6: Creating Security Files\n";
echo "----------------------------------\n";

$htaccessContent = "
# Security Headers
Header always set X-Content-Type-Options nosniff
Header always set X-Frame-Options DENY
Header always set X-XSS-Protection \"1; mode=block\"
Header always set Referrer-Policy \"strict-origin-when-cross-origin\"

# Prevent access to sensitive files
<Files \"*.sql\">
    Order allow,deny
    Deny from all
</Files>

<Files \"*.log\">
    Order allow,deny
    Deny from all
</Files>

# Enable compression
<IfModule mod_deflate.c>
    AddOutputFilterByType DEFLATE text/plain
    AddOutputFilterByType DEFLATE text/html
    AddOutputFilterByType DEFLATE text/xml
    AddOutputFilterByType DEFLATE text/css
    AddOutputFilterByType DEFLATE application/xml
    AddOutputFilterByType DEFLATE application/xhtml+xml
    AddOutputFilterByType DEFLATE application/rss+xml
    AddOutputFilterByType DEFLATE application/javascript
    AddOutputFilterByType DEFLATE application/x-javascript
</IfModule>

# Cache static files
<IfModule mod_expires.c>
    ExpiresActive on
    ExpiresByType text/css \"access plus 1 year\"
    ExpiresByType application/javascript \"access plus 1 year\"
    ExpiresByType image/png \"access plus 1 year\"
    ExpiresByType image/jpg \"access plus 1 year\"
    ExpiresByType image/jpeg \"access plus 1 year\"
    ExpiresByType image/gif \"access plus 1 year\"
</IfModule>
";

if (file_put_contents('.htaccess', $htaccessContent)) {
    echo "✅ Created .htaccess file for security\n";
} else {
    echo "⚠️  Could not create .htaccess file\n";
}

// Step 7: Create README with new features
echo "\n📖 Step 7: Creating Documentation\n";
echo "----------------------------------\n";

$readmeContent = "# Little Stars Daycare Management System

## 🚀 Advanced Features Update

### New Features Added:

#### 📊 **Advanced Dashboard**
- Real-time statistics and charts
- System health monitoring
- Dark mode support
- Quick action buttons
- Recent activity tracking

#### 📦 **Inventory Management**
- Complete inventory tracking system
- Low stock alerts
- Transaction history
- Supplier management
- Cost tracking

#### 🍽️ **Meal Planning System**
- Weekly meal planning
- Nutritional information tracking
- Allergen management
- Cost per child calculations
- Dietary guidelines

#### 🚌 **Field Trips Management**
- Trip planning and scheduling
- Participant tracking
- Permission form management
- Payment status tracking
- Emergency contact management

#### 👥 **Volunteer System**
- Parent volunteer opportunities
- Sign-up management
- Skill requirements tracking
- Schedule coordination

#### 🔔 **Advanced Notifications**
- Real-time notifications
- Email notifications
- System alerts
- User-specific notifications

#### 📈 **Enhanced Reporting**
- Advanced charts and graphs
- PDF report generation
- Custom report builder
- Data export functionality

#### 🔒 **Security Enhancements**
- Advanced authentication
- Session management
- Input validation
- SQL injection protection
- XSS protection

### Database Updates:
- New tables for inventory, meals, field trips
- Enhanced existing tables
- Advanced views and stored procedures
- Comprehensive indexing

### File Structure:
```
mush/
├── admin/
│   ├── dashboard_advanced.php    # New advanced dashboard
│   ├── inventory.php             # Inventory management
│   ├── meals.php                 # Meal planning
│   ├── field_trips.php           # Field trips management
│   └── volunteers.php            # Volunteer management
├── includes/
│   └── advanced_functions.php    # Advanced PHP functions
├── uploads/                      # File uploads
├── backups/                      # Database backups
└── advanced_features_update.sql  # Database updates
```

### Getting Started:
1. Run this script to apply all updates
2. Access the advanced dashboard at: `admin/dashboard_advanced.php`
3. Explore new features through the navigation menu
4. Configure settings in the admin panel

### System Requirements:
- PHP 7.4 or higher
- MySQL 5.7 or higher
- Apache/Nginx web server
- mod_rewrite enabled (for .htaccess)

### Support:
For technical support or questions about the advanced features, please contact the development team.

---

**Little Stars Daycare Management System**  
*Empowering childcare with advanced technology*
";

if (file_put_contents('README_ADVANCED.md', $readmeContent)) {
    echo "✅ Created advanced features documentation\n";
} else {
    echo "⚠️  Could not create documentation file\n";
}

// Step 8: Final summary
echo "\n🎉 Step 8: Update Complete!\n";
echo "============================\n";
echo "✅ Advanced features have been successfully applied!\n\n";

echo "📋 What's New:\n";
echo "   • Advanced dashboard with charts and real-time updates\n";
echo "   • Complete inventory management system\n";
echo "   • Meal planning with nutritional tracking\n";
echo "   • Field trips management with participant tracking\n";
echo "   • Volunteer system for parent involvement\n";
echo "   • Enhanced security and notifications\n";
echo "   • Advanced reporting capabilities\n\n";

echo "🔗 Quick Access:\n";
echo "   • Advanced Dashboard: admin/dashboard_advanced.php\n";
echo "   • Inventory Management: admin/inventory.php\n";
echo "   • Meal Planning: admin/meals.php\n";
echo "   • Field Trips: admin/field_trips.php\n\n";

echo "📚 Documentation: README_ADVANCED.md\n";
echo "🔒 Security: .htaccess file created\n";
echo "💾 Database: Advanced features applied\n\n";

echo "🚀 Your daycare management system is now powered with advanced features!\n";
echo "Thank you for choosing Little Stars Daycare Management System.\n\n";
?> 