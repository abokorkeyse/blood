<?php
/**
 * Quick Database Setup for BloodSave
 * Simple script to create missing tables
 */

session_start();
require_once 'db.php';
require_once 'includes/functions.php';

$is_admin = isLoggedIn();
$is_localhost = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1']);

if (!$is_admin && !$is_localhost) {
    http_response_code(403);
    die('Access denied. Please login as admin or run this script locally.');
}

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

echo "<h2>BloodSave Quick Setup</h2>\n";
echo "<p>Creating missing tables...</p>\n";

$tables_created = 0;
$errors = [];

// SQL for appointments table
$sql_appointments = "CREATE TABLE IF NOT EXISTS `appointments` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `donor_name` VARCHAR(100) NOT NULL,
    `donor_phone` VARCHAR(20) NOT NULL,
    `donor_email` VARCHAR(100) DEFAULT NULL,
    `blood_type` VARCHAR(5) NOT NULL,
    `appointment_date` DATE NOT NULL,
    `appointment_time` TIME NOT NULL,
    `location` VARCHAR(200) NOT NULL,
    `status` ENUM('Scheduled', 'Confirmed', 'Completed', 'Cancelled', 'No Show') DEFAULT 'Scheduled',
    `notes` TEXT DEFAULT NULL,
    `reminder_sent` BOOLEAN DEFAULT FALSE,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
)";

if ($conn->query($sql_appointments)) {
    echo "✅ Appointments table created<br>\n";
    $tables_created++;
} else {
    $errors[] = "Appointments table: " . $conn->error;
}

// SQL for notification_log table
$sql_notifications = "CREATE TABLE IF NOT EXISTS `notification_log` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `type` VARCHAR(50) NOT NULL,
    `message` TEXT NOT NULL,
    `blood_types` VARCHAR(100) DEFAULT NULL,
    `urgency` ENUM('Normal', 'High', 'Critical') DEFAULT 'Normal',
    `recipient_count` INT DEFAULT 0,
    `sms_sent` BOOLEAN DEFAULT FALSE,
    `email_sent` BOOLEAN DEFAULT FALSE,
    `delivery_status` ENUM('Pending', 'Sent', 'Delivered', 'Failed') DEFAULT 'Pending',
    `sent_by` INT DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
)";

if ($conn->query($sql_notifications)) {
    echo "✅ Notification log table created<br>\n";
    $tables_created++;
} else {
    $errors[] = "Notification log table: " . $conn->error;
}

// SQL for blood_inventory table
$sql_inventory = "CREATE TABLE IF NOT EXISTS `blood_inventory` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `blood_type` VARCHAR(5) NOT NULL,
    `units_available` INT DEFAULT 0,
    `location` VARCHAR(200) DEFAULT NULL,
    `expiry_date` DATE DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
)";

if ($conn->query($sql_inventory)) {
    echo "✅ Blood inventory table created<br>\n";
    $tables_created++;
} else {
    $errors[] = "Blood inventory table: " . $conn->error;
}

// SQL for inventory_transactions table
$sql_transactions = "CREATE TABLE IF NOT EXISTS `inventory_transactions` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `blood_type` VARCHAR(5) NOT NULL,
    `transaction_type` ENUM('received', 'used', 'expired', 'transferred') NOT NULL,
    `units` INT NOT NULL,
    `location` VARCHAR(200) DEFAULT NULL,
    `expiry_date` DATE DEFAULT NULL,
    `notes` TEXT DEFAULT NULL,
    `processed_by` INT DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";

if ($conn->query($sql_transactions)) {
    echo "✅ Inventory transactions table created<br>\n";
    $tables_created++;
} else {
    $errors[] = "Inventory transactions table: " . $conn->error;
}

// SQL for activity_log table
$sql_activity = "CREATE TABLE IF NOT EXISTS `activity_log` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT DEFAULT NULL,
    `action` VARCHAR(100) NOT NULL,
    `details` TEXT DEFAULT NULL,
    `ip_address` VARCHAR(45) DEFAULT NULL,
    `user_agent` TEXT DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";

if ($conn->query($sql_activity)) {
    echo "✅ Activity log table created<br>\n";
    $tables_created++;
} else {
    $errors[] = "Activity log table: " . $conn->error;
}

// SQL for notification_recipients table
$sql_recipients = "CREATE TABLE IF NOT EXISTS `notification_recipients` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `notification_id` INT NOT NULL,
    `donor_id` INT NOT NULL,
    `sms_sent` BOOLEAN DEFAULT FALSE,
    `email_sent` BOOLEAN DEFAULT FALSE,
    `sms_status` ENUM('Pending', 'Sent', 'Delivered', 'Failed') DEFAULT 'Pending',
    `email_status` ENUM('Pending', 'Sent', 'Delivered', 'Failed') DEFAULT 'Pending',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";

if ($conn->query($sql_recipients)) {
    echo "✅ Notification recipients table created<br>\n";
    $tables_created++;
} else {
    $errors[] = "Notification recipients table: " . $conn->error;
}

// SQL for api_logs table
$sql_api_logs = "CREATE TABLE IF NOT EXISTS `api_logs` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `endpoint` VARCHAR(255) NOT NULL,
    `method` VARCHAR(10) NOT NULL,
    `ip_address` VARCHAR(45) DEFAULT NULL,
    `user_agent` TEXT DEFAULT NULL,
    `api_key_used` BOOLEAN DEFAULT FALSE,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";

if ($conn->query($sql_api_logs)) {
    echo "✅ API logs table created<br>\n";
    $tables_created++;
} else {
    $errors[] = "API logs table: " . $conn->error;
}

// SQL for donor_rewards table
$sql_rewards = "CREATE TABLE IF NOT EXISTS `donor_rewards` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `donor_id` INT NOT NULL,
    `total_points` INT DEFAULT 0,
    `level` INT DEFAULT 1,
    `level_name` VARCHAR(50) DEFAULT 'Bronze Donor',
    `total_donations` INT DEFAULT 0,
    `lives_saved` INT DEFAULT 0,
    `streak_days` INT DEFAULT 0,
    `last_donation_date` DATE DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY `unique_donor` (`donor_id`)
)";

if ($conn->query($sql_rewards)) {
    echo "✅ Donor rewards table created<br>\n";
    $tables_created++;
} else {
    $errors[] = "Donor rewards table: " . $conn->error;
}

// SQL for donor_badges table
$sql_badges = "CREATE TABLE IF NOT EXISTS `donor_badges` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `donor_id` INT NOT NULL,
    `badge_id` INT NOT NULL,
    `badge_name` VARCHAR(100) NOT NULL,
    `badge_description` TEXT DEFAULT NULL,
    `badge_icon` VARCHAR(50) DEFAULT 'fas fa-medal',
    `badge_color` VARCHAR(20) DEFAULT 'gold',
    `points_awarded` INT DEFAULT 0,
    `earned_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";

if ($conn->query($sql_badges)) {
    echo "✅ Donor badges table created<br>\n";
    $tables_created++;
} else {
    $errors[] = "Donor badges table: " . $conn->error;
}

// SQL for badge_definitions table
$sql_badge_defs = "CREATE TABLE IF NOT EXISTS `badge_definitions` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL,
    `description` TEXT NOT NULL,
    `icon` VARCHAR(50) DEFAULT 'fas fa-medal',
    `color` VARCHAR(20) DEFAULT 'gold',
    `requirement_type` VARCHAR(50) NOT NULL,
    `requirement_value` INT NOT NULL,
    `points_reward` INT DEFAULT 0,
    `is_active` BOOLEAN DEFAULT TRUE,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";

if ($conn->query($sql_badge_defs)) {
    echo "✅ Badge definitions table created<br>\n";
    $tables_created++;
} else {
    $errors[] = "Badge definitions table: " . $conn->error;
}

// SQL for reward_transactions table
$sql_reward_trans = "CREATE TABLE IF NOT EXISTS `reward_transactions` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `donor_id` INT NOT NULL,
    `transaction_type` ENUM('earned', 'redeemed', 'bonus', 'penalty') DEFAULT 'earned',
    `points` INT NOT NULL,
    `description` VARCHAR(255) NOT NULL,
    `reference_type` VARCHAR(50) DEFAULT NULL,
    `reference_id` INT DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";

if ($conn->query($sql_reward_trans)) {
    echo "✅ Reward transactions table created<br>\n";
    $tables_created++;
} else {
    $errors[] = "Reward transactions table: " . $conn->error;
}

// Add some sample inventory data
echo "<br><strong>Adding sample blood inventory...</strong><br>\n";

$sample_data = [
    ['A+', 15, 'Blood Bank - Main'],
    ['A-', 8, 'Blood Bank - Main'],
    ['B+', 12, 'Medina Hospital'],
    ['B-', 5, 'Medina Hospital'],
    ['AB+', 3, 'Banadir Hospital'],
    ['AB-', 2, 'Banadir Hospital'],
    ['O+', 20, 'Blood Bank - Main'],
    ['O-', 10, 'Digfer Hospital']
];

foreach ($sample_data as $data) {
    $expiry_date = date('Y-m-d', strtotime('+30 days'));
    $sql = "INSERT IGNORE INTO blood_inventory (blood_type, units_available, location, expiry_date) VALUES ('{$data[0]}', {$data[1]}, '{$data[2]}', '$expiry_date')";
    if ($conn->query($sql)) {
        echo "✅ Added {$data[1]} units of {$data[0]} at {$data[2]}<br>\n";
    }
}

// Add sample badge definitions
echo "<br><strong>Adding badge definitions...</strong><br>\n";

$badge_definitions = [
    ['First Drop', 'Complete your first blood donation', 'fas fa-tint', 'red', 'donations', 1, 50],
    ['Life Saver', 'Save 3 lives through donations', 'fas fa-heart', 'pink', 'lives_saved', 3, 100],
    ['Regular Hero', 'Complete 5 donations', 'fas fa-star', 'gold', 'donations', 5, 200],
    ['Super Donor', 'Complete 10 donations', 'fas fa-trophy', 'gold', 'donations', 10, 500],
    ['Blood Bank Champion', 'Complete 20 donations', 'fas fa-crown', 'purple', 'donations', 20, 1000],
    ['Streak Master', 'Maintain 30-day donation streak', 'fas fa-fire', 'orange', 'streak_days', 30, 300],
    ['Appointment Keeper', 'Keep 10 appointments', 'fas fa-calendar-check', 'blue', 'appointments_kept', 10, 150],
    ['Emergency Responder', 'Respond to 3 emergency requests', 'fas fa-ambulance', 'red', 'emergency_responses', 3, 250],
    ['Community Builder', 'Refer 5 new donors', 'fas fa-users', 'green', 'referrals', 5, 400],
    ['Loyalty Legend', 'Member for 1 year', 'fas fa-gem', 'diamond', 'days_member', 365, 500]
];

foreach ($badge_definitions as $badge) {
    $sql = "INSERT IGNORE INTO badge_definitions (name, description, icon, color, requirement_type, requirement_value, points_reward) VALUES ('{$badge[0]}', '{$badge[1]}', '{$badge[2]}', '{$badge[3]}', '{$badge[4]}', {$badge[5]}, {$badge[6]})";
    if ($conn->query($sql)) {
        echo "✅ Added badge: {$badge[0]}<br>\n";
    }
}

// Add password reset tables
echo "<br><strong>Creating password reset tables...</strong><br>\n";

// SQL for password_resets table
$sql_password_resets = "CREATE TABLE IF NOT EXISTS `password_resets` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `email` VARCHAR(255) NOT NULL,
    `token` VARCHAR(64) NOT NULL,
    `expires_at` DATETIME NOT NULL,
    `used` BOOLEAN DEFAULT FALSE,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_token` (`token`),
    INDEX `idx_email` (`email`),
    INDEX `idx_expires` (`expires_at`)
)";

if ($conn->query($sql_password_resets)) {
    echo "✅ Password resets table created<br>\n";
    $tables_created++;
} else {
    $errors[] = "Password resets table: " . $conn->error;
}

// SQL for password_reset_log table
$sql_reset_log = "CREATE TABLE IF NOT EXISTS `password_reset_log` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `email` VARCHAR(255) NOT NULL,
    `ip_address` VARCHAR(45) NOT NULL,
    `success` BOOLEAN DEFAULT FALSE,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_email` (`email`),
    INDEX `idx_ip` (`ip_address`),
    INDEX `idx_created_at` (`created_at`)
)";

if ($conn->query($sql_reset_log)) {
    echo "✅ Password reset log table created<br>\n";
    $tables_created++;
} else {
    $errors[] = "Password reset log table: " . $conn->error;
}

// SQL for admin_users table
$sql_admin_users = "CREATE TABLE IF NOT EXISTS `admin_users` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `username` VARCHAR(50) NOT NULL UNIQUE,
    `email` VARCHAR(255) NOT NULL UNIQUE,
    `password_hash` VARCHAR(255) NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
)";

if ($conn->query($sql_admin_users)) {
    echo "✅ Admin users table created<br>\n";
    $tables_created++;
    
    // Insert default admin user
    $admin_email = 'abokor.gg97@gmail.com';
    $admin_username = 'admin';
    $admin_password = password_hash('admin123', PASSWORD_DEFAULT);
    
    $check_admin = $conn->prepare("SELECT id FROM admin_users WHERE email = ?");
    $check_admin->bind_param("s", $admin_email);
    $check_admin->execute();
    
    if ($check_admin->get_result()->num_rows === 0) {
        $insert_admin = $conn->prepare("INSERT INTO admin_users (username, email, password_hash) VALUES (?, ?, ?)");
        $insert_admin->bind_param("sss", $admin_username, $admin_email, $admin_password);
        if ($insert_admin->execute()) {
            echo "✅ Default admin user created (email: $admin_email, password: admin123)<br>\n";
        }
    } else {
        echo "ℹ️ Admin user already exists<br>\n";
    }
} else {
    $errors[] = "Admin users table: " . $conn->error;
}

// Add coordinate columns to donors table for geolocation
echo "<br><strong>Adding geolocation support...</strong><br>\n";

$alter_donors = "ALTER TABLE donors 
    ADD COLUMN IF NOT EXISTS latitude DECIMAL(10, 8) DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS longitude DECIMAL(11, 8) DEFAULT NULL,
    ADD INDEX IF NOT EXISTS idx_coordinates (latitude, longitude)";

if ($conn->query($alter_donors)) {
    echo "✅ Added geolocation columns to donors table<br>\n";
} else {
    echo "ℹ️ Geolocation columns may already exist<br>\n";
}

echo "<br><hr><br>\n";
echo "<h3>Setup Complete!</h3>\n";
echo "<p><strong>Tables created:</strong> $tables_created</p>\n";

if (!empty($errors)) {
    echo "<p><strong>Errors:</strong></p>\n";
    foreach ($errors as $error) {
        echo "<p style='color: red;'>❌ $error</p>\n";
    }
} else {
    echo "<p style='color: green;'><strong>✅ All tables created successfully!</strong></p>\n";
}

echo "<br><p><strong>You can now access:</strong></p>\n";
echo "<ul>\n";
echo "<li><a href='appointments.php'>Appointment Booking</a></li>\n";
echo "<li><a href='inventory.php'>Inventory Management</a> (Admin)</li>\n";
echo "<li><a href='notifications.php'>Notification System</a> (Admin)</li>\n";
echo "<li><a href='api_docs.php'>API Documentation</a></li>\n";
echo "<li><a href='api/health'>API Health Check</a></li>\n";
echo "</ul>\n";

echo "<p><em>You can delete this file after setup is complete.</em></p>\n";

$conn->close();
?>

<style>
body { font-family: Arial, sans-serif; margin: 20px; line-height: 1.6; }
h2, h3 { color: #FB8500; }
ul { margin-left: 20px; }
a { color: #FB8500; }
</style>
