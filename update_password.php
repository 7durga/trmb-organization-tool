<?php
// Generate proper password hash for "admin123"
$password = 'admin123';
$hash = password_hash($password, PASSWORD_DEFAULT);
echo "Copy this hash and replace in database.sql:\n";
echo $hash;
?>
