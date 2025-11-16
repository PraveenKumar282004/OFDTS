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

// Handle post creation
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['create_post'])) {
        $title = sanitize_input($_POST['title']);
        $content = sanitize_input($_POST['content']);
        $category = sanitize_input($_POST['category']);
        
        try {
            $stmt = $db->prepare("INSERT INTO community_posts (user_id, title, content, category, created_at) 
                                  VALUES (?, ?, ?, ?, NOW())");
            $stmt->execute([$user_id, $title, $content, $category]);
            
            $success = 'Post created successfully!';
            
        } catch(PDOException $e) {
            $error = 'Failed to create post. Please try again.';
        }
    }
    
    if (isset($_POST['add_comment'])) {
        $post_id = (int)$_POST['post_id'];
        $comment = sanitize_input($_POST['comment']);
        
        try {
            $stmt = $db->prepare("INSERT INTO community_comments (post_id, user_id, comment, created_at) 
                                  VALUES (?, ?, ?, NOW())");
            $stmt->execute([$post_id, $user_id, $comment]);
            
            $success = 'Comment added successfully!';
            
        } catch(PDOException $e) {
            $error = 'Failed to add comment. Please try again.';
        }
    }
    
    if (isset($_POST['like_post'])) {
        $post_id = (int)$_POST['post_id'];
        
        try {
            // Check if already liked
            $stmt = $db->prepare("SELECT COUNT(*) as count FROM post_likes WHERE post_id = ? AND user_id = ?");
            $stmt->execute([$post_id, $user_id]);
            $already_liked = $stmt->fetch()['count'] > 0;
            
            if ($already_liked) {
                // Unlike
                $stmt = $db->prepare("DELETE FROM post_likes WHERE post_id = ? AND user_id = ?");
                $stmt->execute([$post_id, $user_id]);
            } else {
                // Like
                $stmt = $db->prepare("INSERT INTO post_likes (post_id, user_id, created_at) VALUES (?, ?, NOW())");
                $stmt->execute([$post_id, $user_id]);
            }
            
        } catch(PDOException $e) {
            $error = 'Failed to update like status. Please try again.';
        }
    }
}

// Get posts with filters
$category_filter = $_GET['category'] ?? '';
$search = $_GET['search'] ?? '';

$query = "SELECT p.*, u.name as author_name, u.profile_image,
          COUNT(DISTINCT pl.id) as likes_count,
          COUNT(DISTINCT pc.id) as comments_count,
          CASE WHEN pl2.user_id IS NOT NULL THEN 1 ELSE 0 END as user_liked
          FROM community_posts p 
          LEFT JOIN users u ON p.user_id = u.id 
          LEFT JOIN post_likes pl ON p.id = pl.post_id
          LEFT JOIN post_likes pl2 ON p.id = pl2.post_id AND pl2.user_id = ?
          LEFT JOIN community_comments pc ON p.id = pc.post_id";
$params = [$user_id];
$where_clauses = [];

if ($category_filter) {
    $where_clauses[] = "p.category = ?";
    $params[] = $category_filter;
}

if ($search) {
    $where_clauses[] = "(p.title LIKE ? OR p.content LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if (!empty($where_clauses)) {
    $query .= " WHERE " . implode(" AND ", $where_clauses);
}

$query .= " GROUP BY p.id ORDER BY p.created_at DESC";

$stmt = $db->prepare($query);
$stmt->execute($params);
$posts = $stmt->fetchAll();

// Get categories
$stmt = $db->prepare("SELECT DISTINCT category FROM community_posts ORDER BY category");
$stmt->execute();
$categories = $stmt->fetchAll(PDO::FETCH_COLUMN);

// Get trending topics
$stmt = $db->prepare("SELECT category, COUNT(*) as post_count FROM community_posts 
                      WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
                      GROUP BY category ORDER BY post_count DESC LIMIT 5");
$stmt->execute();
$trending_topics = $stmt->fetchAll();

// Get user's posts
$stmt = $db->prepare("SELECT COUNT(*) as count FROM community_posts WHERE user_id = ?");
$stmt->execute([$user_id]);
$user_posts_count = $stmt->fetch()['count'];

$page_title = "Community - StayFit";
include '../includes/header.php';
?>

<div class="container-fluid py-4">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h1 class="h3 mb-0">Community</h1>
                <div>
                    <a href="dashboard.php" class="btn btn-outline-secondary me-2">
                        <i class="fas fa-arrow-left me-2"></i>Back to Dashboard
                    </a>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createPostModal">
                        <i class="fas fa-plus me-2"></i>Create Post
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
    
    <div class="row">
        <!-- Sidebar -->
        <div class="col-lg-3 mb-4">
            <!-- User Stats -->
            <div class="card mb-3">
                <div class="card-body text-center">
                    <img src="https://picsum.photos/seed/user<?php echo $user_id; ?>/80/80" class="rounded-circle mb-2" alt="Profile">
                    <h6 class="mb-1">Your Activity</h6>
                    <div class="row text-center">
                        <div class="col-4">
                            <strong><?php echo $user_posts_count; ?></strong>
                            <div class="small text-muted">Posts</div>
                        </div>
                        <div class="col-4">
                            <strong>0</strong>
                            <div class="small text-muted">Likes</div>
                        </div>
                        <div class="col-4">
                            <strong>0</strong>
                            <div class="small text-muted">Comments</div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Trending Topics -->
            <div class="card mb-3">
                <div class="card-header">
                    <h6 class="mb-0">Trending Topics</h6>
                </div>
                <div class="card-body">
                    <?php if ($trending_topics): ?>
                        <?php foreach ($trending_topics as $topic): ?>
                            <a href="?category=<?php echo urlencode($topic['category']); ?>" class="d-block text-decoration-none mb-2">
                                <span class="badge bg-primary me-2"><?php echo $topic['post_count']; ?></span>
                                <?php echo ucfirst($topic['category']); ?>
                            </a>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p class="text-muted small">No trending topics yet</p>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Categories -->
            <div class="card">
                <div class="card-header">
                    <h6 class="mb-0">Categories</h6>
                </div>
                <div class="card-body">
                    <a href="community.php" class="d-block text-decoration-none mb-2 <?php echo !$category_filter ? 'fw-bold' : ''; ?>">
                        All Posts
                    </a>
                    <?php if ($categories): ?>
                        <?php foreach ($categories as $category): ?>
                            <a href="?category=<?php echo urlencode($category); ?>" class="d-block text-decoration-none mb-2 <?php echo $category_filter === $category ? 'fw-bold' : ''; ?>">
                                <?php echo ucfirst($category); ?>
                            </a>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- Main Content -->
        <div class="col-lg-9">
            <!-- Search and Filters -->
            <div class="card mb-4">
                <div class="card-body">
                    <form method="GET" class="row g-3">
                        <div class="col-md-8">
                            <input type="text" class="form-control" name="search" placeholder="Search posts..." value="<?php echo htmlspecialchars($search); ?>">
                        </div>
                        <div class="col-md-4">
                            <select class="form-select" name="category">
                                <option value="">All Categories</option>
                                <?php if ($categories): ?>
                                    <?php foreach ($categories as $category): ?>
                                        <option value="<?php echo $category; ?>" <?php echo $category_filter === $category ? 'selected' : ''; ?>>
                                            <?php echo ucfirst($category); ?>
                                        </option>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </select>
                        </div>
                        <div class="col-12">
                            <button type="submit" class="btn btn-primary me-2">
                                <i class="fas fa-search me-2"></i>Search
                            </button>
                            <a href="community.php" class="btn btn-outline-secondary">
                                <i class="fas fa-times me-2"></i>Clear
                            </a>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- Posts -->
            <?php if ($posts): ?>
                <?php foreach ($posts as $post): ?>
                    <div class="card mb-3">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start mb-3">
                                <div class="d-flex align-items-center">
                                    <img src="https://picsum.photos/seed/user<?php echo $post['user_id']; ?>/40/40" class="rounded-circle me-2" alt="Author">
                                    <div>
                                        <h6 class="mb-0"><?php echo htmlspecialchars($post['author_name']); ?></h6>
                                        <small class="text-muted"><?php echo date('M d, Y H:i', strtotime($post['created_at'])); ?></small>
                                    </div>
                                </div>
                                <span class="badge bg-info"><?php echo ucfirst($post['category']); ?></span>
                            </div>
                            
                            <h5 class="card-title"><?php echo htmlspecialchars($post['title']); ?></h5>
                            <p class="card-text"><?php echo nl2br(htmlspecialchars($post['content'])); ?></p>
                            
                            <div class="d-flex justify-content-between align-items-center">
                                <div class="btn-group btn-group-sm">
                                    <form method="POST" class="d-inline">
                                        <input type="hidden" name="post_id" value="<?php echo $post['id']; ?>">
                                        <button type="submit" name="like_post" class="btn btn-outline-<?php echo $post['user_liked'] ? 'primary' : 'secondary'; ?>">
                                            <i class="fas fa-heart me-1"></i>
                                            <?php echo $post['likes_count']; ?>
                                        </button>
                                    </form>
                                    <button class="btn btn-outline-secondary" onclick="toggleComments(<?php echo $post['id']; ?>)">
                                        <i class="fas fa-comment me-1"></i>
                                        <?php echo $post['comments_count']; ?>
                                    </button>
                                    <button class="btn btn-outline-secondary">
                                        <i class="fas fa-share"></i>
                                    </button>
                                </div>
                                <?php if ($post['user_id'] == $user_id): ?>
                                    <div class="btn-group btn-group-sm">
                                        <button class="btn btn-outline-warning btn-sm">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button class="btn btn-outline-danger btn-sm">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                <?php endif; ?>
                            </div>
                            
                            <!-- Comments Section -->
                            <div id="comments-<?php echo $post['id']; ?>" class="mt-3" style="display: none;">
                                <hr>
                                <div class="mb-3">
                                    <form method="POST">
                                        <input type="hidden" name="post_id" value="<?php echo $post['id']; ?>">
                                        <div class="input-group">
                                            <input type="text" class="form-control" name="comment" placeholder="Add a comment..." required>
                                            <button type="submit" name="add_comment" class="btn btn-primary">
                                                <i class="fas fa-paper-plane"></i>
                                            </button>
                                        </div>
                                    </form>
                                </div>
                                
                                <div class="comments-list">
                                    <?php
                                    $stmt = $db->prepare("SELECT c.*, u.name as author_name, u.profile_image 
                                                      FROM community_comments c 
                                                      LEFT JOIN users u ON c.user_id = u.id 
                                                      WHERE c.post_id = ? ORDER BY c.created_at ASC");
                                    $stmt->execute([$post['id']]);
                                    $comments = $stmt->fetchAll();
                                    
                                    if ($comments): ?>
                                        <?php foreach ($comments as $comment): ?>
                                            <div class="d-flex align-items-start mb-2">
                                                <img src="https://picsum.photos/seed/user<?php echo $comment['user_id']; ?>/32/32" class="rounded-circle me-2" alt="Commenter">
                                                <div class="flex-grow-1">
                                                    <div class="bg-light rounded p-2">
                                                        <strong class="small"><?php echo htmlspecialchars($comment['author_name']); ?></strong>
                                                        <p class="mb-0 small"><?php echo htmlspecialchars($comment['comment']); ?></p>
                                                    </div>
                                                    <small class="text-muted"><?php echo date('M d, H:i', strtotime($comment['created_at'])); ?></small>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <p class="text-muted small">No comments yet. Be the first to comment!</p>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="text-center py-5">
                    <i class="fas fa-comments fa-3x text-muted mb-3"></i>
                    <h5 class="text-muted">No posts found</h5>
                    <p class="text-muted">Be the first to share your fitness journey with the community!</p>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createPostModal">
                        <i class="fas fa-plus me-2"></i>Create First Post
                    </button>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Create Post Modal -->
<div class="modal fade" id="createPostModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Create New Post</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Title</label>
                        <input type="text" class="form-control" name="title" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Category</label>
                        <select class="form-select" name="category" required>
                            <option value="">Select Category</option>
                            <option value="weight_loss">Weight Loss</option>
                            <option value="muscle_building">Muscle Building</option>
                            <option value="nutrition">Nutrition</option>
                            <option value="workout">Workout</option>
                            <option value="motivation">Motivation</option>
                            <option value="success_story">Success Story</option>
                            <option value="question">Question</option>
                            <option value="tips">Tips & Tricks</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Content</label>
                        <textarea class="form-control" name="content" rows="6" required></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="create_post" class="btn btn-primary">
                        <i class="fas fa-paper-plane me-2"></i>Post
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function toggleComments(postId) {
    const commentsSection = document.getElementById('comments-' + postId);
    commentsSection.style.display = commentsSection.style.display === 'none' ? 'block' : 'none';
}
</script>

<?php include '../includes/footer.php'; ?>
