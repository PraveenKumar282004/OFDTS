<?php
// Site Configuration
define('SITE_NAME', 'StayFit');
define('SITE_URL', 'http://localhost/OFDTS');
define('SITE_EMAIL', 'support@stayfit.com');

// Database Configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'stayfit_db');
define('DB_USER', 'root');
define('DB_PASS', '');

// Security
define('ENCRYPTION_KEY', 'your-secret-encryption-key-32-chars');
define('JWT_SECRET', 'your-jwt-secret-key-32-chars-minimum');

// Email Configuration
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USER', 'your-email@gmail.com');
define('SMTP_PASS', 'your-app-password');
define('SMTP_ENCRYPTION', 'tls');

// Payment Gateway Configuration
define('RAZORPAY_KEY_ID', 'rzp_test_XXXXXXXXXXXXXXXX');
define('RAZORPAY_KEY_SECRET', 'your-razorpay-secret');

define('STRIPE_PUBLISHABLE', 'pk_test_XXXXXXXXXXXXXXXX');
define('STRIPE_SECRET', 'sk_test_XXXXXXXXXXXXXXXX');

// File Upload Configuration
define('UPLOAD_PATH', 'uploads/');
define('MAX_FILE_SIZE', 5 * 1024 * 1024); // 5MB
define('ALLOWED_IMAGE_TYPES', ['jpg', 'jpeg', 'png', 'gif']);

// Session Configuration
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_only_cookies', 1);
    ini_set('session.cookie_secure', 0); // Set to 1 for HTTPS
    ini_set('session.gc_maxlifetime', 3600); // 1 hour
}

// Error Reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Timezone
date_default_timezone_set('Asia/Kolkata');

// Include Functions
require_once 'functions.php';
?>
