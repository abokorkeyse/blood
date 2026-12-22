<?php
// Failed messages may contain password reset tokens. Never spool them under the web root.
function sendEmailMultiMethod($to, $subject, $body, $isHTML = true) {
    if (!filter_var($to, FILTER_VALIDATE_EMAIL) || preg_match('/[\r\n]/', $subject)) return false;
    require_once __DIR__ . '/smtp_mailer.php';
    try {
        return sendEmailWithFallback($to, $subject, $body, $isHTML);
    } catch (Throwable $error) {
        error_log('Email delivery failed');
        return false;
    }
}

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
