<?php
$pageTitle = $pageTitle ?? 'Sistem Informasi Barang Hilang dan Ditemukan';
$flashMessage = get_flash();
$currentScript = basename($_SERVER['PHP_SELF'] ?? 'index.php');
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="description" content="TEMUKAMPUS - Sistem Informasi Barang Hilang dan Ditemukan STMIK Palangka Raya.">
<meta name="theme-color" content="#f7f9fc">
<title><?= e($pageTitle) ?> | TEMUKAMPUS</title>
<link rel="stylesheet" href="<?= e(asset_url('assets/css/style.css')) ?>">
<script src="<?= e(asset_url('assets/js/script.js')) ?>" defer></script>
</head>
<body>
<header class="site-header">
  <div class="header-inner">
    <a class="brand" href="<?= e(url()) ?>" aria-label="TEMUKAMPUS - Beranda"><span class="brand-mark">T</span><span><strong>TEMUKAMPUS</strong><small>STMIK Palangka Raya</small></span></a>
    <button class="nav-toggle" type="button" data-nav-toggle aria-expanded="false" aria-controls="main-navigation" aria-label="Buka menu navigasi"><span></span><span></span><span></span></button>
    <nav class="main-nav" id="main-navigation" aria-label="Navigasi utama">
      <a href="<?= e(url()) ?>" class="<?= $currentScript==='index.php'?'active':'' ?>" <?= $currentScript==='index.php'?'aria-current="page"':'' ?>>Beranda</a>
      <a href="<?= e(url('index.php#daftar-barang')) ?>">Cari Barang</a>
      <a href="<?= e(url('lacak.php')) ?>" class="<?= $currentScript==='lacak.php'?'active':'' ?>" <?= $currentScript==='lacak.php'?'aria-current="page"':'' ?>>Lacak Laporan</a>
      <a class="nav-cta" href="<?= e(url('lapor.php')) ?>">Buat Laporan <span aria-hidden="true">→</span></a>
      <a class="nav-admin" href="<?= e(url('admin/login.php')) ?>">Admin</a>
    </nav>
  </div>
</header>
<?php if ($flashMessage): ?><div class="container flash flash-<?= e($flashMessage['type']) ?>" role="status"><?= e($flashMessage['message']) ?></div><?php endif; ?>
