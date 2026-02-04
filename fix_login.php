<!DOCTYPE html>
<html>
<head>
    <title>Fix Admin Password</title>
</head>
<body>
    <h2>Admin Password Fix</h2>
    
    <?php
    if ($_SERVER['REQUEST_METHOD'] == 'POST') {
        require_once 'config/database.php';
        
        $database = new Database();
        $db = $database->getConnection();
        
        // Create proper hash for admin123
        $password = 'admin123';
        $hash = password_hash($password, PASSWORD_DEFAULT);
        
        // Update database
        $query = "UPDATE admins SET password = :password WHERE username = 'admin'";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':password', $hash);
        
        if ($stmt->execute()) {
            echo "<h3 style='color: green;'>Password updated successfully!</h3>";
            echo "<p>You can now login with:</p>";
            echo "<p><strong>Username:</strong> admin</p>";
            echo "<p><strong>Password:</strong> admin123</p>";
            echo "<p><a href='index.php'>Go to Login</a></p>";
        } else {
            echo "<h3 style='color: red;'>Failed to update password</h3>";
        }
    } else {
    ?>
    
    <form method="POST">
        <p>Click the button below to fix the admin password:</p>
        <button type="submit">Fix Admin Password</button>
    </form>
    
    <?php } ?>
</body>
</html>
