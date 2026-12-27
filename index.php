<?php
require_once 'config.php';
require_admin();
$page_title = 'Dashboard';
$page_sub = 'Overview of the library today';

$copies   = $pdo->query('SELECT COALESCE(SUM(copies),0) FROM books')->fetchColumn();
$members  = $pdo->query('SELECT COUNT(*) FROM members')->fetchColumn();
$pending  = $pdo->query("SELECT COUNT(*) FROM borrowings WHERE status='pending'")->fetchColumn();
$borrowed = $pdo->query("SELECT COUNT(*) FROM borrowings WHERE status='approved'")->fetchColumn();
$overdue  = $pdo->query("SELECT COUNT(*) FROM borrowings WHERE status='approved' AND due_date < CURDATE()")->fetchColumn();

$recent = $pdo->query("SELECT b.title, m.full_name, br.request_date
  FROM borrowings br
  JOIN books b ON b.id = br.book_id
  JOIN members m ON m.id = br.member_id
  WHERE br.status = 'pending'
  ORDER BY br.id DESC LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);

require 'header.php';
?>
<div class="welcome">
  <h2>Hello, <?= e($_SESSION['user']) ?> 👋</h2>
  <p>You have <b><?= e($pending) ?></b> pending request(s) waiting for your decision.</p>
</div>

<div class="stats">
  <div class="stat"><div class="icon ic-blue">📚</div><div><b><?= e($copies) ?></b><span>Total Book Copies</span></div></div>
  <div class="stat"><div class="icon ic-green">👥</div><div><b><?= e($members) ?></b><span>Members</span></div></div>
  <div class="stat"><div class="icon ic-orange">📥</div><div><b><?= e($pending) ?></b><span>Pending Requests</span></div></div>
  <div class="stat"><div class="icon ic-blue">📖</div><div><b><?= e($borrowed) ?></b><span>Currently Borrowed</span></div></div>
  <div class="stat"><div class="icon ic-red">⏰</div><div><b><?= e($overdue) ?></b><span>Overdue</span></div></div>
</div>

<h3>Latest Pending Requests</h3>
<div class="table-wrap">
  <table>
    <thead><tr><th>Member</th><th>Book</th><th>Requested</th></tr></thead>
    <tbody>
      <?php foreach ($recent as $r): ?>
        <tr><td><?= e($r['full_name']) ?></td><td><?= e($r['title']) ?></td><td><?= e($r['request_date']) ?></td></tr>
      <?php endforeach; ?>
      <?php if (!$recent): ?><tr><td colspan="3">No pending requests.</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>
<p><a class="btn" href="requests.php">Go to Requests &amp; Returns</a></p>
<?php require 'footer.php'; ?>