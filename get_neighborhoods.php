<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');
header('Access-Control-Allow-Headers: Content-Type');

require_once 'db.php';
require_once 'includes/functions.php';

$city = sanitizeInput($_GET['city'] ?? '');

if (empty($city)) {
    echo json_encode([]);
    exit;
}

try {
    $neighborhoods = getUniqueNeighborhoods($city);
    echo json_encode($neighborhoods);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Failed to fetch neighborhoods']);
}
?>
