<?php
require 'config.php';
require_once 'includes/auth.php';
require_admin();

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add_book') {
        $title = trim($_POST['title'] ?? '');
        $author = trim($_POST['author'] ?? '');
        $isbn = trim($_POST['isbn'] ?? '');
        $coverPath = null;

        if ($title === '' || $author === '' || $isbn === '') {
            $error = 'Kitap adi, yazar ve ISBN zorunludur.';
        } elseif (!empty($_FILES['cover']['name'])) {
            $file = $_FILES['cover'];
            if ($file['error'] !== UPLOAD_ERR_OK) {
                $error = 'Dosya yukleme hatasi.';
            } elseif ($file['size'] > 1048576) {
                $error = 'Kapak gorseli en fazla 1 MB olabilir.';
            } else {
                $finfo = new finfo(FILEINFO_MIME_TYPE);
                $mime = $finfo->file($file['tmp_name']);
                $extMap = ['image/jpeg' => 'jpg', 'image/png' => 'png'];
                if (!isset($extMap[$mime])) {
                    $error = 'Yalnizca JPG veya PNG yuklenebilir.';
                } else {
                    if (!is_dir(__DIR__ . '/uploads')) {
                        mkdir(__DIR__ . '/uploads', 0755, true);
                    }
                    $filename = 'cover_' . bin2hex(random_bytes(6)) . '.' . $extMap[$mime];
                    $dest = __DIR__ . '/uploads/' . $filename;
                    if (move_uploaded_file($file['tmp_name'], $dest)) {
                        $coverPath = 'uploads/' . $filename;
                    } else {
                        $error = 'Dosya tasinamadi.';
                    }
                }
            }
        }

        if ($error === '') {
            $stmt = $pdo->prepare("INSERT INTO books (title, author, isbn, cover_path, status) VALUES (:title, :author, :isbn, :cover_path, 'available')");
            $stmt->execute([
                'title'      => $title,
                'author'     => $author,
                'isbn'       => $isbn,
                'cover_path' => $coverPath,
            ]);
            $message = 'Kitap eklendi.';
        }
    } elseif ($action === 'update_book') {
        $id = (int) ($_POST['id'] ?? 0);
        $title = trim($_POST['title'] ?? '');
        $author = trim($_POST['author'] ?? '');
        if ($id > 0 && $title !== '' && $author !== '') {
            $stmt = $pdo->prepare("UPDATE books SET title = :title, author = :author WHERE id = :id");
            $stmt->execute(['title' => $title, 'author' => $author, 'id' => $id]);
            $message = 'Kitap guncellendi.';
        }
    } elseif ($action === 'delete_book') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
            $stmt = $pdo->prepare("DELETE FROM books WHERE id = :id");
            $stmt->execute(['id' => $id]);
            $message = 'Kitap silindi.';
        }
    }
}

$overdueStmt = $pdo->query(
    "SELECT l.id, u.full_name, u.email, b.title, l.loaned_at, l.due_date
     FROM loans l
     JOIN users u ON u.id = l.user_id
     JOIN books b ON b.id = l.book_id
     WHERE l.returned_at IS NULL AND l.due_date < CURDATE()
     ORDER BY l.due_date ASC"
);
$overdueLoans = $overdueStmt->fetchAll();

$books = $pdo->query("SELECT * FROM books ORDER BY id DESC")->fetchAll();

$pageTitle = 'Yonetim - B2 Kutuphane';
require 'includes/header.php';
?>
<section class="card">
    <h1>Yonetim Paneli</h1>
    <?php if ($message !== ''): ?>
        <div class="alert alert-ok"><?= e($message) ?></div>
    <?php endif; ?>
    <?php if ($error !== ''): ?>
        <div class="alert alert-error"><?= e($error) ?></div>
    <?php endif; ?>

    <h2>Yeni Kitap Ekle</h2>
    <form method="post" enctype="multipart/form-data" data-validate>
        <input type="hidden" name="action" value="add_book">
        <div class="form-row">
            <label for="title">Kitap Adi</label>
            <input id="title" type="text" name="title" data-req required>
        </div>
        <div class="form-row">
            <label for="author">Yazar</label>
            <input id="author" type="text" name="author" data-req required>
        </div>
        <div class="form-row">
            <label for="isbn">ISBN</label>
            <input id="isbn" type="text" name="isbn" data-req required>
        </div>
        <div class="form-row">
            <label for="cover">Kapak Gorseli (JPG/PNG, max 1 MB)</label>
            <input id="cover" type="file" name="cover" accept=".jpg,.jpeg,.png">
        </div>
        <button type="submit">Kaydet</button>
    </form>
</section>

<section class="card">
    <h2>Gecikmis Oduncler Listesi</h2>
    <table>
        <thead>
            <tr>
                <th>Uye</th>
                <th>E-posta</th>
                <th>Kitap</th>
                <th>Alis</th>
                <th>Son Teslim</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!$overdueLoans): ?>
                <tr><td colspan="5">Gecikmis kayit yok.</td></tr>
            <?php else: ?>
                <?php foreach ($overdueLoans as $row): ?>
                    <tr>
                        <td><?= e($row['full_name']) ?></td>
                        <td><?= e($row['email']) ?></td>
                        <td><?= e($row['title']) ?></td>
                        <td><?= e($row['loaned_at']) ?></td>
                        <td><span class="badge badge-late"><?= e($row['due_date']) ?></span></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</section>

<section class="card">
    <h2>Kitap Yonetimi (CRUD)</h2>
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Baslik & Yazar</th>
                <th>Durum</th>
                <th>Islemler</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($books as $book): ?>
                <tr>
                    <td><?= (int) $book['id'] ?></td>
                    <td>
                        <form method="post" class="grid">
                            <input type="hidden" name="action" value="update_book">
                            <input type="hidden" name="id" value="<?= (int) $book['id'] ?>">
                            <input type="text" name="title" value="<?= e($book['title']) ?>" required>
                            <input type="text" name="author" value="<?= e($book['author']) ?>" required>
                            <button type="submit">Guncelle</button>
                        </form>
                    </td>
                    <td><?= e($book['status']) ?></td>
                    <td>
                        <form method="post" onsubmit="return confirm('Silinsin mi?');">
                            <input type="hidden" name="action" value="delete_book">
                            <input type="hidden" name="id" value="<?= (int) $book['id'] ?>">
                            <button type="submit" class="danger">Sil</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</section>
<?php require 'includes/footer.php'; ?>
