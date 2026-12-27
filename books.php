<?php
require_once 'config.php';
require_admin();
$page_title = 'Books';
$page_sub = 'Add, update, delete and search books';
$msg = ''; $err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

  // Delete
  if (!empty($_POST['delete_id'])) {
    $did = (int)$_POST['delete_id'];
    $c = $pdo->prepare('SELECT COUNT(*) FROM borrowings WHERE book_id=?');
    $c->execute([$did]);
    if ($c->fetchColumn() > 0) {
      $err = 'Cannot delete: this book has borrowing records.';
    } else {
      $pdo->prepare('DELETE FROM books WHERE id=?')->execute([$did]);
      $msg = 'Book deleted.';
    }

  // Add or update
  } else {
    $title  = trim($_POST['title'] ?? '');
    $author = trim($_POST['author'] ?? '');
    $isbn   = trim($_POST['isbn'] ?? '');
    $cat    = trim($_POST['category'] ?? '');
    $copies = max(1, (int)($_POST['copies'] ?? 1));

    if ($title === '' || $author === '') {
      $err = 'Title and author are required.';
    } elseif (!empty($_POST['id'])) {
      $pdo->prepare('UPDATE books SET title=?, author=?, isbn=?, category=?, copies=? WHERE id=?')
          ->execute([$title, $author, $isbn, $cat, $copies, (int)$_POST['id']]);
      $msg = 'Book updated.';
    } else {
      $pdo->prepare('INSERT INTO books (title, author, isbn, category, copies) VALUES (?,?,?,?,?)')
          ->execute([$title, $author, $isbn, $cat, $copies]);
      $msg = 'Book added.';
    }
  }
}

$edit = null;
if (isset($_GET['edit'])) {
  $s = $pdo->prepare('SELECT * FROM books WHERE id=?');
  $s->execute([(int)$_GET['edit']]);
  $edit = $s->fetch(PDO::FETCH_ASSOC);
}

$q = trim($_GET['q'] ?? '');
$s = $pdo->prepare("SELECT b.*,
    b.copies - (SELECT COUNT(*) FROM borrowings w WHERE w.book_id=b.id AND w.status='approved') AS available
  FROM books b
  WHERE b.title LIKE ? OR b.author LIKE ? OR b.isbn LIKE ? OR b.category LIKE ?
  ORDER BY b.title");
$like = "%$q%";
$s->execute([$like, $like, $like, $like]);
$books = $s->fetchAll(PDO::FETCH_ASSOC);

require 'header.php';
?>
<?php if ($msg): ?><div class="msg ok"><?= e($msg) ?></div><?php endif; ?>
<?php if ($err): ?><div class="msg err"><?= e($err) ?></div><?php endif; ?>

<div class="card">
  <h3><?= $edit ? 'Edit Book' : 'Add New Book' ?></h3>
  <form method="post">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= e($edit['id'] ?? '') ?>">
    <input name="title" placeholder="Title" value="<?= e($edit['title'] ?? '') ?>" required>
    <input name="author" placeholder="Author" value="<?= e($edit['author'] ?? '') ?>" required>
    <input name="isbn" placeholder="ISBN" value="<?= e($edit['isbn'] ?? '') ?>">
    <input name="category" placeholder="Category" value="<?= e($edit['category'] ?? '') ?>">
    <input name="copies" type="number" min="1" value="<?= e($edit['copies'] ?? 1) ?>" style="width:90px">
    <button type="submit"><?= $edit ? 'Update Book' : 'Add Book' ?></button>
    <?php if ($edit): ?><a class="btn light" href="books.php">Cancel</a><?php endif; ?>
  </form>
</div>

<form method="get" class="toolbar" style="margin-bottom:16px">
  <input name="q" placeholder="🔎 Search title, author, ISBN, category" value="<?= e($q) ?>" style="width:320px">
  <button type="submit">Search</button>
  <?php if ($q): ?><a class="btn light" href="books.php">Clear</a><?php endif; ?>
</form>

<div class="table-wrap">
  <table>
    <thead><tr><th>Title</th><th>Author</th><th>ISBN</th><th>Category</th><th>Copies</th><th>Available</th><th>Actions</th></tr></thead>
    <tbody>
      <?php foreach ($books as $b): ?>
      <tr>
        <td><b><?= e($b['title']) ?></b></td>
        <td><?= e($b['author']) ?></td>
        <td><?= e($b['isbn']) ?></td>
        <td><?= e($b['category']) ?></td>
        <td><?= e($b['copies']) ?></td>
        <td><span class="badge <?= $b['available'] > 0 ? 'available' : 'unavailable' ?>"><?= e($b['available']) ?></span></td>
        <td>
          <a class="btn small" href="?edit=<?= $b['id'] ?>">Edit</a>
          <form method="post" style="display:inline" onsubmit="return confirm('Delete this book?')">
            <?= csrf_field() ?>
            <input type="hidden" name="delete_id" value="<?= $b['id'] ?>">
            <button class="small danger">Delete</button>
          </form>
        </td>
      </tr>
      <?php endforeach; ?>
      <?php if (!$books): ?><tr><td colspan="7">No books found.</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>
<?php require 'footer.php'; ?>