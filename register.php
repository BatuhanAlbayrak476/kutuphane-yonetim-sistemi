<?php
require 'config.php';
require_once 'includes/auth.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (mb_strlen($fullName) < 2 || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 6) {
        $error = 'Ad soyad (en az 2 karakter), gecerli e-posta ve en az 6 karakter parola girin.';
    } else {
        $check = $pdo->prepare("SELECT id FROM users WHERE email = :email LIMIT 1");
        $check->execute(['email' => $email]);
        if ($check->fetch()) {
            $error = 'Bu e-posta zaten kayitli.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $ins = $pdo->prepare("INSERT INTO users (full_name, email, password_hash, role) VALUES (:full_name, :email, :password_hash, 'member')");
            $ins->execute([
                'full_name'     => $fullName,
                'email'         => $email,
                'password_hash' => $hash,
            ]);
            $success = 'Kayit tamamlandi. Simdi giris yapabilirsiniz.';
        }
    }
}

$pageTitle = 'Kayit Ol - B2 Kutuphane';
require 'includes/header.php';
?>
<section class="card">
    <h1>Uye Kaydi</h1>
    <?php if ($error !== ''): ?>
        <div class="alert alert-error"><?= e($error) ?></div>
    <?php endif; ?>
    <?php if ($success !== ''): ?>
        <div class="alert alert-ok"><?= e($success) ?></div>
    <?php endif; ?>
    <form method="post" data-validate>
        <div class="form-row">
            <label for="full_name">Ad Soyad</label>
            <input id="full_name" type="text" name="full_name" data-req required>
        </div>
        <div class="form-row">
            <label for="email">E-posta</label>
            <input id="email" type="email" name="email" data-req required>
        </div>
        <div class="form-row">
            <label for="password">Parola</label>
            <input id="password" type="password" name="password" data-req required>
        </div>
        <button type="submit">Kayit Ol</button>
    </form>
</section>
<?php require 'includes/footer.php'; ?>