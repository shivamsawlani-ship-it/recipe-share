<?php
require_once 'config/db.php';
require_once 'includes/auth.php';
requireLogin();

$userId = currentUserId();

// Fetch logged-in user details
$uSt = $pdo->prepare('SELECT id, name, email, password, created_at FROM users WHERE id = ?');
$uSt->execute([$userId]);
$user = $uSt->fetch();
if (!$user) {
    header('Location: logout.php');
    exit;
}

$errors = [];
// Handle change-password form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf()) {
        $errors[] = 'Invalid or expired form token. Please try again.';
    } else {
        $current = $_POST['current_password'] ?? '';
        $newPass = $_POST['new_password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';

        if ($current === '' || !password_verify($current, $user['password'])) {
            $errors[] = 'Current password is incorrect.';
        }
        if (strlen($newPass) < 6) {
            $errors[] = 'New password must be at least 6 characters.';
        }
        if ($newPass !== $confirm) {
            $errors[] = 'New passwords do not match.';
        }
    }

    if (!$errors) {
        $hash = password_hash($newPass, PASSWORD_DEFAULT);
        $pdo->prepare('UPDATE users SET password = ? WHERE id = ?')->execute([$hash, $userId]);
        flash('success', 'Password updated successfully.');
        header('Location: profile.php');
        exit;
    }
}

// Fetch user's own recipes with rating summary
$rSt = $pdo->prepare('SELECT r.*, c.name AS category_name,
    COALESCE(rt.avg_rating, 0) AS avg_rating, COALESCE(rt.rating_count, 0) AS rating_count
    FROM recipes r
    JOIN categories c ON c.id = r.category_id
    LEFT JOIN (
        SELECT recipe_id, ROUND(AVG(stars), 1) AS avg_rating, COUNT(*) AS rating_count
        FROM ratings GROUP BY recipe_id
    ) rt ON rt.recipe_id = r.id
    WHERE r.user_id = ?
    ORDER BY r.created_at DESC, r.id DESC');
$rSt->execute([$userId]);
$myRecipes = $rSt->fetchAll();

$pageTitle = 'My Profile';
include 'includes/header.php';
?>
<div class="profile-header">
  <div>
    <h1 style="margin:0 0 4px"><?= e($user['name']) ?></h1>
    <p class="muted"><?= e($user['email']) ?> &middot; Member since <?= e(date('M Y', strtotime($user['created_at']))) ?></p>
  </div>
  <div class="profile-stats">
    <span class="tag"><?= count($myRecipes) ?> <?= count($myRecipes) === 1 ? 'Recipe' : 'Recipes' ?></span>
    <a class="btn btn-sm" href="add_recipe.php">+ Add Recipe</a>
  </div>
</div>

<h2 class="section">My Recipes</h2>
<?php if (!$myRecipes): ?>
  <div class="empty">You haven't shared any recipes yet. <a href="add_recipe.php">Add your first recipe!</a></div>
<?php else: ?>
  <div class="grid">
    <?php foreach ($myRecipes as $r): ?>
      <div class="card">
        <a href="recipe_detail.php?id=<?= (int)$r['id'] ?>">
          <?php if ($r['image']): ?>
            <img src="assets/uploads/<?= e($r['image']) ?>" alt="<?= e($r['title']) ?>">
          <?php else: ?>
            <div class="ph">🍲</div>
          <?php endif; ?>
        </a>
        <div class="card-body">
          <div class="card-meta">
            <span class="tag"><?= e($r['category_name']) ?></span>
            <?php if ((int)$r['rating_count'] > 0): ?>
              <span class="rating-badge">★ <?= number_format((float)$r['avg_rating'], 1) ?> <span class="muted">(<?= (int)$r['rating_count'] ?>)</span></span>
            <?php else: ?>
              <span class="rating-badge muted">☆ No ratings</span>
            <?php endif; ?>
          </div>
          <h3><a href="recipe_detail.php?id=<?= (int)$r['id'] ?>"><?= e($r['title']) ?></a></h3>
          <p class="muted"><?= e(date('d M Y', strtotime($r['created_at']))) ?></p>
          <div class="actions" style="margin-top:auto;padding-top:12px;margin-bottom:0">
            <a class="btn btn-sm btn-outline" href="edit_recipe.php?id=<?= (int)$r['id'] ?>">Edit</a>
            <form method="post" action="delete_recipe.php" class="confirm-delete" style="margin:0">
              <?= csrfField() ?>
              <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
              <input type="hidden" name="back" value="profile.php">
              <button class="btn btn-sm btn-danger">Delete</button>
            </form>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<h2 class="section">Change Password</h2>
<div class="form-box" style="margin:0">
  <?php foreach ($errors as $er): ?><div class="alert alert-error"><?= e($er) ?></div><?php endforeach; ?>
  <form method="post" data-validate="password" novalidate>
    <?= csrfField() ?>
    <label for="currentPassword">Current Password</label>
    <input type="password" id="currentPassword" name="current_password"><span class="error"></span>

    <label for="newPassword">New Password</label>
    <input type="password" id="newPassword" name="new_password"><span class="error"></span>

    <label for="confirmPassword">Confirm New Password</label>
    <input type="password" id="confirmPassword" name="confirm_password"><span class="error"></span>

    <p><button class="btn">Update Password</button></p>
  </form>
</div>
<?php include 'includes/footer.php'; ?>
