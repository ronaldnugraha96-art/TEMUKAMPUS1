<?php
declare(strict_types=1);
require_once __DIR__.'/config/bootstrap.php';
$code=strtoupper(trim((string)($_GET['kode']??'')));
$stmt=$pdo->prepare('SELECT kode_klaim,status_klaim FROM klaim_barang WHERE kode_klaim=:code LIMIT 1');$stmt->execute(['code'=>$code]);$claim=$stmt->fetch();
if(!$claim){http_response_code(404);exit('Klaim tidak ditemukan.');}
$pin=$_SESSION['tracking_claim_pins'][$code]??null;$pageTitle='Klaim Terkirim';require __DIR__.'/includes/public_header.php';
?>
<main class="container section narrow-container"><section class="success-card"><div class="success-mark">✓</div><span class="eyebrow">Klaim berhasil dikirim</span><h1>Klaim Anda sedang diperiksa.</h1><p>Administrator akan memeriksa bukti kepemilikan sebelum mengambil keputusan.</p><div class="report-code-box"><small>KODE KLAIM</small><strong><?= e($claim['kode_klaim']) ?></strong></div><?php if($pin): ?><div class="tracking-secret"><small>PIN PELACAKAN RAHASIA</small><strong><?= e($pin) ?></strong><p>Simpan kode dan PIN ini untuk memeriksa status klaim. PIN tidak dapat ditampilkan kembali jika hilang.</p></div><?php endif; ?><a class="button button-primary" href="<?= e(url('lacak.php')) ?>">Lacak Status Klaim</a><a class="button button-secondary" href="<?= e(url()) ?>">Kembali ke Beranda</a></section></main>
<?php require __DIR__.'/includes/public_footer.php'; ?>
