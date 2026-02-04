<?php
require_once 'config/database.php';

// Create a fresh password hash for "admin123"
$password = 'admin123';
$hashed_password = password_hash($password, PASSWORD_DEFAULT);

echo "New password hash: " . $hashed_password . "\n";

// Update the admin password in database
$database = new Database();
$db = $database->getConnection();

$query = "UPDATE admins SET password = :password WHERE username = 'admin'";
$stmt = $db->prepare($query);
$stmt->bindParam(":password", $hashed_password);

if ($stmt->execute()) {
    echo "Admin password updated successfully!\n";
    echo "You can now login with:\n";
    echo "Username: admin\n";
    echo "Password: admin123\n";
} else {
    echo "Failed to update password\n";
}

// Verify the hash
if (password_verify('admin123', $hashed_password)) {
    echo "Password verification: SUCCESS\n";
} else {
    echo "Password verification: FAILED\n";
}
?>
