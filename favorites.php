<?php
require_once 'config/db.php';
require_once 'includes/auth.php';
requireLogin();

$st = $pdo->prepare('SELECT r.*, c.name AS category_name, u.name AS author,
    COALESCE(rt.avg_rating, 0) AS avg_rating, COALESCE(rt.rating_count, 0) AS rating_count
    FROM favorites f
    JOIN recipes r ON r.id = f.recipe_id
    JOIN categories c ON c.id = r.category_id
    JOIN users u ON u.id = r.user_id
    LEFT JOIN (
        SELECT recipe_id, ROUND(AVG(stars), 1) AS avg_rating, COUNT(*) AS rating_count
        FROM ratings GROUP BY recipe_id
    ) rt ON rt.recipe_id = r.id
    WHERE f.user_id = ? ORDER BY f.id DESC');
$st->execute([currentUserId()]);
$recipes = $st->fetchAll();
$pageTitle = 'Favorites';
include 'includes/header.php';
?>
<h2 class="section">My Favorites</h2>
<?php if (!$recipes): ?>
  <div class="empty">You haven't saved any favorites yet. <a href="recipes.php">Browse recipes</a></div>
<?php else: ?>
  <div class="grid"><?php foreach ($recipes as $r) echo recipeCard($r, true); ?></div>
<?php endif; ?>
<?php include 'includes/footer.php'; ?>
