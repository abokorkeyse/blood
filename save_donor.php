<?php
session_start();
require_once 'db.php';
require_once 'includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate CSRF token
    if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
        header("Location: register.php?error=Invalid request. Please try again.");
        exit();
    }

    // Sanitize and validate input data
    $data = [
        'name' => sanitizeInput($_POST['name'] ?? ''),
        'phone' => sanitizeInput($_POST['phone'] ?? ''),
        'city' => sanitizeInput($_POST['city'] ?? ''),
        'neighborhood' => sanitizeInput($_POST['neighborhood'] ?? ''),
        'blood_type' => sanitizeInput($_POST['blood_type'] ?? ''),
        'age' => sanitizeInput($_POST['age'] ?? ''),
        'gender' => sanitizeInput($_POST['gender'] ?? ''),
        'emergency_contact' => sanitizeInput($_POST['emergency_contact'] ?? ''),
        'emergency_contact_name' => sanitizeInput($_POST['emergency_contact_name'] ?? ''),
        'notes' => sanitizeInput($_POST['notes'] ?? '')
    ];

    // Handle age field properly
    if (empty($data['age'])) {
        $data['age'] = null; // Set to NULL for database
    } else {
        $age = (int) $data['age'];
        if ($age < 16 || $age > 80) {
            header("Location: register.php?error=Age must be between 16 and 80 years.");
            exit();
        }
        $data['age'] = $age;
    }

    // Handle gender field properly
    if (empty($data['gender'])) {
        $data['gender'] = null;
    }

    // Handle emergency contact fields
    if (empty($data['emergency_contact'])) {
        $data['emergency_contact'] = null;
    }
    if (empty($data['emergency_contact_name'])) {
        $data['emergency_contact_name'] = null;
    }

    // Validate donor data
    $errors = validateDonorData($data);

    if (!empty($errors)) {
        $errorMessage = implode(', ', $errors);
        header("Location: register.php?error=" . urlencode($errorMessage));
        exit();
    }

    // Format phone number
    $data['phone'] = formatPhone($data['phone']);

    // Check if phone number already exists
    $stmt = $conn->prepare("SELECT id FROM donors WHERE phone = ?");
    $stmt->bind_param("s", $data['phone']);
    $stmt->execute();

    if ($stmt->get_result()->num_rows > 0) {
        header("Location: register.php?error=Phone number already registered. Please use a different phone number.");
        exit();
    }

    $lastDate = ($_POST['never_donated'] ?? '') === '1' ? null : (($_POST['last_donation_date'] ?? '') ?: null);
    if ($lastDate && (date('Y-m-d',strtotime($lastDate)) !== $lastDate || $lastDate > date('Y-m-d'))) {
        header('Location: register.php?error=Invalid+donation+date');
        exit;
    }
    $share = ($_POST['share_map'] ?? '') === '1';
    $lat = $_POST['map_lat'] ?? null;
    $lng = $_POST['map_lng'] ?? null;
    if ($share && (!is_numeric($lat) || !is_numeric($lng) || abs($lat)>90 || abs($lng)>180)) {
        header('Location: register.php?error=Check+GPS+or+disable+map+sharing');
        exit;
    }
    // Insert new donor with proper NULL handling
    $sql = "INSERT INTO donors (name, phone, city, neighborhood, blood_type, age, gender, emergency_contact, emergency_contact_name, notes, last_donation_date, status) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Active')";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param(
        "sssssisssss",
        $data['name'],
        $data['phone'],
        $data['city'],
        $data['neighborhood'],
        $data['blood_type'],
        $data['age'],
        $data['gender'],
        $data['emergency_contact'],
        $data['emergency_contact_name'],
        $data['notes'],
        $lastDate
    );

    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $conn->begin_transaction();
    try {
        $stmt->execute();
        if ($share) {
            $id = $conn->insert_id;
            $pin = $conn->prepare('INSERT INTO donor_map(donor_id,lat,lng) VALUES(?,ROUND(?,2),ROUND(?,2))');
            $pin->bind_param('idd',$id,$lat,$lng);
            $pin->execute();
        }
        $conn->commit();
    } catch (Throwable $error) {
        $conn->rollback();
        header('Location: register.php?error=Registration+failed');
        exit;
    }
    if ($stmt->affected_rows === 1) {
        // Send notification
        sendNotification('new_donor', [
            'name' => $data['name'],
            'blood_type' => $data['blood_type'],
            'city' => $data['city']
        ]);

        header("Location: register.php?success=Registration successful! Thank you for registering as a blood donor. We will contact you when there's a need for your blood type.");
        exit();
    } else {
        header("Location: register.php?error=Registration failed. Please try again.");
        exit();
    }
} else {
    header("Location: register.php");
    exit();
}
?>
