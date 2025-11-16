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

// Get latest metrics
$stmt = $db->prepare("SELECT * FROM user_metrics WHERE user_id = ? ORDER BY created_at DESC LIMIT 1");
$stmt->execute([$user_id]);
$latest_metrics = $stmt->fetch();

// Get metrics history
$stmt = $db->prepare("SELECT * FROM user_metrics WHERE user_id = ? ORDER BY created_at DESC LIMIT 10");
$stmt->execute([$user_id]);
$metrics_history = $stmt->fetchAll();

// Handle new metrics entry
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $weight = (float)$_POST['weight'];
    $height = (float)$_POST['height'];
    $waist = isset($_POST['waist']) ? (float)$_POST['waist'] : null;
    $chest = isset($_POST['chest']) ? (float)$_POST['chest'] : null;
    $hips = isset($_POST['hips']) ? (float)$_POST['hips'] : null;
    $notes = $_POST['notes'] ?? '';
    
    try {
        // Calculate BMI
        $height_m = $height / 100;
        $bmi = round($weight / ($height_m * $height_m), 2);
        
        // Get user age and gender from user table
        $stmt = $db->prepare("SELECT age, gender FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        $user = $stmt->fetch();
        
        // Insert new metrics
        $stmt = $db->prepare("INSERT INTO user_metrics (user_id, weight, height, age, gender, waist, chest, hips, bmi, notes, created_at) 
                              VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");
        $stmt->execute([
            $user_id,
            $weight,
            $height,
            $user['age'],
            $user['gender'],
            $waist,
            $chest,
            $hips,
            $bmi,
            $notes
        ]);
        
        $success = 'Body metrics recorded successfully!';
        
        // Refresh data
        $stmt = $db->prepare("SELECT * FROM user_metrics WHERE user_id = ? ORDER BY created_at DESC LIMIT 1");
        $stmt->execute([$user_id]);
        $latest_metrics = $stmt->fetch();
        
        $stmt = $db->prepare("SELECT * FROM user_metrics WHERE user_id = ? ORDER BY created_at DESC LIMIT 10");
        $stmt->execute([$user_id]);
        $metrics_history = $stmt->fetchAll();
        
    } catch(PDOException $e) {
        $error = 'Failed to save metrics. Please try again.';
    }
}

$page_title = "Body Metrics - StayFit";
include '../includes/header.php';
?>

<div class="container-fluid py-4">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h1 class="h3 mb-0">Body Metrics</h1>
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
    
    <div class="row">
        <!-- Entry Form -->
        <div class="col-lg-6">
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0"><i class="fas fa-plus-circle me-2"></i>Record New Metrics</h5>
                </div>
                <div class="card-body">
                    <form method="POST" id="metricsForm" class="needs-validation" novalidate>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="form-floating">
                                    <input type="number" class="form-control" id="weight" name="weight" 
                                           step="0.1" min="30" max="300" placeholder="Weight" required>
                                    <label for="weight">
                                        <i class="fas fa-weight me-2"></i>Weight (kg)
                                    </label>
                                    <div class="invalid-feedback">Please enter your weight</div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-floating">
                                    <input type="number" class="form-control" id="height" name="height" 
                                           step="0.1" min="100" max="250" placeholder="Height" required
                                           value="<?php echo $latest_metrics['height'] ?? ''; ?>">
                                    <label for="height">
                                        <i class="fas fa-ruler-vertical me-2"></i>Height (cm)
                                    </label>
                                    <div class="invalid-feedback">Please enter your height</div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-floating">
                                    <input type="number" class="form-control" id="waist" name="waist" 
                                           step="0.1" min="50" max="200" placeholder="Waist">
                                    <label for="waist">
                                        <i class="fas fa-circle me-2"></i>Waist (cm)
                                    </label>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-floating">
                                    <input type="number" class="form-control" id="chest" name="chest" 
                                           step="0.1" min="50" max="200" placeholder="Chest">
                                    <label for="chest">
                                        <i class="fas fa-circle me-2"></i>Chest (cm)
                                    </label>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-floating">
                                    <input type="number" class="form-control" id="hips" name="hips" 
                                           step="0.1" min="50" max="200" placeholder="Hips">
                                    <label for="hips">
                                        <i class="fas fa-circle me-2"></i>Hips (cm)
                                    </label>
                                </div>
                            </div>
                            <div class="col-12">
                                <div class="form-floating">
                                    <textarea class="form-control" id="notes" name="notes" 
                                              placeholder="Notes" style="height: 80px"></textarea>
                                    <label for="notes">
                                        <i class="fas fa-sticky-note me-2"></i>Notes (optional)
                                    </label>
                                </div>
                            </div>
                            <div class="col-12">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save me-2"></i>Save Metrics
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- BMI Calculator -->
            <div class="card shadow-sm">
                <div class="card-header bg-info text-white">
                    <h5 class="mb-0"><i class="fas fa-calculator me-2"></i>BMI Calculator</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Weight (kg)</label>
                                <input type="number" class="form-control" id="calcWeight" step="0.1" min="30" max="300">
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Height (cm)</label>
                                <input type="number" class="form-control" id="calcHeight" step="0.1" min="100" max="250">
                            </div>
                            <button type="button" class="btn btn-info" onclick="calculateBMI()">
                                <i class="fas fa-calculator me-2"></i>Calculate BMI
                            </button>
                        </div>
                        <div class="col-md-6">
                            <div id="bmiResult" class="text-center p-3" style="min-height: 150px;">
                                <p class="text-muted">Enter your weight and height to calculate BMI</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Current Stats & History -->
        <div class="col-lg-6">
            <?php if ($latest_metrics): ?>
                <div class="card shadow-sm mb-4">
                    <div class="card-header bg-success text-white">
                        <h5 class="mb-0"><i class="fas fa-chart-line me-2"></i>Current Metrics</h5>
                    </div>
                    <div class="card-body">
                        <div class="row text-center">
                            <div class="col-6">
                                <h4 class="text-primary mb-0"><?php echo $latest_metrics['weight']; ?></h4>
                                <small class="text-muted">Weight (kg)</small>
                            </div>
                            <div class="col-6">
                                <h4 class="text-info mb-0"><?php echo $latest_metrics['bmi']; ?></h4>
                                <small class="text-muted">BMI</small>
                            </div>
                        </div>
                        <hr>
                        <div class="row">
                            <div class="col-6">
                                <p><strong>Height:</strong> <?php echo $latest_metrics['height']; ?> cm</p>
                                <?php if ($latest_metrics['waist']): ?>
                                    <p><strong>Waist:</strong> <?php echo $latest_metrics['waist']; ?> cm</p>
                                <?php endif; ?>
                            </div>
                            <div class="col-6">
                                <?php if ($latest_metrics['chest']): ?>
                                    <p><strong>Chest:</strong> <?php echo $latest_metrics['chest']; ?> cm</p>
                                <?php endif; ?>
                                <?php if ($latest_metrics['hips']): ?>
                                    <p><strong>Hips:</strong> <?php echo $latest_metrics['hips']; ?> cm</p>
                                <?php endif; ?>
                            </div>
                        </div>
                        <p class="mb-0"><small class="text-muted">Last updated: <?php echo date('M d, Y H:i', strtotime($latest_metrics['created_at'])); ?></small></p>
                    </div>
                </div>
            <?php endif; ?>
            
            <!-- History Chart -->
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-warning text-white">
                    <h5 class="mb-0"><i class="fas fa-chart-area me-2"></i>Weight Progress</h5>
                </div>
                <div class="card-body">
                    <canvas id="weightChart" width="400" height="200"></canvas>
                </div>
            </div>
            
            <!-- History Table -->
            <div class="card shadow-sm">
                <div class="card-header bg-secondary text-white">
                    <h5 class="mb-0"><i class="fas fa-history me-2"></i>Recent History</h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Date</th>
                                    <th>Weight (kg)</th>
                                    <th>BMI</th>
                                    <th>Waist (cm)</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($metrics_history): ?>
                                    <?php foreach ($metrics_history as $metrics): ?>
                                        <tr>
                                            <td><?php echo date('M d, Y', strtotime($metrics['created_at'])); ?></td>
                                            <td><?php echo $metrics['weight']; ?></td>
                                            <td>
                                                <span class="badge bg-primary"><?php echo $metrics['bmi']; ?></span>
                                            </td>
                                            <td><?php echo $metrics['waist'] ?: '-'; ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="4" class="text-center text-muted">No metrics recorded yet</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Initialize form validation
    const metricsForm = document.getElementById('metricsForm');
    metricsForm.addEventListener('submit', function(e) {
        if (!metricsForm.checkValidity()) {
            e.preventDefault();
            e.stopPropagation();
        }
        metricsForm.classList.add('was-validated');
    });
    
    // Initialize weight chart
    const ctx = document.getElementById('weightChart').getContext('2d');
    const weightData = <?php echo json_encode(array_reverse(array_column($metrics_history, 'weight'))); ?>;
    const weightLabels = <?php echo json_encode(array_reverse(array_map(function($m) { return date('M d', strtotime($m['created_at'])); }, $metrics_history))); ?>;
    
    new Chart(ctx, {
        type: 'line',
        data: {
            labels: weightLabels,
            datasets: [{
                label: 'Weight (kg)',
                data: weightData,
                borderColor: 'rgb(75, 192, 192)',
                backgroundColor: 'rgba(75, 192, 192, 0.2)',
                tension: 0.1
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: false
                }
            }
        }
    });
});

function calculateBMI() {
    const weight = parseFloat(document.getElementById('calcWeight').value);
    const height = parseFloat(document.getElementById('calcHeight').value);
    
    if (weight && height && weight > 0 && height > 0) {
        const heightM = height / 100;
        const bmi = (weight / (heightM * heightM)).toFixed(1);
        
        let category = '';
        let color = '';
        
        if (bmi < 18.5) {
            category = 'Underweight';
            color = 'info';
        } else if (bmi < 25) {
            category = 'Normal Weight';
            color = 'success';
        } else if (bmi < 30) {
            category = 'Overweight';
            color = 'warning';
        } else {
            category = 'Obese';
            color = 'danger';
        }
        
        document.getElementById('bmiResult').innerHTML = `
            <h4 class="mb-2">BMI: <span class="text-${color}">${bmi}</span></h4>
            <span class="badge bg-${color} fs-6">${category}</span>
            <hr>
            <small class="text-muted">
                BMI Categories:<br>
                Underweight (< 18.5)<br>
                Normal (18.5-24.9)<br>
                Overweight (25-29.9)<br>
                Obese (≥ 30)
            </small>
        `;
    } else {
        document.getElementById('bmiResult').innerHTML = '<p class="text-muted">Please enter valid weight and height</p>';
    }
}
</script>

<?php include '../includes/footer.php'; ?>
