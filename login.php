<?php
require_once 'config.php';

const MAX_ATTEMPTS = 5;     // wrong tries allowed
const LOCK_MINUTES = 15;    // lock time

if (!empty($_SESSION['user'])) {
  header('Location: ' . ($_SESSION['role'] === 'admin' ? 'index.php' : 'member_dashboard.php'));
  exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $username = trim($_POST['username'] ?? '');
  $password = $_POST['password'] ?? '';
  $ip = $_SERVER['REMOTE_ADDR'] ?? '';

  // How many recent failed attempts for this username?
  $st = $pdo->prepare('SELECT COUNT(*) AS c, TIMESTAMPDIFF(SECOND, MAX(attempted_at), NOW()) AS since
    FROM login_attempts
    WHERE username = ? AND attempted_at > DATE_SUB(NOW(), INTERVAL ? MINUTE)');
  $st->execute([$username, LOCK_MINUTES]);
  $a = $st->fetch(PDO::FETCH_ASSOC);
  $fails = (int)$a['c'];

  if ($fails >= MAX_ATTEMPTS) {
    $wait = (int)ceil((LOCK_MINUTES * 60 - (int)$a['since']) / 60);
    $error = 'Too many failed attempts. Try again in about ' . max(1, $wait) . ' minute(s), or ask the librarian for help.';
  } else {
    $st = $pdo->prepare('SELECT * FROM users WHERE username = ?');
    $st->execute([$username]);
    $user = $st->fetch(PDO::FETCH_ASSOC);

    if ($user && password_verify($password, $user['password'])) {
      // Success: clear failed attempts
      $pdo->prepare('DELETE FROM login_attempts WHERE username = ?')->execute([$username]);
      session_regenerate_id(true);

      $_SESSION['user_id']     = $user['id'];
      $_SESSION['user']        = $user['username'];
      $_SESSION['role']        = $user['role'];
      $_SESSION['member_id']   = $user['member_id'];
      $_SESSION['must_change'] = (int)$user['must_change'];

      if ($_SESSION['must_change']) {
        header('Location: change_password.php');
      } else {
        header('Location: ' . ($user['role'] === 'admin' ? 'index.php' : 'member_dashboard.php'));
      }
      exit;
    }

    // Failure: record it (also for unknown usernames, so nothing is revealed)
    $pdo->prepare('INSERT INTO login_attempts (username, ip) VALUES (?, ?)')->execute([$username, $ip]);
    $pdo->exec('DELETE FROM login_attempts WHERE attempted_at < DATE_SUB(NOW(), INTERVAL 1 DAY)');

    $left = MAX_ATTEMPTS - ($fails + 1);
    $error = $left > 0
      ? "Wrong username or password. $left attempt(s) left."
      : 'Too many failed attempts. This account is locked for ' . LOCK_MINUTES . ' minutes.';
  }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Login - Kisomo Library</title>
  <link rel="stylesheet" href="style.css">
  <script src="theme.js"></script>
</head>
<body>
<div class="login-page">

  <div class="login-hero">
    <h1>Welcome to<br>Kisomo Library 📚</h1>
    <p>Discover books, request them in seconds and track everything you borrow, all in one place.</p>
    <div class="features">
      <div>🔎 Browse and search all available books</div>
      <div>📥 Request a book with one click</div>
      <div>⏰ Never miss a return date</div>
    </div>
  </div>

  <div class="login-form-side">
    <form class="login-form" method="post">
      <?= csrf_field() ?>
      <h2>Sign in</h2>
      <p class="sub">Enter your account details to continue.</p>

      <?php if (isset($_GET['registered'])): ?>
        <div class="msg ok">Account created successfully. You can now sign in.</div>
      <?php endif; ?>
      <?php if ($error): ?>
        <div class="msg err"><?= e($error) ?></div>
      <?php endif; ?>

      <label>Username</label>
      <input name="username" placeholder="e.g. amina" required autofocus>

      <label>Password</label>
      <input name="password" type="password" placeholder="Your password" required>

      <button type="submit">Login</button>

      <div class="link-row">New here? <a href="register.php">Create an account</a></div>
      <div class="link-row">Forgot your password? Visit the librarian with your ID to have it reset.</div>

     
      </div>
    </form>
  </div>

</div>
</body>
</html>