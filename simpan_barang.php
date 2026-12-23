<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/config/bootstrap.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf($_POST['csrf_token'] ?? null)) { http_response_code(400); exit('Permintaan tidak valid atau sesi telah kedaluwarsa.'); }
$fields=['jenis_laporan','id_kategori','judul','deskripsi','tanggal_kejadian','lokasi_kejadian','nama_pelapor','nim_pelapor','kontak_pelapor'];
$input=[]; foreach($fields as $field) $input[$field]=trim((string)($_POST[$field]??''));
store_old_input($input); $errors=[];
if(!in_array($input['jenis_laporan'],['hilang','ditemukan'],true)) $errors[]='Pilih jenis laporan.';
if(!filter_var($input['id_kategori'],FILTER_VALIDATE_INT)) $errors[]='Pilih kategori barang yang valid.';
if($input['judul']==='' || text_length($input['judul'])>150) $errors[]='Judul wajib diisi dan maksimal 150 karakter.';
if($input['deskripsi']==='' || text_length($input['deskripsi'])>5000) $errors[]='Deskripsi wajib diisi dan maksimal 5.000 karakter.';
$date=DateTime::createFromFormat('Y-m-d',$input['tanggal_kejadian']);
if(!$date || $date->format('Y-m-d')!==$input['tanggal_kejadian'] || $input['tanggal_kejadian']>date('Y-m-d')) $errors[]='Tanggal kejadian tidak valid atau tidak boleh di masa depan.';
if($input['lokasi_kejadian']==='' || text_length($input['lokasi_kejadian'])>180) $errors[]='Lokasi wajib diisi dan maksimal 180 karakter.';
if($input['nama_pelapor']==='' || text_length($input['nama_pelapor'])>100) $errors[]='Nama pelapor wajib diisi dan maksimal 100 karakter.';
if(text_length($input['nim_pelapor'])>30) $errors[]='NIM maksimal 30 karakter.';
if($input['kontak_pelapor']==='' || text_length($input['kontak_pelapor'])>100) $errors[]='Kontak wajib diisi dan maksimal 100 karakter.';
$catCheck=$pdo->prepare('SELECT COUNT(*) FROM kategori_barang WHERE id_kategori=?');$catCheck->execute([(int)$input['id_kategori']]);if(!$catCheck->fetchColumn()) $errors[]='Kategori yang dipilih tidak ditemukan.';
if($errors){$_SESSION['form_errors']=$errors;redirect('lapor.php');}
$photo=null;
try {
    $photo=save_uploaded_image($_FILES['foto']??[]);
    $pdo->beginTransaction();
    $code=generate_report_code($pdo);
    $stmt=$pdo->prepare("INSERT INTO barang (kode_laporan,id_kategori,jenis_laporan,judul,deskripsi,tanggal_kejadian,lokasi_kejadian,nama_pelapor,nim_pelapor,kontak_pelapor,foto_path,status_laporan) VALUES (:kode,:kategori,:jenis,:judul,:deskripsi,:tanggal,:lokasi,:nama,:nim,:kontak,:foto,'menunggu_verifikasi')");
    $stmt->execute(['kode'=>$code,'kategori'=>(int)$input['id_kategori'],'jenis'=>$input['jenis_laporan'],'judul'=>$input['judul'],'deskripsi'=>$input['deskripsi'],'tanggal'=>$input['tanggal_kejadian'],'lokasi'=>$input['lokasi_kejadian'],'nama'=>$input['nama_pelapor'],'nim'=>$input['nim_pelapor']!==''?$input['nim_pelapor']:null,'kontak'=>$input['kontak_pelapor'],'foto'=>$photo]);
    $id=(int)$pdo->lastInsertId();
    $trackingPin = strtoupper(bin2hex(random_bytes(8)));
    $trackingHash = hash('sha256', $trackingPin);
    $trackStmt = $pdo->prepare('INSERT INTO tracking_laporan (id_barang, token_hash) VALUES (:id, :token_hash)');
    $trackStmt->execute(['id' => $id, 'token_hash' => $trackingHash]);
    $history=$pdo->prepare("INSERT INTO riwayat_status (id_barang,status_sebelumnya,status_baru,catatan,id_admin) VALUES (?,NULL,'menunggu_verifikasi','Laporan dikirim oleh pengunjung.',NULL)");$history->execute([$id]);
    $pdo->commit();
    clear_old_input();
    $_SESSION['tracking_report_pins'][$code] = $trackingPin;
    set_flash('success','Laporan berhasil dikirim. Simpan kode laporan dan PIN pelacakan Anda.');
    redirect('laporan_terkirim.php?kode='.urlencode($code));
} catch(Throwable $exception) {
    if($pdo->inTransaction()) $pdo->rollBack();
    delete_uploaded_image($photo);
    error_log('Simpan laporan TEMUKAMPUS: '.$exception->getMessage());
    $_SESSION['form_errors']=['Laporan belum dapat disimpan. Periksa data dan koneksi database, lalu coba kembali.'];
    redirect('lapor.php');
}
