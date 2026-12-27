<?php require_once 'header.php';
$msg = ''; $err = '';
$LOAN_DAYS = 14;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'borrow') {
  $book = (int)$_POST['book_id']; $member = (int)$_POST['member_id'];
  $s = $pdo->prepare('SELECT copies - (SELECT COUNT(*) FROM borrowings WHERE book_id=? AND return_date IS NULL) FROM books WHERE id=?');
  $s->execute([$book, $book]);
  $available = (int)$s->fetchColumn();
  if ($available < 1) { $err = 'No copies of this book are available.'; }
  else {
    $pdo->prepare('INSERT INTO borrowings (book_id, member_id, borrow_date, due_date) VALUES (?,?,CURDATE(), DATE_ADD(CURDATE(), INTERVAL ? DAY))')
        ->execute([$book, $member, $LOAN_DAYS]);
    $msg = "Book issued. Due in $LOAN_DAYS days.";
  }
}

if (isset($_GET['return'])) {
  $pdo->prepare('UPDATE borrowings SET return_date=CURDATE() WHERE id=? AND return_date IS NULL')
      ->execute([(int)$_GET['return']]);
  $msg = 'Book returned.';
}

$books = $pdo->query('SELECT b.id, b.title FROM books b
          WHERE b.copies - (SELECT COUNT(*) FROM borrowings w WHERE w.book_id=b.id AND w.return_date IS NULL) > 0
          ORDER BY b.title')->fetchAll(PDO::FETCH_ASSOC);
$members = $pdo->query('SELECT id, reg_no, full_name FROM members ORDER BY full_name')->fetchAll(PDO::FETCH_ASSOC);
$active = $pdo->query('SELECT br.*, b.title, m.full_name, m.reg_no FROM borrowings br
          JOIN books b ON b.id=br.book_id JOIN members m ON m.id=br.member_id
          WHERE br.return_date IS NULL ORDER BY br.due_date')->fetchAll(PDO::FETCH_ASSOC);
?>
<h1>Borrowing &amp; Returns</h1>
<?php if ($msg): ?><div class="msg ok"><?= e($msg) ?></div><?php endif; ?>
<?php if ($err): ?><div class="msg err"><?= e($err) ?></div><?php endif; ?>

<div class="card">
  <h3>Issue a Book</h3>
  <form method="post">
    <input type="hidden" name="action" value="borrow">
    <select name="member_id" required>
      <option value="">-- Select member --</option>
      <?php foreach ($members as $m): ?><option value="<?= $m['id'] ?>"><?= e($m['full_name']) ?> (<?= e($m['reg_no']) ?>)</option><?php endforeach; ?>
    </select>
    <select name="book_id" required>
      <option value="">-- Select book --</option>
      <?php foreach ($books as $b): ?><option value="<?= $b['id'] ?>"><?= e($b['title']) ?></option><?php endforeach; ?>
    </select>
    <button type="submit">Issue Book</button>
  </form>
</div>

<h3>Currently Borrowed Books</h3>
<table>
  <tr><th>Member</th><th>Book</th><th>Borrowed</th><th>Due</th><th>Status</th><th>Action</th></tr>
  <?php foreach ($active as $r): $late = $r['due_date'] < date('Y-m-d'); ?>
  <tr>
    <td><?= e($r['full_name']) ?> (<?= e($r['reg_no']) ?>)</td>
    <td><?= e($r['title']) ?></td>
    <td><?= e($r['borrow_date']) ?></td>
    <td><?= e($r['due_date']) ?></td>
    <td><?= $late ? '<span class="late">Overdue</span>' : 'On time' ?></td>
    <td><a class="btn small" href="?return=<?= $r['id'] ?>" onclick="return confirm('Mark as returned?')">Return</a></td>
  </tr>
  <?php endforeach; ?>
  <?php if (!$active): ?><tr><td colspan="6">No books are currently borrowed.</td></tr><?php endif; ?>
</table>
<?php require 'footer.php'; ?>
