<?php
require_once 'config.php';

if (!empty($_SESSION['user'])) {
  header('Location: login.php');
  exit;
}

$error = '';
$old = ['full_name' => '', 'reg_no' => '', 'phone' => '', 'email' => '', 'username' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  foreach ($old as $k => $v) { $old[$k] = trim($_POST[$k] ?? ''); }
  $password = $_POST['password'] ?? '';
  $confirm  = $_POST['confirm'] ?? '';

  if ($old['full_name'] === '' || $old['reg_no'] === '' || $old['username'] === '') {
    $error = 'Full name, registration number and username are required.';
  } elseif (!preg_match('/^[A-Za-z0-9_.]{3,30}$/', $old['username'])) {
    $error = 'Username must be 3-30 characters (letters, numbers, _ or .).';
  } elseif ($old['email'] !== '' && !filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
    $error = 'Please enter a valid email address.';
  } elseif (strlen($password) < 6) {
    $error = 'Password must be at least 6 characters.';
  } elseif ($password !== $confirm) {
    $error = 'Passwords do not match.';
  } else {
    $c = $pdo->prepare('SELECT COUNT(*) FROM users WHERE username = ?');
    $c->execute([$old['username']]);
    $u = $c->fetchColumn();

    $c = $pdo->prepare('SELECT COUNT(*) FROM members WHERE reg_no = ?');
    $c->execute([$old['reg_no']]);
    $r = $c->fetchColumn();

    if ($u > 0) {
      $error = 'That username is already taken.';
    } elseif ($r > 0) {
      $error = 'That registration number is already registered.';
    } else {
      try {
        $pdo->beginTransaction();
        $pdo->prepare('INSERT INTO members (reg_no, full_name, phone, email) VALUES (?,?,?,?)')
            ->execute([$old['reg_no'], $old['full_name'], $old['phone'], $old['email']]);
        $memberId = $pdo->lastInsertId();

        $pdo->prepare("INSERT INTO users (username, password, role, member_id) VALUES (?,?, 'member', ?)")
            ->execute([$old['username'], password_hash($password, PASSWORD_DEFAULT), $memberId]);
        $pdo->commit();

        header('Location: login.php?registered=1');
        exit;
      } catch (Exception $ex) {
        $pdo->rollBack();
        $error = 'Something went wrong. Please try again.';
      }
    }
  }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Register - Kisomo Library</title>
  <link rel="stylesheet" href="style.css">
  <script src="theme.js"></script>
</head>
<body>
<div class="login-page">

  <div class="login-hero">
    <h1>Join<br>Kisomo Library 📚</h1>
    <p>Create your free account and start borrowing books today.</p>
    <div class="features">
      <div>✅ Quick registration</div>
      <div>📚 Access to all library books</div>
      <div>📖 Track your borrowed books</div>
    </div>
  </div>

  <div class="login-form-side">
    <form class="login-form" method="post">
      <?= csrf_field() ?>
      <h2>Create account</h2>
      <p class="sub">Fill in your details to register.</p>

      <?php if ($error): ?><div class="msg err"><?= e($error) ?></div><?php endif; ?>

      <label>Full name</label>
      <input name="full_name" value="<?= e($old['full_name']) ?>" placeholder="e.g. Amina Juma" required>

      <div class="row2">
        <div>
          <label>Registration No.</label>
          <input name="reg_no" value="<?= e($old['reg_no']) ?>" placeholder="IT/003/2026" required>
        </div>
        <div>
          <label>Phone</label>
          <input name="phone" value="<?= e($old['phone']) ?>" placeholder="07XXXXXXXX">
        </div>
      </div>

      <label>Email (optional)</label>
      <input name="email" type="email" value="<?= e($old['email']) ?>" placeholder="you@example.com">

      <label>Username</label>
      <input name="username" value="<?= e($old['username']) ?>" placeholder="Choose a username" required>

      <div class="row2">
        <div>
          <label>Password</label>
          <input name="password" type="password" placeholder="Min 6 characters" required>
        </div>
        <div>
          <label>Confirm</label>
          <input name="confirm" type="password" placeholder="Repeat password" required>
        </div>
      </div>

      <button type="submit">Register</button>
      <div class="link-row">Already have an account? <a href="login.php">Sign in</a></div>
    </form>
  </div>

</div>
</body>
</html>