<?php
// Copy to config.php locally and set deployment-specific values.
define('APP_NAME', 'BloodSave');
define('APP_VERSION', '3.0.0');
define('APP_URL', 'http://localhost/blood');
define('DB_HOST', 'localhost');
define('DB_USER', 'blood_user');
define('DB_PASS', '');
define('DB_NAME', 'blood_local');
define('ADMIN_USERNAME', 'admin');
define('ADMIN_PASSWORD_HASH', '');
define('SESSION_TIMEOUT', 3600);
define('SMTP_HOST', '');
define('SMTP_PORT', 587);
define('SMTP_USERNAME', '');
define('SMTP_PASSWORD', '');
define('SMTP_ENCRYPTION', 'tls');
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOGIN_TIMEOUT', 900);
define('PAGE_SIZE', 20);
define('DEBUG_MODE', false);
ini_set('display_errors', DEBUG_MODE ? '1' : '0');
