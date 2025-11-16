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

// Handle support ticket creation
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['create_ticket'])) {
        $subject = sanitize_input($_POST['subject']);
        $category = sanitize_input($_POST['category']);
        $priority = sanitize_input($_POST['priority']);
        $message = sanitize_input($_POST['message']);
        
        try {
            $stmt = $db->prepare("INSERT INTO support_tickets (user_id, subject, category, priority, message, status, created_at) 
                                  VALUES (?, ?, ?, ?, ?, 'open', NOW())");
            $stmt->execute([$user_id, $subject, $category, $priority, $message]);
            
            $success = 'Support ticket created successfully! We will respond within 24 hours.';
            
        } catch(PDOException $e) {
            $error = 'Failed to create support ticket. Please try again.';
        }
    }
    
    if (isset($_POST['add_reply'])) {
        $ticket_id = (int)$_POST['ticket_id'];
        $reply = sanitize_input($_POST['reply']);
        
        try {
            $stmt = $db->prepare("INSERT INTO ticket_replies (ticket_id, user_id, reply, is_admin, created_at) 
                                  VALUES (?, ?, ?, 0, NOW())");
            $stmt->execute([$ticket_id, $user_id, $reply]);
            
            // Update ticket status to pending
            $stmt = $db->prepare("UPDATE support_tickets SET status = 'pending', updated_at = NOW() WHERE id = ?");
            $stmt->execute([$ticket_id]);
            
            $success = 'Reply added successfully!';
            
        } catch(PDOException $e) {
            $error = 'Failed to add reply. Please try again.';
        }
    }
    
    if (isset($_POST['close_ticket'])) {
        $ticket_id = (int)$_POST['ticket_id'];
        
        try {
            $stmt = $db->prepare("UPDATE support_tickets SET status = 'closed', updated_at = NOW() WHERE id = ? AND user_id = ?");
            $stmt->execute([$ticket_id, $user_id]);
            
            $success = 'Ticket closed successfully!';
            
        } catch(PDOException $e) {
            $error = 'Failed to close ticket. Please try again.';
        }
    }
}

// Get user's tickets
$stmt = $db->prepare("SELECT st.*, 
                     (SELECT COUNT(*) FROM ticket_replies tr WHERE tr.ticket_id = st.id) as reply_count
                     FROM support_tickets st 
                     WHERE st.user_id = ? 
                     ORDER BY st.created_at DESC");
$stmt->execute([$user_id]);
$tickets = $stmt->fetchAll();

// Get ticket details if viewing a specific ticket
$ticket_details = null;
$ticket_replies = null;

if (isset($_GET['ticket_id'])) {
    $ticket_id = (int)$_GET['ticket_id'];
    
    $stmt = $db->prepare("SELECT * FROM support_tickets WHERE id = ? AND user_id = ?");
    $stmt->execute([$ticket_id, $user_id]);
    $ticket_details = $stmt->fetch();
    
    if ($ticket_details) {
        $stmt = $db->prepare("SELECT tr.*, u.name as author_name, u.profile_image 
                              FROM ticket_replies tr 
                              LEFT JOIN users u ON tr.user_id = u.id 
                              WHERE tr.ticket_id = ? 
                              ORDER BY tr.created_at ASC");
        $stmt->execute([$ticket_id]);
        $ticket_replies = $stmt->fetchAll();
    }
}

// Get statistics
$stmt = $db->prepare("SELECT COUNT(*) as total FROM support_tickets WHERE user_id = ?");
$stmt->execute([$user_id]);
$total_tickets = $stmt->fetch()['total'];

$stmt = $db->prepare("SELECT COUNT(*) as open FROM support_tickets WHERE user_id = ? AND status IN ('open', 'pending')");
$stmt->execute([$user_id]);
$open_tickets = $stmt->fetch()['open'];

$stmt = $db->prepare("SELECT COUNT(*) as closed FROM support_tickets WHERE user_id = ? AND status = 'closed'");
$stmt->execute([$user_id]);
$closed_tickets = $stmt->fetch()['closed'];

$page_title = "Support - StayFit";
include '../includes/header.php';
?>

<div class="container-fluid py-4">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h1 class="h3 mb-0">Support Center</h1>
                <div>
                    <a href="dashboard.php" class="btn btn-outline-secondary me-2">
                        <i class="fas fa-arrow-left me-2"></i>Back to Dashboard
                    </a>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createTicketModal">
                        <i class="fas fa-plus me-2"></i>New Ticket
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
    
    <!-- Statistics -->
    <div class="row mb-4">
        <div class="col-md-4">
            <div class="card bg-primary text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h4 class="mb-0"><?php echo $total_tickets; ?></h4>
                            <small>Total Tickets</small>
                        </div>
                        <i class="fas fa-ticket-alt fa-2x opacity-75"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card bg-warning text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h4 class="mb-0"><?php echo $open_tickets; ?></h4>
                            <small>Open Tickets</small>
                        </div>
                        <i class="fas fa-clock fa-2x opacity-75"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card bg-success text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h4 class="mb-0"><?php echo $closed_tickets; ?></h4>
                            <small>Closed Tickets</small>
                        </div>
                        <i class="fas fa-check-circle fa-2x opacity-75"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- FAQ Section -->
    <div class="card mb-4">
        <div class="card-header">
            <h6 class="mb-0">Frequently Asked Questions</h6>
        </div>
        <div class="card-body">
            <div class="accordion" id="faqAccordion">
                <div class="accordion-item">
                    <h2 class="accordion-header">
                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq1">
                            How do I cancel my subscription?
                        </button>
                    </h2>
                    <div id="faq1" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                        <div class="accordion-body">
                            You can cancel your subscription from the Subscription page in your dashboard. Go to Settings > Subscription and click on "Cancel Subscription". Your access will continue until the end of your billing period.
                        </div>
                    </div>
                </div>
                <div class="accordion-item">
                    <h2 class="accordion-header">
                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq2">
                            How do I change my nutritionist?
                        </button>
                    </h2>
                    <div id="faq2" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                        <div class="accordion-body">
                            You can change your nutritionist by visiting the Plans page and selecting a new nutritionist. Your current plan will be cancelled and a new plan will be created with the selected nutritionist.
                        </div>
                    </div>
                </div>
                <div class="accordion-item">
                    <h2 class="accordion-header">
                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq3">
                            How accurate is the calorie calculation?
                        </button>
                    </h2>
                    <div id="faq3" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                        <div class="accordion-body">
                            Our calorie calculations are based on scientific formulas and are generally accurate for most people. However, individual metabolism can vary. We recommend consulting with a nutritionist for personalized advice.
                        </div>
                    </div>
                </div>
                <div class="accordion-item">
                    <h2 class="accordion-header">
                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq4">
                            Can I export my data?
                        </button>
                    </h2>
                    <div id="faq4" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                        <div class="accordion-body">
                            Yes, you can export your fitness data from the Profile page. Click on "Export Data" to download a CSV file with all your logged information.
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <?php if ($ticket_details): ?>
        <!-- Ticket Details -->
        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h6 class="mb-0">Ticket #<?php echo $ticket_details['id']; ?> - <?php echo htmlspecialchars($ticket_details['subject']); ?></h6>
                <div>
                    <span class="badge bg-<?php 
                        echo match($ticket_details['status']) {
                            'open' => 'primary',
                            'pending' => 'warning',
                            'closed' => 'success',
                            default => 'secondary'
                        }; 
                    ?>">
                        <?php echo ucfirst($ticket_details['status']); ?>
                    </span>
                    <span class="badge bg-info ms-2"><?php echo ucfirst($ticket_details['priority']); ?></span>
                </div>
            </div>
            <div class="card-body">
                <div class="mb-3">
                    <small class="text-muted">Category: <?php echo ucfirst($ticket_details['category']); ?> | Created: <?php echo date('M d, Y H:i', strtotime($ticket_details['created_at'])); ?></small>
                </div>
                
                <div class="mb-4">
                    <div class="bg-light rounded p-3">
                        <h6 class="mb-2">Your Message:</h6>
                        <p class="mb-0"><?php echo nl2br(htmlspecialchars($ticket_details['message'])); ?></p>
                    </div>
                </div>
                
                <!-- Replies -->
                <?php if ($ticket_replies): ?>
                    <div class="mb-4">
                        <h6>Conversation:</h6>
                        <?php foreach ($ticket_replies as $reply): ?>
                            <div class="d-flex align-items-start mb-3 <?php echo $reply['is_admin'] ? 'justify-content-end' : ''; ?>">
                                <?php if (!$reply['is_admin']): ?>
                                    <img src="https://picsum.photos/seed/user<?php echo $reply['user_id']; ?>/40/40" class="rounded-circle me-2" alt="You">
                                <?php endif; ?>
                                <div class="bg-<?php echo $reply['is_admin'] ? 'info' : 'light'; ?> text-<?php echo $reply['is_admin'] ? 'white' : 'dark'; ?> rounded p-3" style="max-width: 70%;">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <strong><?php echo $reply['is_admin'] ? 'Support Team' : 'You'; ?></strong>
                                        <small><?php echo date('M d, H:i', strtotime($reply['created_at'])); ?></small>
                                    </div>
                                    <p class="mb-0"><?php echo nl2br(htmlspecialchars($reply['reply'])); ?></p>
                                </div>
                                <?php if ($reply['is_admin']): ?>
                                    <img src="https://picsum.photos/seed/support/40/40" class="rounded-circle ms-2" alt="Support">
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                
                <!-- Reply Form -->
                <?php if ($ticket_details['status'] !== 'closed'): ?>
                    <form method="POST">
                        <input type="hidden" name="ticket_id" value="<?php echo $ticket_details['id']; ?>">
                        <div class="input-group">
                            <textarea class="form-control" name="reply" rows="3" placeholder="Type your reply..." required></textarea>
                            <div class="d-flex flex-column">
                                <button type="submit" name="add_reply" class="btn btn-primary mb-2">
                                    <i class="fas fa-paper-plane"></i>
                                </button>
                                <button type="submit" name="close_ticket" class="btn btn-outline-danger" 
                                        onclick="return confirm('Are you sure you want to close this ticket?')">
                                    <i class="fas fa-times"></i>
                                </button>
                            </div>
                        </div>
                    </form>
                <?php else: ?>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle me-2"></i>This ticket has been closed. If you need further assistance, please create a new ticket.
                    </div>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
    
    <!-- Tickets List -->
    <div class="card">
        <div class="card-header">
            <h6 class="mb-0">Your Tickets</h6>
        </div>
        <div class="card-body p-0">
            <?php if ($tickets): ?>
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Ticket ID</th>
                                <th>Subject</th>
                                <th>Category</th>
                                <th>Priority</th>
                                <th>Status</th>
                                <th>Replies</th>
                                <th>Created</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($tickets as $ticket): ?>
                                <tr>
                                    <td><code>#<?php echo $ticket['id']; ?></code></td>
                                    <td><?php echo htmlspecialchars($ticket['subject']); ?></td>
                                    <td>
                                        <span class="badge bg-info"><?php echo ucfirst($ticket['category']); ?></span>
                                    </td>
                                    <td>
                                        <span class="badge bg-<?php 
                                            echo match($ticket['priority']) {
                                                'high' => 'danger',
                                                'medium' => 'warning',
                                                'low' => 'success',
                                                default => 'secondary'
                                            }; 
                                        ?>">
                                            <?php echo ucfirst($ticket['priority']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge bg-<?php 
                                            echo match($ticket['status']) {
                                                'open' => 'primary',
                                                'pending' => 'warning',
                                                'closed' => 'success',
                                                default => 'secondary'
                                            }; 
                                        ?>">
                                            <?php echo ucfirst($ticket['status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($ticket['reply_count'] > 0): ?>
                                            <span class="badge bg-secondary"><?php echo $ticket['reply_count']; ?></span>
                                        <?php else: ?>
                                            <span class="text-muted">0</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo date('M d, Y', strtotime($ticket['created_at'])); ?></td>
                                    <td>
                                        <a href="?ticket_id=<?php echo $ticket['id']; ?>" class="btn btn-sm btn-outline-primary">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="text-center py-5">
                    <i class="fas fa-ticket-alt fa-3x text-muted mb-3"></i>
                    <h5 class="text-muted">No support tickets</h5>
                    <p class="text-muted">Create a ticket if you need any assistance</p>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createTicketModal">
                        <i class="fas fa-plus me-2"></i>Create First Ticket
                    </button>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Create Ticket Modal -->
<div class="modal fade" id="createTicketModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Create Support Ticket</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Subject</label>
                        <input type="text" class="form-control" name="subject" placeholder="Brief description of your issue" required>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Category</label>
                            <select class="form-select" name="category" required>
                                <option value="">Select Category</option>
                                <option value="account">Account Issues</option>
                                <option value="subscription">Subscription/Billing</option>
                                <option value="technical">Technical Issues</option>
                                <option value="nutritionist">Nutritionist Related</option>
                                <option value="feature">Feature Request</option>
                                <option value="other">Other</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Priority</label>
                            <select class="form-select" name="priority" required>
                                <option value="low">Low</option>
                                <option value="medium" selected>Medium</option>
                                <option value="high">High</option>
                            </select>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Message</label>
                        <textarea class="form-control" name="message" rows="6" placeholder="Please describe your issue in detail..." required></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="create_ticket" class="btn btn-primary">
                        <i class="fas fa-paper-plane me-2"></i>Create Ticket
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
