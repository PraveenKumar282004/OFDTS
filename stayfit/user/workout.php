<?php
require_once __DIR__ . '/../includes/functions.php';
require_login();

$user_id = current_user_id();
$today   = date('Y-m-d');

global $mysqli;

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Add workout log
    if (isset($_POST['add_workout'])) {
        $exercise_id = (int)($_POST['exercise_id'] ?? 0);
        $duration    = (int)($_POST['duration'] ?? 0);

        if ($exercise_id <= 0 || $duration <= 0) {
            set_flash('error', 'Please select an exercise and enter valid duration.');
            redirect('user/workout.php');
        }

        if ($stmt = $mysqli->prepare('INSERT INTO workout_logs (user_id, exercise_id, duration, date) VALUES (?,?,?,?)')) {
            $stmt->bind_param('iiis', $user_id, $exercise_id, $duration, $today);
            if ($stmt->execute()) {
                set_flash('success', 'Workout logged successfully.');
            } else {
                set_flash('error', 'Failed to log workout. Please try again.');
            }
            $stmt->close();
        } else {
            set_flash('error', 'Failed to log workout. Please try again.');
        }

        redirect('user/workout.php');
    }

    // Delete workout log
    if (isset($_POST['delete_log'])) {
        $log_id = (int)($_POST['log_id'] ?? 0);

        if ($log_id > 0 && $stmt = $mysqli->prepare('DELETE FROM workout_logs WHERE id = ? AND user_id = ?')) {
            $stmt->bind_param('ii', $log_id, $user_id);
            if ($stmt->execute()) {
                set_flash('success', 'Workout entry deleted.');
            } else {
                set_flash('error', 'Failed to delete workout entry.');
            }
            $stmt->close();
        } else {
            set_flash('error', 'Invalid workout entry selected.');
        }

        redirect('user/workout.php');
    }
}

// Fetch exercises
$exercises = [];
if ($result = $mysqli->query('SELECT id, name, category, calories_per_min, video_url FROM exercises ORDER BY name')) {
    while ($row = $result->fetch_assoc()) {
        $exercises[] = $row;
    }
    $result->free();
}

// Fetch today's workouts
$logs = [];
if ($stmt = $mysqli->prepare('SELECT wl.id, wl.duration, e.name, e.category, e.calories_per_min
                               FROM workout_logs wl
                               JOIN exercises e ON wl.exercise_id = e.id
                               WHERE wl.user_id = ? AND wl.date = ?
                               ORDER BY wl.id DESC')) {
    $stmt->bind_param('is', $user_id, $today);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $logs[] = $row;
    }
    $stmt->close();
}

$totalMinutes = 0;
$totalBurned  = 0;
foreach ($logs as $log) {
    $totalMinutes += $log['duration'];
    $totalBurned  += $log['duration'] * $log['calories_per_min'];
}

$page_title = 'Workout Log – StayFit';
include __DIR__ . '/../includes/header.php';
?>

<div class="container">
    <div class="row mb-4">
        <div class="col-12 d-flex justify-content-between align-items-center">
            <h2 class="mb-0">Workout Log</h2>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#workoutModal">
                <i class="fas fa-plus me-2"></i>Log Workout
            </button>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-6">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body">
                    <h6 class="text-muted">Total Duration Today</h6>
                    <h3 class="fw-bold mb-0"><?php echo (int)$totalMinutes; ?> min</h3>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body">
                    <h6 class="text-muted">Estimated Calories Burned</h6>
                    <h3 class="fw-bold mb-0"><?php echo (int)round($totalBurned); ?> kcal</h3>
                </div>
            </div>
        </div>
    </div>

    <h4 class="mb-3">Exercises</h4>
    <div class="row g-3 mb-4">
        <?php foreach ($exercises as $ex): ?>
            <div class="col-md-4 col-sm-6">
                <div class="card h-100 shadow-sm">
                    <div class="card-body">
                        <h6 class="fw-bold mb-1"><?php echo e($ex['name']); ?></h6>
                        <p class="small text-muted mb-1"><?php echo e(ucfirst($ex['category'])); ?></p>
                        <p class="small mb-2"><?php echo (int)$ex['calories_per_min']; ?> kcal/min</p>
                        <?php if (!empty($ex['video_url'])): ?>
                            <p class="small mb-2"><a href="<?php echo e($ex['video_url']); ?>" target="_blank">Watch demo</a></p>
                        <?php endif; ?>
                        <button
                            type="button"
                            class="btn btn-sm btn-primary"
                            data-bs-toggle="modal"
                            data-bs-target="#workoutModal"
                            data-id="<?php echo (int)$ex['id']; ?>"
                            data-name="<?php echo e($ex['name']); ?>"
                        >
                            Log
                        </button>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <h4 class="mb-3">Today's Workouts (<?php echo e($today); ?>)</h4>

    <div class="card shadow-sm border-0">
        <div class="card-body p-0">
            <?php if ($logs): ?>
                <div class="table-responsive">
                    <table class="table mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Exercise</th>
                                <th>Category</th>
                                <th>Duration</th>
                                <th>Calories</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($logs as $log): ?>
                                <?php $rowBurn = $log['duration'] * $log['calories_per_min']; ?>
                                <tr>
                                    <td><?php echo e($log['name']); ?></td>
                                    <td><?php echo e(ucfirst($log['category'])); ?></td>
                                    <td><?php echo (int)$log['duration']; ?> min</td>
                                    <td><?php echo (int)round($rowBurn); ?> kcal</td>
                                    <td>
                                        <form method="post" class="d-inline">
                                            <input type="hidden" name="log_id" value="<?php echo (int)$log['id']; ?>">
                                            <button type="submit" name="delete_log" class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete this workout entry?');">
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
                <p class="text-center text-muted my-3">No workouts logged yet today.</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Log Workout Modal -->
<div class="modal fade" id="workoutModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="post">
                <div class="modal-header">
                    <h5 class="modal-title">Log Workout</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="exercise_id" id="exercise_id">
                    <div class="mb-3">
                        <label class="form-label">Exercise</label>
                        <div class="form-control-plaintext fw-bold" id="selectedExerciseName">Select an exercise from list</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Duration (minutes)</label>
                        <input type="number" name="duration" class="form-control" min="1" step="1" value="30" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="add_workout" class="btn btn-primary">Save</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var workoutModal = document.getElementById('workoutModal');
    if (!workoutModal) return;
    workoutModal.addEventListener('show.bs.modal', function (event) {
        var button = event.relatedTarget;
        if (!button) return;
        var exId = button.getAttribute('data-id');
        var exName = button.getAttribute('data-name');
        document.getElementById('exercise_id').value = exId || '';
        document.getElementById('selectedExerciseName').textContent = exName || 'Select an exercise from list';
    });
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
