<?php
// ملف مؤقت لتوليد كلمة مرور مشفرة - احذفه بعد الاستخدام
$password = 'Admin@123';
$hashed = password_hash($password, PASSWORD_DEFAULT);

echo "Password: " . $password . "<br>";
echo "Hashed: " . $hashed . "<br>";
echo "<br>Use this in your SQL: '" . $hashed . "'";
?>