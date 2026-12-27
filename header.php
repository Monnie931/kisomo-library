<?php
require_once 'config.php';
require_login();

$role = $_SESSION['role'];
$current = basename($_SERVER['PHP_SELF']);
$page_title = $page_title ?? 'Kisomo Library';
$page_sub = $page_sub ?? '';
$pending = 0;

if ($role === 'admin') {
  $menu = [
    ['index.php', '🏠', 'Dashboard'],
    ['books.php', '📚', 'Books'],
    ['members.php', '👥', 'Members'],
    ['requests.php', '📥', 'Requests & Returns'],
    ['reports.php', '📊', 'Reports'],
  ];
  $pending = (int)$pdo->query("SELECT COUNT(*) FROM borrowings WHERE status='pending'")->fetchColumn();
} else {
  $menu = [
    ['member_dashboard.php', '🏠', 'Dashboard'],
    ['browse.php', '🔎', 'Browse Books'],
    ['my_books.php', '📖', 'My Books'],
  ];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($page_title) ?> - Kisomo Library</title>
  <link rel="stylesheet" href="style.css">
  <script src="theme.js"></script>
</head>
<body>

<aside class="sidebar" id="sidebar">
  <div class="logo"><span class="mark">📚</span> Kisomo Library</div>

  <div class="menu-title">Menu</div>
  <?php foreach ($menu as $m): ?>
    <a class="item <?= $current === $m[0] ? 'active' : '' ?>" href="<?= $m[0] ?>">
      <span class="ic"><?= $m[1] ?></span> <?= e($m[2]) ?>
      <?php if ($m[0] === 'requests.php' && $pending > 0): ?>
        <span class="count"><?= $pending ?></span>
      <?php endif; ?>
    </a>
  <?php endforeach; ?>

  <div class="bottom">
    <div class="userbox">
      <div class="avatar"><?= e(strtoupper(substr($_SESSION['user'], 0, 1))) ?></div>
      <div><?= e($_SESSION['user']) ?><small><?= e($role) ?></small></div>
    </div>
    <a class="item" href="logout.php"><span class="ic">🚪</span> Logout</a>
        <a class="item <?= $current === 'change_password.php' ? 'active' : '' ?>" href="change_password.php"><span class="ic">🔑</span> Change Password</a>
  </div>
</aside>

<div class="content">
  <div class="topbar">
    <button class="menu-btn" onclick="document.getElementById('sidebar').classList.toggle('open')">☰</button>
    <div>
      <h1><?= e($page_title) ?></h1>
      <?php if ($page_sub): ?><p><?= e($page_sub) ?></p><?php endif; ?>
    </div>
  </div>
  <main>