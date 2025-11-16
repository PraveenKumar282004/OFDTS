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

// Get nutritionist ID from URL
$nutritionist_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$nutritionist_id) {
    redirect('pages/plans.php');
}

// Get nutritionist details
$stmt = $db->prepare("SELECT * FROM nutritionists WHERE id = ? AND status = 'active'");
$stmt->execute([$nutritionist_id]);
$nutritionist = $stmt->fetch();

if (!$nutritionist) {
    redirect('pages/plans.php');
}

// Get nutritionist's plans
$stmt = $db->prepare("SELECT * FROM diet_plans WHERE nutritionist_id = ? AND status = 'active' ORDER BY created_at DESC LIMIT 3");
$stmt->execute([$nutritionist_id]);
$diet_plans = $stmt->fetchAll();

$stmt = $db->prepare("SELECT * FROM workout_plans WHERE nutritionist_id = ? AND status = 'active' ORDER BY created_at DESC LIMIT 3");
$stmt->execute([$nutritionist_id]);
$workout_plans = $stmt->fetchAll();

// Get user's existing plans with this nutritionist
$stmt = $db->prepare("SELECT * FROM user_plans WHERE user_id = ? AND nutritionist_id = ? ORDER BY created_at DESC");
$stmt->execute([$user_id, $nutritionist_id]);
$user_plans = $stmt->fetchAll();

// Handle consultation booking
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['book_consultation'])) {
        $consultation_type = $_POST['consultation_type'];
        $preferred_date = $_POST['preferred_date'];
        $preferred_time = $_POST['preferred_time'];
        $notes = $_POST['notes'] ?? '';
        
        try {
            // Check if user has active subscription
            $stmt = $db->prepare("SELECT * FROM user_subscriptions WHERE user_id = ? AND status = 'active' ORDER BY created_at DESC LIMIT 1");
            $stmt->execute([$user_id]);
            $subscription = $stmt->fetch();
            
            if (!$subscription) {
                $error = 'You need an active subscription to book consultations. Please subscribe first.';
            } else {
                // Create consultation request
                $stmt = $db->prepare("INSERT INTO consultations (user_id, nutritionist_id, consultation_type, preferred_date, preferred_time, notes, status, created_at) 
                                      VALUES (?, ?, ?, ?, ?, ?, 'pending', NOW())");
                $stmt->execute([$user_id, $nutritionist_id, $consultation_type, $preferred_date, $preferred_time, $notes]);
                
                $success = 'Consultation request sent successfully! The nutritionist will confirm the timing.';
            }
            
        } catch(PDOException $e) {
            $error = 'Failed to book consultation. Please try again.';
        }
    }
    
    if (isset($_POST['send_message'])) {
        $message = $_POST['message'];
        
        try {
            // Check if user has active plan with this nutritionist
            $stmt = $db->prepare("SELECT * FROM user_plans WHERE user_id = ? AND nutritionist_id = ? AND status = 'active' LIMIT 1");
            $stmt->execute([$user_id, $nutritionist_id]);
            $active_plan = $stmt->fetch();
            
            if (!$active_plan) {
                $error = 'You need an active plan with this nutritionist to send messages.';
            } else {
                // Create message
                $stmt = $db->prepare("INSERT INTO messages (sender_id, receiver_id, message, sender_type, receiver_type, created_at) 
                                      VALUES (?, ?, ?, 'user', 'nutritionist', NOW())");
                $stmt->execute([$user_id, $nutritionist_id, $message]);
                
                $success = 'Message sent successfully!';
            }
            
        } catch(PDOException $e) {
            $error = 'Failed to send message. Please try again.';
        }
    }
}

// Get conversation history
$stmt = $db->prepare("SELECT * FROM messages 
                      WHERE (sender_id = ? AND receiver_id = ? AND sender_type = 'user' AND receiver_type = 'nutritionist')
                      OR (sender_id = ? AND receiver_id = ? AND sender_type = 'nutritionist' AND receiver_type = 'user')
                      ORDER BY created_at DESC LIMIT 10");
$stmt->execute([$user_id, $nutritionist_id, $nutritionist_id, $user_id]);
$messages = $stmt->fetchAll();

$page_title = htmlspecialchars($nutritionist['name']) . " - StayFit";
include '../includes/header.php';
?>

<div class="container-fluid py-4">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h1 class="h3 mb-0">
                    <a href="plans.php" class="text-decoration-none text-muted me-2">
                        <i class="fas fa-arrow-left"></i>
                    </a>
                    <?php echo htmlspecialchars($nutritionist['name']); ?>
                </h1>
                <div>
                    <button class="btn btn-outline-primary me-2" data-bs-toggle="modal" data-bs-target="#consultationModal">
                        <i class="fas fa-video me-2"></i>Book Consultation
                    </button>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#messageModal">
                        <i class="fas fa-comments me-2"></i>Send Message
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
    
    <!-- Nutritionist Profile -->
    <div class="row mb-4">
        <div class="col-md-4">
            <div class="card">
                <div class="card-body text-center">
                    <img src="https://picsum.photos/seed/<?php echo $nutritionist['id']; ?>/150/150.jpg" 
                         class="rounded-circle mb-3" width="150" height="150" alt="<?php echo htmlspecialchars($nutritionist['name']); ?>">
                    <h5><?php echo htmlspecialchars($nutritionist['name']); ?></h5>
                    <p class="text-muted"><?php echo htmlspecialchars($nutritionist['specialization']); ?></p>
                    
                    <div class="d-flex justify-content-around mb-3">
                        <div class="text-center">
                            <div class="text-warning">
                                <i class="fas fa-star"></i> <?php echo $nutritionist['rating']; ?>
                            </div>
                            <small class="text-muted">Rating</small>
                        </div>
                        <div class="text-center">
                            <div class="text-primary">
                                <?php echo $nutritionist['experience_years']; ?>
                            </div>
                            <small class="text-muted">Years Exp.</small>
                        </div>
                        <div class="text-center">
                            <div class="text-success">
                                <?php echo $nutritionist['total_consultations']; ?>
                            </div>
                            <small class="text-muted">Consultations</small>
                        </div>
                    </div>
                    
                    <div class="text-start">
                        <h6 class="mb-2">Qualifications</h6>
                        <p class="small text-muted"><?php echo htmlspecialchars($nutritionist['qualifications']); ?></p>
                        
                        <h6 class="mb-2">About</h6>
                        <p class="small text-muted"><?php echo htmlspecialchars($nutritionist['bio']); ?></p>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-8">
            <!-- User Plans -->
            <?php if ($user_plans): ?>
                <div class="card mb-4">
                    <div class="card-header">
                        <h6 class="mb-0">Your Plans with <?php echo htmlspecialchars($nutritionist['name']); ?></h6>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <thead>
                                    <tr>
                                        <th>Plan Type</th>
                                        <th>Duration</th>
                                        <th>Start Date</th>
                                        <th>End Date</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($user_plans as $plan): ?>
                                        <tr>
                                            <td><?php echo ucfirst($plan['plan_type']); ?></td>
                                            <td><?php echo $plan['duration']; ?> months</td>
                                            <td><?php echo date('M d, Y', strtotime($plan['created_at'])); ?></td>
                                            <td><?php echo date('M d, Y', strtotime($plan['created_at'] . ' + ' . $plan['duration'] . ' months')); ?></td>
                                            <td>
                                                <span class="badge bg-<?php echo $plan['status'] === 'active' ? 'success' : 'secondary'; ?>">
                                                    <?php echo ucfirst($plan['status']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <button class="btn btn-sm btn-outline-primary" 
                                                        data-bs-toggle="modal" data-bs-target="#viewPlanModal<?php echo $plan['id']; ?>">
                                                    <i class="fas fa-eye"></i>
                                                </button>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
            
            <!-- Sample Plans -->
            <div class="card">
                <div class="card-header">
                    <ul class="nav nav-tabs card-header-tabs" role="tablist">
                        <li class="nav-item">
                            <a class="nav-link active" data-bs-toggle="tab" href="#dietPlans" role="tab">
                                <i class="fas fa-utensils me-2"></i>Diet Plans
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" data-bs-toggle="tab" href="#workoutPlans" role="tab">
                                <i class="fas fa-dumbbell me-2"></i>Workout Plans
                            </a>
                        </li>
                    </ul>
                </div>
                <div class="card-body">
                    <div class="tab-content">
                        <div class="tab-pane fade show active" id="dietPlans" role="tabpanel">
                            <?php if ($diet_plans): ?>
                                <div class="row g-3">
                                    <?php foreach ($diet_plans as $plan): ?>
                                        <div class="col-md-6">
                                            <div class="card border-success">
                                                <div class="card-header bg-success text-white">
                                                    <h6 class="mb-0"><?php echo htmlspecialchars($plan['name']); ?></h6>
                                                </div>
                                                <div class="card-body">
                                                    <p class="small text-muted"><?php echo htmlspecialchars(substr($plan['description'], 0, 150)); ?>...</p>
                                                    <div class="d-flex justify-content-between align-items-center">
                                                        <small class="text-muted">
                                                            <i class="fas fa-clock me-1"></i>
                                                            <?php echo $plan['duration_weeks']; ?> weeks
                                                        </small>
                                                        <button class="btn btn-sm btn-outline-success">
                                                            <i class="fas fa-info-circle me-1"></i>Details
                                                        </button>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <div class="text-center py-4">
                                    <i class="fas fa-utensils fa-2x text-muted mb-2"></i>
                                    <p class="text-muted">No sample diet plans available</p>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="tab-pane fade" id="workoutPlans" role="tabpanel">
                            <?php if ($workout_plans): ?>
                                <div class="row g-3">
                                    <?php foreach ($workout_plans as $plan): ?>
                                        <div class="col-md-6">
                                            <div class="card border-primary">
                                                <div class="card-header bg-primary text-white">
                                                    <h6 class="mb-0"><?php echo htmlspecialchars($plan['name']); ?></h6>
                                                </div>
                                                <div class="card-body">
                                                    <p class="small text-muted"><?php echo htmlspecialchars(substr($plan['description'], 0, 150)); ?>...</p>
                                                    <div class="d-flex justify-content-between align-items-center">
                                                        <small class="text-muted">
                                                            <i class="fas fa-clock me-1"></i>
                                                            <?php echo $plan['duration_weeks']; ?> weeks
                                                        </small>
                                                        <button class="btn btn-sm btn-outline-primary">
                                                            <i class="fas fa-info-circle me-1"></i>Details
                                                        </button>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <div class="text-center py-4">
                                    <i class="fas fa-dumbbell fa-2x text-muted mb-2"></i>
                                    <p class="text-muted">No sample workout plans available</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Recent Messages -->
    <?php if ($messages): ?>
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h6 class="mb-0">Recent Conversation</h6>
                    </div>
                    <div class="card-body p-0">
                        <div class="chat-container" style="height: 300px; overflow-y: auto;">
                            <?php foreach (array_reverse($messages) as $message): ?>
                                <div class="d-flex <?php echo $message['sender_type'] === 'user' ? 'justify-content-end' : 'justify-content-start'; ?> mb-3">
                                    <div class="max-width-70">
                                        <div class="card <?php echo $message['sender_type'] === 'user' ? 'bg-primary text-white' : 'bg-light'; ?>">
                                            <div class="card-body py-2">
                                                <p class="mb-0 small"><?php echo htmlspecialchars($message['message']); ?></p>
                                            </div>
                                        </div>
                                        <small class="text-muted d-block <?php echo $message['sender_type'] === 'user' ? 'text-end' : ''; ?> mt-1">
                                            <?php echo date('M d, H:i', strtotime($message['created_at'])); ?>
                                        </small>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- Book Consultation Modal -->
<div class="modal fade" id="consultationModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Book Consultation with <?php echo htmlspecialchars($nutritionist['name']); ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Consultation Type</label>
                        <select class="form-select" name="consultation_type" required>
                            <option value="video">Video Call (₹499)</option>
                            <option value="phone">Phone Call (₹299)</option>
                            <option value="chat">Text Chat (₹199)</option>
                        </select>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label">Preferred Date</label>
                            <input type="date" class="form-control" name="preferred_date" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label">Preferred Time</label>
                            <input type="time" class="form-control" name="preferred_time" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Notes (Optional)</label>
                        <textarea class="form-control" name="notes" rows="3" placeholder="Any specific topics you'd like to discuss..."></textarea>
                    </div>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle me-2"></i>
                        The nutritionist will confirm the consultation timing. Payment will be processed after confirmation.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="book_consultation" class="btn btn-primary">
                        <i class="fas fa-calendar-check me-2"></i>Book Consultation
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Send Message Modal -->
<div class="modal fade" id="messageModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Send Message to <?php echo htmlspecialchars($nutritionist['name']); ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Your Message</label>
                        <textarea class="form-control" name="message" rows="4" required 
                                  placeholder="Type your message here..."></textarea>
                    </div>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle me-2"></i>
                        You can only send messages if you have an active plan with this nutritionist.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="send_message" class="btn btn-primary">
                        <i class="fas fa-paper-plane me-2"></i>Send Message
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
