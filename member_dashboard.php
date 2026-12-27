<?php
require_once 'config.php';
require_member();
$page_title = 'My Dashboard';
$page_sub = 'Your library activity';
$mid = (int)$_SESSION['member_id'];

$s = $pdo->prepare('SELECT full_name FROM members WHERE id=?');
$s->execute([$mid]);
$name = $s->fetchColumn() ?: $_SESSION['user'];

function count_for($pdo, $mid, $sql) {
  $s = $pdo->prepare($sql);
  $s->execute([$mid]);
  return $s->fetchColumn();
}
$borrowed = count_for($pdo, $mid, "SELECT COUNT(*) FROM borrowings WHERE member_id=? AND status='approved'");
$pending  = count_for($pdo, $mid, "SELECT COUNT(*) FROM borrowings WHERE member_id=? AND status='pending'");
$overdue  = count_for($pdo, $mid, "SELECT COUNT(*) FROM borrowings WHERE member_id=? AND status='approved' AND due_date < CURDATE()");

$s = $pdo->prepare("SELECT br.status, br.due_date, b.title FROM borrowings br
  JOIN books b ON b.id = br.book_id
  WHERE br.member_id=? AND br.status IN ('pending','approved')
  ORDER BY br.id DESC");
$s->execute([$mid]);
$active = $s->fetchAll(PDO::FETCH_ASSOC);

require 'header.php';
?>
<div class="welcome">
  <h2>Welcome back, <?= e($name) ?> 👋</h2>
  <p>Ready for your next great read?</p>
</div>

<div class="stats">
  <div class="stat"><div class="icon ic-blue">📖</div><div><b><?= e($borrowed) ?></b><span>Books I Have</span></div></div>
  <div class="stat"><div class="icon ic-orange">⏳</div><div><b><?= e($pending) ?></b><span>Pending Requests</span></div></div>
  <div class="stat"><div class="icon ic-red">⏰</div><div><b><?= e($overdue) ?></b><span>Overdue</span></div></div>
</div>

<h3>My Current Books &amp; Requests</h3>
<div class="table-wrap">
  <table>
    <thead><tr><th>Book</th><th>Status</th><th>Due Date</th></tr></thead>
    <tbody>
      <?php foreach ($active as $r): $late = $r['status'] === 'approved' && $r['due_date'] < date('Y-m-d'); ?>
      <tr>
        <td><b><?= e($r['title']) ?></b></td>
        <td><span class="badge <?= e($r['status']) ?>"><?= e(ucfirst($r['status'])) ?></span></td>
        <td><?= $r['due_date'] ? ($late ? '<span class="late">' . e($r['due_date']) . ' (overdue)</span>' : e($r['due_date'])) : '-' ?></td>
      </tr>
      <?php endforeach; ?>
      <?php if (!$active): ?><tr><td colspan="3">You have no active books or requests.</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>
<p><a class="btn" href="browse.php">🔎 Browse Books</a></p>
<?php require 'footer.php'; ?>