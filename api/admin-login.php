<?php
session_start();
require_once '../includes/database.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';
$remember = isset($_POST['remember']);

if (empty($username) || empty($password)) {
    $_SESSION['error'] = 'Username and password are required';
    header('Location: ../admin-login.php');
    exit;
}

global $db;

// Get admin by username or email
$admin = $db->selectOne("SELECT * FROM admin_users WHERE (username = ? OR email = ?) AND is_active = 1", 
                        [$username, $username]);

if (!$admin) {
    $_SESSION['error'] = 'Invalid credentials';
    header('Location: ../admin-login.php');
    exit;
}

// Verify password
if (!password_verify($password, $admin['password'])) {
    // Log failed attempt
    $db->insert("INSERT INTO admin_logs (admin_id, action, details, ip_address) 
                VALUES (?, 'failed_login', ?, ?)",
                [$admin['id'], json_encode(['username' => $username]), $_SERVER['REMOTE_ADDR']]);
    
    $_SESSION['error'] = 'Invalid credentials';
    header('Location: ../admin-login.php');
    exit;
}

// Set session
$_SESSION['admin_id'] = $admin['id'];
$_SESSION['admin_username'] = $admin['username'];
$_SESSION['admin_role'] = $admin['role'];
$_SESSION['admin_name'] = $admin['full_name'];

// Update last login
$db->update("UPDATE admin_users SET last_login = NOW(), last_ip = ? WHERE id = ?", 
            [$_SERVER['REMOTE_ADDR'], $admin['id']]);

// Log successful login
$db->insert("INSERT INTO admin_logs (admin_id, action, ip_address, user_agent) 
            VALUES (?, 'login', ?, ?)",
            [$admin['id'], $_SERVER['REMOTE_ADDR'], $_SERVER['HTTP_USER_AGENT'] ?? '']);

// Remember me
if ($remember) {
    $token = bin2hex(random_bytes(32));
    $expires = date('Y-m-d H:i:s', strtotime('+30 days'));
    
    $db->update("UPDATE admin_users SET remember_token = ?, remember_expires = ? WHERE id = ?", 
                [$token, $expires, $admin['id']]);
    
    setcookie('admin_remember', $token, time() + (86400 * 30), '/', '', false, true);
}

$_SESSION['success'] = 'Welcome back, ' . $admin['full_name'] . '!';
header('Location: ../admin-dashboard.php');
exit;
?>