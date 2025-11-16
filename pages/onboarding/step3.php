<?php
require_once '../../config/config.php';
require_once '../../config/database.php';

// Check if user is logged in
if (!is_logged_in()) {
    redirect('../login.php');
}

// Check if step 2 is completed
if (!isset($_SESSION['onboarding']['step']) || $_SESSION['onboarding']['step'] < 2) {
    redirect('step2.php');
}

$user_id = get_user_id();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $dietary_preference = $_POST['dietary_preference'];
    $allergies = $_POST['allergies'] ?? [];
    $disliked_foods = $_POST['disliked_foods'] ?? [];
    $food_preferences = $_POST['food_preferences'] ?? [];
    
    try {
        // Update session
        $_SESSION['onboarding']['step'] = 3;
        $_SESSION['onboarding']['dietary_preference'] = $dietary_preference;
        $_SESSION['onboarding']['allergies'] = $allergies;
        $_SESSION['onboarding']['disliked_foods'] = $disliked_foods;
        $_SESSION['onboarding']['food_preferences'] = $food_preferences;
        
        redirect('step4.php');
    } catch(PDOException $e) {
        $error = 'Failed to save dietary preferences. Please try again.';
    }
}

$page_title = "Step 3: Dietary Preferences - StayFit";
include '../../includes/header.php';
?>

<div class="container-fluid vh-100">
    <div class="row h-100">
        <!-- Progress Indicator -->
        <div class="col-12 bg-light py-3">
            <div class="container">
                <div class="d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Tell us about your dietary preferences</h5>
                    <div class="progress" style="width: 300px; height: 8px;">
                        <div class="progress-bar bg-primary" style="width: 50%"></div>
                    </div>
                    <small class="text-muted">Step 3 of 6</small>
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
                                    <h2 class="fw-bold mb-3">Your Dietary Preferences</h2>
                                    <p class="text-muted">Help us create meal plans that suit your lifestyle</p>
                                </div>
                                
                                <?php if ($error): ?>
                                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                        <?php echo $error; ?>
                                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                                    </div>
                                <?php endif; ?>
                                
                                <form method="POST" id="dietForm">
                                    <!-- Dietary Preference -->
                                    <div class="mb-5">
                                        <h5 class="fw-bold mb-3">Dietary Preference</h5>
                                        <div class="row g-3">
                                            <div class="col-md-6">
                                                <div class="card diet-card h-100" data-diet="vegetarian">
                                                    <div class="card-body p-4">
                                                        <div class="d-flex align-items-center mb-3">
                                                            <div class="diet-icon me-3">
                                                                <i class="fas fa-leaf text-success fs-3"></i>
                                                            </div>
                                                            <div>
                                                                <h6 class="fw-bold mb-1">Vegetarian</h6>
                                                                <small class="text-muted">No meat or fish</small>
                                                            </div>
                                                        </div>
                                                        <p class="text-muted small mb-0">Plant-based diet with dairy and eggs</p>
                                                    </div>
                                                </div>
                                            </div>
                                            
                                            <div class="col-md-6">
                                                <div class="card diet-card h-100" data-diet="vegan">
                                                    <div class="card-body p-4">
                                                        <div class="d-flex align-items-center mb-3">
                                                            <div class="diet-icon me-3">
                                                                <i class="fas fa-seedling text-warning fs-3"></i>
                                                            </div>
                                                            <div>
                                                                <h6 class="fw-bold mb-1">Vegan</h6>
                                                                <small class="text-muted">No animal products</small>
                                                            </div>
                                                        </div>
                                                        <p class="text-muted small mb-0">100% plant-based diet</p>
                                                    </div>
                                                </div>
                                            </div>
                                            
                                            <div class="col-md-6">
                                                <div class="card diet-card h-100" data-diet="non_vegetarian">
                                                    <div class="card-body p-4">
                                                        <div class="d-flex align-items-center mb-3">
                                                            <div class="diet-icon me-3">
                                                                <i class="fas fa-drumstick-bite text-danger fs-3"></i>
                                                            </div>
                                                            <div>
                                                                <h6 class="fw-bold mb-1">Non-Vegetarian</h6>
                                                                <small class="text-muted">Includes meat and fish</small>
                                                            </div>
                                                        </div>
                                                        <p class="text-muted small mb-0">Balanced diet with all food groups</p>
                                                    </div>
                                                </div>
                                            </div>
                                            
                                            <div class="col-md-6">
                                                <div class="card diet-card h-100" data-diet="eggetarian">
                                                    <div class="card-body p-4">
                                                        <div class="d-flex align-items-center mb-3">
                                                            <div class="diet-icon me-3">
                                                                <i class="fas fa-egg text-info fs-3"></i>
                                                            </div>
                                                            <div>
                                                                <h6 class="fw-bold mb-1">Eggetarian</h6>
                                                                <small class="text-muted">Vegetarian + eggs</small>
                                                            </div>
                                                        </div>
                                                        <p class="text-muted small mb-0">Plant-based with eggs and dairy</p>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <input type="hidden" name="dietary_preference" id="selectedDiet" required>
                                    
                                    <!-- Allergies -->
                                    <div class="mb-5">
                                        <h5 class="fw-bold mb-3">Food Allergies</h5>
                                        <div class="row g-2">
                                            <div class="col-md-3 col-6">
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="allergies[]" value="nuts" id="allergy_nuts">
                                                    <label class="form-check-label" for="allergy_nuts">
                                                        <i class="fas fa-exclamation-triangle text-warning me-1"></i>Nuts
                                                    </label>
                                                </div>
                                            </div>
                                            <div class="col-md-3 col-6">
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="allergies[]" value="dairy" id="allergy_dairy">
                                                    <label class="form-check-label" for="allergy_dairy">
                                                        <i class="fas fa-exclamation-triangle text-warning me-1"></i>Dairy
                                                    </label>
                                                </div>
                                            </div>
                                            <div class="col-md-3 col-6">
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="allergies[]" value="gluten" id="allergy_gluten">
                                                    <label class="form-check-label" for="allergy_gluten">
                                                        <i class="fas fa-exclamation-triangle text-warning me-1"></i>Gluten
                                                    </label>
                                                </div>
                                            </div>
                                            <div class="col-md-3 col-6">
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="allergies[]" value="soy" id="allergy_soy">
                                                    <label class="form-check-label" for="allergy_soy">
                                                        <i class="fas fa-exclamation-triangle text-warning me-1"></i>Soy
                                                    </label>
                                                </div>
                                            </div>
                                            <div class="col-md-3 col-6">
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="allergies[]" value="eggs" id="allergy_eggs">
                                                    <label class="form-check-label" for="allergy_eggs">
                                                        <i class="fas fa-exclamation-triangle text-warning me-1"></i>Eggs
                                                    </label>
                                                </div>
                                            </div>
                                            <div class="col-md-3 col-6">
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="allergies[]" value="seafood" id="allergy_seafood">
                                                    <label class="form-check-label" for="allergy_seafood">
                                                        <i class="fas fa-exclamation-triangle text-warning me-1"></i>Seafood
                                                    </label>
                                                </div>
                                            </div>
                                            <div class="col-md-3 col-6">
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="allergies[]" value="peanuts" id="allergy_peanuts">
                                                    <label class="form-check-label" for="allergy_peanuts">
                                                        <i class="fas fa-exclamation-triangle text-warning me-1"></i>Peanuts
                                                    </label>
                                                </div>
                                            </div>
                                            <div class="col-md-3 col-6">
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="allergies[]" value="none" id="allergy_none">
                                                    <label class="form-check-label" for="allergy_none">
                                                        <i class="fas fa-check-circle text-success me-1"></i>None
                                                    </label>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <!-- Disliked Foods -->
                                    <div class="mb-5">
                                        <h5 class="fw-bold mb-3">Foods You Dislike</h5>
                                        <div class="row g-2">
                                            <div class="col-md-3 col-6">
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="disliked_foods[]" value="bitter_gourd" id="dislike_bitter_gourd">
                                                    <label class="form-check-label" for="dislike_bitter_gourd">Bitter Gourd</label>
                                                </div>
                                            </div>
                                            <div class="col-md-3 col-6">
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="disliked_foods[]" value="spinach" id="dislike_spinach">
                                                    <label class="form-check-label" for="dislike_spinach">Spinach</label>
                                                </div>
                                            </div>
                                            <div class="col-md-3 col-6">
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="disliked_foods[]" value="broccoli" id="dislike_broccoli">
                                                    <label class="form-check-label" for="dislike_broccoli">Broccoli</label>
                                                </div>
                                            </div>
                                            <div class="col-md-3 col-6">
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="disliked_foods[]" value="mushrooms" id="dislike_mushrooms">
                                                    <label class="form-check-label" for="dislike_mushrooms">Mushrooms</label>
                                                </div>
                                            </div>
                                            <div class="col-md-3 col-6">
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="disliked_foods[]" value="cabbage" id="dislike_cabbage">
                                                    <label class="form-check-label" for="dislike_cabbage">Cabbage</label>
                                                </div>
                                            </div>
                                            <div class="col-md-3 col-6">
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="disliked_foods[]" value="cauliflower" id="dislike_cauliflower">
                                                    <label class="form-check-label" for="dislike_cauliflower">Cauliflower</label>
                                                </div>
                                            </div>
                                            <div class="col-md-3 col-6">
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="disliked_foods[]" value="okra" id="dislike_okra">
                                                    <label class="form-check-label" for="dislike_okra">Okra</label>
                                                </div>
                                            </div>
                                            <div class="col-md-3 col-6">
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="disliked_foods[]" value="none" id="dislike_none">
                                                    <label class="form-check-label" for="dislike_none">No dislikes</label>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <!-- Food Preferences -->
                                    <div class="mb-5">
                                        <h5 class="fw-bold mb-3">Food Preferences</h5>
                                        <div class="row g-2">
                                            <div class="col-md-3 col-6">
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="food_preferences[]" value="spicy" id="pref_spicy">
                                                    <label class="form-check-label" for="pref_spicy">
                                                        <i class="fas fa-pepper-hot text-danger me-1"></i>Spicy
                                                    </label>
                                                </div>
                                            </div>
                                            <div class="col-md-3 col-6">
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="food_preferences[]" value="sweet" id="pref_sweet">
                                                    <label class="form-check-label" for="pref_sweet">
                                                        <i class="fas fa-candy-cane text-pink me-1"></i>Sweet
                                                    </label>
                                                </div>
                                            </div>
                                            <div class="col-md-3 col-6">
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="food_preferences[]" value="sour" id="pref_sour">
                                                    <label class="form-check-label" for="pref_sour">
                                                        <i class="fas fa-lemon text-warning me-1"></i>Sour
                                                    </label>
                                                </div>
                                            </div>
                                            <div class="col-md-3 col-6">
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="food_preferences[]" value="salty" id="pref_salty">
                                                    <label class="form-check-label" for="pref_salty">
                                                        <i class="fas fa-prescription-bottle text-info me-1"></i>Salty
                                                    </label>
                                                </div>
                                            </div>
                                            <div class="col-md-3 col-6">
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="food_preferences[]" value="oily" id="pref_oily">
                                                    <label class="form-check-label" for="pref_oily">
                                                        <i class="fas fa-oil-can text-secondary me-1"></i>Oily
                                                    </label>
                                                </div>
                                            </div>
                                            <div class="col-md-3 col-6">
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="food_preferences[]" value="dry" id="pref_dry">
                                                    <label class="form-check-label" for="pref_dry">
                                                        <i class="fas fa-bread-slice text-brown me-1"></i>Dry
                                                    </label>
                                                </div>
                                            </div>
                                            <div class="col-md-3 col-6">
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="food_preferences[]" value="gravy" id="pref_gravy">
                                                    <label class="form-check-label" for="pref_gravy">
                                                        <i class="fas fa-bowl-food text-success me-1"></i>Gravy
                                                    </label>
                                                </div>
                                            </div>
                                            <div class="col-md-3 col-6">
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="food_preferences[]" value="healthy" id="pref_healthy">
                                                    <label class="form-check-label" for="pref_healthy">
                                                        <i class="fas fa-heart text-danger me-1"></i>Healthy
                                                    </label>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="d-flex justify-content-between mt-5">
                                        <a href="step2.php" class="btn btn-outline-secondary">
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
.diet-card {
    cursor: pointer;
    transition: all 0.3s ease;
    border: 2px solid transparent;
}

.diet-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 6px 20px rgba(0, 0, 0, 0.1);
}

.diet-card.selected {
    border-color: var(--primary-green);
    background: linear-gradient(135deg, rgba(126, 217, 87, 0.1), rgba(107, 195, 74, 0.05));
}

.diet-icon {
    width: 50px;
    height: 50px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    background: linear-gradient(135deg, rgba(126, 217, 87, 0.1), rgba(107, 195, 74, 0.05));
}

.form-check-input:checked {
    background-color: var(--primary-green);
    border-color: var(--primary-green);
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const dietCards = document.querySelectorAll('.diet-card');
    const selectedDietInput = document.getElementById('selectedDiet');
    const continueBtn = document.getElementById('continueBtn');
    const dietForm = document.getElementById('dietForm');
    
    dietCards.forEach(card => {
        card.addEventListener('click', function() {
            // Remove selected class from all cards
            dietCards.forEach(c => c.classList.remove('selected'));
            
            // Add selected class to clicked card
            this.classList.add('selected');
            
            // Set the dietary preference
            const dietaryPreference = this.dataset.diet;
            selectedDietInput.value = dietaryPreference;
        });
    });
    
    // Handle "None" checkboxes
    document.getElementById('allergy_none')?.addEventListener('change', function() {
        if (this.checked) {
            document.querySelectorAll('input[name="allergies[]"]:not(#allergy_none)').forEach(cb => cb.checked = false);
        }
    });
    
    document.getElementById('dislike_none')?.addEventListener('change', function() {
        if (this.checked) {
            document.querySelectorAll('input[name="disliked_foods[]"]:not(#dislike_none)').forEach(cb => cb.checked = false);
        }
    });
    
    // Uncheck "None" when other options are selected
    document.querySelectorAll('input[name="allergies[]"]:not(#allergy_none)').forEach(cb => {
        cb.addEventListener('change', function() {
            if (this.checked) {
                document.getElementById('allergy_none').checked = false;
            }
        });
    });
    
    document.querySelectorAll('input[name="disliked_foods[]"]:not(#dislike_none)').forEach(cb => {
        cb.addEventListener('change', function() {
            if (this.checked) {
                document.getElementById('dislike_none').checked = false;
            }
        });
    });
    
    // Handle form submission
    dietForm.addEventListener('submit', function(e) {
        const dietaryPreference = selectedDietInput.value;
        if (!dietaryPreference) {
            e.preventDefault();
            alert('Please select your dietary preference');
            return;
        }
    });
});
</script>

<?php include '../../includes/footer.php'; ?>
