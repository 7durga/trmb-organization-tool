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
    if (isset($_POST['add_caste'])) {
        $caste_name = sanitize($_POST['caste_name']);
        
        // Check if caste already exists
        $check_query = "SELECT id FROM castes WHERE caste_name = :caste_name";
        $stmt = $db->prepare($check_query);
        $stmt->bindParam(":caste_name", $caste_name);
        $stmt->execute();
        
        if ($stmt->rowCount() > 0) {
            $error = "Caste already exists";
        } else {
            $query = "INSERT INTO castes (caste_name) VALUES (:caste_name)";
            $stmt = $db->prepare($query);
            $stmt->bindParam(":caste_name", $caste_name);
            
            if ($stmt->execute()) {
                $message = "Caste added successfully";
            } else {
                $error = "Failed to add caste";
            }
        }
    }
    
    if (isset($_POST['add_sub_caste'])) {
        $caste_id = $_POST['caste_id'];
        $sub_caste_name = sanitize($_POST['sub_caste_name']);
        
        // Check if sub caste already exists for this caste
        $check_query = "SELECT id FROM sub_castes WHERE caste_id = :caste_id AND sub_caste_name = :sub_caste_name";
        $stmt = $db->prepare($check_query);
        $stmt->bindParam(":caste_id", $caste_id);
        $stmt->bindParam(":sub_caste_name", $sub_caste_name);
        $stmt->execute();
        
        if ($stmt->rowCount() > 0) {
            $error = "Sub caste already exists for this caste";
        } else {
            $query = "INSERT INTO sub_castes (caste_id, sub_caste_name) VALUES (:caste_id, :sub_caste_name)";
            $stmt = $db->prepare($query);
            $stmt->bindParam(":caste_id", $caste_id);
            $stmt->bindParam(":sub_caste_name", $sub_caste_name);
            
            if ($stmt->execute()) {
                $message = "Sub caste added successfully";
            } else {
                $error = "Failed to add sub caste";
            }
        }
    }
    
    if (isset($_POST['delete_caste'])) {
        $caste_id = $_POST['caste_id'];
        
        // Check if caste has profiles
        $check_query = "SELECT COUNT(*) as count FROM profiles WHERE caste_id = :caste_id";
        $stmt = $db->prepare($check_query);
        $stmt->bindParam(":caste_id", $caste_id);
        $stmt->execute();
        $count = $stmt->fetch()['count'];
        
        if ($count > 0) {
            $error = "Cannot delete caste. It has associated profiles.";
        } else {
            $query = "DELETE FROM castes WHERE id = :id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(":id", $caste_id);
            
            if ($stmt->execute()) {
                $message = "Caste deleted successfully";
            } else {
                $error = "Failed to delete caste";
            }
        }
    }
    
    if (isset($_POST['delete_sub_caste'])) {
        $sub_caste_id = $_POST['sub_caste_id'];
        
        // Check if sub caste has profiles
        $check_query = "SELECT COUNT(*) as count FROM profiles WHERE sub_caste_id = :sub_caste_id";
        $stmt = $db->prepare($check_query);
        $stmt->bindParam(":sub_caste_id", $sub_caste_id);
        $stmt->execute();
        $count = $stmt->fetch()['count'];
        
        if ($count > 0) {
            $error = "Cannot delete sub caste. It has associated profiles.";
        } else {
            $query = "DELETE FROM sub_castes WHERE id = :id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(":id", $sub_caste_id);
            
            if ($stmt->execute()) {
                $message = "Sub caste deleted successfully";
            } else {
                $error = "Failed to delete sub caste";
            }
        }
    }
}

// Get all castes with sub castes
$query = "SELECT c.*, COUNT(sc.id) as sub_caste_count 
         FROM castes c 
         LEFT JOIN sub_castes sc ON c.id = sc.caste_id 
         GROUP BY c.id 
         ORDER BY c.caste_name";
$stmt = $db->prepare($query);
$stmt->execute();
$castes = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Caste Management - Admin Panel</title>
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
        .caste-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s ease;
        }
        .caste-card:hover {
            transform: translateY(-3px);
        }
        .sub-caste-item {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 10px;
            margin-bottom: 8px;
            border-left: 3px solid #667eea;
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
                        <h2><i class="fas fa-list"></i> Caste Management</h2>
                        <div>
                            <button class="btn btn-primary me-2" data-bs-toggle="modal" data-bs-target="#addCasteModal">
                                <i class="fas fa-plus"></i> Add Caste
                            </button>
                            <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#addSubCasteModal">
                                <i class="fas fa-plus"></i> Add Sub Caste
                            </button>
                        </div>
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
                    
                    <!-- Castes List -->
                    <div class="row">
                        <?php if (count($castes) > 0): ?>
                            <?php foreach ($castes as $caste): ?>
                                <div class="col-md-6 col-lg-4">
                                    <div class="caste-card">
                                        <div class="d-flex justify-content-between align-items-start mb-3">
                                            <div>
                                                <h5 class="mb-1"><?php echo htmlspecialchars($caste['caste_name']); ?></h5>
                                                <small class="text-muted"><?php echo $caste['sub_caste_count']; ?> sub castes</small>
                                            </div>
                                            <form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this caste?');">
                                                <input type="hidden" name="caste_id" value="<?php echo $caste['id']; ?>">
                                                <button type="submit" name="delete_caste" class="btn btn-sm btn-danger">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </form>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <?php
                                            // Get sub castes for this caste
                                            $sub_castes_query = "SELECT * FROM sub_castes WHERE caste_id = :caste_id ORDER BY sub_caste_name";
                                            $sub_castes_stmt = $db->prepare($sub_castes_query);
                                            $sub_castes_stmt->bindParam(":caste_id", $caste['id']);
                                            $sub_castes_stmt->execute();
                                            $sub_castes = $sub_castes_stmt->fetchAll();
                                            
                                            if (count($sub_castes) > 0):
                                                foreach ($sub_castes as $sub_caste):
                                            ?>
                                                <div class="sub-caste-item">
                                                    <div class="d-flex justify-content-between align-items-center">
                                                        <span><?php echo htmlspecialchars($sub_caste['sub_caste_name']); ?></span>
                                                        <form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this sub caste?');">
                                                            <input type="hidden" name="sub_caste_id" value="<?php echo $sub_caste['id']; ?>">
                                                            <button type="submit" name="delete_sub_caste" class="btn btn-sm btn-outline-danger">
                                                                <i class="fas fa-times"></i>
                                                            </button>
                                                        </form>
                                                    </div>
                                                </div>
                                            <?php
                                                endforeach;
                                            else:
                                            ?>
                                                <p class="text-muted mb-0">No sub castes added yet</p>
                                            <?php endif; ?>
                                        </div>
                                        
                                        <button class="btn btn-sm btn-outline-primary" onclick="showAddSubCasteModal(<?php echo $caste['id']; ?>, '<?php echo htmlspecialchars($caste['caste_name']); ?>')">
                                            <i class="fas fa-plus"></i> Add Sub Caste
                                        </button>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="col-12">
                                <div class="text-center py-5">
                                    <i class="fas fa-list fa-3x text-muted mb-3"></i>
                                    <h4 class="text-muted">No castes found</h4>
                                    <p class="text-muted">Add your first caste to get started</p>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Add Caste Modal -->
    <div class="modal fade" id="addCasteModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-plus"></i> Add New Caste</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="caste_name" class="form-label">Caste Name</label>
                            <input type="text" class="form-control" id="caste_name" name="caste_name" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="add_caste" class="btn btn-primary">
                            <i class="fas fa-save"></i> Add Caste
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Add Sub Caste Modal -->
    <div class="modal fade" id="addSubCasteModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-plus"></i> Add New Sub Caste</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="caste_id" class="form-label">Select Caste</label>
                            <select class="form-select" id="caste_id" name="caste_id" required>
                                <option value="">Select Caste</option>
                                <?php foreach ($castes as $caste): ?>
                                    <option value="<?php echo $caste['id']; ?>"><?php echo htmlspecialchars($caste['caste_name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="sub_caste_name" class="form-label">Sub Caste Name</label>
                            <input type="text" class="form-control" id="sub_caste_name" name="sub_caste_name" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="add_sub_caste" class="btn btn-primary">
                            <i class="fas fa-save"></i> Add Sub Caste
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function showAddSubCasteModal(casteId, casteName) {
            document.getElementById('caste_id').value = casteId;
            document.getElementById('sub_caste_name').value = '';
            var modal = new bootstrap.Modal(document.getElementById('addSubCasteModal'));
            modal.show();
        }
    </script>
</body>
</html>
