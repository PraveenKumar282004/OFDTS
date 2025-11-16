<?php
require_once __DIR__ . '/includes/functions.php';

if (is_logged_in()) {
    redirect('user/dashboard.php');
}

$name = $email = $age = $gender = '';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name   = trim($_POST['name'] ?? '');
    $email  = trim($_POST['email'] ?? '');
    $pass   = $_POST['password'] ?? '';
    $cpass  = $_POST['confirm_password'] ?? '';
    $age    = trim($_POST['age'] ?? '');
    $gender = trim($_POST['gender'] ?? '');

    if ($name === '' || $email === '' || $pass === '' || $cpass === '' || $age === '' || $gender === '') {
        $errors[] = 'All fields are required.';
    }

    if (!is_valid_email($email)) {
        $errors[] = 'Please enter a valid email address.';
    }

    if (strlen($pass) < 8) {
        $errors[] = 'Password must be at least 8 characters long.';
    }

    if ($pass !== $cpass) {
        $errors[] = 'Passwords do not match.';
    }

    if (!ctype_digit($age) || (int)$age < 13 || (int)$age > 100) {
        $errors[] = 'Please enter a valid age between 13 and 100.';
    }

    global $mysqli;

    if (!$errors) {
        if ($stmt = $mysqli->prepare('SELECT id FROM users WHERE email = ? LIMIT 1')) {
            $stmt->bind_param('s', $email);
            $stmt->execute();
            $stmt->store_result();
            if ($stmt->num_rows > 0) {
                $errors[] = 'An account with this email already exists.';
            }
            $stmt->close();
        }
    }

    if (!$errors) {
        $hash = password_hash($pass, PASSWORD_DEFAULT);
        if ($stmt = $mysqli->prepare('INSERT INTO users (name, email, password, age, gender, created_at) VALUES (?,?,?,?,?,NOW())')) {
            $ageInt = (int)$age;
            $stmt->bind_param('sssis', $name, $email, $hash, $ageInt, $gender);
            if ($stmt->execute()) {
                $user_id = $stmt->insert_id ?: $mysqli->insert_id;
                $_SESSION['user_id'] = $user_id;
                set_flash('success', 'Account created successfully!');
                $stmt->close();
                redirect('user/dashboard.php');
            } else {
                $errors[] = 'Failed to create account. Please try again.';
            }
            $stmt->close();
        } else {
            $errors[] = 'Unexpected error. Please try again later.';
        }
    }
}

$page_title = 'Sign Up – StayFit';
include __DIR__ . '/includes/header.php';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-6">
            <div class="card shadow-sm border-0">
                <div class="card-body p-4">
                    <h3 class="mb-3 text-center text-success fw-bold">Create your StayFit account</h3>
                    <p class="text-muted text-center mb-4">Start tracking your fitness in less than a minute.</p>

                    <?php if ($errors): ?>
                        <div class="alert alert-danger">
                            <ul class="mb-0">
                                <?php foreach ($errors as $err): ?>
                                    <li><?php echo e($err); ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <form method="post" novalidate>
                        <div class="mb-3">
                            <label class="form-label">Full Name</label>
                            <input type="text" name="name" class="form-control" value="<?php echo e($name); ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" class="form-control" value="<?php echo e($email); ?>" required>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Password</label>
                                <input type="password" name="password" class="form-control" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Confirm Password</label>
                                <input type="password" name="confirm_password" class="form-control" required>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Age</label>
                                <input type="number" name="age" min="13" max="100" class="form-control" value="<?php echo e($age); ?>" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Gender</label>
                                <select name="gender" class="form-select" required>
                                    <option value="">Select</option>
                                    <option value="male"   <?php echo $gender==='male'?'selected':''; ?>>Male</option>
                                    <option value="female" <?php echo $gender==='female'?'selected':''; ?>>Female</option>
                                    <option value="other"  <?php echo $gender==='other'?'selected':''; ?>>Other</option>
                                </select>
                            </div>
                        </div>
                        <div class="d-grid mb-3">
                            <button type="submit" class="btn btn-success btn-lg">Sign Up</button>
                        </div>
                        <p class="text-center mb-0">Already have an account? <a href="<?php echo BASE_URL; ?>login.php">Login</a></p>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
