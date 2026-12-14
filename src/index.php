<?php
require 'db.php';
if (isset($_SESSION['uid'])) { header('Location: dashboard.php'); exit; }
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $pass  = $_POST['password'] ?? '';
    $st = $conn->prepare('SELECT id, name, password_hash FROM users WHERE email = ?');
    $st->bind_param('s', $email);
    $st->execute();
    $row = $st->get_result()->fetch_assoc();
    if ($row && password_verify($pass, $row['password_hash'])) {
        $_SESSION['uid'] = $row['id'];
        $_SESSION['name'] = $row['name'];
        header('Location: dashboard.php'); exit;
    }
    $error = 'Invalid email or password';
}
header_html('TaskPad - Login');
?>
<h2 id="page-title">Sign in</h2>
<?php if (!empty($_GET['registered'])): ?><div class="ok" id="success">Account created. Please sign in.</div><?php endif; ?>
<?php if (!empty($_GET['loggedout'])): ?><div class="ok" id="loggedout">You have been logged out.</div><?php endif; ?>
<?php if ($error): ?><div class="err" id="error"><?= e($error) ?></div><?php endif; ?>
<form method="post" action="index.php" id="login-form">
  <input type="email" name="email" id="email" placeholder="Email" required>
  <input type="password" name="password" id="password" placeholder="Password" required>
  <button type="submit" id="login-btn">Login</button>
</form>
<p>No account? <a href="register.php" id="register-link">Register here</a></p>
<?php footer_html(); ?>
