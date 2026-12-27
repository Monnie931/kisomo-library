<?php
require_once 'config.php';
require_member();
$page_title = 'Browse Books';
$page_sub = 'Find a book and request it';
$mid = (int)$_SESSION['member_id'];
$msg = ''; $err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $book = (int)($_POST['book_id'] ?? 0);

  $c = $pdo->prepare("SELECT COUNT(*) FROM borrowings WHERE member_id=? AND book_id=? AND status IN ('pending','approved')");
  $c->execute([$mid, $book]);

  $a = $pdo->prepare("SELECT b.copies - (SELECT COUNT(*) FROM borrowings w WHERE w.book_id=b.id AND w.status='approved')
                      FROM books b WHERE b.id=?");
  $a->execute([$book]);
  $available = (int)$a->fetchColumn();

  if ($c->fetchColumn() > 0) {
    $err = 'You already have a pending request or this book is already with you.';
  } elseif ($available < 1) {
    $err = 'Sorry, no copies of this book are available right now.';
  } else {
    $pdo->prepare("INSERT INTO borrowings (book_id, member_id, request_date, status) VALUES (?, ?, CURDATE(), 'pending')")
        ->execute([$book, $mid]);
    $msg = 'Request sent! The librarian will review it soon.';
  }
}

$q = trim($_GET['q'] ?? '');
$s = $pdo->prepare("SELECT b.*,
    b.copies - (SELECT COUNT(*) FROM borrowings w WHERE w.book_id=b.id AND w.status='approved') AS available
  FROM books b
  WHERE b.title LIKE ? OR b.author LIKE ? OR b.category LIKE ? OR b.isbn LIKE ?
  ORDER BY b.title");
$like = "%$q%";
$s->execute([$like, $like, $like, $like]);
$books = $s->fetchAll(PDO::FETCH_ASSOC);

$m = $pdo->prepare("SELECT book_id, status FROM borrowings WHERE member_id=? AND status IN ('pending','approved')");
$m->execute([$mid]);
$mine = $m->fetchAll(PDO::FETCH_KEY_PAIR);

$covers = ['📘', '📗', '📙', '📕', '📓'];

require 'header.php';
?>
<?php if ($msg): ?><div class="msg ok"><?= e($msg) ?></div><?php endif; ?>
<?php if ($err): ?><div class="msg err"><?= e($err) ?></div><?php endif; ?>

<form method="get" class="toolbar" style="margin-bottom:20px">
  <input name="q" placeholder="🔎 Search by title, author or category" value="<?= e($q) ?>" style="width:340px">
  <button type="submit">Search</button>
  <?php if ($q): ?><a class="btn light" href="browse.php">Clear</a><?php endif; ?>
</form>

<div class="book-grid">
  <?php foreach ($books as $b): ?>
  <div class="book-card">
    <div class="book-cover"><?= $covers[$b['id'] % 5] ?></div>
    <div class="book-body">
      <h4><?= e($b['title']) ?></h4>
      <div class="author">by <?= e($b['author']) ?></div>
      <?php if ($b['category']): ?><span class="cat"><?= e($b['category']) ?></span><?php endif; ?>
      <div class="foot">
        <?php if ($b['available'] > 0): ?>
          <span class="badge available"><?= e($b['available']) ?> available</span>
        <?php else: ?>
          <span class="badge unavailable">Unavailable</span>
        <?php endif; ?>

        <?php if (isset($mine[$b['id']])): ?>
          <span class="badge <?= e($mine[$b['id']]) ?>"><?= e(ucfirst($mine[$b['id']])) ?></span>
        <?php elseif ($b['available'] > 0): ?>
          <form method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="book_id" value="<?= $b['id'] ?>">
            <button class="small">Request</button>
          </form>
        <?php endif; ?>
      </div>
    </div>
  </div>
  <?php endforeach; ?>
</div>
<?php if (!$books): ?><div class="card">No books found.</div><?php endif; ?>
<?php require 'footer.php'; ?>