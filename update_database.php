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

echo "<h2>Database Update Script</h2>";
echo "<p>Updating database schema for profile and settings functionality...</p>";

try {
    // Add phone field to admin_users table if it doesn't exist
    $result = $conn->query("SHOW COLUMNS FROM admin_users LIKE 'phone'");
    if ($result->num_rows === 0) {
        $conn->query("ALTER TABLE admin_users ADD COLUMN phone VARCHAR(20) DEFAULT NULL AFTER email");
        echo "<p>✅ Added 'phone' column to admin_users table</p>";
    } else {
        echo "<p>ℹ️ 'phone' column already exists in admin_users table</p>";
    }
    
    // Ensure system_settings table exists
    $result = $conn->query("SHOW TABLES LIKE 'system_settings'");
    if ($result->num_rows === 0) {
        $conn->query("CREATE TABLE IF NOT EXISTS `system_settings` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `setting_key` VARCHAR(100) NOT NULL UNIQUE,
            `setting_value` TEXT DEFAULT NULL,
            `description` TEXT DEFAULT NULL,
            `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        )");
        echo "<p>✅ Created system_settings table</p>";
        
        // Insert default settings
        $default_settings = [
            ['site_name', 'BloodSave', 'Website name'],
            ['site_description', 'Blood donation platform connecting donors with those in need', 'Website description'],
            ['contact_email', 'admin@bloodsave.com', 'Contact email address'],
            ['contact_phone', '+252 633009299', 'Contact phone number'],
            ['emergency_contact', '+252 633009299', 'Emergency contact number'],
            ['maintenance_mode', 'false', 'Maintenance mode status'],
            ['donor_registration_enabled', 'true', 'Allow new donor registrations'],
            ['emergency_requests_enabled', 'true', 'Allow emergency blood requests'],
            ['session_timeout_minutes', '30', 'Admin session timeout in minutes'],
            ['max_donors_per_page', '50', 'Maximum donors displayed per page'],
            ['notification_email', '', 'Email for system notifications'],
            ['smtp_host', '', 'SMTP server hostname'],
            ['smtp_port', '587', 'SMTP server port'],
            ['smtp_username', '', 'SMTP username'],
            ['smtp_password', '', 'SMTP password'],
            ['smtp_encryption', 'tls', 'SMTP encryption method']
        ];
        
        $stmt = $conn->prepare("INSERT INTO system_settings (setting_key, setting_value, description) VALUES (?, ?, ?)");
        foreach ($default_settings as $setting) {
            $stmt->bind_param("sss", $setting[0], $setting[1], $setting[2]);
            $stmt->execute();
        }
        echo "<p>✅ Inserted default system settings</p>";
    } else {
        echo "<p>ℹ️ system_settings table already exists</p>";
    }
    
    // Check if admin user exists, if not create one
    $result = $conn->query("SELECT COUNT(*) as count FROM admin_users");
    $count = $result->fetch_assoc()['count'];
    
    if ($count === 0) {
        $password_hash = password_hash('admin123', PASSWORD_DEFAULT);
        $conn->query("INSERT INTO admin_users (username, password_hash, full_name, role, status) VALUES ('admin', '$password_hash', 'System Administrator', 'Super Admin', 'Active')");
        echo "<p>✅ Created default admin user (username: admin, password: admin123)</p>";
    } else {
        echo "<p>ℹ️ Admin users already exist</p>";
    }
    
    echo "<h3>✅ Database update completed successfully!</h3>";
    echo "<p><a href='admin.php'>Go to Admin Panel</a></p>";
    echo "<p><a href='profile.php'>Go to Profile Page</a></p>";
    echo "<p><a href='settings.php'>Go to Settings Page</a></p>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error: " . $e->getMessage() . "</p>";
}
?> 
