# Complete Advanced Daycare Database Documentation

## Overview
This is the complete, updated database for the Little Stars Daycare Management System. It includes all the latest features, enhancements, and improvements implemented throughout the project.

## Database Name
`daycare_db`

## Version
2.0 - Complete Advanced Daycare System

## Last Updated
January 2024

---

## 📋 Table Structure

### 1. **admins** - Administrator Users
**Purpose:** Store admin user accounts and authentication data

| Column | Type | Description |
|--------|------|-------------|
| `id` | INT AUTO_INCREMENT | Primary key |
| `username` | VARCHAR(50) UNIQUE | Admin username |
| `password` | VARCHAR(255) | Hashed password |
| `email` | VARCHAR(100) | Admin email |
| `role` | ENUM | super_admin, admin, manager |
| `status` | ENUM | active, inactive, suspended |
| `last_login` | TIMESTAMP | Last login time |
| `login_attempts` | INT | Failed login attempts |
| `password_changed_at` | TIMESTAMP | Password change timestamp |
| `created_at` | TIMESTAMP | Account creation time |
| `updated_at` | TIMESTAMP | Last update time |

**Default Admin:** `admin` / `admin123`

---

### 2. **staff** - Staff Members
**Purpose:** Store staff member information and employment details

| Column | Type | Description |
|--------|------|-------------|
| `id` | INT AUTO_INCREMENT | Primary key |
| `first_name` | VARCHAR(50) | Staff first name |
| `last_name` | VARCHAR(50) | Staff last name |
| `email` | VARCHAR(100) UNIQUE | Staff email |
| `phone` | VARCHAR(20) | Contact phone |
| `position` | ENUM | director, teacher, assistant, specialist |
| `hire_date` | DATE | Employment start date |
| `salary` | DECIMAL(10,2) | Monthly salary |
| `qualifications` | TEXT | Educational qualifications |
| `status` | ENUM | active, inactive, terminated |
| `created_at` | TIMESTAMP | Record creation time |
| `updated_at` | TIMESTAMP | Last update time |

---

### 3. **children** - Child Records
**Purpose:** Store enrolled children information with enhanced medical data

| Column | Type | Description |
|--------|------|-------------|
| `id` | INT AUTO_INCREMENT | Primary key |
| `first_name` | VARCHAR(50) | Child first name |
| `last_name` | VARCHAR(50) | Child last name |
| `date_of_birth` | DATE | Birth date |
| `gender` | ENUM | male, female |
| `blood_type` | VARCHAR(5) | Blood type (A+, B+, etc.) |
| `allergies` | TEXT | Known allergies |
| `medical_conditions` | TEXT | Medical conditions |
| `parent_name` | VARCHAR(100) | Parent/guardian name |
| `parent_phone` | VARCHAR(20) | Parent phone |
| `parent_email` | VARCHAR(100) | Parent email |
| `emergency_contact` | VARCHAR(20) | Emergency contact phone |
| `emergency_contact_name` | VARCHAR(100) | Emergency contact name |
| `address` | TEXT | Home address |
| `enrollment_date` | DATE | Enrollment start date |
| `program_type` | ENUM | early_childhood, elementary, older_children |
| `schedule_type` | ENUM | full_time, half_day, part_time |
| `special_needs` | TEXT | Special requirements |
| `status` | ENUM | active, inactive, graduated, withdrawn |
| `created_at` | TIMESTAMP | Record creation time |
| `updated_at` | TIMESTAMP | Last update time |

---

### 4. **parents** - Parent Information
**Purpose:** Store parent/guardian information separately

| Column | Type | Description |
|--------|------|-------------|
| `id` | INT AUTO_INCREMENT | Primary key |
| `first_name` | VARCHAR(50) | Parent first name |
| `last_name` | VARCHAR(50) | Parent last name |
| `email` | VARCHAR(100) UNIQUE | Parent email |
| `phone` | VARCHAR(20) | Contact phone |
| `address` | TEXT | Home address |
| `occupation` | VARCHAR(100) | Job/profession |
| `emergency_contact` | VARCHAR(20) | Emergency contact |
| `emergency_contact_name` | VARCHAR(100) | Emergency contact name |
| `status` | ENUM | active, inactive |
| `created_at` | TIMESTAMP | Record creation time |
| `updated_at` | TIMESTAMP | Last update time |

---

### 5. **enrollment_applications** - Enrollment Applications
**Purpose:** Store enrollment applications with enhanced parent information

| Column | Type | Description |
|--------|------|-------------|
| `id` | INT AUTO_INCREMENT | Primary key |
| `child_first_name` | VARCHAR(50) | Child first name |
| `child_last_name` | VARCHAR(50) | Child last name |
| `date_of_birth` | DATE | Birth date |
| `gender` | ENUM | male, female |
| `blood_type` | VARCHAR(5) | Blood type |
| `program_type` | ENUM | early_childhood, elementary, older_children |
| `schedule_type` | ENUM | full_time, half_day, part_time |
| `special_needs` | TEXT | Special requirements |
| `allergies` | TEXT | Known allergies |
| `medical_conditions` | TEXT | Medical conditions |
| `parent_name` | VARCHAR(100) | Parent name |
| `parent_phone` | VARCHAR(20) | Parent phone |
| `parent_email` | VARCHAR(100) | Parent email |
| `parent_id_number` | VARCHAR(50) | Parent ID number |
| `parent_id_image` | VARCHAR(255) | ID image file path |
| `parent_occupation` | VARCHAR(100) | Parent occupation |
| `emergency_contact` | VARCHAR(20) | Emergency contact |
| `emergency_contact_name` | VARCHAR(100) | Emergency contact name |
| `address` | TEXT | Home address |
| `enrollment_date` | DATE | Desired start date |
| `additional_info` | TEXT | Additional information |
| `payment_method` | ENUM | mpesa, airtel_money, bank_transfer, cash, card |
| `payment_phone` | VARCHAR(20) | Payment phone number |
| `payment_amount` | DECIMAL(10,2) | Payment amount |
| `payment_confirmed` | TINYINT(1) | Payment confirmation |
| `payment_date` | TIMESTAMP | Payment date |
| `terms_accepted` | TINYINT(1) | Terms acceptance |
| `status` | ENUM | pending, approved, rejected, waitlist, enrolled |
| `admin_notes` | TEXT | Admin review notes |
| `reviewed_by` | INT | Admin who reviewed |
| `reviewed_at` | TIMESTAMP | Review timestamp |
| `created_at` | TIMESTAMP | Application creation time |
| `updated_at` | TIMESTAMP | Last update time |

---

### 6. **staff_assignments** - Staff-Child Assignments
**Purpose:** Link staff members to children they are responsible for

| Column | Type | Description |
|--------|------|-------------|
| `id` | INT AUTO_INCREMENT | Primary key |
| `staff_id` | INT | Staff member ID |
| `child_id` | INT | Child ID |
| `assignment_type` | ENUM | primary, secondary, substitute |
| `start_date` | DATE | Assignment start date |
| `end_date` | DATE | Assignment end date |
| `is_active` | BOOLEAN | Active assignment status |
| `notes` | TEXT | Assignment notes |
| `created_at` | TIMESTAMP | Assignment creation time |
| `updated_at` | TIMESTAMP | Last update time |

---

### 7. **attendance** - Daily Attendance Records
**Purpose:** Track daily attendance with enhanced features

| Column | Type | Description |
|--------|------|-------------|
| `id` | INT AUTO_INCREMENT | Primary key |
| `child_id` | INT | Child ID |
| `date` | DATE | Attendance date |
| `status` | ENUM | present, absent, late, excused |
| `check_in` | TIME | Check-in time |
| `check_out` | TIME | Check-out time |
| `check_in_notes` | TEXT | Check-in notes |
| `check_out_notes` | TEXT | Check-out notes |
| `notes` | TEXT | General attendance notes |
| `staff_id` | INT | Staff who marked attendance |
| `created_at` | TIMESTAMP | Record creation time |
| `updated_at` | TIMESTAMP | Last update time |

---

### 8. **activities** - Educational Activities
**Purpose:** Store activity definitions and learning objectives

| Column | Type | Description |
|--------|------|-------------|
| `id` | INT AUTO_INCREMENT | Primary key |
| `name` | VARCHAR(100) | Activity name |
| `description` | TEXT | Activity description |
| `age_group` | ENUM | early_childhood, elementary, older_children, all |
| `duration_minutes` | INT | Activity duration |
| `materials_needed` | TEXT | Required materials |
| `learning_objectives` | TEXT | Learning goals |
| `status` | ENUM | active, inactive |
| `created_at` | TIMESTAMP | Activity creation time |
| `updated_at` | TIMESTAMP | Last update time |

---

### 9. **schedules** - Activity Schedules
**Purpose:** Define weekly activity schedules

| Column | Type | Description |
|--------|------|-------------|
| `id` | INT AUTO_INCREMENT | Primary key |
| `program_type` | ENUM | early_childhood, elementary, older_children |
| `day_of_week` | ENUM | monday, tuesday, wednesday, thursday, friday, saturday, sunday |
| `start_time` | TIME | Activity start time |
| `end_time` | TIME | Activity end time |
| `activity_id` | INT | Activity reference |
| `staff_id` | INT | Assigned staff |
| `room` | VARCHAR(50) | Room assignment |
| `max_capacity` | INT | Maximum children |
| `current_enrollment` | INT | Current enrollment count |
| `status` | ENUM | active, inactive |
| `created_at` | TIMESTAMP | Schedule creation time |
| `updated_at` | TIMESTAMP | Last update time |

---

### 10. **payments** - Payment Records
**Purpose:** Track all payment transactions

| Column | Type | Description |
|--------|------|-------------|
| `id` | INT AUTO_INCREMENT | Primary key |
| `child_id` | INT | Child ID |
| `amount` | DECIMAL(10,2) | Payment amount |
| `payment_method` | ENUM | mpesa, airtel_money, bank_transfer, cash, card |
| `payment_date` | DATE | Payment date |
| `payment_time` | TIME | Payment time |
| `reference_number` | VARCHAR(100) | Payment reference |
| `status` | ENUM | pending, completed, failed, refunded |
| `notes` | TEXT | Payment notes |
| `created_at` | TIMESTAMP | Record creation time |
| `updated_at` | TIMESTAMP | Last update time |

---

### 11. **messages** - Communication System
**Purpose:** Internal messaging between users

| Column | Type | Description |
|--------|------|-------------|
| `id` | INT AUTO_INCREMENT | Primary key |
| `sender_id` | INT | Sender user ID |
| `sender_type` | ENUM | admin, staff, parent |
| `recipient_id` | INT | Recipient user ID |
| `recipient_type` | ENUM | admin, staff, parent |
| `subject` | VARCHAR(200) | Message subject |
| `message` | TEXT | Message content |
| `is_read` | TINYINT(1) | Read status |
| `read_at` | TIMESTAMP | Read timestamp |
| `created_at` | TIMESTAMP | Message creation time |

---

### 12. **contacts** - Emergency Contacts
**Purpose:** Store emergency contact information

| Column | Type | Description |
|--------|------|-------------|
| `id` | INT AUTO_INCREMENT | Primary key |
| `child_id` | INT | Child ID |
| `name` | VARCHAR(100) | Contact name |
| `phone` | VARCHAR(20) | Contact phone |
| `relationship` | ENUM | parent, guardian, grandparent, sibling, other |
| `is_emergency_contact` | BOOLEAN | Emergency contact flag |
| `email` | VARCHAR(100) | Contact email |
| `address` | TEXT | Contact address |
| `created_at` | TIMESTAMP | Record creation time |
| `updated_at` | TIMESTAMP | Last update time |

---

### 13. **documents** - File Management
**Purpose:** Store uploaded documents and files

| Column | Type | Description |
|--------|------|-------------|
| `id` | INT AUTO_INCREMENT | Primary key |
| `child_id` | INT | Associated child |
| `staff_id` | INT | Associated staff |
| `document_type` | ENUM | medical_record, enrollment_form, consent_form, photo, other |
| `file_name` | VARCHAR(255) | Original filename |
| `file_path` | VARCHAR(500) | File storage path |
| `file_size` | INT | File size in bytes |
| `mime_type` | VARCHAR(100) | File MIME type |
| `description` | TEXT | File description |
| `uploaded_by` | INT | Uploader user ID |
| `uploaded_by_type` | ENUM | admin, staff, parent |
| `created_at` | TIMESTAMP | Upload time |

---

### 14. **system_logs** - System Logging
**Purpose:** Comprehensive system activity logging

| Column | Type | Description |
|--------|------|-------------|
| `id` | INT AUTO_INCREMENT | Primary key |
| `log_level` | ENUM | debug, info, warning, error, critical |
| `category` | VARCHAR(50) | Log category |
| `message` | TEXT | Log message |
| `user_id` | INT | User who triggered the log |
| `user_type` | ENUM | admin, staff, parent |
| `ip_address` | VARCHAR(45) | User IP address |
| `user_agent` | TEXT | Browser information |
| `created_at` | TIMESTAMP | Log creation time |

---

### 15. **settings** - System Configuration
**Purpose:** Store system settings and configuration

| Column | Type | Description |
|--------|------|-------------|
| `id` | INT AUTO_INCREMENT | Primary key |
| `setting_key` | VARCHAR(100) UNIQUE | Setting name |
| `setting_value` | TEXT | Setting value |
| `setting_type` | ENUM | string, integer, boolean, json |
| `description` | TEXT | Setting description |
| `is_public` | BOOLEAN | Public setting flag |
| `created_at` | TIMESTAMP | Setting creation time |
| `updated_at` | TIMESTAMP | Last update time |

---

## 🔗 Relationships

### Primary Relationships:
1. **staff_assignments** links `staff` to `children`
2. **attendance** links `children` to `staff` (who marked attendance)
3. **enrollment_applications** reviewed by `admins`
4. **contacts** belong to `children`
5. **payments** belong to `children`
6. **documents** can belong to `children` or `staff`
7. **schedules** link `activities` and `staff`

### Foreign Key Constraints:
- All foreign keys have proper CASCADE or SET NULL behavior
- Ensures data integrity across the system

---

## 📊 Views

### 1. **active_children_staff**
Shows active children with their assigned staff members.

### 2. **enrollment_stats**
Provides enrollment statistics by program type.

### 3. **staff_workload**
Shows staff workload and assigned children count.

---

## 🛠️ Stored Procedures

### 1. **ApproveEnrollment(p_enrollment_id, p_admin_id, p_admin_notes)**
- Approves an enrollment application
- Creates child record if doesn't exist
- Updates enrollment status

### 2. **MarkAttendance(p_child_id, p_date, p_status, p_check_in, p_check_out, p_notes, p_staff_id)**
- Marks or updates attendance for a child
- Handles both new and existing attendance records

---

## ⚡ Triggers

### 1. **log_enrollment_status_change**
- Automatically logs enrollment status changes
- Tracks who made the change and when

### 2. **update_schedule_enrollment_count**
- Updates schedule enrollment counts when children are added
- Maintains accurate capacity tracking

---

## 📈 Indexes

### Performance Indexes:
- All foreign key columns are indexed
- Frequently queried columns have indexes
- Composite indexes for common query patterns
- Text search indexes for names and emails

---

## 🎯 Key Features

### ✅ Enhanced Enrollment System:
- Age validation (2-10 years only)
- Parent ID number and image upload
- Medical information tracking
- Enhanced parent information

### ✅ Staff Assignment System:
- Link staff to children by program type
- Track assignment types and dates
- Manage staff workload

### ✅ Real-time Attendance:
- Date-restricted attendance marking
- Check-in/check-out times
- Staff notes and observations

### ✅ Comprehensive Logging:
- All system activities logged
- User action tracking
- Error and security logging

### ✅ File Management:
- Document upload and storage
- Multiple file types supported
- Secure file access

### ✅ Communication System:
- Internal messaging
- Multi-user communication
- Message status tracking

---

## 🚀 Installation

1. **Run the SQL script:**
   ```sql
   source complete_advanced_daycare_database_updated.sql
   ```

2. **Default Admin Login:**
   - Username: `admin`
   - Password: `admin123`

3. **System is ready to use immediately**

---

## 📝 Sample Data Included

- ✅ Default admin user
- ✅ Sample staff members (4 staff)
- ✅ Sample children (5 children)
- ✅ Sample activities (6 activities)
- ✅ Sample schedules (7 schedules)
- ✅ Sample enrollment applications (3 applications)
- ✅ Sample attendance records
- ✅ Sample payments
- ✅ Sample contacts
- ✅ Default system settings

---

## 🔧 Maintenance

### Regular Tasks:
1. **Backup database** weekly
2. **Monitor system logs** for errors
3. **Update settings** as needed
4. **Archive old records** periodically

### Performance Optimization:
1. **Monitor slow queries**
2. **Update statistics** regularly
3. **Clean up old logs** monthly
4. **Optimize indexes** as needed

---

## 📞 Support

For technical support or questions about the database structure, refer to the system documentation or contact the development team.

---

**Version:** 2.0 - Complete Advanced Daycare System  
**Last Updated:** January 2024  
**Status:** Production Ready ✅ 