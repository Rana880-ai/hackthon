<?php
require_once 'includes/config.php';
require_once 'includes/database.php';

// بيانات admin الجديدة - غيرها كما تريد
$username = 'superadmin';
$password = 'admin123456';
$email = 'super@egyptianbrands.com';
$full_name = 'Super Administrator';

// تشفير كلمة المرور
$hashed_password = password_hash($password, PASSWORD_DEFAULT);

global $db;

// حذف أي admin سابق بنفس الاسم (اختياري)
$db->delete("DELETE FROM admin_users WHERE username = ?", [$username]);

// إضافة admin جديد
$sql = "INSERT INTO admin_users (username, email, password, full_name, role, is_active) 
        VALUES (?, ?, ?, ?, 'super_admin', 1)";

$result = $db->insert($sql, [$username, $email, $hashed_password, $full_name]);

if ($result) {
    echo "<div style='font-family: Arial; max-width: 500px; margin: 50px auto; padding: 30px; background: #f0fff0; border: 2px solid #198754; border-radius: 15px;'>";
    echo "<h2 style='color: #198754;'>✅ Admin Created Successfully!</h2>";
    echo "<p><strong>Login URL:</strong> <a href='admin-login.php' target='_blank'>admin-login.php</a></p>";
    echo "<hr>";
    echo "<p><strong>Username:</strong> <code style='background: #f0f0f0; padding: 5px;'>$username</code></p>";
    echo "<p><strong>Password:</strong> <code style='background: #f0f0f0; padding: 5px;'>$password</code></p>";
    echo "<p><strong>Email:</strong> $email</p>";
    echo "<hr>";
    echo "<p style='color: #dc3545;'><strong>⚠️ Important:</strong> Please change password after first login!</p>";
    echo "<a href='admin-login.php' style='display: inline-block; background: #198754; color: white; padding: 10px 30px; text-decoration: none; border-radius: 5px;'>Go to Admin Login</a>";
    echo "</div>";
} else {
    echo "<div style='font-family: Arial; max-width: 500px; margin: 50px auto; padding: 30px; background: #fff0f0; border: 2px solid #dc3545; border-radius: 15px;'>";
    echo "<h2 style='color: #dc3545;'>❌ Failed to create admin</h2>";
    echo "<p>Please check your database connection.</p>";
    echo "</div>";
}

// عرض جميع المشرفين الموجودين
echo "<div style='font-family: Arial; max-width: 500px; margin: 20px auto; padding: 20px; background: #f8f9fa; border-radius: 10px;'>";
echo "<h4>Current Admins:</h4>";
$admins = $db->select("SELECT id, username, email, role, is_active FROM admin_users");
if ($admins) {
    echo "<ul>";
    foreach ($admins as $admin) {
        echo "<li>ID: {$admin['id']} - {$admin['username']} ({$admin['email']}) - Role: {$admin['role']} - Active: " . ($admin['is_active'] ? 'Yes' : 'No') . "</li>";
    }
    echo "</ul>";
} else {
    echo "<p>No admins found in database.</p>";
}
echo "</div>";
?>