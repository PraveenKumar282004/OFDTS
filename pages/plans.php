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

// Get user's active plans
$stmt = $db->prepare("SELECT * FROM user_plans WHERE user_id = ? AND status = 'active' ORDER BY created_at DESC");
$stmt->execute([$user_id]);
$active_plans = $stmt->fetchAll();

// Get available nutritionists
$stmt = $db->prepare("SELECT * FROM nutritionists WHERE status = 'active' ORDER BY rating DESC LIMIT 6");
$stmt->execute();
$nutritionists = $stmt->fetchAll();

// Get user's subscription status
$stmt = $db->prepare("SELECT * FROM user_subscriptions WHERE user_id = ? AND status = 'active' ORDER BY created_at DESC LIMIT 1");
$stmt->execute([$user_id]);
$subscription = $stmt->fetch();

// Handle plan purchase
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['purchase_plan'])) {
        $plan_type = $_POST['plan_type'];
        $nutritionist_id = (int)$_POST['nutritionist_id'];
        $duration = (int)$_POST['duration'];
        
        try {
            // Check if user has active subscription
            if (!$subscription) {
                $error = 'You need an active subscription to purchase plans. Please subscribe first.';
            } else {
                // Calculate price based on duration and plan type
                $base_price = match($plan_type) {
                    'diet' => 999,
                    'workout' => 799,
                    'combined' => 1499,
                    default => 0
                };
                
                $duration_multiplier = match($duration) {
                    1 => 1,
                    3 => 2.5,
                    6 => 4,
                    12 => 6,
                    default => 1
                };
                
                $total_price = $base_price * $duration_multiplier;
                
                // Create user plan record
                $stmt = $db->prepare("INSERT INTO user_plans (user_id, nutritionist_id, plan_type, duration, price, status, created_at) 
                                      VALUES (?, ?, ?, ?, ?, 'pending', NOW())");
                $stmt->execute([$user_id, $nutritionist_id, $plan_type, $duration, $total_price]);
                
                $success = 'Plan purchased successfully! The nutritionist will contact you soon.';
                
                // Refresh plans
                $stmt = $db->prepare("SELECT * FROM user_plans WHERE user_id = ? AND status = 'active' ORDER BY created_at DESC");
                $stmt->execute([$user_id]);
                $active_plans = $stmt->fetchAll();
            }
            
        } catch(PDOException $e) {
            $error = 'Failed to purchase plan. Please try again.';
        }
    }
}

$page_title = "Diet & Fitness Plans - StayFit";
include '../includes/header.php';
?>

<div class="container-fluid py-4">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h1 class="h3 mb-0">Diet & Fitness Plans</h1>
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
    
    <!-- Subscription Status -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card bg-<?php echo $subscription ? 'success' : 'warning'; ?> text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="mb-1">
                                <i class="fas fa-crown me-2"></i>
                                <?php echo $subscription ? 'Premium Member' : 'Free Member'; ?>
                            </h5>
                            <p class="mb-0 opacity-75">
                                <?php echo $subscription ? 'You have access to all premium features' : 'Upgrade to Premium to unlock personalized plans'; ?>
                            </p>
                        </div>
                        <div>
                            <?php if ($subscription): ?>
                                <span class="badge bg-white text-dark fs-6">
                                    <?php echo ucfirst($subscription['plan_type']); ?> Plan
                                </span>
                            <?php else: ?>
                                <button class="btn btn-light" data-bs-toggle="modal" data-bs-target="#subscriptionModal">
                                    <i class="fas fa-rocket me-2"></i>Upgrade Now
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Active Plans -->
    <?php if ($active_plans): ?>
        <div class="row mb-4">
            <div class="col-12">
                <h4 class="mb-3">Your Active Plans</h4>
                <div class="row g-3">
                    <?php foreach ($active_plans as $plan): ?>
                        <div class="col-md-6">
                            <div class="card border-success">
                                <div class="card-header bg-success text-white">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <h6 class="mb-0">
                                            <i class="fas fa-<?php echo $plan['plan_type'] === 'diet' ? 'utensils' : 'dumbbell'; ?> me-2"></i>
                                            <?php echo ucfirst($plan['plan_type']); ?> Plan
                                        </h6>
                                        <span class="badge bg-white text-success">Active</span>
                                    </div>
                                </div>
                                <div class="card-body">
                                    <p class="mb-2">
                                        <strong>Nutritionist:</strong> <?php echo htmlspecialchars($plan['nutritionist_name'] ?? 'Assigned'); ?>
                                    </p>
                                    <p class="mb-2">
                                        <strong>Duration:</strong> <?php echo $plan['duration']; ?> months
                                    </p>
                                    <p class="mb-2">
                                        <strong>Started:</strong> <?php echo date('M d, Y', strtotime($plan['created_at'])); ?>
                                    </p>
                                    <p class="mb-2">
                                        <strong>Ends:</strong> <?php echo date('M d, Y', strtotime($plan['created_at'] . ' + ' . $plan['duration'] . ' months')); ?>
                                    </p>
                                    <div class="d-flex gap-2">
                                        <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#viewPlanModal<?php echo $plan['id']; ?>">
                                            <i class="fas fa-eye me-1"></i>View Plan
                                        </button>
                                        <button class="btn btn-sm btn-outline-info" data-bs-toggle="modal" data-bs-target="#contactModal<?php echo $plan['id']; ?>">
                                            <i class="fas fa-comments me-1"></i>Contact
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>
    
    <!-- Available Nutritionists -->
    <div class="row">
        <div class="col-12">
            <h4 class="mb-3">Expert Nutritionists</h4>
            <div class="row g-3">
                <?php foreach ($nutritionists as $nutritionist): ?>
                    <div class="col-md-6 col-lg-4">
                        <div class="card h-100">
                            <div class="card-body">
                                <div class="d-flex align-items-center mb-3">
                                    <img src="https://picsum.photos/seed/<?php echo $nutritionist['id']; ?>/60/60.jpg" 
                                         class="rounded-circle me-3" width="60" height="60" alt="<?php echo htmlspecialchars($nutritionist['name']); ?>">
                                    <div>
                                        <h6 class="mb-0"><?php echo htmlspecialchars($nutritionist['name']); ?></h6>
                                        <p class="text-muted small mb-0"><?php echo htmlspecialchars($nutritionist['specialization']); ?></p>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <small class="text-muted">Rating</small>
                                        <span class="badge bg-warning">
                                            <i class="fas fa-star me-1"></i><?php echo $nutritionist['rating']; ?>
                                        </span>
                                    </div>
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <small class="text-muted">Experience</small>
                                        <span><?php echo $nutritionist['experience_years']; ?> years</span>
                                    </div>
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <small class="text-muted">Consultations</small>
                                        <span><?php echo $nutritionist['total_consultations']; ?></span>
                                    </div>
                                </div>
                                <p class="small text-muted mb-3"><?php echo htmlspecialchars(substr($nutritionist['bio'], 0, 100)); ?>...</p>
                                <div class="d-grid gap-2">
                                    <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#nutritionistModal<?php echo $nutritionist['id']; ?>">
                                        <i class="fas fa-info-circle me-1"></i>View Profile
                                    </button>
                                    <button class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#purchaseModal<?php echo $nutritionist['id']; ?>">
                                        <i class="fas fa-shopping-cart me-1"></i>Purchase Plan
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<!-- Subscription Modal -->
<div class="modal fade" id="subscriptionModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Choose Your Subscription</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-12">
                        <div class="card border-primary">
                            <div class="card-header bg-primary text-white text-center">
                                <h6 class="mb-0">Basic Plan</h6>
                            </div>
                            <div class="card-body text-center">
                                <h3 class="text-primary">₹299<span class="fs-6 text-muted">/month</span></h3>
                                <ul class="list-unstyled text-start small">
                                    <li><i class="fas fa-check text-success me-2"></i>Basic workout plans</li>
                                    <li><i class="fas fa-check text-success me-2"></i>General diet guidelines</li>
                                    <li><i class="fas fa-check text-success me-2"></i>Progress tracking</li>
                                    <li><i class="fas fa-times text-danger me-2"></i>Personal nutritionist</li>
                                    <li><i class="fas fa-times text-danger me-2"></i>Custom plans</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                    <div class="col-12">
                        <div class="card border-warning">
                            <div class="card-header bg-warning text-white text-center">
                                <h6 class="mb-0">Premium Plan</h6>
                            </div>
                            <div class="card-body text-center">
                                <h3 class="text-warning">₹599<span class="fs-6 text-muted">/month</span></h3>
                                <ul class="list-unstyled text-start small">
                                    <li><i class="fas fa-check text-success me-2"></i>Custom workout plans</li>
                                    <li><i class="fas fa-check text-success me-2"></i>Personalized diet plans</li>
                                    <li><i class="fas fa-check text-success me-2"></i>Nutritionist consultation</li>
                                    <li><i class="fas fa-check text-success me-2"></i>Priority support</li>
                                    <li><i class="fas fa-check text-success me-2"></i>Advanced analytics</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-warning">Choose Premium</button>
            </div>
        </div>
    </div>
</div>

<!-- Purchase Plan Modals (generated for each nutritionist) -->
<?php foreach ($nutritionists as $nutritionist): ?>
    <div class="modal fade" id="purchaseModal<?php echo $nutritionist['id']; ?>" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Purchase Plan - <?php echo htmlspecialchars($nutritionist['name']); ?></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="nutritionist_id" value="<?php echo $nutritionist['id']; ?>">
                        <div class="mb-3">
                            <label class="form-label">Plan Type</label>
                            <select class="form-select" name="plan_type" required>
                                <option value="diet">Diet Plan Only - ₹999/month</option>
                                <option value="workout">Workout Plan Only - ₹799/month</option>
                                <option value="combined">Combined Diet + Workout - ₹1499/month</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Duration</label>
                            <select class="form-select" name="duration" required>
                                <option value="1">1 Month</option>
                                <option value="3">3 Months (Save 25%)</option>
                                <option value="6">6 Months (Save 40%)</option>
                                <option value="12">12 Months (Save 50%)</option>
                            </select>
                        </div>
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            The nutritionist will create a personalized plan based on your goals, preferences, and health information.
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="purchase_plan" class="btn btn-primary">
                            <i class="fas fa-shopping-cart me-2"></i>Purchase Plan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php endforeach; ?>

<?php include '../includes/footer.php'; ?>
