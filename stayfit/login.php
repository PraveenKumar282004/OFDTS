<?php
require_once __DIR__ . '/includes/functions.php';

if (is_logged_in()) {
    redirect('user/dashboard.php');
}

$email = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $pass  = $_POST['password'] ?? '';

    if ($email === '' || $pass === '') {
        $error = 'Please enter email and password.';
    } elseif (!is_valid_email($email)) {
        $error = 'Please enter a valid email address.';
    } else {
        global $mysqli;
        if ($stmt = $mysqli->prepare('SELECT id, password, name FROM users WHERE email = ? LIMIT 1')) {
            $stmt->bind_param('s', $email);
            $stmt->execute();
            $result = $stmt->get_result();
            if ($row = $result->fetch_assoc()) {
                if (password_verify($pass, $row['password'])) {
                    $_SESSION['user_id'] = (int)$row['id'];
                    set_flash('success', 'Welcome back, '.$row['name'].'!');
                    $stmt->close();
                    redirect('user/dashboard.php');
                } else {
                    $error = 'Invalid email or password.';
                }
            } else {
                $error = 'Invalid email or password.';
            }
            $stmt->close();
        } else {
            $error = 'Unexpected error. Please try again.';
        }
    }
}

$page_title = 'Login – StayFit';
include __DIR__ . '/includes/header.php';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-5">
            <div class="card shadow-sm border-0">
                <div class="card-body p-4">
                    <h3 class="mb-3 text-center text-success fw-bold">Login to StayFit</h3>
                    <p class="text-muted text-center mb-4">Continue tracking your fitness journey.</p>

                    <?php if ($error): ?>
                        <div class="alert alert-danger"><?php echo e($error); ?></div>
                    <?php endif; ?>

                    <form method="post" novalidate>
                        <div class="mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" class="form-control" value="<?php echo e($email); ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Password</label>
                            <input type="password" name="password" class="form-control" required>
                        </div>
                        <div class="d-grid mb-3">
                            <button type="submit" class="btn btn-success btn-lg">Login</button>
                        </div>
                        <p class="text-center mb-0">New here? <a href="<?php echo BASE_URL; ?>signup.php">Create an account</a></p>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
