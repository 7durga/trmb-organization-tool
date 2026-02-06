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
    if (isset($_POST['add_match'])) {
        $profile_id = $_POST['profile_id'];
        $match_date = $_POST['match_date'];
        $employee_id = $_SESSION['user_id'];
        $description = sanitize($_POST['description']);
        
        $query = "INSERT INTO matches (profile_id, match_date, employee_id, description) 
                 VALUES (:profile_id, :match_date, :employee_id, :description)";
        $stmt = $db->prepare($query);
        $stmt->bindParam(":profile_id", $profile_id);
        $stmt->bindParam(":match_date", $match_date);
        $stmt->bindParam(":employee_id", $employee_id);
        $stmt->bindParam(":description", $description);
        
        if ($stmt->execute()) {
            $message = "Match added successfully";
        } else {
            $error = "Failed to add match";
        }
    }
    
    if (isset($_POST['delete_match'])) {
        $match_id = $_POST['match_id'];
        
        $query = "DELETE FROM matches WHERE id = :id AND employee_id = :employee_id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(":id", $match_id);
        $stmt->bindParam(":employee_id", $_SESSION['user_id']);
        
        if ($stmt->execute()) {
            $message = "Match deleted successfully";
        } else {
            $error = "Failed to delete match";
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

// Get matches with filter
$filter_profile = isset($_GET['profile_id']) ? $_GET['profile_id'] : '';
$filter_date = isset($_GET['filter_date']) ? $_GET['filter_date'] : '';

$query = "SELECT m.*, p.customer_name, p.surname, e.full_name as employee_name 
         FROM matches m 
         JOIN profiles p ON m.profile_id = p.id 
         JOIN employees e ON m.employee_id = e.id 
         WHERE m.employee_id = :employee_id";

$params = [':employee_id' => $_SESSION['user_id']];

if (!empty($filter_profile)) {
    $query .= " AND m.profile_id = :profile_id";
    $params[':profile_id'] = $filter_profile;
}
if (!empty($filter_date)) {
    $query .= " AND m.match_date = :match_date";
    $params[':match_date'] = $filter_date;
}

$query .= " ORDER BY m.match_date DESC";

$stmt = $db->prepare($query);
foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}
$stmt->execute();
$matches = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Matches Management - Employee Panel</title>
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
        .match-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s ease;
            border-left: 4px solid #17a2b8;
        }
        .match-card:hover {
            transform: translateY(-3px);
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
                            <a class="nav-link" href="dashboard.php">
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
                            <a class="nav-link active" href="matches.php">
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
                        <h2><i class="fas fa-handshake"></i> Matches Management</h2>
                        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addMatchModal">
                            <i class="fas fa-plus"></i> Add Match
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
                                    <button type="submit" class="btn btn-primary me-2">
                                        <i class="fas fa-filter"></i> Filter
                                    </button>
                                    <a href="matches.php" class="btn btn-secondary">
                                        <i class="fas fa-times"></i> Clear
                                    </a>
                                </div>
                            </form>
                        </div>
                    </div>
                    
                    <!-- Matches List -->
                    <div class="row">
                        <?php if (count($matches) > 0): ?>
                            <?php foreach ($matches as $match): ?>
                                <div class="col-md-6 col-lg-4">
                                    <div class="match-card">
                                        <div class="d-flex justify-content-between align-items-start mb-3">
                                            <div>
                                                <h5 class="mb-1"><?php echo htmlspecialchars($match['customer_name'] . ' ' . $match['surname']); ?></h5>
                                                <small class="text-muted">Match Arranged</small>
                                            </div>
                                            <span class="badge bg-info">
                                                <i class="fas fa-handshake"></i> Match
                                            </span>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <p class="mb-1"><i class="fas fa-calendar-alt text-muted"></i> <strong>Match Date:</strong> <?php echo date('M d, Y', strtotime($match['match_date'])); ?></p>
                                            <p class="mb-1"><i class="fas fa-user text-muted"></i> <strong>Arranged by:</strong> <?php echo htmlspecialchars($match['employee_name']); ?></p>
                                            <?php if (!empty($match['description'])): ?>
                                                <p class="mb-0"><i class="fas fa-sticky-note text-muted"></i> <strong>Description:</strong> <?php echo htmlspecialchars($match['description']); ?></p>
                                            <?php endif; ?>
                                        </div>
                                        
                                        <div class="d-flex gap-2">
                                            <span class="badge bg-success">
                                                <i class="fas fa-check"></i> Completed
                                            </span>
                                            <form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this match?');">
                                                <input type="hidden" name="match_id" value="<?php echo $match['id']; ?>">
                                                <button type="submit" name="delete_match" class="btn btn-sm btn-danger">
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
                                    <i class="fas fa-handshake fa-3x text-muted mb-3"></i>
                                    <h4 class="text-muted">No matches found</h4>
                                    <p class="text-muted">Arrange your first match to get started</p>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Add Match Modal -->
    <div class="modal fade" id="addMatchModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-handshake"></i> Arrange New Match</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="profile_id" class="form-label">Select Profile</label>
                            <select class="form-select" id="profile_id" name="profile_id" required>
                                <option value="">Select Profile</option>
                                <?php foreach ($assigned_profiles as $profile): ?>
                                    <option value="<?php echo $profile['profile_id']; ?>" <?php echo isset($_GET['profile_id']) && $_GET['profile_id'] == $profile['profile_id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($profile['customer_name'] . ' ' . $profile['surname']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <?php if (count($assigned_profiles) == 0): ?>
                                <small class="text-warning">Only admin-assigned profiles can have matches</small>
                            <?php endif; ?>
                        </div>
                        
                        <div class="mb-3">
                            <label for="match_date" class="form-label">Match Date</label>
                            <input type="date" class="form-control" id="match_date" name="match_date" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="description" class="form-label">Description</label>
                            <textarea class="form-control" id="description" name="description" rows="3" placeholder="Enter match details, location, time, etc."></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="add_match" class="btn btn-primary" <?php echo count($assigned_profiles) == 0 ? 'disabled' : ''; ?>>
                            <i class="fas fa-save"></i> Arrange Match
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Set default date to today
        document.getElementById('match_date').value = new Date().toISOString().split('T')[0];
    </script>
</body>
</html>
