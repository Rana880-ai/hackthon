<?php
require_once '../includes/config.php';

// Clear session
$_SESSION = array();

// Destroy session cookie
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Clear remember me cookie
if (isset($_COOKIE['remember_token'])) {
    setcookie('remember_token', '', time() - 3600, '/');
    
    // Remove token from database
    require_once '../includes/database.php';
    global $db;
    $db->delete("DELETE FROM remember_tokens WHERE token = ?", [$_COOKIE['remember_token']]);
}

// Destroy session
session_destroy();

// Redirect to login
header('Location: ../login.php');
exit;
?>