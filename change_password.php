<?php
require_once 'config.php';
require_login();

$page_title = 'Change Password';
$page_sub = 'Keep your account safe with a strong password';
$forced = !empty($_SESSION['must_change']);
$msg = ''; $err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $current = $_POST['current'] ?? '';
  $new     = $_POST['new'] ?? '';
  $confirm = $_POST['confirm'] ?? '';

  $st = $pdo->prepare('SELECT password FROM users WHERE id = ?');
  $st->execute([(int)$_SESSION['user_id']]);
  $hash = $st->fetchColumn();

  if (!$hash || !password_verify($current, $hash)) {
    $err = 'Your current password is incorrect.';
  } elseif (strlen($new) < 8 || !preg_match('/[A-Za-z]/', $new) || !preg_match('/\d/', $new)) {
    $err = 'New password must be at least 8 characters and contain both letters and numbers.';
  } elseif ($new === $current) {
    $err = 'New password must be different from the current one.';
  } elseif ($new !== $confirm) {
    $err = 'New passwords do not match.';
  } else {
    $pdo->prepare('UPDATE users SET password = ?, must_change = 0 WHERE id = ?')
        ->execute([password_hash($new, PASSWORD_DEFAULT), (int)$_SESSION['user_id']]);
    $_SESSION['must_change'] = 0;

    if ($forced) {
      header('Location: ' . ($_SESSION['role'] === 'admin' ? 'index.php' : 'member_dashboard.php'));
      exit;
    }
    $msg = 'Password changed successfully.';
  }
}

require 'header.php';
?>
<?php if ($forced): ?>
  <div class="msg err">For your security, you must choose a new password before continuing.</div>
<?php endif; ?>
<?php if ($msg): ?><div class="msg ok"><?= e($msg) ?></div><?php endif; ?>
<?php if ($err): ?><div class="msg err"><?= e($err) ?></div><?php endif; ?>

<div class="card" style="max-width:460px">
  <form method="post">
    <?= csrf_field() ?>
    <label><?= $forced ? 'Temporary password (given by the librarian)' : 'Current password' ?></label>
    <input name="current" type="password" style="width:100%" required>

    <label>New password</label>
    <input name="new" type="password" placeholder="Min 8 characters, letters and numbers" style="width:100%" required>

    <label>Confirm new password</label>
    <input name="confirm" type="password" style="width:100%" required>

    <button type="submit">Change Password</button>
  </form>
</div>
<?php require 'footer.php'; ?>