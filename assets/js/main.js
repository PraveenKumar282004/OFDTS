// StayFit Main JavaScript

// Global variables
let currentUser = null;
let notifications = [];

// Initialize on page load
document.addEventListener('DOMContentLoaded', function() {
    initializeApp();
});

function initializeApp() {
    // Initialize tooltips
    initializeTooltips();
    
    // Initialize modals
    initializeModals();
    
    // Initialize forms
    initializeForms();
    
    // Initialize charts
    if (typeof Chart !== 'undefined') {
        initializeCharts();
    }
    
    // Initialize notifications
    initializeNotifications();
    
    // Initialize mobile features
    initializeMobileFeatures();
    
    // Initialize animations
    initializeAnimations();
}

// Tooltips
function initializeTooltips() {
    const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });
}

// Modals
function initializeModals() {
    // Auto-close modals on success
    document.addEventListener('submit', function(e) {
        const form = e.target;
        if (form.classList.contains('modal-form') && form.dataset.successClose) {
            // Form submission will be handled by AJAX
            e.preventDefault();
            submitModalForm(form);
        }
    });
}

// Forms
function initializeForms() {
    // Form validation
    const forms = document.querySelectorAll('.needs-validation');
    Array.from(forms).forEach(form => {
        form.addEventListener('submit', event => {
            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
            }
            form.classList.add('was-validated');
        });
    });
    
    // Password strength indicator
    const passwordInputs = document.querySelectorAll('input[type="password"][data-strength]');
    passwordInputs.forEach(input => {
        input.addEventListener('input', function() {
            checkPasswordStrength(this);
        });
    });
}

// Password Strength Checker
function checkPasswordStrength(input) {
    const password = input.value;
    const strengthIndicator = document.getElementById(input.dataset.strength);
    
    if (!strengthIndicator) return;
    
    let strength = 0;
    
    // Length check
    if (password.length >= 8) strength++;
    if (password.length >= 12) strength++;
    
    // Character variety checks
    if (/[a-z]/.test(password)) strength++;
    if (/[A-Z]/.test(password)) strength++;
    if (/[0-9]/.test(password)) strength++;
    if (/[^a-zA-Z0-9]/.test(password)) strength++;
    
    // Update UI
    strengthIndicator.className = 'progress-bar';
    let width = (strength / 6) * 100;
    let colorClass = 'bg-danger';
    let text = 'Weak';
    
    if (strength >= 5) {
        colorClass = 'bg-success';
        text = 'Strong';
    } else if (strength >= 3) {
        colorClass = 'bg-warning';
        text = 'Medium';
    }
    
    strengthIndicator.style.width = width + '%';
    strengthIndicator.classList.add(colorClass);
    
    const strengthText = strengthIndicator.nextElementSibling;
    if (strengthText) {
        strengthText.textContent = text;
    }
}

// Charts
function initializeCharts() {
    // Calorie Progress Chart
    const calorieCtx = document.getElementById('calorieChart');
    if (calorieCtx) {
        new Chart(calorieCtx, {
            type: 'doughnut',
            data: {
                labels: ['Consumed', 'Remaining'],
                datasets: [{
                    data: [65, 35],
                    backgroundColor: ['#7ED957', '#E5E7EB'],
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    }
                }
            }
        });
    }
    
    // Weight Progress Chart
    const weightCtx = document.getElementById('weightChart');
    if (weightCtx) {
        new Chart(weightCtx, {
            type: 'line',
            data: {
                labels: ['Week 1', 'Week 2', 'Week 3', 'Week 4'],
                datasets: [{
                    label: 'Weight (kg)',
                    data: [75, 74.5, 74, 73.5],
                    borderColor: '#7ED957',
                    backgroundColor: 'rgba(126, 217, 87, 0.1)',
                    tension: 0.4,
                    fill: true
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: false
                    }
                }
            }
        });
    }
    
    // Macro Distribution Chart
    const macroCtx = document.getElementById('macroChart');
    if (macroCtx) {
        new Chart(macroCtx, {
            type: 'bar',
            data: {
                labels: ['Protein', 'Carbs', 'Fat'],
                datasets: [{
                    label: 'Grams',
                    data: [120, 180, 60],
                    backgroundColor: ['#FF9800', '#7ED957', '#3B82F6']
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true
                    }
                }
            }
        });
    }
}

// Notifications
function initializeNotifications() {
    // Load notifications
    loadNotifications();
    
    // Notification bell click handler
    const notificationDropdown = document.getElementById('notificationDropdown');
    if (notificationDropdown) {
        notificationDropdown.addEventListener('click', function() {
            markNotificationsAsRead();
        });
    }
}

function loadNotifications() {
    // Simulate loading notifications
    notifications = [
        { id: 1, title: 'New diet plan available', message: 'Your personalized diet plan is ready', read: false },
        { id: 2, title: 'Workout reminder', message: 'Time for your evening workout', read: false },
        { id: 3, title: 'Achievement unlocked!', message: 'You\'ve logged meals for 30 days', read: false }
    ];
    
    updateNotificationBadge();
}

function updateNotificationBadge() {
    const badge = document.querySelector('.badge.rounded-pill');
    if (badge) {
        const unreadCount = notifications.filter(n => !n.read).length;
        badge.textContent = unreadCount;
        badge.style.display = unreadCount > 0 ? 'inline-block' : 'none';
    }
}

function markNotificationsAsRead() {
    notifications.forEach(n => n.read = true);
    updateNotificationBadge();
}

// Mobile Features
function initializeMobileFeatures() {
    // Detect device type
    detectDeviceType();
    
    // Touch gestures for mobile
    if ('ontouchstart' in window) {
        initializeTouchGestures();
    }
    
    // Pull to refresh
    initializePullToRefresh();
    
    // Mobile navigation
    initializeMobileNavigation();
    
    // Mobile form enhancements
    initializeMobileForms();
    
    // Mobile table handling
    initializeMobileTables();
    
    // Mobile chart optimizations
    initializeMobileCharts();
    
    // Mobile performance optimizations
    initializeMobilePerformance();
}

function detectDeviceType() {
    const userAgent = navigator.userAgent.toLowerCase();
    const isMobile = /android|webos|iphone|ipad|ipod|blackberry|iemobile|opera mini/i.test(userAgent);
    const isTablet = /ipad|android(?!.*mobile)/i.test(userAgent);
    
    if (isMobile) {
        document.body.classList.add('mobile-device');
    }
    
    if (isTablet) {
        document.body.classList.add('tablet-device');
    }
    
    // Set viewport height for mobile browsers
    if (isMobile) {
        setViewportHeight();
        window.addEventListener('resize', setViewportHeight);
        window.addEventListener('orientationchange', setViewportHeight);
    }
}

function setViewportHeight() {
    const vh = window.innerHeight * 0.01;
    document.documentElement.style.setProperty('--vh', `${vh}px`);
}

function initializeMobileNavigation() {
    // Mobile bottom navigation handling
    const bottomNav = document.querySelector('.navbar.fixed-bottom');
    if (bottomNav) {
        // Hide/show bottom nav on scroll
        let lastScrollTop = 0;
        let scrollThreshold = 100;
        
        window.addEventListener('scroll', function() {
            const scrollTop = window.pageYOffset || document.documentElement.scrollTop;
            
            if (Math.abs(lastScrollTop - scrollTop) > scrollThreshold) {
                if (scrollTop > lastScrollTop && scrollTop > 300) {
                    // Scrolling down
                    bottomNav.style.transform = 'translateY(100%)';
                } else {
                    // Scrolling up
                    bottomNav.style.transform = 'translateY(0)';
                }
                lastScrollTop = scrollTop;
            }
        });
    }
    
    // Mobile menu improvements
    const mobileMenu = document.querySelector('.navbar-collapse');
    if (mobileMenu) {
        // Close mobile menu when clicking outside
        document.addEventListener('click', function(e) {
            if (!mobileMenu.contains(e.target) && !e.target.closest('.navbar-toggler')) {
                const bsCollapse = new bootstrap.Collapse(mobileMenu, {
                    hide: true
                });
            }
        });
        
        // Add active state indicators
        const navLinks = mobileMenu.querySelectorAll('.nav-link');
        navLinks.forEach(link => {
            link.addEventListener('click', function() {
                navLinks.forEach(l => l.classList.remove('active-mobile'));
                this.classList.add('active-mobile');
            });
        });
    }
}

function initializeMobileForms() {
    // Better mobile input handling
    const inputs = document.querySelectorAll('input, textarea, select');
    inputs.forEach(input => {
        // Add focus classes for better mobile UX
        input.addEventListener('focus', function() {
            this.parentElement.classList.add('input-focused');
            
            // Scroll input into view on mobile
            if (window.innerWidth <= 768) {
                setTimeout(() => {
                    this.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }, 300);
            }
        });
        
        input.addEventListener('blur', function() {
            this.parentElement.classList.remove('input-focused');
        });
        
        // Prevent zoom on iOS for font-size >= 16px inputs
        if (input.type === 'text' || input.type === 'email' || input.type === 'password' || input.type === 'number') {
            input.style.fontSize = '16px';
        }
    });
    
    // Mobile form validation improvements
    const forms = document.querySelectorAll('form');
    forms.forEach(form => {
        form.addEventListener('submit', function(e) {
            if (window.innerWidth <= 768) {
                // Disable submit button to prevent double submissions
                const submitBtn = form.querySelector('button[type="submit"]');
                if (submitBtn) {
                    submitBtn.disabled = true;
                    submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Processing...';
                    
                    // Re-enable after 5 seconds if form hasn't submitted
                    setTimeout(() => {
                        submitBtn.disabled = false;
                        submitBtn.innerHTML = submitBtn.getAttribute('data-original-text') || 'Submit';
                    }, 5000);
                }
            }
        });
    });
}

function initializeMobileTables() {
    // Make tables responsive on mobile
    const tables = document.querySelectorAll('.table:not(.table-responsive)');
    tables.forEach(table => {
        if (window.innerWidth <= 768) {
            const wrapper = document.createElement('div');
            wrapper.className = 'table-responsive';
            table.parentNode.insertBefore(wrapper, table);
            wrapper.appendChild(table);
        }
    });
    
    // Add mobile-friendly table classes
    const adminTables = document.querySelectorAll('.admin-table');
    adminTables.forEach(table => {
        if (window.innerWidth <= 768) {
            table.classList.add('table-striped', 'table-hover');
        }
    });
}

function initializeMobileCharts() {
    // Optimize charts for mobile
    const chartContainers = document.querySelectorAll('.chart-container');
    chartContainers.forEach(container => {
        if (window.innerWidth <= 768) {
            // Reduce chart complexity on mobile
            container.style.height = '300px';
            
            // Add touch support for chart interactions
            container.addEventListener('touchstart', function(e) {
                e.preventDefault();
            });
        }
    });
}

function initializeMobilePerformance() {
    // Reduce animations on mobile for better performance
    if (window.innerWidth <= 768) {
        // Disable heavy animations
        const animatedElements = document.querySelectorAll('.fade-in, .slide-in');
        animatedElements.forEach(el => {
            el.style.animation = 'none';
            el.style.opacity = '1';
        });
        
        // Lazy load images
        const images = document.querySelectorAll('img[data-src]');
        if ('IntersectionObserver' in window) {
            const imageObserver = new IntersectionObserver((entries, observer) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        const img = entry.target;
                        img.src = img.dataset.src;
                        img.classList.remove('lazy');
                        imageObserver.unobserve(img);
                    }
                });
            });
            
            images.forEach(img => {
                imageObserver.observe(img);
            });
        }
    }
}

function initializeTouchGestures() {
    // Swipe to delete on food logs
    const foodLogItems = document.querySelectorAll('.food-log-item');
    foodLogItems.forEach(item => {
        let startX = 0;
        let currentX = 0;
        let isSwiping = false;
        
        item.addEventListener('touchstart', function(e) {
            startX = e.touches[0].clientX;
            isSwiping = true;
        }, { passive: true });
        
        item.addEventListener('touchmove', function(e) {
            if (!isSwiping) return;
            currentX = e.touches[0].clientX;
            const diffX = startX - currentX;
            
            if (Math.abs(diffX) > 10) {
                e.preventDefault();
                this.style.transform = `translateX(${diffX * 0.5}px)`;
            }
        }, { passive: false });
        
        item.addEventListener('touchend', function(e) {
            if (!isSwiping) return;
            isSwiping = false;
            
            const diffX = startX - currentX;
            this.style.transform = '';
            
            if (Math.abs(diffX) > 100) {
                // Trigger delete action
                const deleteBtn = this.querySelector('.btn-delete');
                if (deleteBtn) {
                    deleteBtn.click();
                }
            }
        }, { passive: true });
    });
    
    // Pull to refresh
    let startY = 0;
    let isPulling = false;
    let pullDistance = 0;
    
    document.addEventListener('touchstart', function(e) {
        if (window.scrollY === 0) {
            startY = e.touches[0].clientY;
            isPulling = true;
        }
    }, { passive: true });
    
    document.addEventListener('touchmove', function(e) {
        if (!isPulling) return;
        
        const currentY = e.touches[0].clientY;
        pullDistance = currentY - startY;
        
        if (pullDistance > 0 && pullDistance < 150) {
            e.preventDefault();
            document.body.style.transform = `translateY(${pullDistance * 0.5}px)`;
        }
    }, { passive: false });
    
    document.addEventListener('touchend', function() {
        if (!isPulling) return;
        isPulling = false;
        
        document.body.style.transform = '';
        
        if (pullDistance > 100) {
            // Trigger refresh
            window.location.reload();
        }
        
        pullDistance = 0;
    }, { passive: true });
    
    // Long press for context menu
    const longPressElements = document.querySelectorAll('.long-press');
    longPressElements.forEach(element => {
        let pressTimer;
        
        element.addEventListener('touchstart', function(e) {
            pressTimer = setTimeout(() => {
                // Show context menu
                showContextMenu(e.touches[0].clientX, e.touches[0].clientY, this);
            }, 500);
        }, { passive: true });
        
        element.addEventListener('touchend', function() {
            clearTimeout(pressTimer);
        }, { passive: true });
        
        element.addEventListener('touchmove', function() {
            clearTimeout(pressTimer);
        }, { passive: true });
    });
}

function showContextMenu(x, y, element) {
    // Create context menu
    const menu = document.createElement('div');
    menu.className = 'mobile-context-menu';
    menu.style.cssText = `
        position: fixed;
        left: ${x}px;
        top: ${y}px;
        background: white;
        border-radius: 8px;
        box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        z-index: 9999;
        padding: 8px 0;
        min-width: 150px;
    `;
    
    // Add menu items based on element
    if (element.classList.contains('food-log-item')) {
        menu.innerHTML = `
            <div class="context-menu-item" onclick="editFoodLog(${element.dataset.id})">Edit</div>
            <div class="context-menu-item" onclick="duplicateFoodLog(${element.dataset.id})">Duplicate</div>
            <div class="context-menu-item text-danger" onclick="deleteFoodLog(${element.dataset.id})">Delete</div>
        `;
    }
    
    document.body.appendChild(menu);
    
    // Close menu when clicking outside
    setTimeout(() => {
        document.addEventListener('click', function closeMenu() {
            menu.remove();
            document.removeEventListener('click', closeMenu);
        });
    }, 100);
}

function initializePullToRefresh() {
    // Enhanced pull to refresh with visual feedback
    const refreshIndicator = document.createElement('div');
    refreshIndicator.className = 'pull-to-refresh-indicator';
    refreshIndicator.innerHTML = `
        <div class="spinner-border text-primary" role="status">
            <span class="visually-hidden">Loading...</span>
        </div>
        <span class="ms-2">Refreshing...</span>
    `;
    refreshIndicator.style.cssText = `
        position: fixed;
        top: -60px;
        left: 50%;
        transform: translateX(-50%);
        background: white;
        padding: 12px 20px;
        border-radius: 0 0 20px 20px;
        box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        display: flex;
        align-items: center;
        z-index: 9999;
        transition: top 0.3s ease;
    `;
    
    document.body.appendChild(refreshIndicator);
    
    // Show/hide refresh indicator based on pull distance
    document.addEventListener('touchmove', function(e) {
        if (pullDistance > 50) {
            refreshIndicator.style.top = '0px';
        } else {
            refreshIndicator.style.top = '-60px';
        }
    }, { passive: true });
}

// Mobile utility functions
function isMobileDevice() {
    return window.innerWidth <= 768 || /android|webos|iphone|ipad|ipod|blackberry|iemobile|opera mini/i.test(navigator.userAgent);
}

function isTabletDevice() {
    return window.innerWidth >= 769 && window.innerWidth <= 1024 || /ipad|android(?!.*mobile)/i.test(navigator.userAgent);
}

function optimizeForMobile() {
    if (isMobileDevice()) {
        // Reduce chart animations
        Chart.defaults.animation.duration = 500;
        
        // Simplify tooltips
        Chart.defaults.plugins.tooltip.enabled = false;
        
        // Reduce chart point sizes
        Chart.defaults.elements.point.radius = 2;
    }
}

// Add mobile-specific CSS classes dynamically
function addMobileClasses() {
    if (isMobileDevice()) {
        document.body.classList.add('mobile-view');
    } else if (isTabletDevice()) {
        document.body.classList.add('tablet-view');
    } else {
        document.body.classList.add('desktop-view');
    }
}

// Initialize mobile optimizations on load
document.addEventListener('DOMContentLoaded', function() {
    addMobileClasses();
    optimizeForMobile();
    
    // Re-check on orientation change
    window.addEventListener('orientationchange', function() {
        setTimeout(() => {
            addMobileClasses();
            optimizeForMobile();
        }, 100);
    });
});

// Utility functions

function refreshContent() {
    location.reload();
}

// Animations
function initializeAnimations() {
    // Intersection Observer for scroll animations
    const observerOptions = {
        threshold: 0.1,
        rootMargin: '0px 0px -50px 0px'
    };
    
    const observer = new IntersectionObserver(function(entries) {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('fade-in');
            }
        });
    }, observerOptions);
    
    // Observe elements
    const animatedElements = document.querySelectorAll('.animate-on-scroll');
    animatedElements.forEach(el => observer.observe(el));
}

// Food Search
function initializeFoodSearch() {
    const searchInput = document.getElementById('foodSearch');
    const searchResults = document.getElementById('foodSearchResults');
    
    if (!searchInput || !searchResults) return;
    
    let searchTimeout;
    
    searchInput.addEventListener('input', function() {
        clearTimeout(searchTimeout);
        const query = this.value;
        
        if (query.length < 2) {
            searchResults.innerHTML = '';
            return;
        }
        
        searchTimeout = setTimeout(() => {
            searchFoods(query);
        }, 300);
    });
}

function searchFoods(query) {
    // Simulate API call
    const mockFoods = [
        { id: 1, name: 'Rice', category: 'vegetarian', calories: 130, protein: 2.7, carbs: 28, fat: 0.3 },
        { id: 2, name: 'Chicken Breast', category: 'non_vegetarian', calories: 165, protein: 31, carbs: 0, fat: 3.6 },
        { id: 3, name: 'Broccoli', category: 'vegetarian', calories: 34, protein: 2.8, carbs: 7, fat: 0.4 },
        { id: 4, name: 'Paneer', category: 'vegetarian', calories: 265, protein: 18, carbs: 3.4, fat: 20 }
    ];
    
    const results = mockFoods.filter(food => 
        food.name.toLowerCase().includes(query.toLowerCase())
    );
    
    displayFoodSearchResults(results);
}

function displayFoodSearchResults(results) {
    const searchResults = document.getElementById('foodSearchResults');
    if (!searchResults) return;
    
    let html = '';
    results.forEach(food => {
        html += `
            <div class="food-item border rounded p-3 mb-2 cursor-pointer" data-food='${JSON.stringify(food)}'>
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="mb-1">${food.name}</h6>
                        <small class="text-muted">${food.calories} kcal per 100g</small>
                    </div>
                    <button class="btn btn-sm btn-primary select-food">Select</button>
                </div>
            </div>
        `;
    });
    
    searchResults.innerHTML = html || '<p class="text-muted">No foods found</p>';
}

// Water Tracker
function initializeWaterTracker() {
    const waterButtons = document.querySelectorAll('.water-btn');
    waterButtons.forEach(btn => {
        btn.addEventListener('click', function() {
            const glasses = parseInt(this.dataset.glasses);
            addWaterIntake(glasses);
        });
    });
}

function addWaterIntake(glasses) {
    // Simulate API call
    const currentGlasses = parseInt(document.getElementById('waterCount').textContent);
    const newGlasses = Math.min(currentGlasses + glasses, 8);
    
    document.getElementById('waterCount').textContent = newGlasses;
    
    // Update progress bar
    const progressBar = document.getElementById('waterProgress');
    if (progressBar) {
        const percentage = (newGlasses / 8) * 100;
        progressBar.style.width = percentage + '%';
    }
    
    // Show success message
    showNotification('success', `Added ${glasses} glass(es) of water!`);
}

// Workout Timer
function startWorkoutTimer(exerciseId, duration) {
    let timeRemaining = duration * 60; // Convert to seconds
    const timerElement = document.getElementById(`timer-${exerciseId}`);
    
    if (!timerElement) return;
    
    const interval = setInterval(() => {
        const minutes = Math.floor(timeRemaining / 60);
        const seconds = timeRemaining % 60;
        
        timerElement.textContent = `${minutes}:${seconds.toString().padStart(2, '0')}`;
        
        if (timeRemaining <= 0) {
            clearInterval(interval);
            timerElement.textContent = 'Complete!';
            showNotification('success', 'Workout completed!');
            // Log workout
            logWorkout(exerciseId, duration);
        }
        
        timeRemaining--;
    }, 1000);
}

// Utility Functions
function showNotification(type, message) {
    const notificationHtml = `
        <div class="alert alert-${type} alert-dismissible fade show position-fixed top-0 end-0 m-3" style="z-index: 9999;">
            ${message}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    `;
    
    document.body.insertAdjacentHTML('beforeend', notificationHtml);
    
    // Auto-remove after 5 seconds
    setTimeout(() => {
        const notification = document.querySelector('.alert:last-child');
        if (notification) {
            notification.remove();
        }
    }, 5000);
}

function formatNumber(num) {
    return num.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ",");
}

function formatDate(date) {
    return new Date(date).toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'short',
        day: 'numeric'
    });
}

function debounce(func, wait) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
}

// API Functions (placeholders)
function submitModalForm(form) {
    const formData = new FormData(form);
    const submitBtn = form.querySelector('button[type="submit"]');
    const originalText = submitBtn.textContent;
    
    // Show loading state
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Loading...';
    
    // Simulate API call
    setTimeout(() => {
        // Reset button
        submitBtn.disabled = false;
        submitBtn.textContent = originalText;
        
        // Close modal
        const modal = bootstrap.Modal.getInstance(form.closest('.modal'));
        if (modal) {
            modal.hide();
        }
        
        // Show success message
        showNotification('success', 'Form submitted successfully!');
        
        // Refresh page or update content
        location.reload();
    }, 1500);
}

function deleteFoodLog(logId) {
    if (confirm('Are you sure you want to delete this food log?')) {
        // Simulate API call
        setTimeout(() => {
            showNotification('success', 'Food log deleted');
            location.reload();
        }, 500);
    }
}

function logWorkout(exerciseId, duration) {
    // Simulate API call
    console.log('Logging workout:', { exerciseId, duration });
}

// Initialize everything when DOM is ready
document.addEventListener('DOMContentLoaded', initializeApp);
