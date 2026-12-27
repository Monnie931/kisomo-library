<?php
require_once 'config.php';
require_admin();
$page_title = 'Requests & Returns';
$page_sub = 'Approve or reject requests and record returned books';
$msg = ''; $err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $id = (int)($_POST['id'] ?? 0);
  $action = $_POST['action'] ?? '';

  if ($action === 'approve') {
    $s = $pdo->prepare("SELECT b.copies - (SELECT COUNT(*) FROM borrowings w WHERE w.book_id=b.id AND w.status='approved') AS available
      FROM borrowings br JOIN books b ON b.id = br.book_id
      WHERE br.id = ? AND br.status = 'pending'");
    $s->execute([$id]);
    $row = $s->fetch(PDO::FETCH_ASSOC);

    if (!$row) {
      $err = 'Request not found or already processed.';
    } elseif ($row['available'] < 1) {
      $err = 'No copies available to approve this request.';
    } else {
      $pdo->prepare("UPDATE borrowings SET status='approved', borrow_date=CURDATE(),
          due_date=DATE_ADD(CURDATE(), INTERVAL ? DAY) WHERE id=?")
          ->execute([LOAN_DAYS, $id]);
      $msg = 'Request approved. Book is due in ' . LOAN_DAYS . ' days.';
    }
  } elseif ($action === 'reject') {
    $pdo->prepare("UPDATE borrowings SET status='rejected' WHERE id=? AND status='pending'")->execute([$id]);
    $msg = 'Request rejected.';
  } elseif ($action === 'return') {
    $pdo->prepare("UPDATE borrowings SET status='returned', return_date=CURDATE() WHERE id=? AND status='approved'")->execute([$id]);
    $msg = 'Book marked as returned.';
  }
}

$pendingList = $pdo->query("SELECT br.id, br.request_date, b.title, m.full_name, m.reg_no
  FROM borrowings br
  JOIN books b ON b.id = br.book_id
  JOIN members m ON m.id = br.member_id
  WHERE br.status = 'pending' ORDER BY br.id")->fetchAll(PDO::FETCH_ASSOC);

$borrowedList = $pdo->query("SELECT br.id, br.borrow_date, br.due_date, b.title, m.full_name, m.reg_no
  FROM borrowings br
  JOIN books b ON b.id = br.book_id
  JOIN members m ON m.id = br.member_id
  WHERE br.status = 'approved' ORDER BY br.due_date")->fetchAll(PDO::FETCH_ASSOC);

require 'header.php';
?>
<?php if ($msg): ?><div class="msg ok"><?= e($msg) ?></div><?php endif; ?>
<?php if ($err): ?><div class="msg err"><?= e($err) ?></div><?php endif; ?>

<h3>Pending Requests</h3>
<div class="table-wrap" style="margin-bottom:28px">
  <table>
    <thead><tr><th>Member</th><th>Book</th><th>Requested</th><th>Action</th></tr></thead>
    <tbody>
      <?php foreach ($pendingList as $r): ?>
      <tr>
        <td><?= e($r['full_name']) ?> (<?= e($r['reg_no']) ?>)</td>
        <td><b><?= e($r['title']) ?></b></td>
        <td><?= e($r['request_date']) ?></td>
        <td>
          <form method="post" style="display:inline">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= $r['id'] ?>">
            <button class="small success" name="action" value="approve">Approve</button>
            <button class="small danger" name="action" value="reject" onclick="return confirm('Reject this request?')">Reject</button>
          </form>
        </td>
      </tr>
      <?php endforeach; ?>
      <?php if (!$pendingList): ?><tr><td colspan="4">No pending requests.</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>

<h3>Currently Borrowed Books</h3>
<div class="table-wrap">
  <table>
    <thead><tr><th>Member</th><th>Book</th><th>Borrowed</th><th>Due</th><th>Status</th><th>Action</th></tr></thead>
    <tbody>
      <?php foreach ($borrowedList as $r): $late = $r['due_date'] < date('Y-m-d'); ?>
      <tr>
        <td><?= e($r['full_name']) ?> (<?= e($r['reg_no']) ?>)</td>
        <td><b><?= e($r['title']) ?></b></td>
        <td><?= e($r['borrow_date']) ?></td>
        <td><?= e($r['due_date']) ?></td>
        <td><?= $late ? '<span class="late">Overdue</span>' : '<span class="badge approved">On time</span>' ?></td>
        <td>
          <form method="post" style="display:inline">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= $r['id'] ?>">
            <button class="small" name="action" value="return" onclick="return confirm('Mark as returned?')">Return</button>
          </form>
        </td>
      </tr>
      <?php endforeach; ?>
      <?php if (!$borrowedList): ?><tr><td colspan="6">No books are currently borrowed.</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>
<?php require 'footer.php'; ?>