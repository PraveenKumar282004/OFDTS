<?php
require_once '../config/config.php';
require_once '../config/database.php';

// Check if user is logged in
if (!is_logged_in()) {
    redirect('pages/login.php');
}

$user_id = get_user_id();
$success = '';
$error = '';

// Get current subscription
$stmt = $db->prepare("SELECT * FROM user_subscriptions WHERE user_id = ? ORDER BY created_at DESC LIMIT 1");
$stmt->execute([$user_id]);
$current_subscription = $stmt->fetch();

// Get available plans
$stmt = $db->prepare("SELECT * FROM subscription_plans WHERE status = 'active' ORDER BY price ASC");
$stmt->execute();
$plans = $stmt->fetchAll();

// Handle subscription purchase
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['purchase_subscription'])) {
        $plan_id = (int)$_POST['plan_id'];
        $payment_method = $_POST['payment_method'];
        
        try {
            // Get plan details
            $stmt = $db->prepare("SELECT * FROM subscription_plans WHERE id = ? AND status = 'active'");
            $stmt->execute([$plan_id]);
            $plan = $stmt->fetch();
            
            if (!$plan) {
                $error = 'Invalid plan selected.';
            } else {
                // Create payment record (simplified for demo)
                $payment_id = generate_token();
                $stmt = $db->prepare("INSERT INTO payments (user_id, payment_id, amount, payment_method, status, created_at) 
                                      VALUES (?, ?, ?, ?, 'pending', NOW())");
                $stmt->execute([$user_id, $payment_id, $plan['price'], $payment_method]);
                
                // Create/update subscription
                if ($current_subscription) {
                    // Cancel existing subscription
                    $stmt = $db->prepare("UPDATE user_subscriptions SET status = 'cancelled', cancelled_at = NOW() WHERE user_id = ?");
                    $stmt->execute([$user_id]);
                }
                
                // Create new subscription
                $stmt = $db->prepare("INSERT INTO user_subscriptions (user_id, plan_id, plan_type, price, status, payment_id, created_at, expires_at) 
                                      VALUES (?, ?, ?, ?, 'active', ?, NOW(), DATE_ADD(NOW(), INTERVAL 1 MONTH))");
                $stmt->execute([$user_id, $plan_id, $plan['plan_type'], $plan['price'], $payment_id]);
                
                // Simulate payment success
                $stmt = $db->prepare("UPDATE payments SET status = 'completed', transaction_id = 'TXN" . time() . "' WHERE payment_id = ?");
                $stmt->execute([$payment_id]);
                
                $success = 'Subscription activated successfully! Welcome to ' . ucfirst($plan['plan_type']) . ' plan.';
                
                // Refresh subscription data
                $stmt = $db->prepare("SELECT * FROM user_subscriptions WHERE user_id = ? ORDER BY created_at DESC LIMIT 1");
                $stmt->execute([$user_id]);
                $current_subscription = $stmt->fetch();
            }
            
        } catch(PDOException $e) {
            $error = 'Failed to process subscription. Please try again.';
        }
    }
    
    if (isset($_POST['cancel_subscription'])) {
        try {
            if ($current_subscription && $current_subscription['status'] === 'active') {
                $stmt = $db->prepare("UPDATE user_subscriptions SET status = 'cancelled', cancelled_at = NOW() WHERE user_id = ? AND id = ?");
                $stmt->execute([$user_id, $current_subscription['id']]);
                
                $success = 'Subscription cancelled. You will continue to have access until ' . date('M d, Y', strtotime($current_subscription['expires_at']));
                
                // Refresh subscription data
                $stmt = $db->prepare("SELECT * FROM user_subscriptions WHERE user_id = ? ORDER BY created_at DESC LIMIT 1");
                $stmt->execute([$user_id]);
                $current_subscription = $stmt->fetch();
            }
            
        } catch(PDOException $e) {
            $error = 'Failed to cancel subscription. Please try again.';
        }
    }
}

// Get payment history
$stmt = $db->prepare("SELECT * FROM payments WHERE user_id = ? ORDER BY created_at DESC LIMIT 10");
$stmt->execute([$user_id]);
$payment_history = $stmt->fetchAll();

$page_title = "Subscription - StayFit";
include '../includes/header.php';
?>

<div class="container-fluid py-4">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h1 class="h3 mb-0">Subscription Management</h1>
                <a href="dashboard.php" class="btn btn-outline-secondary">
                    <i class="fas fa-arrow-left me-2"></i>Back to Dashboard
                </a>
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
    
    <!-- Current Subscription Status -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card bg-<?php echo $current_subscription && $current_subscription['status'] === 'active' ? 'success' : 'secondary'; ?> text-white">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col-md-8">
                            <h5 class="mb-1">
                                <i class="fas fa-crown me-2"></i>
                                <?php 
                                if ($current_subscription && $current_subscription['status'] === 'active') {
                                    echo ucfirst($current_subscription['plan_type']) . ' Member';
                                } else {
                                    echo 'Free Member';
                                }
                                ?>
                            </h5>
                            <p class="mb-0 opacity-75">
                                <?php 
                                if ($current_subscription && $current_subscription['status'] === 'active') {
                                    echo 'Active since ' . date('M d, Y', strtotime($current_subscription['created_at'])) . 
                                         ' | Expires on ' . date('M d, Y', strtotime($current_subscription['expires_at']));
                                } else {
                                    echo 'Upgrade to Premium to unlock personalized plans, nutritionist consultations, and advanced features';
                                }
                                ?>
                            </p>
                        </div>
                        <div class="col-md-4 text-md-end">
                            <?php if ($current_subscription && $current_subscription['status'] === 'active'): ?>
                                <form method="POST" class="d-inline">
                                    <button type="submit" name="cancel_subscription" class="btn btn-light btn-sm" 
                                            onclick="return confirm('Are you sure you want to cancel your subscription?')">
                                        <i class="fas fa-times me-2"></i>Cancel Subscription
                                    </button>
                                </form>
                            <?php else: ?>
                                <button class="btn btn-light btn-sm" data-bs-toggle="modal" data-bs-target="#upgradeModal">
                                    <i class="fas fa-rocket me-2"></i>Upgrade Now
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Available Plans -->
    <div class="row mb-4">
        <div class="col-12">
            <h4 class="mb-3">Available Plans</h4>
            <div class="row g-3">
                <?php foreach ($plans as $plan): ?>
                    <div class="col-md-4">
                        <div class="card h-100 <?php echo ($current_subscription && $current_subscription['plan_id'] == $plan['id']) ? 'border-success' : ''; ?>">
                            <div class="card-header bg-<?php echo $plan['plan_type'] === 'premium' ? 'warning' : 'primary'; ?> text-white text-center">
                                <h6 class="mb-0"><?php echo ucfirst($plan['plan_type']); ?> Plan</h6>
                            </div>
                            <div class="card-body text-center">
                                <h3 class="text-<?php echo $plan['plan_type'] === 'premium' ? 'warning' : 'primary'; ?>">
                                    ₹<?php echo $plan['price']; ?><span class="fs-6 text-muted">/<?php echo $plan['billing_cycle']; ?></span>
                                </h3>
                                <ul class="list-unstyled text-start small mb-3">
                                    <?php 
                                    $features = explode(',', $plan['features']);
                                    foreach ($features as $feature) {
                                        echo '<li><i class="fas fa-check text-success me-2"></i>' . trim($feature) . '</li>';
                                    }
                                    ?>
                                </ul>
                                <?php if ($current_subscription && $current_subscription['plan_id'] == $plan['id']): ?>
                                    <span class="badge bg-success">Current Plan</span>
                                <?php else: ?>
                                    <button class="btn btn-<?php echo $plan['plan_type'] === 'premium' ? 'warning' : 'primary'; ?> btn-sm w-100" 
                                            data-bs-toggle="modal" data-bs-target="#paymentModal<?php echo $plan['id']; ?>">
                                        Choose Plan
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    
    <!-- Payment History -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h6 class="mb-0">Payment History</h6>
                </div>
                <div class="card-body p-0">
                    <?php if ($payment_history): ?>
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Date</th>
                                        <th>Payment ID</th>
                                        <th>Amount</th>
                                        <th>Method</th>
                                        <th>Status</th>
                                        <th>Transaction ID</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($payment_history as $payment): ?>
                                        <tr>
                                            <td><?php echo date('M d, Y H:i', strtotime($payment['created_at'])); ?></td>
                                            <td><?php echo htmlspecialchars($payment['payment_id']); ?></td>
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
                                            <td><?php echo $payment['transaction_id'] ?: '-'; ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-4">
                            <i class="fas fa-receipt fa-2x text-muted mb-2"></i>
                            <p class="text-muted">No payment history available</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Payment Modals for each plan -->
<?php foreach ($plans as $plan): ?>
    <div class="modal fade" id="paymentModal<?php echo $plan['id']; ?>" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Complete Your Purchase</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="plan_id" value="<?php echo $plan['id']; ?>">
                        
                        <div class="mb-3">
                            <h6>Order Summary</h6>
                            <div class="card bg-light">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <span><?php echo ucfirst($plan['plan_type']); ?> Plan</span>
                                        <span class="fw-bold">₹<?php echo $plan['price']; ?></span>
                                    </div>
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <small class="text-muted">Billing Cycle</small>
                                        <small><?php echo ucfirst($plan['billing_cycle']); ?></small>
                                    </div>
                                    <hr>
                                    <div class="d-flex justify-content-between align-items-center">
                                        <strong>Total</strong>
                                        <strong class="text-primary">₹<?php echo $plan['price']; ?></strong>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <h6>Payment Method</h6>
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="radio" name="payment_method" id="credit_card" value="credit_card" checked>
                                <label class="form-check-label" for="credit_card">
                                    <i class="fas fa-credit-card me-2"></i>Credit/Debit Card
                                </label>
                            </div>
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="radio" name="payment_method" id="upi" value="upi">
                                <label class="form-check-label" for="upi">
                                    <i class="fas fa-mobile-alt me-2"></i>UPI Payment
                                </label>
                            </div>
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="radio" name="payment_method" id="netbanking" value="netbanking">
                                <label class="form-check-label" for="netbanking">
                                    <i class="fas fa-university me-2"></i>Net Banking
                                </label>
                            </div>
                        </div>
                        
                        <div class="alert alert-info">
                            <i class="fas fa-shield-alt me-2"></i>
                            Your payment information is secure and encrypted. We never store your card details.
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="purchase_subscription" class="btn btn-primary">
                            <i class="fas fa-lock me-2"></i>Pay ₹<?php echo $plan['price']; ?>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php endforeach; ?>

<!-- Upgrade Modal -->
<div class="modal fade" id="upgradeModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Choose Your Plan</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="text-center mb-3">
                    <i class="fas fa-crown fa-3x text-warning mb-3"></i>
                    <h5>Unlock Premium Features</h5>
                    <p class="text-muted">Get personalized plans, nutritionist consultations, and advanced analytics</p>
                </div>
                <div class="row g-2">
                    <?php foreach ($plans as $plan): ?>
                        <div class="col-12">
                            <button class="btn btn-<?php echo $plan['plan_type'] === 'premium' ? 'warning' : 'primary'; ?> w-100" 
                                    data-bs-toggle="modal" data-bs-target="#paymentModal<?php echo $plan['id']; ?>"
                                    data-bs-dismiss="modal">
                                <?php echo ucfirst($plan['plan_type']); ?> - ₹<?php echo $plan['price']; ?>/<?php echo $plan['billing_cycle']; ?>
                            </button>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
