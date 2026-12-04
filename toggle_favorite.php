<?php
require_once 'config/db.php';
require_once 'includes/auth.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf()) {
        flash('error', 'Invalid or expired form token. Please try again.');
    } else {
        $id = (int)($_POST['id'] ?? 0);
        $chk = $pdo->prepare('SELECT id FROM recipes WHERE id = ?');
        $chk->execute([$id]);
        if ($chk->fetch()) {
            $st = $pdo->prepare('SELECT id FROM favorites WHERE user_id=? AND recipe_id=?');
            $st->execute([currentUserId(), $id]);
            if ($st->fetch()) {
                $pdo->prepare('DELETE FROM favorites WHERE user_id=? AND recipe_id=?')->execute([currentUserId(), $id]);
                flash('success', 'Removed from favorites.');
            } else {
                $pdo->prepare('INSERT INTO favorites (user_id, recipe_id) VALUES (?,?)')->execute([currentUserId(), $id]);
                flash('success', 'Added to favorites.');
            }
        } else {
            flash('error', 'Recipe not found.');
        }
    }
}
$allowed = ['favorites.php'];
$back = $_POST['back'] ?? 'favorites.php';
if (!in_array($back, $allowed) && !preg_match('/^recipe_detail\.php\?id=\d+$/', $back)) $back = 'favorites.php';
header('Location: ' . $back);
exit;
