<?php
require_once 'config/db.php';
require_once 'includes/auth.php';
$latest = $pdo->query('SELECT r.*, c.name AS category_name, u.name AS author,
    COALESCE(rt.avg_rating, 0) AS avg_rating, COALESCE(rt.rating_count, 0) AS rating_count
    FROM recipes r
    JOIN categories c ON c.id = r.category_id
    JOIN users u ON u.id = r.user_id
    LEFT JOIN (
        SELECT recipe_id, ROUND(AVG(stars), 1) AS avg_rating, COUNT(*) AS rating_count
        FROM ratings GROUP BY recipe_id
    ) rt ON rt.recipe_id = r.id
    ORDER BY r.created_at DESC, r.id DESC LIMIT 6')->fetchAll();
$cats = $pdo->query('SELECT * FROM categories ORDER BY name')->fetchAll();
$pageTitle = 'Home';
include 'includes/header.php';
?>
<section class="hero">
  <h1>Share the recipes you love</h1>
  <p>Discover, cook and save delicious dishes from our community.</p>
  <form class="search-box" action="recipes.php" method="get">
    <input type="search" name="search" placeholder="Search recipes...">
    <button class="btn">Search</button>
  </form>
</section>

<h2 class="section">Latest Recipes</h2>
<div class="grid">
<?php foreach ($latest as $r) echo recipeCard($r); ?>
</div>

<h2 class="section">Browse by Category</h2>
<div class="chips">
<?php foreach ($cats as $c): ?><a class="chip" href="recipes.php?category=<?= (int)$c['id'] ?>"><?= e($c['name']) ?></a><?php endforeach; ?>
</div>
<?php include 'includes/footer.php'; ?>
