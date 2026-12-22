<?php
session_start();
require_once 'db.php';
require_once 'includes/functions.php';

$is_admin = isLoggedIn();
$is_localhost = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1']);

if (!$is_admin && !$is_localhost) {
    http_response_code(403);
    die('Access denied. Please login as admin or run this script locally.');
}

echo "<h1>Database Setup</h1>";

if (!isset($conn) || $conn->connect_error) {
    die("Database connection failed. Please check your configuration.");
}

// Create donors table
$donors_table = "
CREATE TABLE IF NOT EXISTS `donors` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(255) NOT NULL,
    `phone` VARCHAR(20) NOT NULL UNIQUE,
    `city` VARCHAR(100) NOT NULL,
    `neighborhood` VARCHAR(100) NOT NULL,
    `blood_type` ENUM('A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-') NOT NULL,
    `age` INT,
    `gender` ENUM('Male', 'Female', 'Other'),
    `emergency_contact` VARCHAR(20),
    `emergency_contact_name` VARCHAR(255),
    `notes` TEXT,
    `status` ENUM('Active', 'Inactive', 'Temporarily Unavailable') DEFAULT 'Active',
    `last_donation_date` DATE,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_blood_type` (`blood_type`),
    INDEX `idx_status` (`status`),
    INDEX `idx_city` (`city`)
)";

// Create admin_users table
$admin_users_table = "
CREATE TABLE IF NOT EXISTS `admin_users` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `username` VARCHAR(50) NOT NULL UNIQUE,
    `password_hash` VARCHAR(255) NOT NULL,
    `full_name` VARCHAR(255) NOT NULL,
    `email` VARCHAR(255),
    `phone` VARCHAR(20),
    `role` ENUM('Super Admin', 'Admin', 'Moderator') DEFAULT 'Admin',
    `status` ENUM('Active', 'Inactive') DEFAULT 'Active',
    `last_login` TIMESTAMP NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
)";

// Create emergency_requests table
$emergency_requests_table = "
CREATE TABLE IF NOT EXISTS `emergency_requests` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `requester_name` VARCHAR(255) NOT NULL,
    `requester_phone` VARCHAR(20) NOT NULL,
    `patient_name` VARCHAR(255) NOT NULL,
    `blood_type` ENUM('A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-') NOT NULL,
    `units_needed` INT NOT NULL,
    `hospital` VARCHAR(255) NOT NULL,
    `urgency` ENUM('Low', 'Medium', 'High', 'Critical') NOT NULL,
    `notes` TEXT,
    `status` ENUM('Pending', 'In Progress', 'Completed', 'Cancelled') DEFAULT 'Pending',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_blood_type` (`blood_type`),
    INDEX `idx_status` (`status`),
    INDEX `idx_urgency` (`urgency`)
)";

// Create system_settings table
$system_settings_table = "
CREATE TABLE IF NOT EXISTS `system_settings` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `setting_key` VARCHAR(100) NOT NULL UNIQUE,
    `setting_value` TEXT,
    `description` TEXT,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
)";

// Create activity_log table
$activity_log_table = "
CREATE TABLE IF NOT EXISTS `activity_log` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT DEFAULT NULL,
    `action` VARCHAR(100) NOT NULL,
    `details` TEXT DEFAULT NULL,
    `ip_address` VARCHAR(45) DEFAULT NULL,
    `user_agent` TEXT DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_user_id` (`user_id`),
    INDEX `idx_action` (`action`),
    INDEX `idx_created_at` (`created_at`)
)";

$tables = [
    'donors' => $donors_table,
    'admin_users' => $admin_users_table,
    'emergency_requests' => $emergency_requests_table,
    'system_settings' => $system_settings_table,
    'activity_log' => $activity_log_table
];

foreach ($tables as $table_name => $sql) {
    echo "<h3>Setting up $table_name table...</h3>";
    if ($conn->query($sql)) {
        echo "✅ Table '$table_name' created/updated successfully<br>";
    } else {
        echo "❌ Error creating table '$table_name': " . $conn->error . "<br>";
    }
}

// Insert default admin user if not exists
echo "<h3>Setting up default admin user...</h3>";
$check_admin = $conn->query("SELECT id FROM admin_users WHERE username = 'admin'");
if ($check_admin->num_rows == 0) {
    $password_hash = password_hash('admin123', PASSWORD_DEFAULT);
    $insert_admin = "INSERT INTO admin_users (username, password_hash, full_name, role) VALUES ('admin', '$password_hash', 'System Administrator', 'Super Admin')";
    if ($conn->query($insert_admin)) {
        echo "✅ Default admin user created (username: admin, password: admin123)<br>";
    } else {
        echo "❌ Error creating admin user: " . $conn->error . "<br>";
    }
} else {
    echo "✅ Admin user already exists<br>";
}

// Insert default system settings
echo "<h3>Setting up system settings...</h3>";
$default_settings = [
    'site_name' => 'BloodSave',
    'site_description' => 'Blood donation platform connecting donors with those in need',
    'donor_registration_enabled' => 'true',
    'emergency_requests_enabled' => 'true',
    'maintenance_mode' => 'false',
    'session_timeout_minutes' => '30',
    'max_donors_per_page' => '50'
];

foreach ($default_settings as $key => $value) {
    $check_setting = $conn->prepare("SELECT id FROM system_settings WHERE setting_key = ?");
    $check_setting->bind_param("s", $key);
    $check_setting->execute();
    if ($check_setting->get_result()->num_rows == 0) {
        $insert_setting = $conn->prepare("INSERT INTO system_settings (setting_key, setting_value) VALUES (?, ?)");
        $insert_setting->bind_param("ss", $key, $value);
        if ($insert_setting->execute()) {
            echo "✅ Setting '$key' created<br>";
        } else {
            echo "❌ Error creating setting '$key': " . $conn->error . "<br>";
        }
    } else {
        echo "✅ Setting '$key' already exists<br>";
    }
}

echo "<br><h2>Setup Complete!</h2>";
echo "<a href='admin.php'>Go to Admin Panel</a>";
?>
