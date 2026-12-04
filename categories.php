<?php
require_once 'config/db.php';
require_once 'includes/auth.php';
$cats = $pdo->query('SELECT c.id, c.name, COUNT(r.id) AS total
    FROM categories c LEFT JOIN recipes r ON r.category_id=c.id GROUP BY c.id, c.name ORDER BY c.name')->fetchAll();
$pageTitle = 'Categories';
include 'includes/header.php';
?>
<h2 class="section">Categories</h2>
<div class="table-wrap">
<table>
  <tr><th>Category</th><th>Recipes</th><th></th></tr>
  <?php foreach ($cats as $c): ?>
  <tr>
    <td><?= e($c['name']) ?></td>
    <td><?= (int)$c['total'] ?></td>
    <td><a href="recipes.php?category=<?= (int)$c['id'] ?>">View recipes &rarr;</a></td>
  </tr>
  <?php endforeach; ?>
</table>
</div>
<?php include 'includes/footer.php'; ?>
