<?php
require_once __DIR__ . '/../includes/functions.php';
require_admin();

global $mysqli;

$search = trim($_GET['q'] ?? '');
$message = '';

// Handle delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_user'])) {
    $uid = (int)($_POST['user_id'] ?? 0);
    if ($uid > 0 && $stmt = $mysqli->prepare('DELETE FROM users WHERE id = ?')) {
        $stmt->bind_param('i', $uid);
        if ($stmt->execute()) {
            set_flash('success', 'User deleted successfully.');
        } else {
            set_flash('error', 'Failed to delete user.');
        }
        $stmt->close();
    } else {
        set_flash('error', 'Invalid user selected.');
    }
    redirect('admin/users.php');
}

// Build query
$sql = 'SELECT id, name, email, age, gender, plan, plan_expiry, created_at FROM users';
$params = [];
$types  = '';

if ($search !== '') {
    $sql .= ' WHERE name LIKE ? OR email LIKE ?';
    $like = '%' . $search . '%';
    $params[] = &$like;
    $params[] = &$like;
    $types    .= 'ss';
}

$sql .= ' ORDER BY created_at DESC';

$users = [];
if ($types === '') {
    if ($result = $mysqli->query($sql)) {
        while ($row = $result->fetch_assoc()) {
            $users[] = $row;
        }
        $result->free();
    }
} else {
    $stmt = $mysqli->prepare($sql);
    if ($stmt) {
        array_unshift($params, $types);
        call_user_func_array([$stmt, 'bind_param'], $params);
        $stmt->execute();
        $res = $stmt->get_result();
        while ($row = $res->fetch_assoc()) {
            $users[] = $row;
        }
        $stmt->close();
    }
}

// Optional user details view
$viewUser = null;
$viewId   = (int)($_GET['id'] ?? 0);
if ($viewId > 0 && $stmt = $mysqli->prepare('SELECT * FROM users WHERE id = ?')) {
    $stmt->bind_param('i', $viewId);
    $stmt->execute();
    $viewUser = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

$page_title = 'Manage Users – Admin';
include __DIR__ . '/../includes/header.php';
?>

<div class="container">
    <div class="row mb-4">
        <div class="col-12 d-flex justify-content-between align-items-center">
            <h2 class="mb-0">Users</h2>
            <a href="<?php echo BASE_URL; ?>admin/index.php" class="btn btn-outline-secondary btn-sm">Dashboard</a>
        </div>
    </div>

    <form class="row g-2 mb-3" method="get">
        <div class="col-md-4">
            <input type="text" name="q" class="form-control" placeholder="Search by name or email" value="<?php echo e($search); ?>">
        </div>
        <div class="col-md-2 d-grid">
            <button type="submit" class="btn btn-primary">Search</button>
        </div>
        <div class="col-md-2 d-grid">
            <a href="<?php echo BASE_URL; ?>admin/users.php" class="btn btn-outline-secondary">Clear</a>
        </div>
    </form>

    <?php if ($viewUser): ?>
        <div class="card shadow-sm border-0 mb-4">
            <div class="card-body">
                <h5 class="mb-2">User Details</h5>
                <p class="mb-1"><strong>Name:</strong> <?php echo e($viewUser['name']); ?></p>
                <p class="mb-1"><strong>Email:</strong> <?php echo e($viewUser['email']); ?></p>
                <p class="mb-1"><strong>Age:</strong> <?php echo (int)$viewUser['age']; ?></p>
                <p class="mb-1"><strong>Gender:</strong> <?php echo e($viewUser['gender']); ?></p>
                <p class="mb-1"><strong>Plan:</strong> <?php echo $viewUser['plan'] ? (int)$viewUser['plan'] : 'None'; ?></p>
                <p class="mb-0"><strong>Joined:</strong> <?php echo e($viewUser['created_at']); ?></p>
            </div>
        </div>
    <?php endif; ?>

    <div class="card shadow-sm border-0">
        <div class="card-body p-0">
            <?php if ($users): ?>
                <div class="table-responsive">
                    <table class="table mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Age</th>
                                <th>Gender</th>
                                <th>Plan</th>
                                <th>Joined</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $u): ?>
                                <tr>
                                    <td><?php echo (int)$u['id']; ?></td>
                                    <td><?php echo e($u['name']); ?></td>
                                    <td><?php echo e($u['email']); ?></td>
                                    <td><?php echo (int)$u['age']; ?></td>
                                    <td><?php echo e($u['gender']); ?></td>
                                    <td><?php echo $u['plan'] ? (int)$u['plan'] : '-'; ?></td>
                                    <td><?php echo e($u['created_at']); ?></td>
                                    <td>
                                        <a href="<?php echo BASE_URL; ?>admin/users.php?id=<?php echo (int)$u['id']; ?>" class="btn btn-sm btn-outline-primary">View</a>
                                        <form method="post" class="d-inline" onsubmit="return confirm('Delete this user?');">
                                            <input type="hidden" name="user_id" value="<?php echo (int)$u['id']; ?>">
                                            <button type="submit" name="delete_user" class="btn btn-sm btn-outline-danger">Delete</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p class="text-muted m-3 mb-3">No users found.</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
