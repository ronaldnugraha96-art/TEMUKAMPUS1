<?php
declare(strict_types=1);
require_once __DIR__ . '/config/bootstrap.php';
$result = null; $history = []; $error = '';
$code = strtoupper(trim((string)($_POST['kode'] ?? '')));
$pin = strtoupper(trim((string)($_POST['pin'] ?? '')));
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!preg_match('/^[A-Z0-9-]{8,40}$/', $code) || !preg_match('/^[A-F0-9]{16}$/', $pin)) {
        $error = 'Masukkan kode dan PIN pelacakan dengan format yang benar.';
    } else {
        $hash = hash('sha256', $pin);
        $stmt = $pdo->prepare("SELECT b.id_barang,b.kode_laporan,b.judul,b.jenis_laporan,b.status_laporan,b.created_at,b.updated_at,b.verified_at,t.created_at AS tracking_created FROM tracking_laporan t JOIN barang b ON b.id_barang=t.id_barang WHERE b.kode_laporan=:code AND t.token_hash=:token LIMIT 1");
        $stmt->execute(['code'=>$code,'token'=>$hash]); $report = $stmt->fetch();
        if ($report) {
            $result = ['type'=>'report','data'=>$report];
            $h = $pdo->prepare('SELECT r.status_sebelumnya,r.status_baru,r.catatan,r.changed_at,a.nama_admin FROM riwayat_status r LEFT JOIN admin_users a ON a.id_admin=r.id_admin WHERE r.id_barang=:id ORDER BY r.changed_at ASC,r.id_riwayat ASC');
            $h->execute(['id'=>$report['id_barang']]); $history=$h->fetchAll();
        } else {
            $stmt = $pdo->prepare("SELECT c.id_klaim,c.kode_klaim,c.nama_pemohon,c.status_klaim,c.created_at,c.updated_at,c.verified_at,b.kode_laporan,b.judul FROM klaim_barang c JOIN barang b ON b.id_barang=c.id_barang WHERE c.kode_klaim=:code AND c.token_hash=:token LIMIT 1");
            $stmt->execute(['code'=>$code,'token'=>$hash]); $claim=$stmt->fetch();
            if ($claim) {
                $result=['type'=>'claim','data'=>$claim];
                $h=$pdo->prepare('SELECT r.status_sebelumnya,r.status_baru,r.catatan,r.changed_at,a.nama_admin FROM riwayat_klaim r LEFT JOIN admin_users a ON a.id_admin=r.id_admin WHERE r.id_klaim=:id ORDER BY r.changed_at ASC,r.id_riwayat ASC');
                $h->execute(['id'=>$claim['id_klaim']]); $history=$h->fetchAll();
            } else { $error='Kode atau PIN tidak cocok. Periksa kembali informasi yang Anda simpan.'; }
        }
    }
}
$pageTitle='Lacak Laporan dan Klaim'; require __DIR__.'/includes/public_header.php';
?>
<main class="container section narrow-container">
 <div class="form-heading"><span class="eyebrow">Pelacakan aman</span><h1>Lacak Laporan atau Klaim</h1><p>Masukkan kode dan PIN rahasia yang diberikan setelah mengirim laporan atau klaim. Kontak pribadi tidak ditampilkan.</p></div>
 <?php if ($error): ?><div class="form-errors" role="alert"><?= e($error) ?></div><?php endif; ?>
 <form class="form-card tracking-form" method="post" action="<?= e(url('lacak.php')) ?>">
  <label>Kode laporan / kode klaim<input name="kode" value="<?= e($code) ?>" maxlength="40" required placeholder="Contoh: TK-261215-AB12CD34"></label>
  <label>PIN pelacakan<input name="pin" value="<?= e($pin) ?>" minlength="16" maxlength="16" required autocomplete="off" placeholder="16 karakter, contoh: 1A2B3C4D5E6F7890"></label>
  <button class="button button-primary" type="submit">Periksa Status</button>
 </form>
 <?php if ($result): $d=$result['data']; ?>
 <section class="admin-panel tracking-result">
  <span class="eyebrow"><?= $result['type']==='report'?'Status laporan barang':'Status klaim kepemilikan' ?></span>
  <h2><?= e($result['type']==='report'?$d['judul']:'Klaim untuk: '.$d['judul']) ?></h2>
  <div class="tracking-summary"><div><small>Kode</small><strong><?= e($result['type']==='report'?$d['kode_laporan']:$d['kode_klaim']) ?></strong></div><div><small>Status saat ini</small><strong><?= e($result['type']==='report'?status_label($d['status_laporan']):claim_status_label($d['status_klaim'])) ?></strong></div></div>
  <?php if ($result['type']==='claim'): ?><p class="muted">Laporan barang terkait: <?= e($d['kode_laporan']) ?></p><?php endif; ?>
  <h3>Riwayat status</h3>
  <?php if ($history): ?><div class="timeline-list"><?php foreach($history as $row): ?><div class="timeline-item"><span class="timeline-dot"></span><div><strong><?= e($result['type']==='report'?status_label($row['status_baru']):claim_status_label($row['status_baru'])) ?></strong><small><?= e(date('d-m-Y H:i',strtotime($row['changed_at']))) ?><?= $row['nama_admin']?' · '.$row['nama_admin']:'' ?></small><?php if($row['catatan']): ?><p><?= e($row['catatan']) ?></p><?php endif; ?></div></div><?php endforeach; ?></div><?php else: ?><p class="muted">Belum ada riwayat perubahan status.</p><?php endif; ?>
 </section>
 <?php endif; ?>
</main>
<?php require __DIR__.'/includes/public_footer.php'; ?>
