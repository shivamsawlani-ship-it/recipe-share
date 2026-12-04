<?php
require_once 'config/db.php';
require_once 'includes/auth.php';
requireLogin();

$cats = $pdo->query('SELECT * FROM categories ORDER BY name')->fetchAll();
$errors = [];
$v = ['title' => '', 'category_id' => '', 'description' => '', 'ingredients' => '', 'instructions' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($v as $k => $_) $v[$k] = trim($_POST[$k] ?? '');
    if (!verifyCsrf()) {
        $errors[] = 'Invalid or expired form token. Please try again.';
    } else {
        $errors = validateRecipeData($v, $pdo);
    }

    $image = null;
    if (!$errors) {
        [$image, $imgErr] = saveImage($_FILES['image'] ?? []);
        if ($imgErr) $errors[] = $imgErr;
    }

    if (!$errors) {
        $pdo->prepare('INSERT INTO recipes (user_id, category_id, title, description, ingredients, instructions, image) VALUES (?,?,?,?,?,?,?)')
            ->execute([currentUserId(), (int)$v['category_id'], $v['title'], $v['description'], $v['ingredients'], $v['instructions'], $image]);
        flash('success', 'Recipe added successfully.');
        header('Location: recipe_detail.php?id=' . $pdo->lastInsertId());
        exit;
    }
    deleteImage($image);
}
$pageTitle = 'Add Recipe';
$formTitle = 'Add a new recipe'; $btnText = 'Save Recipe'; $current = null;
include 'includes/header.php';
include 'includes/recipe_form.php';
include 'includes/footer.php';
