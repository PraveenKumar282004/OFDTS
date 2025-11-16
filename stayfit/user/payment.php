<?php
require_once __DIR__ . '/../includes/functions.php';
require_login();

$user_id = current_user_id();

global $mysqli;

// Get plan_id from GET or POST
$plan_id = (int)($_GET['plan_id'] ?? ($_POST['plan_id'] ?? 0));

// Fetch plan details
$plan = null;
if ($plan_id > 0 && $stmt = $mysqli->prepare('SELECT id, name, price, features FROM subscriptions WHERE id = ?')) {
    $stmt->bind_param('i', $plan_id);
    $stmt->execute();
    $plan = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

if (!$plan) {
    set_flash('error', 'Invalid plan selected.');
    redirect('user/plans.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['pay_now'])) {
    $method = $_POST['method'] ?? '';
    if (!in_array($method, ['upi', 'card'], true)) {
        set_flash('error', 'Please select a valid payment method.');
        redirect('user/payment.php?plan_id=' . $plan_id);
    }

    $amount = (float)$plan['price'];

    $mysqli->begin_transaction();

    // Insert payment as success
    if ($stmt = $mysqli->prepare('INSERT INTO payments (user_id, plan_id, amount, method, status, date) VALUES (?,?,?,?,"success",NOW())')) {
        $stmt->bind_param('iids', $user_id, $plan_id, $amount, $method);
        if (!$stmt->execute()) {
            $stmt->close();
            $mysqli->rollback();
            set_flash('error', 'Payment failed while saving transaction.');
            redirect('user/payment.php?plan_id=' . $plan_id);
        }
        $stmt->close();
    } else {
        $mysqli->rollback();
        set_flash('error', 'Payment failed while saving transaction.');
        redirect('user/payment.php?plan_id=' . $plan_id);
    }

    // Update user plan and expiry (30 days from today)
    $expiry = date('Y-m-d', strtotime('+30 days'));
    if ($stmt = $mysqli->prepare('UPDATE users SET plan = ?, plan_expiry = ? WHERE id = ?')) {
        $stmt->bind_param('isi', $plan_id, $expiry, $user_id);
        if (!$stmt->execute()) {
            $stmt->close();
            $mysqli->rollback();
            set_flash('error', 'Payment captured but failed to activate plan. Please contact support.');
            redirect('user/plans.php');
        }
        $stmt->close();
    } else {
        $mysqli->rollback();
        set_flash('error', 'Payment captured but failed to activate plan. Please contact support.');
        redirect('user/plans.php');
    }

    $mysqli->commit();

    set_flash('success', 'Payment successful! Your plan has been activated until ' . $expiry . '.');
    redirect('user/plans.php');
}

$page_title = 'Payment – StayFit';
include __DIR__ . '/../includes/header.php';

?>

<div class="container">
    <div class="row justify-content-center mt-4">
        <div class="col-lg-6">
            <div class="card shadow-sm border-0">
                <div class="card-body p-4">
                    <h3 class="mb-3">Confirm Payment</h3>
                    <p class="text-muted mb-4">You're purchasing the following plan:</p>

                    <div class="mb-3 p-3 border rounded bg-light">
                        <h5 class="mb-1"><?php echo e($plan['name']); ?></h5>
                        <h4 class="fw-bold text-success mb-2">₹<?php echo (int)$plan['price']; ?></h4>
                        <ul class="list-unstyled small mb-0">
                            <?php foreach (explode(',', $plan['features']) as $feature): ?>
                                <li class="mb-1"><i class="fas fa-check text-success me-2"></i><?php echo e(trim($feature)); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>

                    <form method="post">
                        <input type="hidden" name="plan_id" value="<?php echo (int)$plan_id; ?>">
                        <div class="mb-3">
                            <label class="form-label">Payment Method</label>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="method" id="method_upi" value="upi" checked>
                                <label class="form-check-label" for="method_upi">UPI</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="method" id="method_card" value="card">
                                <label class="form-check-label" for="method_card">Card</label>
                            </div>
                        </div>
                        <div class="d-grid gap-2">
                            <button type="submit" name="pay_now" class="btn btn-success btn-lg">Pay Now</button>
                            <a href="<?php echo BASE_URL; ?>user/plans.php" class="btn btn-outline-secondary">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
