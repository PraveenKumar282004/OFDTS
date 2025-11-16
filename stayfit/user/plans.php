<?php
require_once __DIR__ . '/../includes/functions.php';
require_login();

$user_id = current_user_id();

global $mysqli;

// Fetch available subscriptions
$plans = [];
if ($result = $mysqli->query('SELECT id, name, price, features FROM subscriptions ORDER BY price ASC')) {
    while ($row = $result->fetch_assoc()) {
        $plans[] = $row;
    }
    $result->free();
}

// Fetch current user plan
$currentPlan = null;
if ($stmt = $mysqli->prepare('SELECT u.plan, u.plan_expiry, s.name FROM users u LEFT JOIN subscriptions s ON u.plan = s.id WHERE u.id = ?')) {
    $stmt->bind_param('i', $user_id);
    $stmt->execute();
    $currentPlan = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

$page_title = 'Subscriptions – StayFit';
include __DIR__ . '/../includes/header.php';
?>

<div class="container">
    <div class="row mb-4">
        <div class="col-12">
            <h2 class="mb-1">Subscriptions</h2>
            <p class="text-muted mb-0">Choose a plan that fits your goals.</p>
        </div>
    </div>

    <div class="row mb-4">
        <div class="col-12">
            <div class="card shadow-sm border-0">
                <div class="card-body">
                    <h6 class="text-muted mb-1">Current Plan</h6>
                    <?php if (!empty($currentPlan['plan'])): ?>
                        <p class="mb-0">Plan: <strong><?php echo e($currentPlan['name']); ?></strong></p>
                        <p class="mb-0 small text-muted">Expires on <?php echo e($currentPlan['plan_expiry']); ?></p>
                    <?php else: ?>
                        <p class="mb-0">You don't have an active plan.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <?php foreach ($plans as $plan): ?>
            <div class="col-md-4">
                <div class="card card-plan shadow-sm h-100">
                    <div class="card-body d-flex flex-column">
                        <h5 class="card-title mb-1"><?php echo e($plan['name']); ?></h5>
                        <h2 class="fw-bold text-success mb-3">₹<?php echo (int)$plan['price']; ?></h2>
                        <ul class="list-unstyled small flex-grow-1">
                            <?php foreach (explode(',', $plan['features']) as $feature): ?>
                                <li class="mb-1"><i class="fas fa-check text-success me-2"></i><?php echo e(trim($feature)); ?></li>
                            <?php endforeach; ?>
                        </ul>
                        <a href="<?php echo BASE_URL; ?>user/payment.php?plan_id=<?php echo (int)$plan['id']; ?>" class="btn btn-success w-100 mt-3">Buy</a>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
