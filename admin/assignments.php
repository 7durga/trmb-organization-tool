<?php
require_once '../config/database.php';

// Check if admin is logged in
if (!isLoggedIn() || !isAdmin()) {
    redirect('../index.php');
}

$database = new Database();
$db = $database->getConnection();

// Handle assignment operations
$message = '';
$error = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['assign_profile'])) {
        $profile_id = $_POST['profile_id'];
        $employee_id = $_POST['employee_id'];
        $start_date = $_POST['start_date'];
        $end_date = $_POST['end_date'];
        $assigned_by = $_SESSION['user_id'];
        
        // Validate dates
        if (strtotime($start_date) >= strtotime($end_date)) {
            $error = "End date must be after start date";
        } else {
            // Check if profile is already assigned to this employee in the same period
            $check_query = "SELECT id FROM profile_assignments 
                           WHERE profile_id = :profile_id AND employee_id = :employee_id 
                           AND ((start_date <= :start_date AND end_date >= :start_date) 
                           OR (start_date <= :end_date AND end_date >= :end_date))";
            $stmt = $db->prepare($check_query);
            $stmt->bindParam(":profile_id", $profile_id);
            $stmt->bindParam(":employee_id", $employee_id);
            $stmt->bindParam(":start_date", $start_date);
            $stmt->bindParam(":end_date", $end_date);
            $stmt->execute();
            
            if ($stmt->rowCount() > 0) {
                $error = "Profile is already assigned to this employee for the selected period";
            } else {
                $query = "INSERT INTO profile_assignments (profile_id, employee_id, start_date, end_date, assigned_by) 
                         VALUES (:profile_id, :employee_id, :start_date, :end_date, :assigned_by)";
                $stmt = $db->prepare($query);
                $stmt->bindParam(":profile_id", $profile_id);
                $stmt->bindParam(":employee_id", $employee_id);
                $stmt->bindParam(":start_date", $start_date);
                $stmt->bindParam(":end_date", $end_date);
                $stmt->bindParam(":assigned_by", $assigned_by);
                
                if ($stmt->execute()) {
                    $message = "Profile assigned successfully";
                } else {
                    $error = "Failed to assign profile";
                }
            }
        }
    }
    
    if (isset($_POST['delete_assignment'])) {
        $assignment_id = $_POST['assignment_id'];
        
        $query = "DELETE FROM profile_assignments WHERE id = :id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(":id", $assignment_id);
        
        if ($stmt->execute()) {
            $message = "Assignment deleted successfully";
        } else {
            $error = "Failed to delete assignment";
        }
    }
}

// Get all assignments
$query = "SELECT pa.*, p.customer_name, p.surname, e.full_name as employee_name, a.username as assigned_by_name 
         FROM profile_assignments pa 
         JOIN profiles p ON pa.profile_id = p.id 
         JOIN employees e ON pa.employee_id = e.id 
         JOIN admins a ON pa.assigned_by = a.id 
         ORDER BY pa.assigned_at DESC";
$stmt = $db->prepare($query);
$stmt->execute();
$assignments = $stmt->fetchAll();

// Get unassigned profiles
$unassigned_query = "SELECT p.*, c.caste_name, sc.sub_caste_name 
                     FROM profiles p 
                     LEFT JOIN castes c ON p.caste_id = c.id 
                     LEFT JOIN sub_castes sc ON p.sub_caste_id = sc.id 
                     WHERE p.id NOT IN (
                         SELECT DISTINCT profile_id FROM profile_assignments 
                         WHERE end_date >= CURDATE()
                     ) 
                     ORDER BY p.customer_name";
$unassigned_stmt = $db->prepare($unassigned_query);
$unassigned_stmt->execute();
$unassigned_profiles = $unassigned_stmt->fetchAll();

// Get active employees
$employees_query = "SELECT * FROM employees WHERE is_active = 1 ORDER BY full_name";
$employees_stmt = $db->prepare($employees_query);
$employees_stmt->execute();
$employees = $employees_stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile Assignments - Admin Panel</title>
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
        .assignment-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s ease;
        }
        .assignment-card:hover {
            transform: translateY(-3px);
        }
        .status-badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
        }
        .active-assignment {
            border-left: 4px solid #28a745;
        }
        .expired-assignment {
            border-left: 4px solid #dc3545;
            opacity: 0.7;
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
                            <a class="nav-link active" href="assignments.php">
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
                        <h2><i class="fas fa-clipboard-list"></i> Profile Assignments</h2>
                        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#assignModal">
                            <i class="fas fa-plus"></i> New Assignment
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
                    
                    <!-- Assignments List -->
                    <div class="row">
                        <?php if (count($assignments) > 0): ?>
                            <?php foreach ($assignments as $assignment): ?>
                                <?php
                                $is_active = strtotime($assignment['end_date']) >= strtotime(date('Y-m-d'));
                                $card_class = $is_active ? 'active-assignment' : 'expired-assignment';
                                ?>
                                <div class="col-md-6 col-lg-4">
                                    <div class="assignment-card <?php echo $card_class; ?>">
                                        <div class="d-flex justify-content-between align-items-start mb-3">
                                            <div>
                                                <h5 class="mb-1"><?php echo htmlspecialchars($assignment['customer_name'] . ' ' . $assignment['surname']); ?></h5>
                                                <small class="text-muted">Profile ID: #<?php echo $assignment['profile_id']; ?></small>
                                            </div>
                                            <span class="status-badge <?php echo $is_active ? 'bg-success' : 'bg-danger'; ?> text-white">
                                                <?php echo $is_active ? 'Active' : 'Expired'; ?>
                                            </span>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <p class="mb-1"><i class="fas fa-user text-muted"></i> <strong>Employee:</strong> <?php echo htmlspecialchars($assignment['employee_name']); ?></p>
                                            <p class="mb-1"><i class="fas fa-calendar-alt text-muted"></i> <strong>Period:</strong> <?php echo date('M d, Y', strtotime($assignment['start_date'])); ?> - <?php echo date('M d, Y', strtotime($assignment['end_date'])); ?></p>
                                            <p class="mb-1"><i class="fas fa-user-shield text-muted"></i> <strong>Assigned by:</strong> <?php echo htmlspecialchars($assignment['assigned_by_name']); ?></p>
                                            <p class="mb-0"><i class="fas fa-clock text-muted"></i> <strong>Assigned on:</strong> <?php echo date('M d, Y', strtotime($assignment['assigned_at'])); ?></p>
                                        </div>
                                        
                                        <div class="d-flex gap-2">
                                            <?php if ($is_active): ?>
                                                <span class="badge bg-info">
                                                    <?php 
                                                    $days_left = (strtotime($assignment['end_date']) - strtotime(date('Y-m-d'))) / (60 * 60 * 24);
                                                    echo round($days_left) . ' days left';
                                                    ?>
                                                </span>
                                            <?php endif; ?>
                                            
                                            <form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this assignment?');">
                                                <input type="hidden" name="assignment_id" value="<?php echo $assignment['id']; ?>">
                                                <button type="submit" name="delete_assignment" class="btn btn-sm btn-danger">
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
                                    <i class="fas fa-clipboard-list fa-3x text-muted mb-3"></i>
                                    <h4 class="text-muted">No assignments found</h4>
                                    <p class="text-muted">Create your first assignment to get started</p>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Assignment Modal -->
    <div class="modal fade" id="assignModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-user-plus"></i> Assign Profile to Employee</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="profile_id" class="form-label">Select Profile</label>
                            <select class="form-select" id="profile_id" name="profile_id" required>
                                <option value="">Select Profile</option>
                                <?php foreach ($unassigned_profiles as $profile): ?>
                                    <option value="<?php echo $profile['id']; ?>">
                                        <?php echo htmlspecialchars($profile['customer_name'] . ' ' . $profile['surname']); ?> - 
                                        <?php echo htmlspecialchars($profile['caste_name'] . ' - ' . $profile['sub_caste_name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <?php if (count($unassigned_profiles) == 0): ?>
                                <small class="text-muted">No unassigned profiles available</small>
                            <?php endif; ?>
                        </div>
                        
                        <div class="mb-3">
                            <label for="employee_id" class="form-label">Select Employee</label>
                            <select class="form-select" id="employee_id" name="employee_id" required>
                                <option value="">Select Employee</option>
                                <?php foreach ($employees as $employee): ?>
                                    <option value="<?php echo $employee['id']; ?>">
                                        <?php echo htmlspecialchars($employee['full_name']); ?> (@<?php echo htmlspecialchars($employee['username']); ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="start_date" class="form-label">Start Date</label>
                                    <input type="date" class="form-control" id="start_date" name="start_date" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="end_date" class="form-label">End Date</label>
                                    <input type="date" class="form-control" id="end_date" name="end_date" required>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="assign_profile" class="btn btn-primary" <?php echo count($unassigned_profiles) == 0 ? 'disabled' : ''; ?>>
                            <i class="fas fa-save"></i> Assign Profile
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Set minimum dates
        document.getElementById('start_date').min = new Date().toISOString().split('T')[0];
        document.getElementById('end_date').min = new Date().toISOString().split('T')[0];
        
        // Update end date minimum when start date changes
        document.getElementById('start_date').addEventListener('change', function() {
            document.getElementById('end_date').min = this.value;
        });
    </script>
</body>
</html>
