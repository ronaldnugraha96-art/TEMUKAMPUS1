<?php
declare(strict_types=1);
require_once __DIR__.'/config/bootstrap.php';
$id=filter_input(INPUT_GET,'id',FILTER_VALIDATE_INT);
if(!$id){http_response_code(404);exit('Barang tidak ditemukan.');}
$stmt=$pdo->prepare("SELECT id_barang,kode_laporan,judul,jenis_laporan,status_laporan FROM barang WHERE id_barang=:id LIMIT 1");
$stmt->execute(['id'=>$id]);$item=$stmt->fetch();
if(!$item || $item['jenis_laporan']!=='ditemukan' || $item['status_laporan']!=='diterbitkan'){http_response_code(404);exit('Barang ini tidak tersedia untuk klaim.');}
$errors=$_SESSION['claim_errors']??[];unset($_SESSION['claim_errors']);
$pageTitle='Ajukan Klaim Kepemilikan';require __DIR__.'/includes/public_header.php';
?>
<main class="container section narrow-container"><a class="back-link" href="<?= e(url('detail.php?id='.(int)$id)) ?>">← Kembali ke detail barang</a>
 <div class="form-heading"><span class="eyebrow">Klaim kepemilikan</span><h1>Apakah barang ini milik Anda?</h1><p>Isi informasi berikut untuk membantu administrator memeriksa klaim. Jelaskan ciri khusus yang hanya diketahui pemilik sebenarnya.</p></div>
 <div class="claim-item-summary"><small>Barang ditemukan · <?= e($item['kode_laporan']) ?></small><strong><?= e($item['judul']) ?></strong></div>
 <?php if($errors): ?><div class="form-errors"><strong>Periksa kembali isian:</strong><ul><?php foreach($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
 <form class="form-card" method="post" action="<?= e(url('proses/simpan_klaim.php')) ?>">
 <?= csrf_field() ?><input type="hidden" name="id_barang" value="<?= (int)$item['id_barang'] ?>">
 <div class="form-grid"><label>Nama lengkap <span class="required">*</span><input name="nama_pemohon" maxlength="100" required value="<?= old('nama_pemohon') ?>"></label>
 <label>NIM (opsional)<input name="nim_pemohon" maxlength="30" value="<?= old('nim_pemohon') ?>"></label>
 <label class="full">Nomor WhatsApp / kontak <span class="required">*</span><input name="kontak_pemohon" maxlength="100" required value="<?= old('kontak_pemohon') ?>"></label>
 <label class="full">Bukti atau ciri khusus kepemilikan <span class="required">*</span><textarea name="bukti_kepemilikan" rows="5" maxlength="2000" required placeholder="Jelaskan ciri khusus yang tidak ditampilkan pada halaman publik, misalnya isi, tanda, nomor seri, atau ciri personal..."><?= old('bukti_kepemilikan') ?></textarea><small>Informasi ini hanya dapat dilihat administrator.</small></label></div>
 <div class="privacy-note">Jangan menuliskan PIN, password, atau informasi rahasia akun. Administrator dapat menghubungi Anda untuk verifikasi lebih lanjut.</div>
 <div class="form-actions"><a class="button button-secondary" href="<?= e(url('detail.php?id='.(int)$id)) ?>">Batal</a><button class="button button-primary" type="submit">Kirim Klaim</button></div>
 </form></main>
<?php unset($_SESSION['old_input']); require __DIR__.'/includes/public_footer.php'; ?>
