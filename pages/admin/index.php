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

// Get dashboard statistics
$stmt = $db->prepare("SELECT COUNT(*) as total_users FROM users WHERE role = 'user'");
$stmt->execute();
$total_users = $stmt->fetch()['total_users'];

$stmt = $db->prepare("SELECT COUNT(*) as active_users FROM users WHERE role = 'user' AND last_login >= DATE_SUB(NOW(), INTERVAL 7 DAY)");
$stmt->execute();
$active_users = $stmt->fetch()['active_users'];

$stmt = $db->prepare("SELECT COUNT(*) as total_nutritionists FROM nutritionists WHERE status = 'active'");
$stmt->execute();
$total_nutritionists = $stmt->fetch()['total_nutritionists'];

$stmt = $db->prepare("SELECT COUNT(*) as total_plans FROM user_plans WHERE status = 'active'");
$stmt->execute();
$total_plans = $stmt->fetch()['total_plans'];

$stmt = $db->prepare("SELECT COUNT(*) as active_subscriptions FROM user_subscriptions WHERE status = 'active'");
$stmt->execute();
$active_subscriptions = $stmt->fetch()['active_subscriptions'];

$stmt = $db->prepare("SELECT SUM(amount) as monthly_revenue FROM payments 
                      WHERE status = 'completed' AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)");
$stmt->execute();
$monthly_revenue = $stmt->fetch()['monthly_revenue'] ?? 0;

// Get recent users
$stmt = $db->prepare("SELECT id, name, email, created_at, last_login FROM users 
                      WHERE role = 'user' ORDER BY created_at DESC LIMIT 5");
$stmt->execute();
$recent_users = $stmt->fetchAll();

// Get recent payments
$stmt = $db->prepare("SELECT p.*, u.name as user_name FROM payments p 
                      LEFT JOIN users u ON p.user_id = u.id 
                      ORDER BY p.created_at DESC LIMIT 5");
$stmt->execute();
$recent_payments = $stmt->fetchAll();

// Get top nutritionists
$stmt = $db->prepare("SELECT n.*, COUNT(up.id) as active_plans 
                      FROM nutritionists n 
                      LEFT JOIN user_plans up ON n.id = up.nutritionist_id AND up.status = 'active'
                      WHERE n.status = 'active' 
                      GROUP BY n.id 
                      ORDER BY active_plans DESC, n.rating DESC 
                      LIMIT 5");
$stmt->execute();
$top_nutritionists = $stmt->fetchAll();

$page_title = "Admin Dashboard - StayFit";
include '../../includes/header.php';
?>

<div class="container-fluid py-4">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h1 class="h3 mb-0">Admin Dashboard</h1>
                <div>
                    <a href="../dashboard.php" class="btn btn-outline-secondary me-2">
                        <i class="fas fa-arrow-left me-2"></i>User Dashboard
                    </a>
                    <a href="users.php" class="btn btn-primary me-2">
                        <i class="fas fa-users me-2"></i>Users
                    </a>
                    <a href="nutritionists.php" class="btn btn-info me-2">
                        <i class="fas fa-user-md me-2"></i>Nutritionists
                    </a>
                    <a href="payments.php" class="btn btn-success">
                        <i class="fas fa-rupee-sign me-2"></i>Payments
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
    
    <!-- Statistics Cards -->
    <div class="row mb-4">
        <div class="col-lg-3 col-md-6">
            <div class="card bg-primary text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h4 class="mb-0"><?php echo $total_users; ?></h4>
                            <small>Total Users</small>
                        </div>
                        <i class="fas fa-users fa-2x opacity-75"></i>
                    </div>
                    <div class="mt-2">
                        <small class="opacity-75">
                            <i class="fas fa-arrow-up me-1"></i>
                            <?php echo $active_users; ?> active this week
                        </small>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6">
            <div class="card bg-info text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h4 class="mb-0"><?php echo $total_nutritionists; ?></h4>
                            <small>Nutritionists</small>
                        </div>
                        <i class="fas fa-user-md fa-2x opacity-75"></i>
                    </div>
                    <div class="mt-2">
                        <small class="opacity-75">
                            <i class="fas fa-check-circle me-1"></i>
                            All verified
                        </small>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6">
            <div class="card bg-success text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h4 class="mb-0"><?php echo $active_subscriptions; ?></h4>
                            <small>Active Plans</small>
                        </div>
                        <i class="fas fa-crown fa-2x opacity-75"></i>
                    </div>
                    <div class="mt-2">
                        <small class="opacity-75">
                            <i class="fas fa-chart-line me-1"></i>
                            <?php echo $total_plans; ?> total plans
                        </small>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6">
            <div class="card bg-warning text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h4 class="mb-0">₹<?php echo number_format($monthly_revenue); ?></h4>
                            <small>Monthly Revenue</small>
                        </div>
                        <i class="fas fa-rupee-sign fa-2x opacity-75"></i>
                    </div>
                    <div class="mt-2">
                        <small class="opacity-75">
                            <i class="fas fa-arrow-up me-1"></i>
                            +12% from last month
                        </small>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="row">
        <!-- Recent Users -->
        <div class="col-lg-6 mb-4">
            <div class="card">
                <div class="card-header">
                    <h6 class="mb-0">Recent Users</h6>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Name</th>
                                    <th>Email</th>
                                    <th>Joined</th>
                                    <th>Last Login</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recent_users as $user): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($user['name']); ?></td>
                                        <td><?php echo htmlspecialchars($user['email']); ?></td>
                                        <td><?php echo date('M d, Y', strtotime($user['created_at'])); ?></td>
                                        <td>
                                            <?php if ($user['last_login']): ?>
                                                <?php echo date('M d, H:i', strtotime($user['last_login'])); ?>
                                            <?php else: ?>
                                                <span class="text-muted">Never</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <a href="user-details.php?id=<?php echo $user['id']; ?>" class="btn btn-sm btn-outline-primary">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Recent Payments -->
        <div class="col-lg-6 mb-4">
            <div class="card">
                <div class="card-header">
                    <h6 class="mb-0">Recent Payments</h6>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>User</th>
                                    <th>Amount</th>
                                    <th>Method</th>
                                    <th>Status</th>
                                    <th>Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recent_payments as $payment): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($payment['user_name'] ?? 'Unknown'); ?></td>
                                        <td>₹<?php echo $payment['amount']; ?></td>
                                        <td><?php echo ucfirst($payment['payment_method']); ?></td>
                                        <td>
                                            <span class="badge bg-<?php 
                                                echo match($payment['status']) {
                                                    'completed' => 'success',
                                                    'pending' => 'warning',
                                                    'failed' => 'danger',
                                                    default => 'secondary'
                                                }; 
                                            ?>">
                                                <?php echo ucfirst($payment['status']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo date('M d, H:i', strtotime($payment['created_at'])); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Top Nutritionists -->
        <div class="col-lg-6 mb-4">
            <div class="card">
                <div class="card-header">
                    <h6 class="mb-0">Top Nutritionists</h6>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Name</th>
                                    <th>Specialization</th>
                                    <th>Rating</th>
                                    <th>Active Plans</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($top_nutritionists as $nutritionist): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($nutritionist['name']); ?></td>
                                        <td><?php echo htmlspecialchars($nutritionist['specialization']); ?></td>
                                        <td>
                                            <span class="badge bg-warning">
                                                <i class="fas fa-star me-1"></i><?php echo $nutritionist['rating']; ?>
                                            </span>
                                        </td>
                                        <td><?php echo $nutritionist['active_plans']; ?></td>
                                        <td>
                                            <a href="nutritionist-details.php?id=<?php echo $nutritionist['id']; ?>" class="btn btn-sm btn-outline-primary">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Quick Actions -->
        <div class="col-lg-6 mb-4">
            <div class="card">
                <div class="card-header">
                    <h6 class="mb-0">Quick Actions</h6>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-6">
                            <a href="users.php" class="btn btn-outline-primary w-100 h-100 d-flex flex-column justify-content-center align-items-center p-3">
                                <i class="fas fa-users fa-2x mb-2"></i>
                                <span>Manage Users</span>
                            </a>
                        </div>
                        <div class="col-6">
                            <a href="nutritionists.php" class="btn btn-outline-info w-100 h-100 d-flex flex-column justify-content-center align-items-center p-3">
                                <i class="fas fa-user-md fa-2x mb-2"></i>
                                <span>Nutritionists</span>
                            </a>
                        </div>
                        <div class="col-6">
                            <a href="payments.php" class="btn btn-outline-success w-100 h-100 d-flex flex-column justify-content-center align-items-center p-3">
                                <i class="fas fa-rupee-sign fa-2x mb-2"></i>
                                <span>Payments</span>
                            </a>
                        </div>
                        <div class="col-6">
                            <a href="settings.php" class="btn btn-outline-warning w-100 h-100 d-flex flex-column justify-content-center align-items-center p-3">
                                <i class="fas fa-cog fa-2x mb-2"></i>
                                <span>Settings</span>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>
