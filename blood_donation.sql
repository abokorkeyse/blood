-- BloodSave Database Schema
-- Version: 3.0.0

-- Create Database
CREATE DATABASE IF NOT EXISTS if0_39466015_blood_donation;
USE if0_39466015_blood_donation;

-- Donors Table (Enhanced)
CREATE TABLE IF NOT EXISTS donors (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    phone VARCHAR(20) NOT NULL UNIQUE,
    city VARCHAR(100) NOT NULL,
    neighborhood VARCHAR(100) NOT NULL,
    blood_type VARCHAR(5) NOT NULL,
    age INT CHECK (age >= 16 AND age <= 80),
    gender ENUM('Male', 'Female', 'Other') DEFAULT NULL,
    emergency_contact VARCHAR(20) DEFAULT NULL,
    emergency_contact_name VARCHAR(100) DEFAULT NULL,
    last_donation_date DATE DEFAULT NULL,
    status ENUM('Active', 'Inactive', 'Temporarily Unavailable') DEFAULT 'Active',
    notes TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    INDEX idx_blood_type (blood_type),
    INDEX idx_city (city),
    INDEX idx_status (status),
    INDEX idx_created_at (created_at)
);

-- Emergency Requests Table
CREATE TABLE IF NOT EXISTS emergency_requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    requester_name VARCHAR(100) NOT NULL,
    requester_phone VARCHAR(20) NOT NULL,
    patient_name VARCHAR(100) NOT NULL,
    blood_type VARCHAR(5) NOT NULL,
    units_needed INT NOT NULL DEFAULT 1,
    hospital VARCHAR(100) NOT NULL,
    urgency ENUM('Low', 'Medium', 'High', 'Critical') DEFAULT 'Medium',
    status ENUM('Pending', 'In Progress', 'Completed', 'Cancelled') DEFAULT 'Pending',
    notes TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    INDEX idx_blood_type (blood_type),
    INDEX idx_urgency (urgency),
    INDEX idx_status (status),
    INDEX idx_created_at (created_at)
);

-- Donation History Table
CREATE TABLE IF NOT EXISTS donation_history (
    id INT AUTO_INCREMENT PRIMARY KEY,
    donor_id INT NOT NULL,
    donation_date DATE NOT NULL,
    blood_type VARCHAR(5) NOT NULL,
    units_donated DECIMAL(3,1) DEFAULT 1.0,
    location VARCHAR(100) DEFAULT NULL,
    notes TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (donor_id) REFERENCES donors(id) ON DELETE CASCADE,
    INDEX idx_donor_id (donor_id),
    INDEX idx_donation_date (donation_date),
    INDEX idx_blood_type (blood_type)
);

-- Admin Users Table (for future multi-admin support)
CREATE TABLE IF NOT EXISTS admin_users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    email VARCHAR(100) DEFAULT NULL,
    full_name VARCHAR(100) NOT NULL,
    role ENUM('Super Admin', 'Admin', 'Moderator') DEFAULT 'Admin',
    status ENUM('Active', 'Inactive') DEFAULT 'Active',
    last_login TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    INDEX idx_username (username),
    INDEX idx_status (status)
);

-- Insert default admin user
INSERT IGNORE INTO admin_users (username, password_hash, full_name, role) VALUES 
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'System Administrator', 'Super Admin');

-- System Settings Table
CREATE TABLE IF NOT EXISTS system_settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(100) NOT NULL UNIQUE,
    setting_value TEXT DEFAULT NULL,
    description TEXT DEFAULT NULL,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Insert default settings
INSERT IGNORE INTO system_settings (setting_key, setting_value, description) VALUES
('site_name', 'BloodSave', 'Website name'),
('site_description', 'Blood donation platform connecting donors with those in need', 'Website description'),
('contact_email', 'jonh.gg97@gmail.com', 'Contact email address'),
('contact_phone', '+252 633009299', 'Contact phone number'),
('emergency_contact', '+252 633009299', 'Emergency contact number'),
('maintenance_mode', 'false', 'Maintenance mode status'),
('donor_registration_enabled', 'true', 'Allow new donor registrations'),
('emergency_requests_enabled', 'true', 'Allow emergency blood requests');

-- Appointments Table
CREATE TABLE IF NOT EXISTS appointments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    donor_name VARCHAR(100) NOT NULL,
    donor_phone VARCHAR(20) NOT NULL,
    donor_email VARCHAR(100) DEFAULT NULL,
    blood_type VARCHAR(5) NOT NULL,
    appointment_date DATE NOT NULL,
    appointment_time TIME NOT NULL,
    location VARCHAR(200) NOT NULL,
    status ENUM('Scheduled', 'Confirmed', 'Completed', 'Cancelled', 'No Show') DEFAULT 'Scheduled',
    notes TEXT DEFAULT NULL,
    reminder_sent BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    INDEX idx_appointment_date (appointment_date),
    INDEX idx_appointment_time (appointment_time),
    INDEX idx_blood_type (blood_type),
    INDEX idx_status (status),
    INDEX idx_donor_phone (donor_phone)
);

-- Notification Tables
CREATE TABLE IF NOT EXISTS notification_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    type VARCHAR(50) NOT NULL,
    message TEXT NOT NULL,
    blood_types VARCHAR(100) DEFAULT NULL,
    urgency ENUM('Normal', 'High', 'Critical') DEFAULT 'Normal',
    recipient_count INT DEFAULT 0,
    sms_sent BOOLEAN DEFAULT FALSE,
    email_sent BOOLEAN DEFAULT FALSE,
    delivery_status ENUM('Pending', 'Sent', 'Delivered', 'Failed') DEFAULT 'Pending',
    sent_by INT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    INDEX idx_type (type),
    INDEX idx_urgency (urgency),
    INDEX idx_created_at (created_at)
);

CREATE TABLE IF NOT EXISTS notification_recipients (
    id INT AUTO_INCREMENT PRIMARY KEY,
    notification_id INT NOT NULL,
    donor_id INT NOT NULL,
    sms_sent BOOLEAN DEFAULT FALSE,
    email_sent BOOLEAN DEFAULT FALSE,
    sms_status ENUM('Pending', 'Sent', 'Delivered', 'Failed') DEFAULT 'Pending',
    email_status ENUM('Pending', 'Sent', 'Delivered', 'Failed') DEFAULT 'Pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    INDEX idx_notification_id (notification_id),
    INDEX idx_donor_id (donor_id)
);

-- Blood Inventory Tables
CREATE TABLE IF NOT EXISTS blood_inventory (
    id INT AUTO_INCREMENT PRIMARY KEY,
    blood_type VARCHAR(5) NOT NULL,
    units_available INT DEFAULT 0,
    location VARCHAR(200) DEFAULT NULL,
    expiry_date DATE DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    INDEX idx_blood_type (blood_type),
    INDEX idx_expiry_date (expiry_date),
    INDEX idx_location (location)
);

CREATE TABLE IF NOT EXISTS inventory_transactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    blood_type VARCHAR(5) NOT NULL,
    transaction_type ENUM('received', 'used', 'expired', 'transferred') NOT NULL,
    units INT NOT NULL,
    location VARCHAR(200) DEFAULT NULL,
    expiry_date DATE DEFAULT NULL,
    notes TEXT DEFAULT NULL,
    processed_by INT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    INDEX idx_blood_type (blood_type),
    INDEX idx_transaction_type (transaction_type),
    INDEX idx_created_at (created_at)
);

-- Activity and API Logs
CREATE TABLE IF NOT EXISTS activity_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT DEFAULT NULL,
    action VARCHAR(100) NOT NULL,
    details TEXT DEFAULT NULL,
    ip_address VARCHAR(45) DEFAULT NULL,
    user_agent TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    INDEX idx_user_id (user_id),
    INDEX idx_action (action),
    INDEX idx_created_at (created_at)
);

CREATE TABLE IF NOT EXISTS api_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    endpoint VARCHAR(255) NOT NULL,
    method VARCHAR(10) NOT NULL,
    ip_address VARCHAR(45) DEFAULT NULL,
    user_agent TEXT DEFAULT NULL,
    api_key_used BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    INDEX idx_endpoint (endpoint),
    INDEX idx_method (method),
    INDEX idx_created_at (created_at)
);

-- Rewards Tables
CREATE TABLE IF NOT EXISTS donor_rewards (
    id INT AUTO_INCREMENT PRIMARY KEY,
    donor_id INT NOT NULL UNIQUE,
    total_points INT DEFAULT 0,
    level INT DEFAULT 1,
    level_name VARCHAR(50) DEFAULT 'Bronze Donor',
    total_donations INT DEFAULT 0,
    lives_saved INT DEFAULT 0,
    streak_days INT DEFAULT 0,
    last_donation_date DATE DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    INDEX idx_donor_id (donor_id),
    INDEX idx_total_points (total_points),
    INDEX idx_level (level),
    FOREIGN KEY (donor_id) REFERENCES donors(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS donor_badges (
    id INT AUTO_INCREMENT PRIMARY KEY,
    donor_id INT NOT NULL,
    badge_id INT NOT NULL,
    badge_name VARCHAR(100) NOT NULL,
    badge_description TEXT DEFAULT NULL,
    badge_icon VARCHAR(50) DEFAULT 'fas fa-medal',
    badge_color VARCHAR(20) DEFAULT 'gold',
    points_awarded INT DEFAULT 0,
    earned_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    UNIQUE KEY unique_donor_badge (donor_id, badge_id),
    INDEX idx_donor_id (donor_id),
    INDEX idx_badge_id (badge_id),
    INDEX idx_earned_at (earned_at),
    FOREIGN KEY (donor_id) REFERENCES donors(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS reward_transactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    donor_id INT NOT NULL,
    transaction_type ENUM('earned', 'redeemed', 'bonus', 'penalty') NOT NULL,
    points INT NOT NULL,
    description TEXT DEFAULT NULL,
    reference_type VARCHAR(50) DEFAULT NULL,
    reference_id INT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    INDEX idx_donor_id (donor_id),
    INDEX idx_transaction_type (transaction_type),
    INDEX idx_created_at (created_at),
    FOREIGN KEY (donor_id) REFERENCES donors(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS badge_definitions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT DEFAULT NULL,
    icon VARCHAR(50) DEFAULT NULL,
    color VARCHAR(20) DEFAULT NULL,
    requirement_type VARCHAR(50) NOT NULL,
    requirement_value INT NOT NULL,
    points_reward INT DEFAULT 0,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Password Reset Tables
CREATE TABLE IF NOT EXISTS password_resets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(100) NOT NULL,
    token VARCHAR(255) NOT NULL UNIQUE,
    expires_at DATETIME NOT NULL,
    used BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    INDEX idx_email (email),
    INDEX idx_token (token),
    INDEX idx_expires_at (expires_at)
);

CREATE TABLE IF NOT EXISTS password_reset_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(100) NOT NULL,
    ip_address VARCHAR(45) DEFAULT NULL,
    success BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    INDEX idx_email (email),
    INDEX idx_ip_address (ip_address),
    INDEX idx_created_at (created_at)
);

-- Contact Messages Table
CREATE TABLE IF NOT EXISTS contact_messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL,
    subject VARCHAR(200) NOT NULL,
    message TEXT NOT NULL,
    ip_address VARCHAR(45) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    INDEX idx_email (email),
    INDEX idx_created_at (created_at)
);

-- Create views for easier data access
CREATE OR REPLACE VIEW active_donors AS
SELECT * FROM donors WHERE status = 'Active';

CREATE OR REPLACE VIEW blood_type_stats AS
SELECT 
    blood_type,
    COUNT(*) as total_donors,
    COUNT(CASE WHEN status = 'Active' THEN 1 END) as active_donors,
    COUNT(CASE WHEN last_donation_date >= DATE_SUB(NOW(), INTERVAL 3 MONTH) THEN 1 END) as recent_donors
FROM donors 
GROUP BY blood_type;

CREATE OR REPLACE VIEW emergency_requests_view AS
SELECT 
    er.*,
    COUNT(d.id) as available_donors
FROM emergency_requests er
LEFT JOIN donors d ON d.blood_type = er.blood_type AND d.status = 'Active'
WHERE er.status IN ('Pending', 'In Progress')
GROUP BY er.id;
