<?php
require_once 'config/db.php';
require_once 'includes/auth.php';
requireLogin();

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$st = $pdo->prepare('SELECT * FROM recipes WHERE id = ?');
$st->execute([$id]);
$r = $st->fetch();
if (!$r) {
    render404('The recipe you tried to edit does not exist.');
}
if ($r['user_id'] != currentUserId()) {
    flash('error', 'You do not have permission to edit someone else\'s recipe.');
    header('Location: recipe_detail.php?id=' . $id);
    exit;
}

$cats = $pdo->query('SELECT * FROM categories ORDER BY name')->fetchAll();
$errors = [];
$v = ['title' => $r['title'], 'category_id' => $r['category_id'], 'description' => $r['description'],
      'ingredients' => $r['ingredients'], 'instructions' => $r['instructions']];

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
        $newImage = $image ?: $r['image'];
        $pdo->prepare('UPDATE recipes SET category_id=?, title=?, description=?, ingredients=?, instructions=?, image=? WHERE id=? AND user_id=?')
            ->execute([(int)$v['category_id'], $v['title'], $v['description'], $v['ingredients'], $v['instructions'], $newImage, $id, currentUserId()]);
        if ($image) deleteImage($r['image']);
        flash('success', 'Recipe updated.');
        header('Location: recipe_detail.php?id=' . $id);
        exit;
    }
    deleteImage($image);
}
$pageTitle = 'Edit Recipe';
$formTitle = 'Edit recipe'; $btnText = 'Update Recipe'; $current = $r['image'];
include 'includes/header.php';
include 'includes/recipe_form.php';
include 'includes/footer.php';
