<?php
$password = 'Admin@123';
$hash = password_hash($password, PASSWORD_DEFAULT);
echo "Password: $password<br>";
echo "Hash: $hash<br>";
echo "<br>Copy this hash to use in SQL: <strong style='background: #f0f0f0; padding: 5px;'>$hash</strong>";
?>