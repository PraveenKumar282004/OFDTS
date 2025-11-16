<?php
require_once __DIR__ . '/../includes/functions.php';
require_login();

$user_id = current_user_id();

global $mysqli;

// User info
$user = null;
if ($stmt = $mysqli->prepare('SELECT name, plan, plan_expiry FROM users WHERE id = ?')) {
    $stmt->bind_param('i', $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    $stmt->close();
}

$today = date('Y-m-d');

// Today's calories consumed
$todayCalories = 0;
if ($stmt = $mysqli->prepare('SELECT COALESCE(SUM(f.calories * fl.quantity),0) AS total FROM food_logs fl JOIN foods f ON fl.food_id = f.id WHERE fl.user_id = ? AND fl.date = ?')) {
    $stmt->bind_param('is', $user_id, $today);
    $stmt->execute();
    $stmt->bind_result($total);
    if ($stmt->fetch()) {
        $todayCalories = (int)$total;
    }
    $stmt->close();
}

// Today's workout minutes and calories burned
$workMinutes = 0;
$workCalories = 0;
if ($stmt = $mysqli->prepare('SELECT COALESCE(SUM(wl.duration),0) AS mins, COALESCE(SUM(e.calories_per_min * wl.duration),0) AS burned FROM workout_logs wl JOIN exercises e ON wl.exercise_id = e.id WHERE wl.user_id = ? AND wl.date = ?')) {
    $stmt->bind_param('is', $user_id, $today);
    $stmt->execute();
    $stmt->bind_result($mins, $burned);
    if ($stmt->fetch()) {
        $workMinutes  = (int)$mins;
        $workCalories = (int)$burned;
    }
    $stmt->close();
}

$page_title = 'Dashboard – StayFit';
include __DIR__ . '/../includes/header.php';
?>

<div class="container">
    <div class="row mb-4">
        <div class="col-12">
            <h2 class="fw-bold mb-1">Hi, <?php echo e($user['name'] ?? 'Athlete'); ?> 👋</h2>
            <p class="text-muted mb-0">Here is your summary for today (<?php echo e($today); ?>).</p>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h6 class="text-muted mb-0">Calories Consumed</h6>
                        <i class="fas fa-fire text-warning"></i>
                    </div>
                    <h2 class="fw-bold mb-1"><?php echo $todayCalories; ?> kcal</h2>
                    <p class="mb-0 small text-muted">From all meals logged today.</p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h6 class="text-muted mb-0">Workout Summary</h6>
                        <i class="fas fa-dumbbell text-success"></i>
                    </div>
                    <h2 class="fw-bold mb-1"><?php echo $workMinutes; ?> min</h2>
                    <p class="mb-0 small text-muted"><?php echo $workCalories; ?> kcal burned today.</p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h6 class="text-muted mb-0">Subscription</h6>
                        <i class="fas fa-crown text-primary"></i>
                    </div>
                    <?php if (!empty($user['plan'])): ?>
                        <p class="mb-1">Active plan ID: <strong><?php echo (int)$user['plan']; ?></strong></p>
                        <p class="mb-0 small text-muted">Expires on <?php echo e($user['plan_expiry']); ?></p>
                    <?php else: ?>
                        <p class="mb-1">No active plan.</p>
                        <p class="mb-0 small"><a href="<?php echo BASE_URL; ?>user/plans.php">View plans</a></p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-md-3 col-6">
            <a href="<?php echo BASE_URL; ?>user/food.php" class="btn btn-outline-success w-100 py-3">
                <i class="fas fa-utensils me-2"></i>Log Food
            </a>
        </div>
        <div class="col-md-3 col-6">
            <a href="<?php echo BASE_URL; ?>user/workout.php" class="btn btn-outline-primary w-100 py-3">
                <i class="fas fa-dumbbell me-2"></i>Log Workout
            </a>
        </div>
        <div class="col-md-3 col-6">
            <a href="<?php echo BASE_URL; ?>user/progress.php" class="btn btn-outline-info w-100 py-3">
                <i class="fas fa-chart-line me-2"></i>View Progress
            </a>
        </div>
        <div class="col-md-3 col-6">
            <a href="<?php echo BASE_URL; ?>user/plans.php" class="btn btn-outline-warning w-100 py-3">
                <i class="fas fa-credit-card me-2"></i>View Plan
            </a>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
