<?php
require_once 'config.php';
require_admin();
$page_title = 'Members';
$page_sub = 'Members register themselves; you can edit, delete, search and reset passwords';
$msg = ''; $err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

  // Delete member
  if (!empty($_POST['delete_id'])) {
    $id = (int)$_POST['delete_id'];
    $c = $pdo->prepare('SELECT COUNT(*) FROM borrowings WHERE member_id=?');
    $c->execute([$id]);
    if ($c->fetchColumn() > 0) {
      $err = 'Cannot delete: this member has borrowing records.';
    } else {
      $pdo->prepare('DELETE FROM users WHERE member_id=?')->execute([$id]);
      $pdo->prepare('DELETE FROM members WHERE id=?')->execute([$id]);
      $msg = 'Member deleted.';
    }

  // Reset password to a temporary one
  } elseif (!empty($_POST['reset_id'])) {
    $rid = (int)$_POST['reset_id'];
    $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghjkmnpqrstuvwxyz23456789';
    $tmp = '';
    for ($i = 0; $i < 8; $i++) { $tmp .= $chars[random_int(0, strlen($chars) - 1)]; }

    $st = $pdo->prepare("UPDATE users SET password = ?, must_change = 1 WHERE member_id = ? AND role = 'member'");
    $st->execute([password_hash($tmp, PASSWORD_DEFAULT), $rid]);

    if ($st->rowCount() > 0) {
      $n = $pdo->prepare('SELECT full_name FROM members WHERE id=?');
      $n->execute([$rid]);
      $msg = 'Temporary password for ' . $n->fetchColumn() . ': ' . $tmp . '  (verify the member\'s ID first. They will be asked to set a new password at login.)';
    } else {
      $err = 'This member has no login account.';
    }

  // Update member details
  } elseif (!empty($_POST['id'])) {
    $reg   = trim($_POST['reg_no'] ?? '');
    $name  = trim($_POST['full_name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');

    if ($reg === '' || $name === '') {
      $err = 'Registration number and full name are required.';
    } else {
      try {
        $pdo->prepare('UPDATE members SET reg_no=?, full_name=?, phone=?, email=? WHERE id=?')
            ->execute([$reg, $name, $phone, $email, (int)$_POST['id']]);
        $msg = 'Member updated.';
      } catch (PDOException $ex) {
        $err = 'That registration number already exists.';
      }
    }
  }
}

$edit = null;
if (isset($_GET['edit'])) {
  $s = $pdo->prepare('SELECT * FROM members WHERE id=?');
  $s->execute([(int)$_GET['edit']]);
  $edit = $s->fetch(PDO::FETCH_ASSOC);
}

$q = trim($_GET['q'] ?? '');
$s = $pdo->prepare('SELECT m.*, u.username FROM members m
  LEFT JOIN users u ON u.member_id = m.id
  WHERE m.reg_no LIKE ? OR m.full_name LIKE ? OR u.username LIKE ?
  ORDER BY m.full_name');
$like = "%$q%";
$s->execute([$like, $like, $like]);
$members = $s->fetchAll(PDO::FETCH_ASSOC);

require 'header.php';
?>
<?php if ($msg): ?><div class="msg ok"><?= e($msg) ?></div><?php endif; ?>
<?php if ($err): ?><div class="msg err"><?= e($err) ?></div><?php endif; ?>

<?php if ($edit): ?>
<div class="card">
  <h3>Edit Member</h3>
  <form method="post">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= e($edit['id']) ?>">
    <input name="reg_no" placeholder="Registration No." value="<?= e($edit['reg_no']) ?>" required>
    <input name="full_name" placeholder="Full name" value="<?= e($edit['full_name']) ?>" required>
    <input name="phone" placeholder="Phone" value="<?= e($edit['phone']) ?>">
    <input name="email" type="email" placeholder="Email" value="<?= e($edit['email']) ?>">
    <button type="submit">Update Member</button>
    <a class="btn light" href="members.php">Cancel</a>
  </form>
</div>
<?php endif; ?>

<form method="get" class="toolbar" style="margin-bottom:16px">
  <input name="q" placeholder="🔎 Search name, reg. no. or username" value="<?= e($q) ?>" style="width:320px">
  <button type="submit">Search</button>
  <?php if ($q): ?><a class="btn light" href="members.php">Clear</a><?php endif; ?>
</form>

<div class="table-wrap">
  <table>
    <thead><tr><th>Reg. No.</th><th>Full Name</th><th>Phone</th><th>Email</th><th>Username</th><th>Actions</th></tr></thead>
    <tbody>
      <?php foreach ($members as $m): ?>
      <tr>
        <td><?= e($m['reg_no']) ?></td>
        <td><b><?= e($m['full_name']) ?></b></td>
        <td><?= e($m['phone']) ?></td>
        <td><?= e($m['email']) ?></td>
        <td><?= e($m['username'] ?? '-') ?></td>
        <td>
          <a class="btn small" href="?edit=<?= $m['id'] ?>">Edit</a>

          <form method="post" style="display:inline" onsubmit="return confirm('Reset this member\'s password?')">
            <?= csrf_field() ?>
            <input type="hidden" name="reset_id" value="<?= $m['id'] ?>">
            <button class="small success">Reset Password</button>
          </form>

          <form method="post" style="display:inline" onsubmit="return confirm('Delete this member?')">
            <?= csrf_field() ?>
            <input type="hidden" name="delete_id" value="<?= $m['id'] ?>">
            <button class="small danger">Delete</button>
          </form>
        </td>
      </tr>
      <?php endforeach; ?>
      <?php if (!$members): ?><tr><td colspan="6">No members found.</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>
<?php require 'footer.php'; ?>