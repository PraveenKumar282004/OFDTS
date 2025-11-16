<?php
$page_title = $page_title ?? 'StayFit - Online Fitness & Diet Tracking System';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title); ?></title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Material Design Bootstrap -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/mdb-ui-kit/6.4.2/mdb.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    <!-- Custom CSS -->
    <link href="<?php echo SITE_URL; ?>/assets/css/style.css" rel="stylesheet">
    
    <!-- Favicon -->
    <link rel="icon" type="image/x-icon" href="<?php echo SITE_URL; ?>/assets/images/favicon.ico">
    
    <!-- Meta Tags -->
    <meta name="description" content="StayFit - Your complete online fitness and diet tracking system with personalized nutrition plans, workout tracking, and expert nutritionist support.">
    <meta name="keywords" content="fitness, diet, nutrition, workout, weight loss, weight gain, healthy lifestyle">
    <meta name="author" content="StayFit">
    
    <!-- Open Graph Meta Tags -->
    <meta property="og:title" content="StayFit - Online Fitness & Diet Tracking System">
    <meta property="og:description" content="Transform your body with personalized diet and workout plans">
    <meta property="og:type" content="website">
    <meta property="og:url" content="<?php echo SITE_URL; ?>">
    <meta property="og:image" content="<?php echo SITE_URL; ?>/assets/images/og-image.jpg">
    
    <!-- Additional Head Content -->
    <?php if (isset($additional_head)) echo $additional_head; ?>
</head>
<body>
    <!-- Navigation -->
    <?php if (is_logged_in()): ?>
        <!-- Logged in Navigation -->
        <nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm sticky-top">
            <div class="container-fluid">
                <a class="navbar-brand fw-bold text-primary" href="<?php echo SITE_URL; ?>/pages/dashboard.php">
                    <i class="fas fa-dumbbell me-2"></i>StayFit
                </a>
                
                <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                    <span class="navbar-toggler-icon"></span>
                </button>
                
                <div class="collapse navbar-collapse" id="navbarNav">
                    <ul class="navbar-nav me-auto">
                        <li class="nav-item">
                            <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : ''; ?>" href="dashboard.php">
                                <i class="fas fa-home me-1"></i>Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'food-log.php' ? 'active' : ''; ?>" href="food-log.php">
                                <i class="fas fa-utensils me-1"></i>Food Diary
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'workout-log.php' ? 'active' : ''; ?>" href="workout-log.php">
                                <i class="fas fa-dumbbell me-1"></i>Workouts
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'diet-plan.php' ? 'active' : ''; ?>" href="diet-plan.php">
                                <i class="fas fa-clipboard-list me-1"></i>Diet Plan
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'progress.php' ? 'active' : ''; ?>" href="progress.php">
                                <i class="fas fa-chart-line me-1"></i>Progress
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'nutritionists.php' ? 'active' : ''; ?>" href="nutritionists.php">
                                <i class="fas fa-user-md me-1"></i>Nutritionists
                            </a>
                        </li>
                    </ul>
                    
                    <ul class="navbar-nav">
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" id="notificationDropdown" role="button" data-bs-toggle="dropdown">
                                <i class="fas fa-bell"></i>
                                <span class="badge bg-danger rounded-pill">3</span>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li><a class="dropdown-item" href="#">New diet plan available</a></li>
                                <li><a class="dropdown-item" href="#">Workout reminder</a></li>
                                <li><a class="dropdown-item" href="#">Achievement unlocked!</a></li>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item" href="#">View all notifications</a></li>
                            </ul>
                        </li>
                        
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle d-flex align-items-center" href="#" id="userDropdown" role="button" data-bs-toggle="dropdown">
                                <img src="<?php echo !empty($user['profile_photo']) ? $user['profile_photo'] : SITE_URL . '/assets/images/default-avatar.png'; ?>" 
                                     alt="Profile" class="rounded-circle me-2" width="32" height="32">
                                <?php echo htmlspecialchars($_SESSION['user_name']); ?>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li><a class="dropdown-item" href="profile.php">
                                    <i class="fas fa-user me-2"></i>Profile
                                </a></li>
                                <li><a class="dropdown-item" href="settings.php">
                                    <i class="fas fa-cog me-2"></i>Settings
                                </a></li>
                                <li><a class="dropdown-item" href="subscription.php">
                                    <i class="fas fa-credit-card me-2"></i>Subscription
                                </a></li>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item text-danger" href="logout.php">
                                    <i class="fas fa-sign-out-alt me-2"></i>Logout
                                </a></li>
                            </ul>
                        </li>
                    </ul>
                </div>
            </div>
        </nav>
        
        <!-- Mobile Bottom Navigation -->
        <nav class="navbar fixed-bottom navbar-light bg-white border-top d-lg-none">
            <div class="container-fluid">
                <ul class="navbar-nav nav-justified">
                    <li class="nav-item">
                        <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'text-primary' : ''; ?>" href="dashboard.php">
                            <i class="fas fa-home d-block"></i>
                            <small>Home</small>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'food-log.php' ? 'text-primary' : ''; ?>" href="food-log.php">
                            <i class="fas fa-utensils d-block"></i>
                            <small>Food</small>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'workout-log.php' ? 'text-primary' : ''; ?>" href="workout-log.php">
                            <i class="fas fa-dumbbell d-block"></i>
                            <small>Workout</small>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'profile.php' ? 'text-primary' : ''; ?>" href="profile.php">
                            <i class="fas fa-user d-block"></i>
                            <small>Profile</small>
                        </a>
                    </li>
                </ul>
            </div>
        </nav>
        
        <!-- Add padding for mobile bottom nav -->
        <div class="d-lg-none" style="height: 70px;"></div>
        
    <?php else: ?>
        <!-- Public Navigation -->
        <nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm">
            <div class="container">
                <a class="navbar-brand fw-bold text-primary" href="<?php echo SITE_URL; ?>/index.php">
                    <i class="fas fa-dumbbell me-2"></i>StayFit
                </a>
                
                <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#publicNavbar">
                    <span class="navbar-toggler-icon"></span>
                </button>
                
                <div class="collapse navbar-collapse" id="publicNavbar">
                    <ul class="navbar-nav ms-auto">
                        <li class="nav-item">
                            <a class="nav-link" href="../index.php">Home</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="features.php">Features</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="pricing.php">Pricing</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="nutritionists.php">Nutritionists</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="contact.php">Contact</a>
                        </li>
                        <li class="nav-item ms-2">
                            <a class="btn btn-outline-primary me-2" href="login.php">Login</a>
                        </li>
                        <li class="nav-item">
                            <a class="btn btn-primary" href="signup.php">Sign Up</a>
                        </li>
                    </ul>
                </div>
            </div>
        </nav>
    <?php endif; ?>

    <!-- Flash Messages -->
    <?php
    $flash_messages = get_flash_messages();
    if (!empty($flash_messages)):
        foreach ($flash_messages as $type => $message):
            $alert_class = $type === 'error' ? 'danger' : $type;
    ?>
        <div class="container mt-3">
            <div class="alert alert-<?php echo $alert_class; ?> alert-dismissible fade show" role="alert">
                <?php echo $message; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        </div>
    <?php
        endforeach;
    endif;
    ?>

    <!-- Main Content -->
