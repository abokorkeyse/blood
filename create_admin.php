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

echo "<!DOCTYPE html>
<html lang='en'>
<head>
    <meta charset='UTF-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
    <title>Create Admin User</title>
    <script src='https://cdn.tailwindcss.com'></script>
    <link rel='stylesheet' href='https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css'>
</head>
<body class='bg-gray-50 min-h-screen'>
    <div class='max-w-4xl mx-auto px-4 py-8'>
        <div class='bg-white rounded-lg shadow-lg p-6'>
            <div class='text-center mb-8'>
                <i class='fas fa-user-shield text-6xl text-primary mb-4'></i>
                <h1 class='text-3xl font-bold text-gray-900 mb-2'>Create Admin User</h1>
                <p class='text-gray-600'>Setting up admin authentication...</p>
            </div>";

// Check if admin_users table exists
$table_exists = $conn->query("SHOW TABLES LIKE 'admin_users'");
if ($table_exists->num_rows === 0) {
    echo "<div class='bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded mb-6'>
        <div class='flex items-center'>
            <i class='fas fa-exclamation-circle mr-2'></i>
            <span>❌ admin_users table does not exist. Please import the database first.</span>
        </div>
    </div>";
    echo "</div></div></body></html>";
    exit();
}

// Create admin user with password: admin123
$admin_username = 'admin';
$admin_password = 'admin123';
$admin_password_hash = password_hash($admin_password, PASSWORD_DEFAULT);

// Check if admin user already exists
$check_stmt = $conn->prepare("SELECT id FROM admin_users WHERE username = ?");
$check_stmt->bind_param("s", $admin_username);
$check_stmt->execute();
$result = $check_stmt->get_result();

if ($result->num_rows > 0) {
    // Update existing admin user
    $update_stmt = $conn->prepare("UPDATE admin_users SET password_hash = ?, full_name = ?, role = 'Super Admin', status = 'Active' WHERE username = ?");
    $full_name = 'System Administrator';
    $update_stmt->bind_param("sss", $admin_password_hash, $full_name, $admin_username);
    
    if ($update_stmt->execute()) {
        echo "<div class='bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded mb-6'>
            <div class='flex items-center'>
                <i class='fas fa-check-circle mr-2'></i>
                <span>✅ Admin user updated successfully!</span>
            </div>
        </div>";
    } else {
        echo "<div class='bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded mb-6'>
            <div class='flex items-center'>
                <i class='fas fa-exclamation-circle mr-2'></i>
                <span>❌ Error updating admin user: " . $update_stmt->error . "</span>
            </div>
        </div>";
    }
} else {
    // Create new admin user
    $insert_stmt = $conn->prepare("INSERT INTO admin_users (username, password_hash, full_name, role, status) VALUES (?, ?, ?, 'Super Admin', 'Active')");
    $full_name = 'System Administrator';
    $insert_stmt->bind_param("sss", $admin_username, $admin_password_hash, $full_name);
    
    if ($insert_stmt->execute()) {
        echo "<div class='bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded mb-6'>
            <div class='flex items-center'>
                <i class='fas fa-check-circle mr-2'></i>
                <span>✅ Admin user created successfully!</span>
            </div>
        </div>";
    } else {
        echo "<div class='bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded mb-6'>
            <div class='flex items-center'>
                <i class='fas fa-exclamation-circle mr-2'></i>
                <span>❌ Error creating admin user: " . $insert_stmt->error . "</span>
            </div>
        </div>";
    }
}

// Test the login
echo "<div class='bg-blue-50 border border-blue-200 text-blue-700 px-4 py-3 rounded mb-6'>
    <h3 class='font-semibold mb-2'>Testing Login:</h3>";

if (loginUser($admin_username, $admin_password)) {
    echo "<p>✅ Login test successful!</p>";
    logoutUser(); // Clean up
} else {
    echo "<p>❌ Login test failed!</p>";
}

echo "</div>";

// Show admin credentials
echo "<div class='bg-yellow-50 border border-yellow-200 text-yellow-700 px-4 py-3 rounded mb-6'>
    <h3 class='font-semibold mb-2'>Admin Credentials:</h3>
    <div class='grid grid-cols-1 md:grid-cols-2 gap-4 text-sm'>
        <div>
            <strong>Username:</strong> admin<br>
            <strong>Password:</strong> admin123
        </div>
        <div>
            <strong>Role:</strong> Super Admin<br>
            <strong>Status:</strong> Active
        </div>
    </div>
</div>";

// Show next steps
echo "<div class='bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded mb-6'>
    <h3 class='font-semibold mb-2'>Next Steps:</h3>
    <ul class='list-disc list-inside space-y-1 text-sm'>
        <li>Delete this file (create_admin.php) for security</li>
        <li>Access admin panel at <a href='admin.php' class='underline'>admin.php</a></li>
        <li>Use the credentials above to login</li>
        <li>Change the password after first login</li>
    </ul>
</div>";

// Show database info
$admin_result = $conn->query("SELECT * FROM admin_users WHERE username = 'admin'");
if ($admin_result && $admin_result->num_rows > 0) {
    $admin_user = $admin_result->fetch_assoc();
    echo "<div class='bg-gray-50 border border-gray-200 text-gray-700 px-4 py-3 rounded'>
        <h3 class='font-semibold mb-2'>Database Info:</h3>
        <div class='grid grid-cols-1 md:grid-cols-2 gap-4 text-sm'>
            <div>
                <strong>User ID:</strong> " . $admin_user['id'] . "<br>
                <strong>Username:</strong> " . $admin_user['username'] . "<br>
                <strong>Full Name:</strong> " . $admin_user['full_name'] . "
            </div>
            <div>
                <strong>Role:</strong> " . $admin_user['role'] . "<br>
                <strong>Status:</strong> " . $admin_user['status'] . "<br>
                <strong>Created:</strong> " . $admin_user['created_at'] . "
            </div>
        </div>
    </div>";
}

echo "</div></div></body></html>";
?> 
