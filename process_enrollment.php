<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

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

// Check if form was submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // Debug: Log the POST data
    error_log("Enrollment form submitted with data: " . print_r($_POST, true));
    
    // Validate required fields
    $required_fields = [
        'child_first_name', 'child_last_name', 'date_of_birth', 'gender', 'program_type',
        'schedule_type', 'parent_name', 'parent_phone', 'parent_email', 'parent_id_number', 'address',
        'enrollment_date', 'payment_method', 'payment_confirmed', 'terms_accepted'
    ];
    
    $errors = [];
    foreach ($required_fields as $field) {
        if (empty($_POST[$field])) {
            $errors[] = ucfirst(str_replace('_', ' ', $field)) . " is required.";
        }
    }
    
    // Validate email
    if (!filter_var($_POST['parent_email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Please enter a valid email address.";
    }
    
    // Validate phone numbers (10 digits only)
    $phone_fields = ['parent_phone'];
    if (!empty($_POST['emergency_contact'])) {
        $phone_fields[] = 'emergency_contact';
    }
    if (!empty($_POST['payment_phone'])) {
        $phone_fields[] = 'payment_phone';
    }
    
    foreach ($phone_fields as $field) {
        $phone = preg_replace('/\D/', '', $_POST[$field]); // Remove non-digits
        if (strlen($phone) !== 10) {
            $errors[] = ucfirst(str_replace('_', ' ', $field)) . " must be exactly 10 digits.";
        }
    }
    
    // Validate date of birth (child should be between 2 and 10 years old)
    $dob = new DateTime($_POST['date_of_birth']);
    $today = new DateTime();
    $age = $today->diff($dob)->y;
    if ($age < 2 || $age > 10) {
        $errors[] = "Child must be between 2 and 10 years old for enrollment.";
    }
    
    // Validate enrollment date (should be in the future)
    $enrollment_date = new DateTime($_POST['enrollment_date']);
    if ($enrollment_date <= $today) {
        $errors[] = "Enrollment date must be in the future.";
    }
    
    // Handle file upload for parent ID image
    $parent_id_image_path = null;
    if (isset($_FILES['parent_id_image']) && $_FILES['parent_id_image']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = 'uploads/id_images/';
        
        // Create directory if it doesn't exist
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }
        
        $file_info = pathinfo($_FILES['parent_id_image']['name']);
        $file_extension = strtolower($file_info['extension']);
        
        // Validate file type
        $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif'];
        if (!in_array($file_extension, $allowed_extensions)) {
            $errors[] = "ID image must be a JPG, PNG, or GIF file.";
        }
        
        // Validate file size (max 5MB)
        if ($_FILES['parent_id_image']['size'] > 5 * 1024 * 1024) {
            $errors[] = "ID image file size must be less than 5MB.";
        }
        
        if (empty($errors)) {
            // Generate unique filename
            $unique_filename = 'id_' . time() . '_' . uniqid() . '.' . $file_extension;
            $upload_path = $upload_dir . $unique_filename;
            
            if (move_uploaded_file($_FILES['parent_id_image']['tmp_name'], $upload_path)) {
                $parent_id_image_path = $upload_path;
            } else {
                $errors[] = "Failed to upload ID image. Please try again.";
            }
        }
    } else {
        $errors[] = "Parent ID image is required.";
    }
    
    // If there are errors, redirect back with error message
    if (!empty($errors)) {
        $error_message = implode(" ", $errors);
        error_log("Enrollment validation errors: " . $error_message);
        header("Location: index.php?error=" . urlencode($error_message) . "#enrollment");
        exit;
    }
    
    try {
        // Check if enrollment_applications table exists
        $stmt = $pdo->query("SHOW TABLES LIKE 'enrollment_applications'");
        if ($stmt->rowCount() == 0) {
            throw new Exception("enrollment_applications table does not exist");
        }
        
        // Insert enrollment application into database
        $stmt = $pdo->prepare("
            INSERT INTO enrollment_applications (
                child_first_name, child_last_name, date_of_birth, gender, program_type, schedule_type,
                allergies, medical_conditions, parent_name, parent_phone, parent_email, parent_id_number,
                parent_id_image, parent_occupation, emergency_contact, emergency_contact_name, address, enrollment_date, 
                payment_method, payment_phone, payment_amount, payment_confirmed, payment_date,
                terms_accepted, status, created_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', NOW())
        ");
        
        $result = $stmt->execute([
            $_POST['child_first_name'],
            $_POST['child_last_name'],
            $_POST['date_of_birth'],
            $_POST['gender'],
            $_POST['program_type'],
            $_POST['schedule_type'],
            $_POST['allergies'] ?? null,
            $_POST['medical_conditions'] ?? null,
            $_POST['parent_name'],
            preg_replace('/\D/', '', $_POST['parent_phone']), // Store only digits
            $_POST['parent_email'],
            $_POST['parent_id_number'],
            $parent_id_image_path,
            $_POST['parent_occupation'] ?? null,
            !empty($_POST['emergency_contact']) ? preg_replace('/\D/', '', $_POST['emergency_contact']) : null, // Store only digits
            $_POST['emergency_contact_name'] ?? null,
            $_POST['address'],
            $_POST['enrollment_date'],
            $_POST['payment_method'],
            !empty($_POST['payment_phone']) ? preg_replace('/\D/', '', $_POST['payment_phone']) : null, // Store only digits
            $_POST['payment_amount'] ?? 1000.00,
            $_POST['payment_confirmed'] ? 1 : 0,
            $_POST['payment_date'] ?? null,
            $_POST['terms_accepted'] ? 1 : 0
        ]);
        
        if (!$result) {
            throw new Exception("Failed to insert enrollment application");
        }
        
        $application_id = $pdo->lastInsertId();
        error_log("Enrollment application inserted successfully with ID: " . $application_id);
        
        // Send confirmation email to parent
        $to = $_POST['parent_email'];
        $subject = "Enrollment Application Received - Little Stars Daycare";
        $message = "
        Dear " . $_POST['parent_name'] . ",
        
        Thank you for submitting your enrollment application for " . $_POST['child_first_name'] . " " . $_POST['child_last_name'] . " at Little Stars Daycare.
        
        Application Details:
        - Application ID: #" . $application_id . "
        - Child: " . $_POST['child_first_name'] . " " . $_POST['child_last_name'] . "
        - Program: " . ucfirst($_POST['program_type']) . "
        - Schedule: " . ucfirst(str_replace('_', ' ', $_POST['schedule_type'])) . "
        - Preferred Start Date: " . $_POST['enrollment_date'] . "
        - Payment Method: " . ucfirst(str_replace('_', ' ', $_POST['payment_method'])) . "
        
        Next Steps:
        1. Our admin team will review your application within 24 hours
        2. You will receive a phone call or email with the review results
        3. If approved, we will schedule an orientation meeting
        4. Payment of the " . number_format($_POST['payment_amount'] ?? 1000, 2) . " KSH enrollment fee will be collected during orientation
        
        Please ensure you have the following documents ready for the orientation:
        - Child's birth certificate
        - Immunization records
        - Emergency contact information
        - Any medical documentation if applicable
        
        If you have any questions, please contact us at (555) 123-4567 or info@littlestarsdaycare.com
        
        Best regards,
        Little Stars Daycare Team
        ";
        
        $headers = "From: info@littlestarsdaycare.com\r\n";
        $headers .= "Reply-To: info@littlestarsdaycare.com\r\n";
        $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";
        
        // Send email (commented out for development - uncomment in production)
        // mail($to, $subject, $message, $headers);
        
        // Send notification email to admin
        $admin_subject = "New Enrollment Application - " . $_POST['child_first_name'] . " " . $_POST['child_last_name'];
        $admin_message = "
        A new enrollment application has been submitted:
        
        Application ID: #" . $application_id . "
        Child: " . $_POST['child_first_name'] . " " . $_POST['child_last_name'] . "
        Date of Birth: " . $_POST['date_of_birth'] . "
        Gender: " . ucfirst($_POST['gender']) . "
        Program: " . ucfirst($_POST['program_type']) . "
        Schedule: " . ucfirst(str_replace('_', ' ', $_POST['schedule_type'])) . "
        Parent: " . $_POST['parent_name'] . "
        Phone: " . $_POST['parent_phone'] . "
        Email: " . $_POST['parent_email'] . "
        Preferred Start Date: " . $_POST['enrollment_date'] . "
        Payment Method: " . ucfirst(str_replace('_', ' ', $_POST['payment_method'])) . "
        Payment Amount: " . number_format($_POST['payment_amount'] ?? 1000, 2) . " KSH
        
        Please review this application in the admin panel.
        ";
        
        // Send admin notification (commented out for development)
        // mail('admin@littlestarsdaycare.com', $admin_subject, $admin_message, $headers);
        
        // Redirect with success message
        $success_message = "Enrollment application submitted successfully! Application ID: #" . $application_id . ". You will receive a confirmation email shortly.";
        header("Location: index.php?success=" . urlencode($success_message) . "#enrollment");
        exit;
        
    } catch (Exception $e) {
        error_log("Enrollment error: " . $e->getMessage());
        $error_message = "An error occurred while submitting your application: " . $e->getMessage() . ". Please try again or contact us directly.";
        header("Location: index.php?error=" . urlencode($error_message) . "#enrollment");
        exit;
    }
    
} else {
    // If not POST request, redirect to home page
    header("Location: index.php");
    exit;
}
?> 