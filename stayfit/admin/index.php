<?php
require_once __DIR__ . '/../includes/functions.php';
require_admin();

global $mysqli;

// Total users
$totalUsers = 0;
if ($result = $mysqli->query('SELECT COUNT(*) AS cnt FROM users')) {
    $row = $result->fetch_assoc();
    $totalUsers = (int)$row['cnt'];
    $result->free();
}

// Active subscriptions (plan not null and not expired)
$activeSubs = 0;
if ($result = $mysqli->query("SELECT COUNT(*) AS cnt FROM users WHERE plan IS NOT NULL AND plan_expiry IS NOT NULL AND plan_expiry >= CURDATE()")) {
    $row = $result->fetch_assoc();
    $activeSubs = (int)$row['cnt'];
    $result->free();
}

// Total revenue
$totalRevenue = 0;
if ($result = $mysqli->query("SELECT COALESCE(SUM(amount),0) AS total FROM payments WHERE status = 'success'")) {
    $row = $result->fetch_assoc();
    $totalRevenue = (float)$row['total'];
    $result->free();
}

// Recent users
$recentUsers = [];
if ($result = $mysqli->query('SELECT id, name, email, created_at FROM users ORDER BY created_at DESC LIMIT 10')) {
    while ($row = $result->fetch_assoc()) {
        $recentUsers[] = $row;
    }
    $result->free();
}

$page_title = 'Admin Dashboard – StayFit';
include __DIR__ . '/../includes/header.php';
?>

<div class="container">
    <div class="row mb-4">
        <div class="col-12 d-flex justify-content-between align-items-center">
            <h2 class="mb-0">Admin Dashboard</h2>
            <a href="<?php echo BASE_URL; ?>admin/logout.php" class="btn btn-outline-secondary btn-sm">Logout</a>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card bg-primary text-white h-100">
                <div class="card-body">
                    <h6 class="text-uppercase small mb-1">Users</h6>
                    <h2 class="fw-bold mb-0"><?php echo $totalUsers; ?></h2>
                    <p class="mb-0 small">Total registered users</p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card bg-success text-white h-100">
                <div class="card-body">
                    <h6 class="text-uppercase small mb-1">Active Subscriptions</h6>
                    <h2 class="fw-bold mb-0"><?php echo $activeSubs; ?></h2>
                    <p class="mb-0 small">Users with active plans</p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card bg-warning text-white h-100">
                <div class="card-body">
                    <h6 class="text-uppercase small mb-1">Total Revenue</h6>
                    <h2 class="fw-bold mb-0">₹<?php echo (int)$totalRevenue; ?></h2>
                    <p class="mb-0 small">All-time successful payments</p>
                </div>
            </div>
        </div>
    </div>

    <div class="card shadow-sm border-0">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="mb-0">Recent Users</h5>
                <a href="<?php echo BASE_URL; ?>admin/users.php" class="btn btn-sm btn-outline-primary">Manage Users</a>
            </div>
            <?php if ($recentUsers): ?>
                <div class="table-responsive">
                    <table class="table mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Joined</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentUsers as $u): ?>
                                <tr>
                                    <td><?php echo (int)$u['id']; ?></td>
                                    <td><?php echo e($u['name']); ?></td>
                                    <td><?php echo e($u['email']); ?></td>
                                    <td><?php echo e($u['created_at']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p class="text-muted mb-0">No users registered yet.</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
