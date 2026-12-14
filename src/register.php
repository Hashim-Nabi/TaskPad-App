<?php
require 'db.php';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name  = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $pass  = $_POST['password'] ?? '';
    $pass2 = $_POST['confirm'] ?? '';
    if ($name === '' || $email === '' || $pass === '') {
        $error = 'All fields are required';
    } elseif (strlen($pass) < 6) {
        $error = 'Password must be at least 6 characters';
    } elseif ($pass !== $pass2) {
        $error = 'Passwords do not match';
    } else {
        $st = $conn->prepare('SELECT id FROM users WHERE email = ?');
        $st->bind_param('s', $email);
        $st->execute();
        if ($st->get_result()->num_rows > 0) {
            $error = 'Email is already registered';
        } else {
            $hash = password_hash($pass, PASSWORD_DEFAULT);
            $ins = $conn->prepare('INSERT INTO users (name, email, password_hash) VALUES (?, ?, ?)');
            $ins->bind_param('sss', $name, $email, $hash);
            $ins->execute();
            header('Location: index.php?registered=1'); exit;
        }
    }
}
header_html('TaskPad - Register');
?>
<h2 id="page-title">Create account</h2>
<?php if ($error): ?><div class="err" id="error"><?= e($error) ?></div><?php endif; ?>
<form method="post" action="register.php" id="register-form" novalidate>
  <input type="text" name="name" id="name" placeholder="Full name">
  <input type="email" name="email" id="email" placeholder="Email">
  <input type="password" name="password" id="password" placeholder="Password (min 6 chars)">
  <input type="password" name="confirm" id="confirm" placeholder="Confirm password">
  <button type="submit" id="register-btn">Register</button>
</form>
<p>Already registered? <a href="index.php" id="login-link">Sign in</a></p>
<?php footer_html(); ?>
