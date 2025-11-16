<?php
require_once __DIR__ . '/functions.php';

$page_title = $page_title ?? 'StayFit – Online Fitness & Diet Tracking';
$flashes    = get_flashes();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo e($page_title); ?></title>

    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Material Design Bootstrap (MDB UI Kit) -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/mdb-ui-kit/6.4.2/mdb.min.css" rel="stylesheet" />

    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet" />

    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>

    <!-- Custom CSS -->
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/style.css">
</head>
<body class="bg-light">
<nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm sticky-top">
    <div class="container">
        <a class="navbar-brand fw-bold text-success" href="<?php echo BASE_URL; ?>">
            <i class="fas fa-dumbbell me-2"></i>StayFit
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavbar">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="mainNavbar">
            <ul class="navbar-nav ms-auto mb-2 mb-lg-0">
                <?php if (is_logged_in()): ?>
                    <li class="nav-item"><a class="nav-link" href="<?php echo BASE_URL; ?>user/dashboard.php">Dashboard</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?php echo BASE_URL; ?>user/food.php">Food</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?php echo BASE_URL; ?>user/workout.php">Workout</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?php echo BASE_URL; ?>user/progress.php">Progress</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?php echo BASE_URL; ?>user/plans.php">Plans</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?php echo BASE_URL; ?>logout.php">Logout</a></li>
                <?php else: ?>
                    <li class="nav-item"><a class="nav-link" href="<?php echo BASE_URL; ?>#features">Features</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?php echo BASE_URL; ?>#pricing">Pricing</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?php echo BASE_URL; ?>login.php">Login</a></li>
                    <li class="nav-item">
                        <a class="btn btn-success ms-lg-2" href="<?php echo BASE_URL; ?>signup.php">Start Free Trial</a>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>

<?php if (!empty($flashes)): ?>
    <div class="container mt-3">
        <?php foreach ($flashes as $type => $messages): ?>
            <?php foreach ($messages as $msg): ?>
                <?php
                $bootstrapType = $type === 'error' ? 'danger' : $type;
                ?>
                <div class="alert alert-<?php echo e($bootstrapType); ?> alert-dismissible fade show" role="alert">
                    <?php echo e($msg); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endforeach; ?>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<main class="py-4">
