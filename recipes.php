<?php
require_once 'config/db.php';
require_once 'includes/auth.php';

$search = trim($_GET['search'] ?? '');
$catId = (int)($_GET['category'] ?? 0);
$perPage = 9;
$page = max(1, (int)($_GET['page'] ?? 1));

if ($catId > 0) setcookie('last_category', (string)$catId, time() + 30 * 86400, '/');  // COOKIE feature

// Build shared WHERE clause for both count and paginated list queries
$where = ' WHERE 1=1';
$params = [];
if ($search !== '') {
    $where .= ' AND (r.title LIKE ? OR r.ingredients LIKE ?)';
    $params[] = "%$search%";
    $params[] = "%$search%";
}
if ($catId > 0) {
    $where .= ' AND r.category_id = ?';
    $params[] = $catId;
}

// Count total matching recipes for pagination
$countSql = 'SELECT COUNT(*) FROM recipes r' . $where;
$countSt = $pdo->prepare($countSql);
$countSt->execute($params);
$totalRecipes = (int)$countSt->fetchColumn();
$totalPages = max(1, (int)ceil($totalRecipes / $perPage));
if ($page > $totalPages) {
    $page = $totalPages;
}
$offset = ($page - 1) * $perPage;

// Fetch recipes for the current page along with average rating
$sql = 'SELECT r.*, c.name AS category_name, u.name AS author,
        COALESCE(rt.avg_rating, 0) AS avg_rating, COALESCE(rt.rating_count, 0) AS rating_count
        FROM recipes r
        JOIN categories c ON c.id = r.category_id
        JOIN users u ON u.id = r.user_id
        LEFT JOIN (
            SELECT recipe_id, ROUND(AVG(stars), 1) AS avg_rating, COUNT(*) AS rating_count
            FROM ratings GROUP BY recipe_id
        ) rt ON rt.recipe_id = r.id'
        . $where
        . ' ORDER BY r.created_at DESC, r.id DESC LIMIT ' . (int)$perPage . ' OFFSET ' . (int)$offset;
$st = $pdo->prepare($sql);
$st->execute($params);
$recipes = $st->fetchAll();

$cats = $pdo->query('SELECT * FROM categories ORDER BY name')->fetchAll();

$last = null;
if ($catId === 0 && !empty($_COOKIE['last_category'])) {
    $s = $pdo->prepare('SELECT * FROM categories WHERE id = ?');
    $s->execute([(int)$_COOKIE['last_category']]);
    $last = $s->fetch();
}

// Helper to build pagination URLs while keeping search and category filters
function pageUrl($targetPage, $search, $catId) {
    $q = ['page' => $targetPage];
    if ($search !== '') $q['search'] = $search;
    if ($catId > 0) $q['category'] = $catId;
    return 'recipes.php?' . http_build_query($q);
}

$pageTitle = 'Recipes';
include 'includes/header.php';
?>
<h2 class="section">All Recipes</h2>
<?php if ($last): ?><p>Continue browsing: <a href="recipes.php?category=<?= (int)$last['id'] ?>"><?= e($last['name']) ?></a></p><?php endif; ?>

<form method="get" class="search-box" style="max-width:none;margin-bottom:20px">
  <input type="search" name="search" id="liveSearch" placeholder="Search recipes..." value="<?= e($search) ?>">
  <select name="category" style="max-width:200px">
    <option value="0">All categories</option>
    <?php foreach ($cats as $c): ?><option value="<?= (int)$c['id'] ?>" <?= $catId == $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?>
  </select>
  <button class="btn">Filter</button>
</form>

<?php if (!$recipes): ?>
  <div class="empty">No recipes found. <a href="add_recipe.php">Add one!</a></div>
<?php else: ?>
  <p class="muted" style="margin-bottom:16px">
    Showing <?= $offset + 1 ?>&ndash;<?= min($offset + $perPage, $totalRecipes) ?> of <?= $totalRecipes ?> recipes
    (Page <?= $page ?> of <?= $totalPages ?>)
  </p>
  <div class="grid"><?php foreach ($recipes as $r) echo recipeCard($r); ?></div>

  <?php if ($totalPages > 1): ?>
    <nav class="pagination" aria-label="Recipe pages">
      <?php if ($page > 1): ?>
        <a class="page-link" href="<?= e(pageUrl($page - 1, $search, $catId)) ?>">&laquo; Prev</a>
      <?php else: ?>
        <span class="page-link disabled">&laquo; Prev</span>
      <?php endif; ?>

      <?php for ($p = 1; $p <= $totalPages; $p++): ?>
        <?php if ($p === $page): ?>
          <span class="page-link active" aria-current="page"><?= $p ?></span>
        <?php else: ?>
          <a class="page-link" href="<?= e(pageUrl($p, $search, $catId)) ?>"><?= $p ?></a>
        <?php endif; ?>
      <?php endfor; ?>

      <?php if ($page < $totalPages): ?>
        <a class="page-link" href="<?= e(pageUrl($page + 1, $search, $catId)) ?>">Next &raquo;</a>
      <?php else: ?>
        <span class="page-link disabled">Next &raquo;</span>
      <?php endif; ?>
    </nav>
  <?php endif; ?>
<?php endif; ?>
<?php include 'includes/footer.php'; ?>
