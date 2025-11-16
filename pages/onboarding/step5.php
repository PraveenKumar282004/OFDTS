<?php
require_once '../../config/config.php';
require_once '../../config/database.php';

// Check if user is logged in
if (!is_logged_in()) {
    redirect('../login.php');
}

// Check if step 4 is completed
if (!isset($_SESSION['onboarding']['step']) || $_SESSION['onboarding']['step'] < 4) {
    redirect('step4.php');
}

$user_id = get_user_id();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $medical_conditions = $_POST['medical_conditions'] ?? [];
    $medications = $_POST['medications'] ?? '';
    $injuries = $_POST['injuries'] ?? '';
    $limitations = $_POST['limitations'] ?? '';
    $emergency_contact_name = $_POST['emergency_contact_name'];
    $emergency_contact_phone = $_POST['emergency_contact_phone'];
    
    try {
        // Update session
        $_SESSION['onboarding']['step'] = 5;
        $_SESSION['onboarding']['medical_conditions'] = $medical_conditions;
        $_SESSION['onboarding']['medications'] = $medications;
        $_SESSION['onboarding']['injuries'] = $injuries;
        $_SESSION['onboarding']['limitations'] = $limitations;
        $_SESSION['onboarding']['emergency_contact_name'] = $emergency_contact_name;
        $_SESSION['onboarding']['emergency_contact_phone'] = $emergency_contact_phone;
        
        redirect('step6.php');
    } catch(PDOException $e) {
        $error = 'Failed to save health information. Please try again.';
    }
}

$page_title = "Step 5: Health Information - StayFit";
include '../../includes/header.php';
?>

<div class="container-fluid vh-100">
    <div class="row h-100">
        <!-- Progress Indicator -->
        <div class="col-12 bg-light py-3">
            <div class="container">
                <div class="d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Tell us about your health and medical history</h5>
                    <div class="progress" style="width: 300px; height: 8px;">
                        <div class="progress-bar bg-primary" style="width: 83.33%"></div>
                    </div>
                    <small class="text-muted">Step 5 of 6</small>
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
                                    <h2 class="fw-bold mb-3">Health & Medical Information</h2>
                                    <p class="text-muted">This helps us ensure your safety and create appropriate plans</p>
                                </div>
                                
                                <?php if ($error): ?>
                                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                        <?php echo $error; ?>
                                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                                    </div>
                                <?php endif; ?>
                                
                                <form method="POST" id="healthForm">
                                    <!-- Medical Conditions -->
                                    <div class="mb-5">
                                        <h5 class="fw-bold mb-3">
                                            <i class="fas fa-heartbeat text-danger me-2"></i>
                                            Do you have any of these medical conditions?
                                        </h5>
                                        <div class="row g-2">
                                            <div class="col-md-4 col-6">
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="medical_conditions[]" value="diabetes" id="condition_diabetes">
                                                    <label class="form-check-label" for="condition_diabetes">
                                                        <i class="fas fa-exclamation-triangle text-warning me-1"></i>Diabetes
                                                    </label>
                                                </div>
                                            </div>
                                            <div class="col-md-4 col-6">
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="medical_conditions[]" value="hypertension" id="condition_hypertension">
                                                    <label class="form-check-label" for="condition_hypertension">
                                                        <i class="fas fa-exclamation-triangle text-warning me-1"></i>Hypertension
                                                    </label>
                                                </div>
                                            </div>
                                            <div class="col-md-4 col-6">
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="medical_conditions[]" value="heart_disease" id="condition_heart_disease">
                                                    <label class="form-check-label" for="condition_heart_disease">
                                                        <i class="fas fa-exclamation-triangle text-danger me-1"></i>Heart Disease
                                                    </label>
                                                </div>
                                            </div>
                                            <div class="col-md-4 col-6">
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="medical_conditions[]" value="asthma" id="condition_asthma">
                                                    <label class="form-check-label" for="condition_asthma">
                                                        <i class="fas fa-exclamation-triangle text-warning me-1"></i>Asthma
                                                    </label>
                                                </div>
                                            </div>
                                            <div class="col-md-4 col-6">
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="medical_conditions[]" value="thyroid" id="condition_thyroid">
                                                    <label class="form-check-label" for="condition_thyroid">
                                                        <i class="fas fa-exclamation-triangle text-warning me-1"></i>Thyroid Issues
                                                    </label>
                                                </div>
                                            </div>
                                            <div class="col-md-4 col-6">
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="medical_conditions[]" value="arthritis" id="condition_arthritis">
                                                    <label class="form-check-label" for="condition_arthritis">
                                                        <i class="fas fa-exclamation-triangle text-warning me-1"></i>Arthritis
                                                    </label>
                                                </div>
                                            </div>
                                            <div class="col-md-4 col-6">
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="medical_conditions[]" value="pcos" id="condition_pcos">
                                                    <label class="form-check-label" for="condition_pcos">
                                                        <i class="fas fa-exclamation-triangle text-warning me-1"></i>PCOS
                                                    </label>
                                                </div>
                                            </div>
                                            <div class="col-md-4 col-6">
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="medical_conditions[]" value="cholesterol" id="condition_cholesterol">
                                                    <label class="form-check-label" for="condition_cholesterol">
                                                        <i class="fas fa-exclamation-triangle text-warning me-1"></i>High Cholesterol
                                                    </label>
                                                </div>
                                            </div>
                                            <div class="col-md-4 col-6">
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="medical_conditions[]" value="none" id="condition_none">
                                                    <label class="form-check-label" for="condition_none">
                                                        <i class="fas fa-check-circle text-success me-1"></i>None
                                                    </label>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <!-- Current Medications -->
                                    <div class="mb-4">
                                        <label for="medications" class="form-label fw-bold">
                                            <i class="fas fa-pills text-primary me-2"></i>Current Medications
                                        </label>
                                        <textarea class="form-control" id="medications" name="medications" rows="3" 
                                                  placeholder="List any medications you're currently taking (optional)"></textarea>
                                        <small class="text-muted">Include dosage and frequency if possible</small>
                                    </div>
                                    
                                    <!-- Past Injuries -->
                                    <div class="mb-4">
                                        <label for="injuries" class="form-label fw-bold">
                                            <i class="fas fa-band-aid text-warning me-2"></i>Past Injuries or Surgeries
                                        </label>
                                        <textarea class="form-control" id="injuries" name="injuries" rows="3" 
                                                  placeholder="Describe any past injuries or surgeries that might affect your workout (optional)"></textarea>
                                    </div>
                                    
                                    <!-- Physical Limitations -->
                                    <div class="mb-4">
                                        <label for="limitations" class="form-label fw-bold">
                                            <i class="fas fa-wheelchair text-info me-2"></i>Physical Limitations
                                        </label>
                                        <textarea class="form-control" id="limitations" name="limitations" rows="3" 
                                                  placeholder="Any physical limitations or restrictions we should know about (optional)"></textarea>
                                    </div>
                                    
                                    <!-- Emergency Contact -->
                                    <div class="mb-5">
                                        <h5 class="fw-bold mb-3">
                                            <i class="fas fa-phone-alt text-success me-2"></i>
                                            Emergency Contact Information
                                        </h5>
                                        <div class="row g-3">
                                            <div class="col-md-6">
                                                <div class="form-floating">
                                                    <input type="text" class="form-control" id="emergency_contact_name" 
                                                           name="emergency_contact_name" placeholder="Emergency contact name" required>
                                                    <label for="emergency_contact_name">Contact Name</label>
                                                    <div class="invalid-feedback">Please provide emergency contact name</div>
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="form-floating">
                                                    <input type="tel" class="form-control" id="emergency_contact_phone" 
                                                           name="emergency_contact_phone" placeholder="Emergency contact phone" required
                                                           pattern="[0-9]{10}" maxlength="10">
                                                    <label for="emergency_contact_phone">Phone Number</label>
                                                    <div class="invalid-feedback">Please provide a valid 10-digit phone number</div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <!-- Privacy Notice -->
                                    <div class="alert alert-info mb-4">
                                        <h6 class="alert-heading">
                                            <i class="fas fa-shield-alt me-2"></i>Privacy & Safety
                                        </h6>
                                        <p class="mb-2 small">
                                            Your health information is kept confidential and used only to create safe, personalized fitness and diet plans. 
                                            This information helps our nutritionists and trainers provide appropriate guidance.
                                        </p>
                                        <p class="mb-0 small">
                                            <strong>Important:</strong> Always consult with your healthcare provider before starting any new diet or exercise program.
                                        </p>
                                    </div>
                                    
                                    <div class="d-flex justify-content-between mt-5">
                                        <a href="step4.php" class="btn btn-outline-secondary">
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
.form-check-input:checked {
    background-color: var(--primary-green);
    border-color: var(--primary-green);
}

.form-floating input:focus ~ label,
.form-floating textarea:focus ~ label {
    color: var(--primary-green);
}

.form-floating .form-control:focus ~ label::after {
    background-color: rgba(126, 217, 87, 0.1);
}

.alert-info {
    border-left: 4px solid var(--info-blue);
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const healthForm = document.getElementById('healthForm');
    const conditionNone = document.getElementById('condition_none');
    const otherConditions = document.querySelectorAll('input[name="medical_conditions[]"]:not(#condition_none)');
    
    // Handle "None" checkbox
    conditionNone?.addEventListener('change', function() {
        if (this.checked) {
            otherConditions.forEach(cb => cb.checked = false);
        }
    });
    
    // Uncheck "None" when other conditions are selected
    otherConditions.forEach(cb => {
        cb.addEventListener('change', function() {
            if (this.checked) {
                conditionNone.checked = false;
            }
        });
    });
    
    // Phone number validation
    const phoneInput = document.getElementById('emergency_contact_phone');
    phoneInput?.addEventListener('input', function() {
        // Remove any non-numeric characters
        this.value = this.value.replace(/\D/g, '');
    });
    
    // Form validation
    healthForm.addEventListener('submit', function(e) {
        const emergencyName = document.getElementById('emergency_contact_name').value.trim();
        const emergencyPhone = document.getElementById('emergency_contact_phone').value.trim();
        
        if (!emergencyName || !emergencyPhone) {
            e.preventDefault();
            alert('Please provide emergency contact information');
            return;
        }
        
        if (emergencyPhone.length !== 10) {
            e.preventDefault();
            alert('Please provide a valid 10-digit phone number');
            return;
        }
    });
    
    // Character counter for textareas
    const textareas = document.querySelectorAll('textarea');
    textareas.forEach(textarea => {
        const maxLength = 500;
        textarea.addEventListener('input', function() {
            if (this.value.length > maxLength) {
                this.value = this.value.substring(0, maxLength);
            }
        });
    });
});
</script>

<?php include '../../includes/footer.php'; ?>
