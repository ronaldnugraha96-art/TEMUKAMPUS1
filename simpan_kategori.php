<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/config/bootstrap.php';require_admin();
if($_SERVER['REQUEST_METHOD']!=='POST'||!verify_csrf($_POST['csrf_token']??null)){http_response_code(400);exit('Permintaan tidak valid.');}
$name=trim((string)($_POST['nama_kategori']??''));$desc=trim((string)($_POST['deskripsi']??''));if($name===''||mb_strlen($name)>80||mb_strlen($desc)>255){set_flash('error','Nama kategori wajib diisi (maksimal 80 karakter), deskripsi maksimal 255 karakter.');redirect('admin/kategori.php');}
try{$stmt=$pdo->prepare('INSERT INTO kategori_barang (nama_kategori,deskripsi) VALUES (?,?)');$stmt->execute([$name,$desc!==''?$desc:null]);set_flash('success','Kategori berhasil ditambahkan.');}catch(PDOException $ex){error_log('Kategori TEMUKAMPUS: '.$ex->getMessage());set_flash('error','Kategori gagal ditambahkan. Pastikan nama kategori belum digunakan.');}
redirect('admin/kategori.php');
