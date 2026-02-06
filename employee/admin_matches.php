<?php
require_once '../config/database.php';

// Check if employee is logged in
if (!isLoggedIn() || !isEmployee()) {
    redirect('../index.php');
}

$database = new Database();
$db = $database->getConnection();

// Get admin-assigned profiles
$profiles_query = "SELECT pa.*, p.customer_name, p.surname 
                   FROM profile_assignments pa 
                   JOIN profiles p ON pa.profile_id = p.id 
                   WHERE pa.employee_id = :employee_id AND pa.end_date >= CURDATE()
                   ORDER BY p.customer_name";
$profiles_stmt = $db->prepare($profiles_query);
$profiles_stmt->bindParam(":employee_id", $_SESSION['user_id']);
$profiles_stmt->execute();
$assigned_profiles = $profiles_stmt->fetchAll();

// Get matches for admin profiles
$query = "SELECT m.*, p.customer_name, p.surname, e.full_name as employee_name 
         FROM matches m 
         JOIN profiles p ON m.profile_id = p.id 
         JOIN employees e ON m.employee_id = e.id 
         WHERE m.employee_id = :employee_id AND p.id IN (
             SELECT profile_id FROM profile_assignments WHERE employee_id = :employee_id
         )
         ORDER BY m.match_date DESC";
$stmt = $db->prepare($query);
$stmt->bindParam(":employee_id", $_SESSION['user_id']);
$stmt->execute();
$matches = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Matches - Employee Panel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .sidebar { min-height: 100vh; background: linear-gradient(135deg, #28a745 0%, #20c997 100%); }
        .sidebar .nav-link { color: rgba(255, 255, 255, 0.8); padding: 12px 20px; border-radius: 8px; margin: 5px 10px; }
        .sidebar .nav-link:hover, .sidebar .nav-link.active { background: rgba(255, 255, 255, 0.2); color: white; }
        .main-content { background: #f8f9fa; min-height: 100vh; }
        .match-card { background: white; border-radius: 10px; padding: 20px; margin-bottom: 20px; box-shadow: 0 3px 10px rgba(0, 0, 0, 0.1); border-left: 4px solid #007bff; background: #f0f8ff; }
        .admin-badge { background: #007bff; color: white; padding: 4px 8px; border-radius: 12px; font-size: 11px; font-weight: 600; }
        .admin-btn { background: #007bff; color: white; border: none; padding: 8px 16px; border-radius: 6px; }
        .admin-btn:hover { background: #0056b3; }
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
                        <li class="nav-item"><a class="nav-link" href="employee_leads.php"><i class="fas fa-phone-alt"></i> Employee Leads</a></li>
                        <li class="nav-item"><a class="nav-link active" href="admin_matches.php"><i class="fas fa-handshake"></i> Admin Matches</a></li>
                        <li class="nav-item"><a class="nav-link" href="employee_matches.php"><i class="fas fa-handshake-alt"></i> Employee Matches</a></li>
                        <li class="nav-item"><a class="nav-link" href="../logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
                    </ul>
                </div>
            </div>
            <div class="col-md-9 col-lg-10 main-content">
                <div class="p-4">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h2><i class="fas fa-handshake"></i> Admin Matches Management</h2>
                        <span class="admin-badge"><i class="fas fa-user-shield"></i> Admin Assigned Profiles</span>
                    </div>
                    <div class="alert alert-info"><i class="fas fa-info-circle"></i> Matches for profiles assigned by admin</div>
                    <div class="row">
                        <?php if (count($matches) > 0): ?>
                            <?php foreach ($matches as $match): ?>
                                <div class="col-md-6 col-lg-4">
                                    <div class="match-card">
                                        <h5><?php echo htmlspecialchars($match['description']); ?></h5>
                                        <p><i class="fas fa-calendar"></i> <?php echo date('M d, Y', strtotime($match['match_date'])); ?></p>
                                        <p><i class="fas fa-user"></i> <?php echo htmlspecialchars($match['customer_name'] . ' ' . $match['surname']); ?></p>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="col-12 text-center py-5">
                                <i class="fas fa-handshake fa-3x text-muted mb-3"></i>
                                <h4 class="text-muted">No admin matches found</h4>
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
