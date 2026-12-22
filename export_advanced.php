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
$report_type = sanitizeInput($_GET['report_type'] ?? 'donors');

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

// Get statistics
$stats = getDonorStatistics($conn, $blood_type_filter, $status_filter, $search);

// Generate filename
$timestamp = date('Y-m-d_H-i-s');
$filename = "bloodbank_report_{$report_type}_{$timestamp}";

if ($format === 'pdf') {
    exportToPDF($result, $filename, $stats, $report_type);
} elseif ($format === 'excel') {
    exportToExcel($result, $filename, $stats, $report_type);
} else {
    header('Location: admin.php?error=Invalid export format');
    exit();
}

function getDonorStatistics($conn, $blood_type_filter, $status_filter, $search) {
    $stats = [];
    
    // Total donors
    $query = "SELECT COUNT(*) as total FROM donors WHERE 1=1";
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
    
    $stmt = $conn->prepare($query);
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $stats['total'] = $row['total'];
    
    // Blood type distribution
    $query = "SELECT blood_type, COUNT(*) as count FROM donors WHERE 1=1";
    if (!empty($search)) {
        $query .= " AND (name LIKE ? OR phone LIKE ? OR city LIKE ? OR neighborhood LIKE ?)";
    }
    if (!empty($blood_type_filter)) {
        $query .= " AND blood_type = ?";
    }
    if (!empty($status_filter)) {
        $query .= " AND status = ?";
    } else {
        $query .= " AND status = 'Active'";
    }
    $query .= " GROUP BY blood_type ORDER BY count DESC";
    
    $stmt = $conn->prepare($query);
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    $stats['blood_types'] = [];
    while ($row = $result->fetch_assoc()) {
        $stats['blood_types'][$row['blood_type']] = $row['count'];
    }
    
    // Status distribution
    $query = "SELECT status, COUNT(*) as count FROM donors WHERE 1=1";
    if (!empty($search)) {
        $query .= " AND (name LIKE ? OR phone LIKE ? OR city LIKE ? OR neighborhood LIKE ?)";
    }
    if (!empty($blood_type_filter)) {
        $query .= " AND blood_type = ?";
    }
    if (!empty($status_filter)) {
        $query .= " AND status = ?";
    } else {
        $query .= " AND status = 'Active'";
    }
    $query .= " GROUP BY status ORDER BY count DESC";
    
    $stmt = $conn->prepare($query);
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    $stats['statuses'] = [];
    while ($row = $result->fetch_assoc()) {
        $stats['statuses'][$row['status']] = $row['count'];
    }
    
    return $stats;
}

function exportToPDF($result, $filename, $stats, $report_type) {
    // Set headers for PDF download
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="' . $filename . '.pdf"');
    header('Cache-Control: no-cache, no-store, must-revalidate');
    header('Pragma: no-cache');
    header('Expires: 0');
    
    // Create PDF content
    $html = generateAdvancedPDFContent($result, $stats, $report_type);
    
    echo '<!DOCTYPE html>
    <html>
    <head>
        <meta charset="UTF-8">
        <title>BloodSave - Advanced Report</title>
        <style>
            @page { margin: 1in; }
            body { font-family: Arial, sans-serif; margin: 0; padding: 20px; }
            .header { text-align: center; margin-bottom: 30px; border-bottom: 3px solid #FB8500; padding-bottom: 15px; }
            .header h1 { color: #FB8500; margin: 0; font-size: 28px; }
            .header p { color: #666; margin: 5px 0; font-size: 14px; }
            .stats-section { margin-bottom: 30px; }
            .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 20px; }
            .stat-card { background: #f8f9fa; border: 1px solid #dee2e6; border-radius: 8px; padding: 15px; text-align: center; }
            .stat-number { font-size: 24px; font-weight: bold; color: #FB8500; }
            .stat-label { font-size: 12px; color: #666; margin-top: 5px; }
            table { width: 100%; border-collapse: collapse; margin-top: 20px; font-size: 12px; }
            th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
            th { background-color: #FB8500; color: white; font-weight: bold; }
            tr:nth-child(even) { background-color: #f2f2f2; }
            .blood-type { font-weight: bold; }
            .status-active { color: green; }
            .status-inactive { color: red; }
            .status-temp { color: orange; }
            .footer { margin-top: 30px; text-align: center; color: #666; font-size: 12px; border-top: 1px solid #ddd; padding-top: 15px; }
            .page-break { page-break-before: always; }
            .chart-container { margin: 20px 0; }
            .chart-bar { background: #FB8500; height: 20px; margin: 5px 0; border-radius: 3px; }
        </style>
    </head>
    <body>
        ' . $html . '
    </body>
    </html>';
}

function exportToExcel($result, $filename, $stats, $report_type) {
    // Set headers for Excel download
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename="' . $filename . '.xls"');
    header('Cache-Control: no-cache, no-store, must-revalidate');
    header('Pragma: no-cache');
    header('Expires: 0');
    
    // Create Excel content
    $html = generateAdvancedExcelContent($result, $stats, $report_type);
    
    echo $html;
}

function generateAdvancedPDFContent($result, $stats, $report_type) {
    $html = '<div class="header">
        <h1>BloodSave - Advanced Donor Report</h1>
        <p>Generated on: ' . date('F j, Y \a\t g:i A') . '</p>
        <p>Report Type: ' . ucfirst($report_type) . ' Report</p>
    </div>';
    
    // Statistics Section
    $html .= '<div class="stats-section">
        <h2 style="color: #FB8500; border-bottom: 2px solid #FB8500; padding-bottom: 5px;">Summary Statistics</h2>
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-number">' . $stats['total'] . '</div>
                <div class="stat-label">Total Donors</div>
            </div>';
    
    if (!empty($stats['blood_types'])) {
        $most_common_blood = array_keys($stats['blood_types'])[0];
        $html .= '<div class="stat-card">
                <div class="stat-number">' . $most_common_blood . '</div>
                <div class="stat-label">Most Common Blood Type</div>
            </div>';
    }
    
    if (!empty($stats['statuses'])) {
        $active_count = $stats['statuses']['Active'] ?? 0;
        $html .= '<div class="stat-card">
                <div class="stat-number">' . $active_count . '</div>
                <div class="stat-label">Active Donors</div>
            </div>';
    }
    
    $html .= '</div>';
    
    // Blood Type Distribution
    if (!empty($stats['blood_types'])) {
        $html .= '<div class="chart-container">
            <h3 style="color: #FB8500;">Blood Type Distribution</h3>';
        foreach ($stats['blood_types'] as $blood_type => $count) {
            $percentage = round(($count / $stats['total']) * 100, 1);
            $html .= '<div style="margin: 10px 0;">
                <div style="display: flex; justify-content: space-between; margin-bottom: 5px;">
                    <span><strong>' . $blood_type . '</strong></span>
                    <span>' . $count . ' (' . $percentage . '%)</span>
                </div>
                <div class="chart-bar" style="width: ' . $percentage . '%;"></div>
            </div>';
        }
        $html .= '</div>';
    }
    
    $html .= '<div class="page-break"></div>';
    
    // Detailed Donor List
    $html .= '<h2 style="color: #FB8500; border-bottom: 2px solid #FB8500; padding-bottom: 5px;">Detailed Donor List</h2>';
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
        <p>Total records in this report: ' . $result->num_rows . '</p>
    </div>';
    
    return $html;
}

function generateAdvancedExcelContent($result, $stats, $report_type) {
    $html = '<table border="1">
        <thead>
            <tr style="background-color: #FB8500; color: white; font-weight: bold;">
                <th colspan="12" style="text-align: center; font-size: 16px;">BloodSave - Advanced Donor Report</th>
            </tr>
            <tr style="background-color: #FB8500; color: white; font-weight: bold;">
                <th colspan="12" style="text-align: center;">Generated on: ' . date('F j, Y \a\t g:i A') . '</th>
            </tr>
            <tr style="background-color: #FB8500; color: white; font-weight: bold;">
                <th colspan="12" style="text-align: center;">Report Type: ' . ucfirst($report_type) . ' Report</th>
            </tr>
            <tr></tr>
            <tr style="background-color: #f0f0f0; font-weight: bold;">
                <th colspan="12">Summary Statistics</th>
            </tr>
            <tr style="background-color: #f0f0f0;">
                <th>Total Donors</th>
                <th>Most Common Blood Type</th>
                <th>Active Donors</th>
                <th colspan="9"></th>
            </tr>
            <tr>
                <td>' . $stats['total'] . '</td>
                <td>' . (array_keys($stats['blood_types'])[0] ?? 'N/A') . '</td>
                <td>' . ($stats['statuses']['Active'] ?? 0) . '</td>
                <td colspan="9"></td>
            </tr>
            <tr></tr>';
    
    // Blood Type Distribution
    if (!empty($stats['blood_types'])) {
        $html .= '<tr style="background-color: #f0f0f0; font-weight: bold;">
                <th colspan="12">Blood Type Distribution</th>
            </tr>
            <tr style="background-color: #f0f0f0;">
                <th>Blood Type</th>
                <th>Count</th>
                <th>Percentage</th>
                <th colspan="9"></th>
            </tr>';
        
        foreach ($stats['blood_types'] as $blood_type => $count) {
            $percentage = round(($count / $stats['total']) * 100, 1);
            $html .= '<tr>
                <td>' . $blood_type . '</td>
                <td>' . $count . '</td>
                <td>' . $percentage . '%</td>
                <td colspan="9"></td>
            </tr>';
        }
        
        $html .= '<tr></tr>';
    }
    
    $html .= '<tr style="background-color: #f0f0f0; font-weight: bold;">
                <th colspan="12">Detailed Donor List</th>
            </tr>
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
            </tr>';
    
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
    
    $html .= '</table>';
    
    return $html;
}
?>
