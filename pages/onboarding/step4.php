<?php
require_once '../../config/config.php';
require_once '../../config/database.php';

// Check if user is logged in
if (!is_logged_in()) {
    redirect('../login.php');
}

// Check if step 3 is completed
if (!isset($_SESSION['onboarding']['step']) || $_SESSION['onboarding']['step'] < 3) {
    redirect('step3.php');
}

$user_id = get_user_id();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $current_weight = (float)$_POST['current_weight'];
    $height = (float)$_POST['height'];
    $age = (int)$_POST['age'];
    $gender = $_POST['gender'];
    $waist = isset($_POST['waist']) ? (float)$_POST['waist'] : null;
    $chest = isset($_POST['chest']) ? (float)$_POST['chest'] : null;
    $hips = isset($_POST['hips']) ? (float)$_POST['hips'] : null;
    
    try {
        // Calculate BMI
        $height_m = $height / 100; // Convert cm to meters
        $bmi = round($current_weight / ($height_m * $height_m), 2);
        
        // Update session
        $_SESSION['onboarding']['step'] = 4;
        $_SESSION['onboarding']['current_weight'] = $current_weight;
        $_SESSION['onboarding']['height'] = $height;
        $_SESSION['onboarding']['age'] = $age;
        $_SESSION['onboarding']['gender'] = $gender;
        $_SESSION['onboarding']['waist'] = $waist;
        $_SESSION['onboarding']['chest'] = $chest;
        $_SESSION['onboarding']['hips'] = $hips;
        $_SESSION['onboarding']['bmi'] = $bmi;
        
        redirect('step5.php');
    } catch(PDOException $e) {
        $error = 'Failed to save body metrics. Please try again.';
    }
}

// Get user info for default values
$stmt = $db->prepare("SELECT age, gender FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user_info = $stmt->fetch();

$page_title = "Step 4: Body Metrics - StayFit";
include '../../includes/header.php';
?>

<div class="container-fluid vh-100">
    <div class="row h-100">
        <!-- Progress Indicator -->
        <div class="col-12 bg-light py-3">
            <div class="container">
                <div class="d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Let's measure your current body metrics</h5>
                    <div class="progress" style="width: 300px; height: 8px;">
                        <div class="progress-bar bg-primary" style="width: 66.67%"></div>
                    </div>
                    <small class="text-muted">Step 4 of 6</small>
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
                                    <h2 class="fw-bold mb-3">Your Current Body Metrics</h2>
                                    <p class="text-muted">This helps us calculate your BMI and create personalized plans</p>
                                </div>
                                
                                <?php if ($error): ?>
                                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                        <?php echo $error; ?>
                                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                                    </div>
                                <?php endif; ?>
                                
                                <form method="POST" id="metricsForm" class="needs-validation" novalidate>
                                    <div class="row g-4">
                                        <!-- Current Weight -->
                                        <div class="col-md-6">
                                            <div class="form-floating">
                                                <input type="number" class="form-control" id="current_weight" name="current_weight" 
                                                       step="0.1" min="30" max="300" placeholder="Current weight" required>
                                                <label for="current_weight">
                                                    <i class="fas fa-weight me-2"></i>Current Weight (kg)
                                                </label>
                                                <div class="invalid-feedback">Please enter your current weight</div>
                                            </div>
                                        </div>
                                        
                                        <!-- Height -->
                                        <div class="col-md-6">
                                            <div class="form-floating">
                                                <input type="number" class="form-control" id="height" name="height" 
                                                       step="0.1" min="100" max="250" placeholder="Height" required>
                                                <label for="height">
                                                    <i class="fas fa-ruler-vertical me-2"></i>Height (cm)
                                                </label>
                                                <div class="invalid-feedback">Please enter your height</div>
                                            </div>
                                        </div>
                                        
                                        <!-- Age -->
                                        <div class="col-md-6">
                                            <div class="form-floating">
                                                <input type="number" class="form-control" id="age" name="age" 
                                                       min="15" max="100" placeholder="Age" required
                                                       value="<?php echo $user_info['age'] ?? ''; ?>">
                                                <label for="age">
                                                    <i class="fas fa-calendar-alt me-2"></i>Age
                                                </label>
                                                <div class="invalid-feedback">Please enter your age</div>
                                            </div>
                                        </div>
                                        
                                        <!-- Gender -->
                                        <div class="col-md-6">
                                            <div class="form-floating">
                                                <select class="form-select" id="gender" name="gender" required>
                                                    <option value="">Select gender</option>
                                                    <option value="male" <?php echo ($user_info['gender'] ?? '') === 'male' ? 'selected' : ''; ?>>Male</option>
                                                    <option value="female" <?php echo ($user_info['gender'] ?? '') === 'female' ? 'selected' : ''; ?>>Female</option>
                                                    <option value="other">Other</option>
                                                </select>
                                                <label for="gender">
                                                    <i class="fas fa-venus-mars me-2"></i>Gender
                                                </label>
                                                <div class="invalid-feedback">Please select your gender</div>
                                            </div>
                                        </div>
                                        
                                        <!-- Optional Measurements -->
                                        <div class="col-12">
                                            <h5 class="fw-bold mb-3">Optional Body Measurements</h5>
                                            <p class="text-muted small">These help track your progress more accurately</p>
                                        </div>
                                        
                                        <!-- Waist -->
                                        <div class="col-md-4">
                                            <div class="form-floating">
                                                <input type="number" class="form-control" id="waist" name="waist" 
                                                       step="0.1" min="50" max="200" placeholder="Waist">
                                                <label for="waist">
                                                    <i class="fas fa-circle me-2"></i>Waist (cm)
                                                </label>
                                            </div>
                                        </div>
                                        
                                        <!-- Chest -->
                                        <div class="col-md-4">
                                            <div class="form-floating">
                                                <input type="number" class="form-control" id="chest" name="chest" 
                                                       step="0.1" min="50" max="200" placeholder="Chest">
                                                <label for="chest">
                                                    <i class="fas fa-circle me-2"></i>Chest (cm)
                                                </label>
                                            </div>
                                        </div>
                                        
                                        <!-- Hips -->
                                        <div class="col-md-4">
                                            <div class="form-floating">
                                                <input type="number" class="form-control" id="hips" name="hips" 
                                                       step="0.1" min="50" max="200" placeholder="Hips">
                                                <label for="hips">
                                                    <i class="fas fa-circle me-2"></i>Hips (cm)
                                                </label>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <!-- BMI Preview -->
                                    <div class="row mt-4">
                                        <div class="col-12">
                                            <div class="alert alert-info d-none" id="bmiPreview">
                                                <h6 class="alert-heading">
                                                    <i class="fas fa-info-circle me-2"></i>Your BMI Preview
                                                </h6>
                                                <div class="row align-items-center">
                                                    <div class="col-md-8">
                                                        <div class="progress" style="height: 25px;">
                                                            <div class="progress-bar" id="bmiBar" style="width: 0%">BMI: <span id="bmiValue">0</span></div>
                                                        </div>
                                                        <small class="text-muted mt-1 d-block">
                                                            BMI Categories: Underweight (< 18.5) | Normal (18.5-24.9) | Overweight (25-29.9) | Obese (≥ 30)
                                                        </small>
                                                    </div>
                                                    <div class="col-md-4 text-end">
                                                        <span class="badge bg-primary fs-6" id="bmiCategory">Calculating...</span>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="d-flex justify-content-between mt-5">
                                        <a href="step3.php" class="btn btn-outline-secondary">
                                            <i class="fas fa-arrow-left me-2"></i>Previous
                                        </a>
                                        <button type="submit" class="btn btn-primary btn-lg">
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
.form-floating input:focus ~ label,
.form-floating select:focus ~ label {
    color: var(--primary-green);
}

.form-floating .form-control:focus ~ label::after {
    background-color: rgba(126, 217, 87, 0.1);
}

.progress-bar {
    background: linear-gradient(90deg, #3B82F6, #10B981, #F59E0B, #EF4444);
    background-size: 400% 100%;
    animation: gradientShift 3s ease infinite;
}

@keyframes gradientShift {
    0% { background-position: 0% 50%; }
    50% { background-position: 100% 50%; }
    100% { background-position: 0% 50%; }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const weightInput = document.getElementById('current_weight');
    const heightInput = document.getElementById('height');
    const bmiPreview = document.getElementById('bmiPreview');
    const bmiValue = document.getElementById('bmiValue');
    const bmiBar = document.getElementById('bmiBar');
    const bmiCategory = document.getElementById('bmiCategory');
    const metricsForm = document.getElementById('metricsForm');
    
    // Calculate BMI on input change
    function calculateBMI() {
        const weight = parseFloat(weightInput.value);
        const height = parseFloat(heightInput.value);
        
        if (weight && height && weight > 0 && height > 0) {
            const heightM = height / 100;
            const bmi = weight / (heightM * heightM);
            const roundedBMI = bmi.toFixed(1);
            
            // Update BMI display
            bmiValue.textContent = roundedBMI;
            bmiPreview.classList.remove('d-none');
            
            // Update BMI bar position (0-100% for BMI 10-40)
            const barPosition = Math.min(Math.max((bmi - 10) / 30 * 100, 0), 100);
            bmiBar.style.width = barPosition + '%';
            
            // Update BMI category
            let category = '';
            let badgeClass = 'bg-secondary';
            
            if (bmi < 18.5) {
                category = 'Underweight';
                badgeClass = 'bg-info';
            } else if (bmi < 25) {
                category = 'Normal Weight';
                badgeClass = 'bg-success';
            } else if (bmi < 30) {
                category = 'Overweight';
                badgeClass = 'bg-warning';
            } else {
                category = 'Obese';
                badgeClass = 'bg-danger';
            }
            
            bmiCategory.textContent = category;
            bmiCategory.className = 'badge fs-6 ' + badgeClass;
        } else {
            bmiPreview.classList.add('d-none');
        }
    }
    
    weightInput.addEventListener('input', calculateBMI);
    heightInput.addEventListener('input', calculateBMI);
    
    // Form validation
    metricsForm.addEventListener('submit', function(e) {
        if (!metricsForm.checkValidity()) {
            e.preventDefault();
            e.stopPropagation();
        }
        metricsForm.classList.add('was-validated');
    });
    
    // Initialize tooltips
    const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });
});
</script>

<?php include '../../includes/footer.php'; ?>
