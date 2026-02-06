<?php
require_once '../config/database.php';

// Check if employee is logged in
if (!isLoggedIn() || !isEmployee()) {
    redirect('../index.php');
}

$database = new Database();
$db = $database->getConnection();

// Get profiles assigned to this employee by admin
$query = "SELECT pa.*, p.*, c.caste_name, sc.sub_caste_name, a.username as assigned_by_admin
         FROM profile_assignments pa 
         JOIN profiles p ON pa.profile_id = p.id 
         LEFT JOIN castes c ON p.caste_id = c.id 
         LEFT JOIN sub_castes sc ON p.sub_caste_id = sc.id 
         LEFT JOIN admins a ON pa.assigned_by = a.id
         WHERE pa.employee_id = :employee_id AND pa.end_date >= CURDATE()
         ORDER BY pa.end_date ASC";
$stmt = $db->prepare($query);
$stmt->bindParam(":employee_id", $_SESSION['user_id']);
$stmt->execute();
$assigned_profiles = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Assigned Profiles - Employee Panel</title>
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
        .profile-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s ease;
            border-left: 4px solid #007bff;
            background: #f0f8ff;
        }
        .profile-card:hover {
            transform: translateY(-3px);
        }
        .profile-photo {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid #007bff;
        }
        .admin-badge {
            background: #007bff;
            color: white;
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 600;
        }
        .action-btn {
            padding: 8px 16px;
            border-radius: 6px;
            font-size: 0.85rem;
            font-weight: 500;
            text-decoration: none;
            transition: all 0.3s ease;
        }
        .admin-btn {
            background: #007bff;
            color: white;
            border: none;
        }
        .admin-btn:hover {
            background: #0056b3;
            color: white;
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
                            <a class="nav-link" href="index.php">
                                <i class="fas fa-tachometer-alt"></i> Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link active" href="admin_assigned.php">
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
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h2><i class="fas fa-user-tie"></i> Admin Assigned Profiles</h2>
                        <span class="admin-badge">
                            <i class="fas fa-user-shield"></i> <?php echo count($assigned_profiles); ?> Profiles
                        </span>
                    </div>
                    
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i> These profiles have been assigned to you by admin. You can add leads and arrange matches for these profiles.
                    </div>
                    
                    <!-- Profiles List -->
                    <div class="row">
                        <?php if (count($assigned_profiles) > 0): ?>
                            <?php foreach ($assigned_profiles as $profile): ?>
                                <div class="col-md-6 col-lg-4">
                                    <div class="profile-card">
                                        <div class="d-flex align-items-start mb-3">
                                            <?php if (!empty($profile['photo'])): ?>
                                                <img src="../<?php echo $profile['photo']; ?>" class="profile-photo me-3" alt="Profile Photo">
                                            <?php else: ?>
                                                <div class="profile-photo me-3 d-flex align-items-center justify-content-center bg-secondary">
                                                    <i class="fas fa-user fa-2x text-white"></i>
                                                </div>
                                            <?php endif; ?>
                                            <div class="flex-grow-1">
                                                <h5 class="mb-1"><?php echo htmlspecialchars($profile['customer_name'] . ' ' . $profile['surname']); ?></h5>
                                                <small class="text-muted">
                                                    <?php echo htmlspecialchars($profile['caste_name'] . ' - ' . $profile['sub_caste_name']); ?>
                                                </small>
                                                <br>
                                                <small class="text-primary">
                                                    <i class="fas fa-user-shield"></i> Assigned by: <?php echo htmlspecialchars($profile['assigned_by_admin']); ?>
                                                </small>
                                            </div>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <p class="mb-1"><i class="fas fa-phone text-muted"></i> <?php echo htmlspecialchars($profile['phone_number']); ?></p>
                                            <?php if (!empty($profile['alternate_phone'])): ?>
                                                <p class="mb-1"><i class="fas fa-phone-alt text-muted"></i> <?php echo htmlspecialchars($profile['alternate_phone']); ?></p>
                                            <?php endif; ?>
                                            <p class="mb-1"><i class="fas fa-calendar-alt text-muted"></i> <?php echo date('M d, Y', strtotime($profile['start_date'])); ?> - <?php echo date('M d, Y', strtotime($profile['end_date'])); ?></p>
                                            <?php if (!empty($profile['job'])): ?>
                                                <p class="mb-0"><i class="fas fa-briefcase text-muted"></i> <?php echo htmlspecialchars($profile['job']); ?></p>
                                            <?php endif; ?>
                                        </div>
                                        
                                        <div class="d-flex gap-2">
                                            <a href="admin_leads.php?profile_id=<?php echo $profile['profile_id']; ?>" class="action-btn admin-btn">
                                                <i class="fas fa-phone"></i> Add Lead
                                            </a>
                                            <a href="admin_matches.php?profile_id=<?php echo $profile['profile_id']; ?>" class="action-btn admin-btn">
                                                <i class="fas fa-handshake"></i> Add Match
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="col-12">
                                <div class="text-center py-5">
                                    <i class="fas fa-clipboard-list fa-3x text-muted mb-3"></i>
                                    <h4 class="text-muted">No admin-assigned profiles</h4>
                                    <p class="text-muted">Admin will assign profiles to you when available</p>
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
