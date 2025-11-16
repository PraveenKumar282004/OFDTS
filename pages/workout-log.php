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

// Get today's workout logs
$today = date('Y-m-d');
$stmt = $db->prepare("SELECT wl.*, e.name as exercise_name, e.category, e.muscle_group 
                      FROM workout_logs wl 
                      LEFT JOIN exercises e ON wl.exercise_id = e.id 
                      WHERE wl.user_id = ? AND DATE(wl.log_date) = ? 
                      ORDER BY wl.log_time DESC");
$stmt->execute([$user_id, $today]);
$today_logs = $stmt->fetchAll();

// Get today's totals
$stmt = $db->prepare("SELECT 
                      SUM(wl.calories_burned) as total_calories,
                      SUM(wl.duration) as total_duration,
                      COUNT(*) as total_exercises
                      FROM workout_logs wl 
                      WHERE wl.user_id = ? AND DATE(wl.log_date) = ?");
$stmt->execute([$user_id, $today]);
$today_totals = $stmt->fetch();

// Handle workout log entry
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_workout'])) {
        $exercise_name = sanitize_input($_POST['exercise_name']);
        $category = $_POST['category'];
        $duration = (int)$_POST['duration'];
        $intensity = $_POST['intensity'];
        $calories_burned = (int)$_POST['calories_burned'];
        $sets = (int)$_POST['sets'];
        $reps = (int)$_POST['reps'];
        $weight = (float)$_POST['weight'];
        $notes = $_POST['notes'] ?? '';
        
        try {
            // Insert workout log
            $stmt = $db->prepare("INSERT INTO workout_logs (user_id, exercise_name, category, duration, intensity, calories_burned, sets, reps, weight, notes, log_date, log_time) 
                                  VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, CURDATE(), CURTIME())");
            $stmt->execute([
                $user_id,
                $exercise_name,
                $category,
                $duration,
                $intensity,
                $calories_burned,
                $sets,
                $reps,
                $weight,
                $notes
            ]);
            
            $success = 'Workout logged successfully!';
            
            // Refresh data
            $stmt = $db->prepare("SELECT wl.*, e.name as exercise_name, e.category, e.muscle_group 
                                  FROM workout_logs wl 
                                  LEFT JOIN exercises e ON wl.exercise_id = e.id 
                                  WHERE wl.user_id = ? AND DATE(wl.log_date) = ? 
                                  ORDER BY wl.log_time DESC");
            $stmt->execute([$user_id, $today]);
            $today_logs = $stmt->fetchAll();
            
            $stmt = $db->prepare("SELECT 
                                  SUM(wl.calories_burned) as total_calories,
                                  SUM(wl.duration) as total_duration,
                                  COUNT(*) as total_exercises
                                  FROM workout_logs wl 
                                  WHERE wl.user_id = ? AND DATE(wl.log_date) = ?");
            $stmt->execute([$user_id, $today]);
            $today_totals = $stmt->fetch();
            
        } catch(PDOException $e) {
            $error = 'Failed to log workout. Please try again.';
        }
    }
    
    if (isset($_POST['delete_log'])) {
        $log_id = (int)$_POST['log_id'];
        
        try {
            $stmt = $db->prepare("DELETE FROM workout_logs WHERE id = ? AND user_id = ?");
            $stmt->execute([$log_id, $user_id]);
            
            $success = 'Workout log deleted successfully!';
            
            // Refresh data
            $stmt = $db->prepare("SELECT wl.*, e.name as exercise_name, e.category, e.muscle_group 
                                  FROM workout_logs wl 
                                  LEFT JOIN exercises e ON wl.exercise_id = e.id 
                                  WHERE wl.user_id = ? AND DATE(wl.log_date) = ? 
                                  ORDER BY wl.log_time DESC");
            $stmt->execute([$user_id, $today]);
            $today_logs = $stmt->fetchAll();
            
            $stmt = $db->prepare("SELECT 
                                  SUM(wl.calories_burned) as total_calories,
                                  SUM(wl.duration) as total_duration,
                                  COUNT(*) as total_exercises
                                  FROM workout_logs wl 
                                  WHERE wl.user_id = ? AND DATE(wl.log_date) = ?");
            $stmt->execute([$user_id, $today]);
            $today_totals = $stmt->fetch();
            
        } catch(PDOException $e) {
            $error = 'Failed to delete workout log. Please try again.';
        }
    }
}

$page_title = "Workout Log - StayFit";
include '../includes/header.php';
?>

<div class="container-fluid py-4">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h1 class="h3 mb-0">Workout Log</h1>
                <div>
                    <a href="dashboard.php" class="btn btn-outline-secondary me-2">
                        <i class="fas fa-arrow-left me-2"></i>Dashboard
                    </a>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addWorkoutModal">
                        <i class="fas fa-plus me-2"></i>Add Workout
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
    
    <!-- Daily Summary -->
    <div class="row mb-4">
        <div class="col-md-4">
            <div class="card bg-primary text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h4 class="mb-0"><?php echo round($today_totals['total_calories'] ?? 0); ?></h4>
                            <small>Calories Burned</small>
                        </div>
                        <i class="fas fa-fire fa-2x opacity-75"></i>
                    </div>
                    <div class="progress mt-2" style="height: 6px;">
                        <div class="progress-bar bg-white" style="width: <?php echo min(($today_totals['total_calories'] ?? 0) / 500 * 100, 100); ?>%"></div>
                    </div>
                    <small class="opacity-75">Goal: 500 cal</small>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card bg-success text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h4 class="mb-0"><?php echo $today_totals['total_exercises'] ?? 0; ?></h4>
                            <small>Exercises</small>
                        </div>
                        <i class="fas fa-dumbbell fa-2x opacity-75"></i>
                    </div>
                    <div class="progress mt-2" style="height: 6px;">
                        <div class="progress-bar bg-white" style="width: <?php echo min(($today_totals['total_exercises'] ?? 0) / 5 * 100, 100); ?>%"></div>
                    </div>
                    <small class="opacity-75">Goal: 5 exercises</small>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card bg-warning text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h4 class="mb-0"><?php echo $today_totals['total_duration'] ?? 0; ?></h4>
                            <small>Minutes</small>
                        </div>
                        <i class="fas fa-clock fa-2x opacity-75"></i>
                    </div>
                    <div class="progress mt-2" style="height: 6px;">
                        <div class="progress-bar bg-white" style="width: <?php echo min(($today_totals['total_duration'] ?? 0) / 60 * 100, 100); ?>%"></div>
                    </div>
                    <small class="opacity-75">Goal: 60 min</small>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Workout Log Table -->
    <div class="card shadow-sm">
        <div class="card-header bg-white">
            <div class="d-flex justify-content-between align-items-center">
                <h5 class="mb-0">Today's Workouts</h5>
                <div>
                    <input type="date" class="form-control form-control-sm d-inline-block" style="width: auto;" value="<?php echo $today; ?>" id="logDate">
                    <button class="btn btn-sm btn-outline-primary ms-2" onclick="changeDate()">
                        <i class="fas fa-calendar me-1"></i>Change Date
                    </button>
                </div>
            </div>
        </div>
        <div class="card-body p-0">
            <?php if ($today_logs): ?>
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Time</th>
                                <th>Exercise</th>
                                <th>Category</th>
                                <th>Duration</th>
                                <th>Sets x Reps</th>
                                <th>Weight</th>
                                <th>Intensity</th>
                                <th>Calories</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($today_logs as $log): ?>
                                <tr>
                                    <td><?php echo date('H:i', strtotime($log['log_time'])); ?></td>
                                    <td>
                                        <div>
                                            <strong><?php echo htmlspecialchars($log['exercise_name']); ?></strong>
                                            <?php if ($log['muscle_group']): ?>
                                                <br><small class="text-muted"><?php echo htmlspecialchars($log['muscle_group']); ?></small>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="badge bg-<?php 
                                            echo match($log['category']) {
                                                'cardio' => 'danger',
                                                'strength' => 'primary',
                                                'flexibility' => 'info',
                                                'sports' => 'warning',
                                                default => 'secondary'
                                            }; 
                                        ?>">
                                            <?php echo ucfirst($log['category']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo $log['duration']; ?> min</td>
                                    <td>
                                        <?php if ($log['sets'] && $log['reps']): ?>
                                            <?php echo $log['sets']; ?> x <?php echo $log['reps']; ?>
                                        <?php else: ?>
                                            -
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($log['weight']): ?>
                                            <?php echo $log['weight']; ?> kg
                                        <?php else: ?>
                                            -
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="badge bg-<?php 
                                            echo match($log['intensity']) {
                                                'low' => 'success',
                                                'medium' => 'warning',
                                                'high' => 'danger',
                                                default => 'secondary'
                                            }; 
                                        ?>">
                                            <?php echo ucfirst($log['intensity']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo $log['calories_burned']; ?></td>
                                    <td>
                                        <form method="POST" class="d-inline">
                                            <input type="hidden" name="log_id" value="<?php echo $log['id']; ?>">
                                            <button type="submit" name="delete_log" class="btn btn-sm btn-danger" 
                                                    onclick="return confirm('Are you sure you want to delete this workout log?')">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="text-center py-5">
                    <i class="fas fa-dumbbell fa-3x text-muted mb-3"></i>
                    <h5 class="text-muted">No workouts logged today</h5>
                    <p class="text-muted">Start tracking your fitness by adding your first workout</p>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addWorkoutModal">
                        <i class="fas fa-plus me-2"></i>Add Your First Workout
                    </button>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Add Workout Modal -->
<div class="modal fade" id="addWorkoutModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add Workout to Log</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="exercise_name" class="form-label">Exercise Name</label>
                            <input type="text" class="form-control" id="exercise_name" name="exercise_name" required>
                        </div>
                        <div class="col-md-6">
                            <label for="category" class="form-label">Category</label>
                            <select class="form-select" id="category" name="category" required>
                                <option value="">Select category</option>
                                <option value="cardio">Cardio</option>
                                <option value="strength">Strength Training</option>
                                <option value="flexibility">Flexibility</option>
                                <option value="sports">Sports</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label for="duration" class="form-label">Duration (min)</label>
                            <input type="number" class="form-control" id="duration" name="duration" min="1" required>
                        </div>
                        <div class="col-md-3">
                            <label for="intensity" class="form-label">Intensity</label>
                            <select class="form-select" id="intensity" name="intensity" required>
                                <option value="low">Low</option>
                                <option value="medium">Medium</option>
                                <option value="high">High</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label for="calories_burned" class="form-label">Calories Burned</label>
                            <input type="number" class="form-control" id="calories_burned" name="calories_burned" min="0" required>
                        </div>
                        <div class="col-md-3">
                            <label for="weight" class="form-label">Weight (kg)</label>
                            <input type="number" class="form-control" id="weight" name="weight" step="0.1" min="0">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Sets & Reps</label>
                            <div class="row g-2">
                                <div class="col-6">
                                    <input type="number" class="form-control" name="sets" min="0" placeholder="Sets">
                                </div>
                                <div class="col-6">
                                    <input type="number" class="form-control" name="reps" min="0" placeholder="Reps">
                                </div>
                            </div>
                        </div>
                        <div class="col-12">
                            <label for="notes" class="form-label">Notes</label>
                            <textarea class="form-control" id="notes" name="notes" rows="2" placeholder="Any notes about this workout..."></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="add_workout" class="btn btn-primary">
                        <i class="fas fa-plus me-2"></i>Add to Log
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function changeDate() {
    const date = document.getElementById('logDate').value;
    if (date) {
        window.location.href = '?date=' + date;
    }
}

// Auto-focus on exercise name when modal opens
document.getElementById('addWorkoutModal').addEventListener('shown.bs.modal', function () {
    document.getElementById('exercise_name').focus();
});

// Calculate calories based on duration and intensity
document.getElementById('duration')?.addEventListener('input', calculateCalories);
document.getElementById('intensity')?.addEventListener('change', calculateCalories);

function calculateCalories() {
    const duration = parseInt(document.getElementById('duration').value) || 0;
    const intensity = document.getElementById('intensity').value;
    const caloriesField = document.getElementById('calories_burned');
    
    if (duration > 0 && intensity) {
        let caloriesPerMinute = 5; // base rate
        
        switch(intensity) {
            case 'low': caloriesPerMinute = 5; break;
            case 'medium': caloriesPerMinute = 8; break;
            case 'high': caloriesPerMinute = 12; break;
        }
        
        caloriesField.value = duration * caloriesPerMinute;
    }
}
</script>

<?php include '../includes/footer.php'; ?>
