<?php
session_start();
require_once 'db.php';
require_once 'includes/functions.php';

$token = sanitizeInput($_GET['token'] ?? '');
$message = '';
$error = '';
$success = false;
$token_valid = false;
$token_data = null;

// Validate token
if (!empty($token)) {
    $token_data = validateResetToken($token);
    if ($token_data) {
        $token_valid = true;
    } else {
        $error = 'Invalid or expired reset token. Please request a new password reset.';
    }
} else {
    $error = 'No reset token provided. Please use the link from your email.';
}

// Handle password reset
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $token_valid) {
    requireCsrf();
    $new_password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    // Validate passwords
    if (empty($new_password)) {
        $error = 'Please enter a new password.';
    } elseif (empty($confirm_password)) {
        $error = 'Please confirm your new password.';
    } elseif ($new_password !== $confirm_password) {
        $error = 'Passwords do not match.';
    } else {
        // Check password strength
        $password_errors = validatePasswordStrength($new_password);
        if (!empty($password_errors)) {
            $error = 'Password does not meet requirements: ' . implode(', ', $password_errors);
        } else {
            // Update password
            if (resetActiveAdmin($token_data['email'], $token, $new_password)) {
                
                // Log successful reset
                logPasswordResetAttempt($token_data['email'], getClientIP(), true);
                
                $success = true;
                $message = 'Your password has been successfully updated. You can now login with your new password.';
            } else {
                $error = 'Failed to update password. Please try again or contact support.';
                logPasswordResetAttempt($token_data['email'], getClientIP(), false);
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
    <title>BloodSave - Reset Password</title>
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
                    <i class="fas fa-lock text-white text-2xl"></i>
                </div>
                <h2 class="mt-6 text-center text-3xl font-extrabold text-gray-900">
                    Set New Password
                </h2>
                <p class="mt-2 text-center text-sm text-gray-600">
                    Create a secure password for your admin account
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
                            <h3 class="text-sm font-medium text-green-800">Password Updated Successfully</h3>
                            <div class="mt-2 text-sm text-green-700">
                                <?= htmlspecialchars($message) ?>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mt-6 bg-white rounded-lg p-4 border border-green-200">
                        <h4 class="text-sm font-medium text-green-800 mb-2">
                            <i class="fas fa-info-circle mr-1"></i> Important:
                        </h4>
                        <ul class="text-sm text-green-700 space-y-1 list-disc list-inside">
                            <li>Your password has been securely updated</li>
                            <li>The reset link has been invalidated</li>
                            <li>Please login with your new password</li>
                            <li>Store your password securely</li>
                        </ul>
                    </div>
                    
                    <div class="mt-4 text-center">
                        <a href="admin.php" class="bg-primary text-white px-6 py-3 rounded-md hover:bg-primary-dark transition duration-150 ease-in-out inline-flex items-center">
                            <i class="fas fa-sign-in-alt mr-2"></i> Login Now
                        </a>
                    </div>
                </div>
            <?php elseif (!$token_valid): ?>
                <!-- Invalid Token -->
                <div class="bg-red-50 border border-red-200 rounded-lg p-6">
                    <div class="flex items-center">
                        <div class="flex-shrink-0">
                            <i class="fas fa-exclamation-triangle text-red-500 text-2xl"></i>
                        </div>
                        <div class="ml-3">
                            <h3 class="text-sm font-medium text-red-800">Invalid Reset Link</h3>
                            <div class="mt-2 text-sm text-red-700">
                                <?= htmlspecialchars($error) ?>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mt-6 bg-white rounded-lg p-4 border border-red-200">
                        <h4 class="text-sm font-medium text-red-800 mb-2">
                            <i class="fas fa-info-circle mr-1"></i> Possible reasons:
                        </h4>
                        <ul class="text-sm text-red-700 space-y-1 list-disc list-inside">
                            <li>The reset link has expired (links expire after 1 hour)</li>
                            <li>The link has already been used</li>
                            <li>The link was copied incorrectly</li>
                            <li>The reset request was cancelled</li>
                        </ul>
                    </div>
                    
                    <div class="mt-4 flex justify-center space-x-4">
                        <a href="forgot_password.php" class="bg-primary text-white px-4 py-2 rounded-md hover:bg-primary-dark transition duration-150 ease-in-out flex items-center text-sm">
                            <i class="fas fa-redo mr-1"></i> Request New Reset
                        </a>
                        <a href="admin.php" class="bg-gray-500 text-white px-4 py-2 rounded-md hover:bg-gray-600 transition duration-150 ease-in-out flex items-center text-sm">
                            <i class="fas fa-arrow-left mr-1"></i> Back to Login
                        </a>
                    </div>
                </div>
            <?php else: ?>
                <!-- Reset Form -->
                <form class="mt-8 space-y-6" method="POST">
                    <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                    <div class="bg-white shadow-md rounded-lg p-6 space-y-4">
                        <?php if (!empty($error)): ?>
                            <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-md flex items-center">
                                <i class="fas fa-exclamation-circle mr-2"></i>
                                <?= htmlspecialchars($error) ?>
                            </div>
                        <?php endif; ?>

                        <!-- Email Display -->
                        <div class="bg-blue-50 border border-blue-200 rounded-lg p-4">
                            <div class="flex items-center">
                                <i class="fas fa-user text-blue-500 mr-2"></i>
                                <span class="text-sm font-medium text-blue-800">Resetting password for:</span>
                                <span class="ml-2 text-sm text-blue-700 font-mono"><?= htmlspecialchars($token_data['email']) ?></span>
                            </div>
                        </div>

                        <div class="relative">
                            <label for="password" class="block text-sm font-medium text-gray-700 mb-2">
                                <i class="fas fa-lock mr-1"></i> New Password
                            </label>
                            <div class="relative">
                                <i class="fas fa-lock absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400"></i>
                                <input type="password" name="password" id="password" required 
                                       class="pl-10 pr-10 block w-full border border-gray-300 rounded-md shadow-sm px-3 py-2 focus:outline-none focus:ring-primary focus:border-primary transition duration-200"
                                       placeholder="Enter new password">
                                <button type="button" onclick="togglePassword('password')" class="absolute right-3 top-1/2 transform -translate-y-1/2 text-gray-400 hover:text-gray-600">
                                    <i class="fas fa-eye" id="password-toggle"></i>
                                </button>
                            </div>
                        </div>

                        <div class="relative">
                            <label for="confirm_password" class="block text-sm font-medium text-gray-700 mb-2">
                                <i class="fas fa-lock mr-1"></i> Confirm New Password
                            </label>
                            <div class="relative">
                                <i class="fas fa-lock absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400"></i>
                                <input type="password" name="confirm_password" id="confirm_password" required 
                                       class="pl-10 pr-10 block w-full border border-gray-300 rounded-md shadow-sm px-3 py-2 focus:outline-none focus:ring-primary focus:border-primary transition duration-200"
                                       placeholder="Confirm new password">
                                <button type="button" onclick="togglePassword('confirm_password')" class="absolute right-3 top-1/2 transform -translate-y-1/2 text-gray-400 hover:text-gray-600">
                                    <i class="fas fa-eye" id="confirm_password-toggle"></i>
                                </button>
                            </div>
                        </div>

                        <!-- Password Strength Indicator -->
                        <div class="bg-gray-50 rounded-lg p-4">
                            <h4 class="text-sm font-medium text-gray-700 mb-2">
                                <i class="fas fa-shield-alt mr-1"></i> Password Requirements:
                            </h4>
                            <ul class="text-sm text-gray-600 space-y-1" id="password-requirements">
                                <li id="req-length" class="flex items-center">
                                    <i class="fas fa-times text-red-500 mr-2 w-4"></i>
                                    At least 8 characters long
                                </li>
                                <li id="req-uppercase" class="flex items-center">
                                    <i class="fas fa-times text-red-500 mr-2 w-4"></i>
                                    Contains uppercase letter (A-Z)
                                </li>
                                <li id="req-lowercase" class="flex items-center">
                                    <i class="fas fa-times text-red-500 mr-2 w-4"></i>
                                    Contains lowercase letter (a-z)
                                </li>
                                <li id="req-number" class="flex items-center">
                                    <i class="fas fa-times text-red-500 mr-2 w-4"></i>
                                    Contains number (0-9)
                                </li>
                                <li id="req-special" class="flex items-center">
                                    <i class="fas fa-times text-red-500 mr-2 w-4"></i>
                                    Contains special character (!@#$%^&*)
                                </li>
                                <li id="req-match" class="flex items-center">
                                    <i class="fas fa-times text-red-500 mr-2 w-4"></i>
                                    Passwords match
                                </li>
                            </ul>
                        </div>

                        <div>
                            <button type="submit" id="submit-btn" disabled
                                    class="group relative w-full flex justify-center py-3 px-4 border border-transparent text-sm font-medium rounded-md text-white bg-gray-400 cursor-not-allowed transition duration-150 ease-in-out">
                                <span class="absolute left-0 inset-y-0 flex items-center pl-3">
                                    <i class="fas fa-save"></i>
                                </span>
                                Update Password
                            </button>
                        </div>
                    </div>
                </form>

                <!-- Security Notice -->
                <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4">
                    <div class="flex">
                        <div class="flex-shrink-0">
                            <i class="fas fa-exclamation-triangle text-yellow-500 text-lg"></i>
                        </div>
                        <div class="ml-3">
                            <h3 class="text-sm font-medium text-yellow-800">Security Notice</h3>
                            <div class="mt-2 text-sm text-yellow-700">
                                <ul class="space-y-1">
                                    <li>• This reset link expires in 1 hour</li>
                                    <li>• Choose a strong, unique password</li>
                                    <li>• Don't reuse old passwords</li>
                                    <li>• Keep your password secure and private</li>
                                </ul>
                            </div>
                        </div>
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
                <p class="text-gray-300">Secure password reset system</p>
                <div class="mt-4 text-sm text-gray-400">
                    <p>&copy; 2025 BloodSave. All rights reserved.</p>
                </div>
            </div>
        </div>
    </footer>

    <script>
        function togglePassword(fieldId) {
            const field = document.getElementById(fieldId);
            const toggle = document.getElementById(fieldId + '-toggle');
            
            if (field.type === 'password') {
                field.type = 'text';
                toggle.className = 'fas fa-eye-slash';
            } else {
                field.type = 'password';
                toggle.className = 'fas fa-eye';
            }
        }

        function validatePassword() {
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            const submitBtn = document.getElementById('submit-btn');
            
            // Check requirements
            const requirements = {
                'req-length': password.length >= 8,
                'req-uppercase': /[A-Z]/.test(password),
                'req-lowercase': /[a-z]/.test(password),
                'req-number': /[0-9]/.test(password),
                'req-special': /[^A-Za-z0-9]/.test(password),
                'req-match': password === confirmPassword && password.length > 0
            };
            
            let allValid = true;
            
            // Update UI for each requirement
            Object.keys(requirements).forEach(reqId => {
                const element = document.getElementById(reqId);
                const icon = element.querySelector('i');
                
                if (requirements[reqId]) {
                    icon.className = 'fas fa-check text-green-500 mr-2 w-4';
                    element.classList.add('text-green-600');
                    element.classList.remove('text-gray-600');
                } else {
                    icon.className = 'fas fa-times text-red-500 mr-2 w-4';
                    element.classList.remove('text-green-600');
                    element.classList.add('text-gray-600');
                    allValid = false;
                }
            });
            
            // Enable/disable submit button
            if (allValid) {
                submitBtn.disabled = false;
                submitBtn.className = 'group relative w-full flex justify-center py-3 px-4 border border-transparent text-sm font-medium rounded-md text-white bg-primary hover:bg-primary-dark focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-primary transition duration-150 ease-in-out transform hover:scale-105';
            } else {
                submitBtn.disabled = true;
                submitBtn.className = 'group relative w-full flex justify-center py-3 px-4 border border-transparent text-sm font-medium rounded-md text-white bg-gray-400 cursor-not-allowed transition duration-150 ease-in-out';
            }
        }

        // Add event listeners
        document.addEventListener('DOMContentLoaded', function() {
            const passwordField = document.getElementById('password');
            const confirmPasswordField = document.getElementById('confirm_password');
            
            if (passwordField && confirmPasswordField) {
                passwordField.addEventListener('input', validatePassword);
                confirmPasswordField.addEventListener('input', validatePassword);
                
                // Initial validation
                validatePassword();
            }
        });

        // Form submission with loading state
        document.querySelector('form')?.addEventListener('submit', function() {
            const button = this.querySelector('button[type="submit"]');
            button.disabled = true;
            button.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Updating Password...';
        });
    </script>
</body>
</html>
