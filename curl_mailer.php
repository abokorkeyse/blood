<?php
/**
 * Alternative email sender using cURL for hosting environments
 * that block SMTP but allow HTTP requests
 */

function sendEmailViaCurl($to, $subject, $body, $isHTML = true) {
    // Simple email service using a free API
    // This is a fallback method for restrictive hosting environments
    
    $email_data = [
        'to' => $to,
        'subject' => '[BloodSave] ' . $subject,
        'from' => SMTP_USERNAME,
        'from_name' => 'BloodSave System',
        'html' => $isHTML ? $body : null,
        'text' => $isHTML ? null : $body,
        'timestamp' => time(),
        'domain' => 'sommarket.shop'
    ];
    
    // Log the email attempt
    error_log("Attempting to send email via cURL to: $to");
    
    // For now, we'll simulate the email sending and log it
    // In a real implementation, you would use a service like:
    // - Mailgun API
    // - SendGrid API  
    // - EmailJS
    // - Your own email relay service
    
    $log_entry = [
        'timestamp' => date('Y-m-d H:i:s'),
        'method' => 'curl',
        'to' => $to,
        'subject' => $subject,
        'success' => false,
        'message' => 'cURL email method not fully implemented - would need external email service'
    ];
    
    // Log to file
    $log_file = dirname(__FILE__) . '/logs/email_attempts.log';
    $log_dir = dirname($log_file);
    
    if (!file_exists($log_dir)) {
        mkdir($log_dir, 0755, true);
    }
    
    file_put_contents($log_file, json_encode($log_entry) . PHP_EOL, FILE_APPEND | LOCK_EX);
    
    // Return false for now since this is a placeholder
    return false;
}

/**
 * Enhanced email function with multiple fallback methods
 */
function sendEmailMultiMethod($to, $subject, $body, $isHTML = true) {
    $methods_tried = [];
    
    // Method 1: Try custom SMTP
    try {
        require_once dirname(__FILE__) . '/smtp_mailer.php';
        if (sendSMTPEmail($to, $subject, $body, $isHTML)) {
            error_log("Email sent successfully via custom SMTP to: $to");
            return true;
        }
        $methods_tried[] = 'custom_smtp_failed';
    } catch (Exception $e) {
        $methods_tried[] = 'custom_smtp_error: ' . $e->getMessage();
        error_log("Custom SMTP failed: " . $e->getMessage());
    }
    
    // Method 2: Try PHP mail() function
    if (function_exists('mail')) {
        try {
            $headers = [];
            $headers[] = 'MIME-Version: 1.0';
            $headers[] = $isHTML ? 'Content-type: text/html; charset=UTF-8' : 'Content-type: text/plain; charset=UTF-8';
            $headers[] = 'From: BloodSave System <' . SMTP_USERNAME . '>';
            $headers[] = 'Reply-To: ' . SMTP_USERNAME;
            $headers[] = 'X-Mailer: BloodSave System';
            $headers[] = 'Return-Path: ' . SMTP_USERNAME;
            
            $headerString = implode("\r\n", $headers);
            
            if (mail($to, '[BloodSave] ' . $subject, $body, $headerString)) {
                error_log("Email sent successfully via mail() to: $to");
                return true;
            }
            $methods_tried[] = 'php_mail_failed';
        } catch (Exception $e) {
            $methods_tried[] = 'php_mail_error: ' . $e->getMessage();
            error_log("PHP mail() failed: " . $e->getMessage());
        }
    } else {
        $methods_tried[] = 'php_mail_not_available';
    }
    
    // Method 3: Try cURL method (placeholder)
    try {
        if (sendEmailViaCurl($to, $subject, $body, $isHTML)) {
            error_log("Email sent successfully via cURL to: $to");
            return true;
        }
        $methods_tried[] = 'curl_method_failed';
    } catch (Exception $e) {
        $methods_tried[] = 'curl_method_error: ' . $e->getMessage();
        error_log("cURL method failed: " . $e->getMessage());
    }
    
    // All methods failed
    error_log("All email methods failed for $to. Methods tried: " . implode(', ', $methods_tried));
    
    // Store failed email for retry later
    storePendingEmail($to, $subject, $body, $isHTML, $methods_tried);
    
    return false;
}

/**
 * Store failed emails for later retry
 */
function storePendingEmail($to, $subject, $body, $isHTML, $methods_tried) {
    $pending_email = [
        'to' => $to,
        'subject' => $subject,
        'body' => $body,
        'is_html' => $isHTML,
        'methods_tried' => $methods_tried,
        'created_at' => date('Y-m-d H:i:s'),
        'retry_count' => 0,
        'status' => 'pending'
    ];
    
    $pending_file = dirname(__FILE__) . '/logs/pending_emails.json';
    $pending_dir = dirname($pending_file);
    
    if (!file_exists($pending_dir)) {
        mkdir($pending_dir, 0755, true);
    }
    
    $existing_emails = [];
    if (file_exists($pending_file)) {
        $existing_emails = json_decode(file_get_contents($pending_file), true) ?: [];
    }
    
    $existing_emails[] = $pending_email;
    file_put_contents($pending_file, json_encode($existing_emails, JSON_PRETTY_PRINT));
    
    error_log("Stored pending email for later retry: $to");
}

/**
 * Simple email template for password reset
 */
function createSimplePasswordResetEmail($reset_link) {
    return "
    <html>
    <body style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px;'>
        <div style='background: #FB8500; color: white; padding: 20px; text-align: center; border-radius: 5px;'>
            <h1>🩸 BloodSave</h1>
            <h2>Password Reset Request</h2>
        </div>
        
        <div style='padding: 30px; background: #f9f9f9; border-radius: 5px; margin-top: 10px;'>
            <p>Hello Administrator,</p>
            
            <p>You requested a password reset for your BloodSave admin account.</p>
            
            <div style='text-align: center; margin: 30px 0;'>
                <a href='$reset_link' style='background: #FB8500; color: white; padding: 15px 30px; text-decoration: none; border-radius: 5px; display: inline-block; font-weight: bold;'>
                    Reset Password
                </a>
            </div>
            
            <p>Or copy this link: <br><strong>$reset_link</strong></p>
            
            <div style='background: #fff3cd; border: 1px solid #ffeaa7; padding: 15px; border-radius: 5px; margin: 20px 0;'>
                <strong>⚠️ Security Notice:</strong>
                <ul>
                    <li>This link expires in 1 hour</li>
                    <li>Can only be used once</li>
                    <li>If you didn't request this, ignore this email</li>
                </ul>
            </div>
            
            <p>Best regards,<br><strong>BloodSave Team</strong></p>
        </div>
        
        <div style='text-align: center; margin-top: 20px; color: #666; font-size: 12px;'>
            <p>© 2025 BloodSave System. All rights reserved.</p>
        </div>
    </body>
    </html>
    ";
}
?>
