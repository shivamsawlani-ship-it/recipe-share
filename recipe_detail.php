<?php
require_once 'config/db.php';
require_once 'includes/auth.php';

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    render404('That recipe could not be found.');
}
$st = $pdo->prepare('SELECT r.*, c.name AS category_name, u.name AS author
    FROM recipes r JOIN categories c ON c.id = r.category_id JOIN users u ON u.id = r.user_id WHERE r.id = ?');
$st->execute([$id]);
$r = $st->fetch();
if (!$r) {
    render404('That recipe could not be found or may have been deleted.');
}

// Handle rating or comment POST actions (logged-in users only)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireLogin();
    if (!verifyCsrf()) {
        flash('error', 'Invalid or expired form token. Please try again.');
        header('Location: recipe_detail.php?id=' . $id);
        exit;
    }

    $action = $_POST['action'] ?? '';
    if ($action === 'rate') {
        $stars = (int)($_POST['stars'] ?? 0);
        if ($stars < 1 || $stars > 5) {
            flash('error', 'Please choose a rating between 1 and 5 stars.');
        } else {
            // Insert a new rating or update the user's existing rating for this recipe
            $rateSt = $pdo->prepare('INSERT INTO ratings (user_id, recipe_id, stars) VALUES (?, ?, ?)
                ON DUPLICATE KEY UPDATE stars = VALUES(stars)');
            $rateSt->execute([currentUserId(), $id, $stars]);
            flash('success', 'Your rating has been saved.');
        }
        header('Location: recipe_detail.php?id=' . $id);
        exit;
    } elseif ($action === 'comment') {
        $body = trim($_POST['body'] ?? '');
        if (mb_strlen($body) < 2) {
            flash('error', 'Comment must be at least 2 characters.');
        } elseif (mb_strlen($body) > 1000) {
            flash('error', 'Comment must be 1000 characters or fewer.');
        } else {
            $pdo->prepare('INSERT INTO comments (user_id, recipe_id, body) VALUES (?, ?, ?)')
                ->execute([currentUserId(), $id, $body]);
            flash('success', 'Comment posted.');
        }
        header('Location: recipe_detail.php?id=' . $id . '#comments');
        exit;
    } elseif ($action === 'delete_comment') {
        $commentId = (int)($_POST['comment_id'] ?? 0);
        if ($commentId <= 0) {
            flash('error', 'Invalid comment.');
        } else {
            $del = $pdo->prepare('DELETE FROM comments WHERE id = ? AND recipe_id = ? AND user_id = ?');
            $del->execute([$commentId, $id, currentUserId()]);
            if ($del->rowCount() > 0) {
                flash('success', 'Comment deleted.');
            } else {
                flash('error', 'You can only delete your own comments.');
            }
        }
        header('Location: recipe_detail.php?id=' . $id . '#comments');
        exit;
    }
}

// Fetch comments for this recipe
$cmtSt = $pdo->prepare('SELECT cm.*, u.name AS author_name
    FROM comments cm JOIN users u ON u.id = cm.user_id
    WHERE cm.recipe_id = ? ORDER BY cm.created_at DESC, cm.id DESC');
$cmtSt->execute([$id]);
$comments = $cmtSt->fetchAll();

// Fetch average rating, total rating count, and current user's rating
$ratingSummary = $pdo->prepare('SELECT ROUND(AVG(stars), 1) AS avg_rating, COUNT(*) AS rating_count FROM ratings WHERE recipe_id = ?');
$ratingSummary->execute([$id]);
$ratingStats = $ratingSummary->fetch();
$avgRating = (float)($ratingStats['avg_rating'] ?? 0);
$ratingCount = (int)($ratingStats['rating_count'] ?? 0);

$userStars = 0;
$isFav = false;
if (isLoggedIn()) {
    $f = $pdo->prepare('SELECT 1 FROM favorites WHERE user_id = ? AND recipe_id = ?');
    $f->execute([currentUserId(), $id]);
    $isFav = (bool)$f->fetch();

    $ur = $pdo->prepare('SELECT stars FROM ratings WHERE user_id = ? AND recipe_id = ?');
    $ur->execute([currentUserId(), $id]);
    $userStars = (int)($ur->fetchColumn() ?: 0);
}

$isOwner = isLoggedIn() && currentUserId() == $r['user_id'];
$ingredients = array_filter(array_map('trim', preg_split('/\R/', $r['ingredients'])));
$steps = array_filter(array_map('trim', preg_split('/\R/', $r['instructions'])));

$pageTitle = $r['title'];
include 'includes/header.php';
?>
<div class="detail">
  <div>
    <?php if ($r['image']): ?>
      <img src="assets/uploads/<?= e($r['image']) ?>" alt="<?= e($r['title']) ?>">
    <?php else: ?>
      <div class="ph">🍲</div>
    <?php endif; ?>
  </div>
  <div>
    <span class="tag"><?= e($r['category_name']) ?></span>
    <h1 style="margin:10px 0 6px"><?= e($r['title']) ?></h1>
    <p class="muted">by <?= e($r['author']) ?> &middot; <?= e(date('d M Y', strtotime($r['created_at']))) ?></p>

    <div class="rating-summary">
      <?php if ($ratingCount > 0): ?>
        <span class="rating-stars">★ <?= number_format($avgRating, 1) ?> / 5</span>
        <span class="muted">(<?= $ratingCount ?> <?= $ratingCount === 1 ? 'rating' : 'ratings' ?>)</span>
      <?php else: ?>
        <span class="muted">☆ No ratings yet — be the first to rate!</span>
      <?php endif; ?>
    </div>

    <p><?= nl2br(e($r['description'])) ?></p>

    <div class="actions">
      <?php if (isLoggedIn()): ?>
        <form method="post" action="toggle_favorite.php">
          <?= csrfField() ?>
          <input type="hidden" name="id" value="<?= $id ?>">
          <input type="hidden" name="back" value="recipe_detail.php?id=<?= $id ?>">
          <button class="btn btn-outline"><?= $isFav ? '★ Unfavorite' : '☆ Favorite' ?></button>
        </form>
      <?php else: ?>
        <a class="btn btn-outline" href="login.php">Login to favorite</a>
      <?php endif; ?>
      <?php if ($isOwner): ?>
        <a class="btn" href="edit_recipe.php?id=<?= $id ?>">Edit</a>
        <form method="post" action="delete_recipe.php" class="confirm-delete">
          <?= csrfField() ?>
          <input type="hidden" name="id" value="<?= $id ?>">
          <button class="btn btn-danger">Delete</button>
        </form>
      <?php endif; ?>
    </div>

    <div class="rating-box">
      <?php if (isLoggedIn()): ?>
        <form method="post" class="rating-form" data-validate="rating" novalidate>
          <?= csrfField() ?>
          <input type="hidden" name="action" value="rate">
          <span class="rating-label"><?= $userStars ? 'Your rating (click to update):' : 'Rate this recipe:' ?></span>
          <div class="star-input" role="radiogroup" aria-label="Star rating">
            <?php for ($s = 5; $s >= 1; $s--): ?>
              <input type="radio" id="star<?= $s ?>" name="stars" value="<?= $s ?>" <?= $userStars === $s ? 'checked' : '' ?>>
              <label for="star<?= $s ?>" title="<?= $s ?> star<?= $s > 1 ? 's' : '' ?>">★</label>
            <?php endfor; ?>
          </div>
          <button class="btn btn-sm">Save Rating</button>
          <span class="error"></span>
        </form>
      <?php else: ?>
        <p class="muted"><a href="login.php">Log in</a> to rate this recipe.</p>
      <?php endif; ?>
    </div>
  </div>
</div>

<h2 class="section">Ingredients</h2>
<ul class="ingredients"><?php foreach ($ingredients as $i): ?><li><?= e($i) ?></li><?php endforeach; ?></ul>
<h2 class="section">Instructions</h2>
<ol class="steps"><?php foreach ($steps as $s): ?><li><?= e($s) ?></li><?php endforeach; ?></ol>

<h2 class="section" id="comments">Comments (<?= count($comments) ?>)</h2>
<div class="comments-wrap">
  <?php if (isLoggedIn()): ?>
    <form method="post" class="comment-form" data-validate="comment" novalidate>
      <?= csrfField() ?>
      <input type="hidden" name="action" value="comment">
      <label for="commentBody">Leave a comment</label>
      <textarea id="commentBody" name="body" maxlength="1000" placeholder="Share your tips or feedback..."></textarea><span class="error"></span>
      <p><button class="btn">Post Comment</button></p>
    </form>
  <?php else: ?>
    <p class="muted" style="margin-bottom:16px"><a href="login.php">Log in</a> to post a comment.</p>
  <?php endif; ?>

  <?php if (!$comments): ?>
    <div class="empty">No comments yet. Be the first to comment!</div>
  <?php else: ?>
    <div class="comment-list">
      <?php foreach ($comments as $cm): ?>
        <div class="comment-item">
          <div class="comment-head">
            <div>
              <strong><?= e($cm['author_name']) ?></strong>
              <span class="muted"> &middot; <?= e(date('d M Y, H:i', strtotime($cm['created_at']))) ?></span>
            </div>
            <?php if (isLoggedIn() && currentUserId() == $cm['user_id']): ?>
              <form method="post" class="confirm-delete">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="delete_comment">
                <input type="hidden" name="comment_id" value="<?= (int)$cm['id'] ?>">
                <button class="btn btn-sm btn-danger">Delete</button>
              </form>
            <?php endif; ?>
          </div>
          <p class="comment-body"><?= nl2br(e($cm['body'])) ?></p>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>
<?php include 'includes/footer.php'; ?>
