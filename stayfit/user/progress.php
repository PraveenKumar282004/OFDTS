<?php
require_once __DIR__ . '/../includes/functions.php';
require_login();

$user_id = current_user_id();

global $mysqli;

// Handle weight update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_weight'])) {
    $weight = (float)($_POST['weight'] ?? 0);
    if ($weight <= 0) {
        set_flash('error', 'Please enter a valid weight.');
        redirect('user/progress.php');
    }

    if ($stmt = $mysqli->prepare('UPDATE users SET weight = ? WHERE id = ?')) {
        $stmt->bind_param('di', $weight, $user_id);
        if ($stmt->execute()) {
            set_flash('success', 'Weight updated successfully.');
        } else {
            set_flash('error', 'Failed to update weight. Please try again.');
        }
        $stmt->close();
    }

    redirect('user/progress.php');
}

// Fetch current weight
$currentWeight = null;
if ($stmt = $mysqli->prepare('SELECT weight FROM users WHERE id = ?')) {
    $stmt->bind_param('i', $user_id);
    $stmt->execute();
    $stmt->bind_result($w);
    if ($stmt->fetch()) {
        $currentWeight = $w;
    }
    $stmt->close();
}

// Last 7 days window
$endDate   = date('Y-m-d');
$startDate = date('Y-m-d', strtotime('-6 days'));

// Weekly calories consumed
$weeklyCalories = 0;
if ($stmt = $mysqli->prepare('SELECT COALESCE(SUM(f.calories * fl.quantity),0) AS total
                              FROM food_logs fl
                              JOIN foods f ON fl.food_id = f.id
                              WHERE fl.user_id = ? AND fl.date BETWEEN ? AND ?')) {
    $stmt->bind_param('iss', $user_id, $startDate, $endDate);
    $stmt->execute();
    $stmt->bind_result($cals);
    if ($stmt->fetch()) {
        $weeklyCalories = (int)$cals;
    }
    $stmt->close();
}

// Weekly workout count
$weeklyWorkouts = 0;
if ($stmt = $mysqli->prepare('SELECT COUNT(*) FROM workout_logs WHERE user_id = ? AND date BETWEEN ? AND ?')) {
    $stmt->bind_param('iss', $user_id, $startDate, $endDate);
    $stmt->execute();
    $stmt->bind_result($cnt);
    if ($stmt->fetch()) {
        $weeklyWorkouts = (int)$cnt;
    }
    $stmt->close();
}

// Prepare simple weight history for last 7 days (flat line using currentWeight if available)
$labels = [];
$data   = [];
for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $labels[] = $date;
    $data[]   = $currentWeight ? (float)$currentWeight : 0;
}

$page_title = 'Progress – StayFit';
include __DIR__ . '/../includes/header.php';
?>

<div class="container">
    <div class="row mb-4">
        <div class="col-12">
            <h2 class="mb-1">Progress</h2>
            <p class="text-muted mb-0">Track your weight and weekly performance.</p>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body">
                    <h6 class="text-muted">Current Weight</h6>
                    <h3 class="fw-bold mb-2"><?php echo $currentWeight ? $currentWeight . ' kg' : '--'; ?></h3>
                    <form method="post" class="row g-2">
                        <div class="col-7">
                            <input type="number" step="0.1" min="1" name="weight" class="form-control" placeholder="Enter weight" required>
                        </div>
                        <div class="col-5 d-grid">
                            <button type="submit" name="update_weight" class="btn btn-success btn-sm">Update</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body">
                    <h6 class="text-muted">Calories This Week</h6>
                    <h3 class="fw-bold mb-0"><?php echo (int)$weeklyCalories; ?> kcal</h3>
                    <p class="small text-muted mb-0">From <?php echo e($startDate); ?> to <?php echo e($endDate); ?>.</p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body">
                    <h6 class="text-muted">Workouts This Week</h6>
                    <h3 class="fw-bold mb-0"><?php echo (int)$weeklyWorkouts; ?></h3>
                    <p class="small text-muted mb-0">Sessions logged in the last 7 days.</p>
                </div>
            </div>
        </div>
    </div>

    <div class="card shadow-sm border-0 mb-4">
        <div class="card-body">
            <h5 class="mb-3">Weight History (last 7 days)</h5>
            <canvas id="weightChart" height="120"></canvas>
        </div>
    </div>
</div>

<script>
const weightCtx = document.getElementById('weightChart');
if (weightCtx) {
    const labels = <?php echo json_encode($labels); ?>;
    const data   = <?php echo json_encode($data); ?>;

    new Chart(weightCtx, {
        type: 'line',
        data: {
            labels: labels,
            datasets: [{
                label: 'Weight (kg)',
                data: data,
                borderColor: '#4CAF50',
                backgroundColor: 'rgba(76, 175, 80, 0.1)',
                tension: 0.3,
                fill: true,
                pointRadius: 3
            }]
        },
        options: {
            responsive: true,
            plugins: { legend: { display: false } },
            scales: {
                x: { display: true },
                y: { display: true }
            }
        }
    });
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
