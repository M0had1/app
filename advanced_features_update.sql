-- =====================================================
-- ADVANCED FEATURES UPDATE FOR DAYCARE MANAGEMENT SYSTEM
-- Little Stars Daycare - Advanced Features Implementation
-- =====================================================

USE daycare_db;

-- =====================================================
-- NEW ADVANCED TABLES
-- =====================================================

-- 1. INVENTORY MANAGEMENT SYSTEM
CREATE TABLE IF NOT EXISTS inventory (
    id INT AUTO_INCREMENT PRIMARY KEY,
    item_name VARCHAR(100) NOT NULL,
    category ENUM('toys', 'books', 'art_supplies', 'furniture', 'electronics', 'medical', 'cleaning', 'food', 'other') NOT NULL,
    description TEXT,
    quantity INT NOT NULL DEFAULT 0,
    unit VARCHAR(20) NOT NULL,
    unit_price DECIMAL(10,2) NOT NULL,
    supplier VARCHAR(100),
    supplier_contact VARCHAR(100),
    reorder_level INT DEFAULT 5,
    location VARCHAR(100),
    status ENUM('available', 'low_stock', 'out_of_stock', 'discontinued') DEFAULT 'available',
    last_updated TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_inventory_category (category),
    INDEX idx_inventory_status (status),
    INDEX idx_inventory_supplier (supplier)
);

-- 2. INVENTORY TRANSACTIONS
CREATE TABLE IF NOT EXISTS inventory_transactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    inventory_id INT NOT NULL,
    transaction_type ENUM('purchase', 'usage', 'damage', 'donation', 'return', 'adjustment') NOT NULL,
    quantity INT NOT NULL,
    unit_price DECIMAL(10,2),
    total_amount DECIMAL(10,2),
    notes TEXT,
    staff_id INT,
    child_id INT NULL,
    transaction_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (inventory_id) REFERENCES inventory(id) ON DELETE CASCADE,
    FOREIGN KEY (staff_id) REFERENCES staff(id) ON DELETE SET NULL,
    FOREIGN KEY (child_id) REFERENCES children(id) ON DELETE SET NULL,
    INDEX idx_transactions_type (transaction_type),
    INDEX idx_transactions_date (transaction_date)
);

-- 3. MEAL PLANNING SYSTEM
CREATE TABLE IF NOT EXISTS meal_plans (
    id INT AUTO_INCREMENT PRIMARY KEY,
    week_start_date DATE NOT NULL,
    meal_type ENUM('breakfast', 'lunch', 'snack', 'dinner') NOT NULL,
    day_of_week ENUM('monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday') NOT NULL,
    menu_item VARCHAR(200) NOT NULL,
    description TEXT,
    nutritional_info TEXT,
    allergens TEXT,
    preparation_time INT,
    cost_per_child DECIMAL(5,2),
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES staff(id) ON DELETE SET NULL,
    UNIQUE KEY unique_meal_plan (week_start_date, meal_type, day_of_week),
    INDEX idx_meal_plans_week (week_start_date),
    INDEX idx_meal_plans_type (meal_type)
);

-- 4. CHILD DEVELOPMENT TRACKING
CREATE TABLE IF NOT EXISTS development_milestones (
    id INT AUTO_INCREMENT PRIMARY KEY,
    child_id INT NOT NULL,
    milestone_category ENUM('physical', 'cognitive', 'social', 'emotional', 'language', 'motor') NOT NULL,
    milestone_name VARCHAR(200) NOT NULL,
    expected_age_months INT,
    achieved_date DATE,
    notes TEXT,
    assessed_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (child_id) REFERENCES children(id) ON DELETE CASCADE,
    FOREIGN KEY (assessed_by) REFERENCES staff(id) ON DELETE SET NULL,
    INDEX idx_milestones_child (child_id),
    INDEX idx_milestones_category (milestone_category),
    INDEX idx_milestones_achieved (achieved_date)
);

-- 5. INCIDENT REPORTS
CREATE TABLE IF NOT EXISTS incident_reports (
    id INT AUTO_INCREMENT PRIMARY KEY,
    incident_date DATE NOT NULL,
    incident_time TIME NOT NULL,
    incident_type ENUM('injury', 'behavior', 'medical', 'accident', 'other') NOT NULL,
    severity ENUM('minor', 'moderate', 'serious', 'critical') NOT NULL,
    description TEXT NOT NULL,
    location VARCHAR(100),
    child_id INT,
    staff_id INT,
    witnesses TEXT,
    action_taken TEXT,
    parent_notified BOOLEAN DEFAULT FALSE,
    parent_notification_time TIMESTAMP NULL,
    follow_up_required BOOLEAN DEFAULT FALSE,
    follow_up_notes TEXT,
    reported_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (child_id) REFERENCES children(id) ON DELETE SET NULL,
    FOREIGN KEY (staff_id) REFERENCES staff(id) ON DELETE SET NULL,
    FOREIGN KEY (reported_by) REFERENCES staff(id) ON DELETE CASCADE,
    INDEX idx_incidents_date (incident_date),
    INDEX idx_incidents_type (incident_type),
    INDEX idx_incidents_severity (severity)
);

-- 6. FIELD TRIPS
CREATE TABLE IF NOT EXISTS field_trips (
    id INT AUTO_INCREMENT PRIMARY KEY,
    trip_name VARCHAR(200) NOT NULL,
    destination VARCHAR(200) NOT NULL,
    trip_date DATE NOT NULL,
    departure_time TIME NOT NULL,
    return_time TIME NOT NULL,
    description TEXT,
    cost_per_child DECIMAL(8,2),
    max_participants INT,
    min_age INT,
    max_age INT,
    required_permission_forms BOOLEAN DEFAULT TRUE,
    status ENUM('planned', 'confirmed', 'in_progress', 'completed', 'cancelled') DEFAULT 'planned',
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES staff(id) ON DELETE SET NULL,
    INDEX idx_field_trips_date (trip_date),
    INDEX idx_field_trips_status (status)
);

-- 7. FIELD TRIP PARTICIPANTS
CREATE TABLE IF NOT EXISTS field_trip_participants (
    id INT AUTO_INCREMENT PRIMARY KEY,
    field_trip_id INT NOT NULL,
    child_id INT NOT NULL,
    parent_permission BOOLEAN DEFAULT FALSE,
    payment_status ENUM('pending', 'paid', 'waived') DEFAULT 'pending',
    special_requirements TEXT,
    emergency_contact VARCHAR(20),
    registered_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (field_trip_id) REFERENCES field_trips(id) ON DELETE CASCADE,
    FOREIGN KEY (child_id) REFERENCES children(id) ON DELETE CASCADE,
    UNIQUE KEY unique_participant (field_trip_id, child_id),
    INDEX idx_participants_trip (field_trip_id),
    INDEX idx_participants_permission (parent_permission)
);

-- 8. STAFF TRAINING AND CERTIFICATIONS
CREATE TABLE IF NOT EXISTS staff_certifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    staff_id INT NOT NULL,
    certification_name VARCHAR(200) NOT NULL,
    issuing_organization VARCHAR(200),
    issue_date DATE NOT NULL,
    expiry_date DATE,
    certification_number VARCHAR(100),
    status ENUM('active', 'expired', 'pending_renewal') DEFAULT 'active',
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (staff_id) REFERENCES staff(id) ON DELETE CASCADE,
    INDEX idx_certifications_staff (staff_id),
    INDEX idx_certifications_status (status),
    INDEX idx_certifications_expiry (expiry_date)
);

-- 9. STAFF TRAINING RECORDS
CREATE TABLE IF NOT EXISTS staff_training (
    id INT AUTO_INCREMENT PRIMARY KEY,
    staff_id INT NOT NULL,
    training_name VARCHAR(200) NOT NULL,
    training_type ENUM('mandatory', 'optional', 'professional_development') NOT NULL,
    training_date DATE NOT NULL,
    duration_hours DECIMAL(4,2),
    provider VARCHAR(200),
    cost DECIMAL(8,2),
    certificate_received BOOLEAN DEFAULT FALSE,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (staff_id) REFERENCES staff(id) ON DELETE CASCADE,
    INDEX idx_training_staff (staff_id),
    INDEX idx_training_type (training_type),
    INDEX idx_training_date (training_date)
);

-- 10. PARENT VOLUNTEER OPPORTUNITIES
CREATE TABLE IF NOT EXISTS volunteer_opportunities (
    id INT AUTO_INCREMENT PRIMARY KEY,
    opportunity_title VARCHAR(200) NOT NULL,
    description TEXT NOT NULL,
    date_needed DATE NOT NULL,
    time_slot VARCHAR(100),
    duration_hours DECIMAL(4,2),
    required_skills TEXT,
    max_volunteers INT,
    status ENUM('open', 'filled', 'cancelled') DEFAULT 'open',
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES staff(id) ON DELETE SET NULL,
    INDEX idx_volunteer_date (date_needed),
    INDEX idx_volunteer_status (status)
);

-- 11. VOLUNTEER SIGNUPS
CREATE TABLE IF NOT EXISTS volunteer_signups (
    id INT AUTO_INCREMENT PRIMARY KEY,
    opportunity_id INT NOT NULL,
    parent_id INT NOT NULL,
    signup_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    status ENUM('confirmed', 'pending', 'cancelled') DEFAULT 'pending',
    notes TEXT,
    FOREIGN KEY (opportunity_id) REFERENCES volunteer_opportunities(id) ON DELETE CASCADE,
    FOREIGN KEY (parent_id) REFERENCES parents(id) ON DELETE CASCADE,
    UNIQUE KEY unique_signup (opportunity_id, parent_id),
    INDEX idx_signups_opportunity (opportunity_id),
    INDEX idx_signups_status (status)
);

-- 12. ENHANCED MESSAGING SYSTEM
CREATE TABLE IF NOT EXISTS message_threads (
    id INT AUTO_INCREMENT PRIMARY KEY,
    thread_title VARCHAR(200),
    thread_type ENUM('general', 'child_specific', 'staff', 'parent_group') NOT NULL,
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    last_message_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES staff(id) ON DELETE CASCADE,
    INDEX idx_threads_type (thread_type),
    INDEX idx_threads_last_message (last_message_at)
);

-- 13. MESSAGE THREAD PARTICIPANTS
CREATE TABLE IF NOT EXISTS message_thread_participants (
    id INT AUTO_INCREMENT PRIMARY KEY,
    thread_id INT NOT NULL,
    participant_type ENUM('staff', 'parent', 'admin') NOT NULL,
    participant_id INT NOT NULL,
    joined_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (thread_id) REFERENCES message_threads(id) ON DELETE CASCADE,
    UNIQUE KEY unique_participant (thread_id, participant_type, participant_id),
    INDEX idx_participants_thread (thread_id)
);

-- 14. ENHANCED MESSAGES (UPDATED)
ALTER TABLE messages ADD COLUMN thread_id INT NULL AFTER id;
ALTER TABLE messages ADD COLUMN message_type ENUM('text', 'image', 'document', 'system') DEFAULT 'text' AFTER thread_id;
ALTER TABLE messages ADD COLUMN is_read BOOLEAN DEFAULT FALSE AFTER message_content;
ALTER TABLE messages ADD COLUMN read_at TIMESTAMP NULL AFTER is_read;
ALTER TABLE messages ADD FOREIGN KEY (thread_id) REFERENCES message_threads(id) ON DELETE CASCADE;

-- 15. NOTIFICATION SYSTEM
CREATE TABLE IF NOT EXISTS notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    recipient_type ENUM('staff', 'parent', 'admin') NOT NULL,
    recipient_id INT NOT NULL,
    notification_type ENUM('message', 'payment', 'attendance', 'incident', 'reminder', 'system') NOT NULL,
    title VARCHAR(200) NOT NULL,
    message TEXT NOT NULL,
    related_id INT,
    related_type VARCHAR(50),
    is_read BOOLEAN DEFAULT FALSE,
    read_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_notifications_recipient (recipient_type, recipient_id),
    INDEX idx_notifications_type (notification_type),
    INDEX idx_notifications_read (is_read)
);

-- 16. ENHANCED SETTINGS
INSERT INTO settings (setting_key, setting_value, description) VALUES
('system_name', 'Little Stars Daycare', 'Name of the daycare center'),
('system_email', 'info@littlestarsdaycare.com', 'Primary contact email'),
('system_phone', '+1-555-123-4567', 'Primary contact phone'),
('business_hours_start', '07:00:00', 'Start time for business hours'),
('business_hours_end', '18:00:00', 'End time for business hours'),
('max_children_per_staff', '8', 'Maximum children per staff member'),
('emergency_contact', '+1-555-999-8888', 'Emergency contact number'),
('late_pickup_fee', '15.00', 'Fee for late pickup per 15 minutes'),
('meal_planning_enabled', 'true', 'Enable meal planning features'),
('inventory_tracking_enabled', 'true', 'Enable inventory tracking'),
('development_tracking_enabled', 'true', 'Enable child development tracking'),
('field_trips_enabled', 'true', 'Enable field trip features'),
('volunteer_system_enabled', 'true', 'Enable parent volunteer system'),
('notification_system_enabled', 'true', 'Enable notification system'),
('dark_mode_enabled', 'false', 'Enable dark mode by default'),
('auto_backup_enabled', 'true', 'Enable automatic database backup'),
('backup_frequency', 'daily', 'Frequency of automatic backups'),
('session_timeout', '3600', 'Session timeout in seconds'),
('max_login_attempts', '5', 'Maximum login attempts before lockout'),
('lockout_duration', '900', 'Account lockout duration in seconds');

-- =====================================================
-- SAMPLE DATA FOR NEW FEATURES
-- =====================================================

-- Sample inventory items
INSERT INTO inventory (item_name, category, description, quantity, unit, unit_price, supplier, reorder_level, location) VALUES
('Building Blocks Set', 'toys', 'Educational building blocks for ages 3-6', 15, 'sets', 45.99, 'Educational Toys Co.', 3, 'Playroom A'),
('Crayons Pack', 'art_supplies', 'Non-toxic crayons, 24 colors', 50, 'packs', 8.99, 'Art Supplies Plus', 10, 'Art Room'),
('First Aid Kit', 'medical', 'Complete first aid kit for children', 5, 'kits', 89.99, 'Medical Supplies Inc.', 1, 'Office'),
('Children\'s Books', 'books', 'Age-appropriate storybooks', 100, 'books', 12.99, 'Book World', 20, 'Library'),
('Cleaning Supplies', 'cleaning', 'Child-safe cleaning products', 25, 'bottles', 15.99, 'Clean Pro', 5, 'Storage Room');

-- Sample meal plans
INSERT INTO meal_plans (week_start_date, meal_type, day_of_week, menu_item, description, nutritional_info, allergens, cost_per_child) VALUES
('2024-12-16', 'breakfast', 'monday', 'Oatmeal with Berries', 'Healthy oatmeal with fresh berries', 'Fiber: 4g, Protein: 6g', 'Nuts (optional)', 2.50),
('2024-12-16', 'lunch', 'monday', 'Grilled Chicken with Vegetables', 'Grilled chicken breast with steamed vegetables', 'Protein: 25g, Fiber: 3g', 'None', 4.75),
('2024-12-16', 'snack', 'monday', 'Apple Slices with Peanut Butter', 'Fresh apple slices with natural peanut butter', 'Fiber: 3g, Protein: 4g', 'Peanuts', 1.25);

-- Sample development milestones
INSERT INTO development_milestones (child_id, milestone_category, milestone_name, expected_age_months, notes) VALUES
(1, 'physical', 'Walks independently', 12, 'Achieved early walking milestone'),
(1, 'language', 'Says first words', 12, 'Started saying "mama" and "dada"'),
(1, 'social', 'Plays with other children', 18, 'Shows interest in group play'),
(2, 'cognitive', 'Recognizes colors', 24, 'Can identify primary colors'),
(2, 'motor', 'Uses scissors safely', 36, 'Developing fine motor skills');

-- Sample field trips
INSERT INTO field_trips (trip_name, destination, trip_date, departure_time, return_time, description, cost_per_child, max_participants, min_age, max_age) VALUES
('Zoo Adventure', 'City Zoo', '2024-12-20', '09:00:00', '15:00:00', 'Educational trip to learn about animals', 25.00, 20, 3, 6),
('Museum Visit', 'Children\'s Museum', '2024-12-22', '10:00:00', '14:00:00', 'Interactive learning experience', 15.00, 15, 4, 6),
('Park Picnic', 'Central Park', '2024-12-24', '11:00:00', '13:00:00', 'Outdoor activities and picnic', 5.00, 25, 2, 6);

-- Sample volunteer opportunities
INSERT INTO volunteer_opportunities (opportunity_title, description, date_needed, time_slot, duration_hours, required_skills, max_volunteers) VALUES
('Reading Helper', 'Help children with reading activities', '2024-12-18', '10:00 AM - 11:00 AM', 1.0, 'Patience with children', 3),
('Art Assistant', 'Assist with art and craft activities', '2024-12-19', '02:00 PM - 03:00 PM', 1.0, 'Creative skills', 2),
('Field Trip Chaperone', 'Supervise children during zoo trip', '2024-12-20', '09:00 AM - 03:00 PM', 6.0, 'First aid knowledge preferred', 4);

-- =====================================================
-- ADVANCED VIEWS FOR REPORTING
-- =====================================================

-- Inventory status view
CREATE OR REPACE VIEW inventory_status AS
SELECT 
    i.*,
    CASE 
        WHEN i.quantity <= i.reorder_level THEN 'Low Stock'
        WHEN i.quantity = 0 THEN 'Out of Stock'
        ELSE 'Available'
    END as stock_status,
    (i.quantity * i.unit_price) as total_value
FROM inventory i;

-- Child development progress view
CREATE OR REPACE VIEW child_development_progress AS
SELECT 
    c.id as child_id,
    c.first_name,
    c.last_name,
    c.date_of_birth,
    TIMESTAMPDIFF(MONTH, c.date_of_birth, CURDATE()) as age_months,
    COUNT(dm.id) as milestones_achieved,
    COUNT(CASE WHEN dm.achieved_date IS NOT NULL THEN 1 END) as milestones_completed,
    COUNT(CASE WHEN dm.achieved_date IS NULL AND dm.expected_age_months <= TIMESTAMPDIFF(MONTH, c.date_of_birth, CURDATE()) THEN 1 END) as milestones_overdue
FROM children c
LEFT JOIN development_milestones dm ON c.id = dm.child_id
WHERE c.status = 'active'
GROUP BY c.id, c.first_name, c.last_name, c.date_of_birth;

-- Staff workload analysis view
CREATE OR REPACE VIEW staff_workload_analysis AS
SELECT 
    s.id as staff_id,
    s.first_name,
    s.last_name,
    s.position,
    COUNT(DISTINCT sa.child_id) as assigned_children,
    COUNT(DISTINCT a.id) as activities_created,
    COUNT(DISTINCT ir.id) as incidents_reported,
    COUNT(DISTINCT sc.id) as active_certifications,
    COUNT(DISTINCT st.id) as training_sessions
FROM staff s
LEFT JOIN staff_assignments sa ON s.id = sa.staff_id
LEFT JOIN activities a ON s.id = a.created_by
LEFT JOIN incident_reports ir ON s.id = ir.reported_by
LEFT JOIN staff_certifications sc ON s.id = sc.staff_id AND sc.status = 'active'
LEFT JOIN staff_training st ON s.id = st.staff_id
WHERE s.status = 'active'
GROUP BY s.id, s.first_name, s.last_name, s.position;

-- Financial summary view
CREATE OR REPACE VIEW financial_summary AS
SELECT 
    DATE_FORMAT(payment_date, '%Y-%m') as month,
    SUM(amount) as total_revenue,
    COUNT(*) as total_payments,
    AVG(amount) as average_payment,
    COUNT(CASE WHEN payment_status = 'pending' THEN 1 END) as pending_payments,
    SUM(CASE WHEN payment_status = 'pending' THEN amount ELSE 0 END) as pending_amount
FROM payments
GROUP BY DATE_FORMAT(payment_date, '%Y-%m')
ORDER BY month DESC;

-- =====================================================
-- STORED PROCEDURES FOR COMMON OPERATIONS
-- =====================================================

DELIMITER //

-- Procedure to mark attendance with automatic time
CREATE PROCEDURE MarkAttendance(
    IN p_child_id INT,
    IN p_staff_id INT,
    IN p_attendance_type ENUM('check_in', 'check_out'),
    IN p_notes TEXT
)
BEGIN
    DECLARE current_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP;
    DECLARE existing_record_id INT;
    
    -- Check if there's an existing record for today
    SELECT id INTO existing_record_id
    FROM attendance 
    WHERE child_id = p_child_id 
    AND DATE(check_in) = CURDATE();
    
    IF p_attendance_type = 'check_in' THEN
        IF existing_record_id IS NULL THEN
            -- Create new attendance record
            INSERT INTO attendance (child_id, staff_id, check_in, notes)
            VALUES (p_child_id, p_staff_id, current_time, p_notes);
        ELSE
            -- Update existing record
            UPDATE attendance 
            SET check_in = current_time, notes = CONCAT(IFNULL(notes, ''), ' | ', p_notes)
            WHERE id = existing_record_id;
        END IF;
    ELSE
        -- Check out
        IF existing_record_id IS NOT NULL THEN
            UPDATE attendance 
            SET check_out = current_time, notes = CONCAT(IFNULL(notes, ''), ' | ', p_notes)
            WHERE id = existing_record_id;
        END IF;
    END IF;
END //

-- Procedure to process payment with automatic status update
CREATE PROCEDURE ProcessPayment(
    IN p_child_id INT,
    IN p_amount DECIMAL(10,2),
    IN p_payment_method ENUM('cash', 'check', 'credit_card', 'bank_transfer'),
    IN p_notes TEXT
)
BEGIN
    DECLARE payment_id INT;
    
    -- Insert payment record
    INSERT INTO payments (child_id, amount, payment_method, payment_date, notes, payment_status)
    VALUES (p_child_id, p_amount, p_payment_method, CURRENT_TIMESTAMP, p_notes, 'completed');
    
    SET payment_id = LAST_INSERT_ID();
    
    -- Create notification for parent
    INSERT INTO notifications (recipient_type, recipient_id, notification_type, title, message, related_id, related_type)
    SELECT 'parent', p.id, 'payment', 'Payment Received', 
           CONCAT('Payment of $', p_amount, ' has been received for ', c.first_name, ' ', c.last_name),
           payment_id, 'payment'
    FROM children c
    JOIN parents p ON c.parent_email = p.email
    WHERE c.id = p_child_id;
    
    SELECT payment_id as new_payment_id;
END //

-- Procedure to check inventory and create reorder alerts
CREATE PROCEDURE CheckInventoryAlerts()
BEGIN
    DECLARE done INT DEFAULT FALSE;
    DECLARE item_id INT;
    DECLARE item_name VARCHAR(100);
    DECLARE current_qty INT;
    DECLARE reorder_level INT;
    
    DECLARE inventory_cursor CURSOR FOR
        SELECT id, item_name, quantity, reorder_level
        FROM inventory
        WHERE quantity <= reorder_level;
    
    DECLARE CONTINUE HANDLER FOR NOT FOUND SET done = TRUE;
    
    OPEN inventory_cursor;
    
    read_loop: LOOP
        FETCH inventory_cursor INTO item_id, item_name, current_qty, reorder_level;
        IF done THEN
            LEAVE read_loop;
        END IF;
        
        -- Create notification for admin
        INSERT INTO notifications (recipient_type, recipient_id, notification_type, title, message, related_id, related_type)
        SELECT 'admin', a.id, 'system', 'Low Inventory Alert', 
               CONCAT('Item "', item_name, '" is low on stock. Current quantity: ', current_qty, ' (Reorder level: ', reorder_level, ')'),
               item_id, 'inventory';
    END LOOP;
    
    CLOSE inventory_cursor;
END //

DELIMITER ;

-- =====================================================
-- TRIGGERS FOR AUTOMATIC UPDATES
-- =====================================================

DELIMITER //

-- Trigger to update inventory quantity after transaction
CREATE TRIGGER after_inventory_transaction
AFTER INSERT ON inventory_transactions
FOR EACH ROW
BEGIN
    IF NEW.transaction_type = 'purchase' THEN
        UPDATE inventory 
        SET quantity = quantity + NEW.quantity
        WHERE id = NEW.inventory_id;
    ELSEIF NEW.transaction_type IN ('usage', 'damage') THEN
        UPDATE inventory 
        SET quantity = quantity - NEW.quantity
        WHERE id = NEW.inventory_id;
    END IF;
END //

-- Trigger to update child age automatically
CREATE TRIGGER update_child_age
BEFORE UPDATE ON children
FOR EACH ROW
BEGIN
    SET NEW.age = TIMESTAMPDIFF(YEAR, NEW.date_of_birth, CURDATE());
END //

-- Trigger to log system activities
CREATE TRIGGER log_staff_login
AFTER UPDATE ON staff
FOR EACH ROW
BEGIN
    IF NEW.last_login != OLD.last_login THEN
        INSERT INTO system_logs (action, table_name, record_id, user_id, details)
        VALUES ('login', 'staff', NEW.id, NEW.id, CONCAT('Staff login at ', NEW.last_login));
    END IF;
END //

DELIMITER ;

-- =====================================================
-- INDEXES FOR PERFORMANCE OPTIMIZATION
-- =====================================================

-- Inventory indexes
CREATE INDEX idx_inventory_transactions_date ON inventory_transactions(transaction_date);
CREATE INDEX idx_inventory_transactions_type ON inventory_transactions(transaction_type);

-- Meal planning indexes
CREATE INDEX idx_meal_plans_date_type ON meal_plans(week_start_date, meal_type);

-- Development tracking indexes
CREATE INDEX idx_milestones_child_category ON development_milestones(child_id, milestone_category);
CREATE INDEX idx_milestones_achieved_date ON development_milestones(achieved_date);

-- Incident reports indexes
CREATE INDEX idx_incidents_date_severity ON incident_reports(incident_date, severity);
CREATE INDEX idx_incidents_child ON incident_reports(child_id);

-- Field trips indexes
CREATE INDEX idx_field_trips_date_status ON field_trips(trip_date, status);
CREATE INDEX idx_participants_trip_status ON field_trip_participants(field_trip_id, payment_status);

-- Staff training indexes
CREATE INDEX idx_certifications_expiry_status ON staff_certifications(expiry_date, status);
CREATE INDEX idx_training_staff_date ON staff_training(staff_id, training_date);

-- Volunteer indexes
CREATE INDEX idx_volunteer_opportunities_date ON volunteer_opportunities(date_needed);
CREATE INDEX idx_signups_opportunity_status ON volunteer_signups(opportunity_id, status);

-- Notification indexes
CREATE INDEX idx_notifications_recipient_read ON notifications(recipient_type, recipient_id, is_read);
CREATE INDEX idx_notifications_created ON notifications(created_at);

-- Message indexes
CREATE INDEX idx_messages_thread_type ON messages(thread_id, message_type);
CREATE INDEX idx_messages_read_status ON messages(is_read);

-- =====================================================
-- COMPLETION MESSAGE
-- =====================================================

SELECT 'Advanced Features Update Completed Successfully!' as status; 