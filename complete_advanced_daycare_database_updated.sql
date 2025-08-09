-- =====================================================
-- COMPLETE ADVANCED DAYCARE DATABASE - UPDATED VERSION
-- Little Stars Daycare Management System
-- Includes all new features: staff assignments, enhanced enrollments, etc.
-- =====================================================

-- Create database
CREATE DATABASE IF NOT EXISTS daycare_db;
USE daycare_db;

-- =====================================================
-- CORE TABLES
-- =====================================================

-- Admin users table
CREATE TABLE IF NOT EXISTS admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    email VARCHAR(100) NOT NULL,
    role ENUM('super_admin', 'admin', 'manager') DEFAULT 'admin',
    status ENUM('active', 'inactive', 'suspended') DEFAULT 'active',
    last_login TIMESTAMP NULL,
    login_attempts INT DEFAULT 0,
    password_changed_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_admins_username (username),
    INDEX idx_admins_status (status),
    INDEX idx_admins_role (role)
);

-- Staff table (enhanced with new fields)
CREATE TABLE IF NOT EXISTS staff (
    id INT AUTO_INCREMENT PRIMARY KEY,
    first_name VARCHAR(50) NOT NULL,
    last_name VARCHAR(50) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    phone VARCHAR(20) NOT NULL,
    position ENUM('director', 'teacher', 'assistant', 'specialist') NOT NULL,
    hire_date DATE NOT NULL,
    salary DECIMAL(10,2) NOT NULL,
    qualifications TEXT,
    status ENUM('active', 'inactive', 'terminated') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_staff_email (email),
    INDEX idx_staff_status (status),
    INDEX idx_staff_position (position)
);

-- Children table (enhanced with new fields)
CREATE TABLE IF NOT EXISTS children (
    id INT AUTO_INCREMENT PRIMARY KEY,
    first_name VARCHAR(50) NOT NULL,
    last_name VARCHAR(50) NOT NULL,
    date_of_birth DATE NOT NULL,
    gender ENUM('male', 'female') NOT NULL,
    blood_type VARCHAR(5),
    allergies TEXT,
    medical_conditions TEXT,
    parent_name VARCHAR(100) NOT NULL,
    parent_phone VARCHAR(20) NOT NULL,
    parent_email VARCHAR(100) NOT NULL,
    emergency_contact VARCHAR(20),
    emergency_contact_name VARCHAR(100),
    address TEXT NOT NULL,
    enrollment_date DATE NOT NULL,
    program_type ENUM('early_childhood', 'elementary', 'older_children') NOT NULL,
    schedule_type ENUM('full_time', 'half_day', 'part_time') NOT NULL,
    special_needs TEXT,
    status ENUM('active', 'inactive', 'graduated', 'withdrawn') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_children_parent_email (parent_email),
    INDEX idx_children_status (status),
    INDEX idx_children_program_type (program_type),
    INDEX idx_children_gender (gender)
);

-- Parents table
CREATE TABLE IF NOT EXISTS parents (
    id INT AUTO_INCREMENT PRIMARY KEY,
    first_name VARCHAR(50) NOT NULL,
    last_name VARCHAR(50) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    phone VARCHAR(20) NOT NULL,
    address TEXT NOT NULL,
    occupation VARCHAR(100),
    emergency_contact VARCHAR(20),
    emergency_contact_name VARCHAR(100),
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_parents_email (email),
    INDEX idx_parents_phone (phone),
    INDEX idx_parents_status (status)
);

-- =====================================================
-- ENHANCED ENROLLMENT SYSTEM
-- =====================================================

-- Enhanced enrollment applications table
CREATE TABLE IF NOT EXISTS enrollment_applications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    child_first_name VARCHAR(50) NOT NULL,
    child_last_name VARCHAR(50) NOT NULL,
    date_of_birth DATE NOT NULL,
    gender ENUM('male', 'female') NOT NULL,
    blood_type VARCHAR(5),
    program_type ENUM('early_childhood', 'elementary', 'older_children') NOT NULL,
    schedule_type ENUM('full_time', 'half_day', 'part_time') NOT NULL,
    special_needs TEXT,
    allergies TEXT,
    medical_conditions TEXT,
    parent_name VARCHAR(100) NOT NULL,
    parent_phone VARCHAR(20) NOT NULL,
    parent_email VARCHAR(100) NOT NULL,
    parent_id_number VARCHAR(50) NOT NULL,
    parent_id_image VARCHAR(255) NOT NULL,
    parent_occupation VARCHAR(100),
    emergency_contact VARCHAR(20),
    emergency_contact_name VARCHAR(100),
    address TEXT NOT NULL,
    enrollment_date DATE NOT NULL,
    additional_info TEXT,
    payment_method ENUM('mpesa', 'airtel_money', 'bank_transfer', 'cash', 'card') NOT NULL,
    payment_phone VARCHAR(20),
    payment_amount DECIMAL(10,2) DEFAULT 1000.00,
    payment_confirmed TINYINT(1) DEFAULT 0,
    payment_date TIMESTAMP NULL,
    terms_accepted TINYINT(1) DEFAULT 0,
    status ENUM('pending', 'approved', 'rejected', 'waitlist', 'enrolled') DEFAULT 'pending',
    admin_notes TEXT,
    reviewed_by INT,
    reviewed_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_enrollment_status (status),
    INDEX idx_enrollment_parent_email (parent_email),
    INDEX idx_enrollment_program_type (program_type),
    INDEX idx_enrollment_created_at (created_at),
    FOREIGN KEY (reviewed_by) REFERENCES admins(id) ON DELETE SET NULL
);

-- =====================================================
-- STAFF ASSIGNMENT SYSTEM
-- =====================================================

-- Staff assignments table (NEW)
CREATE TABLE IF NOT EXISTS staff_assignments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    staff_id INT NOT NULL,
    child_id INT NOT NULL,
    assignment_type ENUM('primary', 'secondary', 'substitute') DEFAULT 'primary',
    start_date DATE NOT NULL,
    end_date DATE NULL,
    is_active BOOLEAN DEFAULT TRUE,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (staff_id) REFERENCES staff(id) ON DELETE CASCADE,
    FOREIGN KEY (child_id) REFERENCES children(id) ON DELETE CASCADE,
    UNIQUE KEY unique_staff_child (staff_id, child_id),
    INDEX idx_staff_assignments_staff (staff_id),
    INDEX idx_staff_assignments_child (child_id),
    INDEX idx_staff_assignments_active (is_active)
);

-- =====================================================
-- ATTENDANCE SYSTEM
-- =====================================================

-- Enhanced attendance table
CREATE TABLE IF NOT EXISTS attendance (
    id INT AUTO_INCREMENT PRIMARY KEY,
    child_id INT NOT NULL,
    date DATE NOT NULL,
    status ENUM('present', 'absent', 'late', 'excused') NOT NULL,
    check_in TIME NULL,
    check_out TIME NULL,
    check_in_notes TEXT,
    check_out_notes TEXT,
    notes TEXT,
    staff_id INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (child_id) REFERENCES children(id) ON DELETE CASCADE,
    FOREIGN KEY (staff_id) REFERENCES staff(id) ON DELETE SET NULL,
    UNIQUE KEY unique_child_date (child_id, date),
    INDEX idx_attendance_date (date),
    INDEX idx_attendance_status (status),
    INDEX idx_attendance_staff (staff_id)
);

-- =====================================================
-- ACTIVITIES & SCHEDULES
-- =====================================================

-- Activities table
CREATE TABLE IF NOT EXISTS activities (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    age_group ENUM('early_childhood', 'elementary', 'older_children', 'all') NOT NULL,
    duration_minutes INT DEFAULT 30,
    materials_needed TEXT,
    learning_objectives TEXT,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_activities_age_group (age_group),
    INDEX idx_activities_status (status)
);

-- Schedules table
CREATE TABLE IF NOT EXISTS schedules (
    id INT AUTO_INCREMENT PRIMARY KEY,
    program_type ENUM('early_childhood', 'elementary', 'older_children') NOT NULL,
    day_of_week ENUM('monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday') NOT NULL,
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    activity_id INT,
    staff_id INT,
    room VARCHAR(50),
    max_capacity INT DEFAULT 20,
    current_enrollment INT DEFAULT 0,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (activity_id) REFERENCES activities(id) ON DELETE SET NULL,
    FOREIGN KEY (staff_id) REFERENCES staff(id) ON DELETE SET NULL,
    INDEX idx_schedules_program_type (program_type),
    INDEX idx_schedules_day (day_of_week),
    INDEX idx_schedules_status (status)
);

-- =====================================================
-- PAYMENTS & FINANCIAL
-- =====================================================

-- Payments table
CREATE TABLE IF NOT EXISTS payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    child_id INT NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    payment_method ENUM('mpesa', 'airtel_money', 'bank_transfer', 'cash', 'card') NOT NULL,
    payment_date DATE NOT NULL,
    payment_time TIME NOT NULL,
    reference_number VARCHAR(100),
    status ENUM('pending', 'completed', 'failed', 'refunded') DEFAULT 'pending',
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (child_id) REFERENCES children(id) ON DELETE CASCADE,
    INDEX idx_payments_child (child_id),
    INDEX idx_payments_date (payment_date),
    INDEX idx_payments_status (status)
);

-- =====================================================
-- COMMUNICATION & MESSAGES
-- =====================================================

-- Messages table
CREATE TABLE IF NOT EXISTS messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    sender_id INT NOT NULL,
    sender_type ENUM('admin', 'staff', 'parent') NOT NULL,
    recipient_id INT NOT NULL,
    recipient_type ENUM('admin', 'staff', 'parent') NOT NULL,
    subject VARCHAR(200) NOT NULL,
    message TEXT NOT NULL,
    is_read TINYINT(1) DEFAULT 0,
    read_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_messages_sender (sender_id, sender_type),
    INDEX idx_messages_recipient (recipient_id, recipient_type),
    INDEX idx_messages_read (is_read),
    INDEX idx_messages_created (created_at)
);

-- =====================================================
-- CONTACTS & EMERGENCY CONTACTS
-- =====================================================

-- Enhanced contacts table
CREATE TABLE IF NOT EXISTS contacts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    child_id INT NOT NULL,
    name VARCHAR(100) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    relationship ENUM('parent', 'guardian', 'grandparent', 'sibling', 'other') DEFAULT 'other',
    is_emergency_contact BOOLEAN DEFAULT FALSE,
    email VARCHAR(100),
    address TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (child_id) REFERENCES children(id) ON DELETE CASCADE,
    INDEX idx_contacts_child (child_id),
    INDEX idx_contacts_relationship (relationship),
    INDEX idx_contacts_emergency (is_emergency_contact)
);

-- =====================================================
-- DOCUMENTS & FILES
-- =====================================================

-- Documents table
CREATE TABLE IF NOT EXISTS documents (
    id INT AUTO_INCREMENT PRIMARY KEY,
    child_id INT,
    staff_id INT,
    document_type ENUM('medical_record', 'enrollment_form', 'consent_form', 'photo', 'other') NOT NULL,
    file_name VARCHAR(255) NOT NULL,
    file_path VARCHAR(500) NOT NULL,
    file_size INT,
    mime_type VARCHAR(100),
    description TEXT,
    uploaded_by INT,
    uploaded_by_type ENUM('admin', 'staff', 'parent') NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (child_id) REFERENCES children(id) ON DELETE CASCADE,
    FOREIGN KEY (staff_id) REFERENCES staff(id) ON DELETE CASCADE,
    INDEX idx_documents_child (child_id),
    INDEX idx_documents_staff (staff_id),
    INDEX idx_documents_type (document_type)
);

-- =====================================================
-- SYSTEM & LOGGING
-- =====================================================

-- System logs table
CREATE TABLE IF NOT EXISTS system_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    log_level ENUM('debug', 'info', 'warning', 'error', 'critical') NOT NULL,
    category VARCHAR(50) NOT NULL,
    message TEXT NOT NULL,
    user_id INT NULL,
    user_type ENUM('admin', 'staff', 'parent') NULL,
    ip_address VARCHAR(45),
    user_agent TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_system_logs_level (log_level),
    INDEX idx_system_logs_category (category),
    INDEX idx_system_logs_user (user_id, user_type),
    INDEX idx_system_logs_created (created_at)
);

-- Settings table
CREATE TABLE IF NOT EXISTS settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(100) UNIQUE NOT NULL,
    setting_value TEXT,
    setting_type ENUM('string', 'integer', 'boolean', 'json') DEFAULT 'string',
    description TEXT,
    is_public BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_settings_key (setting_key),
    INDEX idx_settings_public (is_public)
);

-- =====================================================
-- INSERT DEFAULT DATA
-- =====================================================

-- Insert default admin user
INSERT IGNORE INTO admins (username, password, email, role) VALUES 
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin@littlestarsdaycare.com', 'super_admin');

-- Insert default settings
INSERT IGNORE INTO settings (setting_key, setting_value, setting_type, description, is_public) VALUES
('daycare_name', 'Little Stars Daycare', 'string', 'Name of the daycare center', TRUE),
('daycare_address', '123 Main Street, Nairobi, Kenya', 'string', 'Physical address of the daycare', TRUE),
('daycare_phone', '+254 700 000 000', 'string', 'Contact phone number', TRUE),
('daycare_email', 'info@littlestarsdaycare.com', 'string', 'Contact email address', TRUE),
('capacity_early_childhood', '30', 'integer', 'Maximum capacity for early childhood program', FALSE),
('capacity_elementary', '25', 'integer', 'Maximum capacity for elementary program', FALSE),
('capacity_older_children', '20', 'integer', 'Maximum capacity for older children program', FALSE),
('enrollment_fee', '1000.00', 'string', 'Default enrollment fee in KSH', FALSE),
('monthly_fee', '15000.00', 'string', 'Default monthly fee in KSH', FALSE),
('system_timezone', 'Africa/Nairobi', 'string', 'System timezone', FALSE),
('maintenance_mode', 'false', 'boolean', 'Enable maintenance mode', FALSE);

-- Insert sample activities
INSERT IGNORE INTO activities (name, description, age_group, duration_minutes, materials_needed, learning_objectives) VALUES
('Story Time', 'Interactive reading sessions with age-appropriate books', 'all', 30, 'Books, cushions, reading corner', 'Improve language skills, listening comprehension, and imagination'),
('Arts & Crafts', 'Creative activities using various art materials', 'all', 45, 'Paper, crayons, glue, scissors, paint', 'Develop fine motor skills, creativity, and self-expression'),
('Outdoor Play', 'Physical activities and games in the playground', 'all', 60, 'Balls, climbing equipment, sandbox', 'Enhance physical development, social skills, and coordination'),
('Music & Movement', 'Songs, dances, and musical activities', 'early_childhood', 30, 'Musical instruments, speakers, music', 'Develop rhythm, coordination, and musical appreciation'),
('Math Games', 'Fun mathematical activities and counting games', 'elementary', 40, 'Counting blocks, number cards, puzzles', 'Build mathematical thinking and problem-solving skills'),
('Science Exploration', 'Simple science experiments and nature discovery', 'older_children', 45, 'Magnifying glasses, plants, simple lab materials', 'Foster curiosity, observation skills, and scientific thinking');

-- Insert sample staff members
INSERT IGNORE INTO staff (first_name, last_name, email, phone, position, hire_date, salary, qualifications, status) VALUES
('Sarah', 'Johnson', 'sarah.johnson@littlestars.com', '+254 700 111 111', 'director', '2023-01-15', 80000.00, 'Bachelor in Early Childhood Education, 5 years experience', 'active'),
('Michael', 'Chen', 'michael.chen@littlestars.com', '+254 700 222 222', 'teacher', '2023-02-01', 45000.00, 'Diploma in Early Childhood Education, 3 years experience', 'active'),
('Amina', 'Hassan', 'amina.hassan@littlestars.com', '+254 700 333 333', 'teacher', '2023-02-15', 42000.00, 'Certificate in Child Care, 2 years experience', 'active'),
('David', 'Ochieng', 'david.ochieng@littlestars.com', '+254 700 444 444', 'assistant', '2023-03-01', 35000.00, 'High School Diploma, 1 year experience', 'active');

-- Insert sample children
INSERT IGNORE INTO children (first_name, last_name, date_of_birth, gender, blood_type, allergies, medical_conditions, parent_name, parent_phone, parent_email, emergency_contact, emergency_contact_name, address, enrollment_date, program_type, schedule_type, special_needs, status) VALUES
('Emma', 'Wanjiku', '2020-05-15', 'female', 'A+', 'Peanuts', NULL, 'Grace Wanjiku', '+254 700 555 555', 'grace.wanjiku@email.com', '+254 700 555 555', 'Grace Wanjiku', '456 Oak Street, Nairobi', '2023-09-01', 'early_childhood', 'full_time', NULL, 'active'),
('James', 'Kamau', '2019-08-22', 'male', 'O+', NULL, NULL, 'John Kamau', '+254 700 666 666', 'john.kamau@email.com', '+254 700 666 666', 'John Kamau', '789 Pine Avenue, Nairobi', '2023-09-01', 'early_childhood', 'half_day', NULL, 'active'),
('Sofia', 'Muthoni', '2018-03-10', 'female', 'B+', 'Dairy', 'Asthma', 'Mary Muthoni', '+254 700 777 777', 'mary.muthoni@email.com', '+254 700 888 888', 'Peter Muthoni', '321 Elm Road, Nairobi', '2023-09-01', 'elementary', 'full_time', 'Requires inhaler', 'active'),
('Daniel', 'Omondi', '2017-11-05', 'male', 'AB+', NULL, NULL, 'Robert Omondi', '+254 700 999 999', 'robert.omondi@email.com', '+254 700 999 999', 'Robert Omondi', '654 Maple Drive, Nairobi', '2023-09-01', 'elementary', 'part_time', NULL, 'active'),
('Zara', 'Akinyi', '2016-07-18', 'female', 'A-', NULL, NULL, 'Lucy Akinyi', '+254 700 101 010', 'lucy.akinyi@email.com', '+254 700 101 010', 'Lucy Akinyi', '987 Cedar Lane, Nairobi', '2023-09-01', 'older_children', 'full_time', NULL, 'active');

-- Insert sample staff assignments
INSERT IGNORE INTO staff_assignments (staff_id, child_id, assignment_type, start_date) VALUES
(2, 1, 'primary', CURDATE()),
(2, 2, 'primary', CURDATE()),
(3, 3, 'primary', CURDATE()),
(3, 4, 'primary', CURDATE()),
(4, 5, 'primary', CURDATE());

-- Insert sample attendance records
INSERT IGNORE INTO attendance (child_id, date, status, check_in, check_out, notes, staff_id) VALUES
(1, CURDATE(), 'present', '08:00:00', '16:00:00', 'Good day, participated well in activities', 2),
(2, CURDATE(), 'present', '08:15:00', '12:00:00', 'Half-day schedule, left at noon', 2),
(3, CURDATE(), 'present', '08:00:00', '16:00:00', 'Used inhaler once, otherwise fine', 3),
(4, CURDATE(), 'absent', NULL, NULL, 'Called in sick', 3),
(5, CURDATE(), 'present', '08:00:00', '16:00:00', 'Excellent participation in older children activities', 4);

-- Insert sample contacts
INSERT IGNORE INTO contacts (child_id, name, phone, relationship, is_emergency_contact, email) VALUES
(1, 'Grace Wanjiku', '+254 700 555 555', 'parent', TRUE, 'grace.wanjiku@email.com'),
(1, 'Peter Wanjiku', '+254 700 555 556', 'parent', TRUE, 'peter.wanjiku@email.com'),
(2, 'John Kamau', '+254 700 666 666', 'parent', TRUE, 'john.kamau@email.com'),
(3, 'Mary Muthoni', '+254 700 777 777', 'parent', TRUE, 'mary.muthoni@email.com'),
(3, 'Peter Muthoni', '+254 700 888 888', 'parent', TRUE, 'peter.muthoni@email.com'),
(4, 'Robert Omondi', '+254 700 999 999', 'parent', TRUE, 'robert.omondi@email.com'),
(5, 'Lucy Akinyi', '+254 700 101 010', 'parent', TRUE, 'lucy.akinyi@email.com');

-- Insert sample schedules
INSERT IGNORE INTO schedules (program_type, day_of_week, start_time, end_time, activity_id, staff_id, room, max_capacity) VALUES
('early_childhood', 'monday', '08:00:00', '08:30:00', 1, 2, 'Reading Corner', 15),
('early_childhood', 'monday', '09:00:00', '09:45:00', 2, 2, 'Art Room', 15),
('early_childhood', 'monday', '10:00:00', '11:00:00', 3, 2, 'Playground', 15),
('elementary', 'monday', '08:00:00', '08:40:00', 5, 3, 'Math Center', 12),
('elementary', 'monday', '09:00:00', '09:45:00', 2, 3, 'Art Room', 12),
('older_children', 'monday', '08:00:00', '08:45:00', 6, 4, 'Science Lab', 10),
('older_children', 'monday', '09:00:00', '09:45:00', 2, 4, 'Art Room', 10);

-- Insert sample payments
INSERT IGNORE INTO payments (child_id, amount, payment_method, payment_date, payment_time, reference_number, status, notes) VALUES
(1, 15000.00, 'mpesa', CURDATE(), '08:30:00', 'MPESA123456', 'completed', 'Monthly fee payment'),
(2, 7500.00, 'mpesa', CURDATE(), '08:45:00', 'MPESA123457', 'completed', 'Half-day monthly fee'),
(3, 15000.00, 'bank_transfer', CURDATE(), '09:00:00', 'BANK123456', 'completed', 'Monthly fee payment'),
(4, 10000.00, 'cash', CURDATE(), '09:15:00', 'CASH123456', 'completed', 'Part-time monthly fee'),
(5, 15000.00, 'mpesa', CURDATE(), '09:30:00', 'MPESA123458', 'completed', 'Monthly fee payment');

-- Insert sample enrollment applications
INSERT IGNORE INTO enrollment_applications (child_first_name, child_last_name, date_of_birth, gender, blood_type, program_type, schedule_type, special_needs, allergies, medical_conditions, parent_name, parent_phone, parent_email, parent_id_number, parent_id_image, parent_occupation, emergency_contact, emergency_contact_name, address, enrollment_date, additional_info, payment_method, payment_phone, payment_amount, payment_confirmed, terms_accepted, status) VALUES
('mushtaq', 'mohamed', '2020-06-10', 'male', 'O+', 'early_childhood', 'full_time', NULL, NULL, NULL, 'Ahmed Mohamed', '+254 700 123 456', 'ahmed.mohamed@email.com', 'ID123456789', 'uploads/id_images/id123456789.jpg', 'Engineer', '+254 700 123 456', 'Ahmed Mohamed', '123 Test Street, Nairobi', '2024-01-15', 'Looking forward to enrolling our child', 'mpesa', '+254 700 123 456', 1000.00, 1, 1, 'pending'),
('mohamed', 'abdisalan', '2019-12-05', 'male', 'A+', 'elementary', 'full_time', NULL, 'Dairy', NULL, 'Fatima Abdisalan', '+254 700 234 567', 'fatima.abdisalan@email.com', 'ID234567890', 'uploads/id_images/id234567890.jpg', 'Teacher', '+254 700 234 567', 'Fatima Abdisalan', '456 Test Avenue, Nairobi', '2024-01-10', 'Child has dairy allergy, please note', 'mpesa', '+254 700 234 567', 1000.00, 1, 1, 'approved'),
('Sample Child', 'Sample Last', '2020-03-15', 'female', 'B+', 'early_childhood', 'half_day', NULL, NULL, NULL, 'Sample Parent', '+254 700 345 678', 'sample.parent@email.com', 'ID345678901', 'uploads/id_images/id345678901.jpg', 'Business Owner', '+254 700 345 678', 'Sample Parent', '789 Sample Road, Nairobi', '2024-01-05', 'Sample enrollment for testing', 'cash', '+254 700 345 678', 1000.00, 1, 1, 'approved');

-- =====================================================
-- CREATE ADDITIONAL INDEXES FOR PERFORMANCE
-- =====================================================

-- Performance indexes
CREATE INDEX IF NOT EXISTS idx_children_enrollment_date ON children(enrollment_date);
CREATE INDEX IF NOT EXISTS idx_children_parent_phone ON children(parent_phone);
CREATE INDEX IF NOT EXISTS idx_staff_hire_date ON staff(hire_date);
CREATE INDEX IF NOT EXISTS idx_payments_payment_method ON payments(payment_method);
CREATE INDEX IF NOT EXISTS idx_attendance_check_in ON attendance(check_in);
CREATE INDEX IF NOT EXISTS idx_attendance_check_out ON attendance(check_out);
CREATE INDEX IF NOT EXISTS idx_messages_subject ON messages(subject);
CREATE INDEX IF NOT EXISTS idx_documents_file_type ON documents(mime_type);

-- =====================================================
-- CREATE VIEWS FOR COMMON QUERIES
-- =====================================================

-- Active children with their assigned staff
CREATE OR REPLACE VIEW active_children_staff AS
SELECT 
    c.id,
    c.first_name,
    c.last_name,
    c.program_type,
    c.schedule_type,
    s.first_name as staff_first_name,
    s.last_name as staff_last_name,
    s.position as staff_position
FROM children c
LEFT JOIN staff_assignments sa ON c.id = sa.child_id AND sa.is_active = TRUE
LEFT JOIN staff s ON sa.staff_id = s.id
WHERE c.status = 'active';

-- Enrollment statistics
CREATE OR REPLACE VIEW enrollment_stats AS
SELECT 
    program_type,
    COUNT(*) as total_enrollments,
    SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active_enrollments,
    SUM(CASE WHEN status = 'inactive' THEN 1 ELSE 0 END) as inactive_enrollments
FROM children
GROUP BY program_type;

-- Staff workload
CREATE OR REPLACE VIEW staff_workload AS
SELECT 
    s.id,
    s.first_name,
    s.last_name,
    s.position,
    COUNT(sa.child_id) as assigned_children,
    COUNT(DISTINCT sa.child_id) as unique_children
FROM staff s
LEFT JOIN staff_assignments sa ON s.id = sa.staff_id AND sa.is_active = TRUE
WHERE s.status = 'active'
GROUP BY s.id, s.first_name, s.last_name, s.position;

-- =====================================================
-- CREATE STORED PROCEDURES
-- =====================================================

DELIMITER //

-- Procedure to approve enrollment and create child record
CREATE PROCEDURE IF NOT EXISTS ApproveEnrollment(
    IN p_enrollment_id INT,
    IN p_admin_id INT,
    IN p_admin_notes TEXT
)
BEGIN
    DECLARE v_child_exists INT DEFAULT 0;
    DECLARE v_enrollment_status VARCHAR(20);
    
    -- Check if enrollment exists and is pending
    SELECT status INTO v_enrollment_status 
    FROM enrollment_applications 
    WHERE id = p_enrollment_id;
    
    IF v_enrollment_status = 'pending' THEN
        -- Update enrollment status
        UPDATE enrollment_applications 
        SET status = 'approved', 
            admin_notes = p_admin_notes, 
            reviewed_by = p_admin_id, 
            reviewed_at = NOW() 
        WHERE id = p_enrollment_id;
        
        -- Check if child already exists
        SELECT COUNT(*) INTO v_child_exists
        FROM children 
        WHERE parent_email = (
            SELECT parent_email FROM enrollment_applications WHERE id = p_enrollment_id
        ) AND first_name = (
            SELECT child_first_name FROM enrollment_applications WHERE id = p_enrollment_id
        ) AND last_name = (
            SELECT child_last_name FROM enrollment_applications WHERE id = p_enrollment_id
        );
        
        -- Create child record if doesn't exist
        IF v_child_exists = 0 THEN
            INSERT INTO children (
                first_name, last_name, date_of_birth, gender, blood_type, 
                allergies, medical_conditions, parent_name, parent_phone, 
                parent_email, emergency_contact, emergency_contact_name, 
                address, enrollment_date, program_type, schedule_type, 
                special_needs, status
            )
            SELECT 
                child_first_name, child_last_name, date_of_birth, gender, blood_type,
                allergies, medical_conditions, parent_name, parent_phone,
                parent_email, emergency_contact, emergency_contact_name,
                address, enrollment_date, program_type, schedule_type,
                special_needs, 'active'
            FROM enrollment_applications 
            WHERE id = p_enrollment_id;
        END IF;
        
        SELECT 'Enrollment approved successfully' as result;
    ELSE
        SELECT 'Enrollment is not in pending status' as result;
    END IF;
END //

-- Procedure to mark attendance
CREATE PROCEDURE IF NOT EXISTS MarkAttendance(
    IN p_child_id INT,
    IN p_date DATE,
    IN p_status VARCHAR(20),
    IN p_check_in TIME,
    IN p_check_out TIME,
    IN p_notes TEXT,
    IN p_staff_id INT
)
BEGIN
    DECLARE v_attendance_exists INT DEFAULT 0;
    
    -- Check if attendance already exists for this child and date
    SELECT COUNT(*) INTO v_attendance_exists
    FROM attendance 
    WHERE child_id = p_child_id AND date = p_date;
    
    IF v_attendance_exists = 0 THEN
        -- Insert new attendance record
        INSERT INTO attendance (child_id, date, status, check_in, check_out, notes, staff_id)
        VALUES (p_child_id, p_date, p_status, p_check_in, p_check_out, p_notes, p_staff_id);
        SELECT 'Attendance marked successfully' as result;
    ELSE
        -- Update existing attendance record
        UPDATE attendance 
        SET status = p_status, 
            check_in = p_check_in, 
            check_out = p_check_out, 
            notes = p_notes, 
            staff_id = p_staff_id,
            updated_at = NOW()
        WHERE child_id = p_child_id AND date = p_date;
        SELECT 'Attendance updated successfully' as result;
    END IF;
END //

DELIMITER ;

-- =====================================================
-- CREATE TRIGGERS
-- =====================================================

DELIMITER //

-- Trigger to log enrollment status changes
CREATE TRIGGER IF NOT EXISTS log_enrollment_status_change
AFTER UPDATE ON enrollment_applications
FOR EACH ROW
BEGIN
    IF OLD.status != NEW.status THEN
        INSERT INTO system_logs (log_level, category, message, user_id, user_type, ip_address)
        VALUES (
            'info', 
            'enrollment', 
            CONCAT('Enrollment status changed from ', OLD.status, ' to ', NEW.status, ' for ', NEW.child_first_name, ' ', NEW.child_last_name),
            NEW.reviewed_by,
            'admin',
            (SELECT ip_address FROM system_logs ORDER BY id DESC LIMIT 1)
        );
    END IF;
END //

-- Trigger to update child count in schedules
CREATE TRIGGER IF NOT EXISTS update_schedule_enrollment_count
AFTER INSERT ON children
FOR EACH ROW
BEGIN
    UPDATE schedules 
    SET current_enrollment = current_enrollment + 1
    WHERE program_type = NEW.program_type;
END //

DELIMITER ;

-- =====================================================
-- FINAL COMMENTS
-- =====================================================

/*
COMPLETE ADVANCED DAYCARE DATABASE - UPDATED VERSION
=====================================================

This database includes all the latest features and updates:

✅ ENHANCED FEATURES:
- Staff assignment system with staff_assignments table
- Enhanced enrollment applications with new fields
- Real-time attendance tracking with notes
- Enhanced contacts with relationship tracking
- Document management system
- Comprehensive logging system
- Settings management
- Advanced reporting views

✅ NEW TABLES:
- staff_assignments (links staff to children)
- documents (file management)
- system_logs (comprehensive logging)
- settings (system configuration)

✅ ENHANCED TABLES:
- children (added gender, blood_type, allergies, medical_conditions)
- staff (enhanced with qualifications)
- enrollment_applications (added parent_id_number, parent_id_image, etc.)
- contacts (added relationship, is_emergency_contact)
- attendance (added notes field)

✅ PERFORMANCE FEATURES:
- Comprehensive indexing
- Optimized views for common queries
- Stored procedures for complex operations
- Triggers for automated logging

✅ SAMPLE DATA:
- Default admin user (admin/admin123)
- Sample staff members
- Sample children
- Sample activities and schedules
- Sample enrollment applications

USAGE:
1. Run this script to create the complete database
2. Access the system with admin/admin123
3. All features are ready to use immediately

VERSION: 2.0 - Complete Advanced Daycare System
LAST UPDATED: January 2024
*/ 