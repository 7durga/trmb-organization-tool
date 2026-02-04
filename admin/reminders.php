<?php
require_once '../config/database.php';

// Check if admin is logged in
if (!isLoggedIn() || !isAdmin()) {
    redirect('../index.php');
}

$database = new Database();
$db = $database->getConnection();

// Get upcoming reminders (assignments ending in next 30 days)
$query = "SELECT pa.*, p.customer_name, p.surname, e.full_name as employee_name, 
         DATEDIFF(pa.end_date, CURDATE()) as days_left,
         CASE 
             WHEN pa.end_date < CURDATE() THEN 'expired'
             WHEN pa.end_date = CURDATE() THEN 'today'
             WHEN pa.end_date <= DATE_ADD(CURDATE(), INTERVAL 3 DAY) THEN 'urgent'
             WHEN pa.end_date <= DATE_ADD(CURDATE(), INTERVAL 7 DAY) THEN 'warning'
             ELSE 'normal'
         END as priority
         FROM profile_assignments pa 
         JOIN profiles p ON pa.profile_id = p.id 
         JOIN employees e ON pa.employee_id = e.id 
         WHERE pa.end_date BETWEEN DATE_SUB(CURDATE(), INTERVAL 7 DAY) AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)
         ORDER BY pa.end_date ASC";
$stmt = $db->prepare($query);
$stmt->execute();
$reminders = $stmt->fetchAll();

// Get statistics
$expired_count = $db->query("SELECT COUNT(*) as count FROM profile_assignments WHERE end_date < CURDATE()")->fetch()['count'];
$today_count = $db->query("SELECT COUNT(*) as count FROM profile_assignments WHERE end_date = CURDATE()")->fetch()['count'];
$urgent_count = $db->query("SELECT COUNT(*) as count FROM profile_assignments WHERE end_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 3 DAY)")->fetch()['count'];
$week_count = $db->query("SELECT COUNT(*) as count FROM profile_assignments WHERE end_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)")->fetch()['count'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reminders - Admin Panel</title>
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
        .reminder-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s ease;
            border-left: 4px solid;
        }
        .reminder-card:hover {
            transform: translateY(-3px);
        }
        .reminder-card.expired {
            border-left-color: #dc3545;
            background: #fff5f5;
        }
        .reminder-card.today {
            border-left-color: #fd7e14;
            background: #fff8f0;
        }
        .reminder-card.urgent {
            border-left-color: #ffc107;
            background: #fffbf0;
        }
        .reminder-card.warning {
            border-left-color: #17a2b8;
            background: #f0fcff;
        }
        .reminder-card.normal {
            border-left-color: #28a745;
        }
        .priority-badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        .priority-badge.expired {
            background: #dc3545;
            color: white;
        }
        .priority-badge.today {
            background: #fd7e14;
            color: white;
        }
        .priority-badge.urgent {
            background: #ffc107;
            color: #212529;
        }
        .priority-badge.warning {
            background: #17a2b8;
            color: white;
        }
        .priority-badge.normal {
            background: #28a745;
            color: white;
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
                            <a class="nav-link active" href="reminders.php">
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
                        <h2><i class="fas fa-bell"></i> Assignment Reminders</h2>
                        <div class="text-muted">
                            <i class="fas fa-calendar-alt"></i> <?php echo date('F d, Y'); ?>
                        </div>
                    </div>
                    
                    <!-- Statistics Cards -->
                    <div class="row mb-4">
                        <div class="col-md-3 mb-3">
                            <div class="stat-card">
                                <div class="stat-icon bg-danger text-white" style="width: 60px; height: 60px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 24px; margin-bottom: 15px;">
                                    <i class="fas fa-exclamation-triangle"></i>
                                </div>
                                <h3><?php echo $expired_count; ?></h3>
                                <p class="text-muted mb-0">Expired</p>
                            </div>
                        </div>
                        <div class="col-md-3 mb-3">
                            <div class="stat-card">
                                <div class="stat-icon bg-warning text-white" style="width: 60px; height: 60px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 24px; margin-bottom: 15px;">
                                    <i class="fas fa-clock"></i>
                                </div>
                                <h3><?php echo $today_count; ?></h3>
                                <p class="text-muted mb-0">Due Today</p>
                            </div>
                        </div>
                        <div class="col-md-3 mb-3">
                            <div class="stat-card">
                                <div class="stat-icon bg-info text-white" style="width: 60px; height: 60px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 24px; margin-bottom: 15px;">
                                    <i class="fas fa-bell"></i>
                                </div>
                                <h3><?php echo $urgent_count; ?></h3>
                                <p class="text-muted mb-0">Next 3 Days</p>
                            </div>
                        </div>
                        <div class="col-md-3 mb-3">
                            <div class="stat-card">
                                <div class="stat-icon bg-success text-white" style="width: 60px; height: 60px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 24px; margin-bottom: 15px;">
                                    <i class="fas fa-calendar-check"></i>
                                </div>
                                <h3><?php echo $week_count; ?></h3>
                                <p class="text-muted mb-0">Next 7 Days</p>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Reminders List -->
                    <div class="row">
                        <?php if (count($reminders) > 0): ?>
                            <?php foreach ($reminders as $reminder): ?>
                                <div class="col-md-6 col-lg-4">
                                    <div class="reminder-card <?php echo $reminder['priority']; ?>">
                                        <div class="d-flex justify-content-between align-items-start mb-3">
                                            <div>
                                                <h5 class="mb-1"><?php echo htmlspecialchars($reminder['customer_name'] . ' ' . $reminder['surname']); ?></h5>
                                                <small class="text-muted">Profile ID: #<?php echo $reminder['profile_id']; ?></small>
                                            </div>
                                            <span class="priority-badge <?php echo $reminder['priority']; ?>">
                                                <?php 
                                                switch($reminder['priority']) {
                                                    case 'expired':
                                                        echo 'Expired';
                                                        break;
                                                    case 'today':
                                                        echo 'Today';
                                                        break;
                                                    case 'urgent':
                                                        echo 'Urgent';
                                                        break;
                                                    case 'warning':
                                                        echo 'Warning';
                                                        break;
                                                    default:
                                                        echo 'Normal';
                                                        break;
                                                }
                                                ?>
                                            </span>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <p class="mb-1"><i class="fas fa-user text-muted"></i> <strong>Employee:</strong> <?php echo htmlspecialchars($reminder['employee_name']); ?></p>
                                            <p class="mb-1"><i class="fas fa-calendar-alt text-muted"></i> <strong>End Date:</strong> <?php echo date('M d, Y', strtotime($reminder['end_date'])); ?></p>
                                            <p class="mb-0">
                                                <?php if ($reminder['days_left'] < 0): ?>
                                                    <i class="fas fa-exclamation-triangle text-danger"></i> <strong>Expired by:</strong> <?php echo abs($reminder['days_left']); ?> days
                                                <?php elseif ($reminder['days_left'] == 0): ?>
                                                    <i class="fas fa-clock text-warning"></i> <strong>Due today</strong>
                                                <?php else: ?>
                                                    <i class="fas fa-hourglass-half text-info"></i> <strong>Days left:</strong> <?php echo $reminder['days_left']; ?>
                                                <?php endif; ?>
                                            </p>
                                        </div>
                                        
                                        <div class="d-flex gap-2">
                                            <a href="assignments.php" class="btn btn-sm btn-primary">
                                                <i class="fas fa-eye"></i> View Assignment
                                            </a>
                                            <?php if ($reminder['days_left'] > 0): ?>
                                                <a href="assignments.php" class="btn btn-sm btn-warning">
                                                    <i class="fas fa-edit"></i> Extend
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="col-12">
                                <div class="text-center py-5">
                                    <i class="fas fa-bell fa-3x text-muted mb-3"></i>
                                    <h4 class="text-muted">No upcoming reminders</h4>
                                    <p class="text-muted">All assignments are on track</p>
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
