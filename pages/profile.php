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

// Get user information
$stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

// Get user goals
$stmt = $db->prepare("SELECT * FROM user_goals WHERE user_id = ? ORDER BY created_at DESC LIMIT 1");
$stmt->execute([$user_id]);
$goal = $stmt->fetch();

// Get latest body metrics
$stmt = $db->prepare("SELECT * FROM user_metrics WHERE user_id = ? ORDER BY created_at DESC LIMIT 1");
$stmt->execute([$user_id]);
$metrics = $stmt->fetch();

// Get activity level
$stmt = $db->prepare("SELECT * FROM user_activity_levels WHERE user_id = ? ORDER BY created_at DESC LIMIT 1");
$stmt->execute([$user_id]);
$activity = $stmt->fetch();

// Get dietary preferences
$stmt = $db->prepare("SELECT * FROM user_dietary_preferences WHERE user_id = ? ORDER BY created_at DESC LIMIT 1");
$stmt->execute([$user_id]);
$dietary = $stmt->fetch();

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $name = sanitize_input($_POST['name']);
    $email = sanitize_input($_POST['email']);
    $phone = sanitize_input($_POST['phone']);
    $age = (int)$_POST['age'];
    $gender = $_POST['gender'];
    
    try {
        $stmt = $db->prepare("UPDATE users SET name = ?, email = ?, phone = ?, age = ?, gender = ? WHERE id = ?");
        $stmt->execute([$name, $email, $phone, $age, $gender, $user_id]);
        
        $success = 'Profile updated successfully!';
        
        // Refresh user data
        $stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        $user = $stmt->fetch();
        
    } catch(PDOException $e) {
        $error = 'Failed to update profile. Please try again.';
    }
}

// Handle password change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    if (password_verify($current_password, $user['password'])) {
        if ($new_password === $confirm_password) {
            if (strlen($new_password) >= 8) {
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                $stmt = $db->prepare("UPDATE users SET password = ? WHERE id = ?");
                $stmt->execute([$hashed_password, $user_id]);
                $success = 'Password changed successfully!';
            } else {
                $error = 'New password must be at least 8 characters long.';
            }
        } else {
            $error = 'New passwords do not match.';
        }
    } else {
        $error = 'Current password is incorrect.';
    }
}

$page_title = "My Profile - StayFit";
include '../includes/header.php';
?>

<div class="container-fluid py-4">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h1 class="h3 mb-0">My Profile</h1>
                <a href="dashboard.php" class="btn btn-outline-secondary">
                    <i class="fas fa-arrow-left me-2"></i>Back to Dashboard
                </a>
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
    
    <div class="row">
        <!-- Profile Information -->
        <div class="col-lg-8">
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0"><i class="fas fa-user me-2"></i>Personal Information</h5>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="name" class="form-label">Full Name</label>
                                <input type="text" class="form-control" id="name" name="name" 
                                       value="<?php echo htmlspecialchars($user['name']); ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label for="email" class="form-label">Email Address</label>
                                <input type="email" class="form-control" id="email" name="email" 
                                       value="<?php echo htmlspecialchars($user['email']); ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label for="phone" class="form-label">Phone Number</label>
                                <input type="tel" class="form-control" id="phone" name="phone" 
                                       value="<?php echo htmlspecialchars($user['phone']); ?>" pattern="[0-9]{10}" maxlength="10">
                            </div>
                            <div class="col-md-6">
                                <label for="age" class="form-label">Age</label>
                                <input type="number" class="form-control" id="age" name="age" 
                                       value="<?php echo $user['age']; ?>" min="15" max="100" required>
                            </div>
                            <div class="col-md-6">
                                <label for="gender" class="form-label">Gender</label>
                                <select class="form-select" id="gender" name="gender" required>
                                    <option value="male" <?php echo $user['gender'] === 'male' ? 'selected' : ''; ?>>Male</option>
                                    <option value="female" <?php echo $user['gender'] === 'female' ? 'selected' : ''; ?>>Female</option>
                                    <option value="other" <?php echo $user['gender'] === 'other' ? 'selected' : ''; ?>>Other</option>
                                </select>
                            </div>
                            <div class="col-12">
                                <button type="submit" name="update_profile" class="btn btn-primary">
                                    <i class="fas fa-save me-2"></i>Update Profile
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- Change Password -->
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-warning text-white">
                    <h5 class="mb-0"><i class="fas fa-lock me-2"></i>Change Password</h5>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <div class="row g-3">
                            <div class="col-12">
                                <label for="current_password" class="form-label">Current Password</label>
                                <input type="password" class="form-control" id="current_password" name="current_password" required>
                            </div>
                            <div class="col-md-6">
                                <label for="new_password" class="form-label">New Password</label>
                                <input type="password" class="form-control" id="new_password" name="new_password" 
                                       minlength="8" required>
                                <div class="form-text">Password must be at least 8 characters long</div>
                            </div>
                            <div class="col-md-6">
                                <label for="confirm_password" class="form-label">Confirm New Password</label>
                                <input type="password" class="form-control" id="confirm_password" name="confirm_password" 
                                       minlength="8" required>
                            </div>
                            <div class="col-12">
                                <button type="submit" name="change_password" class="btn btn-warning">
                                    <i class="fas fa-key me-2"></i>Change Password
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        
        <!-- Profile Summary -->
        <div class="col-lg-4">
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-info text-white">
                    <h5 class="mb-0"><i class="fas fa-chart-line me-2"></i>Profile Summary</h5>
                </div>
                <div class="card-body">
                    <?php if ($goal): ?>
                        <h6 class="fw-bold">Current Goal</h6>
                        <p class="text-capitalize"><?php echo str_replace('_', ' ', $goal['goal_type']); ?></p>
                        <?php if ($goal['target_weight']): ?>
                            <p><strong>Target Weight:</strong> <?php echo $goal['target_weight']; ?> kg</p>
                        <?php endif; ?>
                        <hr>
                    <?php endif; ?>
                    
                    <?php if ($metrics): ?>
                        <h6 class="fw-bold">Latest Metrics</h6>
                        <p><strong>Weight:</strong> <?php echo $metrics['weight']; ?> kg</p>
                        <p><strong>Height:</strong> <?php echo $metrics['height']; ?> cm</p>
                        <p><strong>BMI:</strong> <span class="badge bg-primary"><?php echo $metrics['bmi']; ?></span></p>
                        <hr>
                    <?php endif; ?>
                    
                    <?php if ($activity): ?>
                        <h6 class="fw-bold">Activity Level</h6>
                        <p class="text-capitalize"><?php echo str_replace('_', ' ', $activity['activity_level']); ?></p>
                        <p><strong>Workout Frequency:</strong> <?php echo $activity['workout_frequency']; ?> days/week</p>
                        <hr>
                    <?php endif; ?>
                    
                    <?php if ($dietary): ?>
                        <h6 class="fw-bold">Dietary Preference</h6>
                        <p class="text-capitalize"><?php echo str_replace('_', ' ', $dietary['dietary_preference']); ?></p>
                    <?php endif; ?>
                    
                    <div class="text-center mt-3">
                        <a href="onboarding/" class="btn btn-outline-primary btn-sm">
                            <i class="fas fa-edit me-2"></i>Update Goals & Preferences
                        </a>
                    </div>
                </div>
            </div>
            
            <!-- Account Stats -->
            <div class="card shadow-sm">
                <div class="card-header bg-success text-white">
                    <h5 class="mb-0"><i class="fas fa-trophy me-2"></i>Account Stats</h5>
                </div>
                <div class="card-body">
                    <div class="row text-center">
                        <div class="col-4">
                            <div class="border-end">
                                <h4 class="text-primary mb-0">0</h4>
                                <small class="text-muted">Days Active</small>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="border-end">
                                <h4 class="text-success mb-0">0</h4>
                                <small class="text-muted">Workouts</small>
                            </div>
                        </div>
                        <div class="col-4">
                            <h4 class="text-warning mb-0">0</h4>
                            <small class="text-muted">Food Logs</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Phone number validation
    const phoneInput = document.getElementById('phone');
    phoneInput?.addEventListener('input', function() {
        this.value = this.value.replace(/\D/g, '');
    });
    
    // Password confirmation validation
    const newPassword = document.getElementById('new_password');
    const confirmPassword = document.getElementById('confirm_password');
    
    confirmPassword?.addEventListener('input', function() {
        if (this.value !== newPassword.value) {
            this.setCustomValidity('Passwords do not match');
        } else {
            this.setCustomValidity('');
        }
    });
    
    newPassword?.addEventListener('input', function() {
        if (confirmPassword.value) {
            if (confirmPassword.value !== this.value) {
                confirmPassword.setCustomValidity('Passwords do not match');
            } else {
                confirmPassword.setCustomValidity('');
            }
        }
    });
});
</script>

<?php include '../includes/footer.php'; ?>
