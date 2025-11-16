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
$date_filter = '';

// Handle search and filters
if (isset($_GET['search'])) {
    $search = sanitize_input($_GET['search']);
}

if (isset($_GET['status'])) {
    $status_filter = $_GET['status'];
}

if (isset($_GET['date_filter'])) {
    $date_filter = $_GET['date_filter'];
}

// Handle payment actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_payment_status'])) {
        $payment_id = sanitize_input($_POST['payment_id']);
        $new_status = $_POST['new_status'];
        
        try {
            $stmt = $db->prepare("UPDATE payments SET status = ? WHERE payment_id = ?");
            $stmt->execute([$new_status, $payment_id]);
            
            // If payment is completed, activate subscription
            if ($new_status === 'completed') {
                $stmt = $db->prepare("SELECT user_id, plan_id FROM payments WHERE payment_id = ?");
                $stmt->execute([$payment_id]);
                $payment = $stmt->fetch();
                
                if ($payment) {
                    $stmt = $db->prepare("UPDATE user_subscriptions SET status = 'active' WHERE user_id = ? AND plan_id = ?");
                    $stmt->execute([$payment['user_id'], $payment['plan_id']]);
                }
            }
            
            $success = 'Payment status updated successfully!';
            
        } catch(PDOException $e) {
            $error = 'Failed to update payment status. Please try again.';
        }
    }
    
    if (isset($_POST['refund_payment'])) {
        $payment_id = sanitize_input($_POST['payment_id']);
        
        try {
            // Update payment status to refunded
            $stmt = $db->prepare("UPDATE payments SET status = 'refunded' WHERE payment_id = ?");
            $stmt->execute([$payment_id]);
            
            // Cancel associated subscription
            $stmt = $db->prepare("SELECT user_id, plan_id FROM payments WHERE payment_id = ?");
            $stmt->execute([$payment_id]);
            $payment = $stmt->fetch();
            
            if ($payment) {
                $stmt = $db->prepare("UPDATE user_subscriptions SET status = 'cancelled', cancelled_at = NOW() WHERE user_id = ? AND plan_id = ?");
                $stmt->execute([$payment['user_id'], $payment['plan_id']]);
            }
            
            $success = 'Payment refunded successfully!';
            
        } catch(PDOException $e) {
            $error = 'Failed to refund payment. Please try again.';
        }
    }
}

// Build query
$query = "SELECT p.*, u.name as user_name, u.email as user_email, sp.plan_type, sp.billing_cycle 
          FROM payments p 
          LEFT JOIN users u ON p.user_id = u.id 
          LEFT JOIN user_subscriptions us ON p.user_id = us.user_id AND p.plan_id = us.plan_id 
          LEFT JOIN subscription_plans sp ON p.plan_id = sp.id";
$params = [];
$where_clauses = [];

if ($search) {
    $where_clauses[] = "(p.payment_id LIKE ? OR u.name LIKE ? OR u.email LIKE ? OR p.transaction_id LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($status_filter) {
    $where_clauses[] = "p.status = ?";
    $params[] = $status_filter;
}

if ($date_filter) {
    switch ($date_filter) {
        case 'today':
            $where_clauses[] = "DATE(p.created_at) = CURDATE()";
            break;
        case 'week':
            $where_clauses[] = "p.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
            break;
        case 'month':
            $where_clauses[] = "p.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
            break;
        case 'year':
            $where_clauses[] = "p.created_at >= DATE_SUB(NOW(), INTERVAL 1 YEAR)";
            break;
    }
}

if (!empty($where_clauses)) {
    $query .= " WHERE " . implode(" AND ", $where_clauses);
}

$query .= " ORDER BY p.created_at DESC";

// Get payments
$stmt = $db->prepare($query);
$stmt->execute($params);
$payments = $stmt->fetchAll();

// Get statistics
$stmt = $db->prepare("SELECT COUNT(*) as total FROM payments");
$stmt->execute();
$total_payments = $stmt->fetch()['total'];

$stmt = $db->prepare("SELECT COUNT(*) as completed FROM payments WHERE status = 'completed'");
$stmt->execute();
$completed_payments = $stmt->fetch()['completed'];

$stmt = $db->prepare("SELECT COUNT(*) as pending FROM payments WHERE status = 'pending'");
$stmt->execute();
$pending_payments = $stmt->fetch()['pending'];

$stmt = $db->prepare("SELECT COUNT(*) as failed FROM payments WHERE status = 'failed'");
$stmt->execute();
$failed_payments = $stmt->fetch()['failed'];

$stmt = $db->prepare("SELECT SUM(amount) as total_revenue FROM payments WHERE status = 'completed'");
$stmt->execute();
$total_revenue = $stmt->fetch()['total_revenue'] ?? 0;

$stmt = $db->prepare("SELECT SUM(amount) as monthly_revenue FROM payments WHERE status = 'completed' AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)");
$stmt->execute();
$monthly_revenue = $stmt->fetch()['monthly_revenue'] ?? 0;

$page_title = "Manage Payments - Admin";
include '../../includes/header.php';
?>

<div class="container-fluid py-4">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h1 class="h3 mb-0">Manage Payments</h1>
                <div>
                    <a href="index.php" class="btn btn-outline-secondary me-2">
                        <i class="fas fa-arrow-left me-2"></i>Dashboard
                    </a>
                    <button class="btn btn-success" onclick="exportPayments()">
                        <i class="fas fa-download me-2"></i>Export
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
        <div class="col-lg-3 col-md-6">
            <div class="card bg-primary text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h4 class="mb-0"><?php echo $total_payments; ?></h4>
                            <small>Total Payments</small>
                        </div>
                        <i class="fas fa-receipt fa-2x opacity-75"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6">
            <div class="card bg-success text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h4 class="mb-0">₹<?php echo number_format($total_revenue); ?></h4>
                            <small>Total Revenue</small>
                        </div>
                        <i class="fas fa-rupee-sign fa-2x opacity-75"></i>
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
                        <i class="fas fa-chart-line fa-2x opacity-75"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6">
            <div class="card bg-info text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h4 class="mb-0"><?php echo $completed_payments; ?></h4>
                            <small>Completed</small>
                        </div>
                        <i class="fas fa-check-circle fa-2x opacity-75"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Payment Status Overview -->
    <div class="row mb-4">
        <div class="col-md-4">
            <div class="card bg-light">
                <div class="card-body">
                    <h6 class="mb-3">Payment Status</h6>
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span>Completed</span>
                        <span class="badge bg-success"><?php echo $completed_payments; ?></span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span>Pending</span>
                        <span class="badge bg-warning"><?php echo $pending_payments; ?></span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center">
                        <span>Failed</span>
                        <span class="badge bg-danger"><?php echo $failed_payments; ?></span>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-8">
            <div class="card bg-light">
                <div class="card-body">
                    <h6 class="mb-3">Quick Actions</h6>
                    <div class="row g-2">
                        <div class="col-6">
                            <a href="?status=pending" class="btn btn-outline-warning w-100">
                                <i class="fas fa-clock me-2"></i>View Pending
                            </a>
                        </div>
                        <div class="col-6">
                            <a href="?status=completed" class="btn btn-outline-success w-100">
                                <i class="fas fa-check me-2"></i>View Completed
                            </a>
                        </div>
                        <div class="col-6">
                            <a href="?status=failed" class="btn btn-outline-danger w-100">
                                <i class="fas fa-times me-2"></i>View Failed
                            </a>
                        </div>
                        <div class="col-6">
                            <a href="?date_filter=today" class="btn btn-outline-primary w-100">
                                <i class="fas fa-calendar-day me-2"></i>Today
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Filters -->
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" class="row g-3">
                <div class="col-md-3">
                    <input type="text" class="form-control" name="search" placeholder="Search payment ID, user, or transaction..." value="<?php echo htmlspecialchars($search); ?>">
                </div>
                <div class="col-md-2">
                    <select class="form-select" name="status">
                        <option value="">All Status</option>
                        <option value="completed" <?php echo $status_filter === 'completed' ? 'selected' : ''; ?>>Completed</option>
                        <option value="pending" <?php echo $status_filter === 'pending' ? 'selected' : ''; ?>>Pending</option>
                        <option value="failed" <?php echo $status_filter === 'failed' ? 'selected' : ''; ?>>Failed</option>
                        <option value="refunded" <?php echo $status_filter === 'refunded' ? 'selected' : ''; ?>>Refunded</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <select class="form-select" name="date_filter">
                        <option value="">All Time</option>
                        <option value="today" <?php echo $date_filter === 'today' ? 'selected' : ''; ?>>Today</option>
                        <option value="week" <?php echo $date_filter === 'week' ? 'selected' : ''; ?>>This Week</option>
                        <option value="month" <?php echo $date_filter === 'month' ? 'selected' : ''; ?>>This Month</option>
                        <option value="year" <?php echo $date_filter === 'year' ? 'selected' : ''; ?>>This Year</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="fas fa-search me-2"></i>Search
                    </button>
                </div>
                <div class="col-md-3">
                    <a href="payments.php" class="btn btn-outline-secondary w-100">
                        <i class="fas fa-times me-2"></i>Clear Filters
                    </a>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Payments Table -->
    <div class="card">
        <div class="card-header">
            <h6 class="mb-0">Payments List</h6>
        </div>
        <div class="card-body p-0">
            <?php if ($payments): ?>
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Payment ID</th>
                                <th>User</th>
                                <th>Amount</th>
                                <th>Plan</th>
                                <th>Method</th>
                                <th>Status</th>
                                <th>Transaction ID</th>
                                <th>Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($payments as $payment): ?>
                                <tr>
                                    <td>
                                        <code><?php echo htmlspecialchars($payment['payment_id']); ?></code>
                                    </td>
                                    <td>
                                        <div>
                                            <strong><?php echo htmlspecialchars($payment['user_name'] ?? 'Unknown'); ?></strong><br>
                                            <small class="text-muted"><?php echo htmlspecialchars($payment['user_email'] ?? ''); ?></small>
                                        </div>
                                    </td>
                                    <td>
                                        <strong>₹<?php echo $payment['amount']; ?></strong>
                                    </td>
                                    <td>
                                        <?php if ($payment['plan_type']): ?>
                                            <span class="badge bg-info"><?php echo ucfirst($payment['plan_type']); ?></span><br>
                                            <small class="text-muted"><?php echo ucfirst($payment['billing_cycle']); ?></small>
                                        <?php else: ?>
                                            -
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo ucfirst($payment['payment_method']); ?></td>
                                    <td>
                                        <span class="badge bg-<?php 
                                            echo match($payment['status']) {
                                                'completed' => 'success',
                                                'pending' => 'warning',
                                                'failed' => 'danger',
                                                'refunded' => 'secondary',
                                                default => 'secondary'
                                            }; 
                                        ?>">
                                            <?php echo ucfirst($payment['status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($payment['transaction_id']): ?>
                                            <code><?php echo htmlspecialchars($payment['transaction_id']); ?></code>
                                        <?php else: ?>
                                            -
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php echo date('M d, Y H:i', strtotime($payment['created_at'])); ?>
                                    </td>
                                    <td>
                                        <div class="btn-group btn-group-sm">
                                            <?php if ($payment['status'] === 'pending'): ?>
                                                <form method="POST" class="d-inline">
                                                    <input type="hidden" name="payment_id" value="<?php echo $payment['payment_id']; ?>">
                                                    <input type="hidden" name="new_status" value="completed">
                                                    <button type="submit" name="update_payment_status" class="btn btn-outline-success" 
                                                            onclick="return confirm('Are you sure you want to mark this payment as completed?')">
                                                        <i class="fas fa-check"></i>
                                                    </button>
                                                </form>
                                                <form method="POST" class="d-inline">
                                                    <input type="hidden" name="payment_id" value="<?php echo $payment['payment_id']; ?>">
                                                    <input type="hidden" name="new_status" value="failed">
                                                    <button type="submit" name="update_payment_status" class="btn btn-outline-danger" 
                                                            onclick="return confirm('Are you sure you want to mark this payment as failed?')">
                                                        <i class="fas fa-times"></i>
                                                    </button>
                                                </form>
                                            <?php endif; ?>
                                            
                                            <?php if ($payment['status'] === 'completed'): ?>
                                                <form method="POST" class="d-inline">
                                                    <input type="hidden" name="payment_id" value="<?php echo $payment['payment_id']; ?>">
                                                    <button type="submit" name="refund_payment" class="btn btn-outline-warning" 
                                                            onclick="return confirm('Are you sure you want to refund this payment? This will cancel the associated subscription.')">
                                                        <i class="fas fa-undo"></i>
                                                    </button>
                                                </form>
                                            <?php endif; ?>
                                            
                                            <button class="btn btn-outline-primary" onclick="viewPaymentDetails('<?php echo $payment['payment_id']; ?>')">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="text-center py-5">
                    <i class="fas fa-receipt fa-3x text-muted mb-3"></i>
                    <h5 class="text-muted">No payments found</h5>
                    <p class="text-muted">Try adjusting your search criteria</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
function viewPaymentDetails(paymentId) {
    // This would open a modal with detailed payment information
    alert('Payment details for: ' + paymentId);
}

function exportPayments() {
    // This would export the current filtered payments to CSV
    const url = window.location.href;
    const exportUrl = url + '&export=1';
    window.open(exportUrl, '_blank');
}
</script>

<?php include '../../includes/footer.php'; ?>
