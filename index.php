<?php
declare(strict_types=1);
require_once __DIR__.'/config/bootstrap.php';
$q=trim((string)($_GET['q']??''));
$kategori=filter_input(INPUT_GET,'kategori',FILTER_VALIDATE_INT)?:0;
$jenis=(string)($_GET['jenis']??'');$jenis=in_array($jenis,['hilang','ditemukan'],true)?$jenis:'';
$lokasi=trim((string)($_GET['lokasi']??''));$dari=trim((string)($_GET['dari']??''));$sampai=trim((string)($_GET['sampai']??''));
$status=(string)($_GET['status']??'');$status=in_array($status,['diterbitkan','selesai'],true)?$status:'';
if(!is_valid_date_input($dari))$dari='';if(!is_valid_date_input($sampai))$sampai='';if($dari!==''&&$sampai!==''&&$dari>$sampai){[$dari,$sampai]=[$sampai,$dari];}
$categories=$pdo->query('SELECT id_kategori,nama_kategori FROM kategori_barang ORDER BY nama_kategori')->fetchAll();
$where=["b.status_laporan IN ('diterbitkan','selesai')"];$params=[];
if($q!==''){$where[]='(b.judul LIKE :q1 OR b.deskripsi LIKE :q2 OR b.kode_laporan LIKE :q3)';$needle='%'.$q.'%';$params['q1']=$needle;$params['q2']=$needle;$params['q3']=$needle;}
if($kategori>0){$where[]='b.id_kategori=:kategori';$params['kategori']=$kategori;}
if($jenis!==''){$where[]='b.jenis_laporan=:jenis';$params['jenis']=$jenis;}
if($lokasi!==''){$where[]='b.lokasi_kejadian LIKE :lokasi';$params['lokasi']='%'.$lokasi.'%';}
if($dari!==''){$where[]='b.tanggal_kejadian>=:dari';$params['dari']=$dari;}
if($sampai!==''){$where[]='b.tanggal_kejadian<=:sampai';$params['sampai']=$sampai;}
if($status!==''){$where[]='b.status_laporan=:status';$params['status']=$status;}
$sql="SELECT b.id_barang,b.kode_laporan,b.jenis_laporan,b.judul,b.deskripsi,b.tanggal_kejadian,b.lokasi_kejadian,b.foto_path,b.status_laporan,k.nama_kategori FROM barang b INNER JOIN kategori_barang k ON k.id_kategori=b.id_kategori WHERE ".implode(' AND ',$where)." ORDER BY CASE b.status_laporan WHEN 'diterbitkan' THEN 0 ELSE 1 END,b.verified_at DESC,b.created_at DESC LIMIT 60";
$stmt=$pdo->prepare($sql);$stmt->execute($params);$items=$stmt->fetchAll();
$total=(int)$pdo->query("SELECT COUNT(*) FROM barang WHERE status_laporan IN ('diterbitkan','selesai')")->fetchColumn();
$totalCategories=(int)$pdo->query('SELECT COUNT(*) FROM kategori_barang')->fetchColumn();
$hasAdvancedFilters=$kategori>0||$jenis!==''||$lokasi!==''||$dari!==''||$sampai!==''||$status!=='';
$pageTitle='Beranda';require __DIR__.'/includes/public_header.php';
?>
<main>
<section class="home-hero">
  <div class="container home-hero-grid">
    <div class="home-intro">
      <span class="eyebrow"><span class="eyebrow-dot"></span> Layanan informasi kampus</span>
      <h1>Kehilangan atau menemukan barang di <span>kampus?</span></h1>
      <p class="home-lead">TEMUKAMPUS membantu mahasiswa dan sivitas akademika STMIK Palangka Raya saling memberi informasi agar barang dapat kembali kepada pemiliknya.</p>
      <div class="home-trust"><span class="trust-icon">✓</span><span>Setiap laporan diperiksa administrator sebelum ditampilkan kepada umum.</span></div>
    </div>
    <aside class="home-guide" aria-label="Panduan menggunakan TEMUKAMPUS">
      <div class="guide-heading"><span class="guide-icon">i</span><div><strong>Mulai dari sini</strong><small>Hanya 3 langkah sederhana</small></div></div>
      <ol class="guide-steps">
        <li><span>1</span><div><strong>Pilih tindakan</strong><small>Laporkan barang hilang atau ditemukan.</small></div></li>
        <li><span>2</span><div><strong>Tunggu pemeriksaan</strong><small>Administrator akan memeriksa laporan Anda.</small></div></li>
        <li><span>3</span><div><strong>Pantau perkembangannya</strong><small>Gunakan kode dan PIN untuk melacak status.</small></div></li>
      </ol>
      <a class="guide-track" href="<?= e(url('lacak.php')) ?>">Sudah punya kode laporan? <strong>Lacak status →</strong></a>
    </aside>
  </div>
</section>

<section class="container choice-section" aria-labelledby="choice-title">
  <div class="section-heading choice-heading"><div><span class="eyebrow">Apa yang ingin Anda lakukan?</span><h2 id="choice-title">Pilih kebutuhan Anda</h2><p>Mulai dengan memilih salah satu tindakan berikut.</p></div></div>
  <div class="choice-grid">
    <a class="choice-card choice-lost" href="<?= e(url('lapor.php?jenis=hilang')) ?>">
      <span class="choice-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="6.5"></circle><path d="m16 16 4 4M11 8v6M8 11h6"></path></svg></span>
      <span class="choice-content"><small>Saya kehilangan sesuatu</small><strong>Laporkan Barang Hilang</strong><span>Informasikan barang yang hilang di area kampus.</span></span>
      <span class="choice-arrow" aria-hidden="true">→</span>
    </a>
    <a class="choice-card choice-found" href="<?= e(url('lapor.php?jenis=ditemukan')) ?>">
      <span class="choice-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M12 3.5 19 7v5.2c0 4.2-2.8 7-7 8.8-4.2-1.8-7-4.6-7-8.8V7l7-3.5Z"></path><path d="m8.5 12 2.3 2.3 4.8-5"></path></svg></span>
      <span class="choice-content"><small>Saya menemukan sesuatu</small><strong>Laporkan Barang Ditemukan</strong><span>Bantu pemilik menemukan kembali barangnya.</span></span>
      <span class="choice-arrow" aria-hidden="true">→</span>
    </a>
  </div>
</section>

<section class="container search-section" id="daftar-barang">
  <div class="section-heading"><div><span class="eyebrow">Pusat informasi</span><h2>Cari informasi barang</h2><p>Telusuri laporan yang sudah diverifikasi dan diterbitkan.</p></div><span class="count-pill"><?= number_format($total,0,',','.') ?> laporan publik</span></div>
  <form class="search-panel" method="get" action="<?= e(url('index.php')) ?>#daftar-barang">
    <div class="search-main">
      <label class="search-input-wrap"><span class="field-caption">Kata kunci</span><span class="search-input"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.8"></circle><path d="m16 16 4.2 4.2"></path></svg><input type="search" name="q" value="<?= e($q) ?>" placeholder="Cari nama barang, deskripsi, atau kode..."></span></label>
      <label class="search-category"><span class="field-caption">Kategori</span><select name="kategori"><option value="0">Semua kategori</option><?php foreach($categories as $cat): ?><option value="<?= (int)$cat['id_kategori'] ?>" <?= $kategori===(int)$cat['id_kategori']?'selected':'' ?>><?= e($cat['nama_kategori']) ?></option><?php endforeach; ?></select></label>
      <button class="button button-primary search-submit" type="submit">Cari Barang</button>
    </div>
    <details class="filter-details" <?= $hasAdvancedFilters?'open':'' ?>>
      <summary><span>＋ Filter pencarian lainnya</span><small>Jenis laporan, lokasi, tanggal, dan status</small></summary>
      <div class="advanced-filters">
        <label>Jenis laporan<select name="jenis"><option value="">Semua jenis</option><option value="hilang" <?= $jenis==='hilang'?'selected':'' ?>>Barang Hilang</option><option value="ditemukan" <?= $jenis==='ditemukan'?'selected':'' ?>>Barang Ditemukan</option></select></label>
        <label>Lokasi kejadian<input type="search" name="lokasi" value="<?= e($lokasi) ?>" placeholder="Mis. Perpustakaan"></label>
        <label>Tanggal dari<input type="date" name="dari" value="<?= e($dari) ?>"></label>
        <label>Tanggal sampai<input type="date" name="sampai" value="<?= e($sampai) ?>"></label>
        <label>Status laporan<select name="status"><option value="">Semua status</option><option value="diterbitkan" <?= $status==='diterbitkan'?'selected':'' ?>>Masih aktif</option><option value="selesai" <?= $status==='selesai'?'selected':'' ?>>Selesai</option></select></label>
        <div class="filter-actions"><button class="button button-primary" type="submit">Terapkan Filter</button><a class="button button-quiet" href="<?= e(url('index.php#daftar-barang')) ?>">Reset filter</a></div>
      </div>
    </details>
  </form>

  <div class="results-heading"><div><h3>Daftar barang</h3><p>Informasi terbaru yang sudah lolos verifikasi.</p></div><span class="results-count"><?= count($items) ?> hasil ditampilkan</span></div>
  <?php if(!$items): ?><div class="empty-state"><span class="empty-state-symbol">⌕</span><h3>Belum ada barang yang sesuai</h3><p>Coba gunakan kata kunci lain atau sesuaikan filter pencarian Anda.</p><a class="button button-secondary" href="<?= e(url('index.php#daftar-barang')) ?>">Hapus semua filter</a></div><?php else: ?><div class="item-grid"><?php foreach($items as $item): ?><article class="item-card">
    <?php if(!empty($item['foto_path'])): ?><a class="item-photo" href="<?= e(url('detail.php?id='.(int)$item['id_barang'])) ?>"><img src="<?= e(UPLOAD_URL.'/'.$item['foto_path']) ?>" alt="Foto <?= e($item['judul']) ?>" loading="lazy"></a><?php else: ?><a class="item-photo photo-placeholder" href="<?= e(url('detail.php?id='.(int)$item['id_barang'])) ?>"><span>Foto belum tersedia</span></a><?php endif; ?>
    <div class="item-card-body"><div class="item-card-top"><span class="type-badge <?= $item['jenis_laporan']==='hilang'?'badge-lost':'badge-found' ?>"><?= $item['jenis_laporan']==='hilang'?'Barang Hilang':'Barang Ditemukan' ?></span><span class="item-code"><?= e($item['kode_laporan']) ?></span></div><span class="category-label"><?= e($item['nama_kategori']) ?></span><h3><a href="<?= e(url('detail.php?id='.(int)$item['id_barang'])) ?>"><?= e($item['judul']) ?></a></h3><p><?= e(text_excerpt($item['deskripsi'],112)) ?></p><div class="item-meta"><span>⌖ <?= e($item['lokasi_kejadian']) ?></span><span>◷ <?= e(date('d M Y',strtotime($item['tanggal_kejadian']))) ?></span></div><div class="item-card-bottom"><span class="status-pill <?= $item['status_laporan']==='selesai'?'status-selesai':'status-diterbitkan' ?>"><?= e(status_label($item['status_laporan'])) ?></span><a class="text-link" href="<?= e(url('detail.php?id='.(int)$item['id_barang'])) ?>">Lihat detail <span aria-hidden="true">→</span></a></div></div>
  </article><?php endforeach; ?></div><?php endif; ?>
</section>

<section class="container report-callout"><div class="callout-content"><span class="eyebrow">Butuh bantuan?</span><h2>Belum menemukan barang Anda?</h2><p>Kirim laporan agar informasi dapat diperiksa dan diterbitkan oleh administrator kampus.</p></div><a class="button button-primary" href="<?= e(url('lapor.php')) ?>">Buat Laporan <span aria-hidden="true">→</span></a></section>
</main>
<?php require __DIR__.'/includes/public_footer.php'; ?>
