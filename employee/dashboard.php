<?php
require_once '../config/database.php';

// Check if employee is logged in
if (!isLoggedIn() || !isEmployee()) {
    redirect('../index.php');
}

$database = new Database();
$db = $database->getConnection();

// Get employee information
$employee_query = "SELECT * FROM employees WHERE id = :id";
$employee_stmt = $db->prepare($employee_query);
$employee_stmt->bindParam(":id", $_SESSION['user_id']);
$employee_stmt->execute();
$employee = $employee_stmt->fetch();

// Get statistics
$assigned_profiles = $db->query("SELECT COUNT(*) as count FROM profile_assignments WHERE employee_id = " . $_SESSION['user_id'] . " AND end_date >= CURDATE()")->fetch()['count'];
$total_leads = $db->query("SELECT COUNT(*) as count FROM leads WHERE employee_id = " . $_SESSION['user_id'])->fetch()['count'];
$total_matches = $db->query("SELECT COUNT(*) as count FROM matches WHERE employee_id = " . $_SESSION['user_id'])->fetch()['count'];
$recent_activities = $db->query("SELECT COUNT(*) as count FROM leads WHERE employee_id = " . $_SESSION['user_id'] . " AND lead_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)")->fetch()['count'];
?>

<?php
// Redirect to the new dashboard structure
header('Location: index.php');
exit();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Employee Dashboard - Organization Tool</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .sidebar {
            min-height: 100vh;
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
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
                    <h4 class="text-white"><i class="fas fa-user-tie"></i> Employee Panel</h4>
                    <hr class="text-white">
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link active" href="dashboard.php">
                                <i class="fas fa-tachometer-alt"></i> Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="assigned_profiles.php">
                                <i class="fas fa-user-tie"></i> Admin Assigned
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="my_profiles.php">
                                <i class="fas fa-user-plus"></i> My Profiles
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="leads.php">
                                <i class="fas fa-phone"></i> Leads
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="matches.php">
                                <i class="fas fa-handshake"></i> Matches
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
                            Welcome, <?php echo htmlspecialchars($employee['full_name']); ?>
                        </div>
                    </div>
                    
                    <!-- Statistics Cards -->
                    <div class="row mb-4">
                        <div class="col-md-3 mb-3">
                            <div class="stat-card">
                                <div class="stat-icon bg-primary text-white">
                                    <i class="fas fa-user-tie"></i>
                                </div>
                                <h3><?php echo $assigned_profiles; ?></h3>
                                <p class="text-muted mb-0">Assigned Profiles</p>
                            </div>
                        </div>
                        <div class="col-md-3 mb-3">
                            <div class="stat-card">
                                <div class="stat-icon bg-success text-white">
                                    <i class="fas fa-phone"></i>
                                </div>
                                <h3><?php echo $total_leads; ?></h3>
                                <p class="text-muted mb-0">Total Leads</p>
                            </div>
                        </div>
                        <div class="col-md-3 mb-3">
                            <div class="stat-card">
                                <div class="stat-icon bg-info text-white">
                                    <i class="fas fa-handshake"></i>
                                </div>
                                <h3><?php echo $total_matches; ?></h3>
                                <p class="text-muted mb-0">Total Matches</p>
                            </div>
                        </div>
                        <div class="col-md-3 mb-3">
                            <div class="stat-card">
                                <div class="stat-icon bg-warning text-white">
                                    <i class="fas fa-chart-line"></i>
                                </div>
                                <h3><?php echo $recent_activities; ?></h3>
                                <p class="text-muted mb-0">This Week</p>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Recent Activities -->
                    <div class="row">
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-header">
                                    <h5><i class="fas fa-user-tie"></i> My Assigned Profiles</h5>
                                </div>
                                <div class="card-body">
                                    <?php
                                    $query = "SELECT pa.*, p.customer_name, p.surname, p.phone_number, c.caste_name, sc.sub_caste_name 
                                             FROM profile_assignments pa 
                                             JOIN profiles p ON pa.profile_id = p.id 
                                             LEFT JOIN castes c ON p.caste_id = c.id 
                                             LEFT JOIN sub_castes sc ON p.sub_caste_id = sc.id 
                                             WHERE pa.employee_id = :employee_id AND pa.end_date >= CURDATE()
                                             ORDER BY pa.end_date ASC LIMIT 5";
                                    $stmt = $db->prepare($query);
                                    $stmt->bindParam(":employee_id", $_SESSION['user_id']);
                                    $stmt->execute();
                                    
                                    if ($stmt->rowCount() > 0) {
                                        while ($row = $stmt->fetch()) {
                                            $days_left = (strtotime($row['end_date']) - strtotime(date('Y-m-d'))) / (60 * 60 * 24);
                                            echo '<div class="d-flex justify-content-between align-items-center mb-2">';
                                            echo '<div>';
                                            echo '<strong>' . htmlspecialchars($row['customer_name'] . ' ' . $row['surname']) . '</strong><br>';
                                            echo '<small class="text-muted">' . htmlspecialchars($row['caste_name'] . ' - ' . $row['sub_caste_name']) . '</small>';
                                            echo '</div>';
                                            echo '<span class="badge bg-' . ($days_left <= 3 ? 'danger' : 'success') . '">' . round($days_left) . ' days left</span>';
                                            echo '</div>';
                                        }
                                    } else {
                                        echo '<p class="text-muted">No assigned profiles</p>';
                                    }
                                    ?>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-header">
                                    <h5><i class="fas fa-phone"></i> Recent Leads</h5>
                                </div>
                                <div class="card-body">
                                    <?php
                                    $query = "SELECT l.*, p.customer_name, p.surname 
                                             FROM leads l 
                                             JOIN profiles p ON l.profile_id = p.id 
                                             WHERE l.employee_id = :employee_id 
                                             ORDER BY l.lead_date DESC LIMIT 5";
                                    $stmt = $db->prepare($query);
                                    $stmt->bindParam(":employee_id", $_SESSION['user_id']);
                                    $stmt->execute();
                                    
                                    if ($stmt->rowCount() > 0) {
                                        while ($row = $stmt->fetch()) {
                                            echo '<div class="d-flex justify-content-between align-items-center mb-2">';
                                            echo '<div>';
                                            echo '<strong>' . htmlspecialchars($row['lead_name']) . '</strong><br>';
                                            echo '<small class="text-muted">For: ' . htmlspecialchars($row['customer_name'] . ' ' . $row['surname']) . '</small>';
                                            echo '</div>';
                                            echo '<small class="text-muted">' . date('M d, Y', strtotime($row['lead_date'])) . '</small>';
                                            echo '</div>';
                                        }
                                    } else {
                                        echo '<p class="text-muted">No leads added yet</p>';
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
