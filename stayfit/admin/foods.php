<?php
require_once __DIR__ . '/../includes/functions.php';
require_admin();

global $mysqli;

// Handle add / update / delete
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Add food
    if (isset($_POST['add_food'])) {
        $name     = trim($_POST['name'] ?? '');
        $category = trim($_POST['category'] ?? '');
        $calories = (int)($_POST['calories'] ?? 0);
        $protein  = (float)($_POST['protein'] ?? 0);
        $carbs    = (float)($_POST['carbs'] ?? 0);
        $fat      = (float)($_POST['fat'] ?? 0);
        $imagePath = null;

        if ($name === '' || $category === '' || $calories <= 0) {
            set_flash('error', 'Name, category and calories are required.');
            redirect('admin/foods.php');
        }

        // Handle image upload (optional)
        if (!empty($_FILES['image']['name']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = __DIR__ . '/../assets/uploads/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }
            $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif'], true)) {
                $filename = 'food_' . time() . '_' . mt_rand(1000, 9999) . '.' . $ext;
                $dest = $uploadDir . $filename;
                if (move_uploaded_file($_FILES['image']['tmp_name'], $dest)) {
                    $imagePath = 'assets/uploads/' . $filename;
                }
            }
        }

        if ($stmt = $mysqli->prepare('INSERT INTO foods (name, category, calories, protein, carbs, fat, image) VALUES (?,?,?,?,?,?,?)')) {
            $stmt->bind_param('ssidd ds', $name, $category, $calories, $protein, $carbs, $fat, $imagePath);
        }
    }
}
