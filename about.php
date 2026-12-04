<?php
require_once 'config/db.php';
require_once 'includes/auth.php';

$errors = []; $name = $email = $message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $message = trim($_POST['message'] ?? '');

    if (!verifyCsrf()) {
        $errors[] = 'Invalid or expired form token. Please try again.';
    } else {
        if ($name === '' || mb_strlen($name) > 100) $errors[] = 'Name is required (max 100 characters).';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 150) $errors[] = 'Enter a valid email.';
        if (mb_strlen($message) < 10 || mb_strlen($message) > 2000) $errors[] = 'Message must be 10 to 2000 characters.';
    }

    if (!$errors) {
        $pdo->prepare('INSERT INTO contact_messages (name,email,message) VALUES (?,?,?)')->execute([$name, $email, $message]);
        flash('success', 'Thanks! Your message has been sent.');
        header('Location: about.php');
        exit;
    }
}
$pageTitle = 'About / Contact';
include 'includes/header.php';
?>
<h2 class="section">About Us</h2>
<p>Recipe Share is a community platform where food lovers publish, discover and save recipes. Register to add your own dishes, organise them by category and keep your favourites in one place.</p>
<p>This is a mini project built with HTML, CSS, JavaScript, PHP and MySQL.</p>

<h2 class="section">Contact Us</h2>
<div class="form-box" style="margin:0">
  <?php foreach ($errors as $er): ?><div class="alert alert-error"><?= e($er) ?></div><?php endforeach; ?>
  <form method="post" data-validate="contact" novalidate>
    <?= csrfField() ?>
    <label>Name</label><input type="text" name="name" maxlength="100" value="<?= e($name) ?>"><span class="error"></span>
    <label>Email</label><input type="email" name="email" maxlength="150" value="<?= e($email) ?>"><span class="error"></span>
    <label>Message</label><textarea name="message" maxlength="2000"><?= e($message) ?></textarea><span class="error"></span>
    <p><button class="btn">Send Message</button></p>
  </form>
</div>
<?php include 'includes/footer.php'; ?>
