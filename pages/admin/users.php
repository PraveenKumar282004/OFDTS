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

// Handle user actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['toggle_status'])) {
        $user_id_to_update = (int)$_POST['user_id'];
        $new_status = $_POST['new_status'];
        
        try {
            $stmt = $db->prepare("UPDATE users SET status = ? WHERE id = ?");
            $stmt->execute([$new_status, $user_id_to_update]);
            
            $success = 'User status updated successfully!';
            
        } catch(PDOException $e) {
            $error = 'Failed to update user status. Please try again.';
        }
    }
    
    if (isset($_POST['delete_user'])) {
        $user_id_to_delete = (int)$_POST['user_id'];
        
        try {
            // Check if user has active subscriptions or plans
            $stmt = $db->prepare("SELECT COUNT(*) as count FROM user_subscriptions WHERE user_id = ? AND status = 'active'");
            $stmt->execute([$user_id_to_delete]);
            $active_subscriptions = $stmt->fetch()['count'];
            
            $stmt = $db->prepare("SELECT COUNT(*) as count FROM user_plans WHERE user_id = ? AND status = 'active'");
            $stmt->execute([$user_id_to_delete]);
            $active_plans = $stmt->fetch()['count'];
            
            if ($active_subscriptions > 0 || $active_plans > 0) {
                $error = 'Cannot delete user with active subscriptions or plans. Please cancel them first.';
            } else {
                // Delete user (cascade delete will handle related records)
                $stmt = $db->prepare("DELETE FROM users WHERE id = ?");
                $stmt->execute([$user_id_to_delete]);
                
                $success = 'User deleted successfully!';
            }
            
        } catch(PDOException $e) {
            $error = 'Failed to delete user. Please try again.';
        }
    }
}

// Build query
$query = "SELECT * FROM users WHERE role = 'user'";
$params = [];

if ($search) {
    $query .= " AND (name LIKE ? OR email LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($status_filter) {
    $query .= " AND status = ?";
    $params[] = $status_filter;
}

$query .= " ORDER BY created_at DESC";

// Get users
$stmt = $db->prepare($query);
$stmt->execute($params);
$users = $stmt->fetchAll();

// Get statistics
$stmt = $db->prepare("SELECT COUNT(*) as total FROM users WHERE role = 'user'");
$stmt->execute();
$total_users = $stmt->fetch()['total'];

$stmt = $db->prepare("SELECT COUNT(*) as active FROM users WHERE role = 'user' AND status = 'active'");
$stmt->execute();
$active_users = $stmt->fetch()['active'];

$stmt = $db->prepare("SELECT COUNT(*) as inactive FROM users WHERE role = 'user' AND status = 'inactive'");
$stmt->execute();
$inactive_users = $stmt->fetch()['inactive'];

$page_title = "Manage Users - Admin";
include '../../includes/header.php';
?>

<div class="container-fluid py-4">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h1 class="h3 mb-0">Manage Users</h1>
                <div>
                    <a href="index.php" class="btn btn-outline-secondary me-2">
                        <i class="fas fa-arrow-left me-2"></i>Dashboard
                    </a>
                    <a href="user-create.php" class="btn btn-primary">
                        <i class="fas fa-plus me-2"></i>Add User
                    </a>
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
            <div class="card bg-primary text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h4 class="mb-0"><?php echo $total_users; ?></h4>
                            <small>Total Users</small>
                        </div>
                        <i class="fas fa-users fa-2x opacity-75"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card bg-success text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h4 class="mb-0"><?php echo $active_users; ?></h4>
                            <small>Active Users</small>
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
                            <h4 class="mb-0"><?php echo $inactive_users; ?></h4>
                            <small>Inactive Users</small>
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
                    <input type="text" class="form-control" name="search" placeholder="Search by name or email..." value="<?php echo htmlspecialchars($search); ?>">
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
                    <a href="users.php" class="btn btn-outline-secondary w-100">
                        <i class="fas fa-times me-2"></i>Clear Filters
                    </a>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Users Table -->
    <div class="card">
        <div class="card-header">
            <h6 class="mb-0">Users List</h6>
        </div>
        <div class="card-body p-0">
            <?php if ($users): ?>
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Phone</th>
                                <th>Age</th>
                                <th>Gender</th>
                                <th>Status</th>
                                <th>Joined</th>
                                <th>Last Login</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $user): ?>
                                <tr>
                                    <td><?php echo $user['id']; ?></td>
                                    <td><?php echo htmlspecialchars($user['name']); ?></td>
                                    <td><?php echo htmlspecialchars($user['email']); ?></td>
                                    <td><?php echo htmlspecialchars($user['phone'] ?? '-'); ?></td>
                                    <td><?php echo $user['age'] ?? '-'; ?></td>
                                    <td><?php echo ucfirst($user['gender'] ?? '-'); ?></td>
                                    <td>
                                        <span class="badge bg-<?php echo $user['status'] === 'active' ? 'success' : 'secondary'; ?>">
                                            <?php echo ucfirst($user['status']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo date('M d, Y', strtotime($user['created_at'])); ?></td>
                                    <td>
                                        <?php if ($user['last_login']): ?>
                                            <?php echo date('M d, H:i', strtotime($user['last_login'])); ?>
                                        <?php else: ?>
                                            <span class="text-muted">Never</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="btn-group btn-group-sm">
                                            <a href="user-details.php?id=<?php echo $user['id']; ?>" class="btn btn-outline-primary">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <a href="user-edit.php?id=<?php echo $user['id']; ?>" class="btn btn-outline-secondary">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <?php if ($user['status'] === 'active'): ?>
                                                <form method="POST" class="d-inline">
                                                    <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                                    <input type="hidden" name="new_status" value="inactive">
                                                    <button type="submit" name="toggle_status" class="btn btn-outline-warning" 
                                                            onclick="return confirm('Are you sure you want to deactivate this user?')">
                                                        <i class="fas fa-pause"></i>
                                                    </button>
                                                </form>
                                            <?php else: ?>
                                                <form method="POST" class="d-inline">
                                                    <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                                    <input type="hidden" name="new_status" value="active">
                                                    <button type="submit" name="toggle_status" class="btn btn-outline-success" 
                                                            onclick="return confirm('Are you sure you want to activate this user?')">
                                                        <i class="fas fa-play"></i>
                                                    </button>
                                                </form>
                                            <?php endif; ?>
                                            <form method="POST" class="d-inline">
                                                <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                                <button type="submit" name="delete_user" class="btn btn-outline-danger" 
                                                        onclick="return confirm('Are you sure you want to delete this user? This action cannot be undone.')">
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
                    <i class="fas fa-users fa-3x text-muted mb-3"></i>
                    <h5 class="text-muted">No users found</h5>
                    <p class="text-muted">Try adjusting your search criteria or add new users</p>
                    <a href="user-create.php" class="btn btn-primary">
                        <i class="fas fa-plus me-2"></i>Add First User
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>
