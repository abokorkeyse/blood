<?php
session_start();
require_once 'db.php';
require_once 'includes/functions.php';

// Check if user is logged in
if (!isLoggedIn()) {
    header('Location: admin.php');
    exit();
}

// Get export parameters
$format = sanitizeInput($_GET['format'] ?? 'pdf');
$blood_type_filter = sanitizeInput($_GET['blood_type'] ?? '');
$status_filter = sanitizeInput($_GET['status'] ?? '');
$search = sanitizeInput($_GET['search'] ?? '');

// Build query with filters
$query = "SELECT * FROM donors WHERE 1=1";
$params = [];
$types = "";

if (!empty($search)) {
    $query .= " AND (name LIKE ? OR phone LIKE ? OR city LIKE ? OR neighborhood LIKE ?)";
    $searchParam = "%$search%";
    $params = array_merge($params, [$searchParam, $searchParam, $searchParam, $searchParam]);
    $types .= "ssss";
}

if (!empty($blood_type_filter)) {
    $query .= " AND blood_type = ?";
    $params[] = $blood_type_filter;
    $types .= "s";
}

if (!empty($status_filter)) {
    $query .= " AND status = ?";
    $params[] = $status_filter;
    $types .= "s";
} else {
    $query .= " AND status = 'Active'";
}

$query .= " ORDER BY name";

$stmt = $conn->prepare($query);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

// Generate filename
$timestamp = date('Y-m-d_H-i-s');
$filename = "bloodbank_donors_{$timestamp}";

if ($format === 'pdf') {
    exportToPDF($result, $filename);
} elseif ($format === 'excel') {
    exportToExcel($result, $filename);
} else {
    header('Location: admin.php?error=Invalid export format');
    exit();
}

function exportToPDF($result, $filename) {
    // Set headers for PDF download
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="' . $filename . '.pdf"');
    header('Cache-Control: no-cache, no-store, must-revalidate');
    header('Pragma: no-cache');
    header('Expires: 0');
    
    // Create PDF content
    $html = generatePDFContent($result);
    
    // For simplicity, we'll use a basic HTML to PDF conversion
    // In production, you might want to use a library like TCPDF, FPDF, or Dompdf
    echo '<!DOCTYPE html>
    <html>
    <head>
        <meta charset="UTF-8">
        <title>Blood Bank Donors Report</title>
        <style>
            body { font-family: Arial, sans-serif; margin: 20px; }
            .header { text-align: center; margin-bottom: 30px; border-bottom: 2px solid #FB8500; padding-bottom: 10px; }
            .header h1 { color: #FB8500; margin: 0; }
            .header p { color: #666; margin: 5px 0; }
            table { width: 100%; border-collapse: collapse; margin-top: 20px; }
            th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
            th { background-color: #FB8500; color: white; font-weight: bold; }
            tr:nth-child(even) { background-color: #f2f2f2; }
            .blood-type { font-weight: bold; }
            .status-active { color: green; }
            .status-inactive { color: red; }
            .status-temp { color: orange; }
            .footer { margin-top: 30px; text-align: center; color: #666; font-size: 12px; }
        </style>
    </head>
    <body>
        ' . $html . '
    </body>
    </html>';
}

function exportToExcel($result, $filename) {
    // Set headers for Excel download
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename="' . $filename . '.xls"');
    header('Cache-Control: no-cache, no-store, must-revalidate');
    header('Pragma: no-cache');
    header('Expires: 0');
    
    // Create Excel content
    $html = generateExcelContent($result);
    
    echo $html;
}

function generatePDFContent($result) {
    $html = '<div class="header">
        <h1>BloodSave - Donor Report</h1>
        <p>Generated on: ' . date('F j, Y \a\t g:i A') . '</p>
        <p>Total Donors: ' . $result->num_rows . '</p>
    </div>';
    
    $html .= '<table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Phone</th>
                <th>City</th>
                <th>Neighborhood</th>
                <th>Blood Type</th>
                <th>Age</th>
                <th>Gender</th>
                <th>Status</th>
                <th>Emergency Contact</th>
            </tr>
        </thead>
        <tbody>';
    
    while ($row = $result->fetch_assoc()) {
        $statusClass = '';
        switch ($row['status']) {
            case 'Active':
                $statusClass = 'status-active';
                break;
            case 'Inactive':
                $statusClass = 'status-inactive';
                break;
            case 'Temporarily Unavailable':
                $statusClass = 'status-temp';
                break;
        }
        
        $html .= '<tr>
            <td>' . $row['id'] . '</td>
            <td>' . htmlspecialchars($row['name']) . '</td>
            <td>' . htmlspecialchars($row['phone']) . '</td>
            <td>' . htmlspecialchars($row['city']) . '</td>
            <td>' . htmlspecialchars($row['neighborhood']) . '</td>
            <td class="blood-type">' . htmlspecialchars($row['blood_type']) . '</td>
            <td>' . htmlspecialchars($row['age'] ?? 'N/A') . '</td>
            <td>' . htmlspecialchars($row['gender'] ?? 'N/A') . '</td>
            <td class="' . $statusClass . '">' . htmlspecialchars($row['status'] ?? 'Active') . '</td>
            <td>' . htmlspecialchars($row['emergency_contact'] ?? 'N/A') . '</td>
        </tr>';
    }
    
    $html .= '</tbody></table>';
    
    $html .= '<div class="footer">
        <p>This report was generated by BloodSave Admin Panel</p>
        <p>For emergency blood requests, contact the admin immediately</p>
    </div>';
    
    return $html;
}

function generateExcelContent($result) {
    $html = '<table border="1">
        <thead>
            <tr style="background-color: #FB8500; color: white; font-weight: bold;">
                <th>ID</th>
                <th>Name</th>
                <th>Phone</th>
                <th>City</th>
                <th>Neighborhood</th>
                <th>Blood Type</th>
                <th>Age</th>
                <th>Gender</th>
                <th>Status</th>
                <th>Emergency Contact</th>
                <th>Emergency Contact Name</th>
                <th>Notes</th>
            </tr>
        </thead>
        <tbody>';
    
    while ($row = $result->fetch_assoc()) {
        $html .= '<tr>
            <td>' . $row['id'] . '</td>
            <td>' . htmlspecialchars($row['name']) . '</td>
            <td>' . htmlspecialchars($row['phone']) . '</td>
            <td>' . htmlspecialchars($row['city']) . '</td>
            <td>' . htmlspecialchars($row['neighborhood']) . '</td>
            <td>' . htmlspecialchars($row['blood_type']) . '</td>
            <td>' . htmlspecialchars($row['age'] ?? 'N/A') . '</td>
            <td>' . htmlspecialchars($row['gender'] ?? 'N/A') . '</td>
            <td>' . htmlspecialchars($row['status'] ?? 'Active') . '</td>
            <td>' . htmlspecialchars($row['emergency_contact'] ?? 'N/A') . '</td>
            <td>' . htmlspecialchars($row['emergency_contact_name'] ?? 'N/A') . '</td>
            <td>' . htmlspecialchars($row['notes'] ?? '') . '</td>
        </tr>';
    }
    
    $html .= '</tbody></table>';
    
    return $html;
}
?> 