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

// Get today's food logs
$today = date('Y-m-d');
$stmt = $db->prepare("SELECT fl.*, f.name, f.brand, f.calories_per_100g, f.protein_per_100g, f.carbs_per_100g, f.fat_per_100g 
                      FROM food_logs fl 
                      LEFT JOIN foods f ON fl.food_id = f.id 
                      WHERE fl.user_id = ? AND DATE(fl.log_date) = ? 
                      ORDER BY fl.log_time DESC");
$stmt->execute([$user_id, $today]);
$today_logs = $stmt->fetchAll();

// Get today's totals
$stmt = $db->prepare("SELECT 
                      SUM(fl.calories) as total_calories,
                      SUM(fl.protein) as total_protein,
                      SUM(fl.carbs) as total_carbs,
                      SUM(fl.fat) as total_fat
                      FROM food_logs fl 
                      WHERE fl.user_id = ? AND DATE(fl.log_date) = ?");
$stmt->execute([$user_id, $today]);
$today_totals = $stmt->fetch();

// Get user's daily calorie goal
$stmt = $db->prepare("SELECT target_weight FROM user_goals WHERE user_id = ? ORDER BY created_at DESC LIMIT 1");
$stmt->execute([$user_id]);
$goal = $stmt->fetch();
$daily_calorie_goal = calculate_daily_calories($user_id, $goal['target_weight'] ?? null);

// Handle food log entry
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_food'])) {
        $food_name = sanitize_input($_POST['food_name']);
        $quantity = (float)$_POST['quantity'];
        $unit = $_POST['unit'];
        $meal_type = $_POST['meal_type'];
        $calories = (float)$_POST['calories'];
        $protein = (float)$_POST['protein'];
        $carbs = (float)$_POST['carbs'];
        $fat = (float)$_POST['fat'];
        
        try {
            // Insert food log
            $stmt = $db->prepare("INSERT INTO food_logs (user_id, food_name, quantity, unit, meal_type, calories, protein, carbs, fat, log_date, log_time) 
                                  VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, CURDATE(), CURTIME())");
            $stmt->execute([
                $user_id,
                $food_name,
                $quantity,
                $unit,
                $meal_type,
                $calories,
                $protein,
                $carbs,
                $fat
            ]);
            
            $success = 'Food logged successfully!';
            
            // Refresh data
            $stmt = $db->prepare("SELECT fl.*, f.name, f.brand, f.calories_per_100g, f.protein_per_100g, f.carbs_per_100g, f.fat_per_100g 
                                  FROM food_logs fl 
                                  LEFT JOIN foods f ON fl.food_id = f.id 
                                  WHERE fl.user_id = ? AND DATE(fl.log_date) = ? 
                                  ORDER BY fl.log_time DESC");
            $stmt->execute([$user_id, $today]);
            $today_logs = $stmt->fetchAll();
            
            $stmt = $db->prepare("SELECT 
                                  SUM(fl.calories) as total_calories,
                                  SUM(fl.protein) as total_protein,
                                  SUM(fl.carbs) as total_carbs,
                                  SUM(fl.fat) as total_fat
                                  FROM food_logs fl 
                                  WHERE fl.user_id = ? AND DATE(fl.log_date) = ?");
            $stmt->execute([$user_id, $today]);
            $today_totals = $stmt->fetch();
            
        } catch(PDOException $e) {
            $error = 'Failed to log food. Please try again.';
        }
    }
    
    if (isset($_POST['delete_log'])) {
        $log_id = (int)$_POST['log_id'];
        
        try {
            $stmt = $db->prepare("DELETE FROM food_logs WHERE id = ? AND user_id = ?");
            $stmt->execute([$log_id, $user_id]);
            
            $success = 'Food log deleted successfully!';
            
            // Refresh data
            $stmt = $db->prepare("SELECT fl.*, f.name, f.brand, f.calories_per_100g, f.protein_per_100g, f.carbs_per_100g, f.fat_per_100g 
                                  FROM food_logs fl 
                                  LEFT JOIN foods f ON fl.food_id = f.id 
                                  WHERE fl.user_id = ? AND DATE(fl.log_date) = ? 
                                  ORDER BY fl.log_time DESC");
            $stmt->execute([$user_id, $today]);
            $today_logs = $stmt->fetchAll();
            
            $stmt = $db->prepare("SELECT 
                                  SUM(fl.calories) as total_calories,
                                  SUM(fl.protein) as total_protein,
                                  SUM(fl.carbs) as total_carbs,
                                  SUM(fl.fat) as total_fat
                                  FROM food_logs fl 
                                  WHERE fl.user_id = ? AND DATE(fl.log_date) = ?");
            $stmt->execute([$user_id, $today]);
            $today_totals = $stmt->fetch();
            
        } catch(PDOException $e) {
            $error = 'Failed to delete food log. Please try again.';
        }
    }
}

$page_title = "Food Log - StayFit";
include '../includes/header.php';
?>

<div class="container-fluid py-4">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h1 class="h3 mb-0">Food Log</h1>
                <div>
                    <a href="dashboard.php" class="btn btn-outline-secondary me-2">
                        <i class="fas fa-arrow-left me-2"></i>Dashboard
                    </a>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addFoodModal">
                        <i class="fas fa-plus me-2"></i>Add Food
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
        <div class="col-md-3">
            <div class="card bg-primary text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h4 class="mb-0"><?php echo round($today_totals['total_calories'] ?? 0); ?></h4>
                            <small>Calories</small>
                        </div>
                        <i class="fas fa-fire fa-2x opacity-75"></i>
                    </div>
                    <div class="progress mt-2" style="height: 6px;">
                        <div class="progress-bar bg-white" style="width: <?php echo min(($today_totals['total_calories'] ?? 0) / $daily_calorie_goal * 100, 100); ?>%"></div>
                    </div>
                    <small class="opacity-75">Goal: <?php echo $daily_calorie_goal; ?> cal</small>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-success text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h4 class="mb-0"><?php echo round($today_totals['total_protein'] ?? 0); ?>g</h4>
                            <small>Protein</small>
                        </div>
                        <i class="fas fa-drumstick-bite fa-2x opacity-75"></i>
                    </div>
                    <div class="progress mt-2" style="height: 6px;">
                        <div class="progress-bar bg-white" style="width: <?php echo min(($today_totals['total_protein'] ?? 0) / 50 * 100, 100); ?>%"></div>
                    </div>
                    <small class="opacity-75">Goal: 50g</small>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-warning text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h4 class="mb-0"><?php echo round($today_totals['total_carbs'] ?? 0); ?>g</h4>
                            <small>Carbs</small>
                        </div>
                        <i class="fas fa-bread-slice fa-2x opacity-75"></i>
                    </div>
                    <div class="progress mt-2" style="height: 6px;">
                        <div class="progress-bar bg-white" style="width: <?php echo min(($today_totals['total_carbs'] ?? 0) / 250 * 100, 100); ?>%"></div>
                    </div>
                    <small class="opacity-75">Goal: 250g</small>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-info text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h4 class="mb-0"><?php echo round($today_totals['total_fat'] ?? 0); ?>g</h4>
                            <small>Fat</small>
                        </div>
                        <i class="fas fa-cheese fa-2x opacity-75"></i>
                    </div>
                    <div class="progress mt-2" style="height: 6px;">
                        <div class="progress-bar bg-white" style="width: <?php echo min(($today_totals['total_fat'] ?? 0) / 65 * 100, 100); ?>%"></div>
                    </div>
                    <small class="opacity-75">Goal: 65g</small>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Food Log Table -->
    <div class="card shadow-sm">
        <div class="card-header bg-white">
            <div class="d-flex justify-content-between align-items-center">
                <h5 class="mb-0">Today's Food Log</h5>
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
                                <th>Food</th>
                                <th>Quantity</th>
                                <th>Meal</th>
                                <th>Calories</th>
                                <th>Protein</th>
                                <th>Carbs</th>
                                <th>Fat</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($today_logs as $log): ?>
                                <tr>
                                    <td><?php echo date('H:i', strtotime($log['log_time'])); ?></td>
                                    <td>
                                        <div>
                                            <strong><?php echo htmlspecialchars($log['food_name']); ?></strong>
                                            <?php if ($log['brand']): ?>
                                                <br><small class="text-muted"><?php echo htmlspecialchars($log['brand']); ?></small>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td><?php echo $log['quantity']; ?> <?php echo $log['unit']; ?></td>
                                    <td>
                                        <span class="badge bg-<?php 
                                            echo match($log['meal_type']) {
                                                'breakfast' => 'warning',
                                                'lunch' => 'info',
                                                'dinner' => 'primary',
                                                'snack' => 'success',
                                                default => 'secondary'
                                            }; 
                                        ?>">
                                            <?php echo ucfirst($log['meal_type']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo round($log['calories']); ?></td>
                                    <td><?php echo round($log['protein']); ?>g</td>
                                    <td><?php echo round($log['carbs']); ?>g</td>
                                    <td><?php echo round($log['fat']); ?>g</td>
                                    <td>
                                        <form method="POST" class="d-inline">
                                            <input type="hidden" name="log_id" value="<?php echo $log['id']; ?>">
                                            <button type="submit" name="delete_log" class="btn btn-sm btn-danger" 
                                                    onclick="return confirm('Are you sure you want to delete this food log?')">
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
                    <i class="fas fa-utensils fa-3x text-muted mb-3"></i>
                    <h5 class="text-muted">No food logged today</h5>
                    <p class="text-muted">Start tracking your meals by adding your first food entry</p>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addFoodModal">
                        <i class="fas fa-plus me-2"></i>Add Your First Food
                    </button>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Add Food Modal -->
<div class="modal fade" id="addFoodModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add Food to Log</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="food_name" class="form-label">Food Name</label>
                            <input type="text" class="form-control" id="food_name" name="food_name" required>
                        </div>
                        <div class="col-md-3">
                            <label for="quantity" class="form-label">Quantity</label>
                            <input type="number" class="form-control" id="quantity" name="quantity" step="0.1" min="0.1" required>
                        </div>
                        <div class="col-md-3">
                            <label for="unit" class="form-label">Unit</label>
                            <select class="form-select" id="unit" name="unit" required>
                                <option value="g">grams</option>
                                <option value="ml">ml</option>
                                <option value="cup">cup</option>
                                <option value="piece">piece</option>
                                <option value="tbsp">tablespoon</option>
                                <option value="tsp">teaspoon</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="meal_type" class="form-label">Meal Type</label>
                            <select class="form-select" id="meal_type" name="meal_type" required>
                                <option value="breakfast">Breakfast</option>
                                <option value="lunch">Lunch</option>
                                <option value="dinner">Dinner</option>
                                <option value="snack">Snack</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Nutrition per serving</label>
                            <div class="row g-2">
                                <div class="col-3">
                                    <input type="number" class="form-control" name="calories" step="0.1" min="0" placeholder="Cal" required>
                                </div>
                                <div class="col-3">
                                    <input type="number" class="form-control" name="protein" step="0.1" min="0" placeholder="Protein(g)" required>
                                </div>
                                <div class="col-3">
                                    <input type="number" class="form-control" name="carbs" step="0.1" min="0" placeholder="Carbs(g)" required>
                                </div>
                                <div class="col-3">
                                    <input type="number" class="form-control" name="fat" step="0.1" min="0" placeholder="Fat(g)" required>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="add_food" class="btn btn-primary">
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

// Auto-focus on food name when modal opens
document.getElementById('addFoodModal').addEventListener('shown.bs.modal', function () {
    document.getElementById('food_name').focus();
});
</script>

<?php include '../includes/footer.php'; ?>
