<?php
// Email debugging page
session_start();
require_once 'config.php';
require_once 'smtp_mailer.php';

// Simple security - only allow if logged in as admin or from localhost
$is_admin = isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'];
$is_localhost = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1']);

if (!$is_admin && !$is_localhost) {
    die('Access denied. Please login as admin first.');
}

$test_results = [];
$test_email = SMTP_USERNAME;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $test_email = $_POST['email'] ?? SMTP_USERNAME;
    
    // Test 1: Basic PHP mail() function
    $test_results['mail_function'] = [
        'name' => 'PHP mail() Function',
        'available' => function_exists('mail'),
        'result' => null,
        'error' => null
    ];
    
    if ($test_results['mail_function']['available']) {
        $subject = 'BloodSave - PHP mail() Test';
        $body = 'This is a test email using PHP mail() function.';
        $headers = 'From: ' . SMTP_USERNAME . "\r\n" . 'Content-Type: text/plain; charset=UTF-8';
        
        $test_results['mail_function']['result'] = mail($test_email, $subject, $body, $headers);
        if (!$test_results['mail_function']['result']) {
            $test_results['mail_function']['error'] = error_get_last()['message'] ?? 'Unknown error';
        }
    }
    
    // Test 2: SMTP Connection
    $test_results['smtp_connection'] = [
        'name' => 'SMTP Connection Test',
        'result' => null,
        'error' => null
    ];
    
    try {
        $socket = fsockopen(SMTP_HOST, SMTP_PORT, $errno, $errstr, 30);
        if ($socket) {
            $test_results['smtp_connection']['result'] = true;
            fclose($socket);
        } else {
            $test_results['smtp_connection']['result'] = false;
            $test_results['smtp_connection']['error'] = "$errstr ($errno)";
        }
    } catch (Exception $e) {
        $test_results['smtp_connection']['result'] = false;
        $test_results['smtp_connection']['error'] = $e->getMessage();
    }
    
    // Test 3: Custom SMTP Mailer
    $test_results['smtp_mailer'] = [
        'name' => 'Custom SMTP Mailer',
        'result' => null,
        'error' => null
    ];
    
    try {
        $subject = 'BloodSave - SMTP Test';
        $body = '<h2>SMTP Test Email</h2><p>This email was sent using the custom SMTP mailer.</p><p>Time: ' . date('Y-m-d H:i:s') . '</p>';
        $test_results['smtp_mailer']['result'] = sendSMTPEmail($test_email, $subject, $body, true);
    } catch (Exception $e) {
        $test_results['smtp_mailer']['result'] = false;
        $test_results['smtp_mailer']['error'] = $e->getMessage();
    }
    
    // Test 4: Fallback Email Function
    $test_results['fallback_email'] = [
        'name' => 'Fallback Email Function',
        'result' => null,
        'error' => null
    ];
    
    try {
        $subject = 'BloodSave - Fallback Test';
        $body = '<h2>Fallback Email Test</h2><p>This email was sent using the fallback email function.</p>';
        $test_results['fallback_email']['result'] = sendEmailWithFallback($test_email, $subject, $body, true);
    } catch (Exception $e) {
        $test_results['fallback_email']['result'] = false;
        $test_results['fallback_email']['error'] = $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BloodSave - Email Debug</title>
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
<body class="bg-gray-50 min-h-screen py-8">
    <div class="max-w-4xl mx-auto px-4">
        <div class="bg-white rounded-lg shadow-lg p-8">
            <div class="text-center mb-8">
                <div class="mx-auto h-16 w-16 flex items-center justify-center rounded-full bg-primary mb-4">
                    <i class="fas fa-bug text-white text-2xl"></i>
                </div>
                <h1 class="text-2xl font-bold text-gray-900">Email System Debug</h1>
                <p class="text-gray-600">Test and troubleshoot email delivery issues</p>
            </div>

            <!-- Configuration Display -->
            <div class="mb-8 bg-gray-50 rounded-lg p-6">
                <h3 class="text-lg font-medium text-gray-900 mb-4">
                    <i class="fas fa-cog text-primary mr-2"></i>
                    Current Email Configuration
                </h3>
                <div class="grid md:grid-cols-2 gap-4 text-sm">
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
                        <span class="text-gray-600">PHP Version:</span>
                        <span class="font-mono"><?= phpversion() ?></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-600">mail() Available:</span>
                        <span class="<?= function_exists('mail') ? 'text-green-600' : 'text-red-600' ?>">
                            <?= function_exists('mail') ? 'Yes' : 'No' ?>
                        </span>
                    </div>
                </div>
            </div>

            <!-- Test Form -->
            <form method="POST" class="mb-8">
                <div class="flex gap-4">
                    <div class="flex-1">
                        <label for="email" class="block text-sm font-medium text-gray-700 mb-2">
                            Test Email Address
                        </label>
                        <input type="email" name="email" id="email" 
                               value="<?= htmlspecialchars($test_email) ?>"
                               class="block w-full border border-gray-300 rounded-md shadow-sm px-3 py-2 focus:outline-none focus:ring-primary focus:border-primary"
                               required>
                    </div>
                    <div class="flex items-end">
                        <button type="submit" 
                                class="bg-primary text-white px-6 py-2 rounded-md hover:bg-primary-dark transition duration-150 ease-in-out flex items-center">
                            <i class="fas fa-play mr-2"></i>
                            Run Tests
                        </button>
                    </div>
                </div>
            </form>

            <!-- Test Results -->
            <?php if (!empty($test_results)): ?>
                <div class="space-y-6">
                    <h3 class="text-lg font-medium text-gray-900">
                        <i class="fas fa-clipboard-list text-primary mr-2"></i>
                        Test Results
                    </h3>
                    
                    <?php foreach ($test_results as $test): ?>
                        <div class="border rounded-lg p-4 <?= $test['result'] ? 'border-green-200 bg-green-50' : 'border-red-200 bg-red-50' ?>">
                            <div class="flex items-center justify-between">
                                <h4 class="font-medium <?= $test['result'] ? 'text-green-800' : 'text-red-800' ?>">
                                    <?= $test['name'] ?>
                                </h4>
                                <div class="flex items-center">
                                    <?php if (isset($test['available']) && !$test['available']): ?>
                                        <span class="text-gray-500 text-sm mr-2">Not Available</span>
                                        <i class="fas fa-minus-circle text-gray-500"></i>
                                    <?php elseif ($test['result']): ?>
                                        <span class="text-green-600 text-sm mr-2">Success</span>
                                        <i class="fas fa-check-circle text-green-600"></i>
                                    <?php else: ?>
                                        <span class="text-red-600 text-sm mr-2">Failed</span>
                                        <i class="fas fa-times-circle text-red-600"></i>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <?php if (isset($test['error']) && $test['error']): ?>
                                <div class="mt-2 text-sm <?= $test['result'] ? 'text-green-700' : 'text-red-700' ?>">
                                    <strong>Error:</strong> <?= htmlspecialchars($test['error']) ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- Recommendations -->
                <div class="mt-8 bg-blue-50 border border-blue-200 rounded-lg p-6">
                    <h4 class="text-lg font-medium text-blue-800 mb-4">
                        <i class="fas fa-lightbulb mr-2"></i>
                        Recommendations
                    </h4>
                    <ul class="space-y-2 text-blue-700">
                        <?php if (!function_exists('mail')): ?>
                            <li>• PHP mail() function is disabled on this server</li>
                        <?php endif; ?>
                        
                        <?php if (!$test_results['smtp_connection']['result']): ?>
                            <li>• SMTP connection failed - check firewall and hosting restrictions</li>
                        <?php endif; ?>
                        
                        <?php if ($test_results['smtp_mailer']['result']): ?>
                            <li>• ✅ Custom SMTP mailer is working - use this for password resets</li>
                        <?php else: ?>
                            <li>• Custom SMTP mailer failed - check credentials and server settings</li>
                        <?php endif; ?>
                        
                        <li>• Contact your hosting provider about email sending restrictions</li>
                        <li>• Consider using a third-party email service like SendGrid or Mailgun</li>
                    </ul>
                </div>
            <?php endif; ?>

            <div class="mt-8 text-center">
                <a href="admin.php" class="text-primary hover:text-primary-dark text-sm font-medium">
                    <i class="fas fa-arrow-left mr-1"></i> Back to Admin Panel
                </a>
            </div>
        </div>
    </div>
</body>
</html>
