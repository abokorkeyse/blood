<?php
/**
 * BloodSave API Helper Functions
 * Supporting functions for the mobile API
 */

/**
 * Send standardized API response
 */
function sendApiResponse($data, $status_code = 200) {
    http_response_code($status_code);
    
    $response = [
        'success' => $status_code < 400,
        'timestamp' => date('c'),
        'data' => $data
    ];
    
    if ($status_code >= 400) {
        $response['error'] = true;
    }
    
    echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    exit();
}

/**
 * Validate API key
 */
function validateApiKey($api_key) {
    if (empty($api_key)) {
        return false;
    }
    
    // For now, use a simple API key validation
    // In production, you should store API keys in database with proper hashing
    $valid_keys = [
        'bloodsave_admin_2024',
        'mobile_app_key_2024',
        getSystemSetting('api_key', 'default_api_key')
    ];
    
    return in_array($api_key, $valid_keys);
}

/**
 * Generate API token for authentication
 */
function generateApiToken($username) {
    $payload = [
        'username' => $username,
        'issued_at' => time(),
        'expires_at' => time() + 3600 // 1 hour
    ];
    
    return base64_encode(json_encode($payload));
}

/**
 * Validate API token
 */
function validateApiToken($token) {
    if (empty($token)) {
        return false;
    }
    
    $payload = json_decode(base64_decode($token), true);
    
    if (!$payload || !isset($payload['expires_at'])) {
        return false;
    }
    
    return $payload['expires_at'] > time();
}

/**
 * Enhanced donor search for API
 */
function searchDonorsApi($blood_type = '', $city = '', $status = 'Active', $limit = 50, $offset = 0) {
    global $conn;
    
    $query = "SELECT id, name, phone, city, neighborhood, blood_type, age, gender, status, created_at FROM donors WHERE status = ?";
    $params = [$status];
    $types = "s";
    
    if (!empty($blood_type)) {
        $query .= " AND blood_type = ?";
        $params[] = $blood_type;
        $types .= "s";
    }
    
    if (!empty($city)) {
        $query .= " AND city LIKE ?";
        $params[] = "%$city%";
        $types .= "s";
    }
    
    $query .= " ORDER BY created_at DESC LIMIT ? OFFSET ?";
    $params[] = $limit;
    $params[] = $offset;
    $types .= "ii";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

/**
 * Register donor via API
 */
function registerDonorApi($data) {
    global $conn;
    
    // Format phone number
    $data['phone'] = formatPhone($data['phone']);

    if (empty($data['emergency_contact'])) {
        $data['emergency_contact'] = null;
    }
    if (empty($data['emergency_contact_name'])) {
        $data['emergency_contact_name'] = null;
    }
    if (empty($data['notes'])) {
        $data['notes'] = null;
    }
    if (empty($data['last_donation_date'])) {
        $data['last_donation_date'] = null;
    }

    $existing_columns = [];
    $columns_result = $conn->query("SHOW COLUMNS FROM donors");
    if ($columns_result) {
        while ($column = $columns_result->fetch_assoc()) {
            $existing_columns[] = $column['Field'];
        }
    }

    $candidate_values = [
        'name' => $data['name'],
        'phone' => $data['phone'],
        'city' => $data['city'],
        'neighborhood' => $data['neighborhood'],
        'blood_type' => $data['blood_type'],
        'age' => $data['age'],
        'gender' => $data['gender'],
        'emergency_contact' => $data['emergency_contact'],
        'emergency_contact_name' => $data['emergency_contact_name'],
        'notes' => $data['notes'],
        'last_donation_date' => $data['last_donation_date'],
        'status' => 'Active'
    ];

    $columns = [];
    $values = [];
    foreach ($candidate_values as $column => $value) {
        if (in_array($column, $existing_columns, true)) {
            $columns[] = $column;
            $values[] = $value;
        }
    }

    if (empty($columns)) {
        return false;
    }

    $placeholders = implode(', ', array_fill(0, count($columns), '?'));
    $column_list = implode(', ', $columns);
    $stmt = $conn->prepare("INSERT INTO donors ($column_list) VALUES ($placeholders)");
    if (!$stmt) {
        return false;
    }

    $types = str_repeat('s', count($values));
    $stmt->bind_param($types, ...$values);

    if ($stmt->execute()) {
        $donor_id = $conn->insert_id;
        
        // Send notification about new donor
        try {
            sendNotification('new_donor', [
                'name' => $data['name'],
                'blood_type' => $data['blood_type'],
                'city' => $data['city']
            ]);
        } catch (Throwable $e) {
            error_log('Donor registration notification failed: ' . $e->getMessage());
        }
        
        return $donor_id;
    }
    
    return false;
}

/**
 * Update donor via API
 */
function updateDonorApi($donor_id, $data) {
    global $conn;
    
    $allowed_fields = ['name', 'city', 'neighborhood', 'age', 'gender', 'emergency_contact', 'emergency_contact_name', 'status'];
    $update_fields = [];
    $params = [];
    $types = "";
    
    foreach ($data as $field => $value) {
        if (in_array($field, $allowed_fields)) {
            $update_fields[] = "$field = ?";
            $params[] = $value;
            $types .= "s";
        }
    }
    
    if (empty($update_fields)) {
        return false;
    }
    
    $params[] = $donor_id;
    $types .= "i";
    
    $query = "UPDATE donors SET " . implode(', ', $update_fields) . ", updated_at = NOW() WHERE id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param($types, ...$params);
    
    return $stmt->execute();
}

/**
 * Get donor appointments
 */
function getDonorAppointments($donor_id) {
    global $conn;
    
    // First try to find by donor ID if it exists in appointments table
    $stmt = $conn->prepare("
        SELECT * FROM appointments 
        WHERE donor_id = ? OR id IN (
            SELECT a.id FROM appointments a 
            JOIN donors d ON a.donor_phone = d.phone 
            WHERE d.id = ?
        )
        ORDER BY appointment_date DESC, appointment_time DESC
    ");
    $stmt->bind_param("ii", $donor_id, $donor_id);
    $stmt->execute();
    
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

/**
 * Get appointments with filters for API
 */
function getAppointmentsApi($donor_phone = '', $status = '', $date = '', $limit = 20, $offset = 0) {
    global $conn;
    
    $query = "SELECT * FROM appointments WHERE 1=1";
    $params = [];
    $types = "";
    
    if (!empty($donor_phone)) {
        $query .= " AND donor_phone = ?";
        $params[] = $donor_phone;
        $types .= "s";
    }
    
    if (!empty($status)) {
        $query .= " AND status = ?";
        $params[] = $status;
        $types .= "s";
    }
    
    if (!empty($date)) {
        $query .= " AND appointment_date = ?";
        $params[] = $date;
        $types .= "s";
    }
    
    $query .= " ORDER BY appointment_date DESC, appointment_time DESC LIMIT ? OFFSET ?";
    $params[] = $limit;
    $params[] = $offset;
    $types .= "ii";
    
    $stmt = $conn->prepare($query);
    if (!empty($types)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

/**
 * Create appointment via API
 */
function createAppointmentApi($data) {
    global $conn;
    
    // Format phone number
    $data['donor_phone'] = formatPhone($data['donor_phone']);
    
    $stmt = $conn->prepare("
        INSERT INTO appointments (donor_name, donor_phone, donor_email, blood_type, appointment_date, appointment_time, location, notes, status) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'Scheduled')
    ");
    
    $data += ['donor_email' => null, 'notes' => null];
    $stmt->bind_param("ssssssss",
        $data['donor_name'],
        $data['donor_phone'],
        $data['donor_email'],
        $data['blood_type'],
        $data['appointment_date'],
        $data['appointment_time'],
        $data['location'],
        $data['notes']
    );
    
    if ($stmt->execute()) {
        $appointment_id = $conn->insert_id;
        
        // Send confirmation notification
        sendNotification('appointment_booked', [
            'donor_name' => $data['donor_name'],
            'appointment_date' => $data['appointment_date'],
            'appointment_time' => $data['appointment_time']
        ]);
        
        return $appointment_id;
    }
    
    return false;
}

/**
 * Update appointment via API
 */
function updateAppointmentApi($appointment_id, $data) {
    global $conn;
    
    $allowed_fields = ['appointment_date', 'appointment_time', 'location', 'notes', 'status'];
    $update_fields = [];
    $params = [];
    $types = "";
    
    foreach ($data as $field => $value) {
        if (in_array($field, $allowed_fields)) {
            $update_fields[] = "$field = ?";
            $params[] = $value;
            $types .= "s";
        }
    }
    
    if (empty($update_fields)) {
        return false;
    }
    
    $params[] = $appointment_id;
    $types .= "i";
    
    $query = "UPDATE appointments SET " . implode(', ', $update_fields) . ", updated_at = NOW() WHERE id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param($types, ...$params);
    
    return $stmt->execute();
}

/**
 * Cancel appointment via API
 */
function cancelAppointmentApi($appointment_id, $reason = '') {
    global $conn;
    
    $stmt = $conn->prepare("
        UPDATE appointments 
        SET status = 'Cancelled', notes = CONCAT(COALESCE(notes, ''), '\nCancellation reason: ', ?), updated_at = NOW() 
        WHERE id = ?
    ");
    $stmt->bind_param("si", $reason, $appointment_id);
    
    return $stmt->execute();
}

/**
 * Get emergency request by ID for API
 */
function getEmergencyRequestApi($request_id) {
    global $conn;
    
    $stmt = $conn->prepare("SELECT * FROM emergency_requests WHERE id = ?");
    $stmt->bind_param("i", $request_id);
    $stmt->execute();
    
    return $stmt->get_result()->fetch_assoc();
}

/**
 * Get emergency requests with filters for API
 */
function getEmergencyRequestsApi($status = '', $blood_type = '', $urgency = '', $limit = 20) {
    global $conn;
    
    $query = "SELECT er.*, COUNT(d.id) as available_donors FROM emergency_requests er 
              LEFT JOIN donors d ON d.blood_type = er.blood_type AND d.status = 'Active' 
              WHERE 1=1";
    $params = [];
    $types = "";
    
    if (!empty($status)) {
        $query .= " AND er.status = ?";
        $params[] = $status;
        $types .= "s";
    }
    
    if (!empty($blood_type)) {
        $query .= " AND er.blood_type = ?";
        $params[] = $blood_type;
        $types .= "s";
    }
    
    if (!empty($urgency)) {
        $query .= " AND er.urgency = ?";
        $params[] = $urgency;
        $types .= "s";
    }
    
    $query .= " GROUP BY er.id ORDER BY er.urgency DESC, er.created_at DESC LIMIT ?";
    $params[] = $limit;
    $types .= "i";
    
    $stmt = $conn->prepare($query);
    if (!empty($types)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

/**
 * Create emergency request via API
 */
function createEmergencyRequestApi($data) {
    global $conn;
    
    // Format phone number
    $data['requester_phone'] = formatPhone($data['requester_phone']);
    
    $stmt = $conn->prepare("
        INSERT INTO emergency_requests (requester_name, requester_phone, patient_name, blood_type, units_needed, hospital, urgency, notes, status) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'Pending')
    ");
    
    $data['units_needed'] ??= 1;
    $data['urgency'] ??= 'Medium';
    $data['notes'] ??= null;
    $stmt->bind_param("ssssisss",
        $data['requester_name'],
        $data['requester_phone'],
        $data['patient_name'],
        $data['blood_type'],
        $data['units_needed'],
        $data['hospital'],
        $data['urgency'],
        $data['notes']
    );
    
    if ($stmt->execute()) {
        $request_id = $conn->insert_id;
        
        // Send emergency notification
        sendNotification('emergency_request', [
            'blood_type' => $data['blood_type'],
            'urgency' => $data['urgency'] ?? 'Medium',
            'hospital' => $data['hospital']
        ]);
        
        return $request_id;
    }
    
    return false;
}

/**
 * Update emergency request via API
 */
function updateEmergencyRequestApi($request_id, $data) {
    global $conn;
    
    $allowed_fields = ['status', 'notes', 'urgency'];
    $update_fields = [];
    $params = [];
    $types = "";
    
    foreach ($data as $field => $value) {
        if (in_array($field, $allowed_fields)) {
            $update_fields[] = "$field = ?";
            $params[] = $value;
            $types .= "s";
        }
    }
    
    if (empty($update_fields)) {
        return false;
    }
    
    $params[] = $request_id;
    $types .= "i";
    
    $query = "UPDATE emergency_requests SET " . implode(', ', $update_fields) . ", updated_at = NOW() WHERE id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param($types, ...$params);
    
    return $stmt->execute();
}

/**
 * Get current inventory for API
 */
function getCurrentInventoryApi() {
    global $conn;
    
    $stmt = $conn->prepare("
        SELECT 
            blood_type,
            SUM(units_available) as total_units,
            COUNT(CASE WHEN expiry_date <= DATE_ADD(NOW(), INTERVAL 7 DAY) AND units_available > 0 THEN 1 END) as expiring_soon,
            MIN(expiry_date) as earliest_expiry,
            MAX(updated_at) as last_updated
        FROM blood_inventory 
        WHERE units_available > 0 AND expiry_date >= CURDATE()
        GROUP BY blood_type 
        ORDER BY blood_type
    ");
    $stmt->execute();
    
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

/**
 * Get donors by blood type stats for API
 */
function getDonorsByBloodTypeStats() {
    global $conn;
    
    $stmt = $conn->prepare("
        SELECT 
            blood_type,
            COUNT(*) as total_donors,
            COUNT(CASE WHEN status = 'Active' THEN 1 END) as active_donors
        FROM donors 
        GROUP BY blood_type 
        ORDER BY blood_type
    ");
    $stmt->execute();
    
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

/**
 * Perform search across multiple entities
 */
function performSearch($query, $type, $limit) {
    global $conn;
    
    $results = [];
    
    switch ($type) {
        case 'donors':
            $stmt = $conn->prepare("
                SELECT id, name, phone, city, blood_type, 'donor' as result_type 
                FROM donors 
                WHERE (name LIKE ? OR phone LIKE ? OR city LIKE ?) AND status = 'Active'
                ORDER BY name 
                LIMIT ?
            ");
            $search_param = "%$query%";
            $stmt->bind_param("sssi", $search_param, $search_param, $search_param, $limit);
            break;
            
        case 'appointments':
            $stmt = $conn->prepare("
                SELECT id, donor_name, donor_phone, appointment_date, appointment_time, 'appointment' as result_type 
                FROM appointments 
                WHERE (donor_name LIKE ? OR donor_phone LIKE ? OR location LIKE ?)
                ORDER BY appointment_date DESC 
                LIMIT ?
            ");
            $search_param = "%$query%";
            $stmt->bind_param("sssi", $search_param, $search_param, $search_param, $limit);
            break;
            
        case 'emergency':
            $stmt = $conn->prepare("
                SELECT id, patient_name, requester_name, blood_type, hospital, urgency, 'emergency' as result_type 
                FROM emergency_requests 
                WHERE (patient_name LIKE ? OR requester_name LIKE ? OR hospital LIKE ?)
                ORDER BY created_at DESC 
                LIMIT ?
            ");
            $search_param = "%$query%";
            $stmt->bind_param("sssi", $search_param, $search_param, $search_param, $limit);
            break;
            
        default:
            return [];
    }
    
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

/**
 * Log API request for monitoring
 */
function logApiRequest($endpoint, $method, $ip_address, $user_agent, $api_key_used = false) {
    global $conn;
    
    // Create api_logs table if it doesn't exist
    $conn->query("CREATE TABLE IF NOT EXISTS `api_logs` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `endpoint` VARCHAR(255) NOT NULL,
        `method` VARCHAR(10) NOT NULL,
        `ip_address` VARCHAR(45) DEFAULT NULL,
        `user_agent` TEXT DEFAULT NULL,
        `api_key_used` BOOLEAN DEFAULT FALSE,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX `idx_endpoint` (`endpoint`),
        INDEX `idx_method` (`method`),
        INDEX `idx_created_at` (`created_at`)
    )");
    
    $stmt = $conn->prepare("
        INSERT INTO api_logs (endpoint, method, ip_address, user_agent, api_key_used) 
        VALUES (?, ?, ?, ?, ?)
    ");
    $stmt->bind_param("ssssi", $endpoint, $method, $ip_address, $user_agent, $api_key_used);
    $stmt->execute();
}

/**
 * Get API usage statistics
 */
function getApiUsageStats($days = 7) {
    global $conn;
    
    $stmt = $conn->prepare("
        SELECT 
            DATE(created_at) as date,
            endpoint,
            method,
            COUNT(*) as request_count
        FROM api_logs 
        WHERE created_at >= DATE_SUB(NOW(), INTERVAL ? DAY)
        GROUP BY DATE(created_at), endpoint, method
        ORDER BY date DESC, request_count DESC
    ");
    $stmt->bind_param("i", $days);
    $stmt->execute();
    
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

/**
 * Rate limiting check
 */
function checkRateLimit($ip_address, $endpoint, $limit = 100, $window = 3600) {
    global $conn;
    
    $stmt = $conn->prepare("
        SELECT COUNT(*) as request_count 
        FROM api_logs 
        WHERE ip_address = ? 
        AND endpoint = ? 
        AND created_at >= DATE_SUB(NOW(), INTERVAL ? SECOND)
    ");
    $stmt->bind_param("ssi", $ip_address, $endpoint, $window);
    $stmt->execute();
    
    $result = $stmt->get_result()->fetch_assoc();
    return $result['request_count'] < $limit;
}

/**
 * Sanitize API input
 */
function sanitizeApiInput($data) {
    if (is_array($data)) {
        return array_map('sanitizeApiInput', $data);
    }
    
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

/**
 * Validate required fields
 */
function validateRequiredFields($data, $required_fields) {
    $missing_fields = [];
    
    foreach ($required_fields as $field) {
        if (!isset($data[$field]) || empty($data[$field])) {
            $missing_fields[] = $field;
        }
    }
    
    return $missing_fields;
}

/**
 * Format API date
 */
function formatApiDate($date) {
    return date('c', strtotime($date)); // ISO 8601 format
}

/**
 * Convert database result to API format
 */
function formatForApi($data, $type = 'generic') {
    if (is_array($data) && isset($data[0])) {
        // Array of records
        return array_map(function($item) use ($type) {
            return formatSingleRecordForApi($item, $type);
        }, $data);
    } else {
        // Single record
        return formatSingleRecordForApi($data, $type);
    }
}

/**
 * Format single record for API
 */
function formatSingleRecordForApi($record, $type) {
    if (!$record) return null;
    
    // Convert timestamps to ISO format
    if (isset($record['created_at'])) {
        $record['created_at'] = formatApiDate($record['created_at']);
    }
    if (isset($record['updated_at'])) {
        $record['updated_at'] = formatApiDate($record['updated_at']);
    }
    
    // Type-specific formatting
    switch ($type) {
        case 'donor':
            // Remove sensitive information for public API
            unset($record['emergency_contact'], $record['emergency_contact_name']);
            break;
            
        case 'appointment':
            if (isset($record['appointment_date'])) {
                $record['appointment_date'] = date('Y-m-d', strtotime($record['appointment_date']));
            }
            if (isset($record['appointment_time'])) {
                $record['appointment_time'] = date('H:i', strtotime($record['appointment_time']));
            }
            break;
    }
    
    return $record;
}
?>
