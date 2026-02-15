<?php
require_once '../includes/config.php';
require_once '../includes/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../login.php');
    exit;
}

$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';
$remember = isset($_POST['remember']);

if (empty($email) || empty($password)) {
    $_SESSION['error'] = 'Email and password are required';
    header('Location: ../login.php');
    exit;
}

global $db;

// Get brand by email
$brand = $db->selectOne("SELECT * FROM brands WHERE email = ?", [$email]);

if (!$brand) {
    $_SESSION['error'] = 'Invalid email or password';
    header('Location: ../login.php');
    exit;
}

// Verify password
if (!password_verify($password, $brand['password'])) {
    $_SESSION['error'] = 'Invalid email or password';
    header('Location: ../login.php');
    exit;
}

// Set session
$_SESSION['brand_id'] = $brand['id'];
$_SESSION['brand_name'] = $brand['name'];
$_SESSION['brand_email'] = $brand['email'];
$_SESSION['logged_in'] = true;

// Remember me functionality
if ($remember) {
    $token = bin2hex(random_bytes(32));
    $expiry = date('Y-m-d H:i:s', strtotime('+30 days'));
    
    // Store token in database
    $db->insert("INSERT INTO remember_tokens (brand_id, token, expires_at) VALUES (?, ?, ?)", 
                [$brand['id'], $token, $expiry]);
    
    // Set cookie
    setcookie('remember_token', $token, time() + (86400 * 30), '/', '', false, true);
}

// Redirect to dashboard
$_SESSION['success'] = 'Welcome back, ' . $brand['name'] . '!';
header('Location: ../dashboard.php');
exit;
?>