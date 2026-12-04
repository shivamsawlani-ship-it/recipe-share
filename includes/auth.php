<?php
if (session_status() === PHP_SESSION_NONE) session_start();

// Friendly global exception handler so raw stack traces are not shown to visitors
set_exception_handler(function (Throwable $e) {
    error_log('Recipe Share error: ' . $e->getMessage());
    http_response_code(500);
    echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
       . '<title>Something went wrong | Recipe Share</title><link rel="stylesheet" href="assets/css/style.css"></head>'
       . '<body><main class="container" style="padding-top:60px"><div class="error-page">'
       . '<div class="error-code">500</div><h1>Something went wrong</h1>'
       . '<p class="muted">An unexpected error occurred. Please try again in a moment.</p>'
       . '<p style="margin-top:24px"><a class="btn" href="index.php">Back to Home</a></p>'
       . '</div></main></body></html>';
    exit;
});

function render404($msg = 'Sorry, the page or recipe you are looking for could not be found.') {
    $notFoundMsg = $msg;
    include __DIR__ . '/../404.php';
    exit;
}

function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function isLoggedIn() { return !empty($_SESSION['user_id']); }
function currentUserId() { return $_SESSION['user_id'] ?? 0; }

function flash($type, $msg) { $_SESSION['flash'][] = ['type' => $type, 'msg' => $msg]; }
function showFlash() {
    if (empty($_SESSION['flash'])) return;
    foreach ($_SESSION['flash'] as $f) {
        echo '<div class="alert alert-' . e($f['type']) . '">' . e($f['msg']) . '</div>';
    }
    unset($_SESSION['flash']);
}

function requireLogin() {
    if (!isLoggedIn()) {
        flash('error', 'Please log in to continue.');
        header('Location: login.php');
        exit;
    }
}

// Generate or return the session CSRF token
function csrfToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// Hidden HTML input for CSRF protection in POST forms
function csrfField() {
    return '<input type="hidden" name="csrf_token" value="' . e(csrfToken()) . '">';
}

// Timing-safe CSRF token verification
function verifyCsrf() {
    $sessionToken = $_SESSION['csrf_token'] ?? '';
    $postedToken = $_POST['csrf_token'] ?? '';
    return $sessionToken !== '' && is_string($postedToken) && hash_equals($sessionToken, $postedToken);
}

// Shared validation for add_recipe.php and edit_recipe.php
function validateRecipeData($v, $pdo) {
    $errors = [];
    if ($v['title'] === '' || mb_strlen($v['title']) > 150) {
        $errors[] = 'Title is required (max 150 characters).';
    }
    if (!ctype_digit((string)$v['category_id'])) {
        $errors[] = 'Choose a valid category.';
    } else {
        $catChk = $pdo->prepare('SELECT id FROM categories WHERE id = ?');
        $catChk->execute([(int)$v['category_id']]);
        if (!$catChk->fetch()) {
            $errors[] = 'Selected category does not exist.';
        }
    }
    if (mb_strlen($v['description']) > 2000) {
        $errors[] = 'Description must be 2000 characters or fewer.';
    }
    if ($v['ingredients'] === '') {
        $errors[] = 'Ingredients are required.';
    }
    if ($v['instructions'] === '') {
        $errors[] = 'Instructions are required.';
    }
    return $errors;
}

// Validates and stores an uploaded image. Returns [filename|null, error|null].
function saveImage($file) {
    if (empty($file['name']) || $file['error'] === UPLOAD_ERR_NO_FILE) return [null, null];
    if ($file['error'] !== UPLOAD_ERR_OK) return [null, 'Image upload failed.'];
    if ($file['size'] > 2 * 1024 * 1024) return [null, 'Image must be 2MB or smaller.'];
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png'];
    if (!isset($allowed[$mime])) return [null, 'Only JPG and PNG images are allowed.'];
    $name = uniqid('r_', true) . '.' . $allowed[$mime];
    if (!move_uploaded_file($file['tmp_name'], __DIR__ . '/../assets/uploads/' . $name)) {
        return [null, 'Could not save the image.'];
    }
    return [$name, null];
}

function deleteImage($name) {
    if ($name) {
        $p = __DIR__ . '/../assets/uploads/' . basename($name);
        if (is_file($p)) unlink($p);
    }
}

// Renders a recipe card with category badge, average rating, and optional Remove button
function recipeCard($r, $showRemove = false) {
    $img = $r['image']
        ? '<img src="assets/uploads/' . e($r['image']) . '" alt="' . e($r['title']) . '">'
        : '<div class="ph">🍲</div>';
    $avg = isset($r['avg_rating']) ? (float)$r['avg_rating'] : 0.0;
    $cnt = isset($r['rating_count']) ? (int)$r['rating_count'] : 0;
    $ratingText = $cnt > 0
        ? '<span class="rating-badge">★ ' . number_format($avg, 1) . ' <span class="muted">(' . $cnt . ')</span></span>'
        : '<span class="rating-badge muted">☆ No ratings yet</span>';

    $html  = '<div class="card" data-title="' . e(strtolower($r['title'])) . '">';
    $html .= '<a href="recipe_detail.php?id=' . (int)$r['id'] . '">' . $img . '</a><div class="card-body">';
    $html .= '<div class="card-meta"><span class="tag">' . e($r['category_name']) . '</span>' . $ratingText . '</div>';
    $html .= '<h3><a href="recipe_detail.php?id=' . (int)$r['id'] . '">' . e($r['title']) . '</a></h3>';
    $html .= '<p class="muted">by ' . e($r['author']) . '</p>';
    if ($showRemove) {
        $html .= '<form method="post" action="toggle_favorite.php">' . csrfField()
               . '<input type="hidden" name="id" value="' . (int)$r['id'] . '">'
               . '<input type="hidden" name="back" value="favorites.php"><button class="btn btn-sm btn-outline">Remove</button></form>';
    }
    return $html . '</div></div>';
}
