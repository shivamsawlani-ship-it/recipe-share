<?php
require_once 'config/db.php';
require_once 'includes/auth.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf()) {
        flash('error', 'Invalid or expired form token. Please try again.');
    } else {
        $id = (int)($_POST['id'] ?? 0);
        $st = $pdo->prepare('SELECT * FROM recipes WHERE id = ? AND user_id = ?');
        $st->execute([$id, currentUserId()]);
        $r = $st->fetch();
        if ($r) {
            $pdo->prepare('DELETE FROM recipes WHERE id = ? AND user_id = ?')->execute([$id, currentUserId()]);
            deleteImage($r['image']);
            flash('success', 'Recipe deleted.');
        } else {
            flash('error', 'You can only delete your own recipes.');
        }
    }
}
$back = ($_POST['back'] ?? '') === 'profile.php' ? 'profile.php' : 'recipes.php';
header('Location: ' . $back);
exit;
