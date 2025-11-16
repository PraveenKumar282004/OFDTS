<?php
// Helper Functions

function sanitize($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

function validate_email($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

function generate_token($length = 32) {
    return bin2hex(random_bytes($length));
}

function hash_password($password) {
    return password_hash($password, PASSWORD_DEFAULT);
}

function verify_password($password, $hash) {
    return password_verify($password, $hash);
}

function calculate_bmi($weight, $height_cm) {
    $height_m = $height_cm / 100;
    return round($weight / ($height_m * $height_m), 2);
}

function get_bmi_category($bmi) {
    if ($bmi < 18.5) return 'Underweight';
    elseif ($bmi < 25) return 'Normal weight';
    elseif ($bmi < 30) return 'Overweight';
    else return 'Obese';
}

function calculate_ideal_weight($height_cm, $gender) {
    $height_m = $height_cm / 100;
    if ($gender == 'male') {
        return round(50 + 2.3 * (($height_m * 100) - 152), 1);
    } else {
        return round(45.5 + 2.3 * (($height_m * 100) - 152), 1);
    }
}

function calculate_daily_calories($weight, $height_cm, $age, $gender, $activity_level) {
    // Harris-Benedict Equation
    if ($gender == 'male') {
        $bmr = 88.362 + (13.397 * $weight) + (4.799 * $height_cm) - (5.677 * $age);
    } else {
        $bmr = 447.593 + (9.247 * $weight) + (3.098 * $height_cm) - (4.330 * $age);
    }
    
    // Activity multiplier
    $multipliers = [
        'sedentary' => 1.2,
        'light' => 1.375,
        'moderate' => 1.55,
        'active' => 1.725,
        'very_active' => 1.9
    ];
    
    return round($bmr * $multipliers[$activity_level]);
}

function send_email($to, $subject, $message, $html = false) {
    // This would integrate with PHPMailer or similar
    // For now, just return true as placeholder
    return true;
}

function is_logged_in() {
    return isset($_SESSION['user_id']);
}

function get_user_id() {
    return $_SESSION['user_id'] ?? null;
}

function redirect($url) {
    header("Location: $url");
    exit();
}

function flash_message($type, $message) {
    $_SESSION['flash'][$type] = $message;
}

function get_flash_messages() {
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $messages;
}

function format_date($date, $format = 'Y-m-d') {
    return date($format, strtotime($date));
}

function format_currency($amount, $currency = 'INR') {
    $symbols = [
        'INR' => '₹',
        'USD' => '$',
        'EUR' => '€'
    ];
    return $symbols[$currency] . number_format($amount, 2);
}

function generate_slug($text) {
    $text = strtolower($text);
    $text = preg_replace('/[^a-z0-9]+/', '-', $text);
    return trim($text, '-');
}

function upload_file($file, $destination, $allowed_types = ['jpg', 'jpeg', 'png', 'gif']) {
    if (!isset($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
        return ['success' => false, 'message' => 'Invalid file upload'];
    }
    
    $file_info = pathinfo($file['name']);
    $extension = strtolower($file_info['extension']);
    
    if (!in_array($extension, $allowed_types)) {
        return ['success' => false, 'message' => 'File type not allowed'];
    }
    
    if ($file['size'] > MAX_FILE_SIZE) {
        return ['success' => false, 'message' => 'File size too large'];
    }
    
    $filename = uniqid() . '.' . $extension;
    $filepath = $destination . $filename;
    
    if (move_uploaded_file($file['tmp_name'], $filepath)) {
        return ['success' => true, 'filename' => $filename, 'filepath' => $filepath];
    }
    
    return ['success' => false, 'message' => 'Failed to upload file'];
}
?>
