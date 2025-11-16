<!-- Footer -->
    <?php if (!is_logged_in()): ?>
        <footer class="bg-dark text-white py-5 mt-5">
            <div class="container">
                <div class="row">
                    <div class="col-lg-4 mb-4">
                        <h5 class="fw-bold mb-3">
                            <i class="fas fa-dumbbell me-2"></i>StayFit
                        </h5>
                        <p class="text-muted">Your complete online fitness and diet tracking system. Transform your body with personalized nutrition plans and expert guidance.</p>
                        <div class="d-flex gap-3">
                            <a href="#" class="text-white"><i class="fab fa-facebook fs-5"></i></a>
                            <a href="#" class="text-white"><i class="fab fa-instagram fs-5"></i></a>
                            <a href="#" class="text-white"><i class="fab fa-twitter fs-5"></i></a>
                            <a href="#" class="text-white"><i class="fab fa-youtube fs-5"></i></a>
                        </div>
                    </div>
                    
                    <div class="col-lg-2 col-md-6 mb-4">
                        <h6 class="fw-bold mb-3">Quick Links</h6>
                        <ul class="list-unstyled">
                            <li class="mb-2"><a href="features.php" class="text-muted text-decoration-none">Features</a></li>
                            <li class="mb-2"><a href="pricing.php" class="text-muted text-decoration-none">Pricing</a></li>
                            <li class="mb-2"><a href="nutritionists.php" class="text-muted text-decoration-none">Nutritionists</a></li>
                            <li class="mb-2"><a href="success-stories.php" class="text-muted text-decoration-none">Success Stories</a></li>
                        </ul>
                    </div>
                    
                    <div class="col-lg-2 col-md-6 mb-4">
                        <h6 class="fw-bold mb-3">Support</h6>
                        <ul class="list-unstyled">
                            <li class="mb-2"><a href="help.php" class="text-muted text-decoration-none">Help Center</a></li>
                            <li class="mb-2"><a href="faq.php" class="text-muted text-decoration-none">FAQ</a></li>
                            <li class="mb-2"><a href="contact.php" class="text-muted text-decoration-none">Contact Us</a></li>
                            <li class="mb-2"><a href="privacy.php" class="text-muted text-decoration-none">Privacy Policy</a></li>
                        </ul>
                    </div>
                    
                    <div class="col-lg-4 mb-4">
                        <h6 class="fw-bold mb-3">Newsletter</h6>
                        <p class="text-muted">Subscribe to get fitness tips and exclusive offers</p>
                        <form class="d-flex">
                            <input type="email" class="form-control me-2" placeholder="Your email">
                            <button type="submit" class="btn btn-primary">Subscribe</button>
                        </form>
                    </div>
                </div>
                
                <hr class="border-secondary">
                
                <div class="row align-items-center">
                    <div class="col-md-6">
                        <p class="text-muted mb-0">&copy; <?php echo date('Y'); ?> StayFit. All rights reserved.</p>
                    </div>
                    <div class="col-md-6 text-md-end">
                        <a href="#" class="text-muted text-decoration-none me-3">Terms of Service</a>
                        <a href="#" class="text-muted text-decoration-none">Privacy Policy</a>
                    </div>
                </div>
            </div>
        </footer>
    <?php endif; ?>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Material Design Bootstrap -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/mdb-ui-kit/6.4.2/mdb.min.js"></script>
    
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    <!-- Custom JavaScript -->
    <script src="<?php echo SITE_URL; ?>/assets/js/main.js"></script>
    
    <!-- Additional Scripts -->
    <?php if (isset($additional_scripts)) echo $additional_scripts; ?>
    
    <!-- Google Analytics (placeholder) -->
    <script async src="https://www.googletagmanager.com/gtag/js?id=GA_MEASUREMENT_ID"></script>
    <script>
        window.dataLayer = window.dataLayer || [];
        function gtag(){dataLayer.push(arguments);}
        gtag('js', new Date());
        gtag('config', 'GA_MEASUREMENT_ID');
    </script>
</body>
</html>
