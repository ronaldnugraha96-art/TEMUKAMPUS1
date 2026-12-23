<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/config/bootstrap.php';
if($_SERVER['REQUEST_METHOD']!=='POST' || !verify_csrf($_POST['csrf_token']??null)){http_response_code(400);exit('Permintaan tidak valid atau sesi kedaluwarsa.');}
$id=filter_var($_POST['id_barang']??null,FILTER_VALIDATE_INT);
$input=['nama_pemohon'=>trim((string)($_POST['nama_pemohon']??'')),'nim_pemohon'=>trim((string)($_POST['nim_pemohon']??'')),'kontak_pemohon'=>trim((string)($_POST['kontak_pemohon']??'')),'bukti_kepemilikan'=>trim((string)($_POST['bukti_kepemilikan']??''))];
$_SESSION['old_input']=$input;$errors=[];
if(!$id || $id<1)$errors[]='Barang yang diklaim tidak valid.';
if($input['nama_pemohon']===''||text_length($input['nama_pemohon'])>100)$errors[]='Nama wajib diisi dan maksimal 100 karakter.';
if(text_length($input['nim_pemohon'])>30)$errors[]='NIM maksimal 30 karakter.';
if($input['kontak_pemohon']===''||text_length($input['kontak_pemohon'])>100)$errors[]='Kontak wajib diisi dan maksimal 100 karakter.';
if($input['bukti_kepemilikan']===''||text_length($input['bukti_kepemilikan'])>2000)$errors[]='Bukti kepemilikan wajib diisi dan maksimal 2.000 karakter.';
if($id){$check=$pdo->prepare("SELECT COUNT(*) FROM barang WHERE id_barang=:id AND jenis_laporan='ditemukan' AND status_laporan='diterbitkan'");$check->execute(['id'=>$id]);if(!(int)$check->fetchColumn())$errors[]='Barang tidak lagi tersedia untuk diajukan klaim.';}
if($errors){$_SESSION['claim_errors']=$errors;redirect('ajukan_klaim.php?id='.(int)$id);}
try{
 $pdo->beginTransaction();
 $lock=$pdo->prepare("SELECT id_barang FROM barang WHERE id_barang=:id AND jenis_laporan='ditemukan' AND status_laporan='diterbitkan' FOR UPDATE");$lock->execute(['id'=>$id]);
 if(!$lock->fetch())throw new RuntimeException('Barang tidak lagi tersedia untuk klaim.');
 $code=generate_claim_code($pdo);$pin=strtoupper(bin2hex(random_bytes(8)));$hash=hash('sha256',$pin);
 $stmt=$pdo->prepare("INSERT INTO klaim_barang (kode_klaim,id_barang,nama_pemohon,nim_pemohon,kontak_pemohon,bukti_kepemilikan,token_hash,status_klaim) VALUES (:code,:barang,:nama,:nim,:kontak,:bukti,:token,'menunggu_verifikasi')");
 $stmt->execute(['code'=>$code,'barang'=>$id,'nama'=>$input['nama_pemohon'],'nim'=>$input['nim_pemohon']!==''?$input['nim_pemohon']:null,'kontak'=>$input['kontak_pemohon'],'bukti'=>$input['bukti_kepemilikan'],'token'=>$hash]);
 $claimId=(int)$pdo->lastInsertId();
 $hist=$pdo->prepare("INSERT INTO riwayat_klaim (id_klaim,status_sebelumnya,status_baru,catatan,id_admin) VALUES (:id,NULL,'menunggu_verifikasi','Klaim dikirim oleh pengunjung.',NULL)");$hist->execute(['id'=>$claimId]);
 $pdo->commit();
 unset($_SESSION['old_input']);$_SESSION['tracking_claim_pins'][$code]=$pin;set_flash('success','Klaim berhasil dikirim. Simpan kode dan PIN untuk melacak status.');redirect('klaim_terkirim.php?kode='.urlencode($code));
}catch(Throwable $ex){if($pdo->inTransaction())$pdo->rollBack();error_log('TEMUKAMPUS klaim: '.$ex->getMessage());$_SESSION['claim_errors']=['Klaim belum dapat disimpan. Silakan coba kembali atau hubungi administrator.'];redirect('ajukan_klaim.php?id='.(int)$id);}
