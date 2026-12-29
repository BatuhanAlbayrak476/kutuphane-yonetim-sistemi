<?php
require 'config.php';
require_once 'includes/auth.php';

$message = '';
$error = '';
$user = current_user();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'borrow') {
    require_login();
    $bookId = (int) ($_POST['book_id'] ?? 0);
    $dueDate = $_POST['due_date'] ?? '';

    if ($bookId <= 0 || $dueDate === '') {
        $error = 'Gecerli kitap ve son teslim tarihi secin.';
    } else {
        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare("SELECT id, status FROM books WHERE id = :id FOR UPDATE");
            $stmt->execute(['id' => $bookId]);
            $book = $stmt->fetch();

            if (!$book || $book['status'] !== 'available') {
                throw new RuntimeException('Bu kitap su anda oduncte; tekrar odunc alinamaz.');
            }

            $loanedAt = date('Y-m-d');
            $ins = $pdo->prepare("INSERT INTO loans (user_id, book_id, loaned_at, due_date) VALUES (:user_id, :book_id, :loaned_at, :due_date)");
            $ins->execute([
                'user_id'   => $user['id'],
                'book_id'   => $bookId,
                'loaned_at' => $loanedAt,
                'due_date'  => $dueDate,
            ]);

            $upd = $pdo->prepare("UPDATE books SET status = 'loaned' WHERE id = :id");
            $upd->execute(['id' => $bookId]);

            $pdo->commit();
            $message = 'Kitap basariyla odunc alindi.';
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $error = $ex->getMessage();
        }
    }
}

$search = trim($_GET['q'] ?? '');
if ($search !== '') {
    $stmt = $pdo->prepare("SELECT * FROM books WHERE title LIKE :q OR author LIKE :q OR isbn LIKE :q ORDER BY id DESC");
    $stmt->execute(['q' => '%' . $search . '%']);
} else {
    $stmt = $pdo->query("SELECT * FROM books ORDER BY id DESC");
}
$books = $stmt->fetchAll();

$pageTitle = 'Kitaplar - B2 Kutuphane';
require 'includes/header.php';
?>
<section class="card">
    <h1>Kitap Katalogu</h1>
    <?php if ($message !== ''): ?>
        <div class="alert alert-ok"><?= e($message) ?></div>
    <?php endif; ?>
    <?php if ($error !== ''): ?>
        <div class="alert alert-error"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="get" class="form-row">
        <label for="bookSearch">Kitap, Yazar veya ISBN Ara</label>
        <input id="bookSearch" type="text" name="q" value="<?= e($search) ?>" placeholder="Ornek: Algoritmalar">
    </form>
</section>

<section class="grid">
    <?php foreach ($books as $book): ?>
        <?php $searchBlob = mb_strtolower($book['title'] . ' ' . $book['author'] . ' ' . $book['isbn']); ?>
        <article class="book-card" data-book-item data-search="<?= e($searchBlob) ?>">
            <?php if (!empty($book['cover_path'])): ?>
                <img class="cover-thumb" src="<?= e($book['cover_path']) ?>" alt="<?= e($book['title']) ?>">
            <?php endif; ?>
            <h3><?= e($book['title']) ?></h3>
            <p>Yazar: <?= e($book['author']) ?></p>
            <p>ISBN: <?= e($book['isbn']) ?></p>
            <?php if ($book['status'] === 'available'): ?>
                <p><span class="badge badge-ok">Musait</span></p>
                <?php if ($user): ?>
                    <form method="post" data-validate>
                        <input type="hidden" name="action" value="borrow">
                        <input type="hidden" name="book_id" value="<?= (int) $book['id'] ?>">
                        <div class="form-row">
                            <label for="due_<?= (int) $book['id'] ?>">Son Teslim Tarihi</label>
                            <input id="due_<?= (int) $book['id'] ?>" type="date" name="due_date" min="<?= e(date('Y-m-d')) ?>" data-req required>
                        </div>
                        <button type="submit">Odunc Al</button>
                    </form>
                <?php else: ?>
                    <a class="btn" href="login.php">Odunc almak icin giris yap</a>
                <?php endif; ?>
            <?php else: ?>
                <p><span class="badge badge-warn">Oduncte (Tekrar Alinamaz)</span></p>
            <?php endif; ?>
        </article>
    <?php endforeach; ?>
</section>
<?php require 'includes/footer.php'; ?>