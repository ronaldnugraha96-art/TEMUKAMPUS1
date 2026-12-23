<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/config/bootstrap.php'; require_admin();
if($_SERVER['REQUEST_METHOD']!=='POST'||!verify_csrf($_POST['csrf_token']??null)){http_response_code(400);exit('Permintaan tidak valid.');}
$id=filter_var($_POST['id_barang']??null,FILTER_VALIDATE_INT);if(!$id){set_flash('error','ID laporan tidak valid.');redirect('admin/barang.php');}
$stmt=$pdo->prepare('SELECT foto_path FROM barang WHERE id_barang=?');$stmt->execute([$id]);$row=$stmt->fetch();if(!$row){set_flash('error','Laporan tidak ditemukan.');redirect('admin/barang.php');}
try{$delete=$pdo->prepare('DELETE FROM barang WHERE id_barang=?');$delete->execute([$id]);delete_uploaded_image($row['foto_path']);set_flash('success','Laporan berhasil dihapus.');}catch(Throwable $ex){error_log('Hapus barang TEMUKAMPUS: '.$ex->getMessage());set_flash('error','Laporan gagal dihapus.');}
redirect('admin/barang.php');
