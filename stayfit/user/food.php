<?php
require_once __DIR__ . '/../includes/functions.php';
require_login();

$user_id = current_user_id();
$today   = date('Y-m-d');

global $mysqli;

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Add food log
    if (isset($_POST['add_food'])) {
        $food_id   = (int)($_POST['food_id'] ?? 0);
        $quantity  = (float)($_POST['quantity'] ?? 0);
        $meal_type = trim($_POST['meal_type'] ?? '');

        if ($food_id <= 0 || $quantity <= 0 || $meal_type === '') {
            set_flash('error', 'Please select a food and enter valid quantity and meal type.');
            redirect('user/food.php');
        }

        if ($stmt = $mysqli->prepare('INSERT INTO food_logs (user_id, food_id, meal_type, quantity, date) VALUES (?,?,?,?,?)')) {
            $stmt->bind_param('iisds', $user_id, $food_id, $meal_type, $quantity, $today);
            if ($stmt->execute()) {
                set_flash('success', 'Food logged successfully.');
            } else {
                set_flash('error', 'Failed to log food. Please try again.');
            }
            $stmt->close();
        } else {
            set_flash('error', 'Failed to log food. Please try again.');
        }

        redirect('user/food.php');
    }

    // Delete food log
    if (isset($_POST['delete_log'])) {
        $log_id = (int)($_POST['log_id'] ?? 0);

        if ($log_id > 0 && $stmt = $mysqli->prepare('DELETE FROM food_logs WHERE id = ? AND user_id = ?')) {
            $stmt->bind_param('ii', $log_id, $user_id);
            if ($stmt->execute()) {
                set_flash('success', 'Food entry deleted.');
            } else {
                set_flash('error', 'Failed to delete food entry.');
            }
            $stmt->close();
        } else {
            set_flash('error', 'Invalid food entry selected.');
        }

        redirect('user/food.php');
    }
}

// Fetch foods list
$foods = [];
if ($result = $mysqli->query('SELECT id, name, category, calories, protein, carbs, fat FROM foods ORDER BY name')) {
    while ($row = $result->fetch_assoc()) {
        $foods[] = $row;
    }
    $result->free();
}

// Fetch today logs
$logs = [];
if ($stmt = $mysqli->prepare('SELECT fl.id, fl.meal_type, fl.quantity, f.name, f.category, f.calories, f.protein, f.carbs, f.fat
                               FROM food_logs fl
                               JOIN foods f ON fl.food_id = f.id
                               WHERE fl.user_id = ? AND fl.date = ?
                               ORDER BY fl.id DESC')) {
    $stmt->bind_param('is', $user_id, $today);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $logs[] = $row;
    }
    $stmt->close();
}

$totalCalories = 0;
$totalProtein  = 0;
$totalCarbs    = 0;
$totalFat      = 0;

foreach ($logs as $log) {
    $totalCalories += $log['calories'] * $log['quantity'];
    $totalProtein  += $log['protein'] * $log['quantity'];
    $totalCarbs    += $log['carbs'] * $log['quantity'];
    $totalFat      += $log['fat'] * $log['quantity'];
}

$page_title = 'Food Log – StayFit';
include __DIR__ . '/../includes/header.php';
?>

<div class="container">
    <div class="row mb-4">
        <div class="col-12 d-flex justify-content-between align-items-center">
            <h2 class="mb-0">Food Log</h2>
            <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#foodModal">
                <i class="fas fa-plus me-2"></i>Add Food
            </button>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-3 col-6">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body">
                    <h6 class="text-muted">Calories Today</h6>
                    <h3 class="fw-bold mb-0"><?php echo (int)round($totalCalories); ?> kcal</h3>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body">
                    <h6 class="text-muted">Protein</h6>
                    <h3 class="fw-bold mb-0"><?php echo round($totalProtein, 1); ?> g</h3>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body">
                    <h6 class="text-muted">Carbs</h6>
                    <h3 class="fw-bold mb-0"><?php echo round($totalCarbs, 1); ?> g</h3>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body">
                    <h6 class="text-muted">Fat</h6>
                    <h3 class="fw-bold mb-0"><?php echo round($totalFat, 1); ?> g</h3>
                </div>
            </div>
        </div>
    </div>

    <h4 class="mb-3">Foods</h4>
    <div class="row g-3 mb-4">
        <?php foreach ($foods as $food): ?>
            <div class="col-md-3 col-sm-6">
                <div class="card h-100 shadow-sm">
                    <div class="card-body">
                        <h6 class="fw-bold mb-1"><?php echo e($food['name']); ?></h6>
                        <p class="small text-muted mb-2"><?php echo e(ucfirst($food['category'])); ?></p>
                        <p class="small mb-2">
                            <?php echo (int)$food['calories']; ?> kcal,
                            P <?php echo $food['protein']; ?>g,
                            C <?php echo $food['carbs']; ?>g,
                            F <?php echo $food['fat']; ?>g
                        </p>
                        <button
                            type="button"
                            class="btn btn-sm btn-success"
                            data-bs-toggle="modal"
                            data-bs-target="#foodModal"
                            data-id="<?php echo (int)$food['id']; ?>"
                            data-name="<?php echo e($food['name']); ?>"
                        >
                            Add
                        </button>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <h4 class="mb-3">Today's Log (<?php echo e($today); ?>)</h4>

    <div class="card shadow-sm border-0">
        <div class="card-body p-0">
            <?php if ($logs): ?>
                <div class="table-responsive">
                    <table class="table mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Food</th>
                                <th>Meal</th>
                                <th>Quantity</th>
                                <th>Calories</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($logs as $log): ?>
                                <?php $rowCalories = $log['calories'] * $log['quantity']; ?>
                                <tr>
                                    <td><?php echo e($log['name']); ?></td>
                                    <td><?php echo ucfirst($log['meal_type']); ?></td>
                                    <td><?php echo $log['quantity']; ?></td>
                                    <td><?php echo (int)round($rowCalories); ?> kcal</td>
                                    <td>
                                        <form method="post" class="d-inline">
                                            <input type="hidden" name="log_id" value="<?php echo (int)$log['id']; ?>">
                                            <button type="submit" name="delete_log" class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete this entry?');">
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
                <p class="text-center text-muted my-3">No food logged yet today.</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Add Food Modal -->
<div class="modal fade" id="foodModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="post">
                <div class="modal-header">
                    <h5 class="modal-title">Add Food</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="food_id" id="food_id">
                    <div class="mb-3">
                        <label class="form-label">Food</label>
                        <div class="form-control-plaintext fw-bold" id="selectedFoodName">Select a food from list</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Quantity (servings)</label>
                        <input type="number" name="quantity" class="form-control" min="0.1" step="0.1" value="1" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Meal Type</label>
                        <select name="meal_type" class="form-select" required>
                            <option value="">Select</option>
                            <option value="breakfast">Breakfast</option>
                            <option value="lunch">Lunch</option>
                            <option value="dinner">Dinner</option>
                            <option value="snacks">Snacks</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="add_food" class="btn btn-success">Save</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var foodModal = document.getElementById('foodModal');
    if (!foodModal) return;
    foodModal.addEventListener('show.bs.modal', function (event) {
        var button = event.relatedTarget;
        if (!button) return;
        var foodId = button.getAttribute('data-id');
        var foodName = button.getAttribute('data-name');
        document.getElementById('food_id').value = foodId || '';
        document.getElementById('selectedFoodName').textContent = foodName || 'Select a food from list';
    });
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
