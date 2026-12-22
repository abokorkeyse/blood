<?php
session_start();
require_once 'db.php';
require_once 'includes/functions.php';

$message = '';
$mailReady = SMTP_HOST !== '' && SMTP_USERNAME !== '';
$error = $mailReady ? '' : 'Soo celinta erayga sirta ah ee email-ka hadda lama heli karo. La xiriir maamulka.';
$success = false;

// Handle form submission
if ($mailReady && $_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();
    $email = sanitizeInput($_POST['email'] ?? '');
    $ip_address = getClientIP();
    
    // Basic validation
    if (empty($email)) {
        $error = 'Please enter your email address.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } else {
        // Check rate limiting
        if (!checkResetRateLimit($email, $ip_address)) {
            $error = 'Too many reset attempts. Please wait an hour before trying again.';
            logPasswordResetAttempt($email, $ip_address, false);
        } else {
            // Check if email is valid admin email
            if (isValidAdminEmail($email)) {
                // Generate reset token
                $token = createPasswordResetToken($email);
                
                if ($token) {
                    // Send reset email
                    if (sendPasswordResetEmail($email, $token)) {
                        $success = true;
                        $message = 'Password reset link has been sent to your email address. Please check your inbox and spam folder.';
                        logPasswordResetAttempt($email, $ip_address, true);
                    } else {
                        $error = 'Failed to send reset email. Please try again later or contact support.';
                        logPasswordResetAttempt($email, $ip_address, false);
                    }
                } else {
                    $error = 'Failed to generate reset token. Please try again.';
                    logPasswordResetAttempt($email, $ip_address, false);
                }
            } else {
                // Don't reveal if email exists or not for security
                $success = true;
                $message = 'If this email is registered as an admin, you will receive a password reset link shortly.';
                logPasswordResetAttempt($email, $ip_address, false);
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BloodSave - Forgot Password</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: '#FB8500',
                        'primary-dark': '#E07E00',
                        'primary-light': '#FFB366'
                    }
                }
            }
        }
    </script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body class="bg-gray-50 min-h-screen">
    <!-- Navigation -->
    <nav class="bg-primary shadow-lg sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-16">
                <div class="flex items-center">
                    <i class="fas fa-heartbeat text-white text-2xl mr-3"></i>
                    <h1 class="text-white text-xl font-bold">BloodSave</h1>
                </div>
                <div class="flex items-center space-x-4">
                    <a href="index.php" class="text-white hover:text-primary-light px-3 py-2 rounded-md text-sm font-medium transition duration-150 ease-in-out flex items-center">
                        <i class="fas fa-home mr-1"></i> Home
                    </a>
                    <a href="admin.php" class="text-white hover:text-primary-light px-3 py-2 rounded-md text-sm font-medium transition duration-150 ease-in-out flex items-center">
                        <i class="fas fa-sign-in-alt mr-1"></i> Login
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="min-h-screen flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8">
        <div class="max-w-md w-full space-y-8">
            <div>
                <div class="mx-auto h-16 w-16 flex items-center justify-center rounded-full bg-primary mb-4">
                    <i class="fas fa-key text-white text-2xl"></i>
                </div>
                <h2 class="mt-6 text-center text-3xl font-extrabold text-gray-900">
                    Reset Your Password
                </h2>
                <p class="mt-2 text-center text-sm text-gray-600">
                    Enter your admin email address to receive a password reset link
                </p>
            </div>

            <?php if ($success): ?>
                <!-- Success Message -->
                <div class="bg-green-50 border border-green-200 rounded-lg p-6">
                    <div class="flex items-center">
                        <div class="flex-shrink-0">
                            <i class="fas fa-check-circle text-green-500 text-2xl"></i>
                        </div>
                        <div class="ml-3">
                            <h3 class="text-sm font-medium text-green-800">Email Sent Successfully</h3>
                            <div class="mt-2 text-sm text-green-700">
                                <?= htmlspecialchars($message) ?>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mt-6 bg-white rounded-lg p-4 border border-green-200">
                        <h4 class="text-sm font-medium text-green-800 mb-2">
                            <i class="fas fa-info-circle mr-1"></i> Next Steps:
                        </h4>
                        <ol class="text-sm text-green-700 space-y-1 list-decimal list-inside">
                            <li>Check your email inbox for the reset link</li>
                            <li>If you don't see it, check your spam/junk folder</li>
                            <li>Click the reset link within 1 hour</li>
                            <li>Create a new secure password</li>
                        </ol>
                    </div>
                    
                    <div class="mt-4 flex justify-center space-x-4">
                        <a href="admin.php" class="bg-primary text-white px-4 py-2 rounded-md hover:bg-primary-dark transition duration-150 ease-in-out flex items-center text-sm">
                            <i class="fas fa-arrow-left mr-1"></i> Back to Login
                        </a>
                        <button onclick="location.reload()" class="bg-gray-500 text-white px-4 py-2 rounded-md hover:bg-gray-600 transition duration-150 ease-in-out flex items-center text-sm">
                            <i class="fas fa-redo mr-1"></i> Send Another
                        </button>
                    </div>
                </div>
            <?php else: ?>
                <!-- Reset Form -->
                <form class="mt-8 space-y-6" method="POST">
                    <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                    <fieldset <?= $mailReady ? '' : 'disabled' ?>>
                    <div class="bg-white shadow-md rounded-lg p-6 space-y-4">
                        <?php if (!empty($error)): ?>
                            <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-md flex items-center">
                                <i class="fas fa-exclamation-circle mr-2"></i>
                                <?= htmlspecialchars($error) ?>
                            </div>
                        <?php endif; ?>

                        <div class="relative">
                            <label for="email" class="block text-sm font-medium text-gray-700 mb-2">
                                <i class="fas fa-envelope mr-1"></i> Admin Email Address
                            </label>
                            <div class="relative">
                                <i class="fas fa-envelope absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400"></i>
                                <input type="email" name="email" id="email" required 
                                       value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                                       class="pl-10 block w-full border border-gray-300 rounded-md shadow-sm px-3 py-2 focus:outline-none focus:ring-primary focus:border-primary transition duration-200"
                                       placeholder="Enter your admin email">
                            </div>
                            <p class="mt-1 text-xs text-gray-500">
                                Enter the email address associated with your admin account
                            </p>
                        </div>

                        <div>
                            <button type="submit" 
                                    class="group relative w-full flex justify-center py-3 px-4 border border-transparent text-sm font-medium rounded-md text-white bg-primary hover:bg-primary-dark focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-primary transition duration-150 ease-in-out transform hover:scale-105">
                                <span class="absolute left-0 inset-y-0 flex items-center pl-3">
                                    <i class="fas fa-paper-plane group-hover:animate-pulse"></i>
                                </span>
                                Send Reset Link
                            </button>
                        </div>
                    </div>
                    </fieldset>
                </form>

                <!-- Security Information -->
                <div class="bg-blue-50 border border-blue-200 rounded-lg p-4">
                    <div class="flex">
                        <div class="flex-shrink-0">
                            <i class="fas fa-shield-alt text-blue-500 text-lg"></i>
                        </div>
                        <div class="ml-3">
                            <h3 class="text-sm font-medium text-blue-800">Security Information</h3>
                            <div class="mt-2 text-sm text-blue-700">
                                <ul class="space-y-1">
                                    <li>• Reset links expire after 1 hour</li>
                                    <li>• Each link can only be used once</li>
                                    <li>• Limited to 3 attempts per hour per email</li>
                                    <li>• All reset attempts are logged for security</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Help Section -->
                <div class="text-center">
                    <div class="text-sm text-gray-600 space-y-2">
                        <p>
                            <i class="fas fa-question-circle text-gray-400 mr-1"></i>
                            Having trouble? 
                            <a href="mailto:abokor.gg97@gmail.com" class="text-primary hover:text-primary-dark font-medium">
                                Contact Support
                            </a>
                        </p>
                        <p>
                            <a href="admin.php" class="text-primary hover:text-primary-dark text-sm font-medium flex items-center justify-center">
                                <i class="fas fa-arrow-left mr-1"></i> Back to Login
                            </a>
                        </p>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Footer -->
    <footer class="bg-gray-800 text-white py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center">
                <div class="flex items-center justify-center mb-4">
                    <i class="fas fa-heartbeat text-primary text-2xl mr-3"></i>
                    <h3 class="text-lg font-semibold">BloodSave</h3>
                </div>
                <p class="text-gray-300">Secure admin password recovery system</p>
                <div class="mt-4 text-sm text-gray-400">
                    <p>&copy; 2025 BloodSave. All rights reserved.</p>
                </div>
            </div>
        </div>
    </footer>

    <script>
        // Auto-focus email input
        document.addEventListener('DOMContentLoaded', function() {
            const emailInput = document.getElementById('email');
            if (emailInput) {
                emailInput.focus();
            }
        });

        // Form validation
        document.querySelector('form')?.addEventListener('submit', function(e) {
            const email = document.getElementById('email').value.trim();
            
            if (!email) {
                e.preventDefault();
                alert('Please enter your email address.');
                return;
            }
            
            if (!email.includes('@') || !email.includes('.')) {
                e.preventDefault();
                alert('Please enter a valid email address.');
                return;
            }
        });

        // Add loading state to button
        document.querySelector('form')?.addEventListener('submit', function(e) {
            if (e.defaultPrevented) return;
            const button = this.querySelector('button[type="submit"]');
            button.disabled = true;
            button.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Sending...';
        });
    </script>
</body>
</html>
