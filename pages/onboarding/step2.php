<?php
require_once '../../config/config.php';
require_once '../../config/database.php';

// Check if user is logged in
if (!is_logged_in()) {
    redirect('../login.php');
}

// Check if step 1 is completed
if (!isset($_SESSION['onboarding']['step']) || $_SESSION['onboarding']['step'] < 1) {
    redirect('step1.php');
}

$user_id = get_user_id();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $activity_level = $_POST['activity_level'];
    $workout_frequency = $_POST['workout_frequency'];
    $workout_duration = $_POST['workout_duration'];
    $preferred_workout_time = $_POST['preferred_workout_time'];
    
    try {
        // Update session
        $_SESSION['onboarding']['step'] = 2;
        $_SESSION['onboarding']['activity_level'] = $activity_level;
        $_SESSION['onboarding']['workout_frequency'] = $workout_frequency;
        $_SESSION['onboarding']['workout_duration'] = $workout_duration;
        $_SESSION['onboarding']['preferred_workout_time'] = $preferred_workout_time;
        
        redirect('step3.php');
    } catch(PDOException $e) {
        $error = 'Failed to save activity level. Please try again.';
    }
}

$page_title = "Step 2: Activity Level - StayFit";
include '../../includes/header.php';
?>

<div class="container-fluid vh-100">
    <div class="row h-100">
        <!-- Progress Indicator -->
        <div class="col-12 bg-light py-3">
            <div class="container">
                <div class="d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Tell us about your current activity level</h5>
                    <div class="progress" style="width: 300px; height: 8px;">
                        <div class="progress-bar bg-primary" style="width: 33.33%"></div>
                    </div>
                    <small class="text-muted">Step 2 of 6</small>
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
                                    <h2 class="fw-bold mb-3">How Active Are You?</h2>
                                    <p class="text-muted">This helps us create a personalized plan for you</p>
                                </div>
                                
                                <?php if ($error): ?>
                                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                        <?php echo $error; ?>
                                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                                    </div>
                                <?php endif; ?>
                                
                                <form method="POST" id="activityForm">
                                    <!-- Activity Level -->
                                    <div class="mb-5">
                                        <h5 class="fw-bold mb-3">Current Activity Level</h5>
                                        <div class="row g-3">
                                            <div class="col-md-6">
                                                <div class="card activity-card h-100" data-activity="sedentary">
                                                    <div class="card-body p-4">
                                                        <div class="d-flex align-items-center mb-3">
                                                            <div class="activity-icon me-3">
                                                                <i class="fas fa-couch fs-3 text-secondary"></i>
                                                            </div>
                                                            <div>
                                                                <h6 class="fw-bold mb-1">Sedentary</h6>
                                                                <small class="text-muted">Little to no exercise</small>
                                                            </div>
                                                        </div>
                                                        <p class="text-muted small mb-0">Desk job, little or no exercise</p>
                                                    </div>
                                                </div>
                                            </div>
                                            
                                            <div class="col-md-6">
                                                <div class="card activity-card h-100" data-activity="light">
                                                    <div class="card-body p-4">
                                                        <div class="d-flex align-items-center mb-3">
                                                            <div class="activity-icon me-3">
                                                                <i class="fas fa-walking fs-3 text-info"></i>
                                                            </div>
                                                            <div>
                                                                <h6 class="fw-bold mb-1">Lightly Active</h6>
                                                                <small class="text-muted">Light exercise 1-3 days/week</small>
                                                            </div>
                                                        </div>
                                                        <p class="text-muted small mb-0">Light exercise or sports 1-3 days per week</p>
                                                    </div>
                                                </div>
                                            </div>
                                            
                                            <div class="col-md-6">
                                                <div class="card activity-card h-100" data-activity="moderate">
                                                    <div class="card-body p-4">
                                                        <div class="d-flex align-items-center mb-3">
                                                            <div class="activity-icon me-3">
                                                                <i class="fas fa-running fs-3 text-warning"></i>
                                                            </div>
                                                            <div>
                                                                <h6 class="fw-bold mb-1">Moderately Active</h6>
                                                                <small class="text-muted">Moderate exercise 3-5 days/week</small>
                                                            </div>
                                                        </div>
                                                        <p class="text-muted small mb-0">Moderate exercise or sports 3-5 days per week</p>
                                                    </div>
                                                </div>
                                            </div>
                                            
                                            <div class="col-md-6">
                                                <div class="card activity-card h-100" data-activity="very">
                                                    <div class="card-body p-4">
                                                        <div class="d-flex align-items-center mb-3">
                                                            <div class="activity-icon me-3">
                                                                <i class="fas fa-dumbbell fs-3 text-success"></i>
                                                            </div>
                                                            <div>
                                                                <h6 class="fw-bold mb-1">Very Active</h6>
                                                                <small class="text-muted">Hard exercise 6-7 days/week</small>
                                                            </div>
                                                        </div>
                                                        <p class="text-muted small mb-0">Hard exercise or sports 6-7 days per week</p>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <input type="hidden" name="activity_level" id="selectedActivity" required>
                                    
                                    <!-- Workout Preferences -->
                                    <div class="mb-5">
                                        <h5 class="fw-bold mb-3">Workout Preferences</h5>
                                        <div class="row g-3">
                                            <div class="col-md-4">
                                                <label class="form-label">How many days per week?</label>
                                                <select class="form-select" name="workout_frequency" required>
                                                    <option value="">Select frequency</option>
                                                    <option value="1">1 day per week</option>
                                                    <option value="2">2 days per week</option>
                                                    <option value="3">3 days per week</option>
                                                    <option value="4">4 days per week</option>
                                                    <option value="5">5 days per week</option>
                                                    <option value="6">6 days per week</option>
                                                    <option value="7">7 days per week</option>
                                                </select>
                                            </div>
                                            
                                            <div class="col-md-4">
                                                <label class="form-label">Preferred duration</label>
                                                <select class="form-select" name="workout_duration" required>
                                                    <option value="">Select duration</option>
                                                    <option value="15">15 minutes</option>
                                                    <option value="30">30 minutes</option>
                                                    <option value="45">45 minutes</option>
                                                    <option value="60">60 minutes</option>
                                                    <option value="90">90 minutes</option>
                                                    <option value="120">120+ minutes</option>
                                                </select>
                                            </div>
                                            
                                            <div class="col-md-4">
                                                <label class="form-label">Preferred time</label>
                                                <select class="form-select" name="preferred_workout_time" required>
                                                    <option value="">Select time</option>
                                                    <option value="early_morning">Early Morning (5-8 AM)</option>
                                                    <option value="morning">Morning (8-12 PM)</option>
                                                    <option value="afternoon">Afternoon (12-5 PM)</option>
                                                    <option value="evening">Evening (5-9 PM)</option>
                                                    <option value="night">Night (9 PM-12 AM)</option>
                                                </select>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="d-flex justify-content-between mt-5">
                                        <a href="step1.php" class="btn btn-outline-secondary">
                                            <i class="fas fa-arrow-left me-2"></i>Previous
                                        </a>
                                        <button type="submit" class="btn btn-primary btn-lg" id="continueBtn">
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
.activity-card {
    cursor: pointer;
    transition: all 0.3s ease;
    border: 2px solid transparent;
}

.activity-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 6px 20px rgba(0, 0, 0, 0.1);
}

.activity-card.selected {
    border-color: var(--primary-green);
    background: linear-gradient(135deg, rgba(126, 217, 87, 0.1), rgba(107, 195, 74, 0.05));
}

.activity-icon {
    width: 50px;
    height: 50px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    background: linear-gradient(135deg, rgba(126, 217, 87, 0.1), rgba(107, 195, 74, 0.05));
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const activityCards = document.querySelectorAll('.activity-card');
    const selectedActivityInput = document.getElementById('selectedActivity');
    const continueBtn = document.getElementById('continueBtn');
    const activityForm = document.getElementById('activityForm');
    
    activityCards.forEach(card => {
        card.addEventListener('click', function() {
            // Remove selected class from all cards
            activityCards.forEach(c => c.classList.remove('selected'));
            
            // Add selected class to clicked card
            this.classList.add('selected');
            
            // Set the activity level
            const activityLevel = this.dataset.activity;
            selectedActivityInput.value = activityLevel;
        });
    });
    
    // Check if form can be submitted
    function checkFormValidity() {
        const activityLevel = selectedActivityInput.value;
        const frequency = document.querySelector('select[name="workout_frequency"]').value;
        const duration = document.querySelector('select[name="workout_duration"]').value;
        const time = document.querySelector('select[name="preferred_workout_time"]').value;
        
        continueBtn.disabled = !(activityLevel && frequency && duration && time);
    }
    
    // Add event listeners to all form inputs
    document.querySelectorAll('select').forEach(select => {
        select.addEventListener('change', checkFormValidity);
    });
    
    // Handle form submission
    activityForm.addEventListener('submit', function(e) {
        const activityLevel = selectedActivityInput.value;
        if (!activityLevel) {
            e.preventDefault();
            alert('Please select your activity level');
            return;
        }
    });
    
    // Initial check
    checkFormValidity();
});
</script>

<?php include '../../includes/footer.php'; ?>
