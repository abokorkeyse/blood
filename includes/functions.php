<?php
require_once dirname(__DIR__) . '/config.php';

/**
 * Security and Authentication Functions
 */

function sanitizeInput($input)
{
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

function validatePhone($phone)
{
    // Remove all non-digit characters except +
    $phone = preg_replace('/[^0-9+]/', '', $phone);

    // Validate Somali phone number format
    if (preg_match('/^(\+252|252)?[0-9]{9}$/', $phone)) {
        return $phone;
    }

    return false;
}

function validateBloodType($bloodType)
{
    $validTypes = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];
    return in_array($bloodType, $validTypes) ? $bloodType : false;
}

function validateAge($age)
{
    $age = (int) $age;
    return ($age >= 16 && $age <= 80) ? $age : false;
}

function generateCSRFToken()
{
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function validateCSRFToken($token)
{
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

function isLoggedIn()
{
    return isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true;
}

function requireLogin()
{
    if (!isLoggedIn()) {
        header('Location: admin.php');
        exit();
    }
}

function loginUser($username, $password)
{
    global $conn;

    // Check against database first
    $stmt = $conn->prepare("SELECT id, username, password_hash, full_name, role FROM admin_users WHERE username = ? AND status = 'Active'");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();
        if (password_verify($password, $user['password_hash'])) {
            // Update last login
            $updateStmt = $conn->prepare("UPDATE admin_users SET last_login = NOW() WHERE id = ?");
            $updateStmt->bind_param("i", $user['id']);
            $updateStmt->execute();

            $_SESSION['admin_logged_in'] = true;
            $_SESSION['admin_id'] = $user['id'];
            $_SESSION['admin_username'] = $user['username'];
            $_SESSION['admin_name'] = $user['full_name'];
            $_SESSION['admin_role'] = $user['role'];
            $_SESSION['login_time'] = time();

            return true;
        }
    }

    // Fallback was removed for security. All admin users must be in the database.
    logActivity('failed_login', "Failed login attempt for username: $username");
    return false;
}

function logoutUser()
{
    session_destroy();
    session_start();
}

function checkSessionTimeout()
{
    if (isset($_SESSION['login_time']) && (time() - $_SESSION['login_time']) > SESSION_TIMEOUT) {
        logoutUser();
        return false;
    }
    return true;
}

/**
 * Database Helper Functions
 */

function getDonorById($id)
{
    global $conn;
    $stmt = $conn->prepare("SELECT * FROM donors WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}

function getDonorsByBloodType($bloodType, $status = 'Active')
{
    global $conn;
    $stmt = $conn->prepare("SELECT * FROM donors WHERE blood_type = ? AND status = ? ORDER BY name");
    $stmt->bind_param("ss", $bloodType, $status);
    $stmt->execute();
    return $stmt->get_result();
}

function getBloodTypeStats()
{
    global $conn;
    $result = $conn->query("
        SELECT 
            blood_type,
            COUNT(*) as total_donors,
            COUNT(CASE WHEN status = 'Active' THEN 1 END) as active_donors,
            COUNT(CASE WHEN last_donation_date >= DATE_SUB(NOW(), INTERVAL 3 MONTH) THEN 1 END) as recent_donors
        FROM donors 
        GROUP BY blood_type 
        ORDER BY blood_type
    ");
    return $result;
}

function getBloodInventory()
{
    global $conn;
    $res = $conn->query("
        SELECT *, 
               DATEDIFF(expiry_date, CURDATE()) as days_to_expiry
        FROM blood_inventory WHERE units_available > 0
        ORDER BY expiry_date ASC
    ");
    
    if (!$res) {
        // Fallback if table doesn't exist or query fails
        return $conn->query("SELECT *, 0 as days_to_expiry FROM donors LIMIT 0");
    }
    return $res;
}

function getDetailedStats()
{
    global $conn;
    $stats = ['monthly_donations' => [], 'distribution' => []];
    
    // Monthly donations for Chart
    $res1 = $conn->query("
        SELECT DATE_FORMAT(created_at, '%Y-%m') as month, COUNT(*) as count
        FROM donors 
        WHERE created_at >= DATE_FORMAT(CURDATE() - INTERVAL 5 MONTH, '%Y-%m-01')
        GROUP BY DATE_FORMAT(created_at, '%Y-%m')
        ORDER BY month
    ");
    if ($res1) {
        while ($row = $res1->fetch_assoc()) {
            $stats['monthly_donations'][] = $row;
        }
    }
    
    // Blood distribution
    $res2 = $conn->query("
        SELECT blood_type, COUNT(*) as count 
        FROM donors 
        GROUP BY blood_type
    ");
    if ($res2) {
        while ($row = $res2->fetch_assoc()) {
            $stats['distribution'][] = $row;
        }
    }
    
    return $stats;
}

function getDonorLocations()
{
    global $conn;
    // Mocking coordinates since DB only has city/neighborhood for now
    // In a real app, you'd use a Geocoding API
    return $conn->query("SELECT name, blood_type, city, neighborhood FROM donors WHERE status = 'Active'");
}

function getTotalDonors()
{
    global $conn;
    $result = $conn->query("SELECT COUNT(*) as total FROM donors WHERE status = 'Active'");
    return $result->fetch_assoc()['total'];
}

function getActiveDonors()
{
    global $conn;
    $result = $conn->query("SELECT COUNT(*) as total FROM donors WHERE status = 'Active'");
    return $result->fetch_assoc()['total'];
}

function searchDonors($search, $bloodType = '', $limit = 50)
{
    global $conn;

    $query = "SELECT * FROM donors WHERE status = 'Active'";
    $params = [];
    $types = "";

    if (!empty($search)) {
        $query .= " AND (name LIKE ? OR phone LIKE ? OR city LIKE ? OR neighborhood LIKE ?)";
        $searchParam = "%$search%";
        $params = array_merge($params, [$searchParam, $searchParam, $searchParam, $searchParam]);
        $types .= "ssss";
    }

    if (!empty($bloodType)) {
        $query .= " AND blood_type = ?";
        $params[] = $bloodType;
        $types .= "s";
    }

    $query .= " ORDER BY name LIMIT ?";
    $params[] = $limit;
    $types .= "i";

    $stmt = $conn->prepare($query);
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    return $stmt->get_result();
}

/**
 * Emergency Request Functions
 */

function createEmergencyRequest($data)
{
    global $conn;

    $stmt = $conn->prepare("
        INSERT INTO emergency_requests 
        (requester_name, requester_phone, patient_name, blood_type, units_needed, hospital, urgency, notes) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ");

    $stmt->bind_param(
        "ssssssss",
        $data['requester_name'],
        $data['requester_phone'],
        $data['patient_name'],
        $data['blood_type'],
        $data['units_needed'],
        $data['hospital'],
        $data['urgency'],
        $data['notes']
    );

    return $stmt->execute();
}

function getEmergencyRequests($status = '')
{
    global $conn;

    $query = "SELECT * FROM emergency_requests";
    if (!empty($status)) {
        $query .= " WHERE status = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("s", $status);
    } else {
        $stmt = $conn->prepare($query);
    }

    $stmt->execute();
    return $stmt->get_result();
}

function getEmergencyRequestsWithAvailability()
{
    global $conn;
    // Direct query instead of view
    $query = "
        SELECT 
            er.*,
            COUNT(d.id) as available_donors
        FROM emergency_requests er
        LEFT JOIN donors d ON d.blood_type = er.blood_type AND d.status = 'Active'
        WHERE er.status IN ('Pending', 'In Progress')
        GROUP BY er.id
    ";
    return $conn->query($query);
}

/**
 * Utility Functions
 */

function formatPhone($phone)
{
    // Format phone number for display
    $phone = preg_replace('/[^0-9+]/', '', $phone);

    if (strpos($phone, '+252') === 0) {
        return $phone;
    } elseif (strpos($phone, '252') === 0) {
        return '+' . $phone;
    } else {
        return '+252 ' . $phone;
    }
}

function getBloodTypeColor($bloodType)
{
    $colors = [
        'A+' => 'bg-red-500',
        'A-' => 'bg-red-600',
        'B+' => 'bg-blue-500',
        'B-' => 'bg-blue-600',
        'AB+' => 'bg-purple-500',
        'AB-' => 'bg-purple-600',
        'O+' => 'bg-green-500',
        'O-' => 'bg-green-600'
    ];

    return $colors[$bloodType] ?? 'bg-gray-500';
}

function getUrgencyColor($urgency)
{
    $colors = [
        'Low' => 'bg-green-500',
        'Medium' => 'bg-yellow-500',
        'High' => 'bg-orange-500',
        'Critical' => 'bg-red-500'
    ];

    return $colors[$urgency] ?? 'bg-gray-500';
}

function formatDate($date)
{
    return date('M j, Y', strtotime($date));
}

function formatDateTime($datetime)
{
    return date('M j, Y g:i A', strtotime($datetime));
}

function timeAgo($datetime)
{
    $time = time() - strtotime($datetime);

    if ($time < 60) {
        return 'Just now';
    } elseif ($time < 3600) {
        $minutes = floor($time / 60);
        return $minutes . ' minute' . ($minutes > 1 ? 's' : '') . ' ago';
    } elseif ($time < 86400) {
        $hours = floor($time / 3600);
        return $hours . ' hour' . ($hours > 1 ? 's' : '') . ' ago';
    } else {
        $days = floor($time / 86400);
        return $days . ' day' . ($days > 1 ? 's' : '') . ' ago';
    }
}

/**
 * Notification Functions
 */

function sendNotification($type, $data)
{
    // Placeholder for future notification system
    // This could integrate with SMS, email, or push notifications

    switch ($type) {
        case 'new_donor':
            // Log new donor registration
            error_log("New donor registered: " . $data['name'] . " (" . $data['blood_type'] . ")");
            break;

        case 'emergency_request':
            // Log emergency request
            error_log("Emergency request: " . $data['blood_type'] . " - " . $data['urgency'] . " urgency");
            break;

        case 'donor_contacted':
            // Log donor contact
            error_log("Donor contacted: " . $data['donor_name'] . " for " . $data['blood_type']);
            break;
    }
}

/**
 * Validation Functions
 */

function validateDonorData($data)
{
    $errors = [];

    if (empty($data['name']) || strlen($data['name']) < 2) {
        $errors[] = 'Name must be at least 2 characters long';
    }

    if (!validatePhone($data['phone'])) {
        $errors[] = 'Please enter a valid phone number';
    }

    if (empty($data['city'])) {
        $errors[] = 'City is required';
    }

    if (empty($data['neighborhood'])) {
        $errors[] = 'Neighborhood is required';
    }

    if (!validateBloodType($data['blood_type'])) {
        $errors[] = 'Please select a valid blood type';
    }

    if (!empty($data['age']) && !validateAge($data['age'])) {
        $errors[] = 'Age must be between 16 and 80 years';
    }

    return $errors;
}

function validateEmergencyRequest($data)
{
    $errors = [];

    if (empty($data['requester_name'])) {
        $errors[] = 'Requester name is required';
    }

    if (!validatePhone($data['requester_phone'])) {
        $errors[] = 'Please enter a valid phone number';
    }

    if (empty($data['patient_name'])) {
        $errors[] = 'Patient name is required';
    }

    if (!validateBloodType($data['blood_type'])) {
        $errors[] = 'Please select a valid blood type';
    }

    if (empty($data['hospital'])) {
        $errors[] = 'Hospital name is required';
    }

    if (!in_array($data['urgency'], ['Low', 'Medium', 'High', 'Critical'])) {
        $errors[] = 'Please select a valid urgency level';
    }

    return $errors;
}

/**
 * Profile and Settings Functions
 */

function getSystemSetting($key, $default = '')
{
    global $conn;
    $stmt = $conn->prepare("SELECT setting_value FROM system_settings WHERE setting_key = ?");
    $stmt->bind_param("s", $key);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows > 0) {
        return $result->fetch_assoc()['setting_value'];
    }
    return $default;
}

function updateSystemSetting($key, $value)
{
    global $conn;
    $stmt = $conn->prepare("INSERT INTO system_settings (setting_key, setting_value, updated_at) VALUES (?, ?, NOW()) ON DUPLICATE KEY UPDATE setting_value = ?, updated_at = NOW()");
    $stmt->bind_param("sss", $key, $value, $value);
    return $stmt->execute();
}

function getAllSystemSettings()
{
    global $conn;
    $settings = [];
    $stmt = $conn->prepare("SELECT setting_key, setting_value FROM system_settings");
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $settings[$row['setting_key']] = $row['setting_value'];
    }
    return $settings;
}

function getCurrentUser()
{
    global $conn;
    if (!isLoggedIn()) {
        return null;
    }

    $stmt = $conn->prepare("SELECT * FROM admin_users WHERE id = ?");
    $stmt->bind_param("i", $_SESSION['admin_id']);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->fetch_assoc();
}

function updateUserProfile($user_id, $data)
{
    global $conn;
    $stmt = $conn->prepare("UPDATE admin_users SET full_name = ?, email = ?, phone = ?, updated_at = NOW() WHERE id = ?");
    $stmt->bind_param("sssi", $data['full_name'], $data['email'], $data['phone'], $user_id);
    return $stmt->execute();
}

function changeUserPassword($user_id, $new_password)
{
    global $conn;
    $password_hash = password_hash($new_password, PASSWORD_DEFAULT);
    $stmt = $conn->prepare("UPDATE admin_users SET password_hash = ?, updated_at = NOW() WHERE id = ?");
    $stmt->bind_param("si", $password_hash, $user_id);
    return $stmt->execute();
}

function validatePassword($password)
{
    if (strlen($password) < 6) {
        return 'Password must be at least 6 characters long';
    }
    return null;
}

function isMaintenanceMode()
{
    return getSystemSetting('maintenance_mode', 'false') === 'true';
}

function isDonorRegistrationEnabled()
{
    return getSystemSetting('donor_registration_enabled', 'true') === 'true';
}

function isEmergencyRequestsEnabled()
{
    return getSystemSetting('emergency_requests_enabled', 'true') === 'true';
}

function getSessionTimeout()
{
    return (int) getSystemSetting('session_timeout_minutes', 30);
}

function getMaxDonorsPerPage()
{
    return (int) getSystemSetting('max_donors_per_page', 50);
}

function getSiteName()
{
    return getSystemSetting('site_name', 'BloodSave');
}

function getSiteDescription()
{
    return getSystemSetting('site_description', 'Blood donation platform connecting donors with those in need');
}

function getContactEmail()
{
    return getSystemSetting('contact_email', '');
}

function getContactPhone()
{
    return getSystemSetting('contact_phone', '');
}

function getEmergencyContact()
{
    return getSystemSetting('emergency_contact', '');
}

function getNotificationEmail()
{
    return getSystemSetting('notification_email', '');
}

function getSMTPConfig()
{
    return [
        'host' => getSystemSetting('smtp_host', ''),
        'port' => (int) getSystemSetting('smtp_port', 587),
        'username' => getSystemSetting('smtp_username', ''),
        'password' => getSystemSetting('smtp_password', ''),
        'encryption' => getSystemSetting('smtp_encryption', 'tls')
    ];
}

function sendEmail($to, $subject, $message, $headers = '')
{
    // Include multi-method mailer
    require_once dirname(__DIR__) . '/curl_mailer.php';

    // Try all available email methods
    return sendEmailMultiMethod($to, $subject, $message, true);
}

/**
 * Appointment Functions
 */

function createAppointment($data)
{
    global $conn;

    // Create appointments table if it doesn't exist
    $conn->query("CREATE TABLE IF NOT EXISTS `appointments` (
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
        `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX `idx_appointment_date` (`appointment_date`),
        INDEX `idx_appointment_time` (`appointment_time`),
        INDEX `idx_blood_type` (`blood_type`),
        INDEX `idx_status` (`status`),
        INDEX `idx_donor_phone` (`donor_phone`)
    )");

    $stmt = $conn->prepare("
        INSERT INTO appointments 
        (donor_name, donor_phone, donor_email, blood_type, appointment_date, appointment_time, location, notes) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ");

    return $stmt->bind_param(
        "ssssssss",
        $data['donor_name'],
        $data['donor_phone'],
        $data['donor_email'],
        $data['blood_type'],
        $data['appointment_date'],
        $data['appointment_time'],
        $data['location'],
        $data['notes']
    ) && $stmt->execute();
}

function getUpcomingAppointments($limit = 10)
{
    global $conn;

    $stmt = $conn->prepare("
        SELECT * FROM appointments 
        WHERE appointment_date >= CURDATE() 
        AND status IN ('Scheduled', 'Confirmed') 
        ORDER BY appointment_date ASC, appointment_time ASC 
        LIMIT ?
    ");
    $stmt->bind_param("i", $limit);
    $stmt->execute();
    return $stmt->get_result();
}

function getAppointmentById($id)
{
    global $conn;
    $stmt = $conn->prepare("SELECT * FROM appointments WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}

function updateAppointmentStatus($id, $status)
{
    global $conn;
    $stmt = $conn->prepare("UPDATE appointments SET status = ?, updated_at = NOW() WHERE id = ?");
    $stmt->bind_param("si", $status, $id);
    return $stmt->execute();
}

function getAvailableTimeSlots()
{
    // Return available time slots (this could be enhanced to check actual availability)
    return [
        '09:00' => '9:00 AM',
        '10:00' => '10:00 AM',
        '11:00' => '11:00 AM',
        '12:00' => '12:00 PM',
        '13:00' => '1:00 PM',
        '14:00' => '2:00 PM',
        '15:00' => '3:00 PM',
        '16:00' => '4:00 PM'
    ];
}

function getAppointmentsByDate($date)
{
    global $conn;
    $stmt = $conn->prepare("
        SELECT * FROM appointments 
        WHERE appointment_date = ? 
        ORDER BY appointment_time ASC
    ");
    $stmt->bind_param("s", $date);
    $stmt->execute();
    return $stmt->get_result();
}

function getAppointmentsByStatus($status)
{
    global $conn;
    $stmt = $conn->prepare("
        SELECT * FROM appointments 
        WHERE status = ? 
        ORDER BY appointment_date DESC, appointment_time DESC
    ");
    $stmt->bind_param("s", $status);
    $stmt->execute();
    return $stmt->get_result();
}

function validateAppointmentData($data)
{
    $errors = [];

    if (empty($data['donor_name']) || strlen($data['donor_name']) < 2) {
        $errors[] = 'Donor name must be at least 2 characters long';
    }

    if (!validatePhone($data['donor_phone'])) {
        $errors[] = 'Please enter a valid phone number';
    }

    if (!empty($data['donor_email']) && !filter_var($data['donor_email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address';
    }

    if (!validateBloodType($data['blood_type'])) {
        $errors[] = 'Please select a valid blood type';
    }

    if (empty($data['appointment_date'])) {
        $errors[] = 'Please select an appointment date';
    } else {
        $appointmentDate = strtotime($data['appointment_date']);
        $today = strtotime('today');
        $maxDate = strtotime('+30 days');

        if ($appointmentDate < $today) {
            $errors[] = 'Appointment date cannot be in the past';
        }

        if ($appointmentDate > $maxDate) {
            $errors[] = 'Appointment date cannot be more than 30 days in advance';
        }

        // Check if it's a weekend
        $dayOfWeek = date('w', $appointmentDate);
        if ($dayOfWeek == 0 || $dayOfWeek == 6) {
            $errors[] = 'Appointments are only available on weekdays (Monday-Friday)';
        }
    }

    if (empty($data['appointment_time'])) {
        $errors[] = 'Please select an appointment time';
    }

    if (empty($data['location'])) {
        $errors[] = 'Please select a location';
    }

    return $errors;
}

function getAppointmentStats()
{
    global $conn;

    $stats = [];

    // Total appointments
    $result = $conn->query("SELECT COUNT(*) as total FROM appointments");
    $stats['total'] = $result->fetch_assoc()['total'];

    // Upcoming appointments
    $result = $conn->query("SELECT COUNT(*) as upcoming FROM appointments WHERE appointment_date >= CURDATE() AND status IN ('Scheduled', 'Confirmed')");
    $stats['upcoming'] = $result->fetch_assoc()['upcoming'];

    // Completed appointments
    $result = $conn->query("SELECT COUNT(*) as completed FROM appointments WHERE status = 'Completed'");
    $stats['completed'] = $result->fetch_assoc()['completed'];

    // Today's appointments
    $result = $conn->query("SELECT COUNT(*) as today FROM appointments WHERE appointment_date = CURDATE() AND status IN ('Scheduled', 'Confirmed')");
    $stats['today'] = $result->fetch_assoc()['today'];

    return $stats;
}

function logActivity($action, $details = '')
{
    global $conn;

    // Create activity_log table if it doesn't exist
    $conn->query("CREATE TABLE IF NOT EXISTS `activity_log` (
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
    )");

    $user_id = isLoggedIn() ? $_SESSION['admin_id'] : null;
    $ip_address = $_SERVER['REMOTE_ADDR'] ?? '';
    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';

    $stmt = $conn->prepare("INSERT INTO activity_log (user_id, action, details, ip_address, user_agent) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("issss", $user_id, $action, $details, $ip_address, $user_agent);
    return $stmt->execute();
}

function getActivityLog($limit = 50, $user_id = null)
{
    global $conn;

    $sql = "SELECT al.*, au.username, au.full_name 
            FROM activity_log al 
            LEFT JOIN admin_users au ON al.user_id = au.id 
            ORDER BY al.created_at DESC";

    if ($user_id) {
        $sql = "SELECT al.*, au.username, au.full_name 
                FROM activity_log al 
                LEFT JOIN admin_users au ON al.user_id = au.id 
                WHERE al.user_id = ? 
                ORDER BY al.created_at DESC";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $user_id);
    } else {
        $stmt = $conn->prepare($sql);
    }

    $stmt->execute();
    $result = $stmt->get_result();
    $activities = [];

    while ($row = $result->fetch_assoc()) {
        $activities[] = $row;
    }

    return array_slice($activities, 0, $limit);
}

/**
 * Enhanced Notification System Functions
 */

function createNotificationLog($data)
{
    global $conn;

    // Create notification_log table if it doesn't exist
    $conn->query("CREATE TABLE IF NOT EXISTS `notification_log` (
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
        `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX `idx_type` (`type`),
        INDEX `idx_urgency` (`urgency`),
        INDEX `idx_created_at` (`created_at`)
    )");

    $stmt = $conn->prepare("
        INSERT INTO notification_log 
        (type, message, blood_types, urgency, recipient_count, sms_sent, email_sent, sent_by) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ");

    $sent_by = isLoggedIn() ? $_SESSION['admin_id'] : null;
    $blood_types_str = is_array($data['blood_types']) ? implode(',', $data['blood_types']) : $data['blood_types'];

    $stmt->bind_param(
        "ssssiiis",
        $data['type'],
        $data['message'],
        $blood_types_str,
        $data['urgency'],
        $data['recipient_count'],
        $data['sms_sent'],
        $data['email_sent'],
        $sent_by
    );

    if ($stmt->execute()) {
        return $conn->insert_id;
    }
    return false;
}

function sendBulkNotification($data)
{
    global $conn;

    try {
        // Get target donors
        $query = "SELECT * FROM donors WHERE status = 'Active'";
        $params = [];
        $types = "";

        if (!empty($data['blood_types'])) {
            $placeholders = str_repeat('?,', count($data['blood_types']) - 1) . '?';
            $query .= " AND blood_type IN ($placeholders)";
            $params = $data['blood_types'];
            $types = str_repeat('s', count($data['blood_types']));
        }

        $stmt = $conn->prepare($query);
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        $donors = $stmt->get_result();

        $recipient_count = $donors->num_rows;

        if ($recipient_count === 0) {
            return ['success' => false, 'error' => 'No donors found matching criteria'];
        }

        // Log the notification
        $log_data = [
            'type' => $data['type'],
            'message' => $data['message'],
            'blood_types' => $data['blood_types'],
            'urgency' => $data['urgency'],
            'recipient_count' => $recipient_count,
            'sms_sent' => $data['send_sms'],
            'email_sent' => $data['send_email']
        ];

        $notification_id = createNotificationLog($log_data);

        if (!$notification_id) {
            return ['success' => false, 'error' => 'Failed to log notification'];
        }

        $sent_count = 0;
        $failed_count = 0;

        // Send notifications to each donor
        while ($donor = $donors->fetch_assoc()) {
            $success = false;

            if ($data['send_sms']) {
                $sms_result = sendSMS($donor['phone'], $data['message'], $data['urgency']);
                if ($sms_result)
                    $success = true;
            }

            if ($data['send_email'] && !empty($donor['email'])) {
                $email_result = sendEmail(
                    $donor['email'],
                    getEmailSubject($data['type'], $data['urgency']),
                    formatEmailMessage($data['message'], $donor['name'], $data['type'])
                );
                if ($email_result)
                    $success = true;
            }

            if ($success) {
                $sent_count++;
                // Log individual notification
                logNotificationSent($notification_id, $donor['id'], $data['send_sms'], $data['send_email']);
            } else {
                $failed_count++;
            }
        }

        // Update notification status
        updateNotificationStatus($notification_id, $sent_count > 0 ? 'Sent' : 'Failed');

        return [
            'success' => true,
            'count' => $sent_count,
            'failed' => $failed_count,
            'notification_id' => $notification_id
        ];

    } catch (Exception $e) {
        error_log("Bulk notification error: " . $e->getMessage());
        return ['success' => false, 'error' => 'System error occurred'];
    }
}

function sendSMS($phone, $message, $urgency = 'Normal')
{
    // This is a placeholder for SMS integration
    // You would integrate with SMS providers like Twilio, Africa's Talking, etc.

    // For demo purposes, we'll simulate SMS sending
    $sms_config = getSMSConfig();

    if (empty($sms_config['api_key'])) {
        // Log that SMS would be sent (for testing)
        error_log("SMS would be sent to $phone: $message");
        return true; // Simulate success
    }

    // Example integration with Africa's Talking SMS API
    try {
        $phone = formatPhoneForSMS($phone);

        // Add urgency prefix for critical messages
        if ($urgency === 'Critical') {
            $message = "URGENT: " . $message;
        }

        // Here you would make actual API call to SMS provider
        // For now, we'll return true to simulate success
        error_log("SMS sent to $phone: $message");
        return true;

    } catch (Exception $e) {
        error_log("SMS sending failed: " . $e->getMessage());
        return false;
    }
}

function formatPhoneForSMS($phone)
{
    // Format phone number for SMS API
    $phone = preg_replace('/[^0-9+]/', '', $phone);

    if (strpos($phone, '+252') === 0) {
        return $phone;
    } elseif (strpos($phone, '252') === 0) {
        return '+' . $phone;
    } else {
        return '+252' . $phone;
    }
}

function getEmailSubject($type, $urgency)
{
    $subjects = [
        'emergency_request' => 'Emergency Blood Request - Your Help Needed',
        'appointment_reminder' => 'Blood Donation Appointment Reminder',
        'general_announcement' => 'Important Announcement from BloodSave',
        'donation_drive' => 'Blood Donation Drive - Join Us!',
        'urgent_need' => 'Urgent Blood Need - Please Help'
    ];

    $subject = $subjects[$type] ?? 'BloodSave Notification';

    if ($urgency === 'Critical') {
        $subject = 'URGENT: ' . $subject;
    }

    return $subject;
}

function formatEmailMessage($message, $donor_name, $type)
{
    $html = "
    <html>
    <body style='font-family: Arial, sans-serif; line-height: 1.6; color: #333;'>
        <div style='max-width: 600px; margin: 0 auto; padding: 20px;'>
            <div style='background: #FB8500; color: white; padding: 20px; text-align: center; border-radius: 10px 10px 0 0;'>
                <h1 style='margin: 0;'>BloodSave</h1>
                <p style='margin: 5px 0 0 0; opacity: 0.9;'>Blood Donation Platform</p>
            </div>
            
            <div style='background: #f9f9f9; padding: 20px; border-radius: 0 0 10px 10px;'>
                <p>Dear " . htmlspecialchars($donor_name) . ",</p>
                
                <div style='background: white; padding: 15px; border-left: 4px solid #FB8500; margin: 15px 0;'>
                    " . nl2br(htmlspecialchars($message)) . "
                </div>
                
                <p>Thank you for your commitment to saving lives through blood donation.</p>
                
                <div style='text-align: center; margin: 20px 0;'>
                    <a href='" . APP_URL . "' style='background: #FB8500; color: white; padding: 12px 24px; text-decoration: none; border-radius: 5px; display: inline-block;'>
                        Visit BloodSave
                    </a>
                </div>
                
                <hr style='border: none; border-top: 1px solid #ddd; margin: 20px 0;'>
                
                <p style='font-size: 12px; color: #666; text-align: center;'>
                    BloodSave - Connecting donors with those in need<br>
                    Contact: +252 633009299 | abokor.gg97@gmail.com
                </p>
            </div>
        </div>
    </body>
    </html>";

    return $html;
}

function logNotificationSent($notification_id, $donor_id, $sms_sent, $email_sent)
{
    global $conn;

    // Create notification_recipients table if it doesn't exist
    $conn->query("CREATE TABLE IF NOT EXISTS `notification_recipients` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `notification_id` INT NOT NULL,
        `donor_id` INT NOT NULL,
        `sms_sent` BOOLEAN DEFAULT FALSE,
        `email_sent` BOOLEAN DEFAULT FALSE,
        `sms_status` ENUM('Pending', 'Sent', 'Delivered', 'Failed') DEFAULT 'Pending',
        `email_status` ENUM('Pending', 'Sent', 'Delivered', 'Failed') DEFAULT 'Pending',
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX `idx_notification_id` (`notification_id`),
        INDEX `idx_donor_id` (`donor_id`)
    )");

    $stmt = $conn->prepare("
        INSERT INTO notification_recipients 
        (notification_id, donor_id, sms_sent, email_sent) 
        VALUES (?, ?, ?, ?)
    ");

    $stmt->bind_param("iiii", $notification_id, $donor_id, $sms_sent, $email_sent);
    return $stmt->execute();
}

function updateNotificationStatus($notification_id, $status)
{
    global $conn;
    $stmt = $conn->prepare("UPDATE notification_log SET delivery_status = ?, updated_at = NOW() WHERE id = ?");
    $stmt->bind_param("si", $status, $notification_id);
    return $stmt->execute();
}

function getNotificationHistory($limit = 20)
{
    global $conn;
    $stmt = $conn->prepare("
        SELECT * FROM notification_log 
        ORDER BY created_at DESC 
        LIMIT ?
    ");
    $stmt->bind_param("i", $limit);
    $stmt->execute();
    return $stmt->get_result();
}

function getNotificationStats()
{
    global $conn;

    $stats = [];

    // Total notifications
    $result = $conn->query("SELECT COUNT(*) as total FROM notification_log");
    $stats['total'] = $result ? $result->fetch_assoc()['total'] : 0;

    // Delivered notifications
    $result = $conn->query("SELECT COUNT(*) as delivered FROM notification_log WHERE delivery_status = 'Delivered'");
    $stats['delivered'] = $result ? $result->fetch_assoc()['delivered'] : 0;

    // Today's notifications
    $result = $conn->query("SELECT COUNT(*) as today FROM notification_log WHERE DATE(created_at) = CURDATE()");
    $stats['today'] = $result ? $result->fetch_assoc()['today'] : 0;

    // Failed notifications
    $result = $conn->query("SELECT COUNT(*) as failed FROM notification_log WHERE delivery_status = 'Failed'");
    $stats['failed'] = $result ? $result->fetch_assoc()['failed'] : 0;

    return $stats;
}

function validateNotificationData($data)
{
    $errors = [];

    if (empty($data['type'])) {
        $errors[] = 'Please select a notification type';
    }

    if (empty($data['message']) || strlen($data['message']) < 10) {
        $errors[] = 'Message must be at least 10 characters long';
    }

    if (!in_array($data['urgency'], ['Normal', 'High', 'Critical'])) {
        $errors[] = 'Please select a valid urgency level';
    }

    if (!$data['send_sms'] && !$data['send_email']) {
        $errors[] = 'Please select at least one delivery method';
    }

    if ($data['send_sms'] && strlen($data['message']) > 160) {
        $errors[] = 'SMS messages must be 160 characters or less';
    }

    return $errors;
}

function getSMSConfig()
{
    return [
        'api_key' => getSystemSetting('sms_api_key', ''),
        'api_secret' => getSystemSetting('sms_api_secret', ''),
        'sender_id' => getSystemSetting('sms_sender_id', 'BloodSave'),
        'provider' => getSystemSetting('sms_provider', 'africas_talking')
    ];
}

function sendAppointmentReminder($appointment_id)
{
    global $conn;

    $appointment = getAppointmentById($appointment_id);
    if (!$appointment) {
        return false;
    }

    $message = "Reminder: You have a blood donation appointment scheduled for " .
        date('M j, Y', strtotime($appointment['appointment_date'])) . " at " .
        date('g:i A', strtotime($appointment['appointment_time'])) .
        " at " . $appointment['location'] . ". Thank you for saving lives!";

    $data = [
        'type' => 'appointment_reminder',
        'message' => $message,
        'blood_types' => [],
        'urgency' => 'Normal',
        'recipient_count' => 1,
        'send_sms' => true,
        'send_email' => !empty($appointment['donor_email'])
    ];

    $notification_id = createNotificationLog($data);

    if (!$notification_id) {
        return false;
    }

    $success = false;

    // Send SMS
    if (sendSMS($appointment['donor_phone'], $message)) {
        $success = true;
    }

    // Send Email if available
    if (!empty($appointment['donor_email'])) {
        if (
            sendEmail(
                $appointment['donor_email'],
                'Blood Donation Appointment Reminder',
                formatEmailMessage($message, $appointment['donor_name'], 'appointment_reminder')
            )
        ) {
            $success = true;
        }
    }

    updateNotificationStatus($notification_id, $success ? 'Sent' : 'Failed');

    // Update reminder sent flag
    $stmt = $conn->prepare("UPDATE appointments SET reminder_sent = TRUE WHERE id = ?");
    $stmt->bind_param("i", $appointment_id);
    $stmt->execute();

    return $success;
}

/**
 * Blood Inventory Management Functions
 */

function updateBloodInventory($data)
{
    global $conn;

    // Create blood_inventory table if it doesn't exist
    $conn->query("CREATE TABLE IF NOT EXISTS `blood_inventory` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `blood_type` VARCHAR(5) NOT NULL,
        `units_available` INT DEFAULT 0,
        `location` VARCHAR(200) DEFAULT NULL,
        `expiry_date` DATE DEFAULT NULL,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX `idx_blood_type` (`blood_type`),
        INDEX `idx_expiry_date` (`expiry_date`),
        INDEX `idx_location` (`location`)
    )");

    // Create inventory_transactions table if it doesn't exist
    $conn->query("CREATE TABLE IF NOT EXISTS `inventory_transactions` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `blood_type` VARCHAR(5) NOT NULL,
        `transaction_type` ENUM('received', 'used', 'expired', 'transferred') NOT NULL,
        `units` INT NOT NULL,
        `location` VARCHAR(200) DEFAULT NULL,
        `expiry_date` DATE DEFAULT NULL,
        `notes` TEXT DEFAULT NULL,
        `processed_by` INT DEFAULT NULL,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX `idx_blood_type` (`blood_type`),
        INDEX `idx_transaction_type` (`transaction_type`),
        INDEX `idx_created_at` (`created_at`)
    )");

    $conn->begin_transaction();

    try {
        $processed_by = isLoggedIn() ? $_SESSION['admin_id'] : null;

        // Handle units received
        if ($data['units_received'] > 0) {
            // Add to inventory
            $stmt = $conn->prepare("
                INSERT INTO blood_inventory (blood_type, units_available, location, expiry_date) 
                VALUES (?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE 
                units_available = units_available + VALUES(units_available),
                updated_at = NOW()
            ");
            $stmt->bind_param(
                "siss",
                $data['blood_type'],
                $data['units_received'],
                $data['location'],
                $data['expiry_date']
            );
            $stmt->execute();

            // Log transaction
            $stmt = $conn->prepare("
                INSERT INTO inventory_transactions 
                (blood_type, transaction_type, units, location, expiry_date, notes, processed_by) 
                VALUES (?, 'received', ?, ?, ?, ?, ?)
            ");
            $stmt->bind_param(
                "sisssi",
                $data['blood_type'],
                $data['units_received'],
                $data['location'],
                $data['expiry_date'],
                $data['notes'],
                $processed_by
            );
            $stmt->execute();
        }

        // Handle units used
        if ($data['units_used'] > 0) {
            // Check if enough units available
            $stmt = $conn->prepare("
                SELECT SUM(units_available) as total 
                FROM blood_inventory 
                WHERE blood_type = ? AND units_available > 0 AND expiry_date >= CURDATE()
            ");
            $stmt->bind_param("s", $data['blood_type']);
            $stmt->execute();
            $result = $stmt->get_result()->fetch_assoc();

            if ($result['total'] < $data['units_used']) {
                throw new Exception("Insufficient blood units available. Only {$result['total']} units in stock.");
            }

            // Remove from inventory (FIFO - First In, First Out)
            $remaining_to_use = $data['units_used'];
            $stmt = $conn->prepare("
                SELECT id, units_available 
                FROM blood_inventory 
                WHERE blood_type = ? AND units_available > 0 AND expiry_date >= CURDATE() 
                ORDER BY expiry_date, id FOR UPDATE
            ");
            $stmt->bind_param("s", $data['blood_type']);
            $stmt->execute();
            $inventory_items = $stmt->get_result();

            while (($item = $inventory_items->fetch_assoc()) && $remaining_to_use > 0) {
                $units_to_take = min($remaining_to_use, $item['units_available']);

                $update_stmt = $conn->prepare("
                    UPDATE blood_inventory 
                    SET units_available = units_available - ?, updated_at = NOW() 
                    WHERE id = ?
                ");
                $update_stmt->bind_param("ii", $units_to_take, $item['id']);
                $update_stmt->execute();

                $remaining_to_use -= $units_to_take;
            }
            if ($remaining_to_use > 0) throw new Exception('Insufficient stock');

            // Log transaction
            $stmt = $conn->prepare("
                INSERT INTO inventory_transactions 
                (blood_type, transaction_type, units, location, notes, processed_by) 
                VALUES (?, 'used', ?, ?, ?, ?)
            ");
            $stmt->bind_param(
                "sissi",
                $data['blood_type'],
                $data['units_used'],
                $data['location'],
                $data['notes'],
                $processed_by
            );
            $stmt->execute();
        }

        $conn->commit();
        return true;

    } catch (Exception $e) {
        $conn->rollback();
        error_log("Inventory update error: " . $e->getMessage());
        return false;
    }
}

function getCurrentInventory()
{
    global $conn;

    $stmt = $conn->prepare("
        SELECT 
            blood_type,
            SUM(units_available) as total_units,
            COUNT(CASE WHEN expiry_date <= DATE_ADD(NOW(), INTERVAL 7 DAY) AND units_available > 0 THEN 1 END) as expiring_soon
        FROM blood_inventory 
        WHERE units_available > 0 AND expiry_date >= CURDATE()
        GROUP BY blood_type 
        ORDER BY blood_type
    ");
    $stmt->execute();
    return $stmt->get_result();
}

function getInventoryStats()
{
    global $conn;

    $stats = [];

    // Total units
    $result = $conn->query("SELECT SUM(units_available) as total FROM blood_inventory WHERE units_available > 0 AND expiry_date >= CURDATE()");
    $stats['total_units'] = $result ? $result->fetch_assoc()['total'] : 0;

    // Available units (same as total for now)
    $stats['available_units'] = $stats['total_units'];

    // Low stock types (less than 10 units)
    $result = $conn->query("
        SELECT COUNT(DISTINCT blood_type) as low_stock 
        FROM (
            SELECT blood_type, SUM(units_available) as total 
            FROM blood_inventory 
            WHERE units_available > 0 AND expiry_date >= CURDATE() 
            GROUP BY blood_type 
            HAVING total <= 10
        ) as low_stock_types
    ");
    $stats['low_stock_types'] = $result ? $result->fetch_assoc()['low_stock'] : 0;

    // Expiring units (within 7 days)
    $result = $conn->query("
        SELECT SUM(units_available) as expiring 
        FROM blood_inventory 
        WHERE expiry_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY) 
        AND units_available > 0
    ");
    $stats['expiring_units'] = $result ? $result->fetch_assoc()['expiring'] : 0;

    return $stats;
}

function getPendingBloodRequests()
{
    global $conn;

    $stmt = $conn->prepare("
        SELECT * FROM emergency_requests 
        WHERE status IN ('Pending', 'In Progress') 
        ORDER BY urgency DESC, created_at ASC
    ");
    $stmt->execute();
    return $stmt->get_result();
}

function processBloodRequest($request_id, $units_provided)
{
    global $conn;

    $conn->begin_transaction();

    try {
        // Get request details
        $stmt = $conn->prepare("SELECT * FROM emergency_requests WHERE id = ?");
        $stmt->bind_param("i", $request_id);
        $stmt->execute();
        $request = $stmt->get_result()->fetch_assoc();

        if (!$request) {
            throw new Exception("Request not found");
        }

        // Check inventory availability
        $stmt = $conn->prepare("
            SELECT SUM(units_available) as total 
            FROM blood_inventory 
            WHERE blood_type = ? AND units_available > 0 AND expiry_date >= CURDATE()
        ");
        $stmt->bind_param("s", $request['blood_type']);
        $stmt->execute();
        $inventory = $stmt->get_result()->fetch_assoc();

        if ($inventory['total'] < $units_provided) {
            throw new Exception("Insufficient blood units in inventory");
        }

        // Update inventory (use FIFO)
        $remaining_to_use = $units_provided;
        $stmt = $conn->prepare("
            SELECT id, units_available 
            FROM blood_inventory 
            WHERE blood_type = ? AND units_available > 0 AND expiry_date >= CURDATE() 
            ORDER BY expiry_date, id FOR UPDATE
        ");
        $stmt->bind_param("s", $request['blood_type']);
        $stmt->execute();
        $inventory_items = $stmt->get_result();

        while (($item = $inventory_items->fetch_assoc()) && $remaining_to_use > 0) {
            $units_to_take = min($remaining_to_use, $item['units_available']);

            $update_stmt = $conn->prepare("
                UPDATE blood_inventory 
                SET units_available = units_available - ?, updated_at = NOW() 
                WHERE id = ?
            ");
            $update_stmt->bind_param("ii", $units_to_take, $item['id']);
            $update_stmt->execute();

            $remaining_to_use -= $units_to_take;
        }
        if ($remaining_to_use > 0) throw new Exception('Insufficient stock');

        // Log transaction
        $processed_by = isLoggedIn() ? $_SESSION['admin_id'] : null;
        $stmt = $conn->prepare("
            INSERT INTO inventory_transactions 
            (blood_type, transaction_type, units, location, notes, processed_by) 
            VALUES (?, 'used', ?, ?, ?, ?)
        ");
        $notes = "Emergency request #$request_id - {$request['patient_name']} at {$request['hospital']}";
        $stmt->bind_param(
            "sissi",
            $request['blood_type'],
            $units_provided,
            $request['hospital'],
            $notes,
            $processed_by
        );
        $stmt->execute();

        // Update request status
        $new_status = ($units_provided >= $request['units_needed']) ? 'Completed' : 'In Progress';
        $stmt = $conn->prepare("
            UPDATE emergency_requests 
            SET status = ?, updated_at = NOW() 
            WHERE id = ?
        ");
        $stmt->bind_param("si", $new_status, $request_id);
        $stmt->execute();

        $conn->commit();
        return true;

    } catch (Exception $e) {
        $conn->rollback();
        error_log("Blood request processing error: " . $e->getMessage());
        return false;
    }
}

function getInventoryTransactions($limit = 20)
{
    global $conn;

    $stmt = $conn->prepare("
        SELECT it.*, au.username, au.full_name 
        FROM inventory_transactions it 
        LEFT JOIN admin_users au ON it.processed_by = au.id 
        ORDER BY it.created_at DESC 
        LIMIT ?
    ");
    $stmt->bind_param("i", $limit);
    $stmt->execute();
    return $stmt->get_result();
}

function validateInventoryData($data)
{
    $errors = [];

    if (!validateBloodType($data['blood_type'])) {
        $errors[] = 'Please select a valid blood type';
    }

    $units_received = (int) $data['units_received'];
    $units_used = (int) $data['units_used'];

    if ($units_received < 0 || $units_used < 0) {
        $errors[] = 'Units cannot be negative';
    }

    if ($units_received === 0 && $units_used === 0) {
        $errors[] = 'Please enter either units received or units used';
    }

    if ($units_received > 100 || $units_used > 100) {
        $errors[] = 'Please contact administrator for large quantity updates';
    }

    if (!empty($data['expiry_date'])) {
        $expiry_date = strtotime($data['expiry_date']);
        $today = strtotime('today');
        $max_date = strtotime('+42 days'); // Blood typically expires within 42 days

        if ($expiry_date < $today) {
            $errors[] = 'Expiry date cannot be in the past';
        }

        if ($expiry_date > $max_date) {
            $errors[] = 'Expiry date seems too far in the future (max 42 days)';
        }
    }

    return $errors;
}

function getBloodAvailability($blood_type)
{
    global $conn;

    $stmt = $conn->prepare("
        SELECT SUM(units_available) as total 
        FROM blood_inventory 
        WHERE blood_type = ? AND units_available > 0 AND expiry_date >= CURDATE()
    ");
    $stmt->bind_param("s", $blood_type);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();

    return $result['total'] ?? 0;
}

function getExpiringBlood($days = 7)
{
    global $conn;

    $stmt = $conn->prepare("
        SELECT * FROM blood_inventory 
        WHERE expiry_date <= DATE_ADD(NOW(), INTERVAL ? DAY) 
        AND units_available > 0 
        ORDER BY expiry_date ASC
    ");
    $stmt->bind_param("i", $days);
    $stmt->execute();
    return $stmt->get_result();
}

function markBloodAsExpired($inventory_id)
{
    global $conn;

    $conn->begin_transaction();

    try {
        // Get inventory item details
        $stmt = $conn->prepare("SELECT * FROM blood_inventory WHERE id = ? AND expiry_date < CURDATE() FOR UPDATE");
        $stmt->bind_param("i", $inventory_id);
        $stmt->execute();
        $item = $stmt->get_result()->fetch_assoc();

        if (!$item || $item['units_available'] <= 0) {
            throw new Exception("Inventory item not found or already processed");
        }

        // Log as expired transaction
        $processed_by = isLoggedIn() ? $_SESSION['admin_id'] : null;
        $stmt = $conn->prepare("
            INSERT INTO inventory_transactions 
            (blood_type, transaction_type, units, location, notes, processed_by) 
            VALUES (?, 'expired', ?, ?, 'Expired on expiry date', ?)
        ");
        $stmt->bind_param(
            "sisi",
            $item['blood_type'],
            $item['units_available'],
            $item['location'],
            $processed_by
        );
        $stmt->execute();

        // Remove from inventory
        $stmt = $conn->prepare("
            UPDATE blood_inventory 
            SET units_available = 0, updated_at = NOW() 
            WHERE id = ?
        ");
        $stmt->bind_param("i", $inventory_id);
        $stmt->execute();

        $conn->commit();
        return true;

    } catch (Exception $e) {
        $conn->rollback();
        error_log("Mark expired error: " . $e->getMessage());
        return false;
    }
}

function generateInventoryReport($start_date = null, $end_date = null)
{
    global $conn;

    if (!$start_date)
        $start_date = date('Y-m-01'); // First day of current month
    if (!$end_date)
        $end_date = date('Y-m-d'); // Today

    $report = [];

    // Current inventory levels
    $stmt = $conn->prepare("
        SELECT 
            blood_type,
            SUM(units_available) as current_units,
            COUNT(*) as inventory_entries,
            MIN(expiry_date) as earliest_expiry
        FROM blood_inventory 
        WHERE units_available > 0 AND expiry_date >= CURDATE()
        GROUP BY blood_type
    ");
    $stmt->execute();
    $report['current_inventory'] = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    // Transactions summary
    $stmt = $conn->prepare("
        SELECT 
            blood_type,
            transaction_type,
            SUM(units) as total_units,
            COUNT(*) as transaction_count
        FROM inventory_transactions 
        WHERE DATE(created_at) BETWEEN ? AND ?
        GROUP BY blood_type, transaction_type
        ORDER BY blood_type, transaction_type
    ");
    $stmt->bind_param("ss", $start_date, $end_date);
    $stmt->execute();
    $report['transaction_summary'] = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    // Daily activity
    $stmt = $conn->prepare("
        SELECT 
            DATE(created_at) as date,
            transaction_type,
            SUM(units) as total_units
        FROM inventory_transactions 
        WHERE DATE(created_at) BETWEEN ? AND ?
        GROUP BY DATE(created_at), transaction_type
        ORDER BY date DESC
    ");
    $stmt->bind_param("ss", $start_date, $end_date);
    $stmt->execute();
    $report['daily_activity'] = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    $report['report_period'] = [
        'start_date' => $start_date,
        'end_date' => $end_date
    ];

    return $report;
}

/**
 * Donor Rewards System Functions
 */

function initializeRewardsTables()
{
    global $conn;

    // Create donor_rewards table
    $conn->query("CREATE TABLE IF NOT EXISTS `donor_rewards` (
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
        UNIQUE KEY `unique_donor` (`donor_id`),
        INDEX `idx_total_points` (`total_points`),
        INDEX `idx_level` (`level`)
    )");

    // Create donor_badges table
    $conn->query("CREATE TABLE IF NOT EXISTS `donor_badges` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `donor_id` INT NOT NULL,
        `badge_id` INT NOT NULL,
        `badge_name` VARCHAR(100) NOT NULL,
        `badge_description` TEXT DEFAULT NULL,
        `badge_icon` VARCHAR(50) DEFAULT 'fas fa-medal',
        `badge_color` VARCHAR(20) DEFAULT 'gold',
        `points_awarded` INT DEFAULT 0,
        `earned_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX `idx_donor_id` (`donor_id`),
        INDEX `idx_badge_id` (`badge_id`),
        INDEX `idx_earned_at` (`earned_at`)
    )");

    // Create reward_transactions table
    $conn->query("CREATE TABLE IF NOT EXISTS `reward_transactions` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `donor_id` INT NOT NULL,
        `transaction_type` ENUM('earned', 'redeemed', 'bonus', 'penalty') DEFAULT 'earned',
        `points` INT NOT NULL,
        `description` VARCHAR(255) NOT NULL,
        `reference_type` VARCHAR(50) DEFAULT NULL,
        `reference_id` INT DEFAULT NULL,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX `idx_donor_id` (`donor_id`),
        INDEX `idx_transaction_type` (`transaction_type`),
        INDEX `idx_created_at` (`created_at`)
    )");

    // Create badge_definitions table
    $conn->query("CREATE TABLE IF NOT EXISTS `badge_definitions` (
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
    )");

    // Insert default badge definitions
    $default_badges = [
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

    foreach ($default_badges as $badge) {
        $stmt = $conn->prepare("INSERT IGNORE INTO badge_definitions (name, description, icon, color, requirement_type, requirement_value, points_reward) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("sssssii", $badge[0], $badge[1], $badge[2], $badge[3], $badge[4], $badge[5], $badge[6]);
        $stmt->execute();
    }
}

function getDonorByPhone($phone)
{
    global $conn;
    $phone = formatPhone($phone);
    $stmt = $conn->prepare("SELECT * FROM donors WHERE phone = ?");
    $stmt->bind_param("s", $phone);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}

function getDonorRewards($donor_id)
{
    global $conn;

    // Initialize rewards tables if they don't exist
    initializeRewardsTables();

    // Get or create donor rewards record
    $stmt = $conn->prepare("SELECT * FROM donor_rewards WHERE donor_id = ?");
    $stmt->bind_param("i", $donor_id);
    $stmt->execute();
    $rewards = $stmt->get_result()->fetch_assoc();

    if (!$rewards) {
        // Create initial rewards record
        $stmt = $conn->prepare("INSERT INTO donor_rewards (donor_id) VALUES (?)");
        $stmt->bind_param("i", $donor_id);
        $stmt->execute();

        // Get the newly created record
        $stmt = $conn->prepare("SELECT * FROM donor_rewards WHERE donor_id = ?");
        $stmt->bind_param("i", $donor_id);
        $stmt->execute();
        $rewards = $stmt->get_result()->fetch_assoc();
    }

    // Update rewards based on actual data
    updateDonorRewards($donor_id);

    // Get updated rewards
    $stmt = $conn->prepare("SELECT * FROM donor_rewards WHERE donor_id = ?");
    $stmt->bind_param("i", $donor_id);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}

function updateDonorRewards($donor_id)
{
    global $conn;

    // Calculate total donations (from donation_history if exists, or appointments completed)
    $total_donations = 0;

    // Check if donation_history table exists
    $result = $conn->query("SHOW TABLES LIKE 'donation_history'");
    if ($result->num_rows > 0) {
        $stmt = $conn->prepare("SELECT COUNT(*) as count FROM donation_history WHERE donor_id = ?");
        $stmt->bind_param("i", $donor_id);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();
        $total_donations = $result['count'];
    } else {
        // Fallback to completed appointments
        $stmt = $conn->prepare("SELECT COUNT(*) as count FROM appointments WHERE donor_phone = (SELECT phone FROM donors WHERE id = ?) AND status = 'Completed'");
        $stmt->bind_param("i", $donor_id);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();
        $total_donations = $result['count'];
    }

    // Calculate lives saved (assume each donation saves 3 lives)
    $lives_saved = $total_donations * 3;

    // Calculate total points
    $total_points = ($total_donations * 100) + calculateBonusPoints($donor_id);

    // Calculate level
    $level = max(1, floor($total_points / 100));
    $level_name = getLevelName($level);

    // Calculate streak (simplified - based on last donation date)
    $streak_days = calculateStreakDays($donor_id);

    // Update rewards record
    $stmt = $conn->prepare("
        UPDATE donor_rewards 
        SET total_points = ?, level = ?, level_name = ?, total_donations = ?, lives_saved = ?, streak_days = ?, updated_at = NOW() 
        WHERE donor_id = ?
    ");
    $stmt->bind_param("iisisii", $total_points, $level, $level_name, $total_donations, $lives_saved, $streak_days, $donor_id);
    $stmt->execute();

    // Check and award badges
    checkAndAwardBadges($donor_id);
}

function calculateBonusPoints($donor_id)
{
    global $conn;

    $bonus_points = 0;

    // Appointment keeping bonus
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM appointments WHERE donor_phone = (SELECT phone FROM donors WHERE id = ?) AND status = 'Completed'");
    $stmt->bind_param("i", $donor_id);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    $bonus_points += $result['count'] * 25; // 25 points per kept appointment

    // Emergency response bonus (if donor responded to emergency requests)
    // This would need additional tracking, for now we'll skip

    return $bonus_points;
}

function getLevelName($level)
{
    $level_names = [
        1 => 'Bronze Donor',
        2 => 'Silver Donor',
        3 => 'Gold Donor',
        4 => 'Platinum Donor',
        5 => 'Diamond Donor',
        6 => 'Elite Donor',
        7 => 'Master Donor',
        8 => 'Legendary Donor',
        9 => 'Ultimate Hero',
        10 => 'Life Guardian'
    ];

    if ($level >= 10) {
        return 'Life Guardian';
    }

    return $level_names[$level] ?? 'Bronze Donor';
}

function calculateStreakDays($donor_id)
{
    global $conn;

    // Get last donation date
    $stmt = $conn->prepare("
        SELECT MAX(appointment_date) as last_donation 
        FROM appointments 
        WHERE donor_phone = (SELECT phone FROM donors WHERE id = ?) 
        AND status = 'Completed'
    ");
    $stmt->bind_param("i", $donor_id);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();

    if (!$result['last_donation']) {
        return 0;
    }

    $last_donation = strtotime($result['last_donation']);
    $now = time();
    $days_since = floor(($now - $last_donation) / (24 * 60 * 60));

    // If last donation was within 90 days, consider it part of streak
    if ($days_since <= 90) {
        return max(1, 90 - $days_since);
    }

    return 0;
}

function checkAndAwardBadges($donor_id)
{
    global $conn;

    // Get donor rewards
    $rewards = getDonorRewards($donor_id);
    if (!$rewards)
        return;

    // Get all badge definitions
    $stmt = $conn->prepare("SELECT * FROM badge_definitions WHERE is_active = TRUE");
    $stmt->execute();
    $badge_definitions = $stmt->get_result();

    while ($badge_def = $badge_definitions->fetch_assoc()) {
        // Check if donor already has this badge
        $stmt = $conn->prepare("SELECT id FROM donor_badges WHERE donor_id = ? AND badge_id = ?");
        $stmt->bind_param("ii", $donor_id, $badge_def['id']);
        $stmt->execute();

        if ($stmt->get_result()->num_rows > 0) {
            continue; // Already has this badge
        }

        // Check if donor meets requirements
        $meets_requirement = false;

        switch ($badge_def['requirement_type']) {
            case 'donations':
                $meets_requirement = $rewards['total_donations'] >= $badge_def['requirement_value'];
                break;
            case 'lives_saved':
                $meets_requirement = $rewards['lives_saved'] >= $badge_def['requirement_value'];
                break;
            case 'streak_days':
                $meets_requirement = $rewards['streak_days'] >= $badge_def['requirement_value'];
                break;
            case 'points':
                $meets_requirement = $rewards['total_points'] >= $badge_def['requirement_value'];
                break;
        }

        if ($meets_requirement) {
            awardBadge($donor_id, $badge_def);
        }
    }
}

function awardBadge($donor_id, $badge_def)
{
    global $conn;

    // Award the badge
    $stmt = $conn->prepare("
        INSERT INTO donor_badges (donor_id, badge_id, badge_name, badge_description, badge_icon, badge_color, points_awarded) 
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->bind_param(
        "iissssi",
        $donor_id,
        $badge_def['id'],
        $badge_def['name'],
        $badge_def['description'],
        $badge_def['icon'],
        $badge_def['color'],
        $badge_def['points_reward']
    );
    $stmt->execute();

    // Add points to donor's total
    if ($badge_def['points_reward'] > 0) {
        $stmt = $conn->prepare("
            UPDATE donor_rewards 
            SET total_points = total_points + ? 
            WHERE donor_id = ?
        ");
        $stmt->bind_param("ii", $badge_def['points_reward'], $donor_id);
        $stmt->execute();

        // Log the reward transaction
        $stmt = $conn->prepare("
            INSERT INTO reward_transactions (donor_id, transaction_type, points, description, reference_type, reference_id) 
            VALUES (?, 'earned', ?, ?, 'badge', ?)
        ");
        $description = "Badge earned: " . $badge_def['name'];
        $stmt->bind_param("iisi", $donor_id, $badge_def['points_reward'], $description, $badge_def['id']);
        $stmt->execute();
    }
}

function getDonorBadges($donor_id)
{
    global $conn;

    $stmt = $conn->prepare("
        SELECT * FROM donor_badges 
        WHERE donor_id = ? 
        ORDER BY earned_at DESC
    ");
    $stmt->bind_param("i", $donor_id);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

function getRewardsLeaderboard($limit = 10)
{
    global $conn;

    $stmt = $conn->prepare("
        SELECT dr.*, d.name, d.blood_type 
        FROM donor_rewards dr 
        JOIN donors d ON dr.donor_id = d.id 
        WHERE d.status = 'Active' 
        ORDER BY dr.total_points DESC, dr.total_donations DESC 
        LIMIT ?
    ");
    $stmt->bind_param("i", $limit);
    $stmt->execute();
    return $stmt->get_result();
}

function getRecentAchievements($limit = 5)
{
    global $conn;

    $stmt = $conn->prepare("
        SELECT db.*, d.name as donor_name 
        FROM donor_badges db 
        JOIN donors d ON db.donor_id = d.id 
        ORDER BY db.earned_at DESC 
        LIMIT ?
    ");
    $stmt->bind_param("i", $limit);
    $stmt->execute();
    return $stmt->get_result();
}

function getDonorRecentActivity($donor_id, $limit = 10)
{
    global $conn;

    $stmt = $conn->prepare("
        SELECT 
            'donation' as type,
            'Blood Donation Completed' as description,
            100 as points,
            appointment_date as created_at
        FROM appointments 
        WHERE donor_phone = (SELECT phone FROM donors WHERE id = ?) 
        AND status = 'Completed'
        
        UNION ALL
        
        SELECT 
            'badge' as type,
            CONCAT('Badge Earned: ', badge_name) as description,
            points_awarded as points,
            earned_at as created_at
        FROM donor_badges 
        WHERE donor_id = ?
        
        ORDER BY created_at DESC 
        LIMIT ?
    ");
    $stmt->bind_param("iii", $donor_id, $donor_id, $limit);
    $stmt->execute();
    return $stmt->get_result();
}

function getActivityIcon($type)
{
    $icons = [
        'donation' => 'fas fa-tint',
        'badge' => 'fas fa-medal',
        'appointment' => 'fas fa-calendar-check',
        'referral' => 'fas fa-users',
        'streak' => 'fas fa-fire'
    ];

    return $icons[$type] ?? 'fas fa-star';
}

function awardPoints($donor_id, $points, $description, $reference_type = null, $reference_id = null)
{
    global $conn;

    // Add points to donor's total
    $stmt = $conn->prepare("
        UPDATE donor_rewards 
        SET total_points = total_points + ?, updated_at = NOW() 
        WHERE donor_id = ?
    ");
    $stmt->bind_param("ii", $points, $donor_id);
    $stmt->execute();

    // Log the transaction
    $stmt = $conn->prepare("
        INSERT INTO reward_transactions (donor_id, transaction_type, points, description, reference_type, reference_id) 
        VALUES (?, 'earned', ?, ?, ?, ?)
    ");
    $stmt->bind_param("iissi", $donor_id, $points, $description, $reference_type, $reference_id);
    $stmt->execute();

    // Update donor level and check badges
    updateDonorRewards($donor_id);
}

function getTopDonorsByBloodType($blood_type, $limit = 5)
{
    global $conn;

    $stmt = $conn->prepare("
        SELECT dr.*, d.name, d.blood_type, d.city 
        FROM donor_rewards dr 
        JOIN donors d ON dr.donor_id = d.id 
        WHERE d.blood_type = ? AND d.status = 'Active' 
        ORDER BY dr.total_points DESC 
        LIMIT ?
    ");
    $stmt->bind_param("si", $blood_type, $limit);
    $stmt->execute();
    return $stmt->get_result();
}

function getRewardsStats()
{
    global $conn;

    $stats = [];

    // Total points awarded
    $result = $conn->query("SELECT SUM(total_points) as total FROM donor_rewards");
    $stats['total_points'] = $result ? $result->fetch_assoc()['total'] : 0;

    // Total badges earned
    $result = $conn->query("SELECT COUNT(*) as total FROM donor_badges");
    $stats['total_badges'] = $result ? $result->fetch_assoc()['total'] : 0;

    // Active reward participants
    $result = $conn->query("SELECT COUNT(*) as total FROM donor_rewards WHERE total_points > 0");
    $stats['active_participants'] = $result ? $result->fetch_assoc()['total'] : 0;

    // Average points per donor
    $result = $conn->query("SELECT AVG(total_points) as average FROM donor_rewards WHERE total_points > 0");
    $stats['average_points'] = $result ? round($result->fetch_assoc()['average']) : 0;

    return $stats;
}

/**
 * Password Reset and Email Functions
 */

// sendEmail function is already declared earlier in this file

function generateResetToken()
{
    return bin2hex(random_bytes(32));
}

function createPasswordResetToken($email)
{
    global $conn;

    $token = generateResetToken();
    $expires = date('Y-m-d H:i:s', strtotime('+1 hour')); // Token expires in 1 hour

    // Create password_resets table if it doesn't exist
    $conn->query("CREATE TABLE IF NOT EXISTS `password_resets` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `email` VARCHAR(255) NOT NULL,
        `token` VARCHAR(64) NOT NULL,
        `expires_at` DATETIME NOT NULL,
        `used` BOOLEAN DEFAULT FALSE,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX `idx_token` (`token`),
        INDEX `idx_email` (`email`),
        INDEX `idx_expires` (`expires_at`)
    )");

    // Delete any existing tokens for this email
    $stmt = $conn->prepare("DELETE FROM password_resets WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();

    // Insert new token
    $stmt = $conn->prepare("INSERT INTO password_resets (email, token, expires_at) VALUES (?, ?, ?)");
    $stmt->bind_param("sss", $email, $token, $expires);

    if ($stmt->execute()) {
        return $token;
    }

    return false;
}

function validateResetToken($token)
{
    global $conn;

    $stmt = $conn->prepare("
        SELECT email, expires_at, used 
        FROM password_resets 
        WHERE token = ? AND expires_at > NOW() AND used = FALSE
    ");
    $stmt->bind_param("s", $token);
    $stmt->execute();
    $result = $stmt->get_result();

    return $result->fetch_assoc();
}

function markResetTokenUsed($token)
{
    global $conn;

    $stmt = $conn->prepare("UPDATE password_resets SET used = TRUE WHERE token = ?");
    $stmt->bind_param("s", $token);
    return $stmt->execute();
}

function sendPasswordResetEmail($email, $token)
{
    $reset_link = rtrim(APP_URL, '/') . '/reset_password.php?token=' . rawurlencode($token);

    // Include the curl mailer for the simple template
    require_once dirname(__DIR__) . '/curl_mailer.php';

    $subject = "Password Reset Request";
    $body = createSimplePasswordResetEmail($reset_link);

    return sendEmail($email, $subject, $body, true);
}

function isValidAdminEmail($email)
{
    // For now, we'll check against the configured admin email
    // In a more complex system, you'd have an admin users table
    return strtolower($email) === strtolower(SMTP_USERNAME);
}

function updateAdminPassword($email, $new_password)
{
    global $conn;

    // Hash the new password
    $password_hash = password_hash($new_password, PASSWORD_DEFAULT);

    // Create admin_users table if it doesn't exist
    $conn->query("CREATE TABLE IF NOT EXISTS `admin_users` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `username` VARCHAR(50) NOT NULL UNIQUE,
        `email` VARCHAR(255) NOT NULL UNIQUE,
        `password_hash` VARCHAR(255) NOT NULL,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )");

    // Check if admin user exists
    $stmt = $conn->prepare("SELECT id FROM admin_users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        // Update existing admin
        $stmt = $conn->prepare("UPDATE admin_users SET password_hash = ? WHERE email = ?");
        $stmt->bind_param("ss", $password_hash, $email);
        return $stmt->execute();
    } else {
        // Insert new admin (first time setup)
        $username = ADMIN_USERNAME;
        $stmt = $conn->prepare("INSERT INTO admin_users (username, email, password_hash) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", $username, $email, $password_hash);
        return $stmt->execute();
    }
}

function loginUserWithEmail($email, $password)
{
    global $conn;

    // First check if admin_users table exists and has the user
    $result = $conn->query("SHOW TABLES LIKE 'admin_users'");
    if ($result && $result->num_rows > 0) {
        $stmt = $conn->prepare("SELECT username, password_hash FROM admin_users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $admin = $result->fetch_assoc();
            if (password_verify($password, $admin['password_hash'])) {
                $_SESSION['admin_logged_in'] = true;
                $_SESSION['admin_name'] = $admin['username'];
                $_SESSION['admin_email'] = $email;
                $_SESSION['login_time'] = time();
                return true;
            }
        }
    }

    // Fallback to original login method
    return loginUser($email, $password);
}

function validatePasswordStrength($password)
{
    $errors = [];

    if (strlen($password) < 8) {
        $errors[] = "Password must be at least 8 characters long";
    }

    if (!preg_match('/[A-Z]/', $password)) {
        $errors[] = "Password must contain at least one uppercase letter";
    }

    if (!preg_match('/[a-z]/', $password)) {
        $errors[] = "Password must contain at least one lowercase letter";
    }

    if (!preg_match('/[0-9]/', $password)) {
        $errors[] = "Password must contain at least one number";
    }

    if (!preg_match('/[^A-Za-z0-9]/', $password)) {
        $errors[] = "Password must contain at least one special character";
    }

    return $errors;
}

function logPasswordResetAttempt($email, $ip_address, $success = false)
{
    global $conn;

    $conn->query("CREATE TABLE IF NOT EXISTS `password_reset_log` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `email` VARCHAR(255) NOT NULL,
        `ip_address` VARCHAR(45) NOT NULL,
        `success` BOOLEAN DEFAULT FALSE,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX `idx_email` (`email`),
        INDEX `idx_ip` (`ip_address`),
        INDEX `idx_created_at` (`created_at`)
    )");

    $stmt = $conn->prepare("INSERT INTO password_reset_log (email, ip_address, success) VALUES (?, ?, ?)");
    $stmt->bind_param("ssi", $email, $ip_address, $success);
    $stmt->execute();
}

function getClientIP()
{
    $ip_keys = ['HTTP_CLIENT_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR'];

    foreach ($ip_keys as $key) {
        if (array_key_exists($key, $_SERVER) === true) {
            foreach (explode(',', $_SERVER[$key]) as $ip) {
                $ip = trim($ip);
                if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false) {
                    return $ip;
                }
            }
        }
    }

    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

function checkResetRateLimit($email, $ip_address)
{
    global $conn;

    // Check if password_reset_log table exists
    $result = $conn->query("SHOW TABLES LIKE 'password_reset_log'");
    if (!$result || $result->num_rows === 0) {
        return true; // Allow if table doesn't exist yet
    }

    // Check email attempts (max 3 per hour)
    $stmt = $conn->prepare("
        SELECT COUNT(*) as count 
        FROM password_reset_log 
        WHERE email = ? AND created_at > DATE_SUB(NOW(), INTERVAL 1 HOUR)
    ");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();

    if ($result['count'] >= 3) {
        return false;
    }

    // Check IP attempts (max 5 per hour)
    $stmt = $conn->prepare("
        SELECT COUNT(*) as count 
        FROM password_reset_log 
        WHERE ip_address = ? AND created_at > DATE_SUB(NOW(), INTERVAL 1 HOUR)
    ");
    $stmt->bind_param("s", $ip_address);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();

    return $result['count'] < 5;
}

/**
 * Advanced Search Functions
 */

function advancedDonorSearch($params)
{
    global $conn;

    // Extract parameters
    $query = $params['query'] ?? '';
    $blood_type = $params['blood_type'] ?? '';
    $city = $params['city'] ?? '';
    $neighborhood = $params['neighborhood'] ?? '';
    $gender = $params['gender'] ?? '';
    $age_min = (int) ($params['age_min'] ?? 0);
    $age_max = (int) ($params['age_max'] ?? 100);
    $availability = $params['availability'] ?? '';
    $sort_by = $params['sort_by'] ?? 'name';
    $radius = (float) ($params['radius'] ?? 10);
    $user_lat = (float) ($params['user_lat'] ?? 0);
    $user_lng = (float) ($params['user_lng'] ?? 0);
    $limit = (int) ($params['limit'] ?? 20);
    $offset = (int) ($params['offset'] ?? 0);

    // Build base query
    $select_fields = "d.*, 
        CASE 
            WHEN d.status = 'Active' THEN 1
            WHEN d.status = 'Temporarily Unavailable' THEN 2
            ELSE 3
        END as status_priority";

    // Add distance calculation if coordinates provided
    if ($user_lat && $user_lng) {
        $select_fields .= ", 
            (6371 * acos(cos(radians($user_lat)) * cos(radians(COALESCE(d.latitude, 0))) * 
            cos(radians(COALESCE(d.longitude, 0)) - radians($user_lng)) + 
            sin(radians($user_lat)) * sin(radians(COALESCE(d.latitude, 0))))) AS distance";
    }

    $sql = "SELECT $select_fields FROM donors d WHERE d.status != 'Inactive'";
    $count_sql = "SELECT COUNT(*) as total FROM donors d WHERE d.status != 'Inactive'";

    $where_conditions = [];
    $params_array = [];
    $types = "";

    // Text search
    if (!empty($query)) {
        $where_conditions[] = "(d.name LIKE ? OR d.phone LIKE ? OR d.city LIKE ? OR d.neighborhood LIKE ?)";
        $search_term = "%$query%";
        $params_array = array_merge($params_array, [$search_term, $search_term, $search_term, $search_term]);
        $types .= "ssss";
    }

    // Blood type filter
    if (!empty($blood_type)) {
        $where_conditions[] = "d.blood_type = ?";
        $params_array[] = $blood_type;
        $types .= "s";
    }

    // Location filters
    if (!empty($city)) {
        $where_conditions[] = "d.city = ?";
        $params_array[] = $city;
        $types .= "s";
    }

    if (!empty($neighborhood)) {
        $where_conditions[] = "d.neighborhood = ?";
        $params_array[] = $neighborhood;
        $types .= "s";
    }

    // Gender filter
    if (!empty($gender)) {
        $where_conditions[] = "d.gender = ?";
        $params_array[] = $gender;
        $types .= "s";
    }

    // Age filters
    if ($age_min > 0) {
        $where_conditions[] = "d.age >= ?";
        $params_array[] = $age_min;
        $types .= "i";
    }

    if ($age_max < 100) {
        $where_conditions[] = "d.age <= ?";
        $params_array[] = $age_max;
        $types .= "i";
    }

    // Availability filters
    if (!empty($availability)) {
        switch ($availability) {
            case 'Active':
                $where_conditions[] = "d.status = 'Active'";
                break;
            case 'recent_donors':
                // Donors who donated in last 30 days (would need donation history table)
                $where_conditions[] = "d.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
                break;
            case 'frequent_donors':
                // This would need a donation count - for now, use registration date as proxy
                $where_conditions[] = "d.created_at <= DATE_SUB(NOW(), INTERVAL 90 DAY)";
                break;
        }
    }

    // Distance filter (if coordinates provided)
    if ($user_lat && $user_lng && $radius > 0) {
        $where_conditions[] = "(6371 * acos(cos(radians(?)) * cos(radians(COALESCE(d.latitude, 0))) * 
            cos(radians(COALESCE(d.longitude, 0)) - radians(?)) + 
            sin(radians(?)) * sin(radians(COALESCE(d.latitude, 0))))) <= ?";
        $params_array = array_merge($params_array, [$user_lat, $user_lng, $user_lat, $radius]);
        $types .= "dddd";
    }

    // Add WHERE conditions
    if (!empty($where_conditions)) {
        $where_clause = " AND " . implode(" AND ", $where_conditions);
        $sql .= $where_clause;
        $count_sql .= $where_clause;
    }

    // Get total count
    $count_stmt = $conn->prepare($count_sql);
    if (!empty($params_array)) {
        $count_stmt->bind_param($types, ...$params_array);
    }
    $count_stmt->execute();
    $total_count = $count_stmt->get_result()->fetch_assoc()['total'];

    // Add sorting
    $order_by = " ORDER BY ";
    switch ($sort_by) {
        case 'distance':
            if ($user_lat && $user_lng) {
                $order_by .= "distance ASC, d.name ASC";
            } else {
                $order_by .= "d.name ASC";
            }
            break;
        case 'blood_type':
            $order_by .= "d.blood_type ASC, d.name ASC";
            break;
        case 'age':
            $order_by .= "d.age ASC, d.name ASC";
            break;
        case 'recent':
            $order_by .= "d.created_at DESC, d.name ASC";
            break;
        default: // name
            $order_by .= "status_priority ASC, d.name ASC";
    }

    $sql .= $order_by;

    // Add pagination
    $sql .= " LIMIT ? OFFSET ?";
    $params_array[] = $limit;
    $params_array[] = $offset;
    $types .= "ii";

    // Execute main query
    $stmt = $conn->prepare($sql);
    if (!empty($params_array)) {
        $stmt->bind_param($types, ...$params_array);
    }
    $stmt->execute();
    $result = $stmt->get_result();

    return [
        'donors' => $result,
        'total' => $total_count
    ];
}

function getUniqueCities()
{
    global $conn;

    $stmt = $conn->prepare("SELECT DISTINCT city FROM donors WHERE status = 'Active' AND city IS NOT NULL AND city != '' ORDER BY city ASC");
    $stmt->execute();
    $result = $stmt->get_result();

    $cities = [];
    while ($row = $result->fetch_assoc()) {
        $cities[] = $row['city'];
    }

    return $cities;
}

function getUniqueNeighborhoods($city = '')
{
    global $conn;

    if (!empty($city)) {
        $stmt = $conn->prepare("SELECT DISTINCT neighborhood FROM donors WHERE city = ? AND status = 'Active' AND neighborhood IS NOT NULL AND neighborhood != '' ORDER BY neighborhood ASC");
        $stmt->bind_param("s", $city);
    } else {
        $stmt = $conn->prepare("SELECT DISTINCT neighborhood FROM donors WHERE status = 'Active' AND neighborhood IS NOT NULL AND neighborhood != '' ORDER BY neighborhood ASC");
    }

    $stmt->execute();
    $result = $stmt->get_result();

    $neighborhoods = [];
    while ($row = $result->fetch_assoc()) {
        $neighborhoods[] = $row['neighborhood'];
    }

    return $neighborhoods;
}

function updateDonorCoordinates($donor_id, $latitude, $longitude)
{
    global $conn;

    // Add latitude and longitude columns if they don't exist
    $conn->query("ALTER TABLE donors ADD COLUMN IF NOT EXISTS latitude DECIMAL(10, 8) DEFAULT NULL");
    $conn->query("ALTER TABLE donors ADD COLUMN IF NOT EXISTS longitude DECIMAL(11, 8) DEFAULT NULL");

    $stmt = $conn->prepare("UPDATE donors SET latitude = ?, longitude = ? WHERE id = ?");
    $stmt->bind_param("ddi", $latitude, $longitude, $donor_id);
    return $stmt->execute();
}

function geocodeDonorAddresses()
{
    global $conn;

    // Add coordinate columns if they don't exist
    $conn->query("ALTER TABLE donors ADD COLUMN IF NOT EXISTS latitude DECIMAL(10, 8) DEFAULT NULL");
    $conn->query("ALTER TABLE donors ADD COLUMN IF NOT EXISTS longitude DECIMAL(11, 8) DEFAULT NULL");

    // Get donors without coordinates
    $stmt = $conn->prepare("SELECT id, city, neighborhood FROM donors WHERE (latitude IS NULL OR longitude IS NULL) AND status = 'Active' LIMIT 10");
    $stmt->execute();
    $result = $stmt->get_result();

    $geocoded_count = 0;

    while ($donor = $result->fetch_assoc()) {
        $address = trim($donor['neighborhood'] . ', ' . $donor['city'] . ', Somalia');

        // Simple geocoding using Nominatim (OpenStreetMap)
        $coordinates = geocodeAddress($address);

        if ($coordinates) {
            updateDonorCoordinates($donor['id'], $coordinates['lat'], $coordinates['lng']);
            $geocoded_count++;

            // Rate limiting to be respectful to the API
            sleep(1);
        }
    }

    return $geocoded_count;
}

function geocodeAddress($address)
{
    $encoded_address = urlencode($address);
    $url = "https://nominatim.openstreetmap.org/search?q={$encoded_address}&format=json&limit=1";

    // Set user agent as required by Nominatim
    $context = stream_context_create([
        'http' => [
            'header' => 'User-Agent: BloodSave/1.0 (abokor.gg97@gmail.com)'
        ]
    ]);

    $response = @file_get_contents($url, false, $context);

    if ($response) {
        $data = json_decode($response, true);

        if (!empty($data) && isset($data[0]['lat'], $data[0]['lon'])) {
            return [
                'lat' => (float) $data[0]['lat'],
                'lng' => (float) $data[0]['lon']
            ];
        }
    }

    return null;
}

function getSearchSuggestions($query, $limit = 5)
{
    global $conn;

    if (strlen($query) < 2) {
        return [];
    }

    $suggestions = [];

    // Get name suggestions
    $stmt = $conn->prepare("
        SELECT DISTINCT name as suggestion, 'donor' as type 
        FROM donors 
        WHERE name LIKE ? AND status = 'Active' 
        ORDER BY name ASC 
        LIMIT ?
    ");
    $search_term = "$query%";
    $stmt->bind_param("si", $search_term, $limit);
    $stmt->execute();
    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $suggestions[] = $row;
    }

    // Get city suggestions
    $stmt = $conn->prepare("
        SELECT DISTINCT city as suggestion, 'city' as type 
        FROM donors 
        WHERE city LIKE ? AND status = 'Active' 
        ORDER BY city ASC 
        LIMIT ?
    ");
    $stmt->bind_param("si", $search_term, $limit);
    $stmt->execute();
    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $suggestions[] = $row;
    }

    return array_slice($suggestions, 0, $limit);
}

function getBloodTypeCompatibility($blood_type)
{
    $compatibility = [
        'A+' => ['A+', 'A-', 'O+', 'O-'],
        'A-' => ['A-', 'O-'],
        'B+' => ['B+', 'B-', 'O+', 'O-'],
        'B-' => ['B-', 'O-'],
        'AB+' => ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'], // Universal receiver
        'AB-' => ['A-', 'B-', 'AB-', 'O-'],
        'O+' => ['O+', 'O-'],
        'O-' => ['O-'] // Universal donor
    ];

    return $compatibility[$blood_type] ?? [];
}

function searchDonorsByCompatibility($blood_type, $additional_filters = [])
{
    $compatible_types = getBloodTypeCompatibility($blood_type);

    if (empty($compatible_types)) {
        return advancedDonorSearch($additional_filters);
    }

    // Add blood type compatibility to filters
    $filters = array_merge($additional_filters, [
        'blood_types' => $compatible_types
    ]);

    return advancedDonorSearch($filters);
}

?>
