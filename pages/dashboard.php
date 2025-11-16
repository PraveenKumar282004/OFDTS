<?php
require_once '../config/config.php';
require_once '../config/database.php';

// Check if user is logged in
if (!is_logged_in()) {
    redirect('login.php');
}

$user_id = get_user_id();

// Get user's basic info
$stmt = $db->prepare("SELECT name, email, profile_photo FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// Get today's food logs
$today = date('Y-m-d');
$stmt = $db->prepare("
    SELECT fl.*, f.name as food_name, f.category 
    FROM food_logs fl 
    JOIN foods f ON fl.food_id = f.id 
    WHERE fl.user_id = ? AND fl.log_date = ?
    ORDER BY fl.logged_at DESC
");
$stmt->execute([$user_id, $today]);
$today_food_logs = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate today's nutrition
$today_calories = 0;
$today_protein = 0;
$today_carbs = 0;
$today_fat = 0;
foreach ($today_food_logs as $log) {
    $today_calories += $log['calories_consumed'];
    $today_protein += $log['protein_consumed'];
    $today_carbs += $log['carbs_consumed'];
    $today_fat += $log['fat_consumed'];
}

// Get user's metrics for calorie target
$stmt = $db->prepare("SELECT * FROM user_metrics WHERE user_id = ? ORDER BY recorded_at DESC LIMIT 1");
$stmt->execute([$user_id]);
$metrics = $stmt->fetch(PDO::FETCH_ASSOC);

$daily_calorie_target = 2000; // Default
if ($metrics) {
    $daily_calorie_target = calculate_daily_calories(
        $metrics['weight_kg'],
        $metrics['height_cm'],
        (new DateTime())->diff(new DateTime($user['created_at']))->y,
        $user['gender'] ?? 'other',
        $metrics['activity_level']
    );
}

// Get today's water intake
$stmt = $db->prepare("SELECT COALESCE(SUM(glasses), 0) as total_glasses FROM water_intake WHERE user_id = ? AND record_date = ?");
$stmt->execute([$user_id, $today]);
$water_glasses = $stmt->fetch()['total_glasses'];

// Get today's workout
$stmt = $db->prepare("
    SELECT wl.*, e.name as exercise_name, e.category 
    FROM workout_logs wl 
    JOIN exercises e ON wl.exercise_id = e.id 
    WHERE wl.user_id = ? AND wl.workout_date = ?
    ORDER BY wl.logged_at DESC
");
$stmt->execute([$user_id, $today]);
$today_workouts = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get user's active subscription
$stmt = $db->prepare("
    SELECT us.*, sp.name as plan_name, sp.features 
    FROM user_subscriptions us 
    JOIN subscription_plans sp ON us.plan_id = sp.id 
    WHERE us.user_id = ? AND us.status = 'active' AND us.end_date >= CURDATE()
    ORDER BY us.end_date DESC LIMIT 1
");
$stmt->execute([$user_id]);
$subscription = $stmt->fetch(PDO::FETCH_ASSOC);

$page_title = "Dashboard - StayFit";
include '../includes/header.php';
?>

<div class="container-fluid">
    <!-- Header -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h2 class="mb-1">Welcome back, <?php echo htmlspecialchars($user['name']); ?>! 👋</h2>
                    <p class="text-muted mb-0">Here's your fitness overview for today</p>
                </div>
                <div class="text-end">
                    <?php if ($subscription): ?>
                        <span class="badge bg-success"><?php echo htmlspecialchars($subscription['plan_name']); ?></span>
                    <?php else: ?>
                        <a href="pricing.php" class="btn btn-warning btn-sm">Upgrade Plan</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Stats Cards -->
    <div class="row mb-4">
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-shrink-0">
                            <div class="bg-primary bg-opacity-10 rounded-circle p-3">
                                <i class="fas fa-fire text-primary fs-4"></i>
                            </div>
                        </div>
                        <div class="flex-grow-1 ms-3">
                            <h6 class="text-muted mb-1">Calories Today</h6>
                            <h3 class="mb-0"><?php echo $today_calories; ?></h3>
                            <div class="progress mt-2" style="height: 6px;">
                                <div class="progress-bar bg-primary" style="width: <?php echo min(($today_calories / $daily_calorie_target) * 100, 100); ?>%"></div>
                            </div>
                            <small class="text-muted">Target: <?php echo $daily_calorie_target; ?></small>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-3 col-md-6 mb-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-shrink-0">
                            <div class="bg-info bg-opacity-10 rounded-circle p-3">
                                <i class="fas fa-tint text-info fs-4"></i>
                            </div>
                        </div>
                        <div class="flex-grow-1 ms-3">
                            <h6 class="text-muted mb-1">Water Intake</h6>
                            <h3 class="mb-0"><?php echo $water_glasses; ?>/8</h3>
                            <div class="progress mt-2" style="height: 6px;">
                                <div class="progress-bar bg-info" style="width: <?php echo ($water_glasses / 8) * 100; ?>%"></div>
                            </div>
                            <small class="text-muted">Glasses of water</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-3 col-md-6 mb-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-shrink-0">
                            <div class="bg-success bg-opacity-10 rounded-circle p-3">
                                <i class="fas fa-dumbbell text-success fs-4"></i>
                            </div>
                        </div>
                        <div class="flex-grow-1 ms-3">
                            <h6 class="text-muted mb-1">Workouts Today</h6>
                            <h3 class="mb-0"><?php echo count($today_workouts); ?></h3>
                            <small class="text-muted">
                                <?php 
                                $total_duration = array_sum(array_column($today_workouts, 'duration_minutes'));
                                echo $total_duration > 0 ? $total_duration . ' minutes' : 'No workouts yet';
                                ?>
                            </small>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-3 col-md-6 mb-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-shrink-0">
                            <div class="bg-warning bg-opacity-10 rounded-circle p-3">
                                <i class="fas fa-chart-line text-warning fs-4"></i>
                            </div>
                        </div>
                        <div class="flex-grow-1 ms-3">
                            <h6 class="text-muted mb-1">Current Weight</h6>
                            <h3 class="mb-0"><?php echo $metrics ? $metrics['weight_kg'] : '--'; ?> kg</h3>
                            <small class="text-muted">Last updated: <?php echo $metrics ? date('M d', strtotime($metrics['recorded_at'])) : 'Not set'; ?></small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Content -->
    <div class="row">
        <!-- Today's Meals -->
        <div class="col-lg-8 mb-4">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white border-0 py-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">Today's Meals</h5>
                        <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addFoodModal">
                            <i class="fas fa-plus me-1"></i>Add Food
                        </button>
                    </div>
                </div>
                <div class="card-body">
                    <?php if (empty($today_food_logs)): ?>
                        <div class="text-center py-4">
                            <i class="fas fa-utensils text-muted fs-1 mb-3"></i>
                            <p class="text-muted">No food logged today. Start tracking your meals!</p>
                            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addFoodModal">
                                <i class="fas fa-plus me-1"></i>Log Your First Meal
                            </button>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Food</th>
                                        <th>Meal</th>
                                        <th>Quantity</th>
                                        <th>Calories</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($today_food_logs as $log): ?>
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <div class="me-2">
                                                    <?php if ($log['category'] == 'vegetarian'): ?>
                                                        <i class="fas fa-leaf text-success"></i>
                                                    <?php elseif ($log['category'] == 'non_vegetarian'): ?>
                                                        <i class="fas fa-drumstick-bite text-danger"></i>
                                                    <?php else: ?>
                                                        <i class="fas fa-seedling text-warning"></i>
                                                    <?php endif; ?>
                                                </div>
                                                <?php echo htmlspecialchars($log['food_name']); ?>
                                            </div>
                                        </td>
                                        <td><span class="badge bg-secondary"><?php echo ucfirst($log['meal_type']); ?></span></td>
                                        <td><?php echo $log['quantity']; ?> <?php echo $log['unit']; ?></td>
                                        <td><strong><?php echo $log['calories_consumed']; ?></strong> kcal</td>
                                        <td>
                                            <button class="btn btn-sm btn-outline-danger">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        
                        <div class="mt-3 pt-3 border-top">
                            <div class="row">
                                <div class="col-md-3">
                                    <small class="text-muted">Protein</small>
                                    <h6 class="mb-0"><?php echo $today_protein; ?>g</h6>
                                </div>
                                <div class="col-md-3">
                                    <small class="text-muted">Carbs</small>
                                    <h6 class="mb-0"><?php echo $today_carbs; ?>g</h6>
                                </div>
                                <div class="col-md-3">
                                    <small class="text-muted">Fat</small>
                                    <h6 class="mb-0"><?php echo $today_fat; ?>g</h6>
                                </div>
                                <div class="col-md-3">
                                    <small class="text-muted">Total Calories</small>
                                    <h5 class="mb-0 text-primary"><?php echo $today_calories; ?> kcal</h5>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="col-lg-4 mb-4">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white border-0 py-3">
                    <h5 class="mb-0">Quick Actions</h5>
                </div>
                <div class="card-body">
                    <div class="d-grid gap-2">
                        <a href="food-log.php" class="btn btn-outline-primary">
                            <i class="fas fa-utensils me-2"></i>Log Food
                        </a>
                        <a href="workout-log.php" class="btn btn-outline-success">
                            <i class="fas fa-dumbbell me-2"></i>Log Workout
                        </a>
                        <a href="water-tracker.php" class="btn btn-outline-info">
                            <i class="fas fa-tint me-2"></i>Track Water
                        </a>
                        <a href="progress.php" class="btn btn-outline-warning">
                            <i class="fas fa-chart-line me-2"></i>View Progress
                        </a>
                        <a href="diet-plan.php" class="btn btn-outline-secondary">
                            <i class="fas fa-clipboard-list me-2"></i>Diet Plan
                        </a>
                    </div>
                </div>
            </div>

            <!-- Today's Workouts -->
            <div class="card border-0 shadow-sm mt-3">
                <div class="card-header bg-white border-0 py-3">
                    <h5 class="mb-0">Today's Workouts</h5>
                </div>
                <div class="card-body">
                    <?php if (empty($today_workouts)): ?>
                        <div class="text-center py-3">
                            <i class="fas fa-dumbbell text-muted fs-3 mb-2"></i>
                            <p class="text-muted mb-0">No workouts logged today</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($today_workouts as $workout): ?>
                        <div class="d-flex justify-content-between align-items-center mb-2 pb-2 border-bottom">
                            <div>
                                <h6 class="mb-1"><?php echo htmlspecialchars($workout['exercise_name']); ?></h6>
                                <small class="text-muted">
                                    <?php echo $workout['duration_minutes']; ?> min • 
                                    <?php echo $workout['calories_burned']; ?> kcal
                                </small>
                            </div>
                            <span class="badge bg-success">
                                <?php echo ucfirst($workout['category']); ?>
                            </span>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Add Food Modal -->
<div class="modal fade" id="addFoodModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add Food</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="addFoodForm">
                    <div class="mb-3">
                        <label for="foodSearch" class="form-label">Search Food</label>
                        <input type="text" class="form-control" id="foodSearch" placeholder="Type to search foods...">
                        <div id="foodSearchResults" class="mt-2"></div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="mealType" class="form-label">Meal Type</label>
                            <select class="form-control" id="mealType" required>
                                <option value="">Select meal</option>
                                <option value="breakfast">Breakfast</option>
                                <option value="lunch">Lunch</option>
                                <option value="dinner">Dinner</option>
                                <option value="snack">Snack</option>
                            </select>
                        </div>
                        
                        <div class="col-md-3 mb-3">
                            <label for="quantity" class="form-label">Quantity</label>
                            <input type="number" class="form-control" id="quantity" step="0.1" min="0.1" required>
                        </div>
                        
                        <div class="col-md-3 mb-3">
                            <label for="unit" class="form-label">Unit</label>
                            <select class="form-control" id="unit" required>
                                <option value="grams">grams</option>
                                <option value="cups">cups</option>
                                <option value="pieces">pieces</option>
                                <option value="serving">serving</option>
                            </select>
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="saveFoodBtn">Add Food</button>
            </div>
        </div>
    </div>
</div>

<script>
// Food search functionality
document.getElementById('foodSearch').addEventListener('input', function() {
    const query = this.value;
    if (query.length < 2) {
        document.getElementById('foodSearchResults').innerHTML = '';
        return;
    }
    
    // Simulated food search - in real app, this would be an AJAX call
    const mockFoods = [
        {id: 1, name: 'Rice', category: 'vegetarian', calories: 130, protein: 2.7, carbs: 28, fat: 0.3},
        {id: 2, name: 'Chicken Breast', category: 'non_vegetarian', calories: 165, protein: 31, carbs: 0, fat: 3.6},
        {id: 3, name: 'Broccoli', category: 'vegetarian', calories: 34, protein: 2.8, carbs: 7, fat: 0.4},
        {id: 4, name: 'Paneer', category: 'vegetarian', calories: 265, protein: 18, carbs: 3.4, fat: 20}
    ];
    
    const results = mockFoods.filter(food => 
        food.name.toLowerCase().includes(query.toLowerCase())
    );
    
    let html = '';
    results.forEach(food => {
        html += `
            <div class="border rounded p-2 mb-2 food-item" data-food='${JSON.stringify(food)}'>
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <strong>${food.name}</strong>
                        <small class="text-muted d-block">${food.calories} kcal per 100g</small>
                    </div>
                    <button class="btn btn-sm btn-outline-primary select-food">Select</button>
                </div>
            </div>
        `;
    });
    
    document.getElementById('foodSearchResults').innerHTML = html || '<p class="text-muted">No foods found</p>';
});

// Handle food selection
document.addEventListener('click', function(e) {
    if (e.target.classList.contains('select-food')) {
        const foodItem = e.target.closest('.food-item');
        const food = JSON.parse(foodItem.dataset.food);
        
        // Store selected food data
        window.selectedFood = food;
        
        // Highlight selected item
        document.querySelectorAll('.food-item').forEach(item => {
            item.classList.remove('border-primary');
        });
        foodItem.classList.add('border-primary');
    }
});

// Save food
document.getElementById('saveFoodBtn').addEventListener('click', function() {
    if (!window.selectedFood) {
        alert('Please select a food item');
        return;
    }
    
    const mealType = document.getElementById('mealType').value;
    const quantity = document.getElementById('quantity').value;
    const unit = document.getElementById('unit').value;
    
    if (!mealType || !quantity) {
        alert('Please fill in all required fields');
        return;
    }
    
    // Calculate nutrition based on quantity (assuming 100g base)
    const multiplier = quantity / 100;
    const nutrition = {
        calories: Math.round(window.selectedFood.calories * multiplier),
        protein: Math.round(window.selectedFood.protein * multiplier * 10) / 10,
        carbs: Math.round(window.selectedFood.carbs * multiplier * 10) / 10,
        fat: Math.round(window.selectedFood.fat * multiplier * 10) / 10
    };
    
    // In a real app, this would be an AJAX call to save the food log
    console.log('Saving food:', {
        food: window.selectedFood,
        mealType,
        quantity,
        unit,
        nutrition
    });
    
    // Close modal and refresh page
    location.reload();
});
</script>

<?php include '../includes/footer.php'; ?>
