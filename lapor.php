<?php
declare(strict_types=1);
require_once __DIR__ . '/config/bootstrap.php';
$categories = $pdo->query('SELECT id_kategori,nama_kategori FROM kategori_barang ORDER BY nama_kategori')->fetchAll();
$errors = $_SESSION['form_errors'] ?? []; unset($_SESSION['form_errors']);
$defaultJenis = (string)($_GET['jenis'] ?? '');
if (!in_array($defaultJenis, ['hilang', 'ditemukan'], true)) $defaultJenis = '';
$activeJenis = old('jenis_laporan', $defaultJenis);
$pageTitle='Buat Laporan Barang'; require __DIR__.'/includes/public_header.php';
?>
<main class="container section narrow-container"><a class="back-link" href="<?= e(url()) ?>">← Kembali ke beranda</a><div class="form-heading"><span class="eyebrow">Formulir pelaporan</span><h1><?= $activeJenis==='hilang'?'Laporkan Barang Hilang':($activeJenis==='ditemukan'?'Laporkan Barang Ditemukan':'Buat Laporan Barang') ?></h1><p>Lengkapi informasi barang di bawah ini. Laporan Anda akan diperiksa administrator sebelum ditampilkan kepada umum.</p><div class="form-step-note"><span>1</span> Isi detail barang <span>2</span> Tambahkan foto jika ada <span>3</span> Simpan kode dan PIN pelacakan</div></div>
<?php if($errors): ?><div class="form-errors"><strong>Periksa kembali isian Anda:</strong><ul><?php foreach($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<form class="form-card" action="<?= e(url('proses/simpan_barang.php')) ?>" method="post" enctype="multipart/form-data">
<?= csrf_field() ?>
<div class="form-grid"><label>Jenis laporan <span class="required">*</span><select name="jenis_laporan" required><option value="">Pilih jenis laporan</option><option value="hilang" <?= $activeJenis==='hilang'?'selected':'' ?>>Saya kehilangan barang</option><option value="ditemukan" <?= $activeJenis==='ditemukan'?'selected':'' ?>>Saya menemukan barang</option></select></label>
<label>Kategori barang <span class="required">*</span><select name="id_kategori" required><option value="">Pilih kategori</option><?php foreach($categories as $cat): ?><option value="<?= (int)$cat['id_kategori'] ?>" <?= old('id_kategori')==(string)$cat['id_kategori']?'selected':'' ?>><?= e($cat['nama_kategori']) ?></option><?php endforeach; ?></select></label>
<label class="full">Judul laporan <span class="required">*</span><input name="judul" maxlength="150" required value="<?= old('judul') ?>" placeholder="Contoh: Dompet hitam hilang di ruang kelas"></label>
<label class="full">Deskripsi dan ciri-ciri barang <span class="required">*</span><textarea name="deskripsi" rows="5" maxlength="5000" required placeholder="Jelaskan warna, merek, ciri khusus, atau isi barang (hindari informasi sangat rahasia)." ><?= old('deskripsi') ?></textarea></label>
<label>Tanggal kejadian <span class="required">*</span><input type="date" name="tanggal_kejadian" max="<?= date('Y-m-d') ?>" required value="<?= old('tanggal_kejadian') ?>"></label>
<label>Lokasi kejadian <span class="required">*</span><input name="lokasi_kejadian" maxlength="180" required value="<?= old('lokasi_kejadian') ?>" placeholder="Contoh: Laboratorium Komputer"></label>
<label>Nama pelapor <span class="required">*</span><input name="nama_pelapor" maxlength="100" required value="<?= old('nama_pelapor') ?>"></label>
<label>NIM (opsional)<input name="nim_pelapor" maxlength="30" value="<?= old('nim_pelapor') ?>"></label>
<label class="full">Nomor WhatsApp / kontak <span class="required">*</span><input name="kontak_pelapor" maxlength="100" required value="<?= old('kontak_pelapor') ?>" placeholder="Kontak ini hanya terlihat oleh administrator"></label>
<label class="full">Foto barang (opsional)<input type="file" name="foto" accept="image/jpeg,image/png,image/webp" data-file-input><small>Format JPG, PNG, WEBP. Maksimal 2 MB.</small><span class="file-preview" data-file-name>Belum ada gambar dipilih.</span></label>
</div>
<div class="privacy-note">Kontak pelapor bersifat rahasia dan tidak ditampilkan pada halaman publik. Dengan mengirim laporan, Anda menyetujui administrator memeriksa informasi yang diberikan.</div>
<div class="form-actions"><a class="button button-secondary" href="<?= e(url()) ?>">Batal</a><button class="button button-primary" type="submit">Kirim Laporan</button></div>
</form></main>
<?php clear_old_input(); require __DIR__.'/includes/public_footer.php'; ?>
