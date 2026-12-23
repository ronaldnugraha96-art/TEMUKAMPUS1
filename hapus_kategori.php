<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/config/bootstrap.php';require_admin();
if($_SERVER['REQUEST_METHOD']!=='POST'||!verify_csrf($_POST['csrf_token']??null)){http_response_code(400);exit('Permintaan tidak valid.');}
$id=filter_var($_POST['id_kategori']??null,FILTER_VALIDATE_INT);if(!$id){set_flash('error','Kategori tidak valid.');redirect('admin/kategori.php');}
try{$stmt=$pdo->prepare('DELETE FROM kategori_barang WHERE id_kategori=?');$stmt->execute([$id]);set_flash($stmt->rowCount()?'success':'error',$stmt->rowCount()?'Kategori berhasil dihapus.':'Kategori tidak ditemukan.');}catch(PDOException $ex){set_flash('error','Kategori tidak dapat dihapus karena masih digunakan oleh data laporan.');}
redirect('admin/kategori.php');
