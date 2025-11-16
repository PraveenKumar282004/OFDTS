<?php
require_once '../config/config.php';
require_once '../config/database.php';

// Redirect if already logged in
if (is_logged_in()) {
    redirect('dashboard.php');
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = sanitize($_POST['name']);
    $email = sanitize($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $age = (int)$_POST['age'];
    $gender = $_POST['gender'];
    $phone = sanitize($_POST['phone']);
    
    // Validation
    if (empty($name) || empty($email) || empty($password) || empty($age) || empty($gender)) {
        $error = 'All fields are required';
    } elseif (!validate_email($email)) {
        $error = 'Please enter a valid email address';
    } elseif (strlen($password) < 8) {
        $error = 'Password must be at least 8 characters long';
    } elseif ($password !== $confirm_password) {
        $error = 'Passwords do not match';
    } elseif ($age < 13 || $age > 100) {
        $error = 'Please enter a valid age';
    } else {
        try {
            // Check if email already exists
            $stmt = $db->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                $error = 'Email address already exists';
            } else {
                // Insert new user
                $hashed_password = hash_password($password);
                $verification_token = generate_token();
                
                $stmt = $db->prepare("INSERT INTO users (name, email, password, age, gender, phone, email_verification_token) VALUES (?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([$name, $email, $hashed_password, $age, $gender, $phone, $verification_token]);
                
                // Send verification email (placeholder)
                // send_email($email, 'Verify your StayFit account', "Click here to verify: " . SITE_URL . "/verify.php?token=" . $verification_token);
                
                $success = 'Account created successfully! Please check your email for verification.';
                
                // Auto-login for demo (remove in production)
                $user_id = $db->lastInsertId();
                $_SESSION['user_id'] = $user_id;
                $_SESSION['user_name'] = $name;
                $_SESSION['user_email'] = $email;
                
                redirect('onboarding/step1.php');
            }
        } catch(PDOException $e) {
            $error = 'Registration failed. Please try again.';
        }
    }
}

$page_title = "Sign Up - StayFit";
include '../includes/header.php';
?>

<div class="container-fluid vh-100">
    <div class="row h-100">
        <!-- Left side - Signup Form -->
        <div class="col-lg-6 d-flex align-items-center justify-content-center">
            <div class="card shadow-lg" style="width: 450px;">
                <div class="card-body p-4">
                    <div class="text-center mb-4">
                        <h3 class="text-primary fw-bold">
                            <i class="fas fa-dumbbell me-2"></i>StayFit
                        </h3>
                        <p class="text-muted">Create your account and start your fitness journey</p>
                    </div>
                    
                    <?php if ($error): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <?php echo $error; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($success): ?>
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <?php echo $success; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>
                    
                    <form method="POST">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="name" class="form-label">Full Name</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fas fa-user"></i></span>
                                    <input type="text" class="form-control" id="name" name="name" 
                                           value="<?php echo isset($_POST['name']) ? sanitize($_POST['name']) : ''; ?>" 
                                           required>
                                </div>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label for="email" class="form-label">Email Address</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                                    <input type="email" class="form-control" id="email" name="email" 
                                           value="<?php echo isset($_POST['email']) ? sanitize($_POST['email']) : ''; ?>" 
                                           required>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="password" class="form-label">Password</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fas fa-lock"></i></span>
                                    <input type="password" class="form-control" id="password" name="password" required>
                                </div>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label for="confirm_password" class="form-label">Confirm Password</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fas fa-lock"></i></span>
                                    <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label for="age" class="form-label">Age</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fas fa-calendar"></i></span>
                                    <input type="number" class="form-control" id="age" name="age" 
                                           value="<?php echo isset($_POST['age']) ? sanitize($_POST['age']) : ''; ?>" 
                                           min="13" max="100" required>
                                </div>
                            </div>
                            
                            <div class="col-md-4 mb-3">
                                <label for="gender" class="form-label">Gender</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fas fa-venus-mars"></i></span>
                                    <select class="form-control" id="gender" name="gender" required>
                                        <option value="">Select</option>
                                        <option value="male" <?php echo (isset($_POST['gender']) && $_POST['gender'] == 'male') ? 'selected' : ''; ?>>Male</option>
                                        <option value="female" <?php echo (isset($_POST['gender']) && $_POST['gender'] == 'female') ? 'selected' : ''; ?>>Female</option>
                                        <option value="other" <?php echo (isset($_POST['gender']) && $_POST['gender'] == 'other') ? 'selected' : ''; ?>>Other</option>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="col-md-4 mb-3">
                                <label for="phone" class="form-label">Phone (Optional)</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fas fa-phone"></i></span>
                                    <input type="tel" class="form-control" id="phone" name="phone" 
                                           value="<?php echo isset($_POST['phone']) ? sanitize($_POST['phone']) : ''; ?>">
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3 form-check">
                            <input type="checkbox" class="form-check-input" id="terms" required>
                            <label class="form-check-label" for="terms">
                                I agree to the <a href="#" class="text-decoration-none">Terms of Service</a> and 
                                <a href="#" class="text-decoration-none">Privacy Policy</a>
                            </label>
                        </div>
                        
                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-primary btn-lg">
                                <i class="fas fa-user-plus me-2"></i>Create Account
                            </button>
                        </div>
                    </form>
                    
                    <div class="text-center mt-4">
                        <p class="mb-0">
                            Already have an account? 
                            <a href="login.php" class="text-decoration-none fw-bold">Login</a>
                        </p>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Right side - Hero Image -->
        <div class="col-lg-6 d-none d-lg-flex align-items-center justify-content-center bg-light">
            <div class="text-center">
                <img src="../assets/images/fitness-hero.jpg" alt="Fitness" class="img-fluid rounded-3 shadow" style="max-height: 500px;">
                <h2 class="mt-4 text-primary">Join Our Community</h2>
                <p class="lead text-muted">Thousands of users have transformed their lives with StayFit</p>
                <div class="mt-3">
                    <span class="badge bg-success me-2"><i class="fas fa-check me-1"></i>Personalized Plans</span>
                    <span class="badge bg-info me-2"><i class="fas fa-check me-1"></i>Expert Nutritionists</span>
                    <span class="badge bg-warning"><i class="fas fa-check me-1"></i>Track Progress</span>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
