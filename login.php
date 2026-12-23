<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/config/bootstrap.php';
if (admin_logged_in()) redirect('admin/dashboard.php');
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $error = 'Sesi formulir tidak valid. Muat ulang halaman dan coba kembali.';
    } else {
        $username = trim((string)($_POST['username'] ?? ''));
        $password = (string)($_POST['password'] ?? '');
        $stmt = $pdo->prepare('SELECT id_admin,nama_admin,username,password_hash,status_aktif FROM admin_users WHERE username=:username LIMIT 1');
        $stmt->execute(['username'=>$username]); $admin = $stmt->fetch();
        if ($admin && (int)$admin['status_aktif'] === 1 && password_verify($password, $admin['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['admin_id'] = (int)$admin['id_admin'];
            $_SESSION['admin_name'] = $admin['nama_admin'];
            $_SESSION['admin_username'] = $admin['username'];
            set_flash('success','Selamat datang, ' . $admin['nama_admin'] . '.');
            redirect('admin/dashboard.php');
        }
        $error = 'Username atau password tidak sesuai.';
    }
}
$pageTitle='Login Administrator'; require dirname(__DIR__).'/includes/public_header.php';
?>
<main class="container login-wrap"><section class="login-card"><span class="eyebrow">Area administrator</span><h1>Masuk ke TEMUKAMPUS</h1><p>Gunakan akun administrator untuk memeriksa dan mengelola laporan barang.</p>
<?php if($error): ?><div class="form-errors"><?= e($error) ?></div><?php endif; ?>
<form method="post" action="<?= e(url('admin/login.php')) ?>" class="stack-form"><?= csrf_field() ?><label>Username<input name="username" autocomplete="username" required maxlength="50" value="<?= e($_POST['username'] ?? '') ?>"></label><label>Password<input type="password" name="password" autocomplete="current-password" required></label><button class="button button-primary" type="submit">Login Administrator</button></form><a class="back-link" href="<?= e(url()) ?>">← Kembali ke website</a></section></main>
<?php require dirname(__DIR__).'/includes/public_footer.php'; ?>
