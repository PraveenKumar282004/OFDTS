<?php
require_once '../../config/config.php';
require_once '../../config/database.php';

// Check if user is logged in and is admin
if (!is_logged_in()) {
    redirect('pages/login.php');
}

// Get user role
$user_id = get_user_id();
$stmt = $db->prepare("SELECT role FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

if (!$user || $user['role'] !== 'admin') {
    redirect('pages/dashboard.php');
}

$success = '';
$error = '';

// Handle settings update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_settings'])) {
        try {
            // Update site settings
            $settings = [
                'site_name' => sanitize_input($_POST['site_name']),
                'site_email' => sanitize_input($_POST['site_email']),
                'site_phone' => sanitize_input($_POST['site_phone']),
                'maintenance_mode' => isset($_POST['maintenance_mode']) ? '1' : '0',
                'registration_enabled' => isset($_POST['registration_enabled']) ? '1' : '0',
                'email_notifications' => isset($_POST['email_notifications']) ? '1' : '0',
                'max_upload_size' => (int)$_POST['max_upload_size'],
                'session_timeout' => (int)$_POST['session_timeout']
            ];
            
            foreach ($settings as $key => $value) {
                $stmt = $db->prepare("UPDATE settings SET value = ? WHERE setting_key = ?");
                $stmt->execute([$value, $key]);
            }
            
            $success = 'Settings updated successfully!';
            
        } catch(PDOException $e) {
            $error = 'Failed to update settings. Please try again.';
        }
    }
    
    if (isset($_POST['update_subscription_plans'])) {
        try {
            $plan_ids = $_POST['plan_id'];
            $plan_types = $_POST['plan_type'];
            $plan_prices = $_POST['price'];
            $plan_durations = $_POST['duration'];
            $plan_features = $_POST['features'];
            
            foreach ($plan_ids as $index => $plan_id) {
                $stmt = $db->prepare("UPDATE subscription_plans SET plan_type = ?, price = ?, duration = ?, features = ? WHERE id = ?");
                $stmt->execute([
                    sanitize_input($plan_types[$index]),
                    (float)$plan_prices[$index],
                    sanitize_input($plan_durations[$index]),
                    sanitize_input($plan_features[$index]),
                    (int)$plan_id
                ]);
            }
            
            $success = 'Subscription plans updated successfully!';
            
        } catch(PDOException $e) {
            $error = 'Failed to update subscription plans. Please try again.';
        }
    }
    
    if (isset($_POST['add_plan'])) {
        try {
            $plan_type = sanitize_input($_POST['new_plan_type']);
            $price = (float)$_POST['new_price'];
            $duration = sanitize_input($_POST['new_duration']);
            $features = sanitize_input($_POST['new_features']);
            
            $stmt = $db->prepare("INSERT INTO subscription_plans (plan_type, price, duration, features, status, created_at) 
                                  VALUES (?, ?, ?, ?, 'active', NOW())");
            $stmt->execute([$plan_type, $price, $duration, $features]);
            
            $success = 'New subscription plan added successfully!';
            
        } catch(PDOException $e) {
            $error = 'Failed to add subscription plan. Please try again.';
        }
    }
}

// Get current settings
$settings = [];
$stmt = $db->prepare("SELECT setting_key, value FROM settings");
$stmt->execute();
while ($row = $stmt->fetch()) {
    $settings[$row['setting_key']] = $row['value'];
}

// Get subscription plans
$stmt = $db->prepare("SELECT * FROM subscription_plans ORDER BY price ASC");
$stmt->execute();
$plans = $stmt->fetchAll();

$page_title = "System Settings - Admin";
include '../../includes/header.php';
?>

<div class="container-fluid py-4">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h1 class="h3 mb-0">System Settings</h1>
                <div>
                    <a href="index.php" class="btn btn-outline-secondary me-2">
                        <i class="fas fa-arrow-left me-2"></i>Dashboard
                    </a>
                    <button class="btn btn-warning" onclick="backupDatabase()">
                        <i class="fas fa-database me-2"></i>Backup Database
                    </button>
                </div>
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
    
    <!-- General Settings -->
    <div class="card mb-4">
        <div class="card-header">
            <h6 class="mb-0">General Settings</h6>
        </div>
        <div class="card-body">
            <form method="POST">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Site Name</label>
                        <input type="text" class="form-control" name="site_name" value="<?php echo htmlspecialchars($settings['site_name'] ?? 'StayFit'); ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Site Email</label>
                        <input type="email" class="form-control" name="site_email" value="<?php echo htmlspecialchars($settings['site_email'] ?? 'admin@stayfit.com'); ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Site Phone</label>
                        <input type="tel" class="form-control" name="site_phone" value="<?php echo htmlspecialchars($settings['site_phone'] ?? '+91 98765 43210'); ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Max Upload Size (MB)</label>
                        <input type="number" class="form-control" name="max_upload_size" value="<?php echo $settings['max_upload_size'] ?? '5'; ?>" min="1" max="100">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Session Timeout (minutes)</label>
                        <input type="number" class="form-control" name="session_timeout" value="<?php echo $settings['session_timeout'] ?? '30'; ?>" min="5" max="1440">
                    </div>
                    <div class="col-md-6">
                        <div class="form-check form-switch mt-4">
                            <input class="form-check-input" type="checkbox" name="maintenance_mode" id="maintenance_mode" <?php echo ($settings['maintenance_mode'] ?? '0') === '1' ? 'checked' : ''; ?>>
                            <label class="form-check-label" for="maintenance_mode">
                                Maintenance Mode
                            </label>
                        </div>
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="registration_enabled" id="registration_enabled" <?php echo ($settings['registration_enabled'] ?? '1') === '1' ? 'checked' : ''; ?>>
                            <label class="form-check-label" for="registration_enabled">
                                Enable Registration
                            </label>
                        </div>
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="email_notifications" id="email_notifications" <?php echo ($settings['email_notifications'] ?? '1') === '1' ? 'checked' : ''; ?>>
                            <label class="form-check-label" for="email_notifications">
                                Email Notifications
                            </label>
                        </div>
                    </div>
                    <div class="col-12">
                        <button type="submit" name="update_settings" class="btn btn-primary">
                            <i class="fas fa-save me-2"></i>Update Settings
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Subscription Plans -->
    <div class="card mb-4">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h6 class="mb-0">Subscription Plans</h6>
            <button class="btn btn-sm btn-success" data-bs-toggle="modal" data-bs-target="#addPlanModal">
                <i class="fas fa-plus me-2"></i>Add Plan
            </button>
        </div>
        <div class="card-body">
            <form method="POST">
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Plan Type</th>
                                <th>Price (₹)</th>
                                <th>Duration</th>
                                <th>Features</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($plans as $plan): ?>
                                <tr>
                                    <td>
                                        <input type="hidden" name="plan_id[]" value="<?php echo $plan['id']; ?>">
                                        <input type="text" class="form-control form-control-sm" name="plan_type[]" value="<?php echo htmlspecialchars($plan['plan_type']); ?>" required>
                                    </td>
                                    <td>
                                        <input type="number" class="form-control form-control-sm" name="price[]" value="<?php echo $plan['price']; ?>" step="0.01" min="0" required>
                                    </td>
                                    <td>
                                        <select class="form-select form-select-sm" name="duration[]">
                                            <option value="monthly" <?php echo $plan['duration'] === 'monthly' ? 'selected' : ''; ?>>Monthly</option>
                                            <option value="quarterly" <?php echo $plan['duration'] === 'quarterly' ? 'selected' : ''; ?>>Quarterly</option>
                                            <option value="yearly" <?php echo $plan['duration'] === 'yearly' ? 'selected' : ''; ?>>Yearly</option>
                                        </select>
                                    </td>
                                    <td>
                                        <textarea class="form-control form-control-sm" name="features[]" rows="2"><?php echo htmlspecialchars($plan['features']); ?></textarea>
                                    </td>
                                    <td>
                                        <span class="badge bg-<?php echo $plan['status'] === 'active' ? 'success' : 'secondary'; ?>">
                                            <?php echo ucfirst($plan['status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="btn-group btn-group-sm">
                                            <button type="button" class="btn btn-outline-warning" onclick="togglePlanStatus(<?php echo $plan['id']; ?>)">
                                                <i class="fas fa-<?php echo $plan['status'] === 'active' ? 'pause' : 'play'; ?>"></i>
                                            </button>
                                            <button type="button" class="btn btn-outline-danger" onclick="deletePlan(<?php echo $plan['id']; ?>)">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <div class="mt-3">
                    <button type="submit" name="update_subscription_plans" class="btn btn-primary">
                        <i class="fas fa-save me-2"></i>Update Plans
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- System Information -->
    <div class="card mb-4">
        <div class="card-header">
            <h6 class="mb-0">System Information</h6>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-6">
                    <table class="table table-sm">
                        <tr>
                            <td><strong>PHP Version:</strong></td>
                            <td><?php echo PHP_VERSION; ?></td>
                        </tr>
                        <tr>
                            <td><strong>MySQL Version:</strong></td>
                            <td>
                                <?php 
                                $stmt = $db->query("SELECT VERSION() as version");
                                $version = $stmt->fetch();
                                echo $version['version'];
                                ?>
                            </td>
                        </tr>
                        <tr>
                            <td><strong>Server Software:</strong></td>
                            <td><?php echo $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown'; ?></td>
                        </tr>
                        <tr>
                            <td><strong>Document Root:</strong></td>
                            <td><?php echo $_SERVER['DOCUMENT_ROOT']; ?></td>
                        </tr>
                    </table>
                </div>
                <div class="col-md-6">
                    <table class="table table-sm">
                        <tr>
                            <td><strong>Max Execution Time:</strong></td>
                            <td><?php echo ini_get('max_execution_time'); ?>s</td>
                        </tr>
                        <tr>
                            <td><strong>Memory Limit:</strong></td>
                            <td><?php echo ini_get('memory_limit'); ?></td>
                        </tr>
                        <tr>
                            <td><strong>Upload Max Filesize:</strong></td>
                            <td><?php echo ini_get('upload_max_filesize'); ?></td>
                        </tr>
                        <tr>
                            <td><strong>Post Max Size:</strong></td>
                            <td><?php echo ini_get('post_max_size'); ?></td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Maintenance Actions -->
    <div class="card">
        <div class="card-header">
            <h6 class="mb-0">Maintenance Actions</h6>
        </div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-3">
                    <button class="btn btn-outline-primary w-100" onclick="clearCache()">
                        <i class="fas fa-broom me-2"></i>Clear Cache
                    </button>
                </div>
                <div class="col-md-3">
                    <button class="btn btn-outline-warning w-100" onclick="optimizeDatabase()">
                        <i class="fas fa-tools me-2"></i>Optimize Database
                    </button>
                </div>
                <div class="col-md-3">
                    <button class="btn btn-outline-info w-100" onclick="generateReport()">
                        <i class="fas fa-chart-bar me-2"></i>Generate Report
                    </button>
                </div>
                <div class="col-md-3">
                    <button class="btn btn-outline-danger w-100" onclick="resetSystem()">
                        <i class="fas fa-exclamation-triangle me-2"></i>Reset System
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Add Plan Modal -->
<div class="modal fade" id="addPlanModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add New Subscription Plan</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Plan Type</label>
                        <input type="text" class="form-control" name="new_plan_type" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Price (₹)</label>
                        <input type="number" class="form-control" name="new_price" step="0.01" min="0" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Duration</label>
                        <select class="form-select" name="new_duration" required>
                            <option value="monthly">Monthly</option>
                            <option value="quarterly">Quarterly</option>
                            <option value="yearly">Yearly</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Features (comma-separated)</label>
                        <textarea class="form-control" name="new_features" rows="3" required></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="add_plan" class="btn btn-success">
                        <i class="fas fa-plus me-2"></i>Add Plan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function togglePlanStatus(planId) {
    if (confirm('Are you sure you want to toggle this plan\'s status?')) {
        // This would make an AJAX call to toggle the plan status
        alert('Toggle status for plan ID: ' + planId);
    }
}

function deletePlan(planId) {
    if (confirm('Are you sure you want to delete this plan? This action cannot be undone.')) {
        // This would make an AJAX call to delete the plan
        alert('Delete plan ID: ' + planId);
    }
}

function backupDatabase() {
    if (confirm('Are you sure you want to backup the database? This may take a few moments.')) {
        // This would trigger a database backup
        alert('Database backup initiated. You will be notified when complete.');
    }
}

function clearCache() {
    if (confirm('Are you sure you want to clear the system cache?')) {
        // This would clear the cache
        alert('Cache cleared successfully!');
    }
}

function optimizeDatabase() {
    if (confirm('Are you sure you want to optimize the database? This may take a few moments.')) {
        // This would optimize database tables
        alert('Database optimization complete!');
    }
}

function generateReport() {
    // This would generate a comprehensive system report
    alert('Report generation initiated. Check your email for the report.');
}

function resetSystem() {
    if (confirm('WARNING: This will reset all system data to default values. Are you absolutely sure?')) {
        const confirmation = prompt('Type "RESET" to confirm this action:');
        if (confirmation === 'RESET') {
            alert('System reset initiated. This action cannot be undone.');
        }
    }
}
</script>

<?php include '../../includes/footer.php'; ?>
