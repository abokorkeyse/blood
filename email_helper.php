<?php
/**
 * Enhanced Email Helper with SMTP Support
 * This file provides better email delivery using SMTP
 */

function sendEnhancedEmail($to, $subject, $body, $isHTML = true) {
    // Email headers for SMTP-like delivery
    $headers = array();
    
    // Set content type
    if ($isHTML) {
        $headers[] = 'MIME-Version: 1.0';
        $headers[] = 'Content-type: text/html; charset=UTF-8';
    } else {
        $headers[] = 'Content-type: text/plain; charset=UTF-8';
    }
    
    // Set sender information
    $headers[] = 'From: BloodSave System <' . SMTP_USERNAME . '>';
    $headers[] = 'Reply-To: ' . SMTP_USERNAME;
    $headers[] = 'Return-Path: ' . SMTP_USERNAME;
    $headers[] = 'X-Mailer: BloodSave v3.0';
    $headers[] = 'X-Priority: 1';
    $headers[] = 'X-MSMail-Priority: High';
    
    // Additional headers for better delivery
    $headers[] = 'Message-ID: <' . time() . '.' . uniqid() . '@sommarket.shop>';
    $headers[] = 'Date: ' . date('r');
    
    // Convert headers array to string
    $header_string = implode("\r\n", $headers);
    
    // Enhanced subject with priority
    $enhanced_subject = '[BloodSave] ' . $subject;
    
    // Try to send email
    $sent = mail($to, $enhanced_subject, $body, $header_string);
    
    // Log email attempt
    error_log("Email attempt to $to: " . ($sent ? 'SUCCESS' : 'FAILED'));
    
    return $sent;
}

function sendPasswordResetEmailEnhanced($email, $token) {
    $reset_link = rtrim(APP_URL, '/') . '/reset_password.php?token=' . rawurlencode($token);
    $support_email = SMTP_USERNAME;
    
    $subject = "Password Reset Request - Action Required";
    
    $body = "
    <!DOCTYPE html>
    <html lang='en'>
    <head>
        <meta charset='UTF-8'>
        <meta name='viewport' content='width=device-width, initial-scale=1.0'>
        <title>BloodSave Password Reset</title>
        <style>
            * { margin: 0; padding: 0; box-sizing: border-box; }
            body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Arial, sans-serif; line-height: 1.6; color: #333; background-color: #f4f4f4; }
            .container { max-width: 600px; margin: 0 auto; background-color: #ffffff; }
            .header { background: linear-gradient(135deg, #FB8500 0%, #E07E00 100%); color: white; padding: 30px 20px; text-align: center; }
            .header h1 { font-size: 28px; margin-bottom: 10px; }
            .header .icon { font-size: 48px; margin-bottom: 15px; }
            .content { padding: 40px 30px; }
            .content h2 { color: #333; margin-bottom: 20px; font-size: 24px; }
            .content p { margin-bottom: 15px; color: #666; }
            .button-container { text-align: center; margin: 30px 0; }
            .button { display: inline-block; background: linear-gradient(135deg, #FB8500 0%, #E07E00 100%); color: white; padding: 15px 30px; text-decoration: none; border-radius: 8px; font-weight: bold; font-size: 16px; box-shadow: 0 4px 12px rgba(251, 133, 0, 0.3); transition: transform 0.2s; }
            .button:hover { transform: translateY(-2px); box-shadow: 0 6px 20px rgba(251, 133, 0, 0.4); }
            .link-box { background-color: #f8f9fa; border: 1px solid #dee2e6; border-radius: 6px; padding: 15px; margin: 20px 0; word-break: break-all; font-family: monospace; font-size: 14px; }
            .warning { background-color: #fff3cd; border: 1px solid #ffeaa7; border-radius: 8px; padding: 20px; margin: 25px 0; }
            .warning-title { color: #856404; font-weight: bold; margin-bottom: 10px; }
            .warning ul { margin-left: 20px; color: #856404; }
            .warning li { margin-bottom: 5px; }
            .footer { background-color: #f8f9fa; padding: 30px 20px; text-align: center; border-top: 1px solid #dee2e6; }
            .footer p { color: #6c757d; font-size: 14px; margin-bottom: 10px; }
            .security-info { background-color: #e3f2fd; border-left: 4px solid #2196f3; padding: 20px; margin: 20px 0; }
            .security-info h3 { color: #1976d2; margin-bottom: 10px; }
            .security-info ul { color: #1565c0; margin-left: 20px; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <div class='icon'>🩸</div>
                <h1>BloodSave</h1>
                <p>Admin Password Reset</p>
            </div>
            
            <div class='content'>
                <h2>Password Reset Requested</h2>
                
                <p>Hello Administrator,</p>
                
                <p>We received a request to reset your admin password for the BloodSave system. If you made this request, please click the button below to securely reset your password:</p>
                
                <div class='button-container'>
                    <a href='{$reset_link}' class='button' style='color: white; text-decoration: none;'>
                        🔐 Reset My Password
                    </a>
                </div>
                
                <p><strong>Can't click the button?</strong> Copy and paste this secure link into your browser:</p>
                <div class='link-box'>{$reset_link}</div>
                
                <div class='warning'>
                    <div class='warning-title'>⚠️ Important Security Information</div>
                    <ul>
                        <li><strong>This link expires in 1 hour</strong> for your security</li>
                        <li><strong>This link can only be used once</strong></li>
                        <li><strong>If you didn't request this reset, please ignore this email</strong></li>
                        <li><strong>Never share this link with anyone</strong></li>
                        <li>The link is unique and secure - only you can use it</li>
                    </ul>
                </div>
                
                <div class='security-info'>
                    <h3>🛡️ Your Account Security</h3>
                    <ul>
                        <li>All password reset attempts are logged</li>
                        <li>You'll be prompted to create a strong password</li>
                        <li>Your new password will be securely encrypted</li>
                        <li>You can login immediately after resetting</li>
                    </ul>
                </div>
                
                <p>If you have any questions or concerns about this password reset request, please contact our support team immediately.</p>
                
                <p>Best regards,<br>
                <strong>The BloodSave Team</strong><br>
                <em>Connecting donors, saving lives</em></p>
            </div>
            
            <div class='footer'>
                <p><strong>This is an automated security message.</strong></p>
                <p>Please do not reply to this email. For support, contact: {$support_email}</p>
                <p>© 2025 BloodSave System. All rights reserved.</p>
                <p style='font-size: 12px; color: #999;'>
                    This email was sent to {$email} because a password reset was requested for your admin account.
                </p>
            </div>
        </div>
    </body>
    </html>
    ";
    
    return sendEnhancedEmail($email, $subject, $body, true);
}

function validateEmailDelivery($email) {
    // Basic email validation
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return false;
    }
    
    // Check if domain exists (basic DNS check)
    $domain = substr(strrchr($email, '@'), 1);
    return checkdnsrr($domain, 'MX') || checkdnsrr($domain, 'A');
}

function logEmailAttempt($to, $subject, $success, $error_message = '') {
    $log_entry = [
        'timestamp' => date('Y-m-d H:i:s'),
        'to' => $to,
        'subject' => $subject,
        'success' => $success ? 'YES' : 'NO',
        'error' => $error_message,
        'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown'
    ];
    
    $log_line = json_encode($log_entry) . PHP_EOL;
    file_put_contents('logs/email.log', $log_line, FILE_APPEND | LOCK_EX);
}

// Test email function for debugging
function sendTestEmail($to = null) {
    $test_email = $to ?: SMTP_USERNAME;
    
    $subject = "BloodSave Email System Test";
    $body = "
    <html>
    <body style='font-family: Arial, sans-serif;'>
        <h2 style='color: #FB8500;'>🩸 BloodSave Email Test</h2>
        <p>This is a test email to verify that the email system is working correctly.</p>
        <p><strong>Test Details:</strong></p>
        <ul>
            <li>Timestamp: " . date('Y-m-d H:i:s') . "</li>
            <li>Server: " . ($_SERVER['SERVER_NAME'] ?? 'Unknown') . "</li>
            <li>PHP Version: " . phpversion() . "</li>
        </ul>
        <p>If you received this email, the system is working correctly!</p>
        <hr>
        <p style='font-size: 12px; color: #666;'>BloodSave System - Email Test</p>
    </body>
    </html>
    ";
    
    $result = sendEnhancedEmail($test_email, $subject, $body, true);
    logEmailAttempt($test_email, $subject, $result);
    
    return $result;
}
?>
