<?php
$host = 'localhost';
$db   = 'recipe_share';
$user = 'root';
$pass = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (PDOException $e) {
    // Log technical details for the developer, show a friendly message to users
    error_log('Recipe Share DB error: ' . $e->getMessage());
    http_response_code(503);
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
      <meta charset="UTF-8">
      <meta name="viewport" content="width=device-width, initial-scale=1">
      <title>Service Unavailable | Recipe Share</title>
      <link rel="stylesheet" href="assets/css/style.css">
    </head>
    <body>
      <main class="container" style="padding-top:60px">
        <div class="error-page">
          <div class="error-code">503</div>
          <h1>Database Unavailable</h1>
          <p class="muted">We couldn't connect to the Recipe Share database right now. Please make sure MySQL is running in XAMPP and try again.</p>
          <p style="margin-top:24px"><a class="btn" href="index.php">Retry</a></p>
        </div>
      </main>
    </body>
    </html>
    <?php
    exit;
}
