<?php
require_once __DIR__ . '/includes/functions.php';

if (is_logged_in()) {
    redirect('user/dashboard.php');
}

$page_title = 'StayFit – Online Fitness & Diet Tracking';

global $mysqli;
$plans = [];
if ($stmt = $mysqli->prepare('SELECT id, name, price, features FROM subscriptions ORDER BY price ASC LIMIT 3')) {
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $plans[] = $row;
    }
    $stmt->close();
}

include __DIR__ . '/includes/header.php';
?>

<section class="hero-section text-center">
    <div class="container hero-content">
        <h1 class="display-4 fw-bold mb-3">StayFit – Your Online Fitness Coach</h1>
        <p class="lead mb-4">Log your meals, track workouts and monitor progress with a clean, simple dashboard.</p>
        <div class="d-flex justify-content-center gap-3 flex-wrap">
            <a href="<?php echo BASE_URL; ?>signup.php" class="btn btn-success btn-lg">
                Start Free Trial
            </a>
            <a href="<?php echo BASE_URL; ?>login.php" class="btn btn-outline-light btn-lg">
                Login
            </a>
        </div>
    </div>
</section>

<section id="features" class="py-5">
    <div class="container">
        <div class="row mb-4 text-center">
            <div class="col">
                <h2 class="fw-bold">Why StayFit?</h2>
                <p class="text-muted mb-0">Everything you need to stay on top of your fitness journey.</p>
            </div>
        </div>
        <div class="row g-4">
            <div class="col-md-4">
                <div class="card h-100 border-0 shadow-sm text-center p-4">
                    <div class="mb-3 text-success"><i class="fas fa-utensils fa-3x"></i></div>
                    <h5>Smart Food Logging</h5>
                    <p class="text-muted">Choose from a curated food list and track your daily calorie intake in seconds.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card h-100 border-0 shadow-sm text-center p-4">
                    <div class="mb-3 text-primary"><i class="fas fa-dumbbell fa-3x"></i></div>
                    <h5>Workout Tracking</h5>
                    <p class="text-muted">Log your exercises, duration and burned calories with a clean interface.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card h-100 border-0 shadow-sm text-center p-4">
                    <div class="mb-3 text-info"><i class="fas fa-chart-line fa-3x"></i></div>
                    <h5>Progress Insights</h5>
                    <p class="text-muted">Visualize your weight changes and weekly totals with simple charts.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<section id="pricing" class="py-5 bg-white">
    <div class="container">
        <div class="row mb-4 text-center">
            <div class="col">
                <h2 class="fw-bold">Simple Plans</h2>
                <p class="text-muted mb-0">Pick a plan that fits your goals. Upgrade anytime.</p>
            </div>
        </div>
        <div class="row g-4 justify-content-center">
            <?php foreach ($plans as $plan): ?>
                <div class="col-md-4">
                    <div class="card card-plan h-100 shadow-sm text-center">
                        <div class="card-body p-4 d-flex flex-column">
                            <h5 class="card-title mb-1"><?php echo e($plan['name']); ?></h5>
                            <h2 class="fw-bold text-success mb-3">₹<?php echo (int)$plan['price']; ?></h2>
                            <ul class="list-unstyled text-start small flex-grow-1">
                                <?php foreach (explode(',', $plan['features']) as $feature): ?>
                                    <li class="mb-1"><i class="fas fa-check text-success me-2"></i><?php echo e(trim($feature)); ?></li>
                                <?php endforeach; ?>
                            </ul>
                            <a href="<?php echo BASE_URL; ?>signup.php" class="btn btn-success w-100 mt-3">Choose Plan</a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
