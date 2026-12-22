<?php
// Simple email test page for debugging
session_start();
require_once 'config.php';
require_once 'email_helper.php';

// Basic security check
$allowed_ips = ['127.0.0.1', '::1']; // Only allow localhost for security
$client_ip = $_SERVER['REMOTE_ADDR'] ?? '';

if (!in_array($client_ip, $allowed_ips)) {
    die('Access denied. This test page is only available from localhost.');
}

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $test_email = $_POST['email'] ?? SMTP_USERNAME;
    
    if (filter_var($test_email, FILTER_VALIDATE_EMAIL)) {
        if (sendTestEmail($test_email)) {
            $message = "Test email sent successfully to: " . htmlspecialchars($test_email);
        } else {
            $error = "Failed to send test email to: " . htmlspecialchars($test_email);
        }
    } else {
        $error = "Invalid email address provided.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BloodSave - Email System Test</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: '#FB8500',
                        'primary-dark': '#E07E00'
                    }
                }
            }
        }
    </script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body class="bg-gray-50 min-h-screen py-12">
    <div class="max-w-2xl mx-auto px-4">
        <div class="bg-white rounded-lg shadow-lg p-8">
            <div class="text-center mb-8">
                <div class="mx-auto h-16 w-16 flex items-center justify-center rounded-full bg-primary mb-4">
                    <i class="fas fa-envelope text-white text-2xl"></i>
                </div>
                <h1 class="text-2xl font-bold text-gray-900">Email System Test</h1>
                <p class="text-gray-600">Test the BloodSave email delivery system</p>
            </div>

            <?php if (!empty($message)): ?>
                <div class="bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-md mb-6 flex items-center">
                    <i class="fas fa-check-circle mr-2"></i>
                    <?= $message ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($error)): ?>
                <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-md mb-6 flex items-center">
                    <i class="fas fa-exclamation-circle mr-2"></i>
                    <?= $error ?>
                </div>
            <?php endif; ?>

            <form method="POST" class="space-y-6">
                <div>
                    <label for="email" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-envelope mr-1"></i> Test Email Address
                    </label>
                    <input type="email" name="email" id="email" 
                           value="<?= htmlspecialchars($_POST['email'] ?? SMTP_USERNAME) ?>"
                           class="block w-full border border-gray-300 rounded-md shadow-sm px-3 py-2 focus:outline-none focus:ring-primary focus:border-primary"
                           placeholder="Enter email to test">
                </div>

                <button type="submit" 
                        class="w-full bg-primary text-white px-4 py-3 rounded-md hover:bg-primary-dark transition duration-150 ease-in-out flex items-center justify-center">
                    <i class="fas fa-paper-plane mr-2"></i>
                    Send Test Email
                </button>
            </form>

            <div class="mt-8 bg-gray-50 rounded-lg p-6">
                <h3 class="text-lg font-medium text-gray-900 mb-4">
                    <i class="fas fa-info-circle text-primary mr-2"></i>
                    Email Configuration
                </h3>
                <div class="space-y-2 text-sm">
                    <div class="flex justify-between">
                        <span class="text-gray-600">SMTP Host:</span>
                        <span class="font-mono"><?= SMTP_HOST ?></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-600">SMTP Port:</span>
                        <span class="font-mono"><?= SMTP_PORT ?></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-600">Username:</span>
                        <span class="font-mono"><?= SMTP_USERNAME ?></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-600">Encryption:</span>
                        <span class="font-mono"><?= SMTP_ENCRYPTION ?></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-600">PHP mail() function:</span>
                        <span class="<?= function_exists('mail') ? 'text-green-600' : 'text-red-600' ?>">
                            <?= function_exists('mail') ? 'Available' : 'Not Available' ?>
                        </span>
                    </div>
                </div>
            </div>

            <div class="mt-6 bg-yellow-50 border border-yellow-200 rounded-lg p-4">
                <div class="flex">
                    <i class="fas fa-exclamation-triangle text-yellow-500 mr-2 mt-1"></i>
                    <div class="text-sm text-yellow-700">
                        <p><strong>Security Notice:</strong> This test page should only be used during development and testing. Remove or restrict access in production environments.</p>
                    </div>
                </div>
            </div>

            <div class="mt-6 text-center">
                <a href="admin.php" class="text-primary hover:text-primary-dark text-sm font-medium">
                    <i class="fas fa-arrow-left mr-1"></i> Back to Admin Panel
                </a>
            </div>
        </div>
    </div>
</body>
</html>
