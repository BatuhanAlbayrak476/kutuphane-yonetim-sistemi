<?php
require 'config.php';
require_once 'includes/auth.php';
require_login();

$user = current_user();
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'return') {
    $loanId = (int) ($_POST['loan_id'] ?? 0);
    $stmt = $pdo->prepare("SELECT id, book_id FROM loans WHERE id = :id AND user_id = :user_id AND returned_at IS NULL");
    $stmt->execute(['id' => $loanId, 'user_id' => $user['id']]);
    $loan = $stmt->fetch();

    if ($loan) {
        $pdo->beginTransaction();
        $pdo->prepare("UPDATE loans SET returned_at = :d WHERE id = :id")
            ->execute(['d' => date('Y-m-d'), 'id' => $loan['id']]);
        $pdo->prepare("UPDATE books SET status = 'available' WHERE id = :id")
            ->execute(['id' => $loan['book_id']]);
        $pdo->commit();
        $message = 'Kitap iade edildi.';
    }
}

$stmt = $pdo->prepare(
    "SELECT l.id, b.title, b.author, l.loaned_at, l.due_date, l.returned_at
     FROM loans l
     JOIN books b ON b.id = l.book_id
     WHERE l.user_id = :user_id
     ORDER BY l.id DESC"
);
$stmt->execute(['user_id' => $user['id']]);
$loans = $stmt->fetchAll();

$pageTitle = 'Odunclerim - B2 Kutuphane';
require 'includes/header.php';
?>
<section class="card">
    <h1>Odunc Aldigim Kitaplar</h1>
    <?php if ($message !== ''): ?>
        <div class="alert alert-ok"><?= e($message) ?></div>
    <?php endif; ?>

    <table>
        <thead>
            <tr>
                <th>Kitap</th>
                <th>Alis</th>
                <th>Son Teslim</th>
                <th>Durum</th>
                <th>Islem</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($loans as $loan): ?>
                <?php $isLate = ($loan['returned_at'] === null && $loan['due_date'] < date('Y-m-d')); ?>
                <tr>
                    <td><?= e($loan['title']) ?> (<?= e($loan['author']) ?>)</td>
                    <td><?= e($loan['loaned_at']) ?></td>
                    <td><?= e($loan['due_date']) ?></td>
                    <td>
                        <?php if ($loan['returned_at'] !== null): ?>
                            <span class="badge badge-ok">Iade Edildi (<?= e($loan['returned_at']) ?>)</span>
                        <?php elseif ($isLate): ?>
                            <span class="badge badge-late">Gecikmis</span>
                        <?php else: ?>
                            <span class="badge badge-warn">Devam Ediyor</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($loan['returned_at'] === null): ?>
                            <form method="post">
                                <input type="hidden" name="action" value="return">
                                <input type="hidden" name="loan_id" value="<?= (int) $loan['id'] ?>">
                                <button type="submit" class="secondary">Iade Et</button>
                            </form>
                        <?php else: ?>
                            -
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</section>
<?php require 'includes/footer.php'; ?>