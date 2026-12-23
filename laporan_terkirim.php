<?php
declare(strict_types=1);
require_once __DIR__ . '/config/bootstrap.php';
$code = strtoupper(trim((string)($_GET['kode'] ?? '')));
$stmt = $pdo->prepare("SELECT kode_laporan,judul,status_laporan,created_at FROM barang WHERE kode_laporan=:code LIMIT 1");
$stmt->execute(['code' => $code]);
$item = $stmt->fetch();
if (!$item) { http_response_code(404); exit('Laporan tidak ditemukan.'); }
$pin = $_SESSION['tracking_report_pins'][$code] ?? null;
$pageTitle = 'Laporan Terkirim';
require __DIR__ . '/includes/public_header.php';
?>
<main class="container section narrow-container">
 <section class="success-card">
  <div class="success-mark">✓</div><span class="eyebrow">Laporan berhasil dikirim</span>
  <h1>Terima kasih telah melapor.</h1>
  <p>Laporan Anda tersimpan dengan status <strong>Menunggu Verifikasi</strong>. Laporan belum tampil di halaman publik sampai diperiksa administrator.</p>
  <div class="report-code-box"><small>KODE LAPORAN</small><strong><?= e($item['kode_laporan']) ?></strong><span><?= e($item['judul']) ?></span></div>
  <?php if ($pin): ?>
   <div class="tracking-secret"><small>PIN PELACAKAN RAHASIA</small><strong><?= e($pin) ?></strong><p>Simpan kode laporan dan PIN ini. Keduanya diperlukan untuk memeriksa status laporan. PIN tidak dapat ditampilkan kembali jika hilang.</p></div>
   <a class="button button-primary" href="<?= e(url('lacak.php')) ?>">Lacak Status Laporan</a>
  <?php else: ?>
   <p class="muted">Untuk laporan lama, fitur pelacakan memerlukan PIN yang diberikan saat laporan dikirim.</p>
  <?php endif; ?>
  <a class="button button-secondary" href="<?= e(url()) ?>">Kembali ke Beranda</a>
 </section>
</main>
<?php require __DIR__ . '/includes/public_footer.php'; ?>
