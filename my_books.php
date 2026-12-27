<?php
require_once 'config.php';
require_member();
$page_title = 'My Books';
$page_sub = 'Everything you have requested or borrowed';
$mid = (int)$_SESSION['member_id'];

$s = $pdo->prepare("SELECT br.*, b.title, b.author FROM borrowings br
  JOIN books b ON b.id = br.book_id
  WHERE br.member_id = ?
  ORDER BY br.id DESC");
$s->execute([$mid]);
$rows = $s->fetchAll(PDO::FETCH_ASSOC);

require 'header.php';
?>
<div class="table-wrap">
  <table>
    <thead><tr><th>Book</th><th>Requested</th><th>Borrowed</th><th>Due</th><th>Returned</th><th>Status</th></tr></thead>
    <tbody>
      <?php foreach ($rows as $r): $late = $r['status'] === 'approved' && $r['due_date'] < date('Y-m-d'); ?>
      <tr>
        <td><b><?= e($r['title']) ?></b><br><small><?= e($r['author']) ?></small></td>
        <td><?= e($r['request_date']) ?></td>
        <td><?= e($r['borrow_date'] ?? '-') ?></td>
        <td><?= $late ? '<span class="late">' . e($r['due_date']) . '</span>' : e($r['due_date'] ?? '-') ?></td>
        <td><?= e($r['return_date'] ?? '-') ?></td>
        <td><span class="badge <?= e($r['status']) ?>"><?= e(ucfirst($r['status'])) ?></span><?= $late ? ' <span class="late">Overdue</span>' : '' ?></td>
      </tr>
      <?php endforeach; ?>
      <?php if (!$rows): ?><tr><td colspan="6">You have not requested any book yet.</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>
<p><a class="btn" href="browse.php">🔎 Browse Books</a></p>
<?php require 'footer.php'; ?>