<?php
// Database configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'egyptian_brands');

// Site configuration
define('SITE_URL', 'http://localhost/hakthon%20project');
define('SITE_NAME', 'Egyptian Brands Platform');

// Start session only if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Error reporting (disable in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);
?>