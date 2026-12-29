<?php
require 'config.php';
require_once 'includes/auth.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $error = 'E-posta ve parola zorunludur.';
    } else {
        $stmt = $pdo->prepare("SELECT id, full_name, email, password_hash, role FROM users WHERE email = :email LIMIT 1");
        $stmt->execute(['email' => $email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['user'] = [
                'id'        => (int) $user['id'],
                'full_name' => $user['full_name'],
                'email'     => $user['email'],
                'role'      => $user['role'],
            ];
            header('Location: books.php');
            exit;
        }
        $error = 'Hatali e-posta veya parola.';
    }
}

$pageTitle = 'Giris - B2 Kutuphane';
require 'includes/header.php';
?>
<section class="card">
    <h1>Giris Yap</h1>
    <?php if ($error !== ''): ?>
        <div class="alert alert-error"><?= e($error) ?></div>
    <?php endif; ?>
    <form method="post" data-validate>
        <div class="form-row">
            <label for="email">E-posta</label>
            <input id="email" type="email" name="email" data-req required>
        </div>
        <div class="form-row">
            <label for="password">Parola</label>
            <input id="password" type="password" name="password" data-req required>
        </div>
        <button type="submit">Giris Yap</button>
    </form>
</section>
<?php require 'includes/footer.php'; ?>