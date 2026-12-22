<?php
/**
 * BloodSave Mobile API
 * RESTful API for mobile app integration
 * Version: 3.0.0
 */

header('Content-Type: application/json');
header('Cache-Control: no-store');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-API-Key');

// Handle preflight OPTIONS requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once dirname(__DIR__) . '/config.php';
require_once dirname(__DIR__) . '/db.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_once __DIR__ . '/api_functions.php';

// Set error handling for API
set_error_handler('apiErrorHandler');
set_exception_handler('apiExceptionHandler');

// Parse the request
$request_method = $_SERVER['REQUEST_METHOD'];
$request_uri = $_SERVER['REQUEST_URI'];

// Remove query string and get the API path.
// Supports deployments under /api, /blood/api, or any parent directory.
$path = parse_url($request_uri, PHP_URL_PATH) ?: '';
$script_dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/api/index.php'));

if ($script_dir !== '/' && strpos($path, $script_dir) === 0) {
    $path = substr($path, strlen($script_dir));
} else {
    $api_pos = strpos($path, '/api/');
    if ($api_pos !== false) {
        $path = substr($path, $api_pos + 5);
    } elseif (substr($path, -4) === '/api') {
        $path = '';
    }
}

$path_parts = explode('/', trim($path, '/'));

// Remove empty parts
$path_parts = array_filter($path_parts);
$path_parts = array_values($path_parts);

// Get endpoint and parameters
$endpoint = $path_parts[0] ?? '';
$resource_id = $path_parts[1] ?? null;
$sub_resource = $path_parts[2] ?? null;

// Get request data
$input_data = json_decode(file_get_contents('php://input'), true) ?? [];
$query_params = $_GET;

// Mobile tokens use a separate PHP session namespace; never accept browser cookies.
$api_key = $_SERVER['HTTP_X_API_KEY'] ?? null;
$authorization = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
$isLogin = $endpoint === 'auth' && $resource_id === 'login' && $request_method === 'POST';
if ($isLogin || preg_match('/^Bearer ([a-f0-9]{64})$/iD', $authorization, $match)) {
    ini_set('session.use_cookies', '0');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_strict_mode', '1');
    ini_set('session.sid_length', '64');
    ini_set('session.sid_bits_per_character', '4');
    $sessionDir = sys_get_temp_dir() . '/blood-api-sessions';
    if (!is_dir($sessionDir) && !@mkdir($sessionDir, 0700) && !is_dir($sessionDir)) {
        sendApiResponse(['error'=>'Service unavailable'], 503);
    }
    session_save_path($sessionDir);
    session_name('BLOODAPI');
    if (!$isLogin) session_id($match[1]);
    session_start();
    if (!$isLogin && empty($_SESSION['api_session'])) {
        session_abort();
        sendApiResponse(['error'=>'Unauthorized'], 401);
    }
}
$publicRead = $request_method === 'GET' && in_array($endpoint, ['', 'stats', 'health'], true);
$submission = $request_method === 'POST' && !$resource_id
    && in_array($endpoint, ['donors', 'appointments', 'emergency'], true);
if (!$publicRead && !$isLogin && !$submission && !validateApiKey($api_key)) {
    sendApiResponse(['error'=>'Authentication required'], 401);
}
if ($submission && !allowRequest('submit', 15, 900)) {
    sendApiResponse(['error'=>'Too many requests'], 429);
}
if (in_array($request_method, ['POST','PUT'], true) && !is_array($input_data)) {
    sendApiResponse(['error'=>'Invalid request'], 400);
}

try {
    // Route the request
    switch ($endpoint) {
        case 'donors':
            handleDonorsEndpoint($request_method, $resource_id, $sub_resource, $input_data, $query_params, $api_key);
            break;
            
        case 'appointments':
            handleAppointmentsEndpoint($request_method, $resource_id, $sub_resource, $input_data, $query_params, $api_key);
            break;
            
        case 'emergency':
            handleEmergencyEndpoint($request_method, $resource_id, $sub_resource, $input_data, $query_params, $api_key);
            break;
            
        case 'inventory':
            handleInventoryEndpoint($request_method, $resource_id, $sub_resource, $input_data, $query_params, $api_key);
            break;
            
        case 'notifications':
            handleNotificationsEndpoint($request_method, $resource_id, $sub_resource, $input_data, $query_params, $api_key);
            break;
            
        case 'auth':
            handleAuthEndpoint($request_method, $resource_id, $input_data, $query_params);
            break;
            
        case 'search':
            handleSearchEndpoint($request_method, $input_data, $query_params);
            break;
            
        case 'stats':
            handleStatsEndpoint($request_method, $query_params, $api_key);
            break;
            
        case 'health':
            handleHealthEndpoint();
            break;
            
        case '':
            // API documentation endpoint
            handleDocumentationEndpoint();
            break;
            
        default:
            sendApiResponse(['error' => 'Endpoint not found'], 404);
            break;
    }
    
} catch (Exception $e) {
    sendApiResponse([
        'error' => 'Internal server error',
        'message' => DEBUG_MODE ? $e->getMessage() : 'An error occurred'
    ], 500);
}

/**
 * Handle Donors endpoint
 */
function handleDonorsEndpoint($method, $id, $sub_resource, $data, $params, $api_key) {
    switch ($method) {
        case 'GET':
            if ($id) {
                if ($sub_resource === 'appointments') {
                    $appointments = getDonorAppointments($id);
                    sendApiResponse(['appointments' => $appointments]);
                } else {
                    $donor = getDonorById($id);
                    if ($donor) {
                        // Remove sensitive information
                        unset($donor['emergency_contact'], $donor['emergency_contact_name']);
                        sendApiResponse(['donor' => $donor]);
                    } else {
                        sendApiResponse(['error' => 'Donor not found'], 404);
                    }
                }
            } else {
                // List donors with filters
                $blood_type = $params['blood_type'] ?? '';
                $city = $params['city'] ?? '';
                $status = $params['status'] ?? 'Active';
                $limit = min((int)($params['limit'] ?? 50), 100);
                $offset = (int)($params['offset'] ?? 0);
                
                $donors = searchDonorsApi($blood_type, $city, $status, $limit, $offset);
                sendApiResponse([
                    'donors' => $donors,
                    'pagination' => [
                        'limit' => $limit,
                        'offset' => $offset,
                        'has_more' => count($donors) === $limit
                    ]
                ]);
            }
            break;
            
        case 'POST':
            // Register new donor
            $errors = validateDonorData($data);
            if (!empty($errors)) {
                sendApiResponse(['error' => 'Validation failed', 'details' => $errors], 400);
                return;
            }
            
            $donor_id = registerDonorApi($data);
            if ($donor_id) {
                sendApiResponse([
                    'message' => 'Donor registered successfully',
                    'donor_id' => $donor_id
                ], 201);
            } else {
                sendApiResponse(['error' => 'Failed to register donor'], 500);
            }
            break;
            
        case 'PUT':
            if (!$id) {
                sendApiResponse(['error' => 'Donor ID required'], 400);
                return;
            }
            
            if (!validateApiKey($api_key)) {
                sendApiResponse(['error' => 'Invalid or missing API key'], 401);
                return;
            }
            
            $success = updateDonorApi($id, $data);
            if ($success) {
                sendApiResponse(['message' => 'Donor updated successfully']);
            } else {
                sendApiResponse(['error' => 'Failed to update donor'], 500);
            }
            break;
            
        default:
            sendApiResponse(['error' => 'Method not allowed'], 405);
            break;
    }
}

/**
 * Handle Appointments endpoint
 */
function handleAppointmentsEndpoint($method, $id, $sub_resource, $data, $params, $api_key) {
    switch ($method) {
        case 'GET':
            if ($id) {
                $appointment = getAppointmentById($id);
                if ($appointment) {
                    sendApiResponse(['appointment' => $appointment]);
                } else {
                    sendApiResponse(['error' => 'Appointment not found'], 404);
                }
            } else {
                // List appointments with filters
                $donor_phone = $params['donor_phone'] ?? '';
                $status = $params['status'] ?? '';
                $date = $params['date'] ?? '';
                $limit = min((int)($params['limit'] ?? 20), 50);
                $offset = (int)($params['offset'] ?? 0);
                
                $appointments = getAppointmentsApi($donor_phone, $status, $date, $limit, $offset);
                sendApiResponse([
                    'appointments' => $appointments,
                    'pagination' => [
                        'limit' => $limit,
                        'offset' => $offset,
                        'has_more' => count($appointments) === $limit
                    ]
                ]);
            }
            break;
            
        case 'POST':
            // Book new appointment
            $errors = validateAppointmentData($data);
            if (!empty($errors)) {
                sendApiResponse(['error' => 'Validation failed', 'details' => $errors], 400);
                return;
            }
            
            $appointment_id = createAppointmentApi($data);
            if ($appointment_id) {
                sendApiResponse([
                    'message' => 'Appointment booked successfully',
                    'appointment_id' => $appointment_id
                ], 201);
            } else {
                sendApiResponse(['error' => 'Failed to book appointment'], 500);
            }
            break;
            
        case 'PUT':
            if (!$id) {
                sendApiResponse(['error' => 'Appointment ID required'], 400);
                return;
            }
            
            if (!validateApiKey($api_key)) {
                sendApiResponse(['error' => 'Invalid or missing API key'], 401);
                return;
            }
            
            $success = updateAppointmentApi($id, $data);
            if ($success) {
                sendApiResponse(['message' => 'Appointment updated successfully']);
            } else {
                sendApiResponse(['error' => 'Failed to update appointment'], 500);
            }
            break;
            
        case 'DELETE':
            if (!$id) {
                sendApiResponse(['error' => 'Appointment ID required'], 400);
                return;
            }
            
            $success = cancelAppointmentApi($id, $data['reason'] ?? '');
            if ($success) {
                sendApiResponse(['message' => 'Appointment cancelled successfully']);
            } else {
                sendApiResponse(['error' => 'Failed to cancel appointment'], 500);
            }
            break;
            
        default:
            sendApiResponse(['error' => 'Method not allowed'], 405);
            break;
    }
}

/**
 * Handle Emergency endpoint
 */
function handleEmergencyEndpoint($method, $id, $sub_resource, $data, $params, $api_key) {
    switch ($method) {
        case 'GET':
            if ($id) {
                $request = getEmergencyRequestApi($id);
                if ($request) {
                    sendApiResponse(['emergency_request' => $request]);
                } else {
                    sendApiResponse(['error' => 'Emergency request not found'], 404);
                }
            } else {
                // List emergency requests
                $status = $params['status'] ?? '';
                $blood_type = $params['blood_type'] ?? '';
                $urgency = $params['urgency'] ?? '';
                $limit = min((int)($params['limit'] ?? 20), 50);
                
                $requests = getEmergencyRequestsApi($status, $blood_type, $urgency, $limit);
                sendApiResponse(['emergency_requests' => $requests]);
            }
            break;
            
        case 'POST':
            // Create emergency request
            $errors = validateEmergencyRequest($data);
            if (!empty($errors)) {
                sendApiResponse(['error' => 'Validation failed', 'details' => $errors], 400);
                return;
            }
            
            $request_id = createEmergencyRequestApi($data);
            if ($request_id) {
                sendApiResponse([
                    'message' => 'Emergency request submitted successfully',
                    'request_id' => $request_id
                ], 201);
            } else {
                sendApiResponse(['error' => 'Failed to submit emergency request'], 500);
            }
            break;
            
        case 'PUT':
            if (!$id) {
                sendApiResponse(['error' => 'Request ID required'], 400);
                return;
            }
            
            if (!validateApiKey($api_key)) {
                sendApiResponse(['error' => 'Invalid or missing API key'], 401);
                return;
            }
            
            $success = updateEmergencyRequestApi($id, $data);
            if ($success) {
                sendApiResponse(['message' => 'Emergency request updated successfully']);
            } else {
                sendApiResponse(['error' => 'Failed to update emergency request'], 500);
            }
            break;
            
        default:
            sendApiResponse(['error' => 'Method not allowed'], 405);
            break;
    }
}

/**
 * Handle Inventory endpoint
 */
function handleInventoryEndpoint($method, $id, $sub_resource, $data, $params, $api_key) {
    if ($method !== 'GET' && !validateApiKey($api_key)) {
        sendApiResponse(['error' => 'Invalid or missing API key'], 401);
        return;
    }
    
    switch ($method) {
        case 'GET':
            if ($sub_resource === 'availability') {
                $blood_type = $params['blood_type'] ?? '';
                if ($blood_type) {
                    $availability = getBloodAvailability($blood_type);
                    sendApiResponse(['blood_type' => $blood_type, 'units_available' => $availability]);
                } else {
                    $inventory = getCurrentInventoryApi();
                    sendApiResponse(['inventory' => $inventory]);
                }
            } else {
                $inventory = getCurrentInventoryApi();
                $stats = getInventoryStats();
                sendApiResponse([
                    'inventory' => $inventory,
                    'statistics' => $stats
                ]);
            }
            break;
            
        case 'POST':
            // Update inventory
            $errors = validateInventoryData($data);
            if (!empty($errors)) {
                sendApiResponse(['error' => 'Validation failed', 'details' => $errors], 400);
                return;
            }
            
            $success = updateBloodInventory($data);
            if ($success) {
                sendApiResponse(['message' => 'Inventory updated successfully'], 201);
            } else {
                sendApiResponse(['error' => 'Failed to update inventory'], 500);
            }
            break;
            
        default:
            sendApiResponse(['error' => 'Method not allowed'], 405);
            break;
    }
}

/**
 * Handle Notifications endpoint
 */
function handleNotificationsEndpoint($method, $id, $sub_resource, $data, $params, $api_key) {
    if (!validateApiKey($api_key)) {
        sendApiResponse(['error' => 'Invalid or missing API key'], 401);
        return;
    }
    
    switch ($method) {
        case 'GET':
            $limit = min((int)($params['limit'] ?? 10), 50);
            $notifications = getNotificationHistory($limit);
            $stats = getNotificationStats();
            
            sendApiResponse([
                'notifications' => $notifications->fetch_all(MYSQLI_ASSOC),
                'statistics' => $stats
            ]);
            break;
            
        case 'POST':
            // Send notification
            $errors = validateNotificationData($data);
            if (!empty($errors)) {
                sendApiResponse(['error' => 'Validation failed', 'details' => $errors], 400);
                return;
            }
            
            $result = sendBulkNotification($data);
            if ($result['success']) {
                sendApiResponse([
                    'message' => 'Notification sent successfully',
                    'recipients' => $result['count']
                ], 201);
            } else {
                sendApiResponse(['error' => 'Failed to send notification', 'details' => $result['error']], 500);
            }
            break;
            
        default:
            sendApiResponse(['error' => 'Method not allowed'], 405);
            break;
    }
}

/**
 * Handle Authentication endpoint
 */
function handleAuthEndpoint($method, $resource, $data, $params) {
    switch ($method) {
        case 'POST':
            if ($resource === 'login') {
                $username = $data['username'] ?? '';
                $password = $data['password'] ?? '';
                
                if (empty($username) || empty($password)) {
                    sendApiResponse(['error' => 'Username and password required'], 400);
                    return;
                }
                
                if (loginUser($username, $password)) {
                    $_SESSION['api_session'] = true;
                    $token = session_id();
                    sendApiResponse([
                        'message' => 'Login successful',
                        'token' => $token,
                        'expires_in' => SESSION_TIMEOUT
                    ]);
                } else {
                    sendApiResponse(['error' => 'Invalid credentials'], 401);
                }
            } else {
                sendApiResponse(['error' => 'Invalid auth endpoint'], 404);
            }
            break;
            
        default:
            sendApiResponse(['error' => 'Method not allowed'], 405);
            break;
    }
}

/**
 * Handle Search endpoint
 */
function handleSearchEndpoint($method, $data, $params) {
    if ($method !== 'GET') {
        sendApiResponse(['error' => 'Method not allowed'], 405);
        return;
    }
    
    $query = $params['q'] ?? '';
    $type = $params['type'] ?? 'donors'; // donors, appointments, emergency
    $limit = min((int)($params['limit'] ?? 20), 50);
    
    if (empty($query)) {
        sendApiResponse(['error' => 'Search query required'], 400);
        return;
    }
    
    $results = performSearch($query, $type, $limit);
    sendApiResponse([
        'query' => $query,
        'type' => $type,
        'results' => $results
    ]);
}

/**
 * Handle Stats endpoint
 */
function handleStatsEndpoint($method, $params, $api_key) {
    if ($method !== 'GET') {
        sendApiResponse(['error' => 'Method not allowed'], 405);
        return;
    }
    
    $public_stats = [
        'total_donors' => getTotalDonors(),
        'blood_types_available' => 8,
        'emergency_support' => '24/7'
    ];
    
    if (validateApiKey($api_key)) {
        // Detailed stats for authenticated requests
        $detailed_stats = [
            'donors' => [
                'total' => getTotalDonors(),
                'active' => getActiveDonors(),
                'by_blood_type' => getDonorsByBloodTypeStats()
            ],
            'appointments' => getAppointmentStats(),
            'inventory' => getInventoryStats(),
            'notifications' => getNotificationStats()
        ];
        
        sendApiResponse(['statistics' => $detailed_stats]);
    } else {
        sendApiResponse(['statistics' => $public_stats]);
    }
}

/**
 * Handle Health Check endpoint
 */
function handleHealthEndpoint() {
    global $conn;
    
    $health = [
        'status' => 'healthy',
        'timestamp' => date('c'),
        'version' => '3.0.0',
        'database' => 'connected'
    ];
    
    // Check database connection
    if (!$conn || $conn->connect_error) {
        $health['status'] = 'unhealthy';
        $health['database'] = 'disconnected';
        sendApiResponse($health, 503);
        return;
    }
    
    sendApiResponse($health);
}

/**
 * Handle API Documentation endpoint
 */
function handleDocumentationEndpoint() {
    $documentation = [
        'name' => 'BloodSave Mobile API',
        'version' => '3.0.0',
        'description' => 'RESTful API for BloodSave mobile app integration',
        'base_url' => APP_URL . '/api',
        'endpoints' => [
            'GET /donors' => 'List donors with optional filters',
            'POST /donors' => 'Register new donor',
            'GET /donors/{id}' => 'Get donor details',
            'PUT /donors/{id}' => 'Update donor (requires API key)',
            'GET /appointments' => 'List appointments',
            'POST /appointments' => 'Book appointment',
            'GET /appointments/{id}' => 'Get appointment details',
            'PUT /appointments/{id}' => 'Update appointment (requires API key)',
            'DELETE /appointments/{id}' => 'Cancel appointment',
            'GET /emergency' => 'List emergency requests',
            'POST /emergency' => 'Submit emergency request',
            'GET /inventory' => 'Get inventory status (requires API key)',
            'GET /inventory/availability' => 'Check blood availability (requires API key)',
            'POST /notifications' => 'Send notification (requires API key)',
            'GET /search' => 'Search donors, appointments, or requests',
            'GET /stats' => 'Get platform statistics',
            'GET /health' => 'Health check',
            'POST /auth/login' => 'Admin authentication'
        ],
        'authentication' => [
            'type' => 'API Key',
            'header' => 'X-API-Key',
            'required_for' => 'All except health, general stats, documentation, login and public submissions'
        ],
        'response_format' => 'JSON',
        'status_codes' => [
            200 => 'Success',
            201 => 'Created',
            400 => 'Bad Request',
            401 => 'Unauthorized',
            404 => 'Not Found',
            405 => 'Method Not Allowed',
            500 => 'Internal Server Error'
        ]
    ];
    
    sendApiResponse($documentation);
}

/**
 * Error handlers
 */
function apiErrorHandler($severity, $message, $file, $line) {
    if (DEBUG_MODE) {
        sendApiResponse([
            'error' => 'PHP Error',
            'message' => $message,
            'file' => $file,
            'line' => $line
        ], 500);
    } else {
        sendApiResponse(['error' => 'Internal server error'], 500);
    }
}

function apiExceptionHandler($exception) {
    if (DEBUG_MODE) {
        sendApiResponse([
            'error' => 'Exception',
            'message' => $exception->getMessage(),
            'file' => $exception->getFile(),
            'line' => $exception->getLine()
        ], 500);
    } else {
        sendApiResponse(['error' => 'Internal server error'], 500);
    }
}
?>
