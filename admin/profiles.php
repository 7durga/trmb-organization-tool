<?php
require_once '../config/database.php';

// Check if admin is logged in
if (!isLoggedIn() || !isAdmin()) {
    redirect('../index.php');
}

$database = new Database();
$db = $database->getConnection();

// Get castes and sub-castes for dropdowns
$castes_query = "SELECT * FROM castes ORDER BY caste_name";
$castes_stmt = $db->prepare($castes_query);
$castes_stmt->execute();
$castes = $castes_stmt->fetchAll();

// Handle profile operations
$message = '';
$error = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['add_profile'])) {
        $customer_name = sanitize($_POST['customer_name']);
        $surname = sanitize($_POST['surname']);
        $caste_id = $_POST['caste_id'];
        $sub_caste_id = $_POST['sub_caste_id'];
        $phone_number = sanitize($_POST['phone_number']);
        $alternate_phone = sanitize($_POST['alternate_phone']);
        $marriage_status = $_POST['marriage_status'];
        $gender = $_POST['gender'];
        $date_of_birth = $_POST['date_of_birth'];
        $education = sanitize($_POST['education']);
        $job = sanitize($_POST['job']);
        $salary = !empty($_POST['salary']) ? $_POST['salary'] : null;
        $created_by = $_SESSION['user_id']; // Admin creates profiles initially
        
        // Validate phone numbers
        if (!validatePhone($phone_number)) {
            $error = "Invalid primary phone number format";
        } elseif (!empty($alternate_phone) && !validatePhone($alternate_phone)) {
            $error = "Invalid alternate phone number format";
        } else {
            // Check if phone numbers already exist in database
            $check_query = "SELECT id FROM profiles WHERE phone_number = :phone1 OR alternate_phone = :phone2 OR phone_number = :phone3 OR alternate_phone = :phone4";
            $stmt = $db->prepare($check_query);
            $stmt->bindParam(":phone1", $phone_number);
            $stmt->bindParam(":phone2", $phone_number);
            $stmt->bindParam(":phone3", $alternate_phone);
            $stmt->bindParam(":phone4", $alternate_phone);
            $stmt->execute();
            
            if ($stmt->rowCount() > 0) {
                $error = "Phone number already exists in database";
            } else {
                // Handle photo upload
                $photo_path = '';
                if (isset($_FILES['photo']) && $_FILES['photo']['error'] == 0) {
                    $photo_path = uploadPhoto($_FILES['photo']);
                    if (!$photo_path) {
                        $error = "Failed to upload photo. Please check file format and size.";
                    }
                }
                
                if (empty($error)) {
                    $query = "INSERT INTO profiles (customer_name, surname, caste_id, sub_caste_id, phone_number, alternate_phone, marriage_status, gender, date_of_birth, education, job, salary, photo, created_by) 
                             VALUES (:customer_name, :surname, :caste_id, :sub_caste_id, :phone_number, :alternate_phone, :marriage_status, :gender, :date_of_birth, :education, :job, :salary, :photo, :created_by)";
                    $stmt = $db->prepare($query);
                    $stmt->bindParam(":customer_name", $customer_name);
                    $stmt->bindParam(":surname", $surname);
                    $stmt->bindParam(":caste_id", $caste_id);
                    $stmt->bindParam(":sub_caste_id", $sub_caste_id);
                    $stmt->bindParam(":phone_number", $phone_number);
                    $stmt->bindParam(":alternate_phone", $alternate_phone);
                    $stmt->bindParam(":marriage_status", $marriage_status);
                    $stmt->bindParam(":gender", $gender);
                    $stmt->bindParam(":date_of_birth", $date_of_birth);
                    $stmt->bindParam(":education", $education);
                    $stmt->bindParam(":job", $job);
                    $stmt->bindParam(":salary", $salary);
                    $stmt->bindParam(":photo", $photo_path);
                    $stmt->bindParam(":created_by", $created_by);
                    
                    if ($stmt->execute()) {
                        $message = "Profile added successfully";
                    } else {
                        $error = "Failed to add profile";
                    }
                }
            }
        }
    }
    
    if (isset($_POST['delete_profile'])) {
        $profile_id = $_POST['profile_id'];
        
        // Check if profile has assignments
        $check_query = "SELECT COUNT(*) as count FROM profile_assignments WHERE profile_id = :id";
        $stmt = $db->prepare($check_query);
        $stmt->bindParam(":id", $profile_id);
        $stmt->execute();
        $count = $stmt->fetch()['count'];
        
        if ($count > 0) {
            $error = "Cannot delete profile. Profile has assigned employees.";
        } else {
            $query = "DELETE FROM profiles WHERE id = :id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(":id", $profile_id);
            
            if ($stmt->execute()) {
                $message = "Profile deleted successfully";
            } else {
                $error = "Failed to delete profile";
            }
        }
    }
}

// Get all profiles with filter
$filter_phone = isset($_GET['filter_phone']) ? sanitize($_GET['filter_phone']) : '';
$filter_caste = isset($_GET['filter_caste']) ? $_GET['filter_caste'] : '';
$filter_caste = isset($_GET['filter_caste']) ? $_GET['filter_caste'] : '';
$filter_name = isset($_GET['filter_name']) ? sanitize($_GET['filter_name']) : '';

$query = "SELECT p.*, c.caste_name, sc.sub_caste_name, e.full_name as created_by_name 
         FROM profiles p 
         LEFT JOIN castes c ON p.caste_id = c.id 
         LEFT JOIN sub_castes sc ON p.sub_caste_id = sc.id 
         LEFT JOIN employees e ON p.created_by = e.id 
         WHERE 1=1";

$params = [];
if (!empty($filter_phone)) {
    $query .= " AND (p.phone_number LIKE :phone OR p.alternate_phone LIKE :phone)";
    $params[':phone'] = '%' . $filter_phone . '%';
}
if (!empty($filter_caste)) {
    $query .= " AND p.caste_id = :caste";
    $params[':caste'] = $filter_caste;
}
if (!empty($filter_name)) {
    $query .= " AND (p.customer_name LIKE :name OR p.surname LIKE :name)";
    $params[':name'] = '%' . $filter_name . '%';
}

$query .= " ORDER BY p.created_at DESC";

$stmt = $db->prepare($query);
foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}
$stmt->execute();
$profiles = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile Management - Admin Panel</title>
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
        .profile-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s ease;
        }
        .profile-card:hover {
            transform: translateY(-3px);
        }
        .profile-photo {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid #667eea;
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
                            <a class="nav-link active" href="profiles.php">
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
                        <h2><i class="fas fa-user-tie"></i> Profile Management</h2>
                        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addProfileModal">
                            <i class="fas fa-plus"></i> Add Profile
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
                                <div class="col-md-3">
                                    <label for="filter_name" class="form-label">Customer Name</label>
                                    <input type="text" class="form-control" id="filter_name" name="filter_name" value="<?php echo htmlspecialchars($filter_name); ?>">
                                </div>
                                <div class="col-md-3">
                                    <label for="filter_phone" class="form-label">Phone Number</label>
                                    <input type="text" class="form-control" id="filter_phone" name="filter_phone" value="<?php echo htmlspecialchars($filter_phone); ?>">
                                </div>
                                <div class="col-md-3">
                                    <label for="filter_caste" class="form-label">Caste</label>
                                    <select class="form-select" id="filter_caste" name="filter_caste">
                                        <option value="">All Castes</option>
                                        <?php foreach ($castes as $caste): ?>
                                            <option value="<?php echo $caste['id']; ?>" <?php echo $filter_caste == $caste['id'] ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($caste['caste_name']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-3 d-flex align-items-end">
                                    <button type="submit" class="btn btn-primary me-2">
                                        <i class="fas fa-filter"></i> Filter
                                    </button>
                                    <a href="profiles.php" class="btn btn-secondary">
                                        <i class="fas fa-times"></i> Clear
                                    </a>
                                </div>
                            </form>
                        </div>
                    </div>
                    
                    <!-- Profiles List -->
                    <div class="row">
                        <?php if (count($profiles) > 0): ?>
                            <?php foreach ($profiles as $profile): ?>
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
                                            </div>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <p class="mb-1"><i class="fas fa-phone text-muted"></i> <?php echo htmlspecialchars($profile['phone_number']); ?></p>
                                            <?php if (!empty($profile['alternate_phone'])): ?>
                                                <p class="mb-1"><i class="fas fa-phone-alt text-muted"></i> <?php echo htmlspecialchars($profile['alternate_phone']); ?></p>
                                            <?php endif; ?>
                                            <p class="mb-1"><i class="fas fa-venus-mars text-muted"></i> <?php echo ucfirst($profile['gender']); ?> | <?php echo ucfirst(str_replace('_', ' ', $profile['marriage_status'])); ?></p>
                                            <p class="mb-1"><i class="fas fa-birthday-cake text-muted"></i> <?php echo date('M d, Y', strtotime($profile['date_of_birth'])); ?></p>
                                            <?php if (!empty($profile['job'])): ?>
                                                <p class="mb-1"><i class="fas fa-briefcase text-muted"></i> <?php echo htmlspecialchars($profile['job']); ?></p>
                                            <?php endif; ?>
                                            <?php if (!empty($profile['salary'])): ?>
                                                <p class="mb-0"><i class="fas fa-money-bill text-muted"></i> ₹<?php echo number_format($profile['salary'], 2); ?></p>
                                            <?php endif; ?>
                                        </div>
                                        
                                        <div class="d-flex gap-2">
                                            <a href="assign_profile.php?id=<?php echo $profile['id']; ?>" class="btn btn-sm btn-primary">
                                                <i class="fas fa-user-plus"></i> Assign
                                            </a>
                                            <form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this profile?');">
                                                <input type="hidden" name="profile_id" value="<?php echo $profile['id']; ?>">
                                                <button type="submit" name="delete_profile" class="btn btn-sm btn-danger">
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
                                    <i class="fas fa-user-tie fa-3x text-muted mb-3"></i>
                                    <h4 class="text-muted">No profiles found</h4>
                                    <p class="text-muted">Add your first profile to get started</p>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Add Profile Modal -->
    <div class="modal fade" id="addProfileModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-user-plus"></i> Add New Profile</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" enctype="multipart/form-data">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="customer_name" class="form-label">Customer Name</label>
                                    <input type="text" class="form-control" id="customer_name" name="customer_name" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="surname" class="form-label">Surname</label>
                                    <input type="text" class="form-control" id="surname" name="surname" required>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="caste_id" class="form-label">Caste</label>
                                    <select class="form-select" id="caste_id" name="caste_id" required onchange="loadSubCastes(this.value)">
                                        <option value="">Select Caste</option>
                                        <?php foreach ($castes as $caste): ?>
                                            <option value="<?php echo $caste['id']; ?>"><?php echo htmlspecialchars($caste['caste_name']); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="sub_caste_id" class="form-label">Sub Caste</label>
                                    <select class="form-select" id="sub_caste_id" name="sub_caste_id" required>
                                        <option value="">Select Sub Caste</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="phone_number" class="form-label">Phone Number</label>
                                    <input type="tel" class="form-control" id="phone_number" name="phone_number" pattern="[0-9]{10}" required>
                                    <small class="text-muted">10-digit phone number</small>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="alternate_phone" class="form-label">Alternate Phone</label>
                                    <input type="tel" class="form-control" id="alternate_phone" name="alternate_phone" pattern="[0-9]{10}">
                                    <small class="text-muted">10-digit phone number (optional)</small>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="marriage_status" class="form-label">Marriage Status</label>
                                    <select class="form-select" id="marriage_status" name="marriage_status" required>
                                        <option value="">Select Status</option>
                                        <option value="1st_marriage">1st Marriage</option>
                                        <option value="2nd_marriage">2nd Marriage</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="gender" class="form-label">Gender</label>
                                    <select class="form-select" id="gender" name="gender" required>
                                        <option value="">Select Gender</option>
                                        <option value="male">Male</option>
                                        <option value="female">Female</option>
                                        <option value="other">Other</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="date_of_birth" class="form-label">Date of Birth</label>
                                    <input type="date" class="form-control" id="date_of_birth" name="date_of_birth" required>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="education" class="form-label">Education</label>
                                    <input type="text" class="form-control" id="education" name="education">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="job" class="form-label">Job</label>
                                    <input type="text" class="form-control" id="job" name="job">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="salary" class="form-label">Salary</label>
                                    <input type="number" class="form-control" id="salary" name="salary" step="0.01">
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="photo" class="form-label">Photo</label>
                            <input type="file" class="form-control" id="photo" name="photo" accept="image/*">
                            <small class="text-muted">JPG, PNG, GIF (Max 5MB)</small>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="add_profile" class="btn btn-primary">
                            <i class="fas fa-save"></i> Add Profile
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function loadSubCastes(casteId) {
            const subCasteSelect = document.getElementById('sub_caste_id');
            subCasteSelect.innerHTML = '<option value="">Loading...</option>';
            
            if (casteId === '') {
                subCasteSelect.innerHTML = '<option value="">Select Sub Caste</option>';
                return;
            }
            
            fetch('get_sub_castes.php?caste_id=' + casteId)
                .then(response => response.json())
                .then(data => {
                    subCasteSelect.innerHTML = '<option value="">Select Sub Caste</option>';
                    data.forEach(subCaste => {
                        subCasteSelect.innerHTML += '<option value="' + subCaste.id + '">' + subCaste.sub_caste_name + '</option>';
                    });
                })
                .catch(error => {
                    console.error('Error:', error);
                    subCasteSelect.innerHTML = '<option value="">Error loading sub castes</option>';
                });
        }
    </script>
</body>
</html>
