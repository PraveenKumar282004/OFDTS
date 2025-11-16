<?php
require_once 'config/database.php';
require_once 'config/functions.php';

session_start();

// Check if user is logged in
$is_logged_in = is_logged_in();

// Redirect logged-in users to dashboard
if ($is_logged_in) {
    header('Location: pages/dashboard.php');
    exit();
}

// Show homepage for non-logged-in users
$page_title = 'Home - StayFit';
include 'includes/header.php';
?>

<!-- Hero Section -->
<section class="hero-section text-center py-4">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <h1 class="display-4 fw-bold mb-3">Transform Your Body</h1>
                <p class="lead mb-3">Start your fitness journey today with personalized diet and workout plans</p>
                <div class="d-flex gap-3 justify-content-center">
                    <a href="pages/signup.php" class="btn btn-primary btn-lg">
                        <i class="fas fa-user-plus me-2"></i>Get Started
                    </a>
                    <a href="pages/login.php" class="btn btn-outline-primary btn-lg">
                        <i class="fas fa-sign-in-alt me-2"></i>Login
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Features Section -->
<section class="py-3">
    <div class="container">
        <div class="row text-center">
            <div class="col-md-4 mb-4">
                <div class="card h-100 border-0 shadow-sm">
                    <div class="card-body">
                        <div class="text-primary mb-3">
                            <i class="fas fa-utensils fa-3x"></i>
                        </div>
                        <h5 class="card-title">Personalized Diet Plans</h5>
                        <p class="card-text">Custom nutrition plans tailored to your goals and preferences</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4 mb-4">
                <div class="card h-100 border-0 shadow-sm">
                    <div class="card-body">
                        <div class="text-primary mb-3">
                            <i class="fas fa-dumbbell fa-3x"></i>
                        </div>
                        <h5 class="card-title">Expert Workouts</h5>
                        <p class="card-text">Professional workout routines designed by certified trainers</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4 mb-4">
                <div class="card h-100 border-0 shadow-sm">
                    <div class="card-body">
                        <div class="text-primary mb-3">
                            <i class="fas fa-chart-line fa-3x"></i>
                        </div>
                        <h5 class="card-title">Progress Tracking</h5>
                        <p class="card-text">Monitor your fitness journey with detailed analytics and insights</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- CTA Section -->
<section class="py-4 bg-light">
    <div class="container text-center">
        <h2 class="mb-3">Ready to Start Your Fitness Journey?</h2>
        <p class="lead mb-3">Join thousands of users who have transformed their lives with StayFit</p>
        <a href="pages/signup.php" class="btn btn-primary btn-lg">
            <i class="fas fa-rocket me-2"></i>Start Free Trial
        </a>
    </div>
</section>

<?php include 'includes/footer.php'; ?>
