<?php
require_once '../../config/config.php';
require_once '../../config/database.php';

// Check if user is logged in
if (!is_logged_in()) {
    redirect('../login.php');
}

// Check if step 5 is completed
if (!isset($_SESSION['onboarding']['step']) || $_SESSION['onboarding']['step'] < 5) {
    redirect('step5.php');
}

$user_id = get_user_id();
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $db->beginTransaction();
        
        // Save goals
        $stmt = $db->prepare("INSERT INTO user_goals (user_id, goal_type, target_weight, target_date, created_at) 
                              VALUES (?, ?, ?, ?, NOW())");
        $stmt->execute([
            $user_id,
            $_SESSION['onboarding']['goal_type'],
            $_SESSION['onboarding']['target_weight'],
            $_SESSION['onboarding']['target_date']
        ]);
        
        // Save body metrics
        $stmt = $db->prepare("INSERT INTO user_metrics (user_id, weight, height, age, gender, waist, chest, hips, bmi, created_at) 
                              VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");
        $stmt->execute([
            $user_id,
            $_SESSION['onboarding']['current_weight'],
            $_SESSION['onboarding']['height'],
            $_SESSION['onboarding']['age'],
            $_SESSION['onboarding']['gender'],
            $_SESSION['onboarding']['waist'],
            $_SESSION['onboarding']['chest'],
            $_SESSION['onboarding']['hips'],
            $_SESSION['onboarding']['bmi']
        ]);
        
        // Save activity level
        $stmt = $db->prepare("INSERT INTO user_activity_levels (user_id, activity_level, workout_frequency, workout_duration, preferred_workout_time, created_at) 
                              VALUES (?, ?, ?, ?, ?, NOW())");
        $stmt->execute([
            $user_id,
            $_SESSION['onboarding']['activity_level'],
            $_SESSION['onboarding']['workout_frequency'],
            $_SESSION['onboarding']['workout_duration'],
            $_SESSION['onboarding']['preferred_workout_time']
        ]);
        
        // Save dietary preferences
        $stmt = $db->prepare("INSERT INTO user_dietary_preferences (user_id, dietary_preference, allergies, disliked_foods, food_preferences, created_at) 
                              VALUES (?, ?, ?, ?, ?, NOW())");
        $stmt->execute([
            $user_id,
            $_SESSION['onboarding']['dietary_preference'],
            json_encode($_SESSION['onboarding']['allergies'] ?? []),
            json_encode($_SESSION['onboarding']['disliked_foods'] ?? []),
            json_encode($_SESSION['onboarding']['food_preferences'] ?? [])
        ]);
        
        // Save health information
        $stmt = $db->prepare("INSERT INTO user_health_info (user_id, medical_conditions, medications, injuries, limitations, emergency_contact_name, emergency_contact_phone, created_at) 
                              VALUES (?, ?, ?, ?, ?, ?, ?, NOW())");
        $stmt->execute([
            $user_id,
            json_encode($_SESSION['onboarding']['medical_conditions'] ?? []),
            $_SESSION['onboarding']['medications'],
            $_SESSION['onboarding']['injuries'],
            $_SESSION['onboarding']['limitations'],
            $_SESSION['onboarding']['emergency_contact_name'],
            $_SESSION['onboarding']['emergency_contact_phone']
        ]);
        
        // Update user onboarding status
        $stmt = $db->prepare("UPDATE users SET onboarding_completed = 1 WHERE id = ?");
        $stmt->execute([$user_id]);
        
        $db->commit();
        
        // Clear onboarding session
        unset($_SESSION['onboarding']);
        
        $success = 'Your profile has been set up successfully!';
        
        // Redirect to dashboard after 2 seconds
        header('refresh:2;url=../dashboard.php');
        
    } catch(PDOException $e) {
        $db->rollBack();
        $error = 'Failed to save your profile. Please try again.';
    }
}

// Get all onboarding data for display
$onboarding_data = $_SESSION['onboarding'] ?? [];

$page_title = "Step 6: Review & Complete - StayFit";
include '../../includes/header.php';
?>

<div class="container-fluid vh-100">
    <div class="row h-100">
        <!-- Progress Indicator -->
        <div class="col-12 bg-light py-3">
            <div class="container">
                <div class="d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Review your information and complete setup</h5>
                    <div class="progress" style="width: 300px; height: 8px;">
                        <div class="progress-bar bg-success" style="width: 100%"></div>
                    </div>
                    <small class="text-muted">Step 6 of 6</small>
                </div>
            </div>
        </div>
        
        <!-- Main Content -->
        <div class="col-12 d-flex align-items-center justify-content-center">
            <div class="container">
                <div class="row justify-content-center">
                    <div class="col-lg-10">
                        <div class="card shadow-lg border-0">
                            <div class="card-body p-5">
                                <?php if ($success): ?>
                                    <div class="text-center py-5">
                                        <div class="mb-4">
                                            <i class="fas fa-check-circle text-success" style="font-size: 4rem;"></i>
                                        </div>
                                        <h2 class="fw-bold text-success mb-3">Setup Complete!</h2>
                                        <p class="text-muted mb-4"><?php echo $success; ?></p>
                                        <p class="text-muted">Redirecting to your dashboard...</p>
                                        <div class="spinner-border text-primary" role="status">
                                            <span class="visually-hidden">Loading...</span>
                                        </div>
                                    </div>
                                <?php else: ?>
                                    <div class="text-center mb-5">
                                        <h2 class="fw-bold mb-3">Review Your Profile</h2>
                                        <p class="text-muted">Please review your information before completing setup</p>
                                    </div>
                                    
                                    <?php if ($error): ?>
                                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                            <?php echo $error; ?>
                                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <form method="POST" id="reviewForm">
                                        <!-- Goal Summary -->
                                        <div class="row mb-4">
                                            <div class="col-md-6">
                                                <div class="card h-100">
                                                    <div class="card-header bg-primary text-white">
                                                        <h5 class="mb-0"><i class="fas fa-bullseye me-2"></i>Fitness Goal</h5>
                                                    </div>
                                                    <div class="card-body">
                                                        <p><strong>Goal Type:</strong> <?php echo ucfirst(str_replace('_', ' ', $onboarding_data['goal_type'] ?? '')); ?></p>
                                                        <?php if (!empty($onboarding_data['target_weight'])): ?>
                                                            <p><strong>Target Weight:</strong> <?php echo $onboarding_data['target_weight']; ?> kg</p>
                                                        <?php endif; ?>
                                                        <?php if (!empty($onboarding_data['target_date'])): ?>
                                                            <p><strong>Target Date:</strong> <?php echo date('M d, Y', strtotime($onboarding_data['target_date'])); ?></p>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                            </div>
                                            
                                            <div class="col-md-6">
                                                <div class="card h-100">
                                                    <div class="card-header bg-info text-white">
                                                        <h5 class="mb-0"><i class="fas fa-running me-2"></i>Activity Level</h5>
                                                    </div>
                                                    <div class="card-body">
                                                        <p><strong>Current Activity:</strong> <?php echo ucfirst(str_replace('_', ' ', $onboarding_data['activity_level'] ?? '')); ?></p>
                                                        <p><strong>Workout Frequency:</strong> <?php echo $onboarding_data['workout_frequency'] ?? ''; ?> days/week</p>
                                                        <p><strong>Duration:</strong> <?php echo $onboarding_data['workout_duration'] ?? ''; ?> minutes</p>
                                                        <p><strong>Preferred Time:</strong> <?php echo ucfirst(str_replace('_', ' ', $onboarding_data['preferred_workout_time'] ?? '')); ?></p>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <!-- Body Metrics Summary -->
                                        <div class="row mb-4">
                                            <div class="col-md-6">
                                                <div class="card h-100">
                                                    <div class="card-header bg-success text-white">
                                                        <h5 class="mb-0"><i class="fas fa-weight me-2"></i>Body Metrics</h5>
                                                    </div>
                                                    <div class="card-body">
                                                        <p><strong>Current Weight:</strong> <?php echo $onboarding_data['current_weight'] ?? ''; ?> kg</p>
                                                        <p><strong>Height:</strong> <?php echo $onboarding_data['height'] ?? ''; ?> cm</p>
                                                        <p><strong>Age:</strong> <?php echo $onboarding_data['age'] ?? ''; ?> years</p>
                                                        <p><strong>Gender:</strong> <?php echo ucfirst($onboarding_data['gender'] ?? ''); ?></p>
                                                        <p><strong>BMI:</strong> <span class="badge bg-primary"><?php echo $onboarding_data['bmi'] ?? ''; ?></span></p>
                                                    </div>
                                                </div>
                                            </div>
                                            
                                            <div class="col-md-6">
                                                <div class="card h-100">
                                                    <div class="card-header bg-warning text-white">
                                                        <h5 class="mb-0"><i class="fas fa-utensils me-2"></i>Dietary Preferences</h5>
                                                    </div>
                                                    <div class="card-body">
                                                        <p><strong>Diet Type:</strong> <?php echo ucfirst(str_replace('_', ' ', $onboarding_data['dietary_preference'] ?? '')); ?></p>
                                                        <?php if (!empty($onboarding_data['allergies'])): ?>
                                                            <p><strong>Allergies:</strong> <?php echo implode(', ', $onboarding_data['allergies']); ?></p>
                                                        <?php endif; ?>
                                                        <?php if (!empty($onboarding_data['disliked_foods'])): ?>
                                                            <p><strong>Disliked Foods:</strong> <?php echo implode(', ', $onboarding_data['disliked_foods']); ?></p>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <!-- Emergency Contact -->
                                        <div class="row mb-4">
                                            <div class="col-12">
                                                <div class="card">
                                                    <div class="card-header bg-danger text-white">
                                                        <h5 class="mb-0"><i class="fas fa-phone-alt me-2"></i>Emergency Contact</h5>
                                                    </div>
                                                    <div class="card-body">
                                                        <div class="row">
                                                            <div class="col-md-6">
                                                                <p><strong>Name:</strong> <?php echo htmlspecialchars($onboarding_data['emergency_contact_name'] ?? ''); ?></p>
                                                            </div>
                                                            <div class="col-md-6">
                                                                <p><strong>Phone:</strong> <?php echo htmlspecialchars($onboarding_data['emergency_contact_phone'] ?? ''); ?></p>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <!-- Terms and Conditions -->
                                        <div class="alert alert-light border">
                                            <h6 class="alert-heading">
                                                <i class="fas fa-shield-alt me-2"></i>Terms & Conditions
                                            </h6>
                                            <div class="form-check mb-3">
                                                <input class="form-check-input" type="checkbox" id="terms" required>
                                                <label class="form-check-label" for="terms">
                                                    I agree to the <a href="#" class="text-primary">Terms of Service</a> and <a href="#" class="text-primary">Privacy Policy</a>
                                                </label>
                                                <div class="invalid-feedback">You must agree to the terms</div>
                                            </div>
                                            <div class="form-check mb-3">
                                                <input class="form-check-input" type="checkbox" id="disclaimer" required>
                                                <label class="form-check-label" for="disclaimer">
                                                    I understand that I should consult with a healthcare provider before starting any new diet or exercise program
                                                </label>
                                                <div class="invalid-feedback">You must acknowledge the disclaimer</div>
                                            </div>
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" id="accuracy" required>
                                                <label class="form-check-label" for="accuracy">
                                                    I confirm that the information provided is accurate to the best of my knowledge
                                                </label>
                                                <div class="invalid-feedback">You must confirm accuracy</div>
                                            </div>
                                        </div>
                                        
                                        <div class="d-flex justify-content-between mt-5">
                                            <a href="step5.php" class="btn btn-outline-secondary">
                                                <i class="fas fa-arrow-left me-2"></i>Previous
                                            </a>
                                            <button type="submit" class="btn btn-success btn-lg">
                                                <i class="fas fa-check me-2"></i>Complete Setup
                                            </button>
                                        </div>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.card-header {
    border-bottom: none;
}

.form-check-input:checked {
    background-color: var(--primary-green);
    border-color: var(--primary-green);
}

.badge {
    font-size: 0.9em;
}

.spinner-border {
    width: 3rem;
    height: 3rem;
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const reviewForm = document.getElementById('reviewForm');
    
    if (reviewForm) {
        reviewForm.addEventListener('submit', function(e) {
            if (!reviewForm.checkValidity()) {
                e.preventDefault();
                e.stopPropagation();
            }
            reviewForm.classList.add('was-validated');
        });
        
        // Show confirmation dialog
        reviewForm.addEventListener('submit', function(e) {
            if (reviewForm.checkValidity()) {
                const confirmed = confirm('Are you sure you want to complete your profile setup? You can edit this information later in your profile settings.');
                if (!confirmed) {
                    e.preventDefault();
                }
            }
        });
    }
});
</script>

<?php include '../../includes/footer.php'; ?>
