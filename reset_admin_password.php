<?php
require_once 'includes/config.php';
require_once 'includes/database.php';

// البيانات الجديدة
$admin_id = 1; // أو أي ID تريد
$new_password = 'Admin@123';

$hashed_password = password_hash($new_password, PASSWORD_DEFAULT);

global $db;

$result = $db->update("UPDATE admin_users SET password = ? WHERE id = ?", 
                      [$hashed_password, $admin_id]);

if ($result) {
    echo "<div style='font-family: Arial; max-width: 500px; margin: 50px auto; padding: 30px; background: #f0fff0; border: 2px solid #198754; border-radius: 15px;'>";
    echo "<h2 style='color: #198754;'>✅ Password Reset Successfully!</h2>";
    echo "<p><strong>New Password:</strong> <code style='background: #f0f0f0; padding: 5px;'>$new_password</code></p>";
    echo "<a href='admin-login.php' style='display: inline-block; background: #198754; color: white; padding: 10px 30px; text-decoration: none; border-radius: 5px;'>Go to Admin Login</a>";
    echo "</div>";
} else {
    echo "<div style='font-family: Arial; max-width: 500px; margin: 50px auto; padding: 30px; background: #fff0f0; border: 2px solid #dc3545; border-radius: 15px;'>";
    echo "<h2 style='color: #dc3545;'>❌ Failed to reset password</h2>";
    echo "<p>Admin ID $admin_id not found.</p>";
    echo "</div>";
}
?>