<?php
require 'db.php';
if (!isset($_SESSION['uid'])) { header('Location: index.php'); exit; }
$uid = (int)$_SESSION['uid'];
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'add') {
        $title = trim($_POST['title'] ?? '');
        if ($title === '') {
            $error = 'Task title cannot be empty';
        } else {
            $st = $conn->prepare('INSERT INTO tasks (user_id, title) VALUES (?, ?)');
            $st->bind_param('is', $uid, $title);
            $st->execute();
            header('Location: dashboard.php'); exit;
        }
    } elseif ($action === 'toggle' || $action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $sql = $action === 'toggle'
            ? "UPDATE tasks SET status = IF(status='done','pending','done') WHERE id = ? AND user_id = ?"
            : 'DELETE FROM tasks WHERE id = ? AND user_id = ?';
        $st = $conn->prepare($sql);
        $st->bind_param('ii', $id, $uid);
        $st->execute();
        header('Location: dashboard.php'); exit;
    }
}
$st = $conn->prepare('SELECT id, title, status FROM tasks WHERE user_id = ? ORDER BY id');
$st->bind_param('i', $uid);
$st->execute();
$tasks = $st->get_result()->fetch_all(MYSQLI_ASSOC);
$done = count(array_filter($tasks, fn($t) => $t['status'] === 'done'));
header_html('TaskPad - Dashboard');
?>
<h2 id="welcome">Welcome, <?= e($_SESSION['name']) ?></h2>
<p><a href="logout.php" id="logout-link">Logout</a></p>
<?php if ($error): ?><div class="err" id="error"><?= e($error) ?></div><?php endif; ?>
<form method="post" action="dashboard.php" id="task-form">
  <input type="hidden" name="action" value="add">
  <input type="text" name="title" id="task-title" placeholder="New task">
  <button type="submit" id="add-btn">Add task</button>
</form>
<p id="counter"><span id="total"><?= count($tasks) ?></span> tasks, <span id="done-count"><?= $done ?></span> done</p>
<ul id="task-list">
<?php foreach ($tasks as $t): ?>
  <li class="task <?= e($t['status']) ?>" data-id="<?= (int)$t['id'] ?>">
    <span class="title"><?= e($t['title']) ?></span>
    <form method="post" action="dashboard.php" class="inline">
      <input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= (int)$t['id'] ?>">
      <button type="submit" class="toggle-btn"><?= $t['status'] === 'done' ? 'Undo' : 'Done' ?></button>
    </form>
    <form method="post" action="dashboard.php" class="inline">
      <input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$t['id'] ?>">
      <button type="submit" class="delete-btn">Delete</button>
    </form>
  </li>
<?php endforeach; ?>
</ul>
<?php footer_html(); ?>
