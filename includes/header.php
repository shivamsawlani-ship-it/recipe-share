<?php require_once __DIR__ . '/auth.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle ?? 'Recipe Share') ?> | Recipe Share</title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<header class="navbar">
  <div class="container nav-inner">
    <a class="brand" href="index.php">🍳 Recipe Share</a>
    <button class="hamburger" id="navToggle" aria-label="Menu">☰</button>
    <nav id="navLinks">
      <a href="index.php">Home</a>
      <a href="recipes.php">Recipes</a>
      <a href="categories.php">Categories</a>
      <a href="add_recipe.php">Add Recipe</a>
      <a href="favorites.php">Favorites</a>
      <a href="about.php">About/Contact</a>
      <?php if (isLoggedIn()): ?>
        <a href="profile.php">Profile</a>
        <span class="hi">Hi, <?= e($_SESSION['user_name']) ?></span>
        <a class="btn btn-sm" href="logout.php">Logout</a>
      <?php else: ?>
        <a href="login.php">Login</a>
        <a class="btn btn-sm" href="register.php">Register</a>
      <?php endif; ?>
    </nav>
  </div>
</header>
<main class="container">
<?php showFlash(); ?>
