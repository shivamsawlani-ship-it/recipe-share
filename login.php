<?php
require_once 'config/db.php';
require_once 'includes/auth.php';
if (isLoggedIn()) { header('Location: index.php'); exit; }

$error = '';
$email = $_COOKIE['remember_email'] ?? '';
$remember = isset($_COOKIE['remember_email']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $remember = isset($_POST['remember']);

    if (!verifyCsrf()) {
        $error = 'Invalid or expired form token. Please try again.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
        $error = 'Please enter a valid email and password.';
    } else {
        $st = $pdo->prepare('SELECT * FROM users WHERE email = ?');
        $st->execute([$email]);
        $user = $st->fetch();

        if ($user && password_verify($password, $user['password'])) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['name'];
            if ($remember) setcookie('remember_email', $email, time() + 30 * 86400, '/');
            else setcookie('remember_email', '', time() - 3600, '/');
            flash('success', 'Welcome back, ' . $user['name'] . '!');
            header('Location: index.php');
            exit;
        }
        $error = 'Invalid email or password.';
    }
}
$pageTitle = 'Login';
include 'includes/header.php';
?>
<div class="form-box">
  <h2>Login</h2>
  <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
  <form method="post" data-validate="login" novalidate>
    <?= csrfField() ?>
    <label>Email</label><input type="email" name="email" value="<?= e($email) ?>"><span class="error"></span>
    <label>Password</label><input type="password" name="password"><span class="error"></span>
    <div class="check"><input type="checkbox" id="remember" name="remember" <?= $remember ? 'checked' : '' ?>><label for="remember">Remember me</label></div>
    <button class="btn">Login</button>
  </form>
  <p class="muted" style="margin-top:14px">New here? <a href="register.php">Create an account</a></p>
  <p class="muted">Demo: asha@example.com / password</p>
</div>
<?php include 'includes/footer.php'; ?>
