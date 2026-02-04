<?php
require_once '../config/database.php';

// Check if admin is logged in
if (!isLoggedIn() || !isAdmin()) {
    redirect('../index.php');
}

$database = new Database();
$db = $database->getConnection();

// Handle employee operations
$message = '';
$error = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['add_employee'])) {
        $username = sanitize($_POST['username']);
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $full_name = sanitize($_POST['full_name']);
        $email = sanitize($_POST['email']);
        $phone = sanitize($_POST['phone']);
        
        // Check if username already exists
        $check_query = "SELECT id FROM employees WHERE username = :username OR email = :email";
        $stmt = $db->prepare($check_query);
        $stmt->bindParam(":username", $username);
        $stmt->bindParam(":email", $email);
        $stmt->execute();
        
        if ($stmt->rowCount() > 0) {
            $error = "Username or email already exists";
        } else {
            $query = "INSERT INTO employees (username, password, full_name, email, phone, created_by) 
                     VALUES (:username, :password, :full_name, :email, :phone, :created_by)";
            $stmt = $db->prepare($query);
            $stmt->bindParam(":username", $username);
            $stmt->bindParam(":password", $password);
            $stmt->bindParam(":full_name", $full_name);
            $stmt->bindParam(":email", $email);
            $stmt->bindParam(":phone", $phone);
            $stmt->bindParam(":created_by", $_SESSION['user_id']);
            
            if ($stmt->execute()) {
                $message = "Employee added successfully";
            } else {
                $error = "Failed to add employee";
            }
        }
    }
    
    if (isset($_POST['toggle_status'])) {
        $employee_id = $_POST['employee_id'];
        $is_active = $_POST['is_active'];
        
        $query = "UPDATE employees SET is_active = :is_active WHERE id = :id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(":is_active", $is_active);
        $stmt->bindParam(":id", $employee_id);
        
        if ($stmt->execute()) {
            $message = "Employee status updated successfully";
        } else {
            $error = "Failed to update employee status";
        }
    }
    
    if (isset($_POST['delete_employee'])) {
        $employee_id = $_POST['employee_id'];
        
        // Check if employee has assigned profiles
        $check_query = "SELECT COUNT(*) as count FROM profile_assignments WHERE employee_id = :id";
        $stmt = $db->prepare($check_query);
        $stmt->bindParam(":id", $employee_id);
        $stmt->execute();
        $count = $stmt->fetch()['count'];
        
        if ($count > 0) {
            $error = "Cannot delete employee. Employee has assigned profiles.";
        } else {
            $query = "DELETE FROM employees WHERE id = :id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(":id", $employee_id);
            
            if ($stmt->execute()) {
                $message = "Employee deleted successfully";
            } else {
                $error = "Failed to delete employee";
            }
        }
    }
}

// Get all employees
$query = "SELECT * FROM employees ORDER BY created_at DESC";
$stmt = $db->prepare($query);
$stmt->execute();
$employees = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Employee Management - Admin Panel</title>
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
        .employee-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s ease;
        }
        .employee-card:hover {
            transform: translateY(-3px);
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
                            <a class="nav-link active" href="employees.php">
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
                            <a class="nav-link" href="admin_management.php">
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
                        <h2><i class="fas fa-users"></i> Employee Management</h2>
                        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addEmployeeModal">
                            <i class="fas fa-plus"></i> Add Employee
                        </button>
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
                    
                    <!-- Employees List -->
                    <div class="row">
                        <?php if (count($employees) > 0): ?>
                            <?php foreach ($employees as $employee): ?>
                                <div class="col-md-6 col-lg-4">
                                    <div class="employee-card">
                                        <div class="d-flex justify-content-between align-items-start mb-3">
                                            <div>
                                                <h5 class="mb-1"><?php echo htmlspecialchars($employee['full_name']); ?></h5>
                                                <small class="text-muted">@<?php echo htmlspecialchars($employee['username']); ?></small>
                                            </div>
                                            <span class="status-badge <?php echo $employee['is_active'] ? 'bg-success' : 'bg-danger'; ?> text-white">
                                                <?php echo $employee['is_active'] ? 'Active' : 'Inactive'; ?>
                                            </span>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <p class="mb-1"><i class="fas fa-envelope text-muted"></i> <?php echo htmlspecialchars($employee['email']); ?></p>
                                            <p class="mb-1"><i class="fas fa-phone text-muted"></i> <?php echo htmlspecialchars($employee['phone']); ?></p>
                                            <p class="mb-0"><i class="fas fa-calendar text-muted"></i> Joined: <?php echo date('M d, Y', strtotime($employee['created_at'])); ?></p>
                                        </div>
                                        
                                        <div class="d-flex gap-2">
                                            <form method="POST" style="display: inline;">
                                                <input type="hidden" name="employee_id" value="<?php echo $employee['id']; ?>">
                                                <input type="hidden" name="is_active" value="<?php echo $employee['is_active'] ? 0 : 1; ?>">
                                                <button type="submit" name="toggle_status" class="btn btn-sm <?php echo $employee['is_active'] ? 'btn-warning' : 'btn-success'; ?>">
                                                    <i class="fas fa-<?php echo $employee['is_active'] ? 'pause' : 'play'; ?>"></i> 
                                                    <?php echo $employee['is_active'] ? 'Deactivate' : 'Activate'; ?>
                                                </button>
                                            </form>
                                            
                                            <form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this employee?');">
                                                <input type="hidden" name="employee_id" value="<?php echo $employee['id']; ?>">
                                                <button type="submit" name="delete_employee" class="btn btn-sm btn-danger">
                                                    <i class="fas fa-trash"></i> Delete
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="col-12">
                                <div class="text-center py-5">
                                    <i class="fas fa-users fa-3x text-muted mb-3"></i>
                                    <h4 class="text-muted">No employees found</h4>
                                    <p class="text-muted">Add your first employee to get started</p>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Add Employee Modal -->
    <div class="modal fade" id="addEmployeeModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-user-plus"></i> Add New Employee</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="username" class="form-label">Username</label>
                            <input type="text" class="form-control" id="username" name="username" required>
                        </div>
                        <div class="mb-3">
                            <label for="password" class="form-label">Password</label>
                            <input type="password" class="form-control" id="password" name="password" required>
                        </div>
                        <div class="mb-3">
                            <label for="full_name" class="form-label">Full Name</label>
                            <input type="text" class="form-control" id="full_name" name="full_name" required>
                        </div>
                        <div class="mb-3">
                            <label for="email" class="form-label">Email</label>
                            <input type="email" class="form-control" id="email" name="email" required>
                        </div>
                        <div class="mb-3">
                            <label for="phone" class="form-label">Phone Number</label>
                            <input type="tel" class="form-control" id="phone" name="phone" pattern="[0-9]{10}" required>
                            <small class="text-muted">10-digit phone number</small>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="add_employee" class="btn btn-primary">
                            <i class="fas fa-save"></i> Add Employee
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
