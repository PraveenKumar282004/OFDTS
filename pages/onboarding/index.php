<?php
require_once '../../config/config.php';

// Check if user is logged in
if (!is_logged_in()) {
    redirect('../login.php');
}

// Check if onboarding is already completed
$user_id = get_user_id();
require_once '../../config/database.php';

$stmt = $db->prepare("SELECT onboarding_completed FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

if ($user && $user['onboarding_completed']) {
    redirect('../dashboard.php');
}

// Redirect to appropriate step
$current_step = $_SESSION['onboarding']['step'] ?? 1;

switch($current_step) {
    case 1:
        redirect('step1.php');
        break;
    case 2:
        redirect('step2.php');
        break;
    case 3:
        redirect('step3.php');
        break;
    case 4:
        redirect('step4.php');
        break;
    case 5:
        redirect('step5.php');
        break;
    case 6:
        redirect('step6.php');
        break;
    default:
        redirect('step1.php');
}
?>
