<?php
require 'config.php';
$pageTitle = 'Ana Sayfa - B2 Kutuphane';
require 'includes/header.php';

$stmt = $pdo->query("SELECT id, title, author, isbn, cover_path, status FROM books ORDER BY id DESC LIMIT 6");
$books = $stmt->fetchAll();
?>
<section class="card">
    <h1>Kucuk Kutuphane Odunc Verme Sistemi</h1>
    <p>Kitaplari inceleyin, musait olanlari odunc alin ve teslim tarihlerini takip edin.</p>
</section>

<section class="card">
    <h2>Son Eklenen Kitaplar</h2>
    <div class="grid">
        <?php foreach ($books as $book): ?>
            <article class="book-card">
                <?php if (!empty($book['cover_path'])): ?>
                    <img class="cover-thumb" src="<?= e($book['cover_path']) ?>" alt="<?= e($book['title']) ?>">
                <?php endif; ?>
                <h3><?= e($book['title']) ?></h3>
                <p>Yazar: <?= e($book['author']) ?></p>
                <p>ISBN: <?= e($book['isbn']) ?></p>
                <?php if ($book['status'] === 'available'): ?>
                    <span class="badge badge-ok">Musait</span>
                <?php else: ?>
                    <span class="badge badge-warn">Oduncte</span>
                <?php endif; ?>
            </article>
        <?php endforeach; ?>
    </div>
</section>
<?php require 'includes/footer.php'; ?>