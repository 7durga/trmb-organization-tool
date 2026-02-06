<?php
require_once '../config/database.php';

// Check if employee is logged in
if (!isLoggedIn() || !isEmployee()) {
    redirect('../index.php');
}

$database = new Database();
$db = $database->getConnection();

// Get admin-assigned profiles
$assigned_query = "SELECT pa.*, p.*, c.caste_name, sc.sub_caste_name, a.username as assigned_by_admin
                 FROM profile_assignments pa 
                 JOIN profiles p ON pa.profile_id = p.id 
                 LEFT JOIN castes c ON p.caste_id = c.id 
                 LEFT JOIN sub_castes sc ON p.sub_caste_id = sc.id 
                 LEFT JOIN admins a ON pa.assigned_by = a.id
                 WHERE pa.employee_id = :employee_id AND pa.end_date >= CURDATE()
                 ORDER BY pa.end_date ASC";
$assigned_stmt = $db->prepare($assigned_query);
$assigned_stmt->bindParam(":employee_id", $_SESSION['user_id']);
$assigned_stmt->execute();
$assigned_profiles = $assigned_stmt->fetchAll();

// Get employee-created profiles
$created_query = "SELECT p.*, c.caste_name, sc.sub_caste_name 
                 FROM profiles p 
                 LEFT JOIN castes c ON p.caste_id = c.id 
                 LEFT JOIN sub_castes sc ON p.sub_caste_id = sc.id 
                 WHERE p.created_by = :employee_id 
                 ORDER BY p.created_at DESC";
$created_stmt = $db->prepare($created_query);
$created_stmt->bindParam(":employee_id", $_SESSION['user_id']);
$created_stmt->execute();
$created_profiles = $created_stmt->fetchAll();

// Get statistics
$assigned_count = count($assigned_profiles);
$created_count = count($created_profiles);
$total_leads = $db->query("SELECT COUNT(*) as count FROM leads WHERE employee_id = " . $_SESSION['user_id'])->fetch()['count'];
$total_matches = $db->query("SELECT COUNT(*) as count FROM matches WHERE employee_id = " . $_SESSION['user_id'])->fetch()['count'];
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
        body {
            background: #f8f9fa;
        }
        .sidebar {
            min-height: 100vh;
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
        }
        .sidebar .nav-link {
            color: rgba(255, 255, 255, 0.8);
            padding: 12px 20px;
            border-radius: 8px;
            margin: 5px 10px;
            transition: all 0.3s ease;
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
        .section-card {
            background: white;
            border-radius: 15px;
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s ease;
        }
        .section-card:hover {
            transform: translateY(-5px);
        }
        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 2px solid #e9ecef;
        }
        .section-title {
            font-size: 1.5rem;
            font-weight: 600;
            color: #333;
            margin: 0;
        }
        .admin-section {
            border-left: 5px solid #007bff;
        }
        .employee-section {
            border-left: 5px solid #28a745;
        }
        .profile-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }
        .profile-card {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
            border: 1px solid #e9ecef;
            transition: all 0.3s ease;
        }
        .profile-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.15);
        }
        .admin-profile {
            border-left: 4px solid #007bff;
            background: #f0f8ff;
        }
        .employee-profile {
            border-left: 4px solid #28a745;
            background: #f8fff9;
        }
        .profile-photo {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid #dee2e6;
        }
        .stat-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            text-align: center;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s ease;
        }
        .stat-card:hover {
            transform: translateY(-3px);
        }
        .stat-number {
            font-size: 2rem;
            font-weight: 700;
            color: #333;
        }
        .stat-label {
            color: #6c757d;
            font-size: 0.9rem;
            margin-top: 5px;
        }
        .action-btn {
            padding: 8px 16px;
            border-radius: 6px;
            font-size: 0.85rem;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        .admin-btn {
            background: #007bff;
            color: white;
            border: none;
        }
        .admin-btn:hover {
            background: #0056b3;
        }
        .employee-btn {
            background: #28a745;
            color: white;
            border: none;
        }
        .employee-btn:hover {
            background: #1e7e34;
        }
        .badge-admin {
            background: #007bff;
            color: white;
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 600;
        }
        .badge-employee {
            background: #28a745;
            color: white;
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 600;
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
                            <a class="nav-link active" href="index.php">
                                <i class="fas fa-tachometer-alt"></i> Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="admin_assigned.php">
                                <i class="fas fa-user-tie"></i> Admin Assigned
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="employee_created.php">
                                <i class="fas fa-user-plus"></i> Employee Created
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="admin_leads.php">
                                <i class="fas fa-phone"></i> Admin Leads
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="employee_leads.php">
                                <i class="fas fa-phone-alt"></i> Employee Leads
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="admin_matches.php">
                                <i class="fas fa-handshake"></i> Admin Matches
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="employee_matches.php">
                                <i class="fas fa-handshake-alt"></i> Employee Matches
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
                    <h2 class="mb-4"><i class="fas fa-tachometer-alt"></i> Employee Dashboard</h2>
                    
                    <!-- Statistics Cards -->
                    <div class="row mb-4">
                        <div class="col-md-3 mb-3">
                            <div class="stat-card">
                                <div class="stat-number"><?php echo $assigned_count; ?></div>
                                <div class="stat-label">
                                    <i class="fas fa-user-tie"></i> Admin Assigned
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3 mb-3">
                            <div class="stat-card">
                                <div class="stat-number"><?php echo $created_count; ?></div>
                                <div class="stat-label">
                                    <i class="fas fa-user-plus"></i> Employee Created
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3 mb-3">
                            <div class="stat-card">
                                <div class="stat-number"><?php echo $total_leads; ?></div>
                                <div class="stat-label">
                                    <i class="fas fa-phone"></i> Total Leads
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3 mb-3">
                            <div class="stat-card">
                                <div class="stat-number"><?php echo $total_matches; ?></div>
                                <div class="stat-label">
                                    <i class="fas fa-handshake"></i> Total Matches
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Admin Assigned Profiles Section -->
                    <div class="section-card admin-section">
                        <div class="section-header">
                            <h3 class="section-title">
                                <i class="fas fa-user-tie"></i> Admin Assigned Profiles
                                <span class="badge-admin ms-2">
                                    <i class="fas fa-user-shield"></i> <?php echo $assigned_count; ?> Profiles
                                </span>
                            </h3>
                            <a href="admin_assigned.php" class="action-btn admin-btn">
                                <i class="fas fa-eye"></i> View All
                            </a>
                        </div>
                        
                        <?php if (count($assigned_profiles) > 0): ?>
                            <div class="profile-grid">
                                <?php 
                                $display_count = min(3, count($assigned_profiles));
                                for ($i = 0; $i < $display_count; $i++): 
                                    $profile = $assigned_profiles[$i];
                                ?>
                                    <div class="profile-card admin-profile">
                                        <div class="d-flex align-items-center mb-3">
                                            <?php if (!empty($profile['photo'])): ?>
                                                <img src="../<?php echo $profile['photo']; ?>" class="profile-photo me-3" alt="Profile Photo">
                                            <?php else: ?>
                                                <div class="profile-photo me-3 d-flex align-items-center justify-content-center bg-secondary">
                                                    <i class="fas fa-user fa-2x text-white"></i>
                                                </div>
                                            <?php endif; ?>
                                            <div class="flex-grow-1">
                                                <h6 class="mb-1"><?php echo htmlspecialchars($profile['customer_name'] . ' ' . $profile['surname']); ?></h6>
                                                <small class="text-muted">
                                                    <?php echo htmlspecialchars($profile['caste_name'] . ' - ' . $profile['sub_caste_name']); ?>
                                                </small>
                                                <div class="mt-1">
                                                    <span class="badge-admin">
                                                        <i class="fas fa-user-shield"></i> Assigned by <?php echo htmlspecialchars($profile['assigned_by_admin']); ?>
                                                    </span>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <div class="d-flex gap-2">
                                            <a href="admin_leads.php?profile_id=<?php echo $profile['profile_id']; ?>" class="action-btn admin-btn">
                                                <i class="fas fa-phone"></i> Leads
                                            </a>
                                            <a href="admin_matches.php?profile_id=<?php echo $profile['profile_id']; ?>" class="action-btn admin-btn">
                                                <i class="fas fa-handshake"></i> Matches
                                            </a>
                                        </div>
                                    </div>
                                <?php endfor; ?>
                            </div>
                            
                            <?php if (count($assigned_profiles) > 3): ?>
                                <div class="text-center mt-3">
                                    <a href="admin_assigned.php" class="action-btn admin-btn">
                                        <i class="fas fa-list"></i> View All <?php echo (count($assigned_profiles) - 3); ?> More Profiles
                                    </a>
                                </div>
                            <?php endif; ?>
                        <?php else: ?>
                            <div class="text-center py-5">
                                <i class="fas fa-user-tie fa-3x text-muted mb-3"></i>
                                <h5 class="text-muted">No admin-assigned profiles</h5>
                                <p class="text-muted">Admin will assign profiles to you</p>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Employee Created Profiles Section -->
                    <div class="section-card employee-section">
                        <div class="section-header">
                            <h3 class="section-title">
                                <i class="fas fa-user-plus"></i> Employee Created Profiles
                                <span class="badge-employee ms-2">
                                    <i class="fas fa-user"></i> <?php echo $created_count; ?> Profiles
                                </span>
                            </h3>
                            <a href="employee_created.php" class="action-btn employee-btn">
                                <i class="fas fa-eye"></i> View All
                            </a>
                        </div>
                        
                        <?php if (count($created_profiles) > 0): ?>
                            <div class="profile-grid">
                                <?php 
                                $display_count = min(3, count($created_profiles));
                                for ($i = 0; $i < $display_count; $i++): 
                                    $profile = $created_profiles[$i];
                                ?>
                                    <div class="profile-card employee-profile">
                                        <div class="d-flex align-items-center mb-3">
                                            <?php if (!empty($profile['photo'])): ?>
                                                <img src="../<?php echo $profile['photo']; ?>" class="profile-photo me-3" alt="Profile Photo">
                                            <?php else: ?>
                                                <div class="profile-photo me-3 d-flex align-items-center justify-content-center bg-secondary">
                                                    <i class="fas fa-user fa-2x text-white"></i>
                                                </div>
                                            <?php endif; ?>
                                            <div class="flex-grow-1">
                                                <h6 class="mb-1"><?php echo htmlspecialchars($profile['customer_name'] . ' ' . $profile['surname']); ?></h6>
                                                <small class="text-muted">
                                                    <?php echo htmlspecialchars($profile['caste_name'] . ' - ' . $profile['sub_caste_name']); ?>
                                                </small>
                                                <div class="mt-1">
                                                    <span class="badge-employee">
                                                        <i class="fas fa-user"></i> Created by You
                                                    </span>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <div class="d-flex gap-2">
                                            <a href="employee_leads.php?profile_id=<?php echo $profile['id']; ?>" class="action-btn employee-btn">
                                                <i class="fas fa-phone-alt"></i> Leads
                                            </a>
                                            <a href="employee_matches.php?profile_id=<?php echo $profile['id']; ?>" class="action-btn employee-btn">
                                                <i class="fas fa-handshake-alt"></i> Matches
                                            </a>
                                        </div>
                                    </div>
                                <?php endfor; ?>
                            </div>
                            
                            <?php if (count($created_profiles) > 3): ?>
                                <div class="text-center mt-3">
                                    <a href="employee_created.php" class="action-btn employee-btn">
                                        <i class="fas fa-list"></i> View All <?php echo (count($created_profiles) - 3); ?> More Profiles
                                    </a>
                                </div>
                            <?php endif; ?>
                        <?php else: ?>
                            <div class="text-center py-5">
                                <i class="fas fa-user-plus fa-3x text-muted mb-3"></i>
                                <h5 class="text-muted">No employee-created profiles</h5>
                                <p class="text-muted">Create your first profile to get started</p>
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
