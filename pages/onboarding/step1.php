<?php
require_once '../../config/config.php';
require_once '../../config/database.php';

// Check if user is logged in
if (!is_logged_in()) {
    redirect('../login.php');
}

$user_id = get_user_id();

// Check if onboarding is already completed
$stmt = $db->prepare("SELECT id FROM user_goals WHERE user_id = ?");
$stmt->execute([$user_id]);
if ($stmt->fetch()) {
    redirect('../dashboard.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $goal_type = $_POST['goal_type'];
    $target_weight = isset($_POST['target_weight']) ? (float)$_POST['target_weight'] : null;
    $target_date = $_POST['target_date'] ?? null;
    
    try {
        // Save goal to session temporarily
        $_SESSION['onboarding'] = [
            'step' => 1,
            'goal_type' => $goal_type,
            'target_weight' => $target_weight,
            'target_date' => $target_date
        ];
        
        redirect('step2.php');
    } catch(PDOException $e) {
        $error = 'Failed to save goal. Please try again.';
    }
}

$page_title = "Step 1: Choose Your Goal - StayFit";
include '../../includes/header.php';
?>

<div class="container-fluid vh-100">
    <div class="row h-100">
        <!-- Progress Indicator -->
        <div class="col-12 bg-light py-3">
            <div class="container">
                <div class="d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Welcome to StayFit! Let's get you started.</h5>
                    <div class="progress" style="width: 300px; height: 8px;">
                        <div class="progress-bar bg-primary" style="width: 16.67%"></div>
                    </div>
                    <small class="text-muted">Step 1 of 6</small>
                </div>
            </div>
        </div>
        
        <!-- Main Content -->
        <div class="col-12 d-flex align-items-center justify-content-center">
            <div class="container">
                <div class="row justify-content-center">
                    <div class="col-lg-8">
                        <div class="card shadow-lg border-0">
                            <div class="card-body p-5">
                                <div class="text-center mb-5">
                                    <h2 class="fw-bold mb-3">What's Your Primary Fitness Goal?</h2>
                                    <p class="text-muted">Choose the goal that best describes what you want to achieve</p>
                                </div>
                                
                                <?php if ($error): ?>
                                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                        <?php echo $error; ?>
                                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                                    </div>
                                <?php endif; ?>
                                
                                <form method="POST" id="goalForm">
                                    <div class="row g-4">
                                        <!-- Weight Loss -->
                                        <div class="col-md-6">
                                            <div class="card goal-card h-100" data-goal="weight_loss">
                                                <div class="card-body text-center p-4">
                                                    <div class="goal-icon mb-3">
                                                        <i class="fas fa-weight text-primary fs-1"></i>
                                                    </div>
                                                    <h5 class="fw-bold mb-2">Weight Loss</h5>
                                                    <p class="text-muted mb-3">Lose weight and achieve a healthier body composition</p>
                                                    
                                                    <div class="goal-details" style="display: none;">
                                                        <div class="mb-3">
                                                            <label class="form-label">Target Weight (kg)</label>
                                                            <input type="number" class="form-control" name="target_weight" 
                                                                   step="0.1" min="30" max="200" placeholder="Enter target weight">
                                                        </div>
                                                        <div class="mb-3">
                                                            <label class="form-label">Target Date</label>
                                                            <input type="date" class="form-control" name="target_date" 
                                                                   min="<?php echo date('Y-m-d', strtotime('+1 month')); ?>"
                                                                   max="<?php echo date('Y-m-d', strtotime('+2 years')); ?>">
                                                        </div>
                                                    </div>
                                                    
                                                    <button type="button" class="btn btn-outline-primary select-goal-btn">
                                                        Select This Goal
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <!-- Weight Gain -->
                                        <div class="col-md-6">
                                            <div class="card goal-card h-100" data-goal="weight_gain">
                                                <div class="card-body text-center p-4">
                                                    <div class="goal-icon mb-3">
                                                        <i class="fas fa-arrow-up text-success fs-1"></i>
                                                    </div>
                                                    <h5 class="fw-bold mb-2">Weight Gain</h5>
                                                    <p class="text-muted mb-3">Gain healthy weight and build muscle mass</p>
                                                    
                                                    <div class="goal-details" style="display: none;">
                                                        <div class="mb-3">
                                                            <label class="form-label">Target Weight (kg)</label>
                                                            <input type="number" class="form-control" name="target_weight" 
                                                                   step="0.1" min="30" max="200" placeholder="Enter target weight">
                                                        </div>
                                                        <div class="mb-3">
                                                            <label class="form-label">Target Date</label>
                                                            <input type="date" class="form-control" name="target_date" 
                                                                   min="<?php echo date('Y-m-d', strtotime('+1 month')); ?>"
                                                                   max="<?php echo date('Y-m-d', strtotime('+2 years')); ?>">
                                                        </div>
                                                    </div>
                                                    
                                                    <button type="button" class="btn btn-outline-success select-goal-btn">
                                                        Select This Goal
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <!-- Muscle Building -->
                                        <div class="col-md-6">
                                            <div class="card goal-card h-100" data-goal="muscle_building">
                                                <div class="card-body text-center p-4">
                                                    <div class="goal-icon mb-3">
                                                        <i class="fas fa-dumbbell text-warning fs-1"></i>
                                                    </div>
                                                    <h5 class="fw-bold mb-2">Muscle Building</h5>
                                                    <p class="text-muted mb-3">Build lean muscle and increase strength</p>
                                                    
                                                    <div class="goal-details" style="display: none;">
                                                        <div class="mb-3">
                                                            <label class="form-label">Target Weight (kg)</label>
                                                            <input type="number" class="form-control" name="target_weight" 
                                                                   step="0.1" min="30" max="200" placeholder="Enter target weight">
                                                        </div>
                                                        <div class="mb-3">
                                                            <label class="form-label">Target Date</label>
                                                            <input type="date" class="form-control" name="target_date" 
                                                                   min="<?php echo date('Y-m-d', strtotime('+1 month')); ?>"
                                                                   max="<?php echo date('Y-m-d', strtotime('+2 years')); ?>">
                                                        </div>
                                                    </div>
                                                    
                                                    <button type="button" class="btn btn-outline-warning select-goal-btn">
                                                        Select This Goal
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <!-- Maintenance -->
                                        <div class="col-md-6">
                                            <div class="card goal-card h-100" data-goal="maintenance">
                                                <div class="card-body text-center p-4">
                                                    <div class="goal-icon mb-3">
                                                        <i class="fas fa-balance-scale text-info fs-1"></i>
                                                    </div>
                                                    <h5 class="fw-bold mb-2">Maintenance</h5>
                                                    <p class="text-muted mb-3">Maintain current weight and healthy lifestyle</p>
                                                    
                                                    <div class="goal-details" style="display: none;">
                                                        <div class="mb-3">
                                                            <label class="form-label">Target Weight (kg)</label>
                                                            <input type="number" class="form-control" name="target_weight" 
                                                                   step="0.1" min="30" max="200" placeholder="Enter target weight">
                                                        </div>
                                                        <div class="mb-3">
                                                            <label class="form-label">Target Date</label>
                                                            <input type="date" class="form-control" name="target_date" 
                                                                   min="<?php echo date('Y-m-d', strtotime('+1 month')); ?>"
                                                                   max="<?php echo date('Y-m-d', strtotime('+2 years')); ?>">
                                                        </div>
                                                    </div>
                                                    
                                                    <button type="button" class="btn btn-outline-info select-goal-btn">
                                                        Select This Goal
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <input type="hidden" name="goal_type" id="selectedGoal" required>
                                    
                                    <div class="d-flex justify-content-between mt-5">
                                        <button type="button" class="btn btn-outline-secondary" disabled>
                                            <i class="fas fa-arrow-left me-2"></i>Previous
                                        </button>
                                        <button type="submit" class="btn btn-primary btn-lg" id="continueBtn" disabled>
                                            Continue<i class="fas fa-arrow-right ms-2"></i>
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.goal-card {
    cursor: pointer;
    transition: all 0.3s ease;
    border: 2px solid transparent;
}

.goal-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 8px 24px rgba(0, 0, 0, 0.15);
}

.goal-card.selected {
    border-color: var(--primary-green);
    background: linear-gradient(135deg, rgba(126, 217, 87, 0.1), rgba(107, 195, 74, 0.05));
}

.goal-icon {
    width: 80px;
    height: 80px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto;
    background: linear-gradient(135deg, rgba(126, 217, 87, 0.1), rgba(107, 195, 74, 0.05));
}

.select-goal-btn {
    transition: all 0.3s ease;
}

.goal-card.selected .select-goal-btn {
    background: var(--primary-green);
    border-color: var(--primary-green);
    color: white;
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const goalCards = document.querySelectorAll('.goal-card');
    const selectedGoalInput = document.getElementById('selectedGoal');
    const continueBtn = document.getElementById('continueBtn');
    const goalForm = document.getElementById('goalForm');
    
    goalCards.forEach(card => {
        card.addEventListener('click', function() {
            // Remove selected class from all cards
            goalCards.forEach(c => c.classList.remove('selected'));
            
            // Add selected class to clicked card
            this.classList.add('selected');
            
            // Set the goal type
            const goalType = this.dataset.goal;
            selectedGoalInput.value = goalType;
            
            // Show/hide details based on goal
            const details = this.querySelector('.goal-details');
            document.querySelectorAll('.goal-details').forEach(d => d.style.display = 'none');
            if (details && goalType !== 'maintenance') {
                details.style.display = 'block';
            }
            
            // Enable continue button
            continueBtn.disabled = false;
        });
    });
    
    // Handle form submission
    goalForm.addEventListener('submit', function(e) {
        const goalType = selectedGoalInput.value;
        if (!goalType) {
            e.preventDefault();
            alert('Please select a fitness goal');
            return;
        }
        
        if (goalType !== 'maintenance') {
            const targetWeight = document.querySelector('input[name="target_weight"]').value;
            const targetDate = document.querySelector('input[name="target_date"]').value;
            
            if (!targetWeight || !targetDate) {
                e.preventDefault();
                alert('Please fill in target weight and date');
                return;
            }
        }
    });
});
</script>

<?php include '../../includes/footer.php'; ?>
