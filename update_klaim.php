<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/config/bootstrap.php';require_admin();
if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);exit('Metode tidak diizinkan.');}
if(!verify_csrf($_POST['csrf_token']??null)){set_flash('error','Sesi formulir tidak valid. Muat ulang halaman.');redirect('admin/klaim.php');}
$id=filter_var($_POST['id_klaim']??null,FILTER_VALIDATE_INT);$new=(string)($_POST['status_baru']??'');$note=trim((string)($_POST['catatan']??''));
$admin=current_admin($pdo);$adminId=(int)($admin['id_admin']??0);
if(!$id||!$adminId||!in_array($new,['disetujui','ditolak'],true)||text_length($note)>500){set_flash('error','Data perubahan klaim tidak valid.');redirect('admin/klaim.php');}
try{
 $pdo->beginTransaction();
 $stmt=$pdo->prepare('SELECT c.*,b.status_laporan AS status_barang,b.jenis_laporan,b.id_barang FROM klaim_barang c JOIN barang b ON b.id_barang=c.id_barang WHERE c.id_klaim=:id FOR UPDATE');$stmt->execute(['id'=>$id]);$claim=$stmt->fetch();
 if(!$claim||$claim['status_klaim']!=='menunggu_verifikasi')throw new RuntimeException('Klaim tidak ditemukan atau sudah diproses.');
 if($new==='disetujui'&&($claim['status_barang']!=='diterbitkan'||$claim['jenis_laporan']!=='ditemukan'))throw new RuntimeException('Barang tidak lagi tersedia untuk disetujui.');
 $up=$pdo->prepare('UPDATE klaim_barang SET status_klaim=:status,catatan_admin=:note,id_admin_verifikasi=:admin,verified_at=NOW() WHERE id_klaim=:id');$up->execute(['status'=>$new,'note'=>$note!==''?$note:null,'admin'=>$adminId,'id'=>$id]);
 $hist=$pdo->prepare('INSERT INTO riwayat_klaim (id_klaim,status_sebelumnya,status_baru,catatan,id_admin) VALUES (:id,:old,:new,:note,:admin)');$hist->execute(['id'=>$id,'old'=>'menunggu_verifikasi','new'=>$new,'note'=>$note!==''?$note:($new==='disetujui'?'Klaim disetujui administrator.':'Klaim ditolak administrator.'),'admin'=>$adminId]);
 if($new==='disetujui'){
  $bup=$pdo->prepare("UPDATE barang SET status_laporan='selesai',id_admin_verifikasi=:admin,verified_at=NOW() WHERE id_barang=:barang AND status_laporan='diterbitkan'");$bup->execute(['admin'=>$adminId,'barang'=>$claim['id_barang']]);
  if($bup->rowCount()!==1)throw new RuntimeException('Status barang berubah saat klaim diproses. Muat ulang data.');
  $bh=$pdo->prepare("INSERT INTO riwayat_status (id_barang,status_sebelumnya,status_baru,catatan,id_admin) VALUES (:barang,'diterbitkan','selesai',:note,:admin)");$bh->execute(['barang'=>$claim['id_barang'],'note'=>'Klaim '.$claim['kode_klaim'].' disetujui; barang dianggap telah dikembalikan.','admin'=>$adminId]);
  $others=$pdo->prepare("SELECT id_klaim FROM klaim_barang WHERE id_barang=:barang AND status_klaim='menunggu_verifikasi' AND id_klaim<>:id FOR UPDATE");$others->execute(['barang'=>$claim['id_barang'],'id'=>$id]);
  $ids=$others->fetchAll(PDO::FETCH_COLUMN);
  foreach($ids as $otherId){$ou=$pdo->prepare("UPDATE klaim_barang SET status_klaim='ditolak',catatan_admin='Klaim lain telah disetujui untuk barang ini.',id_admin_verifikasi=:admin,verified_at=NOW() WHERE id_klaim=:id");$ou->execute(['admin'=>$adminId,'id'=>$otherId]);$oh=$pdo->prepare("INSERT INTO riwayat_klaim (id_klaim,status_sebelumnya,status_baru,catatan,id_admin) VALUES (:id,'menunggu_verifikasi','ditolak','Klaim lain telah disetujui untuk barang ini.',:admin)");$oh->execute(['id'=>$otherId,'admin'=>$adminId]);}
 }
 $pdo->commit();set_flash('success',$new==='disetujui'?'Klaim disetujui. Barang ditandai selesai dan tidak lagi dapat diklaim.':'Klaim ditolak. Barang tetap tersedia jika masih berstatus diterbitkan.');
}catch(Throwable $ex){if($pdo->inTransaction())$pdo->rollBack();error_log('TEMUKAMPUS update klaim: '.$ex->getMessage());set_flash('error',$ex instanceof RuntimeException?$ex->getMessage():'Klaim gagal diperbarui. Periksa struktur database dan log server.');}
redirect('admin/klaim.php');
