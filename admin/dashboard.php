<?php
require_once '../config/database.php';

// Check if admin is logged in
if (!isLoggedIn() || !isAdmin()) {
    redirect('../index.php');
}

$database = new Database();
$db = $database->getConnection();

// Get statistics
$total_employees = $db->query("SELECT COUNT(*) as count FROM employees WHERE is_active = 1")->fetch()['count'];
$total_profiles = $db->query("SELECT COUNT(*) as count FROM profiles")->fetch()['count'];
$active_assignments = $db->query("SELECT COUNT(*) as count FROM profile_assignments WHERE end_date >= CURDATE()")->fetch()['count'];
$pending_reminders = $db->query("SELECT COUNT(*) as count FROM profile_assignments WHERE end_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)")->fetch()['count'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Organization Tool</title>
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
        .stat-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s ease;
        }
        .stat-card:hover {
            transform: translateY(-5px);
        }
        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            margin-bottom: 15px;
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
                            <a class="nav-link active" href="dashboard.php">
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
                        <h2><i class="fas fa-tachometer-alt"></i> Dashboard</h2>
                        <div class="text-muted">
                            Welcome, <?php echo $_SESSION['username']; ?>
                        </div>
                    </div>
                    
                    <!-- Statistics Cards -->
                    <div class="row mb-4">
                        <div class="col-md-3 mb-3">
                            <div class="stat-card">
                                <div class="stat-icon bg-primary text-white">
                                    <i class="fas fa-users"></i>
                                </div>
                                <h3><?php echo $total_employees; ?></h3>
                                <p class="text-muted mb-0">Total Employees</p>
                            </div>
                        </div>
                        <div class="col-md-3 mb-3">
                            <div class="stat-card">
                                <div class="stat-icon bg-success text-white">
                                    <i class="fas fa-user-tie"></i>
                                </div>
                                <h3><?php echo $total_profiles; ?></h3>
                                <p class="text-muted mb-0">Total Profiles</p>
                            </div>
                        </div>
                        <div class="col-md-3 mb-3">
                            <div class="stat-card">
                                <div class="stat-icon bg-info text-white">
                                    <i class="fas fa-clipboard-list"></i>
                                </div>
                                <h3><?php echo $active_assignments; ?></h3>
                                <p class="text-muted mb-0">Active Assignments</p>
                            </div>
                        </div>
                        <div class="col-md-3 mb-3">
                            <div class="stat-card">
                                <div class="stat-icon bg-warning text-white">
                                    <i class="fas fa-bell"></i>
                                </div>
                                <h3><?php echo $pending_reminders; ?></h3>
                                <p class="text-muted mb-0">Pending Reminders</p>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Recent Activities -->
                    <div class="row">
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-header">
                                    <h5><i class="fas fa-clock"></i> Recent Profile Assignments</h5>
                                </div>
                                <div class="card-body">
                                    <?php
                                    $query = "SELECT pa.*, p.customer_name, p.surname, e.full_name as employee_name 
                                             FROM profile_assignments pa 
                                             JOIN profiles p ON pa.profile_id = p.id 
                                             JOIN employees e ON pa.employee_id = e.id 
                                             ORDER BY pa.assigned_at DESC LIMIT 5";
                                    $stmt = $db->prepare($query);
                                    $stmt->execute();
                                    
                                    if ($stmt->rowCount() > 0) {
                                        while ($row = $stmt->fetch()) {
                                            echo '<div class="d-flex justify-content-between align-items-center mb-2">';
                                            echo '<div>';
                                            echo '<strong>' . htmlspecialchars($row['customer_name'] . ' ' . $row['surname']) . '</strong><br>';
                                            echo '<small class="text-muted">Assigned to: ' . htmlspecialchars($row['employee_name']) . '</small>';
                                            echo '</div>';
                                            echo '<small class="text-muted">' . date('M d, Y', strtotime($row['assigned_at'])) . '</small>';
                                            echo '</div>';
                                        }
                                    } else {
                                        echo '<p class="text-muted">No recent assignments</p>';
                                    }
                                    ?>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-header">
                                    <h5><i class="fas fa-exclamation-triangle"></i> Upcoming Reminders</h5>
                                </div>
                                <div class="card-body">
                                    <?php
                                    $query = "SELECT pa.*, p.customer_name, p.surname, e.full_name as employee_name 
                                             FROM profile_assignments pa 
                                             JOIN profiles p ON pa.profile_id = p.id 
                                             JOIN employees e ON pa.employee_id = e.id 
                                             WHERE pa.end_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)
                                             ORDER BY pa.end_date ASC LIMIT 5";
                                    $stmt = $db->prepare($query);
                                    $stmt->execute();
                                    
                                    if ($stmt->rowCount() > 0) {
                                        while ($row = $stmt->fetch()) {
                                            $days_left = (strtotime($row['end_date']) - strtotime(date('Y-m-d'))) / (60 * 60 * 24);
                                            echo '<div class="d-flex justify-content-between align-items-center mb-2">';
                                            echo '<div>';
                                            echo '<strong>' . htmlspecialchars($row['customer_name'] . ' ' . $row['surname']) . '</strong><br>';
                                            echo '<small class="text-muted">Employee: ' . htmlspecialchars($row['employee_name']) . '</small>';
                                            echo '</div>';
                                            echo '<span class="badge bg-' . ($days_left <= 3 ? 'danger' : 'warning') . '">' . round($days_left) . ' days left</span>';
                                            echo '</div>';
                                        }
                                    } else {
                                        echo '<p class="text-muted">No upcoming reminders</p>';
                                    }
                                    ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
