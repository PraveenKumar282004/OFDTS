<?php
require_once '../config/config.php';
require_once '../config/database.php';

// Redirect if already logged in
if (is_logged_in()) {
    redirect('dashboard.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = sanitize($_POST['email']);
    $password = $_POST['password'];
    
    try {
        $stmt = $db->prepare("SELECT id, name, email, password, status FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($user && verify_password($password, $user['password'])) {
            if ($user['status'] === 'blocked') {
                $error = 'Your account has been blocked. Please contact support.';
            } else {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['name'];
                $_SESSION['user_email'] = $user['email'];
                
                // Update last login
                $stmt = $db->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
                $stmt->execute([$user['id']]);
                
                redirect('dashboard.php');
            }
        } else {
            $error = 'Invalid email or password';
        }
    } catch(PDOException $e) {
        $error = 'Login failed. Please try again.';
    }
}

$page_title = "Login - StayFit";
include '../includes/header.php';
?>

<div class="container-fluid vh-100">
    <div class="row h-100">
        <!-- Left side - Login Form -->
        <div class="col-lg-6 d-flex align-items-center justify-content-center">
            <div class="card shadow-lg" style="width: 400px;">
                <div class="card-body p-4">
                    <div class="text-center mb-4">
                        <h3 class="text-primary fw-bold">
                            <i class="fas fa-dumbbell me-2"></i>StayFit
                        </h3>
                        <p class="text-muted">Welcome back! Login to your account</p>
                    </div>
                    
                    <?php if ($error): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <?php echo $error; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>
                    
                    <form method="POST">
                        <div class="mb-3">
                            <label for="email" class="form-label">Email Address</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                                <input type="email" class="form-control" id="email" name="email" 
                                       value="<?php echo isset($_POST['email']) ? sanitize($_POST['email']) : ''; ?>" 
                                       required>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="password" class="form-label">Password</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-lock"></i></span>
                                <input type="password" class="form-control" id="password" name="password" required>
                            </div>
                        </div>
                        
                        <div class="mb-3 form-check">
                            <input type="checkbox" class="form-check-input" id="remember">
                            <label class="form-check-label" for="remember">Remember me</label>
                        </div>
                        
                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-primary btn-lg">
                                <i class="fas fa-sign-in-alt me-2"></i>Login
                            </button>
                        </div>
                    </form>
                    
                    <div class="text-center mt-4">
                        <p class="mb-2">
                            <a href="forgot-password.php" class="text-decoration-none">Forgot Password?</a>
                        </p>
                        <p class="mb-0">
                            Don't have an account? 
                            <a href="signup.php" class="text-decoration-none fw-bold">Sign Up</a>
                        </p>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Right side - Hero Image -->
        <div class="col-lg-6 d-none d-lg-flex align-items-center justify-content-center bg-light">
            <div class="text-center">
                <img src="../assets/images/fitness-hero.jpg" alt="Fitness" class="img-fluid rounded-3 shadow" style="max-height: 500px;">
                <h2 class="mt-4 text-primary">Transform Your Body</h2>
                <p class="lead text-muted">Start your fitness journey today with personalized diet and workout plans</p>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
