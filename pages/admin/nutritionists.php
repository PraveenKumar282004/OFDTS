<?php
require_once '../../config/config.php';
require_once '../../config/database.php';

// Check if user is logged in and is admin
if (!is_logged_in()) {
    redirect('pages/login.php');
}

// Get user role
$user_id = get_user_id();
$stmt = $db->prepare("SELECT role FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

if (!$user || $user['role'] !== 'admin') {
    redirect('pages/dashboard.php');
}

$success = '';
$error = '';
$search = '';
$status_filter = '';

// Handle search and filters
if (isset($_GET['search'])) {
    $search = sanitize_input($_GET['search']);
}

if (isset($_GET['status'])) {
    $status_filter = $_GET['status'];
}

// Handle nutritionist actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['toggle_status'])) {
        $nutritionist_id = (int)$_POST['nutritionist_id'];
        $new_status = $_POST['new_status'];
        
        try {
            $stmt = $db->prepare("UPDATE nutritionists SET status = ? WHERE id = ?");
            $stmt->execute([$new_status, $nutritionist_id]);
            
            $success = 'Nutritionist status updated successfully!';
            
        } catch(PDOException $e) {
            $error = 'Failed to update nutritionist status. Please try again.';
        }
    }
    
    if (isset($_POST['delete_nutritionist'])) {
        $nutritionist_id = (int)$_POST['nutritionist_id'];
        
        try {
            // Check if nutritionist has active plans
            $stmt = $db->prepare("SELECT COUNT(*) as count FROM user_plans WHERE nutritionist_id = ? AND status = 'active'");
            $stmt->execute([$nutritionist_id]);
            $active_plans = $stmt->fetch()['count'];
            
            if ($active_plans > 0) {
                $error = 'Cannot delete nutritionist with active plans. Please cancel them first.';
            } else {
                // Delete nutritionist (cascade delete will handle related records)
                $stmt = $db->prepare("DELETE FROM nutritionists WHERE id = ?");
                $stmt->execute([$nutritionist_id]);
                
                $success = 'Nutritionist deleted successfully!';
            }
            
        } catch(PDOException $e) {
            $error = 'Failed to delete nutritionist. Please try again.';
        }
    }
    
    if (isset($_POST['add_nutritionist'])) {
        $name = sanitize_input($_POST['name']);
        $email = sanitize_input($_POST['email']);
        $phone = sanitize_input($_POST['phone']);
        $specialization = sanitize_input($_POST['specialization']);
        $experience = (int)$_POST['experience'];
        $qualification = sanitize_input($_POST['qualification']);
        $bio = sanitize_input($_POST['bio']);
        
        try {
            // Check if email already exists
            $stmt = $db->prepare("SELECT COUNT(*) as count FROM nutritionists WHERE email = ?");
            $stmt->execute([$email]);
            $exists = $stmt->fetch()['count'];
            
            if ($exists > 0) {
                $error = 'A nutritionist with this email already exists.';
            } else {
                $stmt = $db->prepare("INSERT INTO nutritionists (name, email, phone, specialization, experience, qualification, bio, status, created_at) 
                                      VALUES (?, ?, ?, ?, ?, ?, ?, 'active', NOW())");
                $stmt->execute([$name, $email, $phone, $specialization, $experience, $qualification, $bio]);
                
                $success = 'Nutritionist added successfully!';
            }
            
        } catch(PDOException $e) {
            $error = 'Failed to add nutritionist. Please try again.';
        }
    }
}

// Build query
$query = "SELECT n.*, COUNT(up.id) as active_plans FROM nutritionists n 
          LEFT JOIN user_plans up ON n.id = up.nutritionist_id AND up.status = 'active'";
$params = [];

if ($search) {
    $query .= " WHERE (n.name LIKE ? OR n.email LIKE ? OR n.specialization LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($status_filter) {
    $query .= ($search ? " AND" : " WHERE") . " n.status = ?";
    $params[] = $status_filter;
}

$query .= " GROUP BY n.id ORDER BY n.created_at DESC";

// Get nutritionists
$stmt = $db->prepare($query);
$stmt->execute($params);
$nutritionists = $stmt->fetchAll();

// Get statistics
$stmt = $db->prepare("SELECT COUNT(*) as total FROM nutritionists");
$stmt->execute();
$total_nutritionists = $stmt->fetch()['total'];

$stmt = $db->prepare("SELECT COUNT(*) as active FROM nutritionists WHERE status = 'active'");
$stmt->execute();
$active_nutritionists = $stmt->fetch()['active'];

$stmt = $db->prepare("SELECT COUNT(*) as inactive FROM nutritionists WHERE status = 'inactive'");
$stmt->execute();
$inactive_nutritionists = $stmt->fetch()['inactive'];

$page_title = "Manage Nutritionists - Admin";
include '../../includes/header.php';
?>

<div class="container-fluid py-4">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h1 class="h3 mb-0">Manage Nutritionists</h1>
                <div>
                    <a href="index.php" class="btn btn-outline-secondary me-2">
                        <i class="fas fa-arrow-left me-2"></i>Dashboard
                    </a>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addNutritionistModal">
                        <i class="fas fa-plus me-2"></i>Add Nutritionist
                    </button>
                </div>
            </div>
        </div>
    </div>
    
    <?php if ($success): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <?php echo $success; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    
    <?php if ($error): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <?php echo $error; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    
    <!-- Statistics -->
    <div class="row mb-4">
        <div class="col-md-4">
            <div class="card bg-info text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h4 class="mb-0"><?php echo $total_nutritionists; ?></h4>
                            <small>Total Nutritionists</small>
                        </div>
                        <i class="fas fa-user-md fa-2x opacity-75"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card bg-success text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h4 class="mb-0"><?php echo $active_nutritionists; ?></h4>
                            <small>Active Nutritionists</small>
                        </div>
                        <i class="fas fa-check-circle fa-2x opacity-75"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card bg-warning text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h4 class="mb-0"><?php echo $inactive_nutritionists; ?></h4>
                            <small>Inactive Nutritionists</small>
                        </div>
                        <i class="fas fa-pause-circle fa-2x opacity-75"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Filters -->
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" class="row g-3">
                <div class="col-md-4">
                    <input type="text" class="form-control" name="search" placeholder="Search by name, email, or specialization..." value="<?php echo htmlspecialchars($search); ?>">
                </div>
                <div class="col-md-3">
                    <select class="form-select" name="status">
                        <option value="">All Status</option>
                        <option value="active" <?php echo $status_filter === 'active' ? 'selected' : ''; ?>>Active</option>
                        <option value="inactive" <?php echo $status_filter === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="fas fa-search me-2"></i>Search
                    </button>
                </div>
                <div class="col-md-3">
                    <a href="nutritionists.php" class="btn btn-outline-secondary w-100">
                        <i class="fas fa-times me-2"></i>Clear Filters
                    </a>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Nutritionists Table -->
    <div class="card">
        <div class="card-header">
            <h6 class="mb-0">Nutritionists List</h6>
        </div>
        <div class="card-body p-0">
            <?php if ($nutritionists): ?>
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Phone</th>
                                <th>Specialization</th>
                                <th>Experience</th>
                                <th>Rating</th>
                                <th>Active Plans</th>
                                <th>Status</th>
                                <th>Joined</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($nutritionists as $nutritionist): ?>
                                <tr>
                                    <td><?php echo $nutritionist['id']; ?></td>
                                    <td><?php echo htmlspecialchars($nutritionist['name']); ?></td>
                                    <td><?php echo htmlspecialchars($nutritionist['email']); ?></td>
                                    <td><?php echo htmlspecialchars($nutritionist['phone'] ?? '-'); ?></td>
                                    <td><?php echo htmlspecialchars($nutritionist['specialization']); ?></td>
                                    <td><?php echo $nutritionist['experience']; ?> years</td>
                                    <td>
                                        <span class="badge bg-warning">
                                            <i class="fas fa-star me-1"></i><?php echo $nutritionist['rating']; ?>
                                        </span>
                                    </td>
                                    <td><?php echo $nutritionist['active_plans']; ?></td>
                                    <td>
                                        <span class="badge bg-<?php echo $nutritionist['status'] === 'active' ? 'success' : 'secondary'; ?>">
                                            <?php echo ucfirst($nutritionist['status']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo date('M d, Y', strtotime($nutritionist['created_at'])); ?></td>
                                    <td>
                                        <div class="btn-group btn-group-sm">
                                            <a href="nutritionist-details.php?id=<?php echo $nutritionist['id']; ?>" class="btn btn-outline-primary">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <a href="nutritionist-edit.php?id=<?php echo $nutritionist['id']; ?>" class="btn btn-outline-secondary">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <?php if ($nutritionist['status'] === 'active'): ?>
                                                <form method="POST" class="d-inline">
                                                    <input type="hidden" name="nutritionist_id" value="<?php echo $nutritionist['id']; ?>">
                                                    <input type="hidden" name="new_status" value="inactive">
                                                    <button type="submit" name="toggle_status" class="btn btn-outline-warning" 
                                                            onclick="return confirm('Are you sure you want to deactivate this nutritionist?')">
                                                        <i class="fas fa-pause"></i>
                                                    </button>
                                                </form>
                                            <?php else: ?>
                                                <form method="POST" class="d-inline">
                                                    <input type="hidden" name="nutritionist_id" value="<?php echo $nutritionist['id']; ?>">
                                                    <input type="hidden" name="new_status" value="active">
                                                    <button type="submit" name="toggle_status" class="btn btn-outline-success" 
                                                            onclick="return confirm('Are you sure you want to activate this nutritionist?')">
                                                        <i class="fas fa-play"></i>
                                                    </button>
                                                </form>
                                            <?php endif; ?>
                                            <form method="POST" class="d-inline">
                                                <input type="hidden" name="nutritionist_id" value="<?php echo $nutritionist['id']; ?>">
                                                <button type="submit" name="delete_nutritionist" class="btn btn-outline-danger" 
                                                        onclick="return confirm('Are you sure you want to delete this nutritionist? This action cannot be undone.')">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="text-center py-5">
                    <i class="fas fa-user-md fa-3x text-muted mb-3"></i>
                    <h5 class="text-muted">No nutritionists found</h5>
                    <p class="text-muted">Try adjusting your search criteria or add new nutritionists</p>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addNutritionistModal">
                        <i class="fas fa-plus me-2"></i>Add First Nutritionist
                    </button>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Add Nutritionist Modal -->
<div class="modal fade" id="addNutritionistModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add New Nutritionist</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Name *</label>
                            <input type="text" class="form-control" name="name" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Email *</label>
                            <input type="email" class="form-control" name="email" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Phone *</label>
                            <input type="tel" class="form-control" name="phone" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Specialization *</label>
                            <select class="form-select" name="specialization" required>
                                <option value="">Select Specialization</option>
                                <option value="Weight Loss">Weight Loss</option>
                                <option value="Muscle Building">Muscle Building</option>
                                <option value="Clinical Nutrition">Clinical Nutrition</option>
                                <option value="Sports Nutrition">Sports Nutrition</option>
                                <option value="Pediatric Nutrition">Pediatric Nutrition</option>
                                <option value="Geriatric Nutrition">Geriatric Nutrition</option>
                                <option value="General Wellness">General Wellness</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Experience (years) *</label>
                            <input type="number" class="form-control" name="experience" min="0" max="50" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Qualification *</label>
                            <input type="text" class="form-control" name="qualification" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Bio</label>
                            <textarea class="form-control" name="bio" rows="3" placeholder="Brief description about the nutritionist..."></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="add_nutritionist" class="btn btn-primary">
                        <i class="fas fa-plus me-2"></i>Add Nutritionist
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>
