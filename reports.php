<?php
require_once 'config.php';
require_admin();
$page_title = 'Reports';
$page_sub = 'Library activity at a glance';

$titles = [
  'available' => 'Available Books',
  'borrowed'  => 'Borrowed Books',
  'overdue'   => 'Overdue Books',
  'history'   => 'Borrowing History',
];
$type = $_GET['type'] ?? 'available';
if (!isset($titles[$type])) $type = 'available';

if ($type === 'available') {
  $head = ['Title', 'Author', 'Category', 'Copies', 'Available'];
  $rows = $pdo->query("SELECT b.title, b.author, b.category, b.copies,
      b.copies - (SELECT COUNT(*) FROM borrowings w WHERE w.book_id=b.id AND w.status='approved') AS available
      FROM books b ORDER BY b.title")->fetchAll(PDO::FETCH_ASSOC);
} else {
  $where = [
    'borrowed' => "br.status = 'approved'",
    'overdue'  => "br.status = 'approved' AND br.due_date < CURDATE()",
    'history'  => '1=1',
  ][$type];
  $head = ['Member', 'Reg. No.', 'Book', 'Borrowed', 'Due', 'Returned', 'Status'];
  $rows = $pdo->query("SELECT m.full_name, m.reg_no, b.title,
      COALESCE(br.borrow_date, '-') AS borrow_date,
      COALESCE(br.due_date, '-') AS due_date,
      COALESCE(br.return_date, '-') AS return_date,
      br.status
      FROM borrowings br
      JOIN books b ON b.id = br.book_id
      JOIN members m ON m.id = br.member_id
      WHERE $where ORDER BY br.id DESC")->fetchAll(PDO::FETCH_ASSOC);
}

require 'header.php';
?>
<div class="toolbar noprint" style="margin-bottom:16px">
  <?php foreach ($titles as $k => $t): ?>
    <a class="btn small <?= $k === $type ? '' : 'light' ?>" href="?type=<?= $k ?>"><?= e($t) ?></a>
  <?php endforeach; ?>
  <button class="small success" onclick="window.print()">🖨 Print</button>
</div>

<h3><?= e($titles[$type]) ?></h3>
<div class="table-wrap">
  <table>
    <thead><tr><?php foreach ($head as $h): ?><th><?= e($h) ?></th><?php endforeach; ?></tr></thead>
    <tbody>
      <?php foreach ($rows as $r): ?>
      <tr>
        <?php foreach ($r as $k => $v): ?>
          <td>
            <?php if ($k === 'status'): ?>
              <span class="badge <?= e($v) ?>"><?= e(ucfirst($v)) ?></span>
            <?php else: ?>
              <?= e($v) ?>
            <?php endif; ?>
          </td>
        <?php endforeach; ?>
      </tr>
      <?php endforeach; ?>
      <?php if (!$rows): ?><tr><td colspan="<?= count($head) ?>">No records.</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>
<?php require 'footer.php'; ?>