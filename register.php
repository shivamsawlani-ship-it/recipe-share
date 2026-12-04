<?php
require_once 'config/db.php';
require_once 'includes/auth.php';
if (isLoggedIn()) { header('Location: index.php'); exit; }

$errors = []; $name = $email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm'] ?? '';

    if (!verifyCsrf()) {
        $errors[] = 'Invalid or expired form token. Please try again.';
    } else {
        if ($name === '' || mb_strlen($name) > 100) $errors[] = 'Name is required (max 100 characters).';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 150) $errors[] = 'Enter a valid email.';
        if (strlen($password) < 6) $errors[] = 'Password must be at least 6 characters.';
        if ($password !== $confirm) $errors[] = 'Passwords do not match.';
    }

    if (!$errors) {
        $st = $pdo->prepare('SELECT id FROM users WHERE email = ?');
        $st->execute([$email]);
        if ($st->fetch()) {
            $errors[] = 'That email is already registered.';
        } else {
            $pdo->prepare('INSERT INTO users (name, email, password) VALUES (?,?,?)')
                ->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT)]);
            flash('success', 'Registration successful. Please log in.');
            header('Location: login.php');
            exit;
        }
    }
}
$pageTitle = 'Register';
include 'includes/header.php';
?>
<div class="form-box">
  <h2>Create an account</h2>
  <?php foreach ($errors as $er): ?><div class="alert alert-error"><?= e($er) ?></div><?php endforeach; ?>
  <form method="post" data-validate="register" novalidate>
    <?= csrfField() ?>
    <label>Name</label><input type="text" name="name" maxlength="100" value="<?= e($name) ?>"><span class="error"></span>
    <label>Email</label><input type="email" name="email" maxlength="150" value="<?= e($email) ?>"><span class="error"></span>
    <label>Password</label><input type="password" name="password"><span class="error"></span>
    <label>Confirm password</label><input type="password" name="confirm"><span class="error"></span>
    <p><button class="btn">Register</button></p>
  </form>
  <p class="muted">Already have an account? <a href="login.php">Login</a></p>
</div>
<?php include 'includes/footer.php'; ?>
