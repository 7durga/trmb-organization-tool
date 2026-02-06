<?php
require_once '../config/database.php';

// Check if employee is logged in
if (!isLoggedIn() || !isEmployee()) {
    redirect('../index.php');
}

$database = new Database();
$db = $database->getConnection();

// Get profiles created by this employee
$profiles_query = "SELECT p.*, c.caste_name, sc.sub_caste_name 
                   FROM profiles p 
                   LEFT JOIN castes c ON p.caste_id = c.id 
                   LEFT JOIN sub_castes sc ON p.sub_caste_id = sc.id 
                   WHERE p.created_by = :employee_id 
                   ORDER BY p.customer_name";
$profiles_stmt = $db->prepare($profiles_query);
$profiles_stmt->bindParam(":employee_id", $_SESSION['user_id']);
$profiles_stmt->execute();
$employee_profiles = $profiles_stmt->fetchAll();

// Get leads for employee profiles
$query = "SELECT l.*, p.customer_name, p.surname, e.full_name as employee_name 
         FROM leads l 
         JOIN profiles p ON l.profile_id = p.id 
         JOIN employees e ON l.employee_id = e.id 
         WHERE l.employee_id = :employee_id AND p.created_by = :employee_id
         ORDER BY l.lead_date DESC";
$stmt = $db->prepare($query);
$stmt->bindParam(":employee_id", $_SESSION['user_id']);
$stmt->execute();
$leads = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Employee Leads - Employee Panel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .sidebar { min-height: 100vh; background: linear-gradient(135deg, #28a745 0%, #20c997 100%); }
        .sidebar .nav-link { color: rgba(255, 255, 255, 0.8); padding: 12px 20px; border-radius: 8px; margin: 5px 10px; }
        .sidebar .nav-link:hover, .sidebar .nav-link.active { background: rgba(255, 255, 255, 0.2); color: white; }
        .main-content { background: #f8f9fa; min-height: 100vh; }
        .lead-card { background: white; border-radius: 10px; padding: 20px; margin-bottom: 20px; box-shadow: 0 3px 10px rgba(0, 0, 0, 0.1); border-left: 4px solid #28a745; background: #f8fff9; }
        .employee-badge { background: #28a745; color: white; padding: 4px 8px; border-radius: 12px; font-size: 11px; font-weight: 600; }
        .employee-btn { background: #28a745; color: white; border: none; padding: 8px 16px; border-radius: 6px; }
        .employee-btn:hover { background: #1e7e34; }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <div class="col-md-3 col-lg-2 p-0 sidebar">
                <div class="p-3">
                    <h4 class="text-white"><i class="fas fa-user-tie"></i> Employee Panel</h4>
                    <hr class="text-white">
                    <ul class="nav flex-column">
                        <li class="nav-item"><a class="nav-link" href="index.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                        <li class="nav-item"><a class="nav-link" href="admin_assigned.php"><i class="fas fa-user-tie"></i> Admin Assigned</a></li>
                        <li class="nav-item"><a class="nav-link" href="employee_created.php"><i class="fas fa-user-plus"></i> Employee Created</a></li>
                        <li class="nav-item"><a class="nav-link" href="admin_leads.php"><i class="fas fa-phone"></i> Admin Leads</a></li>
                        <li class="nav-item"><a class="nav-link active" href="employee_leads.php"><i class="fas fa-phone-alt"></i> Employee Leads</a></li>
                        <li class="nav-item"><a class="nav-link" href="admin_matches.php"><i class="fas fa-handshake"></i> Admin Matches</a></li>
                        <li class="nav-item"><a class="nav-link" href="employee_matches.php"><i class="fas fa-handshake-alt"></i> Employee Matches</a></li>
                        <li class="nav-item"><a class="nav-link" href="../logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
                    </ul>
                </div>
            </div>
            <div class="col-md-9 col-lg-10 main-content">
                <div class="p-4">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h2><i class="fas fa-phone-alt"></i> Employee Leads Management</h2>
                        <span class="employee-badge"><i class="fas fa-user"></i> Employee Created Profiles</span>
                    </div>
                    <div class="alert alert-success"><i class="fas fa-info-circle"></i> Leads for profiles you created yourself</div>
                    <div class="row">
                        <?php if (count($leads) > 0): ?>
                            <?php foreach ($leads as $lead): ?>
                                <div class="col-md-6 col-lg-4">
                                    <div class="lead-card">
                                        <h5><?php echo htmlspecialchars($lead['lead_name']); ?></h5>
                                        <p><i class="fas fa-phone"></i> <?php echo htmlspecialchars($lead['lead_number']); ?></p>
                                        <p><i class="fas fa-calendar"></i> <?php echo date('M d, Y', strtotime($lead['lead_date'])); ?></p>
                                        <p><i class="fas fa-user"></i> <?php echo htmlspecialchars($lead['customer_name'] . ' ' . $lead['surname']); ?></p>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="col-12 text-center py-5">
                                <i class="fas fa-phone-alt fa-3x text-muted mb-3"></i>
                                <h4 class="text-muted">No employee leads found</h4>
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
