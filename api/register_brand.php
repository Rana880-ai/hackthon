<?php
session_start();
require_once '../includes/database.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

// Get form data
$name = trim($_POST['name'] ?? '');
$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';
$confirm_password = $_POST['confirm_password'] ?? '';
$description = trim($_POST['description'] ?? '');
$category = $_POST['category'] ?? '';
$location = $_POST['location'] ?? '';
$phone = $_POST['phone'] ?? '';
$website_url = trim($_POST['website_url'] ?? '');
$whatsapp_number = $_POST['whatsapp_number'] ?? '';
$established_year = $_POST['established_year'] ?? '';
$facebook_url = $_POST['facebook_url'] ?? '';
$instagram_url = $_POST['instagram_url'] ?? '';

// Validate required fields
$errors = [];

if (empty($name)) {
    $errors[] = 'Brand name is required';
}

if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = 'Valid email is required';
}

if (empty($password) || strlen($password) < 8) {
    $errors[] = 'Password must be at least 8 characters';
}

if ($password !== $confirm_password) {
    $errors[] = 'Passwords do not match';
}

if (empty($description)) {
    $errors[] = 'Brand description is required';
}

if (empty($category)) {
    $errors[] = 'Category is required';
}

if (empty($location)) {
    $errors[] = 'Location is required';
}

if (!empty($errors)) {
    $_SESSION['error'] = implode('<br>', $errors);
    header('Location: ../register.php');
    exit;
}

global $db;

// Check if email already exists
$existing = $db->selectOne("SELECT id FROM brands WHERE email = ?", [$email]);
if ($existing) {
    $_SESSION['error'] = 'Email already registered. Please login.';
    header('Location: ../login.php');
    exit;
}

// Handle logo upload
$logo_path = null;
if (isset($_FILES['logo']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
    $upload_dir = '../assets/uploads/brands/';
    
    if (!file_exists($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }
    
    $file_extension = strtolower(pathinfo($_FILES['logo']['name'], PATHINFO_EXTENSION));
    $filename = uniqid() . '_' . time() . '.' . $file_extension;
    $target_path = $upload_dir . $filename;
    
    $allowed_types = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    if (in_array($file_extension, $allowed_types) && $_FILES['logo']['size'] <= 2 * 1024 * 1024) {
        if (move_uploaded_file($_FILES['logo']['tmp_name'], $target_path)) {
            $logo_path = 'assets/uploads/brands/' . $filename;
        }
    }
}

// Hash password
$hashed_password = password_hash($password, PASSWORD_DEFAULT);

// Insert brand with pending status
$sql = "INSERT INTO brands (
    name, email, password, description, category, location, 
    phone, website_url, whatsapp_number, established_year,
    facebook_url, instagram_url, logo, 
    approval_status, created_at
) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', NOW())";

$brand_id = $db->insert($sql, [
    $name, $email, $hashed_password, $description, $category, $location,
    $phone, $website_url, $whatsapp_number, $established_year,
    $facebook_url, $instagram_url, $logo_path
]);

if ($brand_id) {
    // Send notification to admins about new brand registration
    $admins = $db->select("SELECT id FROM admin_users WHERE is_active = 1");
    foreach ($admins as $admin) {
        $db->insert("INSERT INTO notifications 
                    (admin_id, type, title, message, data, created_at) 
                    VALUES (?, 'brand_registration', 'New Brand Registration', 
                    'A new brand \"' . ? . '\" has registered and needs approval', ?, NOW())",
                    [$admin['id'], $name, json_encode(['brand_id' => $brand_id, 'brand_name' => $name])]);
    }
    
    // Log admin notification
    $db->insert("INSERT INTO admin_logs (admin_id, action, target_type, target_id, details, ip_address) 
                VALUES (NULL, 'new_brand_registration', 'brand', ?, ?, ?)",
                [$brand_id, json_encode(['brand_name' => $name]), $_SERVER['REMOTE_ADDR']]);
    
    // Set session message
    $_SESSION['success'] = 'Registration successful! Your brand is pending approval. You will receive an email once approved.';
    
    // You can also send email notification to the brand owner
    // sendRegistrationEmail($email, $name);
    
    header('Location: ../login.php');
} else {
    $_SESSION['error'] = 'Registration failed. Please try again.';
    header('Location: ../register.php');
}
exit;
?>