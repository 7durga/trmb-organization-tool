<?php
require_once '../config/database.php';

// Check if employee is logged in
if (!isLoggedIn() || !isEmployee()) {
    redirect('../index.php');
}

$database = new Database();
$db = $database->getConnection();

$message = '';
$error = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['add_lead'])) {
        $profile_id = $_POST['profile_id'];
        $lead_name = sanitize($_POST['lead_name']);
        $lead_number = sanitize($_POST['lead_number']);
        $lead_date = $_POST['lead_date'];
        $employee_id = $_SESSION['user_id'];
        $notes = sanitize($_POST['notes']);
        
        // Validate phone number
        if (!validatePhone($lead_number)) {
            $error = "Invalid lead phone number format";
        } else {
            $query = "INSERT INTO leads (profile_id, lead_name, lead_number, lead_date, employee_id, notes) 
                     VALUES (:profile_id, :lead_name, :lead_number, :lead_date, :employee_id, :notes)";
            $stmt = $db->prepare($query);
            $stmt->bindParam(":profile_id", $profile_id);
            $stmt->bindParam(":lead_name", $lead_name);
            $stmt->bindParam(":lead_number", $lead_number);
            $stmt->bindParam(":lead_date", $lead_date);
            $stmt->bindParam(":employee_id", $employee_id);
            $stmt->bindParam(":notes", $notes);
            
            if ($stmt->execute()) {
                $message = "Lead added successfully";
            } else {
                $error = "Failed to add lead";
            }
        }
    }
    
    if (isset($_POST['delete_lead'])) {
        $lead_id = $_POST['lead_id'];
        
        $query = "DELETE FROM leads WHERE id = :id AND employee_id = :employee_id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(":id", $lead_id);
        $stmt->bindParam(":employee_id", $_SESSION['user_id']);
        
        if ($stmt->execute()) {
            $message = "Lead deleted successfully";
        } else {
            $error = "Failed to delete lead";
        }
    }
}

// Get profiles assigned to this employee for dropdown (only admin-assigned profiles)
$profiles_query = "SELECT pa.*, p.customer_name, p.surname 
                   FROM profile_assignments pa 
                   JOIN profiles p ON pa.profile_id = p.id 
                   WHERE pa.employee_id = :employee_id AND pa.end_date >= CURDATE()
                   ORDER BY p.customer_name";
$profiles_stmt = $db->prepare($profiles_query);
$profiles_stmt->bindParam(":employee_id", $_SESSION['user_id']);
$profiles_stmt->execute();
$assigned_profiles = $profiles_stmt->fetchAll();

// Get leads with filter
$filter_profile = isset($_GET['profile_id']) ? $_GET['profile_id'] : '';
$filter_date = isset($_GET['filter_date']) ? $_GET['filter_date'] : '';

$query = "SELECT l.*, p.customer_name, p.surname, e.full_name as employee_name 
         FROM leads l 
         JOIN profiles p ON l.profile_id = p.id 
         JOIN employees e ON l.employee_id = e.id 
         WHERE l.employee_id = :employee_id";

$params = [':employee_id' => $_SESSION['user_id']];

if (!empty($filter_profile)) {
    $query .= " AND l.profile_id = :profile_id";
    $params[':profile_id'] = $filter_profile;
}
if (!empty($filter_date)) {
    $query .= " AND l.lead_date = :lead_date";
    $params[':lead_date'] = $filter_date;
}

$query .= " ORDER BY l.lead_date DESC";

$stmt = $db->prepare($query);
foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}
$stmt->execute();
$leads = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Leads - Employee Panel</title>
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
        .lead-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s ease;
            border-left: 4px solid #007bff;
            background: #f0f8ff;
        }
        .lead-card:hover {
            transform: translateY(-3px);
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
                            <a class="nav-link active" href="admin_leads.php">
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
                        <h2><i class="fas fa-phone"></i> Admin Leads Management</h2>
                        <span class="admin-badge">
                            <i class="fas fa-user-shield"></i> Admin Assigned Profiles
                        </span>
                        <button class="action-btn admin-btn" data-bs-toggle="modal" data-bs-target="#addLeadModal">
                            <i class="fas fa-plus"></i> Add Lead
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
                    
                    <!-- Filters -->
                    <div class="card mb-4">
                        <div class="card-body">
                            <form method="GET" class="row g-3">
                                <div class="col-md-4">
                                    <label for="profile_id" class="form-label">Profile</label>
                                    <select class="form-select" id="profile_id" name="profile_id">
                                        <option value="">All Profiles</option>
                                        <?php foreach ($assigned_profiles as $profile): ?>
                                            <option value="<?php echo $profile['profile_id']; ?>" <?php echo $filter_profile == $profile['profile_id'] ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($profile['customer_name'] . ' ' . $profile['surname']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label for="filter_date" class="form-label">Date</label>
                                    <input type="date" class="form-control" id="filter_date" name="filter_date" value="<?php echo htmlspecialchars($filter_date); ?>">
                                </div>
                                <div class="col-md-4 d-flex align-items-end">
                                    <button type="submit" class="btn admin-btn">
                                        <i class="fas fa-filter"></i> Filter
                                    </button>
                                    <a href="admin_leads.php" class="btn btn-secondary">
                                        <i class="fas fa-times"></i> Clear
                                    </a>
                                </div>
                            </form>
                        </div>
                    </div>
                    
                    <!-- Leads List -->
                    <div class="row">
                        <?php if (count($leads) > 0): ?>
                            <?php foreach ($leads as $lead): ?>
                                <div class="col-md-6 col-lg-4">
                                    <div class="lead-card">
                                        <div class="d-flex justify-content-between align-items-start mb-3">
                                            <div>
                                                <h5 class="mb-1"><?php echo htmlspecialchars($lead['lead_name']); ?></h5>
                                                <small class="text-muted">For: <?php echo htmlspecialchars($lead['customer_name'] . ' ' . $lead['surname']); ?></small>
                                            </div>
                                            <span class="admin-badge">
                                                <i class="fas fa-phone"></i> Lead
                                            </span>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <p class="mb-1"><i class="fas fa-phone text-muted"></i> <strong>Number:</strong> <?php echo htmlspecialchars($lead['lead_number']); ?></p>
                                            <p class="mb-1"><i class="fas fa-calendar-alt text-muted"></i> <strong>Date:</strong> <?php echo date('M d, Y', strtotime($lead['lead_date'])); ?></p>
                                            <p class="mb-1"><i class="fas fa-user text-muted"></i> <strong>Added by:</strong> <?php echo htmlspecialchars($lead['employee_name']); ?></p>
                                            <?php if (!empty($lead['notes'])): ?>
                                                <p class="mb-0"><i class="fas fa-sticky-note text-muted"></i> <strong>Notes:</strong> <?php echo htmlspecialchars($lead['notes']); ?></p>
                                            <?php endif; ?>
                                        </div>
                                        
                                        <div class="d-flex gap-2">
                                            <button class="action-btn admin-btn" onclick="window.open('tel:<?php echo htmlspecialchars($lead['lead_number']); ?>')">
                                                <i class="fas fa-phone-alt"></i> Call
                                            </button>
                                            <form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this lead?');">
                                                <input type="hidden" name="lead_id" value="<?php echo $lead['id']; ?>">
                                                <button type="submit" name="delete_lead" class="btn btn-sm btn-danger">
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
                                    <i class="fas fa-phone fa-3x text-muted mb-3"></i>
                                    <h4 class="text-muted">No leads found</h4>
                                    <p class="text-muted">Add your first lead to get started</p>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Add Lead Modal -->
    <div class="modal fade" id="addLeadModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-phone"></i> Add New Lead</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="profile_id" class="form-label">Select Profile</label>
                            <select class="form-select" id="profile_id" name="profile_id" required>
                                <option value="">Select Profile</option>
                                <?php foreach ($assigned_profiles as $profile): ?>
                                    <option value="<?php echo $profile['profile_id']; ?>" <?php echo $filter_profile == $profile['profile_id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($profile['customer_name'] . ' ' . $profile['surname']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <?php if (count($assigned_profiles) == 0): ?>
                                <small class="text-warning">No assigned profiles available</small>
                            <?php endif; ?>
                        </div>
                        
                        <div class="mb-3">
                            <label for="lead_name" class="form-label">Lead Name</label>
                            <input type="text" class="form-control" id="lead_name" name="lead_name" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="lead_number" class="form-label">Lead Number</label>
                            <input type="tel" class="form-control" id="lead_number" name="lead_number" pattern="[0-9]{10}" required>
                            <small class="text-muted">10-digit phone number</small>
                        </div>
                        
                        <div class="mb-3">
                            <label for="lead_date" class="form-label">Lead Date</label>
                            <input type="date" class="form-control" id="lead_date" name="lead_date" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="notes" class="form-label">Notes</label>
                            <textarea class="form-control" id="notes" name="notes" rows="3"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="add_lead" class="btn admin-btn" <?php echo count($assigned_profiles) == 0 ? 'disabled' : ''; ?>>
                            <i class="fas fa-save"></i> Add Lead
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Set default date to today
        document.getElementById('lead_date').value = new Date().toISOString().split('T')[0];
    </script>
</body>
</html>
