<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Database configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'stayfit');

$mysqli = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if ($mysqli->connect_errno) {
    die('Database connection failed: ' . $mysqli->connect_error);
}
$mysqli->set_charset('utf8mb4');

// General settings
date_default_timezone_set('Asia/Kolkata');

define('SITE_NAME', 'StayFit');
// Adjust BASE_URL if your folder name or path is different
define('BASE_URL', 'http://localhost/OFDTS/stayfit/');

// Development error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);
