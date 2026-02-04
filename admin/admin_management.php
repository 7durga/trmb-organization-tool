<?php
require_once '../config/database.php';

// Check if admin is logged in
if (!isLoggedIn() || !isAdmin()) {
    redirect('../index.php');
}

$database = new Database();
$db = $database->getConnection();

$message = '';
$error = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['toggle_admin_status'])) {
        $admin_id = $_POST['admin_id'];
        
        // Don't allow admin to deactivate themselves
        if ($admin_id == $_SESSION['user_id']) {
            $error = "You cannot deactivate your own account";
        } else {
            $query = "UPDATE admins SET is_active = NOT is_active WHERE id = :id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(":id", $admin_id);
            
            if ($stmt->execute()) {
                $message = "Admin status updated successfully";
            } else {
                $error = "Failed to update admin status";
            }
        }
    }
    
    if (isset($_POST['delete_admin'])) {
        $admin_id = $_POST['admin_id'];
        
        // Don't allow admin to delete themselves
        if ($admin_id == $_SESSION['user_id']) {
            $error = "You cannot delete your own account";
        } else {
            // Check if admin has created employees
            $check_query = "SELECT COUNT(*) as count FROM employees WHERE created_by = :admin_id";
            $stmt = $db->prepare($check_query);
            $stmt->bindParam(":admin_id", $admin_id);
            $stmt->execute();
            $count = $stmt->fetch()['count'];
            
            if ($count > 0) {
                $error = "Cannot delete admin. Admin has created employees.";
            } else {
                $query = "DELETE FROM admins WHERE id = :id";
                $stmt = $db->prepare($query);
                $stmt->bindParam(":id", $admin_id);
                
                if ($stmt->execute()) {
                    $message = "Admin deleted successfully";
                } else {
                    $error = "Failed to delete admin";
                }
            }
        }
    }
    
    if (isset($_POST['reset_password'])) {
        $admin_id = $_POST['admin_id'];
        $new_password = $_POST['new_password'];
        
        if (strlen($new_password) < 6) {
            $error = "Password must be at least 6 characters long";
        } else {
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            
            $query = "UPDATE admins SET password = :password WHERE id = :id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(":password", $hashed_password);
            $stmt->bindParam(":id", $admin_id);
            
            if ($stmt->execute()) {
                $message = "Password reset successfully";
            } else {
                $error = "Failed to reset password";
            }
        }
    }
}

// Get all admins
$query = "SELECT id, username, email, created_at, 
         CASE WHEN id = :current_admin_id THEN 'current' ELSE 'other' END as admin_type
         FROM admins 
         ORDER BY created_at DESC";
$stmt = $db->prepare($query);
$stmt->bindParam(":current_admin_id", $_SESSION['user_id']);
$stmt->execute();
$admins = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Management - Admin Panel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .sidebar {
            min-height: 100vh;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        .sidebar .nav-link {
            color: rgba(255, 255, 255, 0.8);
            padding: 12px 20px;
            border-radius: 8px;
            margin: 5px 10px;
        }
        .sidebar .nav-link:hover,
        .sidebar .nav-link.active {
            background: rgba(255, 255, 255, 0.2);
            color: white;
        }
        .main-content {
            background: #f8f9fa;
            min-height: 100vh;
        }
        .admin-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s ease;
        }
        .admin-card:hover {
            transform: translateY(-3px);
        }
        .admin-card.current-admin {
            border-left: 4px solid #28a745;
            background: #f8fff9;
        }
        .status-badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-3 col-lg-2 p-0 sidebar">
                <div class="p-3">
                    <h4 class="text-white"><i class="fas fa-building"></i> Admin Panel</h4>
                    <hr class="text-white">
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link" href="dashboard.php">
                                <i class="fas fa-tachometer-alt"></i> Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="employees.php">
                                <i class="fas fa-users"></i> Employees
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="profiles.php">
                                <i class="fas fa-user-tie"></i> Profiles
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="assignments.php">
                                <i class="fas fa-clipboard-list"></i> Assignments
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="reminders.php">
                                <i class="fas fa-bell"></i> Reminders
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="castes.php">
                                <i class="fas fa-list"></i> Caste Management
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link active" href="admin_management.php">
                                <i class="fas fa-user-shield"></i> Admin Management
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="../logout.php">
                                <i class="fas fa-sign-out-alt"></i> Logout
                            </a>
                        </li>
                    </ul>
                </div>
            </div>
            
            <!-- Main Content -->
            <div class="col-md-9 col-lg-10 main-content">
                <div class="p-4">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h2><i class="fas fa-user-shield"></i> Admin Management</h2>
                        <a href="register.php" class="btn btn-primary">
                            <i class="fas fa-user-plus"></i> Add New Admin
                        </a>
                    </div>
                    
                    <?php if ($message): ?>
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <i class="fas fa-check-circle"></i> <?php echo $message; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($error): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Admins List -->
                    <div class="row">
                        <?php if (count($admins) > 0): ?>
                            <?php foreach ($admins as $admin): ?>
                                <div class="col-md-6 col-lg-4">
                                    <div class="admin-card <?php echo $admin['admin_type'] == 'current' ? 'current-admin' : ''; ?>">
                                        <div class="d-flex justify-content-between align-items-start mb-3">
                                            <div>
                                                <h5 class="mb-1">
                                                    <?php echo htmlspecialchars($admin['username']); ?>
                                                    <?php if ($admin['admin_type'] == 'current'): ?>
                                                        <span class="badge bg-success">You</span>
                                                    <?php endif; ?>
                                                </h5>
                                                <small class="text-muted"><?php echo htmlspecialchars($admin['email']); ?></small>
                                            </div>
                                            <span class="status-badge bg-success text-white">
                                                <i class="fas fa-check-circle"></i> Active
                                            </span>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <p class="mb-1"><i class="fas fa-calendar text-muted"></i> Joined: <?php echo date('M d, Y', strtotime($admin['created_at'])); ?></p>
                                            <p class="mb-0"><i class="fas fa-user-shield text-muted"></i> Administrator</p>
                                        </div>
                                        
                                        <div class="d-flex gap-2 flex-wrap">
                                            <?php if ($admin['admin_type'] != 'current'): ?>
                                                <button class="btn btn-sm btn-warning" data-bs-toggle="modal" data-bs-target="#resetPasswordModal<?php echo $admin['id']; ?>">
                                                    <i class="fas fa-key"></i> Reset Password
                                                </button>
                                                
                                                <form method="POST" style="display: inline;">
                                                    <input type="hidden" name="admin_id" value="<?php echo $admin['id']; ?>">
                                                    <button type="submit" name="delete_admin" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure you want to delete this admin?');">
                                                        <i class="fas fa-trash"></i> Delete
                                                    </button>
                                                </form>
                                            <?php else: ?>
                                                <span class="badge bg-info">Current Admin</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- Reset Password Modal -->
                                <?php if ($admin['admin_type'] != 'current'): ?>
                                <div class="modal fade" id="resetPasswordModal<?php echo $admin['id']; ?>" tabindex="-1">
                                    <div class="modal-dialog">
                                        <div class="modal-content">
                                            <div class="modal-header">
                                                <h5 class="modal-title">
                                                    <i class="fas fa-key"></i> Reset Password
                                                </h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                            </div>
                                            <form method="POST">
                                                <div class="modal-body">
                                                    <input type="hidden" name="admin_id" value="<?php echo $admin['id']; ?>">
                                                    <p class="text-muted">Reset password for: <strong><?php echo htmlspecialchars($admin['username']); ?></strong></p>
                                                    
                                                    <div class="mb-3">
                                                        <label for="new_password<?php echo $admin['id']; ?>" class="form-label">New Password</label>
                                                        <input type="password" class="form-control" id="new_password<?php echo $admin['id']; ?>" name="new_password" required minlength="6">
                                                        <small class="text-muted">Minimum 6 characters</small>
                                                    </div>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                    <button type="submit" name="reset_password" class="btn btn-warning">
                                                        <i class="fas fa-key"></i> Reset Password
                                                    </button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="col-12">
                                <div class="text-center py-5">
                                    <i class="fas fa-user-shield fa-3x text-muted mb-3"></i>
                                    <h4 class="text-muted">No admins found</h4>
                                    <p class="text-muted">This shouldn't happen since you're logged in as admin!</p>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
