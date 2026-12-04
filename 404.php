<?php
require_once __DIR__ . '/includes/auth.php';
http_response_code(404);
$pageTitle = '404 Not Found';
$notFoundMsg = $notFoundMsg ?? 'Sorry, the page or recipe you are looking for does not exist or may have been removed.';
include __DIR__ . '/includes/header.php';
?>
<div class="error-page">
  <div class="error-code">404</div>
  <h1>Page Not Found</h1>
  <p class="muted"><?= e($notFoundMsg) ?></p>
  <div class="actions" style="justify-content:center;margin-top:24px">
    <a class="btn" href="index.php">Go to Home</a>
    <a class="btn btn-outline" href="recipes.php">Browse Recipes</a>
  </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>

