<?php
require_once 'includes/config.php';
require_once 'includes/database.php';

// بيانات admin الجديدة
$username = 'admin';
$password = 'Admin@123';
$email = 'admin@egyptianbrands.com';
$full_name = 'Super Admin';
$hashed_password = password_hash($password, PASSWORD_DEFAULT);

global $db;

// حذف admin القديم إذا وجد
$db->delete("DELETE FROM admin_users WHERE username = ? OR email = ?", [$username, $email]);

// إضافة admin جديد
$sql = "INSERT INTO admin_users (username, email, password, full_name, role) VALUES (?, ?, ?, ?, 'super_admin')";
$result = $db->insert($sql, [$username, $email, $hashed_password, $full_name]);

if ($result) {
    echo "✅ Admin user created successfully!<br>";
    echo "Username: <strong>$username</strong><br>";
    echo "Password: <strong>$password</strong><br>";
    echo "Email: <strong>$email</strong><br>";
    echo "<br><a href='admin-login.php' target='_blank'>Go to Admin Login</a>";
} else {
    echo "❌ Failed to create admin user";
}
?>